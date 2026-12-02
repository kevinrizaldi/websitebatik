<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    /**
     * Display payments & bank mutation reconciliation page.
     */
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status', 'all');

        $query = Order::with(['items.produk', 'user'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('metode_pembayaran', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'pending') {
            $query->paymentPending();
        } elseif ($statusFilter === 'success') {
            $query->paid();
        } elseif ($statusFilter === 'failed') {
            $query->paymentFailed();
        }

        if ($request->input('export') === 'csv') {
            $exportOrders = $query->get();
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="rekap-pembayaran-'.date('YmdHis').'.csv"',
            ];

            return response()->stream(function () use ($exportOrders) {
                $handle = fopen('php://output', 'w');
                fputs($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['No Pesanan', 'Tanggal', 'Pelanggan', 'Metode Pembayaran', 'Total Tagihan (Rp)', 'Status']);

                foreach ($exportOrders as $ord) {
                    fputcsv($handle, [
                        $ord->code,
                        $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '-',
                        $ord->customer_name,
                        $ord->payment_method ?? 'Midtrans Gateway',
                        $ord->total_price,
                        $ord->status,
                    ]);
                }
                fclose($handle);
            }, 200, $headers);
        }

        $orders = $query->paginate(10)->withQueryString();

        // Calculate KPI values
        $pendingCount = Order::paymentPending()->count();
        $pendingAmount = (float) Order::paymentPending()->sum('total_harga');

        $successCount = Order::paid()->count();
        $successAmount = (float) Order::paid()->sum('total_harga');

        $failedCount = Order::paymentFailed()->count();
        $failedAmount = (float) Order::paymentFailed()->sum('total_harga');

        $gatewayAmount = (float) Payment::whereIn('status_pembayaran', [Payment::STATUS_PAID, 'settlement', 'capture'])->sum('jumlah_bayar');
        $gatewayCount = Payment::whereIn('status_pembayaran', [Payment::STATUS_PAID, 'settlement', 'capture'])->count() ?: $successCount;
        $totalPayments = Order::count();

        return view('admin.pembayaran.index', [
            'orders' => $orders,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'pendingCount' => $pendingCount,
            'pendingAmount' => $pendingAmount,
            'gatewayAmount' => $gatewayAmount,
            'gatewayCount' => $gatewayCount,
            'successCount' => $successCount,
            'successAmount' => $successAmount,
            'failedCount' => $failedCount,
            'failedAmount' => $failedAmount,
            'totalPayments' => $totalPayments,
        ]);
    }

    /**
     * Sinkronisasi massal status transaksi Midtrans untuk pesanan pending/aktif.
     */
    public function sync(Request $request)
    {
        try {
            /** @var MidtransService $midtransService */
            $midtransService = app(MidtransService::class);
            $pendingOrders = Order::paymentPending()
                ->latest()
                ->take(20)
                ->get();

            $updatedCount = 0;
            foreach ($pendingOrders as $order) {
                if ($midtransService->refreshFromMidtrans($order)) {
                    $updatedCount++;
                }
            }

            return redirect()->back()->with('success', 'Sinkronisasi gateway Midtrans selesai diperiksa.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'sync' => 'Gagal menyinkronkan gateway Midtrans: '.$e->getMessage(),
            ]);
        }
    }
}
