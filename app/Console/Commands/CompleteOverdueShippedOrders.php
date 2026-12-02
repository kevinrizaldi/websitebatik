<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderLifecycleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompleteOverdueShippedOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:complete-overdue {--days=7 : Jumlah hari setelah dikirim sebelum otomatis selesai}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis menyelesaikan pesanan berstatus Dikirim yang telah melewati batas hari pengiriman tanpa konfirmasi pembeli.';

    /**
     * Execute the console command.
     */
    public function handle(OrderLifecycleService $lifecycle): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $completedCount = 0;

        Order::query()
            ->where('status', Order::STATUS_SHIPPED)
            ->whereNull('tanggal_pengajuan_batal')
            ->where(function ($query) use ($cutoff): void {
                $query->whereHas('pengiriman', function ($q) use ($cutoff): void {
                    $q->whereNotNull('tanggal_kirim')
                        ->where('tanggal_kirim', '<', $cutoff);
                })->orWhere(function ($q) use ($cutoff): void {
                    $q->whereDoesntHave('pengiriman', function ($sub): void {
                        $sub->whereNotNull('tanggal_kirim');
                    })->where('updated_at', '<', $cutoff);
                });
            })
            ->chunkById(50, function ($orders) use ($lifecycle, $days, &$completedCount): void {
                foreach ($orders as $order) {
                    $done = DB::transaction(function () use ($order, $lifecycle): bool {
                        /** @var Order|null $locked */
                        $locked = Order::whereKey($order->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $locked || $locked->status !== Order::STATUS_SHIPPED || $locked->tanggal_pengajuan_batal !== null) {
                            return false;
                        }

                        return $lifecycle->confirmReceived($locked);
                    });

                    if ($done) {
                        $completedCount++;
                        Log::info('orders:complete-overdue: auto-completed shipped order', [
                            'order_id' => $order->id,
                            'days' => $days,
                        ]);
                    }
                }
            });

        $this->info("Selesai memproses: {$completedCount} pesanan ditandai Selesai.");

        return Command::SUCCESS;
    }
}
