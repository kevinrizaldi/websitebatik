<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\RajaOngkirService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengirimanController extends Controller
{
    /**
     * Display eco-logistics and shipping management console.
     */
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $search = trim((string) $request->input('search', ''));
        $ekspedisiFilter = $request->input('ekspedisi', 'all');
        $statusFilter = $request->input('status', 'all');

        $query = Order::with(['items.produk', 'user', 'shipment'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhere('no_resi', 'like', "%{$search}%")
                    ->orWhereHas('shipment', function ($sq) use ($search): void {
                        $sq->where('no_resi', 'like', "%{$search}%")
                            ->orWhere('ekspedisi', 'like', "%{$search}%");
                    });
            });
        }

        if ($ekspedisiFilter !== 'all' && $ekspedisiFilter !== '') {
            $query->where(function ($q) use ($ekspedisiFilter): void {
                $q->where('metode_pembayaran', 'like', "%{$ekspedisiFilter}%")
                    ->orWhereHas('shipment', function ($sq) use ($ekspedisiFilter): void {
                        $sq->where('ekspedisi', 'like', "%{$ekspedisiFilter}%");
                    });
            });
        }

        if ($statusFilter === 'belum_dikirim') {
            $query->where(function ($q): void {
                $q->whereIn('status', [Order::STATUS_WAITING_PROCESS, Order::STATUS_PROCESSING])
                    ->where(function ($sub): void {
                        $sub->whereNull('no_resi')->orWhere('no_resi', '');
                    });
            });
        } elseif ($statusFilter === 'siap_serah') {
            $query->where(function ($q): void {
                $q->where('status', Order::STATUS_PROCESSING)
                    ->whereNotNull('no_resi')
                    ->where('no_resi', '!=', '');
            });
        } elseif ($statusFilter === 'dalam_perjalanan') {
            $query->where('status', Order::STATUS_SHIPPED);
        } elseif ($statusFilter === 'diterima') {
            $query->where('status', Order::STATUS_COMPLETED);
        }

        if ($request->input('export') === 'csv') {
            $exportOrders = $query->get();
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="manifest-pengiriman-'.date('YmdHis').'.csv"',
            ];

            return response()->stream(function () use ($exportOrders) {
                $handle = fopen('php://output', 'w');
                fputs($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['No Pesanan', 'Tanggal', 'Penerima', 'Alamat', 'Ekspedisi / Kurir', 'No Resi', 'Status']);

                foreach ($exportOrders as $ord) {
                    $courier = $ord->shipment->courier ?? $ord->payment_method ?? 'Ekspedisi';
                    $resi = $ord->tracking_number ?? $ord->shipment->tracking_number ?? $ord->shipment->no_resi ?? '-';
                    fputcsv($handle, [
                        $ord->code,
                        $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '-',
                        $ord->customer_name,
                        $ord->address,
                        $courier,
                        $resi,
                        $ord->status,
                    ]);
                }
                fclose($handle);
            }, 200, $headers);
        }

        $perPage = (int) $request->input('per_page', 5);
        if (! in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 5;
        }

        $orders = $query->paginate($perPage)->withQueryString();

        // Count metrics for cards & tabs
        $totalShipments = Order::count();
        $siapDikemasCount = Order::whereIn('status', [Order::STATUS_WAITING_PROCESS, Order::STATUS_PROCESSING])
            ->where(function ($sub): void {
                $sub->whereNull('no_resi')->orWhere('no_resi', '');
            })->count();

        $siapSerahCount = Order::where('status', Order::STATUS_PROCESSING)
            ->whereNotNull('no_resi')
            ->where('no_resi', '!=', '')
            ->count();

        $dalamPerjalananCount = Order::where('status', Order::STATUS_SHIPPED)->count();
        $diterimaCount = Order::where('status', Order::STATUS_COMPLETED)->count();

        $originInfo = app(RajaOngkirService::class)->getOriginInfo();

        return view('admin.pengiriman.index', [
            'orders' => $orders,
            'search' => $search,
            'ekspedisiFilter' => $ekspedisiFilter,
            'statusFilter' => $statusFilter,
            'perPage' => $perPage,
            'originInfo' => $originInfo,
            'totalShipments' => $totalShipments,
            'siapDikemasCount' => $siapDikemasCount,
            'siapSerahCount' => $siapSerahCount,
            'dalamPerjalananCount' => $dalamPerjalananCount,
            'diterimaCount' => $diterimaCount,
        ]);
    }
}
