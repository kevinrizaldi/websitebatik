<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly string $status,
        public readonly ?string $customTitle = null,
        public readonly ?string $customMessage = null,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $info = $this->resolveNotificationContent();

        // Also trigger push notification via FcmService if user has fcm_token
        if ($notifiable instanceof User && ! empty($notifiable->fcm_token)) {
            try {
                app(FcmService::class)->sendToUser(
                    $notifiable,
                    $info['title'],
                    $info['message'],
                    [
                        'order_id' => (string) $this->order->id,
                        'order_code' => (string) $this->order->code,
                        'status' => (string) $this->status,
                        'type' => 'order_status',
                    ]
                );
            } catch (\Throwable $e) {
                // Silently keep database notification intact
            }
        }

        return [
            'order_id' => $this->order->id,
            'order_code' => $this->order->code,
            'status' => $this->status,
            'title' => $info['title'],
            'message' => $info['message'],
            'icon' => $info['icon'],
            'url' => route('pesanan.index'),
            'created_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Helper to resolve title, message, and icon based on order status.
     *
     * @return array{title: string, message: string, icon: string}
     */
    public function resolveNotificationContent(): array
    {
        if ($this->customTitle && $this->customMessage) {
            return [
                'title' => $this->customTitle,
                'message' => $this->customMessage,
                'icon' => 'info',
            ];
        }

        $code = $this->order->code;

        return match ($this->status) {
            'Menunggu Diproses' => [
                'title' => 'Pembayaran Berhasil Diverifikasi',
                'message' => "Pembayaran untuk pesanan #{$code} telah lunas. Pesanan Anda sedang menunggu diproses oleh penjual.",
                'icon' => 'payment_success',
            ],
            'Diproses' => [
                'title' => 'Pesanan Sedang Diproses',
                'message' => "Pesanan batik #{$code} sedang disiapkan dan dikemas oleh toko.",
                'icon' => 'processing',
            ],
            'Dikirim' => [
                'title' => 'Pesanan Telah Dikirim',
                'message' => "Pesanan #{$code} sedang dalam perjalanan dengan kurir " . ($this->order->pengiriman->ekspedisi ?? $this->order->shipment->courier ?? 'JNE') . " (Resi: " . ($this->order->tracking_number ?: ($this->order->pengiriman->no_resi ?? '-')) . ").",
                'icon' => 'shipping',
            ],
            'Selesai' => [
                'title' => 'Pesanan Selesai',
                'message' => "Pesanan #{$code} telah selesai diterima. Terima kasih telah berbelanja di Hamzah Style! Silakan berikan ulasan Anda.",
                'icon' => 'completed',
            ],
            'Kadaluarsa', 'Expired' => [
                'title' => 'Waktu Pembayaran Habis (Dibatalkan)',
                'message' => "Batas waktu pembayaran pesanan #{$code} telah berakhir. Pesanan otomatis dibatalkan oleh sistem.",
                'icon' => 'cancelled',
            ],
            'Dibatalkan', 'Batal' => [
                'title' => 'Pesanan Dibatalkan',
                'message' => "Pesanan #{$code} telah dibatalkan.",
                'icon' => 'cancelled',
            ],
            default => [
                'title' => "Pembaruan Pesanan #{$code}",
                'message' => "Status pesanan #{$code} diperbarui menjadi {$this->status}.",
                'icon' => 'info',
            ],
        };
    }
}
