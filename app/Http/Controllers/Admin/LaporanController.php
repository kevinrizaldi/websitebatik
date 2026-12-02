<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\OrderStatus;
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
        'sales_summary' => 'Rekap Penjualan',
        'sales_daily' => 'Penjualan Harian',
        'sales_weekly' => 'Penjualan Mingguan',
        'sales_monthly' => 'Penjualan Bulanan',
        'sales_yearly' => 'Penjualan Tahunan',
        'transactions_detail' => 'Detail Transaksi',
        'products_best_selling' => 'Produk Terlaris',
        'payment_methods' => 'Metode Pembayaran',
        'stock_inventory' => 'Stok & Inventori',
    ];

    private const REPORT_OPTIONS = [
        'sales_summary' => 'Rekap Penjualan',
        'transactions_detail' => 'Detail Transaksi',
        'products_best_selling' => 'Produk Terlaris',
        'stock_inventory' => 'Stok & Inventori',
    ];

    private const STATUS_OPTIONS = [
        OrderStatus::WAITING_FOR_PAYMENT,
        OrderStatus::WAITING_FOR_PROCESSING,
        OrderStatus::PROCESSING,
        OrderStatus::SHIPPED,
        OrderStatus::COMPLETED,
    ];

    private const STATUS_FILTER_REPORTS = ['sales_summary', 'transactions_detail'];

    private const CANCELLED_STATUSES = [Order::STATUS_CANCELLED];

    public function index(Request $request): View
    {
        $report = $this->buildReport($request);
        $report['riwayatLaporan'] = Schema::hasTable('laporan')
            ? Laporan::latest()->take(10)->get()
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
        $statusRule = in_array($request->input('report'), self::STATUS_FILTER_REPORTS, true)
            ? 'nullable|string|max:50'
            : 'nullable';

        $validated = $request->validate([
            'report' => 'nullable|in:'.implode(',', array_keys(self::REPORT_TITLES)),
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'status' => $statusRule,
        ]);

        $reportType = $validated['report'] ?? 'sales_summary';
        $today = Carbon::today();
        $defaultStartDate = match ($reportType) {
            'sales_summary' => $today->copy()->startOfMonth(),
            'sales_weekly' => $today->copy()->startOfWeek(Carbon::MONDAY),
            'sales_monthly', 'transactions_detail', 'products_best_selling', 'payment_methods' => $today->copy()->startOfMonth(),
            'sales_yearly' => $today->copy()->startOfYear(),
            default => $today->copy(),
        };
        $startDate = $validated['start_date'] ?? $defaultStartDate->toDateString();
        $endDate = $validated['end_date'] ?? $today->toDateString();
        $status = in_array($reportType, self::STATUS_FILTER_REPORTS, true)
            ? (isset($validated['status']) ? OrderStatus::normalize($validated['status']) : null)
            : null;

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
            'reportOptions' => self::REPORT_OPTIONS,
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

        $groupedOrders = $reportType === 'sales_summary'
            ? collect(['summary' => $orders])
            : $orders->groupBy(function (Order $order) use ($reportType): string {
                $date = $order->created_at;

                return match ($reportType) {
                    'sales_daily' => $date->format('Y-m-d'),
                    'sales_weekly' => $date->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
                    'sales_monthly' => $date->format('Y-m'),
                    default => $date->format('Y'),
                };
            });

        $rows = $groupedOrders->map(function ($periodOrders, string $periodKey) use ($reportType, $startDate, $endDate): array {
            $periodLabel = match ($reportType) {
                'sales_summary' => Carbon::parse($startDate)->format('d/m/Y').' s.d. '.Carbon::parse($endDate)->format('d/m/Y'),
                'sales_daily' => Carbon::parse($periodKey)->format('d/m/Y'),
                'sales_weekly' => Carbon::parse($periodKey)->format('d/m/Y').' s.d. '.Carbon::parse($periodKey)->endOfWeek(Carbon::SUNDAY)->format('d/m/Y'),
                'sales_monthly' => Carbon::parse($periodKey)->format('m/Y'),
                default => Carbon::parse($periodKey)->format('Y'),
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
                'pesanan.status',
                'pesanan.total_harga',
                'pesanan.created_at',
            ]);

        $rows = $orders->map(function (Order $order): array {
            $method = $order->payment_method ?: '-';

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
            ->leftJoin('produk', 'item_pesanan.kode_produk', '=', 'produk.kode_produk')
            ->where(function ($query): void {
                Order::constrainPaidOrders($query);
            })
            ->when($startDate, fn ($query) => $query->whereDate('pesanan.created_at', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('pesanan.created_at', '<=', $endDate))
            ->when($status, fn ($query) => $query->where('pesanan.status', $status))
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->get([
                'item_pesanan.kode_produk',
                'item_pesanan.nama_produk',
                'item_pesanan.harga',
                'item_pesanan.jumlah',
                'item_pesanan.subtotal',
                'produk.kode_produk as product_code',
                'produk.nama as product_master_name',
                'produk.kategori as product_category',
                'produk.stok as product_stock',
            ]);

        $rows = $items->groupBy(function ($item): string {
            $kode = $item->kode_produk ?: $item->product_code;
            if (! empty($kode)) {
                return 'id-'.$kode;
            }
            $baseName = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', (string) ($item->product_name ?? 'unknown')));

            return 'name-'.($baseName !== '' ? $baseName : 'unknown');
        })->map(function ($grouped): array {
            $first = $grouped->first();
            $qtySold = (int) $grouped->sum('quantity');
            $revenue = (float) $grouped->sum(function ($item): float {
                $sub = (float) $item->subtotal;

                return $sub > 0 ? $sub : ((float) $item->price * (int) $item->quantity);
            });
            $fallbackName = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', (string) ($first->product_name ?? '')));

            return [
                'product_name' => $first->product_master_name ?: ($fallbackName !== '' ? $fallbackName : ($first->product_name ?? 'Produk Dihapus')),
                'kode_produk' => $first->product_code ?? $first->kode_produk ?? '-',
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
                ['key' => 'kode_produk', 'label' => 'Kode Produk'],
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
            ->get(['pesanan.metode_pembayaran', 'pesanan.total_harga']);

        $rows = $orders->groupBy(function (Order $order): string {
            $method = $order->payment_method ?: 'Lainnya';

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
            ->get(['kode_produk', 'nama', 'kategori', 'harga', 'stok', 'status']);

        $rows = $products->map(function (Product $product): array {
            $stock = (int) $product->stock;
            $stockStatus = match (true) {
                $stock <= 0 => 'Habis',
                $stock <= Product::LOW_STOCK_THRESHOLD => 'Menipis',
                default => 'Aman',
            };

            return [
                'kode_produk' => $product->kode_produk ?? '-',
                'name' => $product->name,
                'category' => $product->category ?? '-',
                'price' => (float) $product->price,
                'stock' => $stock,
                'stock_status' => $stockStatus,
            ];
        })->all();

        return [
            'columns' => [
                ['key' => 'kode_produk', 'label' => 'Kode Produk'],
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

    private function recordLaporan(array $report, string $format): ?Laporan
    {
        if (! Schema::hasTable('laporan')) {
            return null;
        }

        return Laporan::create([
            'jenis_laporan' => $report['reportType'],
            'judul' => $report['title'],
            'tanggal_mulai' => $report['startDate'] ?? null,
            'tanggal_akhir' => $report['endDate'] ?? null,
            'filter_status' => $report['status'] ?? null,
            'format' => $format,
            'total_pesanan' => $report['summary']['total_orders'] ?? 0,
            'total_pendapatan' => $report['totalRevenue'] ?? ($report['summary']['total_revenue'] ?? 0),
        ]);
    }

    private function applyOrderFilters(Builder $query, ?string $startDate, ?string $endDate, ?string $status): Builder
    {
        $query = $this->applyDateFilters($query, 'pesanan.created_at', $startDate, $endDate);

        if ($status === null) {
            Order::constrainPaidOrders($query);

            return $query;
        }

        return $query
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->where('pesanan.status', $status);
    }

    private function applyDateFilters(Builder $query, string $column, ?string $startDate, ?string $endDate): Builder
    {
        return $query
            ->when($startDate, fn ($query) => $query->whereDate($column, '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate($column, '<=', $endDate));
    }
}
