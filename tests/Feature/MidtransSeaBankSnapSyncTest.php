<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\Midtrans\MidtransService as MidtransSdkService;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransSeaBankSnapSyncTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrderWithSnapPayment(User $user, ?string $midtransOrderId = null, string $snapToken = 'snap-tok-seabank-1'): array
    {
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-SEABANK-'.uniqid(),
            'status' => Order::STATUS_UNPAID,
            'payment_status' => Order::PAYMENT_PENDING,
            'shipping_cost' => 10000,
            'total_price' => 70000,
            'payment_deadline' => now()->addHours(24),
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'produk_id' => null,
            'produk_name' => 'Batik SeaBank Test',
            'price' => 60000,
            'quantity' => 1,
            'subtotal' => 60000,
        ]);

        $payment = Payment::create([
            'pesanan_id' => $order->id_pesanan,
            'midtrans_order_id' => $midtransOrderId,
            'snap_token' => $snapToken,
            'snap_redirect_url' => "https://app.sandbox.midtrans.com/snap/v4/redirection/{$snapToken}",
            'metode_pembayaran' => 'Midtrans Gateway',
            'status_pembayaran' => Payment::STATUS_PENDING,
            'jumlah_bayar' => 70000,
        ]);

        return [$order, $payment];
    }

    public function test_refresh_from_midtrans_falls_back_to_snap_status_when_v2_returns_404_for_seabank(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        [$order, $payment] = $this->makeOrderWithSnapPayment($user, null, 'snap-tok-seabank-01');

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-tok-seabank-01/status' => Http::response([
                'token' => 'snap-tok-seabank-01',
                'status_code' => '200',
                'transaction_id' => 'A120261203011855FiEQT1wQBqID',
                'gross_amount' => '70000.00',
                'currency' => 'IDR',
                'order_id' => $order->code,
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'va_numbers' => [
                    ['bank' => 'seabank', 'va_number' => '7642469932639772890'],
                ],
                'settlement_time' => '2026-12-03 08:19:22',
            ], 200),
        ]);

        $refreshed = app(MidtransService::class)->refreshFromMidtrans($order);

        $this->assertNotNull($refreshed);

        $order->refresh();
        $payment->refresh();

        $this->assertSame(Order::STATUS_WAITING_PROCESS, $order->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame('Midtrans (SEABANK VA)', $order->metode_pembayaran);
        $this->assertNotNull($order->tanggal_bayar);

        $this->assertSame(Payment::STATUS_PAID, $payment->status_pembayaran);
        $this->assertSame('A120261203011855FiEQT1wQBqID', $payment->transaction_id);
        $this->assertSame('seabank', $payment->detail_pembayaran['va_numbers'][0]['bank'] ?? null);
    }

    public function test_snap_status_helper_rejects_mismatched_order_id_and_mock_tokens(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-other/status' => Http::response([
                'order_id' => 'ORD-SOMEONE-ELSE',
                'transaction_status' => 'settlement',
                'gross_amount' => '70000.00',
            ], 200),
        ]);

        $svc = app(MidtransSdkService::class);

        $this->assertNull($svc->getSnapTransactionStatus('MOCK_SNAP_123456', ['ORD-MINE']));
        $this->assertNull($svc->getSnapTransactionStatus('snap-other', ['ORD-MINE'], throwOnError: false));
    }

    public function test_webhook_still_rejects_missing_or_invalid_signature(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        [$order] = $this->makeOrderWithSnapPayment($user, null, 'snap-tok-sig-01');

        $payload = [
            'order_id' => $order->code,
            'status_code' => '200',
            'gross_amount' => '70000.00',
            'signature_key' => 'forged-signature',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
        ];

        $this->postJson(route('midtrans.webhook'), $payload)->assertStatus(403);
        $this->assertNull(app(MidtransService::class)->handleNotification($payload));
        $this->assertSame(Order::STATUS_UNPAID, $order->refresh()->status);
    }

    public function test_webhook_matches_payment_by_transaction_id_when_midtrans_sends_transaction_id_as_order_id(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        [$order, $payment] = $this->makeOrderWithSnapPayment($user, null, 'snap-tok-tx-01');
        $payment->update(['transaction_id' => 'A120261203099999SEABANK']);

        $serverKey = (string) config('midtrans.server_key');
        $midtransId = 'A120261203099999SEABANK';
        $gross = '70000.00';

        $payload = [
            'order_id' => $midtransId,
            'transaction_id' => $midtransId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => hash('sha512', $midtransId.'200'.$gross.$serverKey),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
        ];

        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();

        $this->assertSame(Order::STATUS_WAITING_PROCESS, $order->refresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $payment->refresh()->status_pembayaran);
    }

    public function test_payment_sync_endpoint_handles_null_midtrans_order_id_using_order_code_and_snap_token(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        [$order, $payment] = $this->makeOrderWithSnapPayment($user, null, 'snap-tok-sync-null');

        $mock = $this->getMockBuilder(MidtransSdkService::class)
            ->onlyMethods(['getTransactionStatus'])
            ->getMock();
        $mock->expects($this->once())
            ->method('getTransactionStatus')
            ->with($order->code, 'snap-tok-sync-null')
            ->willReturn([
                'order_id' => $order->code,
                'transaction_status' => 'settlement',
                'payment_type' => 'bank_transfer',
                'transaction_id' => 'A120261203000001SYNC',
                'gross_amount' => '70000.00',
                'va_numbers' => [['bank' => 'seabank', 'va_number' => '764240001']],
            ]);
        $this->app->instance(MidtransSdkService::class, $mock);

        $this->actingAs($user)
            ->postJson('/payment/sync', ['order_id' => $order->id])
            ->assertOk()
            ->assertJsonPath('message', 'Sinkronisasi berhasil.');

        $this->assertSame(Payment::STATUS_PAID, $payment->refresh()->status_pembayaran);
        $this->assertSame(Order::STATUS_WAITING_PROCESS, $order->refresh()->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->status_pembayaran);
    }

    public function test_pesanan_page_and_api_orders_auto_sync_settled_seabank_snap_transaction(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        [$order, $payment] = $this->makeOrderWithSnapPayment($user, null, 'snap-tok-autolist-1');

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-tok-autolist-1/status' => Http::response([
                'token' => 'snap-tok-autolist-1',
                'status_code' => '200',
                'transaction_id' => 'A120261203000002LIST',
                'gross_amount' => '70000.00',
                'order_id' => $order->code,
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'va_numbers' => [['bank' => 'seabank', 'va_number' => '764240002']],
            ], 200),
        ]);

        // Web /pesanan page auto-syncs
        $this->actingAs($user)->get(route('pesanan.index'))->assertOk();
        $this->assertSame(Order::STATUS_WAITING_PROCESS, $order->refresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $payment->refresh()->status_pembayaran);

        // Reset another pending order and verify mobile API /api/orders?status=Menunggu Diproses sees it immediately
        [$apiOrder] = $this->makeOrderWithSnapPayment($user, null, 'snap-tok-autolist-2');
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response(['status_code' => '404'], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-tok-autolist-2/status' => Http::response([
                'token' => 'snap-tok-autolist-2',
                'status_code' => '200',
                'transaction_id' => 'A120261203000003API',
                'gross_amount' => '70000.00',
                'order_id' => $apiOrder->code,
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'va_numbers' => [['bank' => 'seabank', 'va_number' => '764240003']],
            ], 200),
        ]);

        $token = $user->createToken('mobile-app')->plainTextToken;
        $apiResponse = $this->withToken($token)
            ->getJson('/api/orders?status=Menunggu%20Diproses')
            ->assertOk();

        $codes = collect($apiResponse->json('data'))->pluck('code')->all();
        $this->assertContains($apiOrder->code, $codes);
        $this->assertSame(Order::PAYMENT_PAID, $apiOrder->refresh()->payment_status);
    }
}
