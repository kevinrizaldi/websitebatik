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

    protected function hasConfiguredServerKey(): bool
    {
        return ! empty($this->serverKey)
            && ! str_contains($this->serverKey, 'demo-key')
            && ! str_contains($this->serverKey, 'YOUR_KEY');
    }

    /**
     * Create Snap Token for an Order.
     *
     * @return array{token: string|null, redirect_url: string|null}
     */
    public function createSnapTransaction(Order $order): array
    {
        $hasRealKey = $this->hasConfiguredServerKey();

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

        if ($this->hasConfiguredServerKey()) {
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
        $existingPayment = $order->pembayaran;
        $midtransOrderId = $existingPayment?->midtrans_order_id;
        if (empty($midtransOrderId) && ! Payment::where('midtrans_order_id', $order->code)->exists()) {
            $midtransOrderId = $order->code;
        }

        Payment::updateOrCreate(
            ['pesanan_id' => $order->id_pesanan],
            [
                'midtrans_order_id' => $midtransOrderId,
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
     * Process webhook notification or authenticated GET-status payload from Midtrans.
     *
     * @param  array<string, mixed>  $notification
     */
    public function handleNotification(array $notification, bool $verifySignature = true): ?Order
    {
        $orderId = $notification['order_id'] ?? null;
        $statusCode = (string) ($notification['status_code'] ?? '');
        $grossAmount = (string) ($notification['gross_amount'] ?? '');
        $signatureKey = (string) ($notification['signature_key'] ?? '');
        $transactionStatus = (string) ($notification['transaction_status'] ?? '');
        $fraudStatus = (string) ($notification['fraud_status'] ?? '');
        $paymentType = (string) ($notification['payment_type'] ?? 'midtrans');
        $transactionId = isset($notification['transaction_id']) && is_string($notification['transaction_id'])
            ? $notification['transaction_id']
            : null;

        if (! $orderId || ! is_string($orderId)) {
            return null;
        }

        // Verify signature for untrusted incoming webhook calls when server key is configured
        if ($verifySignature && ! empty($this->serverKey)) {
            $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey);
            if (! hash_equals($expectedSignature, $signatureKey)) {
                Log::warning("Midtrans signature mismatch for order {$orderId}");

                return null;
            }
        }

        /** @var Order|null $order */
        $order = Order::where('kode_pesanan', $orderId)->first();
        if (! $order) {
            $matchedPayment = Payment::where('midtrans_order_id', $orderId)->with('order')->first();
            if (! $matchedPayment && $transactionId) {
                $matchedPayment = Payment::where('transaction_id', $transactionId)->with('order')->first();
            }
            $order = $matchedPayment?->order;
        }

        if (! $order) {
            return null;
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
        $methodLabel = $this->formatPaymentMethodLabel($paymentType, $notification);

        // Update Order
        $orderUpdate = [
            'status' => $orderStatus,
            'metode_pembayaran' => $methodLabel,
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
        $existingPayment = Payment::where('midtrans_order_id', $orderId)->first() ?? $order->pembayaran;
        $extractedDetails = app(\App\Services\Midtrans\MidtransService::class)->extractPaymentDetails($notification);
        $mergedDetails = ! empty($extractedDetails)
            ? array_merge($existingPayment?->detail_pembayaran ?? [], $extractedDetails)
            : $existingPayment?->detail_pembayaran;

        $midtransOrderId = $existingPayment?->midtrans_order_id;
        if (empty($midtransOrderId)) {
            $candidate = $order->code;
            if (! Payment::where('midtrans_order_id', $candidate)->exists()) {
                $midtransOrderId = $candidate;
            }
        }

        $paymentAttributes = [
            'pesanan_id' => $order->id_pesanan,
            'midtrans_order_id' => $midtransOrderId,
            'metode_pembayaran' => Str::limit($methodLabel, 50, ''),
            'status_pembayaran' => $paymentStatus,
            'jumlah_bayar' => (float) $grossAmount ?: $order->total_price,
            'tanggal_bayar' => $paymentStatus === Payment::STATUS_PAID ? ($existingPayment?->tanggal_bayar ?? now()) : null,
            'transaction_id' => $transactionId ?? $existingPayment?->transaction_id,
            'detail_pembayaran' => $mergedDetails,
            'payment_response' => $notification,
        ];

        if ($existingPayment) {
            $existingPayment->update($paymentAttributes);
        } else {
            Payment::create($paymentAttributes);
        }

        // Ensure Pengiriman record is initialized
        $order->getOrInitPengiriman();

        return $order;
    }

    /**
     * Format a human-readable payment method label (including VA bank such as SEABANK).
     *
     * @param  array<string, mixed>  $notification
     */
    protected function formatPaymentMethodLabel(string $paymentType, array $notification): string
    {
        $normalizedType = strtolower(trim($paymentType));
        if ($normalizedType === 'bank_transfer' && ! empty($notification['va_numbers'][0]['bank'])) {
            $bank = strtoupper((string) $notification['va_numbers'][0]['bank']);

            return Str::limit("Midtrans ({$bank} VA)", 50, '');
        }

        return Str::limit('Midtrans ('.strtoupper($paymentType ?: 'midtrans').')', 50, '');
    }

    /**
     * Query Midtrans Core API v2 status endpoint for an order ID or transaction ID.
     *
     * @return array<string, mixed>|null
     */
    protected function fetchCoreV2TransactionStatus(string $identifier): ?array
    {
        $base = $this->isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        $response = Http::withBasicAuth($this->serverKey, '')
            ->withHeaders(['Accept' => 'application/json'])
            ->timeout(8)
            ->get($base.'/v2/'.urlencode($identifier).'/status');

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();
        if (
            ! is_array($json)
            || (string) ($json['status_code'] ?? '') === '404'
            || empty($json['transaction_status'])
            || empty($json['order_id'])
        ) {
            return null;
        }

        return $json;
    }

    /**
     * Tarik status terbaru dari Midtrans (Core API v2 lalu fallback ke Snap Status API)
     * dan terapkan pemetaan status yang sama seperti webhook.
     */
    public function refreshFromMidtrans(Order $order): ?Order
    {
        if (! $this->hasConfiguredServerKey()) {
            return null;
        }

        if ($order->status !== Order::STATUS_UNPAID) {
            return $order;
        }

        try {
            $order->loadMissing('payments');
            $payments = $order->payments->sortByDesc('id_pembayaran');

            $candidateOrderIds = array_values(array_unique(array_filter(array_merge(
                $payments->pluck('midtrans_order_id')->all(),
                [$order->code]
            ))));

            foreach ($candidateOrderIds as $candidateId) {
                $v2Payload = $this->fetchCoreV2TransactionStatus((string) $candidateId);
                if ($v2Payload !== null && ($v2Payload['order_id'] ?? null) === $candidateId) {
                    return $this->handleNotification($v2Payload, verifySignature: false);
                }
            }

            $snapHelper = app(\App\Services\Midtrans\MidtransService::class);
            $snapTokens = array_values(array_unique(array_filter(
                $payments->pluck('snap_token')->all(),
                fn ($token) => is_string($token) && $token !== '' && ! str_starts_with($token, 'MOCK_SNAP_')
            )));

            foreach ($snapTokens as $snapToken) {
                $snapPayload = $snapHelper->getSnapTransactionStatus(
                    $snapToken,
                    $candidateOrderIds,
                    $this->serverKey,
                    $this->snapUrl,
                    throwOnError: false
                );
                if ($snapPayload !== null) {
                    return $this->handleNotification($snapPayload, verifySignature: false);
                }
            }

            foreach ($payments as $payment) {
                if (empty($payment->transaction_id)) {
                    continue;
                }
                $v2ByTx = $this->fetchCoreV2TransactionStatus((string) $payment->transaction_id);
                if ($v2ByTx !== null && ($v2ByTx['transaction_id'] ?? null) === $payment->transaction_id) {
                    $v2ByTx['order_id'] = $payment->midtrans_order_id ?: $order->code;

                    return $this->handleNotification($v2ByTx, verifySignature: false);
                }
            }

            return null;
        } catch (Exception $e) {
            Log::warning("Midtrans status refresh failed for order {$order->code}: ".$e->getMessage());

            return null;
        }
    }

    /**
     * Refresh status for unpaid non-expired orders that already started a real Midtrans attempt.
     *
     * @param  iterable<int, Order>  $orders
     */
    public function refreshPendingOrders(iterable $orders, int $limit = 5): void
    {
        if (! $this->hasConfiguredServerKey()) {
            return;
        }

        $checked = 0;
        foreach ($orders as $order) {
            if ($checked >= $limit) {
                break;
            }

            if ($order->status !== Order::STATUS_UNPAID || $order->isPaymentExpired()) {
                continue;
            }

            $hasMidtransAttempt = $order->payments->contains(function (Payment $payment): bool {
                $hasToken = is_string($payment->snap_token)
                    && $payment->snap_token !== ''
                    && ! str_starts_with($payment->snap_token, 'MOCK_SNAP_');

                return $payment->status_pembayaran === Payment::STATUS_PENDING
                    && ($hasToken || ! empty($payment->midtrans_order_id) || ! empty($payment->transaction_id));
            });

            if (! $hasMidtransAttempt) {
                continue;
            }

            $checked++;

            try {
                $refreshed = $this->refreshFromMidtrans($order);
                if ($refreshed !== null) {
                    $order->refresh();
                }
            } catch (\Throwable $e) {
                Log::warning("Auto-sync Midtrans skipped for order {$order->code}: ".$e->getMessage());
            }
        }
    }
}
