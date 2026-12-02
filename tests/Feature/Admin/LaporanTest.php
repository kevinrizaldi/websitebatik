<?php

namespace Tests\Feature\Admin;

use App\Models\Laporan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(string $name = 'Pelanggan Laporan'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'customer']);
    }

    private function order(User $customer, string $code, string $status = 'Selesai', float $total = 100000): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'code' => $code,
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'address' => 'Jl. Batik No. 1',
            'total_price' => $total,
            'payment_method' => 'Transfer Bank',
            'status' => $status,
        ]);
    }

    public function test_admin_can_open_all_report_types(): void
    {
        $reportTitles = [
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

        $this->actingAs($this->admin());

        foreach ($reportTitles as $report => $title) {
            $this->get(route('admin.laporan.index', ['report' => $report]))
                ->assertOk()
                ->assertViewHas('title', $title)
                ->assertSee('Laporan Penjualan');
        }
    }

    public function test_sales_reports_group_orders_by_day_week_month_and_year(): void
    {
        $customer = $this->customer();
        $baseDate = now()->subMonths(3)->startOfMonth()->addDays(10)->startOfWeek();
        $dates = [
            $baseDate->copy()->subYear(),
            $baseDate->copy(),
            $baseDate->copy()->addDay(),
            $baseDate->copy()->addMonth(),
        ];

        foreach ($dates as $index => $date) {
            $order = $this->order($customer, 'ORD-LAPORAN-WAKTU-'.$index, 'Selesai', ($index + 1) * 50000);
            $order->forceFill(['created_at' => $date])->save();
        }

        $this->actingAs($this->admin());
        $dateRange = [
            'start_date' => $dates[0]->toDateString(),
            'end_date' => $dates[3]->toDateString(),
        ];

        $daily = $this->get(route('admin.laporan.index', array_merge($dateRange, ['report' => 'sales_daily'])))->viewData('rows');
        $weekly = $this->get(route('admin.laporan.index', array_merge($dateRange, ['report' => 'sales_weekly'])))->viewData('rows');
        $monthly = $this->get(route('admin.laporan.index', array_merge($dateRange, ['report' => 'sales_monthly'])))->viewData('rows');
        $yearly = $this->get(route('admin.laporan.index', array_merge($dateRange, ['report' => 'sales_yearly'])))->viewData('rows');

        $this->assertCount(4, $daily);
        $this->assertCount(3, $weekly);
        $this->assertCount(3, $monthly);
        $this->assertCount(2, $yearly);
        $this->assertSame(500000.0, array_sum(array_column($daily, 'revenue')));
    }

    public function test_report_date_defaults_match_the_selected_period(): void
    {
        $today = now();
        $periodStarts = [
            'sales_daily' => $today->toDateString(),
            'sales_weekly' => $today->copy()->startOfWeek()->toDateString(),
            'sales_monthly' => $today->copy()->startOfMonth()->toDateString(),
            'sales_yearly' => $today->copy()->startOfYear()->toDateString(),
        ];
        $this->actingAs($this->admin());

        foreach ($periodStarts as $report => $expectedStartDate) {
            $response = $this->get(route('admin.laporan.index', ['report' => $report]));

            $this->assertSame($expectedStartDate, $response->viewData('startDate'));
            $this->assertSame($today->toDateString(), $response->viewData('endDate'));
        }
    }

    public function test_manually_selected_report_dates_are_preserved(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.laporan.index', [
            'report' => 'sales_monthly',
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-20',
        ]));

        $response->assertOk();
        $this->assertSame('2026-08-05', $response->viewData('startDate'));
        $this->assertSame('2026-08-20', $response->viewData('endDate'));
    }

    public function test_report_page_only_lists_sales_periods(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Rekap Penjualan')
            ->assertSee('Tanggal Mulai')
            ->assertSee('Tanggal Akhir')
            ->assertDontSee('Penjualan Harian')
            ->assertDontSee('Penjualan Mingguan')
            ->assertDontSee('Penjualan Bulanan')
            ->assertDontSee('Penjualan Tahunan')
            ->assertDontSee('Laporan Detail &amp; Operasional')
            ->assertDontSee('value="payment_methods"', false);

        $this->assertSame([
            'sales_summary' => 'Rekap Penjualan',
            'transactions_detail' => 'Detail Transaksi',
            'products_best_selling' => 'Produk Terlaris',
            'stock_inventory' => 'Stok & Inventori',
        ], $response->viewData('reportOptions'));
    }

    public function test_sales_summary_combines_all_orders_in_the_selected_date_range(): void
    {
        $customer = $this->customer();
        $startDate = now()->subDays(3)->startOfDay();
        $firstOrder = $this->order($customer, 'ORD-SUMMARY-001', 'Selesai', 100000);
        $firstOrder->forceFill(['created_at' => $startDate])->save();
        $secondOrder = $this->order($customer, 'ORD-SUMMARY-002', 'Selesai', 250000);
        $secondOrder->forceFill(['created_at' => $startDate->copy()->addDays(2)])->save();

        $response = $this->actingAs($this->admin())->get(route('admin.laporan.index', [
            'report' => 'sales_summary',
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays(2)->toDateString(),
        ]));

        $response->assertOk()
            ->assertViewHas('title', 'Rekap Penjualan');
        $rows = $response->viewData('rows');
        $this->assertCount(1, $rows);
        $this->assertSame(2, $rows[0]['order_count']);
        $this->assertSame(350000.0, $rows[0]['revenue']);
    }

    public function test_non_status_filterable_reports_ignore_submitted_order_status(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $product = Product::create([
            'admin_id' => $admin->id,
            'name' => 'Batik Status',
            'kode_produk' => 'BTK-STS-01',
            'category' => 'Batik Tulis',
            'price' => 100000,
            'stock' => 10,
            'status' => 'Tersedia',
        ]);

        foreach (['Selesai', Order::STATUS_UNPAID] as $index => $status) {
            $order = $this->order($customer, 'ORD-STATUS-'.$index, $status);
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'price' => 100000,
                'quantity' => 1,
                'subtotal' => 100000,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.laporan.index', [
            'report' => 'products_best_selling',
            'status' => 'Selesai',
        ]));

        $response->assertOk();
        $this->assertNull($response->viewData('status'));
        $this->assertSame(1, $response->viewData('summary')['total_orders']);
        $this->assertSame(1, $response->viewData('rows')[0]['qty_sold']);
    }

    public function test_sales_summary_and_transaction_detail_apply_selected_order_status(): void
    {
        $customer = $this->customer();
        $this->order($customer, 'ORD-FILTER-001', 'Selesai');
        $this->order($customer, 'ORD-FILTER-002', Order::STATUS_UNPAID);
        $this->actingAs($this->admin());

        foreach (['sales_summary', 'transactions_detail'] as $reportType) {
            $response = $this->get(route('admin.laporan.index', [
                'report' => $reportType,
                'status' => 'Selesai',
            ]));

            $response->assertOk();
            $this->assertSame('Selesai', $response->viewData('status'));
            $this->assertSame(1, $response->viewData('summary')['total_orders']);

            if ($reportType === 'transactions_detail') {
                $this->assertCount(1, $response->viewData('rows'));
            }
        }
    }

    public function test_invalid_report_types_are_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', ['report' => 'invalid_report_type']))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('report');
    }

    public function test_detailed_reports_and_kpi_summary_work_correctly(): void
    {
        $admin = $this->admin();
        $customer = $this->customer('Siti Batik');

        $product = Product::create([
            'admin_id' => $admin->id,
            'name' => 'Batik Parang Klasik',
            'kode_produk' => 'BTK-PRG-01',
            'category' => 'Batik Tulis',
            'price' => 250000,
            'stock' => 8,
            'status' => 'Tersedia',
        ]);

        $validOrder = $this->order($customer, 'ORD-DTL-001', 'Selesai', 500000);
        OrderItem::create([
            'order_id' => $validOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 250000,
            'quantity' => 2,
            'subtotal' => 500000,
        ]);

        $this->order($customer, 'ORD-DTL-002', 'Batal', 150000);

        $this->actingAs($admin);

        $detailResponse = $this->get(route('admin.laporan.index', ['report' => 'transactions_detail']));
        $detailResponse->assertOk()
            ->assertSee('ORD-DTL-001')
            ->assertSee('Siti Batik')
            ->assertDontSee('ORD-DTL-002');
        $summary = $detailResponse->viewData('summary');
        $this->assertSame(1, $summary['total_orders']);
        $this->assertSame(2, $summary['items_sold']);
        $this->assertSame(500000.0, $summary['total_revenue']);

        $this->get(route('admin.laporan.index', ['report' => 'products_best_selling']))
            ->assertOk()
            ->assertSee('Batik Parang Klasik')
            ->assertSee('BTK-PRG-01');

        $this->get(route('admin.laporan.index', ['report' => 'payment_methods']))
            ->assertOk()
            ->assertSee('Transfer Bank');

        $this->get(route('admin.laporan.index', ['report' => 'stock_inventory']))
            ->assertOk()
            ->assertSee('Batik Parang Klasik')
            ->assertSee('Menipis');
    }

    public function test_exporting_or_printing_report_records_history_in_database_and_can_be_deleted(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $this->order($customer, 'ORD-SNAP-001', 'Selesai', 200000);

        $this->actingAs($admin);

        $this->get(route('admin.laporan.export', [
            'format' => 'excel',
            'report' => 'sales_daily',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
        ]))->assertOk();

        $this->assertDatabaseHas('laporans', [
            'user_id' => $admin->id,
            'jenis_laporan' => 'sales_daily',
            'format' => 'excel',
            'total_pesanan' => 1,
        ]);

        $laporan = Laporan::firstOrFail();

        $this->delete(route('admin.laporan.destroy', $laporan))
            ->assertRedirect();

        $this->assertDatabaseMissing('laporans', ['id' => $laporan->id]);
    }

    public function test_admin_can_export_reports_as_csv_excel_and_printable_pdf(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $csvResponse = $this->get(route('admin.laporan.export', ['format' => 'csv', 'report' => 'sales_daily']));
        $csvResponse->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Periode', $csvResponse->streamedContent());

        $this->get(route('admin.laporan.export', ['format' => 'excel', 'report' => 'sales_monthly']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertSee('Periode');

        $this->get(route('admin.laporan.export', ['format' => 'pdf', 'report' => 'sales_yearly']))
            ->assertOk()
            ->assertSee('Penjualan Tahunan')
            ->assertSee('Simpan sebagai PDF');
    }

    public function test_non_admin_cannot_access_report_exports(): void
    {
        $this->actingAs($this->customer())
            ->get(route('admin.laporan.index'))
            ->assertForbidden();

    }

    public function test_admin_features_are_rendered_in_the_left_sidebar(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertSee('aria-label="Navigasi admin"', false)
            ->assertSee(route('admin.orders.index'), false)
            ->assertSee(route('admin.laporan.index'), false)
            ->assertSee('Kelola Pesanan')
            ->assertSee('Panel Toko')
            ->assertDontSee('sm:-my-px sm:ms-10 sm:flex', false);
    }
}
