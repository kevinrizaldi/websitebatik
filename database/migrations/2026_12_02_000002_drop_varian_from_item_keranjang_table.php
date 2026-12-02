<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('item_keranjang') && Schema::hasColumn('item_keranjang', 'varian')) {
            Schema::table('item_keranjang', function (Blueprint $table) {
                $table->dropColumn('varian');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('item_keranjang') && ! Schema::hasColumn('item_keranjang', 'varian')) {
            Schema::table('item_keranjang', function (Blueprint $table) {
                $table->string('varian')->nullable()->after('ukuran');
            });
        }
    }
};
