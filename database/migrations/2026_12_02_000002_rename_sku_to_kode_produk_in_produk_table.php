<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah nama kolom sku menjadi kode_produk pada tabel produk.
     */
    public function up(): void
    {
        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'sku') && ! Schema::hasColumn('produk', 'kode_produk')) {
                    $table->renameColumn('sku', 'kode_produk');
                }
            });
        }
    }

    /**
     * Kembalikan nama kolom kode_produk menjadi sku pada tabel produk.
     */
    public function down(): void
    {
        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'kode_produk') && ! Schema::hasColumn('produk', 'sku')) {
                    $table->renameColumn('kode_produk', 'sku');
                }
            });
        }
    }
};
