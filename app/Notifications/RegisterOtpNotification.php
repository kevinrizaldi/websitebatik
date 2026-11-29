<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegisterOtpNotification extends Notification
{
    public function __construct(
        public readonly string $otp,
        public readonly int $expireMinutes = 10,
    ) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Verifikasi Akun Baru – Hamzah Style')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pelanggan') . '!')
            ->line('Terima kasih telah mendaftar di **Hamzah Style**.')
            ->line('Gunakan kode OTP 6 digit berikut untuk memverifikasi pendaftaran akun Anda:')
            ->line('# ' . $this->otp)
            ->line('Kode ini berlaku selama **' . $this->expireMinutes . ' menit** dan hanya dapat digunakan satu kali.')
            ->line('Jangan berikan kode ini kepada siapa pun untuk menjaga keamanan akun Anda.')
            ->salutation('Salam hangat, Tim Hamzah Style');
    }
}
