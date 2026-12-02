<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LaporanCodeRemovalMigrationTest extends TestCase
{
    private string $originalDatabaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseConnection = config('database.default');
        config([
            'database.default' => 'laporan_code_test',
            'database.connections.laporan_code_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('laporan_code_test');

        Schema::create('laporan', function (Blueprint $table): void {
            $table->bigIncrements('id_laporan');
            $table->string('kode_laporan', 50)->unique();
            $table->string('judul');
            $table->timestamps();
        });
        DB::table('laporan')->insert([
            'kode_laporan' => 'LAP-20261202090000-ABCD',
            'judul' => 'Laporan Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('laporan_code_test');
        config(['database.default' => $this->originalDatabaseConnection]);

        parent::tearDown();
    }

    public function test_migration_removes_code_and_uses_report_id_for_display_format(): void
    {
        $migration = require database_path('migrations/2026_12_02_000007_drop_kode_laporan_from_laporan_table.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('laporan', 'kode_laporan'));
        $this->assertSame('Laporan Uji', DB::table('laporan')->value('judul'));
        $this->assertSame('LAP-000001', 'LAP-'.str_pad((string) DB::table('laporan')->value('id_laporan'), 6, '0', STR_PAD_LEFT));

        $migration->down();

        $this->assertTrue(Schema::hasColumn('laporan', 'kode_laporan'));
        $this->assertSame(
            'LAP-000001',
            DB::table('laporan')->value('kode_laporan')
        );
    }
}
