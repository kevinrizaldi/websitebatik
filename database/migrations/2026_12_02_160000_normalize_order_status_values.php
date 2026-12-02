<?php

use App\Models\Order;
use App\Support\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pesanan') || ! Schema::hasColumn('pesanan', 'status')) {
            return;
        }

        $aliases = [
            OrderStatus::WAITING_FOR_PAYMENT => [
                'Belum Dibayar',
                'Menunggu Konfirmasi',
                'belum dibayar',
                'menunggu pembayaran',
                'menunggu konfirmasi',
            ],
            OrderStatus::WAITING_FOR_PROCESSING => ['Sudah Dibayar', 'sudah dibayar', 'menunggu diproses'],
            OrderStatus::PROCESSING => ['sedang diproses', 'diproses'],
            OrderStatus::SHIPPED => ['sedang dikirim', 'dikirim'],
            OrderStatus::COMPLETED => ['selesai'],
            OrderStatus::CANCELLED => [
                'Batal',
                'batal',
                'dibatalkan',
                'cancel',
                'cancelled',
                'expire',
                'expired',
            ],
        ];

        foreach ($aliases as $canonicalStatus => $legacyStatuses) {
            foreach ($legacyStatuses as $legacyStatus) {
                DB::table('pesanan')
                    ->whereRaw('LOWER(status) = ?', [strtolower($legacyStatus)])
                    ->update(['status' => $canonicalStatus]);
            }
        }

        if (Schema::hasColumn('pesanan', 'status_pembayaran')) {
            DB::table('pesanan')
                ->whereRaw('LOWER(status) = ?', ['menunggu verifikasi'])
                ->whereIn('status_pembayaran', Order::PAYMENT_SUCCESS_STATUSES)
                ->update(['status' => OrderStatus::WAITING_FOR_PROCESSING]);

            DB::table('pesanan')
                ->whereRaw('LOWER(status) = ?', ['menunggu verifikasi'])
                ->update(['status' => OrderStatus::WAITING_FOR_PAYMENT]);
        } else {
            DB::table('pesanan')
                ->whereRaw('LOWER(status) = ?', ['menunggu verifikasi'])
                ->update(['status' => OrderStatus::WAITING_FOR_PAYMENT]);
        }
    }

    public function down(): void
    {
        // Legacy states were merged, so their original values cannot be restored safely.
    }
};
