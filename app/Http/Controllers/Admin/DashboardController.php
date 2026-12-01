<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const CANCELLED_STATUSES = ['Batal', 'Dibatalkan'];

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user?->isAdmin()) {
            return redirect()->route('home');
        }

        $today = Carbon::today();
        $chartYearOptions = $this->salesYears($today->year);
        $validated = $request->validate([
            'year' => ['nullable', 'integer', Rule::in($chartYearOptions)],
        ]);
        $chartYear = (int) ($validated['year'] ?? $today->year);
        $categories = Category::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']);
        $categorySalesSeries = $this->categorySalesByMonth($chartYear, $categories);
        $maxCategoryUnits = collect($categorySalesSeries)
            ->flatMap(fn (array $series): array => $series['monthly'])
            ->max() ?? 0;
        $chartMaxUnits = max(5, (int) (ceil($maxCategoryUnits / 5) * 5));
        $chartAxisTicks = range(0, $chartMaxUnits, 5);
        $totalUnitsSold = collect($categorySalesSeries)
            ->sum(fn (array $series): int => array_sum($series['monthly']));

        $totalRevenueSold = collect($categorySalesSeries)
            ->sum(fn (array $series): float => (float) array_sum($series['monthly_revenue']));
        $maxCategoryRevenue = collect($categorySalesSeries)
            ->flatMap(fn (array $series): array => $series['monthly_revenue'])
            ->max() ?? 0;
        $chartMaxRevenue = $this->calculateMaxRevenueAxis((float) $maxCategoryRevenue);
        $chartRevenueAxisTicks = $this->calculateRevenueTicks($chartMaxRevenue);
        $chartMonths = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $chartMonthLabels = [
            'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        $salesToday = $this->salesTotal($today->copy()->startOfDay(), $today->copy()->endOfDay());
        $salesThisMonth = $this->salesTotal($today->copy()->startOfMonth(), $today->copy()->endOfMonth());
        $totalOrders = Order::count();
        $ordersToProcess = Order::whereIn('status', ['Diproses', 'Sudah Dibayar', 'Menunggu Verifikasi'])->count();
        $totalProducts = Product::count();
        $newProductsThisMonth = Product::whereMonth('created_at', $today->month)->whereYear('created_at', $today->year)->count();
        $lowStockProducts = Product::whereBetween('stok', [1, Product::LOW_STOCK_THRESHOLD])->count();
        $outOfStockProducts = Product::where('stok', '<=', 0)->count();
        $averageRating = (float) (Review::where('status', 'Disetujui')->avg('rating') ?? 0);
        $reviewsToApprove = Review::where('status', 'Menunggu')->count();

        // Real order growth: this month vs last month
        $ordersThisMonth = Order::whereMonth('created_at', $today->month)->whereYear('created_at', $today->year)->count();
        $ordersLastMonth = Order::whereMonth('created_at', $today->copy()->subMonth()->month)->whereYear('created_at', $today->copy()->subMonth()->year)->count();
        $orderGrowthPercent = $ordersLastMonth > 0
            ? round((($ordersThisMonth - $ordersLastMonth) / $ordersLastMonth) * 100)
            : ($ordersThisMonth > 0 ? 100 : 0);

        // Real repeat buyers percentage
        $buyersCount = Order::distinct('pengguna_id')->whereNotNull('pengguna_id')->count('pengguna_id');
        $repeatBuyersCount = Order::select('pengguna_id')
            ->whereNotNull('pengguna_id')
            ->groupBy('pengguna_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();
        $repeatBuyerPercent = $buyersCount > 0 ? round(($repeatBuyersCount / $buyersCount) * 100) : 0;

        // Real sales target percentage
        $monthlySalesTarget = 50000000;
        $targetPercentage = $monthlySalesTarget > 0 ? min(100, round(($salesThisMonth / $monthlySalesTarget) * 100, 1)) : 0;

        $productIdExpression = 'COALESCE(produk.id_produk, 0)';
        $productNameExpression = "COALESCE(NULLIF(produk.nama, ''), NULLIF(item_pesanan.nama_produk, ''), 'Produk dihapus')";
        $topProductRows = DB::table('item_pesanan')
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'item_pesanan.pesanan_id')
            ->leftJoin('produk', 'produk.id_produk', '=', 'item_pesanan.produk_id')
            ->where(function ($q): void {
                $q->where('pesanan.status_pembayaran', Order::PAYMENT_PAID)
                    ->orWhereIn('pesanan.status', Order::PAID_STATUSES);
            })
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->where(function ($query): void {
                $query->whereNull('pesanan.status_pembayaran')
                    ->orWhereNotIn('pesanan.status_pembayaran', [
                        Order::PAYMENT_FAILED,
                        Order::PAYMENT_CANCELLED,
                        Order::PAYMENT_EXPIRED,
                    ]);
            })
            ->selectRaw("{$productIdExpression} as product_id")
            ->selectRaw("{$productNameExpression} as produk_name")
            ->selectRaw('SUM(item_pesanan.jumlah) as units_sold')
            ->selectRaw('SUM(item_pesanan.subtotal) as sales_total')
            ->groupByRaw($productIdExpression)
            ->groupByRaw($productNameExpression)
            ->orderByDesc('units_sold')
            ->orderBy('produk_name')
            ->limit(5)
            ->get();

        $productDetails = Product::query()
            ->with('kategoriRelasi')
            ->whereIn('id_produk', $topProductRows->pluck('product_id')->filter()->unique())
            ->get()
            ->keyBy('id_produk');

        $topProducts = $topProductRows->map(function ($item) use ($productDetails) {
            $product = $productDetails->get((int) $item->product_id);
            $item->produk = $product;
            $item->produk_name = $product?->nama ?? $item->produk_name;
            $item->stok = $product?->stok ?? 0;
            $item->kategori_nama = $product?->kategoriRelasi?->nama_kategori ?? $product?->kategori ?? 'Koleksi Batik';
            $item->gambar = $product?->gambar;
            $item->gambar_url = $product?->gambar_url ?? asset('images/beranda/cloth-fabric.jpg');

            return $item;
        });

        $recentOrders = Order::query()
            ->select(['id_pesanan', 'kode_pesanan', 'nama_pelanggan', 'created_at', 'total_harga', 'status'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id_pesanan')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'isAdminDashboard' => true,
            'salesThisMonth' => $salesThisMonth,
            'salesToday' => $salesToday,
            'totalOrders' => $totalOrders,
            'ordersToProcess' => $ordersToProcess,
            'totalProducts' => $totalProducts,
            'newProductsThisMonth' => $newProductsThisMonth,
            'lowStockProducts' => $lowStockProducts,
            'outOfStockProducts' => $outOfStockProducts,
            'averageRating' => $averageRating,
            'reviewsToApprove' => $reviewsToApprove,
            'orderGrowthPercent' => $orderGrowthPercent,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
            'categorySalesSeries' => $categorySalesSeries,
            'maxCategoryUnits' => $maxCategoryUnits,
            'chartMaxUnits' => $chartMaxUnits,
            'chartAxisTicks' => $chartAxisTicks,
            'chartMonths' => $chartMonths,
            'chartMonthLabels' => $chartMonthLabels,
            'chartYear' => $chartYear,
            'chartYearOptions' => $chartYearOptions,
            'totalUnitsSold' => $totalUnitsSold,
            'totalRevenueSold' => $totalRevenueSold,
            'chartMaxRevenue' => $chartMaxRevenue,
            'chartRevenueAxisTicks' => $chartRevenueAxisTicks,
        ]);
    }

    private function salesYears(int $currentYear): array
    {
        $yearExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%Y', pesanan.created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(YEAR FROM pesanan.created_at)',
            default => 'YEAR(pesanan.created_at)',
        };

        $years = DB::table('pesanan')
            ->where(function ($query): void {
                $query->where('pesanan.status_pembayaran', Order::PAYMENT_PAID)
                    ->orWhereIn('pesanan.status', Order::PAID_STATUSES);
            })
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->where(function ($query): void {
                $query->whereNull('pesanan.status_pembayaran')
                    ->orWhereNotIn('pesanan.status_pembayaran', [
                        Order::PAYMENT_FAILED,
                        Order::PAYMENT_CANCELLED,
                        Order::PAYMENT_EXPIRED,
                    ]);
            })
            ->whereNotNull('pesanan.created_at')
            ->selectRaw("{$yearExpression} as sales_year")
            ->distinct()
            ->pluck('sales_year')
            ->map(fn ($year): int => (int) $year)
            ->all();

        return collect($years)
            ->push($currentYear)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function categorySalesByMonth(int $year, EloquentCollection $categories): array
    {
        $palette = [
            '#29231F', '#A65F43', '#C49A55', '#87917B', '#B98278',
            '#6F6860', '#9A8B78', '#78807A', '#BCA98C', '#7A665E',
        ];
        $seriesById = [];
        $categoryIdsByName = [];

        foreach ($categories as $index => $category) {
            $categoryId = (int) $category->id;
            $name = $category->nama_kategori ?: $category->name;
            $seriesById[$categoryId] = [
                'id' => $categoryId,
                'name' => $name,
                'color' => $palette[$index % count($palette)],
                'monthly' => array_fill(0, 12, 0),
                'monthly_revenue' => array_fill(0, 12, 0),
            ];
            $categoryIdsByName[strtolower(trim($name))] = $categoryId;
        }

        $driver = DB::connection()->getDriverName();
        $monthExpression = match ($driver) {
            'sqlite' => "CAST(strftime('%m', pesanan.created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(MONTH FROM pesanan.created_at)',
            default => 'MONTH(pesanan.created_at)',
        };
        $categoryNameExpression = "COALESCE(NULLIF(kategori.nama_kategori, ''), NULLIF(produk.kategori, ''), '')";

        $items = DB::table('item_pesanan')
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'item_pesanan.pesanan_id')
            ->leftJoin('produk', 'produk.id_produk', '=', 'item_pesanan.produk_id')
            ->leftJoin('kategori', 'kategori.id_kategori', '=', 'produk.kategori_id')
            ->where(function ($query): void {
                $query->where('pesanan.status_pembayaran', Order::PAYMENT_PAID)
                    ->orWhereIn('pesanan.status', Order::PAID_STATUSES);
            })
            ->whereNotIn('pesanan.status', self::CANCELLED_STATUSES)
            ->where(function ($query): void {
                $query->whereNull('pesanan.status_pembayaran')
                    ->orWhereNotIn('pesanan.status_pembayaran', [
                        Order::PAYMENT_FAILED,
                        Order::PAYMENT_CANCELLED,
                        Order::PAYMENT_EXPIRED,
                    ]);
            })
            ->whereBetween('pesanan.created_at', [
                Carbon::create($year, 1, 1)->startOfYear(),
                Carbon::create($year, 12, 31)->endOfYear(),
            ])
            ->select('kategori.id_kategori as category_id')
            ->selectRaw("{$categoryNameExpression} as category_name")
            ->selectRaw("{$monthExpression} as sales_month")
            ->selectRaw('SUM(item_pesanan.jumlah) as units_sold')
            ->selectRaw('SUM(item_pesanan.subtotal) as revenue_sold')
            ->groupBy('kategori.id_kategori')
            ->groupByRaw($categoryNameExpression)
            ->groupByRaw($monthExpression)
            ->get();

        foreach ($items as $item) {
            $name = trim((string) $item->category_name);
            $categoryId = $item->category_id
                ? (int) $item->category_id
                : ($categoryIdsByName[strtolower($name)] ?? null);
            $month = (int) $item->sales_month;

            if ($categoryId === null || ! isset($seriesById[$categoryId]) || $month < 1 || $month > 12) {
                continue;
            }

            $seriesById[$categoryId]['monthly'][$month - 1] = (int) $item->units_sold;
            $seriesById[$categoryId]['monthly_revenue'][$month - 1] = (float) $item->revenue_sold;
        }

        return array_values($seriesById);
    }

    private function calculateMaxRevenueAxis(float $max): float
    {
        if ($max <= 0) {
            return 1000000.0;
        }

        $roughStep = $max / 4;
        $exponent = floor(log10($roughStep));
        $powerOfTen = 10 ** $exponent;
        $fraction = $roughStep / $powerOfTen;

        if ($fraction <= 1) {
            $step = 1 * $powerOfTen;
        } elseif ($fraction <= 2) {
            $step = 2 * $powerOfTen;
        } elseif ($fraction <= 2.5) {
            $step = 2.5 * $powerOfTen;
        } elseif ($fraction <= 5) {
            $step = 5 * $powerOfTen;
        } else {
            $step = 10 * $powerOfTen;
        }

        return (float) (ceil($max / $step) * $step);
    }

    private function calculateRevenueTicks(float $maxRevenue): array
    {
        $roughStep = $maxRevenue / 4;
        $exponent = floor(log10($roughStep));
        $powerOfTen = 10 ** $exponent;
        $fraction = $roughStep / $powerOfTen;

        if ($fraction <= 1) {
            $step = 1 * $powerOfTen;
        } elseif ($fraction <= 2) {
            $step = 2 * $powerOfTen;
        } elseif ($fraction <= 2.5) {
            $step = 2.5 * $powerOfTen;
        } elseif ($fraction <= 5) {
            $step = 5 * $powerOfTen;
        } else {
            $step = 10 * $powerOfTen;
        }

        $ticks = [];
        for ($v = 0.0; $v <= $maxRevenue + ($step * 0.001); $v += $step) {
            $ticks[] = [
                'value' => (float) $v,
                'label' => $this->formatRevenueTickLabel((float) $v),
            ];
        }

        return $ticks;
    }

    private function formatRevenueTickLabel(float $value): string
    {
        if ($value <= 0) {
            return '0';
        }

        if ($value >= 1_000_000_000) {
            $num = $value / 1_000_000_000;
            return ($num == (int) $num ? (string) (int) $num : number_format($num, 1, ',', '.')) . ' M';
        }

        if ($value >= 1_000_000) {
            $num = $value / 1_000_000;
            return ($num == (int) $num ? (string) (int) $num : number_format($num, 1, ',', '.')) . ' jt';
        }

        if ($value >= 1_000) {
            $num = $value / 1_000;
            return ($num == (int) $num ? (string) (int) $num : number_format($num, 1, ',', '.')) . ' rb';
        }

        return number_format($value, 0, ',', '.');
    }

    private function salesTotal(Carbon $startDate, Carbon $endDate): float
    {
        return (float) Order::where(function ($q): void {
            $q->where('status_pembayaran', Order::PAYMENT_PAID)
                ->orWhereIn('status', Order::PAID_STATUSES);
        })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_harga');
    }
}
