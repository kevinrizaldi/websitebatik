<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where(function ($q): void {
                $q->where('orders.payment_status', Order::PAYMENT_PAID)
                    ->orWhereIn('orders.status', self::PAID_STATUSES);
            })
            ->select('order_items.produk_name')
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('SUM(order_items.subtotal) as sales_total')
            ->groupBy('order_items.produk_name')
            ->orderByDesc('units_sold')
            ->orderBy('order_items.produk_name')
            ->limit(5)
            ->get();

        $topProducts->each(function ($item): void {
            $produk = Product::where('nama', $item->produk_name)->first();
            $item->produk = $produk;
            $item->stok = $produk?->stok ?? 0;
            $item->kategori_nama = $produk?->kategoriRelasi?->nama_kategori ?? $produk?->kategori ?? 'Koleksi Batik';
            $item->gambar = $produk?->gambar;
            $item->gambar_url = $produk?->gambar_url ?? asset('images/beranda/cloth-fabric.jpg');
        });

        if ($topProducts->count() < 3) {
            $existingNames = $topProducts->pluck('produk_name')->toArray();
            $allTimeTop = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where(function ($q): void {
                    $q->where('orders.payment_status', Order::PAYMENT_PAID)
                        ->orWhereIn('orders.status', self::PAID_STATUSES);
                })
                ->whereNotIn('order_items.produk_name', $existingNames)
                ->select('order_items.produk_name')
                ->selectRaw('SUM(order_items.quantity) as units_sold')
                ->selectRaw('SUM(order_items.subtotal) as sales_total')
                ->groupBy('order_items.produk_name')
                ->orderByDesc('units_sold')
                ->limit(3 - $topProducts->count())
                ->get();

            $allTimeTop->each(function ($item): void {
                $produk = Product::where('nama', $item->produk_name)->first();
                $item->produk = $produk;
                $item->stok = $produk?->stok ?? 0;
                $item->kategori_nama = $produk?->kategoriRelasi?->nama_kategori ?? $produk?->kategori ?? 'Koleksi Batik';
                $item->gambar = $produk?->gambar;
                $item->gambar_url = $produk?->gambar_url ?? asset('images/beranda/cloth-fabric.jpg');
            });

            foreach ($allTimeTop as $item) {
                $topProducts->push($item);
            }
        }

        return view('dashboard', [
            'isAdminDashboard' => true,
            'salesThisMonth' => $salesThisMonth,
            'totalOrders' => $totalOrders,
            'ordersToProcess' => $ordersToProcess,
            'totalProducts' => $totalProducts,
            'newProductsThisMonth' => $newProductsThisMonth,
            'lowStockProducts' => $lowStockProducts,
            'topProducts' => $topProducts,
        ]);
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
