<?php

namespace App\Support;

final class OrderStatus
{
    public const WAITING_FOR_PAYMENT = 'Menunggu Pembayaran';

    public const WAITING_FOR_PROCESSING = 'Menunggu Diproses';

    public const PROCESSING = 'Diproses';

    public const SHIPPED = 'Dikirim';

    public const COMPLETED = 'Selesai';

    public const CANCELLED = 'Dibatalkan';

    public const ALL = [
        self::WAITING_FOR_PAYMENT,
        self::WAITING_FOR_PROCESSING,
        self::PROCESSING,
        self::SHIPPED,
        self::COMPLETED,
        self::CANCELLED,
    ];

    public const PAID = [
        self::WAITING_FOR_PROCESSING,
        self::PROCESSING,
        self::SHIPPED,
        self::COMPLETED,
    ];

    public const ACTIVE = [
        self::WAITING_FOR_PAYMENT,
        self::WAITING_FOR_PROCESSING,
        self::PROCESSING,
        self::SHIPPED,
    ];

    public const TRANSITIONS = [
        self::WAITING_FOR_PAYMENT => [self::WAITING_FOR_PROCESSING, self::CANCELLED],
        self::WAITING_FOR_PROCESSING => [self::PROCESSING, self::CANCELLED],
        self::PROCESSING => [self::SHIPPED, self::CANCELLED],
        self::SHIPPED => [self::COMPLETED],
        self::COMPLETED => [],
        self::CANCELLED => [],
    ];

    public static function normalize(string $status): string
    {
        return match (strtolower(trim($status))) {
            'belum dibayar', 'menunggu konfirmasi', 'menunggu verifikasi', 'menunggu pembayaran' => self::WAITING_FOR_PAYMENT,
            'menunggu diproses' => self::WAITING_FOR_PROCESSING,
            'sudah dibayar' => self::WAITING_FOR_PROCESSING,
            'diproses', 'sedang diproses' => self::PROCESSING,
            'dikirim', 'sedang dikirim' => self::SHIPPED,
            'selesai' => self::COMPLETED,
            'batal', 'dibatalkan', 'cancel', 'cancelled', 'expire', 'expired' => self::CANCELLED,
            default => trim($status),
        };
    }

    public static function key(string $status): string
    {
        return match (self::normalize($status)) {
            self::WAITING_FOR_PAYMENT => 'menunggu_pembayaran',
            self::WAITING_FOR_PROCESSING => 'menunggu_diproses',
            self::PROCESSING => 'diproses',
            self::SHIPPED => 'dikirim',
            self::COMPLETED => 'selesai',
            self::CANCELLED => 'dibatalkan',
            default => 'unknown',
        };
    }

    public static function progressIndex(string $status): int
    {
        return match (self::normalize($status)) {
            self::WAITING_FOR_PAYMENT => 1,
            self::WAITING_FOR_PROCESSING => 2,
            self::PROCESSING => 3,
            self::SHIPPED => 4,
            self::COMPLETED => 5,
            self::CANCELLED => 0,
            default => 0,
        };
    }
}
