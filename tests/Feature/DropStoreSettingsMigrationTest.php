<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DropStoreSettingsMigrationTest extends TestCase
{
    private string $originalDatabaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseConnection = config('database.default');
        config([
            'database.default' => 'store_settings_migration_test',
            'database.connections.store_settings_migration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('store_settings_migration_test');

        Schema::create('pengaturan_toko', function (Blueprint $table): void {
            $table->bigIncrements('id_pengaturan_toko');
        });
        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('store_settings_migration_test');
        config(['database.default' => $this->originalDatabaseConnection]);

        parent::tearDown();
    }

    public function test_migration_drops_the_old_and_renamed_store_settings_tables(): void
    {
        $migration = require database_path('migrations/2026_12_02_000005_drop_pengaturan_toko_table.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('pengaturan_toko'));
        $this->assertFalse(Schema::hasTable('store_settings'));

        $migration->down();

        $this->assertTrue(Schema::hasTable('pengaturan_toko'));
        $this->assertTrue(Schema::hasColumn('pengaturan_toko', 'id_pengaturan_toko'));
    }
}
