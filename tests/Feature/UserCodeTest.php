<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserCodeTest extends TestCase
{
    private string $originalDatabaseConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseConnection = config('database.default');
        config([
            'database.default' => 'user_code_test',
            'database.connections.user_code_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('user_code_test');

        Schema::create('pengguna', function (Blueprint $table): void {
            $table->bigIncrements('id_pengguna');
            $table->string('kode_pelanggan', 30)->nullable()->unique();
            $table->string('peran')->default('customer');
        });
    }

    protected function tearDown(): void
    {
        DB::purge('user_code_test');
        config(['database.default' => $this->originalDatabaseConnection]);

        parent::tearDown();
    }

    public function test_migration_renames_user_code_and_gives_admins_a_distinct_code(): void
    {
        DB::table('pengguna')->insert([
            ['kode_pelanggan' => 'CST-20261202-CUSTOM', 'peran' => 'customer'],
            ['kode_pelanggan' => 'CST-20261202-ADMIN1', 'peran' => 'admin'],
        ]);

        $migration = require database_path('migrations/2026_12_02_000004_rename_kode_pelanggan_to_kode_pengguna.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('pengguna', 'kode_pengguna'));
        $this->assertFalse(Schema::hasColumn('pengguna', 'kode_pelanggan'));
        $this->assertSame(
            'CST-20261202-CUSTOM',
            DB::table('pengguna')->where('peran', 'customer')->value('kode_pengguna')
        );

        $adminCode = DB::table('pengguna')->where('peran', 'admin')->value('kode_pengguna');
        $this->assertMatchesRegularExpression('/^ADM-\d{8}-[A-Z0-9]{6}$/', $adminCode);

        $this->assertMatchesRegularExpression('/^CST-\d{8}-[A-Z0-9]{6}$/', User::generateUserCode());
        $this->assertMatchesRegularExpression('/^ADM-\d{8}-[A-Z0-9]{6}$/', User::generateUserCode('admin'));
    }
}
