<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LaporanColumnReductionMigrationTest extends TestCase
{
    private string $originalDatabaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseConnection = config('database.default');
        config([
            'database.default' => 'laporan_column_test',
            'database.connections.laporan_column_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('laporan_column_test');

        Schema::create('pengguna', function (Blueprint $table): void {
            $table->bigIncrements('id_pengguna');
        });
        Schema::create('laporan', function (Blueprint $table): void {
            $table->bigIncrements('id_laporan');
            $table->foreignId('pengguna_id')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();
            $table->string('kode_laporan')->unique();
            $table->string('jenis_laporan');
            $table->string('judul');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_akhir')->nullable();
            $table->string('filter_status')->nullable();
            $table->string('format')->default('snapshot');
            $table->integer('total_baris')->default(0);
            $table->integer('total_pesanan')->default(0);
            $table->decimal('total_pendapatan', 15, 2)->default(0);
            $table->json('ringkasan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('laporan_column_test');
        config(['database.default' => $this->originalDatabaseConnection]);

        parent::tearDown();
    }

    public function test_migration_removes_requested_columns_and_can_restore_schema(): void
    {
        $migration = require database_path('migrations/2026_12_02_000006_drop_unused_columns_from_laporan_table.php');
        $migration->up();

        foreach (['pengguna_id', 'catatan', 'ringkasan', 'total_baris'] as $column) {
            $this->assertFalse(Schema::hasColumn('laporan', $column), "Expected {$column} to be removed.");
        }

        $this->assertTrue(Schema::hasColumn('laporan', 'total_pesanan'));
        $this->assertTrue(Schema::hasColumn('laporan', 'total_pendapatan'));

        $migration->down();

        foreach (['pengguna_id', 'catatan', 'ringkasan', 'total_baris'] as $column) {
            $this->assertTrue(Schema::hasColumn('laporan', $column), "Expected {$column} to be restored.");
        }
    }
}
