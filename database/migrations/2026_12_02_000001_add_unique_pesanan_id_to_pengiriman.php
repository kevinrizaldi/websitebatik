<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan relasi pesanan -> pengiriman benar-benar 1:1 dengan UNIQUE(pesanan_id).
     */
    public function up(): void
    {
        if (Schema::hasTable('pengiriman') && Schema::hasColumn('pengiriman', 'pesanan_id')) {
            $indexes = collect(DB::select('SHOW INDEX FROM `pengiriman`'))->pluck('Key_name')->unique()->all();
            if (! in_array('pengiriman_pesanan_id_unique', $indexes, true)) {
                Schema::table('pengiriman', function (Blueprint $table): void {
                    $table->unique('pesanan_id', 'pengiriman_pesanan_id_unique');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengiriman')) {
            $indexes = collect(DB::select('SHOW INDEX FROM `pengiriman`'))->pluck('Key_name')->unique()->all();
            if (in_array('pengiriman_pesanan_id_unique', $indexes, true)) {
                Schema::table('pengiriman', function (Blueprint $table): void {
                    $table->dropUnique('pengiriman_pesanan_id_unique');
                });
            }
        }
    }
};
