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

    private const PAID_STATUSES = ['Sudah Dibayar', 'Diproses', 'Dikirim', 'Selesai'];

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
        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'nama_kategori']);
        $categorySalesSeries = $this->categorySalesByMonth($chartYear, $categories);
        $maxCategoryUnits = collect($categorySalesSeries)
            ->flatMap(fn (array $series): array => $series['monthly'])
            ->max() ?? 0;
        $chartMaxUnits = max(5, (int) (ceil($maxCategoryUnits / 5) * 5));
        $chartAxisTicks = range(0, $chartMaxUnits, 5);
        $totalUnitsSold = collect($categorySalesSeries)
            ->sum(fn (array $series): int => array_sum($series['monthly']));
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
        $buyersCount = Order::distinct('user_id')->whereNotNull('user_id')->count('user_id');
        $repeatBuyersCount = Order::select('user_id')
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();
        $repeatBuyerPercent = $buyersCount > 0 ? round(($repeatBuyersCount / $buyersCount) * 100) : 0;

        // Real sales target percentage
        $monthlySalesTarget = 50000000;
        $targetPercentage = $monthlySalesTarget > 0 ? min(100, round(($salesThisMonth / $monthlySalesTarget) * 100, 1)) : 0;

        $productIdExpression = 'COALESCE(products.id, 0)';
        $productNameExpression = "COALESCE(NULLIF(products.nama, ''), NULLIF(products.name, ''), NULLIF(order_items.produk_name, ''), NULLIF(order_items.product_name, ''), 'Produk dihapus')";
        $topProductRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', function ($join): void {
                $join->on('products.id', '=', DB::raw('COALESCE(order_items.product_id, order_items.produk_id)'));
            })
            ->where(function ($q): void {
                $q->where('orders.payment_status', Order::PAYMENT_PAID)
                    ->orWhereIn('orders.status', self::PAID_STATUSES);
            })
            ->whereNotIn('orders.status', self::CANCELLED_STATUSES)
            ->where(function ($query): void {
                $query->whereNull('orders.payment_status')
                    ->orWhereNotIn('orders.payment_status', [
                        Order::PAYMENT_FAILED,
                        Order::PAYMENT_CANCELLED,
                        Order::PAYMENT_EXPIRED,
                    ]);
            })
            ->selectRaw("{$productIdExpression} as product_id")
            ->selectRaw("{$productNameExpression} as produk_name")
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('SUM(order_items.subtotal) as sales_total')
            ->groupByRaw($productIdExpression)
            ->groupByRaw($productNameExpression)
            ->orderByDesc('units_sold')
            ->orderBy('produk_name')
            ->limit(5)
            ->get();

        $productDetails = Product::query()
            ->with('kategoriRelasi')
            ->whereIn('id', $topProductRows->pluck('product_id')->filter()->unique())
            ->get()
            ->keyBy('id');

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
            ->select(['id', 'code', 'customer_name', 'created_at', 'total_price', 'status'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'isAdminDashboard' => true,
            'salesThisMonth' => $salesThisMonth,
            'totalOrders' => $totalOrders,
            'ordersToProcess' => $ordersToProcess,
            'totalProducts' => $totalProducts,
            'newProductsThisMonth' => $newProductsThisMonth,
            'lowStockProducts' => $lowStockProducts,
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
        ]);
    }

    private function salesYears(int $currentYear): array
    {
        $yearExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%Y', orders.created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(YEAR FROM orders.created_at)',
            default => 'YEAR(orders.created_at)',
        };

        $years = DB::table('orders')
            ->where(function ($query): void {
                $query->where('orders.payment_status', Order::PAYMENT_PAID)
                    ->orWhereIn('orders.status', self::PAID_STATUSES);
            })
            ->whereNotIn('orders.status', self::CANCELLED_STATUSES)
            ->where(function ($query): void {
                $query->whereNull('orders.payment_status')
                    ->orWhereNotIn('orders.payment_status', [
                        Order::PAYMENT_FAILED,
                        Order::PAYMENT_CANCELLED,
                        Order::PAYMENT_EXPIRED,
                    ]);
            })
            ->whereNotNull('orders.created_at')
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
            ];
            $categoryIdsByName[strtolower(trim($name))] = $categoryId;
        }

        $driver = DB::connection()->getDriverName();
        $monthExpression = match ($driver) {
            'sqlite' => "CAST(strftime('%m', orders.created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(MONTH FROM orders.created_at)',
            default => 'MONTH(orders.created_at)',
        };
        $categoryNameExpression = "COALESCE(NULLIF(categories.nama_kategori, ''), NULLIF(categories.name, ''), NULLIF(products.kategori, ''), NULLIF(products.category, ''), '')";

        $items = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', function ($join): void {
                $join->on('products.id', '=', DB::raw('COALESCE(order_items.product_id, order_items.produk_id)'));
            })
            ->leftJoin('categories', function ($join): void {
                $join->on('categories.id', '=', DB::raw('COALESCE(products.category_id, products.kategori_id)'));
            })
            ->where(function ($query): void {
                $query->where('orders.payment_status', Order::PAYMENT_PAID)
                    ->orWhereIn('orders.status', self::PAID_STATUSES);
            })
            ->whereNotIn('orders.status', self::CANCELLED_STATUSES)
            ->where(function ($query): void {
                $query->whereNull('orders.payment_status')
                    ->orWhereNotIn('orders.payment_status', [
                        Order::PAYMENT_FAILED,
                        Order::PAYMENT_CANCELLED,
                        Order::PAYMENT_EXPIRED,
                    ]);
            })
            ->whereBetween('orders.created_at', [
                Carbon::create($year, 1, 1)->startOfYear(),
                Carbon::create($year, 12, 31)->endOfYear(),
            ])
            ->select('categories.id as category_id')
            ->selectRaw("{$categoryNameExpression} as category_name")
            ->selectRaw("{$monthExpression} as sales_month")
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->groupBy('categories.id')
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
        }

        return array_values($seriesById);
    }

    private function salesTotal(Carbon $startDate, Carbon $endDate): float
    {
        return (float) Order::where(function ($q): void {
            $q->where('payment_status', Order::PAYMENT_PAID)
                ->orWhereIn('status', self::PAID_STATUSES);
        })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_price');
    }
}
