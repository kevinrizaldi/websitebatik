<?php

namespace Tests\Feature;

use App\Models\Laporan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LaporanUpdatedAtRemovalMigrationTest extends TestCase
{
    private string $originalDatabaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseConnection = config('database.default');
        config([
            'database.default' => 'laporan_updated_at_test',
            'database.connections.laporan_updated_at_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('laporan_updated_at_test');

        Schema::create('laporan', function (Blueprint $table): void {
            $table->bigIncrements('id_laporan');
            $table->string('judul');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('laporan_updated_at_test');
        config(['database.default' => $this->originalDatabaseConnection]);

        parent::tearDown();
    }

    public function test_migration_removes_updated_at_and_eloquent_keeps_created_at(): void
    {
        $migration = require database_path('migrations/2026_12_02_000008_drop_updated_at_from_laporan_table.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('laporan', 'updated_at'));
        $this->assertTrue(Schema::hasColumn('laporan', 'created_at'));

        $report = Laporan::create(['judul' => 'Laporan Uji']);

        $this->assertNotNull($report->created_at);
        $this->assertArrayNotHasKey('updated_at', $report->getAttributes());

        $migration->down();

        $this->assertTrue(Schema::hasColumn('laporan', 'updated_at'));
        $this->assertTrue(Schema::hasColumn('laporan', 'created_at'));
    }
}
