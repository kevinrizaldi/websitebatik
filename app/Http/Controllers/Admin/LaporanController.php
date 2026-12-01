<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    private const REPORT_TITLES = [
        'sales_daily' => 'Penjualan Harian',
        'sales_weekly' => 'Penjualan Mingguan',
        'sales_monthly' => 'Penjualan Bulanan',
        'sales_yearly' => 'Penjualan Tahunan',
        'transactions_detail' => 'Detail Transaksi',
        'products_best_selling' => 'Produk Terlaris',
        'payment_methods' => 'Metode Pembayaran',
        'stock_inventory' => 'Stok & Inventori',
    ];

    private const REPORT_GROUPS = [
        'Rekap Penjualan' => [
            'sales_daily' => 'Penjualan Harian',
            'sales_weekly' => 'Penjualan Mingguan',
            'sales_monthly' => 'Penjualan Bulanan',
            'sales_yearly' => 'Penjualan Tahunan',
        ],
        'Laporan Detail & Operasional' => [
            'transactions_detail' => 'Detail Transaksi',
            'products_best_selling' => 'Produk Terlaris',
            'payment_methods' => 'Metode Pembayaran',
            'stock_inventory' => 'Stok & Inventori',
        ],
    ];

    private const STATUS_OPTIONS = [
        Order::STATUS_UNPAID,
        Order::STATUS_WAITING,
        Order::STATUS_WAITING_PROCESS,
        Order::STATUS_PROCESSING,
        Order::STATUS_PAID,
        'Selesai',
    ];

    private const CANCELLED_STATUSES = ['Batal', 'Dibatalkan'];

    public function index(Request $request): View
    {
        $report = $this->buildReport($request);
        $report['riwayatLaporan'] = Schema::hasTable('laporan')
            ? Laporan::with('user:id_pengguna,nama')->latest()->take(10)->get()
            : collect();

        return view('admin.laporan.index', $report);
    }

    public function destroy(Laporan $laporan): RedirectResponse
    {
        $laporan->delete();

        return back()->with('success', 'Riwayat laporan berhasil dihapus.');
    }

    public function print(Request $request): View
    {
        $report = $this->buildReport($request);
        $this->recordLaporan($report, 'print');

        return view('admin.laporan.print', $report);
    }

    public function export(Request $request, string $format): Response|StreamedResponse|View
    {
        abort_unless(in_array($format, ['pdf', 'excel', 'csv'], true), 404);

        $report = $this->buildReport($request);
        $this->recordLaporan($report, $format);

        if ($format === 'pdf') {
            return view('admin.laporan.print', $report);
        }

        $filename = Str::slug($report['title']).'-'.now()->format('Ymd-His');

        if ($format === 'excel') {
            return response()->view('admin.laporan.excel', $report)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="'.$filename.'.xls"');
        }

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, array_column($report['columns'], 'label'), ',', '"', '');

            foreach ($report['rows'] as $row) {
                $values = array_map(function (array $column) use ($row): mixed {
                    $value = $row[$column['key']] ?? '';

                    if (is_string($value) && preg_match('/^[=+@\-\t\r]/u', $value)) {
                        return "'".$value;
                    }

                    return $value;
                }, $report['columns']);

                fputcsv($output, $values, ',', '"', '');
            }

            fclose($output);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buildReport(Request $request): array
    {
        $validated = $request->validate([
            'report' => 'nullable|in:'.implode(',', array_keys(self::REPORT_TITLES)),
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'status' => 'nullable|string|max:50',
        ]);

        $reportType = $validated['report'] ?? 'sales_daily';
        $today = Carbon::today();
        $defaultStartDate = match ($reportType) {
            'sales_weekly' => $today->copy()->startOfWeek(Carbon::MONDAY),
            'sales_monthly', 'transactions_detail', 'products_best_selling', 'payment_methods' => $today->copy()->startOfMonth(),
            'sales_yearly' => $today->copy()->startOfYear(),
            default => $today->copy(),
        };
        $startDate = $validated['start_date'] ?? $defaultStartDate->toDateString();
        $endDate = $validated['end_date'] ?? $today->toDateString();
        $status = $validated['status'] ?? null;

        $summary = $this->buildSummary($startDate, $endDate, $status);

        $reportData = match ($reportType) {
            'transactions_detail' => $this->transactionsDetailReport($startDate, $endDate, $status),
            'products_best_selling' => $this->productsBestSellingReport($startDate, $endDate, $status),
            'payment_methods' => $this->paymentMethodsReport($startDate, $endDate, $status),
            'stock_inventory' => $this->stockInventoryReport(),
            default => $this->salesReport($reportType, $startDate, $endDate, $status),
        };

        return array_merge($reportData, [
            'reportType' => $reportType,
            'reportOptions' => self::REPORT_GROUPS,
            'statusOptions' => self::STATUS_OPTIONS,
            'title' => self::REPORT_TITLES[$reportType],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'status' => $status,
            'recordCount' => count($reportData['rows']),
            'summary' => $summary,
        ]);
    }

    /**
     * @return array{
     *     total_orders: int,
     *     items_sold: int,
     *     total_revenue: float,
     *     average_order_value: float
     * }
     */
    private function buildSummary(?string $startDate, ?string $endDate, ?string $status): array
    {
        $orders = $this->applyOrderFilters(Order::query(), $startDate, $endDate, $status)
            ->withSum('items as total_items_qty', 'jumlah')
            ->get(['pesanan.id_pesanan', 'pesanan.total_harga']);

        $totalOrders = $orders->count();
        $totalRevenue = (float) $orders->sum(fn (Order $order): float => (float) $order->total_price);
        $itemsSold = (int) $orders->sum(fn (Order $order): int => (int) ($order->total_items_qty ?? 0));

        return [
            'total_orders' => $totalOrders,
            'items_sold' => $itemsSold,
            'total_revenue' => $totalRevenue,
            'average_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0.0,
        ];
    }

    private function salesReport(string $reportType, ?string $startDate, ?string $endDate, ?string $status): array
    {
        $orders = $this->applyOrderFilters(Order::query(), $startDate, $endDate, $status)
            ->withSum('items as total_items_qty', 'jumlah')
            ->orderBy('pesanan.created_at')
            ->get(['pesanan.id_pesanan', 'pesanan.total_harga', 'pesanan.created_at']);

        $rows = $orders->groupBy(function (Order $order) use ($reportType): string {
            $date = $order->created_at;

            return match ($reportType) {
                'sales_daily' => $date->format('Y-m-d'),
                'sales_weekly' => $date->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
                'sales_monthly' => $date->format('Y-m'),
                default => $date->format('Y'),
            };
        })->map(function ($periodOrders, string $periodKey) use ($reportType): array {
            $periodDate = Carbon::parse($periodKey);
            $periodLabel = match ($reportType) {
                'sales_daily' => $periodDate->format('d/m/Y'),
                'sales_weekly' => $periodDate->format('d/m/Y').' s.d. '.$periodDate->copy()->endOfWeek(Carbon::SUNDAY)->format('d/m/Y'),
                'sales_monthly' => $periodDate->format('m/Y'),
                default => $periodDate->format('Y'),
            };

            $itemsSold = (int) $periodOrders->sum(fn (Order $order): int => (int) ($order->total_items_qty ?? 0));
            $revenue = (float) $periodOrders->sum(fn (Order $order): float => (float) $order->total_price);

            return [
                'period' => $periodLabel,
                'order_count' => $periodOrders->count(),
                'items_sold' => $itemsSold,
                'revenue' => $revenue,
            ];
        })->values()->all();

        return [
            'columns' => [
                ['key' => 'period', 'label' => 'Periode'],
                ['key' => 'order_count', 'label' => 'Jumlah Pesanan', 'type' => 'number'],
                ['key' => 'items_sold', 'label' => 'Item Terjual', 'type' => 'number'],
                ['key' => 'revenue', 'label' => 'Pendapatan', 'type' => 'currency'],
            ],
            'rows' => $rows,
            'totalRevenue' => array_sum(array_column($rows, 'revenue')),
        ];
    }

    private function transactionsDetailReport(?string $startDate, ?string $endDate, ?string $status): array
    {
        $orders = $this->applyOrderFilters(Order::query(), $startDate, $endDate, $status)
            ->withSum('items as total_items_qty', 'jumlah')
            ->latest('pesanan.created_at')
            ->get([
                'pesanan.id_pesanan',
                'pesanan.kode_pesanan',
                'pesanan.nama_pelanggan',
                'pesanan.metode_pembayaran',
                'pesanan.tipe_pembayaran',
                'pesanan.status',
                'pesanan.total_harga',
                'pesanan.created_at',
            ]);

        $rows = $orders->map(function (Order $order): array {
            $method = $order->payment_type ?: $order->payment_method ?: '-';

            return [
                'code' => $order->code,
                'created_at' => $order->created_at?->format('d/m/Y H:i') ?? '-',
                'customer_name' => $order->customer_name,
                'payment_method' => Str::headline((string) $method),
                'status' => $order->status,
                'items_count' => (int) ($order->total_items_qty ?? 0),
                'total_price' => (float) $order->total_price,
            ];
        })->all();

        $totalRevenue = (float) $orders->sum(fn (Order $order): float => (float) $order->total_price);

        return [
            'columns' => [
                ['key' => 'code', 'label' => 'Kode Order'],
                ['key' => 'created_at', 'label' => 'Tanggal'],
                ['key' => 'customer_name', 'label' => 'Pelanggan'],
                ['key' => 'payment_method', 'label' => 'Metode Bayar'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'items_count', 'label' => 'Item', 'type' => 'number'],
                ['key' => 'total_price', 'label' => 'Total', 'type' => 'currency'],
            ],
            'rows' => $rows,
            'totalRevenue' => $totalRevenue,
        ];
    }

    private function productsBestSellingReport(?string $startDate, ?string $endDate, ?string $status): array
    {
        $items = OrderItem::query()
            ->join('pesanan', 'item_pesanan.pesanan_id', '=', 'pesanan.id_pesanan')
            ->leftJoin('produk', 'item_pesanan.produk_id', '=', 'produk.id_produk')
            ->when($startDate, fn ($query) => $query->whereDate('pesanan.created_at', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('pesanan.created_at', '<=', $endDate))
            ->when($status, fn ($query) => $query->where('pesanan.status', $status))
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->get([
                'item_pesanan.produk_id',
                'item_pesanan.nama_produk',
                'item_pesanan.harga',
                'item_pesanan.jumlah',
                'item_pesanan.subtotal',
                'produk.sku as product_sku',
                'produk.kategori as product_category',
                'produk.stok as product_stock',
            ]);

        $rows = $items->groupBy(function ($item): string {
            return $item->product_id ? 'id-'.$item->product_id : 'name-'.($item->product_name ?? 'unknown');
        })->map(function ($grouped): array {
            $first = $grouped->first();
            $qtySold = (int) $grouped->sum('quantity');
            $revenue = (float) $grouped->sum(function ($item): float {
                $sub = (float) $item->subtotal;

                return $sub > 0 ? $sub : ((float) $item->price * (int) $item->quantity);
            });

            return [
                'product_name' => $first->product_name ?? 'Produk Dihapus',
                'sku' => $first->product_sku ?? '-',
                'category' => $first->product_category ?? '-',
                'price' => (float) ($first->price ?? 0),
                'qty_sold' => $qtySold,
                'stock' => $first->product_stock !== null ? (int) $first->product_stock : 0,
                'revenue' => $revenue,
            ];
        })->sortByDesc('qty_sold')->values()->all();

        return [
            'columns' => [
                ['key' => 'product_name', 'label' => 'Produk'],
                ['key' => 'sku', 'label' => 'SKU'],
                ['key' => 'category', 'label' => 'Kategori'],
                ['key' => 'price', 'label' => 'Harga Satuan', 'type' => 'currency'],
                ['key' => 'qty_sold', 'label' => 'Terjual', 'type' => 'number'],
                ['key' => 'stock', 'label' => 'Sisa Stok', 'type' => 'number'],
                ['key' => 'revenue', 'label' => 'Total Omzet', 'type' => 'currency'],
            ],
            'rows' => $rows,
            'totalRevenue' => array_sum(array_column($rows, 'revenue')),
        ];
    }

    private function paymentMethodsReport(?string $startDate, ?string $endDate, ?string $status): array
    {
        $orders = $this->applyOrderFilters(Order::query(), $startDate, $endDate, $status)
            ->get(['pesanan.metode_pembayaran', 'pesanan.tipe_pembayaran', 'pesanan.total_harga']);

        $rows = $orders->groupBy(function (Order $order): string {
            $method = $order->payment_type ?: $order->payment_method ?: 'Lainnya';

            return Str::headline((string) $method);
        })->map(function ($methodOrders, string $methodName): array {
            return [
                'payment_method' => $methodName,
                'total_orders' => $methodOrders->count(),
                'revenue' => (float) $methodOrders->sum(fn (Order $order): float => (float) $order->total_price),
            ];
        })->sortByDesc('revenue')->values()->all();

        return [
            'columns' => [
                ['key' => 'payment_method', 'label' => 'Metode Pembayaran'],
                ['key' => 'total_orders', 'label' => 'Jumlah Transaksi', 'type' => 'number'],
                ['key' => 'revenue', 'label' => 'Total Nominal', 'type' => 'currency'],
            ],
            'rows' => $rows,
            'totalRevenue' => array_sum(array_column($rows, 'revenue')),
        ];
    }

    private function stockInventoryReport(): array
    {
        $products = Product::query()
            ->orderBy('stok')
            ->orderBy('nama')
            ->get(['sku', 'nama', 'kategori', 'harga', 'stok', 'status']);

        $rows = $products->map(function (Product $product): array {
            $stock = (int) $product->stock;
            $stockStatus = match (true) {
                $stock <= 0 => 'Habis',
                $stock <= Product::LOW_STOCK_THRESHOLD => 'Menipis',
                default => 'Aman',
            };

            return [
                'sku' => $product->sku ?? '-',
                'name' => $product->name,
                'category' => $product->category ?? '-',
                'price' => (float) $product->price,
                'stock' => $stock,
                'stock_status' => $stockStatus,
            ];
        })->all();

        return [
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU'],
                ['key' => 'name', 'label' => 'Nama Produk'],
                ['key' => 'category', 'label' => 'Kategori'],
                ['key' => 'price', 'label' => 'Harga', 'type' => 'currency'],
                ['key' => 'stock', 'label' => 'Stok', 'type' => 'number'],
                ['key' => 'stock_status', 'label' => 'Status Stok'],
            ],
            'rows' => $rows,
            'totalRevenue' => null,
        ];
    }

    private function recordLaporan(array $report, string $format, ?string $catatan = null): ?Laporan
    {
        if (! Schema::hasTable('laporan')) {
            return null;
        }

        return Laporan::create([
            'pengguna_id' => auth()->id(),
            'kode_laporan' => 'LAP-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
            'jenis_laporan' => $report['reportType'],
            'judul' => $report['title'],
            'tanggal_mulai' => $report['startDate'] ?? null,
            'tanggal_akhir' => $report['endDate'] ?? null,
            'filter_status' => $report['status'] ?? null,
            'format' => $format,
            'total_baris' => $report['recordCount'],
            'total_pesanan' => $report['summary']['total_orders'] ?? 0,
            'total_pendapatan' => $report['totalRevenue'] ?? ($report['summary']['total_revenue'] ?? 0),
            'ringkasan' => $report['summary'] ?? null,
            'catatan' => $catatan,
        ]);
    }

    private function applyOrderFilters(Builder $query, ?string $startDate, ?string $endDate, ?string $status): Builder
    {
        return $this->applyDateFilters($query, 'pesanan.created_at', $startDate, $endDate)
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->when($status, fn ($q) => $q->where('pesanan.status', $status));
    }

    private function applyDateFilters(Builder $query, string $column, ?string $startDate, ?string $endDate): Builder
    {
        return $query
            ->when($startDate, fn ($query) => $query->whereDate($column, '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate($column, '<=', $endDate));
    }
}
