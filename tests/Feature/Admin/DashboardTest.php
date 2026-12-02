<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(string $name, int $stock): Product
    {
        return Product::create([
            'nama' => $name,
            'kode_produk' => 'SKU-'.strtoupper(uniqid()),
            'kategori' => 'Batik',
            'harga' => 100000,
            'stok' => $stock,
            'status' => Product::statusForStock($stock),
        ]);
    }

    private function createOrder(User $customer, string $code, string $status, float $total, Carbon $createdAt): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'code' => $code,
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'address' => 'Jl. Batik No. 1',
            'total_price' => $total,
            'payment_method' => 'Transfer Bank',
            'status' => $status,
        ]);

        $order->forceFill(['created_at' => $createdAt])->save();

        return $order;
    }

    private function addOrderItem(Order $order, Product $product, int $quantity): void
    {
        $order->items()->create([
            'produk_id' => $product->id,
            'produk_name' => $product->nama,
            'price' => $product->harga,
            'quantity' => $quantity,
            'subtotal' => $product->harga * $quantity,
        ]);
    }

    public function test_admin_dashboard_shows_sales_operations_and_review_metrics(): void
    {
        $this->travelTo(Carbon::parse('2026-10-21 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $topProduct = $this->createProduct('Batik Terlaris', 30);
        $lowStockProduct = $this->createProduct('Batik Stok Menipis', 8);
        $outOfStockProduct = $this->createProduct('Batik Stok Habis', 0);

        $todayOrder = $this->createOrder($customer, 'ORD-DASH-TODAY', 'Selesai', 200000, now());
        $this->addOrderItem($todayOrder, $topProduct, 2);

        $recentOrder = $this->createOrder($customer, 'ORD-DASH-RECENT', 'Selesai', 100000, now()->subDays(3));
        $this->addOrderItem($recentOrder, $topProduct, 3);

        $previousOrder = $this->createOrder($customer, 'ORD-DASH-PREVIOUS', 'Selesai', 50000, now()->subDays(8));
        $this->addOrderItem($previousOrder, $lowStockProduct, 10);

        $processingOrder = $this->createOrder($customer, 'ORD-DASH-PROCESSING', 'Diproses', 70000, now());
        $this->addOrderItem($processingOrder, $topProduct, 1);

        $cancelledOrder = $this->createOrder($customer, 'ORD-DASH-CANCELLED', 'Dibatalkan', 900000, now());
        $this->addOrderItem($cancelledOrder, $topProduct, 99);

        Review::create([
            'produk_id' => $topProduct->id,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'rating' => 5,
            'comment' => 'Bagus sekali.',
            'status' => 'Disetujui',
        ]);
        Review::create([
            'produk_id' => $topProduct->id,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'rating' => 2,
            'comment' => 'Menunggu moderasi.',
            'status' => 'Menunggu',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard', [
            'period' => '7d',
            'metric' => 'average',
        ]));

        $response->assertOk()
            ->assertViewHas('salesToday', 270000.0)
            ->assertViewHas('salesThisMonth', 420000.0)
            ->assertViewHas('totalOrders', 5)
            ->assertViewHas('ordersToProcess', 1)
            ->assertViewHas('totalProducts', 3)
            ->assertViewHas('lowStockProducts', 1)
            ->assertViewHas('outOfStockProducts', 1)
            ->assertViewHas('averageRating', 5.0)
            ->assertViewHas('reviewsToApprove', 1)
            ->assertSee('Dashboard Admin')
            ->assertSee('Batik Terlaris')
            ->assertSee('OMZET BULAN INI');

        $this->assertSame(10, $response->viewData('topProducts')->first()->units_sold);
    }

    public function test_dashboard_shows_five_top_selling_products_and_five_latest_orders(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        for ($quantity = 1; $quantity <= 6; $quantity++) {
            $product = $this->createProduct("Produk Terjual {$quantity}", 20);
            $order = $this->createOrder(
                $customer,
                "ORD-RANKED-{$quantity}",
                'Selesai',
                100000 * $quantity,
                Carbon::parse('2026-11-01')->addDays($quantity)
            );
            $this->addOrderItem($order, $product, $quantity);
        }

        $cancelledProduct = $this->createProduct('Produk Pesanan Batal', 20);
        $cancelledOrder = $this->createOrder(
            $customer,
            'ORD-RECENT-CANCELLED',
            'Dibatalkan',
            100000,
            Carbon::parse('2026-11-20')
        );
        $cancelledOrder->forceFill(['payment_status' => Order::PAYMENT_PAID])->save();
        $this->addOrderItem($cancelledOrder, $cancelledProduct, 100);

        $unpaidProduct = $this->createProduct('Produk Belum Dibayar', 20);
        $unpaidOrder = $this->createOrder(
            $customer,
            'ORD-RECENT-UNPAID',
            'Belum Dibayar',
            100000,
            Carbon::parse('2026-11-21')
        );
        $this->addOrderItem($unpaidOrder, $unpaidProduct, 500);

        $failedProduct = $this->createProduct('Produk Pembayaran Gagal', 20);
        $failedOrder = $this->createOrder(
            $customer,
            'ORD-RECENT-FAILED',
            'Selesai',
            100000,
            Carbon::parse('2026-11-22')
        );
        $failedOrder->forceFill(['payment_status' => Order::PAYMENT_FAILED])->save();
        $this->addOrderItem($failedOrder, $failedProduct, 200);
        $shippedOrder = $this->createOrder(
            $customer,
            'ORD-RECENT-SHIPPED',
            'Dikirim',
            100000,
            Carbon::parse('2026-11-23')
        );

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('topProducts', fn ($products): bool => $products->count() === 5)
            ->assertViewHas('recentOrders', fn ($orders): bool => $orders->count() === 5)
            ->assertSee('Produk Terlaris')
            ->assertSee('Pesanan Terkini')
            ->assertSee('5 pesanan terbaru dari semua status')
            ->assertSee('md:grid-cols-2', false)
            ->assertSee(route('admin.orders.show', $shippedOrder), false);

        $topProducts = $response->viewData('topProducts')->values();
        $this->assertSame('Produk Terjual 6', $topProducts->first()->produk_name);
        $this->assertSame(6, (int) $topProducts->first()->units_sold);
        $this->assertSame('Produk Terjual 2', $topProducts->last()->produk_name);
        $recentOrders = $response->viewData('recentOrders');
        $this->assertSame('ORD-RECENT-SHIPPED', $recentOrders->first()->code);
        $this->assertContains('Dikirim', $recentOrders->pluck('status')->all());
        $this->assertContains('Dibatalkan', $recentOrders->pluck('status')->all());
        $this->assertContains(Order::STATUS_UNPAID, $recentOrders->pluck('status')->all());
        $this->assertSame(1, (int) $recentOrders->get(1)->items_count);
    }

    public function test_dashboard_low_stock_count_uses_the_same_ten_unit_threshold(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->createProduct('Batik Batas Menipis', 10);
        $this->createProduct('Batik Batas Aman', 11);
        $this->createProduct('Batik Habis', 0);

        $response = $this->actingAs(User::where('role', 'admin')->first())
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('lowStockProducts', 1)
            ->assertViewHas('outOfStockProducts', 1);
    }

    public function test_admin_dashboard_displays_category_sales_by_month_for_selected_year(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $clothingCategory = Category::create(['name' => 'Baju Batik', 'slug' => 'baju-batik']);
        $fabricCategory = Category::create(['name' => 'Kain Batik', 'slug' => 'kain-batik']);
        $clothingProduct = Product::create([
            'name' => 'Kemeja Batik',
            'kode_produk' => 'SKU-CHART-CLOTHING',
            'category_id' => $clothingCategory->id,
            'category' => $clothingCategory->name,
            'price' => 100000,
            'stock' => 10,
        ]);
        $fabricProduct = Product::create([
            'name' => 'Kain Batik Tulis',
            'kode_produk' => 'SKU-CHART-FABRIC',
            'category_id' => $fabricCategory->id,
            'category' => $fabricCategory->name,
            'price' => 100000,
            'stock' => 10,
        ]);

        $januaryOrder = $this->createOrder($customer, 'ORD-CHART-JAN', 'Selesai', 900000, Carbon::parse('2026-01-15'));
        $this->addOrderItem($januaryOrder, $clothingProduct, 3);
        $this->addOrderItem($januaryOrder, $fabricProduct, 5);
        $februaryOrder = $this->createOrder($customer, 'ORD-CHART-FEB', 'Selesai', 300000, Carbon::parse('2026-02-15'));
        $this->addOrderItem($februaryOrder, $clothingProduct, 3);
        $decemberOrder = $this->createOrder($customer, 'ORD-CHART-DEC', 'Selesai', 200000, Carbon::parse('2026-12-10'));
        $this->addOrderItem($decemberOrder, $fabricProduct, 2);

        $unpaidOrder = $this->createOrder($customer, 'ORD-CHART-UNPAID', 'Belum Dibayar', 100000, Carbon::parse('2026-03-10'));
        $this->addOrderItem($unpaidOrder, $clothingProduct, 100);
        $cancelledOrder = $this->createOrder($customer, 'ORD-CHART-CANCELLED', 'Dibatalkan', 100000, Carbon::parse('2026-03-11'));
        $cancelledOrder->forceFill(['payment_status' => Order::PAYMENT_PAID])->save();
        $this->addOrderItem($cancelledOrder, $fabricProduct, 100);
        $failedOrder = $this->createOrder($customer, 'ORD-CHART-FAILED', 'Selesai', 100000, Carbon::parse('2026-03-12'));
        $failedOrder->forceFill(['payment_status' => Order::PAYMENT_FAILED])->save();
        $this->addOrderItem($failedOrder, $clothingProduct, 100);
        $priorYearOrder = $this->createOrder($customer, 'ORD-CHART-PRIOR', 'Selesai', 100000, Carbon::parse('2025-01-10'));
        $this->addOrderItem($priorYearOrder, $clothingProduct, 50);

        $response = $this->actingAs($admin)
            ->get(route('dashboard', ['year' => 2026]))
            ->assertOk()
            ->assertViewHas('chartYear', 2026)
            ->assertViewHas('chartMonths', fn (array $months): bool => count($months) === 12
                && $months[0] === 'Januari'
                && $months[11] === 'Desember')
            ->assertViewHas('chartMonthLabels', fn (array $labels): bool => count($labels) === 12
                && $labels[0] === 'Jan'
                && $labels[11] === 'Des')
            ->assertViewHas('totalUnitsSold', 13)
            ->assertViewHas('totalRevenueSold', 1300000.0)
            ->assertViewHas('chartAxisTicks', [0, 5])
            ->assertViewHas('chartYearOptions', fn (array $years): bool => in_array(2025, $years, true)
                && in_array(2026, $years, true))
            ->assertSee('Tren Penjualan per Kategori Tahun 2026')
            ->assertSee('Baju Batik · Januari 2026 · 3 pcs')
            ->assertSee('Kain Batik · Januari 2026 · 5 pcs')
            ->assertSee('Baju Batik · Januari 2026 · Rp 300.000')
            ->assertSee('Kain Batik · Januari 2026 · Rp 500.000')
            ->assertDontSee('Baju Batik · Maret 2026 · 0 pcs')
            ->assertSee('Jumlah Terjual (Pcs)')
            ->assertSee('Total Pendapatan (Rp)')
            ->assertSee('Jumlah terjual (pcs)');

        $series = collect($response->viewData('categorySalesSeries'))->keyBy('name');
        $this->assertCount(2, $series);
        $this->assertSame([3, 3, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], $series['Baju Batik']['monthly']);
        $this->assertSame([5, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2], $series['Kain Batik']['monthly']);
        $this->assertSame([300000.0, 300000.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], array_map('floatval', $series['Baju Batik']['monthly_revenue']));
        $this->assertSame([500000.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 200000.0], array_map('floatval', $series['Kain Batik']['monthly_revenue']));
        $this->assertSame('#29231F', $series['Baju Batik']['color']);
        $this->assertSame('#A65F43', $series['Kain Batik']['color']);
    }

    public function test_customer_accessing_dashboard_is_redirected_to_home(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get(route('dashboard'));

        $response->assertRedirect(route('home'));
    }

    public function test_admin_accessing_home_is_redirected_to_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('home'));

        $response->assertRedirect(route('dashboard'));
    }
}
