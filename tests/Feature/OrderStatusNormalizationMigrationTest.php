<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Support\OrderStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderStatusNormalizationMigrationTest extends TestCase
{
    private string $originalDatabaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseConnection = config('database.default');
        config([
            'database.default' => 'order_status_test',
            'database.connections.order_status_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('order_status_test');

        Schema::create('pesanan', function (Blueprint $table): void {
            $table->bigIncrements('id_pesanan');
            $table->string('status');
            $table->string('status_pembayaran')->nullable();
        });

        DB::table('pesanan')->insert([
            ['status' => 'Belum Dibayar', 'status_pembayaran' => 'pending'],
            ['status' => 'Menunggu Verifikasi', 'status_pembayaran' => 'paid'],
            ['status' => 'menunggu verifikasi', 'status_pembayaran' => 'paid'],
            ['status' => 'Menunggu Verifikasi', 'status_pembayaran' => 'pending'],
            ['status' => 'Sudah Dibayar', 'status_pembayaran' => 'paid'],
            ['status' => 'sedang diproses', 'status_pembayaran' => 'paid'],
            ['status' => 'Batal', 'status_pembayaran' => 'cancelled'],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('order_status_test');
        config(['database.default' => $this->originalDatabaseConnection]);

        parent::tearDown();
    }

    public function test_migration_normalizes_legacy_order_statuses(): void
    {
        $migration = require database_path('migrations/2026_12_02_160000_normalize_order_status_values.php');
        $migration->up();

        $this->assertSame(
            [
                OrderStatus::WAITING_FOR_PAYMENT,
                OrderStatus::WAITING_FOR_PROCESSING,
                OrderStatus::WAITING_FOR_PROCESSING,
                OrderStatus::WAITING_FOR_PAYMENT,
                OrderStatus::WAITING_FOR_PROCESSING,
                OrderStatus::PROCESSING,
                OrderStatus::CANCELLED,
            ],
            DB::table('pesanan')->orderBy('id_pesanan')->pluck('status')->all()
        );
    }

    public function test_model_normalizes_legacy_statuses_on_assignment(): void
    {
        $order = new Order(['status' => 'Belum Dibayar']);

        $this->assertSame(OrderStatus::WAITING_FOR_PAYMENT, $order->status);
    }

    public function test_normalizer_maps_legacy_and_case_variants_to_canonical_values(): void
    {
        $this->assertSame(OrderStatus::WAITING_FOR_PROCESSING, OrderStatus::normalize('Sudah Dibayar'));
        $this->assertSame(OrderStatus::PROCESSING, OrderStatus::normalize('sedang diproses'));
        $this->assertSame(OrderStatus::CANCELLED, OrderStatus::normalize('DIBATALKAN'));
        $this->assertContains(OrderStatus::WAITING_FOR_PROCESSING, OrderStatus::TRANSITIONS[OrderStatus::WAITING_FOR_PAYMENT]);
    }

    public function test_order_scopes_use_the_shared_paid_pending_and_failed_rules(): void
    {
        $migration = require database_path('migrations/2026_12_02_160000_normalize_order_status_values.php');
        $migration->up();

        $this->assertSame([2, 3, 5, 6], Order::paid()->orderBy('id_pesanan')->pluck('id_pesanan')->all());
        $this->assertSame([1, 4], Order::paymentPending()->orderBy('id_pesanan')->pluck('id_pesanan')->all());
        $this->assertSame([7], Order::paymentFailed()->orderBy('id_pesanan')->pluck('id_pesanan')->all());
    }
}
