<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test the pesanan page renders successfully.
     */
    public function test_pesanan_page_renders_successfully(): void
    {
        $response = $this->get(route('pesanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Pesanan Saya');
        $response->assertSee('Menunggu Pembayaran');
    }

    /**
     * Test navigation contains link to pesanan across customer pages.
     */
    public function test_navigation_contains_pesanan_link(): void
    {
        $pesananUrl = route('pesanan.index');

        $this->get('/')->assertSee($pesananUrl);
        $this->get(route('koleksi.index'))->assertSee($pesananUrl);
        $this->get(route('keranjang.index'))->assertSee($pesananUrl);
    }

    /**
     * Test guest visitor sees empty orders list before login even when orders exist.
     */
    public function test_guest_sees_empty_orders_before_login(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-GUEST-TEST-99',
            'customer_name' => 'John Doe',
        ]);

        $response = $this->get(route('pesanan.index'));

        $response->assertOk();
        $response->assertViewHas('orders', function ($orders) {
            return $orders->isEmpty();
        });
        $response->assertSee('Pesanan Saya');
        $response->assertSee('Masuk ke Akun');
        $response->assertDontSee($order->code);
    }

    /**
     * Test authenticated customer only sees their own orders.
     */
    public function test_authenticated_customer_sees_only_own_orders(): void
    {
        $userA = User::factory()->create(['role' => 'customer']);
        $userB = User::factory()->create(['role' => 'customer']);

        $orderA = Order::factory()->create([
            'user_id' => $userA->id,
            'code' => 'ORD-USER-A-01',
        ]);
        $orderB = Order::factory()->create([
            'user_id' => $userB->id,
            'code' => 'ORD-USER-B-02',
        ]);

        $response = $this->actingAs($userA)->get(route('pesanan.index'));

        $response->assertOk();
        $response->assertSee($orderA->code);
        $response->assertDontSee($orderB->code);
        $response->assertDontSee('Anda Belum Masuk Akun');
    }

    /**
     * Test authenticated customer with no orders sees empty orders list.
     */
    public function test_authenticated_customer_without_orders_sees_empty_orders(): void
    {
        $userWithOrder = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $userWithOrder->id,
            'code' => 'ORD-OTHER-01',
        ]);

        $freshUser = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($freshUser)->get(route('pesanan.index'));

        $response->assertOk();
        $response->assertViewHas('orders', function ($orders) {
            return $orders->isEmpty();
        });
        $response->assertDontSee($order->code);
        $response->assertSee('Pesanan Saya');
        $response->assertSee($freshUser->name);
    }

    /**
     * Test expired payment order automatically transitions to Dibatalkan and restores stock.
     */
    public function test_expired_payment_order_status_changes_to_dibatalkan_when_viewing_pesanan(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $produk = Product::create([
            'nama' => 'Batik Tulis Sogan Klasik',
            'kode_produk' => 'BTK-EXP-001',
            'kategori' => 'Kain Batik',
            'harga' => 150000,
            'stok' => 5,
            'status' => 'Tersedia',
            'deskripsi' => 'Batik tulis autentik nusantara',
            'material' => 'Katun Primissima',
        ]);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-EXP-001',
            'status' => 'Menunggu Pembayaran',
            'payment_status' => Order::PAYMENT_PENDING,
            'payment_deadline' => now()->subMinutes(10),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'produk_id' => $produk->id,
            'produk_name' => $produk->nama,
            'price' => 150000,
            'quantity' => 2,
            'subtotal' => 300000,
        ]);

        $response = $this->actingAs($user)->get(route('pesanan.index'));

        $response->assertOk();
        $response->assertSee('ORD-EXP-001');
        $response->assertSee('Dibatalkan');

        $order->refresh();
        $this->assertContains($order->status, [Order::STATUS_CANCELLED, 'Dibatalkan']);
        $this->assertSame(Order::PAYMENT_EXPIRED, $order->payment_status);

        // Product stock restored from 5 to 7
        $produk->refresh();
        $this->assertSame(7, $produk->stok);
    }

    /**
     * Test visiting payment page for expired order redirects to pesanan.index with error.
     */
    public function test_visiting_payment_page_for_expired_order_redirects_to_pesanan_with_error(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-EXP-002',
            'status' => 'Menunggu Pembayaran',
            'payment_status' => Order::PAYMENT_PENDING,
            'payment_deadline' => now()->subHour(),
        ]);

        $response = $this->actingAs($user)->get(route('pembayaran', $order->code));

        $response->assertRedirect(route('pesanan.index'));
        $response->assertSessionHas('error');

        $order->refresh();
        $this->assertContains($order->status, [Order::STATUS_CANCELLED, 'Dibatalkan']);
        $this->assertSame(Order::PAYMENT_EXPIRED, $order->payment_status);
    }

    /**
     * Pesanan sudah dibayar (Diproses): customer mengajukan pembatalan
     * dan menunggu persetujuan admin — status tidak berubah.
     */
    public function test_web_customer_can_request_cancellation_for_paid_order(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-WEB-REQ-01',
            'status' => 'Diproses',
            'payment_status' => Order::PAYMENT_PAID,
        ]);

        $response = $this->actingAs($user)->patch(route('pesanan.batal', $order));

        $response->assertRedirect(route('pesanan.index'));
        $response->assertSessionHas('success', function (string $message): bool {
            return str_contains(strtolower($message), 'menunggu persetujuan admin');
        });

        $order->refresh();
        $this->assertSame('Diproses', $order->status);
        $this->assertNotNull($order->cancel_requested_at);
    }

    /**
     * Test customer can view dedicated order detail page by code or id.
     */
    public function test_customer_can_view_order_detail_page(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $product = Product::create([
            'nama' => 'Artisan Batik Tote Bag',
            'kode_produk' => 'ART-TOT-01',
            'kategori' => 'Kain Batik',
            'harga' => 245000,
            'stok' => 10,
            'status' => 'Tersedia',
            'deskripsi' => 'Tas batik eco patchwork',
        ]);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-DETAIL-TEST-01',
            'status' => 'Dikirim',
            'total_price' => 265000,
            'shipping_cost' => 20000,
            'tracking_number' => 'JNE-88291839912',
            'address' => 'Jl. Senopati No. 42, Jakarta Selatan [Kurir: JNE - REG (Layanan Reguler)]',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'produk_id' => $product->id,
            'produk_name' => $product->nama,
            'price' => $product->harga,
            'quantity' => 1,
            'ukuran' => 'All Size',
        ]);

        // Access by order code
        $response = $this->actingAs($user)->get(route('pesanan.show', $order->code));
        $response->assertOk();
        $response->assertSee('Detail Pesanan');
        $response->assertSee('Status Pesanan');
        $response->assertSee('Informasi Pengiriman');
        $response->assertSee('Rincian Pembayaran');
        $response->assertSee('Produk yang Dibeli');
        $response->assertSee('Artisan Batik Tote Bag');
        $response->assertSee('JNE-88291839912');
        $response->assertDontSee('[Kurir: JNE - REG (Layanan Reguler)]');

        // Access by ID
        $responseById = $this->actingAs($user)->get(route('pesanan.show', $order->id));
        $responseById->assertOk();
        $responseById->assertSee($order->code);
    }

    /**
     * Test customer cannot view other customers order detail.
     */
    public function test_customer_cannot_view_other_customers_order(): void
    {
        $user1 = User::factory()->create(['role' => 'customer']);
        $user2 = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $user1->id,
            'code' => 'ORD-OTHER-01',
        ]);

        $response = $this->actingAs($user2)->get(route('pesanan.show', $order->code));
        $response->assertNotFound();
    }

    /**
     * Test guest is redirected to login when visiting order detail page.
     */
    public function test_guest_is_redirected_to_login_when_viewing_order_detail(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'code' => 'ORD-GUEST-01',
        ]);
        $response = $this->get(route('pesanan.show', $order->code));
        $response->assertRedirect(route('login'));
    }
}
