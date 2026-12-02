<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan') || ! Schema::hasColumn('laporan', 'kode_laporan')) {
            return;
        }

        foreach (Schema::getIndexes('laporan') as $index) {
            if (($index['unique'] ?? false) && in_array('kode_laporan', $index['columns'] ?? [], true)) {
                Schema::table('laporan', function (Blueprint $table) use ($index): void {
                    $table->dropUnique($index['name']);
                });
            }
        }

        Schema::table('laporan', function (Blueprint $table): void {
            $table->dropColumn('kode_laporan');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('laporan') || Schema::hasColumn('laporan', 'kode_laporan')) {
            return;
        }

        Schema::table('laporan', function (Blueprint $table): void {
            $table->string('kode_laporan', 50)->nullable();
        });

        foreach (DB::table('laporan')->select('id_laporan')->get() as $report) {
            DB::table('laporan')
                ->where('id_laporan', $report->id_laporan)
                ->update(['kode_laporan' => 'LAP-'.str_pad((string) $report->id_laporan, 6, '0', STR_PAD_LEFT)]);
        }

        Schema::table('laporan', function (Blueprint $table): void {
            $table->unique('kode_laporan');
        });
    }
};
