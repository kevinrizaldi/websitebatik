<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom jenis_produk dari tabel produk karena sudah menggunakan kategori.
     */
    public function up(): void
    {
        if (Schema::hasTable('produk') && Schema::hasColumn('produk', 'jenis_produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                $table->dropColumn('jenis_produk');
            });
        }
    }

    /**
     * Kembalikan kolom jenis_produk ke tabel produk.
     */
    public function down(): void
    {
        if (Schema::hasTable('produk') && ! Schema::hasColumn('produk', 'jenis_produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                $table->string('jenis_produk')->nullable()->after('nama');
            });
        }
    }
};
