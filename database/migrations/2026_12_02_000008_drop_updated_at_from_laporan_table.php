<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan') || ! Schema::hasColumn('laporan', 'updated_at')) {
            return;
        }

        Schema::table('laporan', function (Blueprint $table): void {
            $table->dropColumn('updated_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('laporan') || Schema::hasColumn('laporan', 'updated_at')) {
            return;
        }

        Schema::table('laporan', function (Blueprint $table): void {
            $table->timestamp('updated_at')->nullable();
        });
    }
};
