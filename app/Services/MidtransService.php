<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransService
{
    protected string $serverKey;

    protected string $clientKey;

    protected bool $isProduction;

    protected string $snapUrl;

    public function __construct()
    {
        $this->serverKey = (string) config('midtrans.server_key');
        $this->clientKey = (string) config('midtrans.client_key');
        $this->isProduction = (bool) config('midtrans.is_production');
        $this->snapUrl = (string) config('midtrans.snap_url');
    }

    /**
     * Create Snap Token for an Order.
     *
     * @return array{token: string|null, redirect_url: string|null}
     */
    public function createSnapTransaction(Order $order): array
    {
        $hasRealKey = ! empty($this->serverKey)
            && ! str_contains($this->serverKey, 'demo-key')
            && ! str_contains($this->serverKey, 'YOUR_KEY');

        // Reuse stored token, except MOCK fallback tokens which are regenerated
        // once real API credentials are configured.
        if ($order->pembayaran && ! empty($order->pembayaran->snap_token) && ! empty($order->pembayaran->snap_redirect_url)) {
            $isMock = str_starts_with((string) $order->pembayaran->snap_token, 'MOCK_SNAP_');

            if (! $isMock || ! $hasRealKey) {
                return [
                    'token' => $order->pembayaran->snap_token,
                    'redirect_url' => $order->pembayaran->snap_redirect_url,
                ];
            }
        }

        $grossAmount = (int) round((float) $order->total_price);
        $user = $order->user;

        // Build items array
        $items = [];
        $runningSum = 0;
        foreach ($order->items as $item) {
            $itemPrice = (int) round((float) $item->price);
            $itemQty = (int) $item->quantity;
            $items[] = [
                'id' => 'PRD-'.($item->kode_produk ?? $item->produk_id),
                'price' => $itemPrice,
                'quantity' => $itemQty,
                'name' => Str::limit($item->produk_name, 45, '...'),
            ];
            $runningSum += ($itemPrice * $itemQty);
        }

        // Remaining difference (shipping or service fee)
        $diff = $grossAmount - $runningSum;
        if ($diff > 0) {
            $items[] = [
                'id' => 'FEES',
                'price' => $diff,
                'quantity' => 1,
                'name' => 'Ongkos Kirim',
            ];
        }

        $deadline = $order->getEffectivePaymentDeadline();
        $minutesLeft = max(1, (int) ceil(now()->diffInSeconds($deadline, false) / 60));

        $params = [
            'transaction_details' => [
                'order_id' => $order->code,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $order->customer_name,
                'email' => $user?->email ?? 'pelanggan@hamzahstyle.com',
                'phone' => $order->phone,
                'shipping_address' => [
                    'first_name' => $order->customer_name,
                    'phone' => $order->phone,
                    'address' => $order->address,
                ],
            ],
            'expiry' => [
                'start_time' => $order->created_at ? $order->created_at->format('Y-m-d H:i:s O') : now()->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $minutesLeft,
            ],
            'callbacks' => [
                'finish' => route('midtrans.finish', ['order_id' => $order->code]),
            ],
        ];

        if ($order->payment_deadline === null) {
            $order->update(['batas_pembayaran' => $deadline]);
        }

        // Attempt actual API call if server key is configured
        $token = null;
        $redirectUrl = null;

        if (! empty($this->serverKey) && ! str_contains($this->serverKey, 'demo-key') && ! str_contains($this->serverKey, 'YOUR_KEY')) {
            try {
                $response = Http::withBasicAuth($this->serverKey, '')
                    ->withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])
                    ->timeout(10)
                    ->post($this->snapUrl, $params);

                if ($response->successful()) {
                    $json = $response->json();
                    $token = $json['token'] ?? null;
                    $redirectUrl = $json['redirect_url'] ?? null;
                } else {
                    Log::warning('Midtrans Snap request non-200: '.$response->body());
                }
            } catch (Exception $e) {
                Log::error('Midtrans Snap API exception: '.$e->getMessage());
            }
        }

        // Fallback mock token for sandbox simulation/testing if remote Midtrans is offline or demo key is used.
        // Production must never receive a mock token or a `mock=1` redirect — leave null and log instead.
        if (! $token && ! config('midtrans.is_production')) {
            $token = 'MOCK_SNAP_'.md5($order->code.time());
            $redirectUrl = route('midtrans.finish', ['order_id' => $order->code, 'mock' => 1]);
        } elseif (! $token) {
            Log::error('Midtrans Snap token unavailable in production; mock fallback refused', [
                'order_id' => $order->code,
            ]);
        }

        // Store or update Payment record
        Payment::updateOrCreate(
            ['pesanan_id' => $order->id_pesanan],
            [
                'metode_pembayaran' => $order->payment_method ?? 'Midtrans Gateway',
                'status_pembayaran' => $order->isCountedAsPaid() ? Payment::STATUS_PAID : Payment::STATUS_PENDING,
                'jumlah_bayar' => $order->total_price,
                'snap_token' => $token,
                'snap_redirect_url' => $redirectUrl,
            ]
        );

        return [
            'token' => $token,
            'redirect_url' => $redirectUrl,
        ];
    }

    /**
     * Process webhook notification from Midtrans.
     *
     * @param  array<string, mixed>  $notification
     */
    public function handleNotification(array $notification): ?Order
    {
        $orderId = $notification['order_id'] ?? null;
        $statusCode = $notification['status_code'] ?? '';
        $grossAmount = $notification['gross_amount'] ?? '';
        $signatureKey = $notification['signature_key'] ?? '';
        $transactionStatus = $notification['transaction_status'] ?? '';
        $fraudStatus = $notification['fraud_status'] ?? '';
        $paymentType = $notification['payment_type'] ?? 'midtrans';

        if (! $orderId) {
            return null;
        }

        /** @var Order|null $order */
        $order = Order::where('kode_pesanan', $orderId)->first();
        if (! $order) {
            return null;
        }

        // Verify signature if remote server key is configured
        if (! empty($this->serverKey)) {
            $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey);
            if (! hash_equals($expectedSignature, (string) $signatureKey)) {
                Log::warning("Midtrans signature mismatch for order {$orderId}");

                return null;
            }
        }

        // Verify gross amount matches the order total price exactly
        $payloadGross = (int) round((float) $grossAmount);
        $orderGross = (int) round((float) $order->total_price);
        if ($payloadGross !== $orderGross) {
            Log::warning("Midtrans webhook: gross amount mismatch for order {$orderId}", [
                'expected' => $orderGross,
                'received' => $payloadGross,
            ]);

            return null;
        }

        // Determine new order and payment statuses based on Midtrans spec
        $orderStatus = $order->status;
        $paymentStatus = Payment::STATUS_PENDING;

        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'challenge') {
                $orderStatus = Order::STATUS_UNPAID;
                $paymentStatus = Payment::STATUS_PENDING;
            } elseif ($fraudStatus === 'accept') {
                $orderStatus = Order::STATUS_WAITING_PROCESS;
                $paymentStatus = Payment::STATUS_PAID;
            }
        } elseif ($transactionStatus === 'settlement') {
            $orderStatus = Order::STATUS_WAITING_PROCESS;
            $paymentStatus = Payment::STATUS_PAID;
        } elseif ($transactionStatus === 'pending') {
            $orderStatus = Order::STATUS_UNPAID;
            $paymentStatus = Payment::STATUS_PENDING;
        } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'], true)) {
            $orderStatus = Order::STATUS_CANCELLED;
            $paymentStatus = match ($transactionStatus) {
                'deny' => Payment::STATUS_FAILED,
                'expire' => Payment::STATUS_EXPIRED,
                default => Payment::STATUS_CANCELLED,
            };
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            if ($paymentStatus !== Payment::STATUS_PAID) {
                return $order;
            }

            Log::critical('Midtrans: payment received for cancelled order through legacy notification flow', [
                'order_id' => $order->id,
                'order_code' => $order->code,
            ]);

            $orderStatus = Order::STATUS_CANCELLED;
        } elseif ($order->isCountedAsPaid()) {
            $orderStatus = $order->status;
            $paymentStatus = Payment::STATUS_PAID;
        }

        $statusChanged = $orderStatus !== $order->status;

        // Update Order
        $orderUpdate = [
            'status' => $orderStatus,
            'metode_pembayaran' => 'Midtrans ('.strtoupper($paymentType).')',
        ];
        if ($orderStatus === Order::STATUS_WAITING_PROCESS) {
            $orderUpdate['status_pembayaran'] = Order::PAYMENT_PAID;
            $orderUpdate['tanggal_bayar'] = $order->tanggal_bayar ?? now();
        } elseif ($orderStatus === Order::STATUS_CANCELLED) {
            $orderUpdate['status_pembayaran'] = $paymentStatus;
        }
        $order->update($orderUpdate);

        if ($order->user && $statusChanged) {
            try {
                $order->user->notify(new \App\Notifications\OrderStatusNotification($order, $orderStatus));
            } catch (\Throwable $e) {
                // Silently ignore
            }
        }

        // Update or create Payment record
        Payment::updateOrCreate(
            ['pesanan_id' => $order->id_pesanan],
            [
                'metode_pembayaran' => 'Midtrans ('.strtoupper($paymentType).')',
                'status_pembayaran' => $paymentStatus,
                'jumlah_bayar' => (float) $grossAmount ?: $order->total_price,
                'tanggal_bayar' => $paymentStatus === Payment::STATUS_PAID ? now() : null,
                'transaction_id' => $notification['transaction_id'] ?? null,
                'payment_response' => $notification,
            ]
        );

        // Ensure Pengiriman record is initialized
        $order->getOrInitPengiriman();

        return $order;
    }

    /**
     * Tarik status terbaru dari Midtrans GET-status API lalu terapkan
     * pemetaan yang sama seperti webhook. Dipakai saat webhook tidak bisa
     * menjangkau server (mis. localhost) — dipanggil saat membuka halaman
     * pembayaran dan saat kembali dari popup Snap.
     */
    public function refreshFromMidtrans(Order $order): ?Order
    {
        if (empty($this->serverKey) || str_contains($this->serverKey, 'demo-key') || str_contains($this->serverKey, 'YOUR_KEY')) {
            return null;
        }

        if ($order->status !== Order::STATUS_UNPAID) {
            return $order;
        }

        try {
            $base = $this->isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
            $response = Http::withBasicAuth($this->serverKey, '')
                ->withHeaders(['Accept' => 'application/json'])
                ->timeout(10)
                ->get($base.'/v2/'.urlencode($order->code).'/status');

            if (! $response->successful()) {
                return null;
            }

            return $this->handleNotification($response->json() ?? []);
        } catch (Exception $e) {
            Log::warning("Midtrans status refresh failed for order {$order->code}: ".$e->getMessage());

            return null;
        }
    }
}
