<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan')) {
            return;
        }

        foreach (Schema::getForeignKeys('laporan') as $foreignKey) {
            if (in_array('pengguna_id', $foreignKey['columns'] ?? [], true) && ! empty($foreignKey['name'])) {
                Schema::table('laporan', function (Blueprint $table) use ($foreignKey): void {
                    $table->dropForeign($foreignKey['name']);
                });
            }
        }

        $columnsToDrop = array_values(array_filter(
            ['pengguna_id', 'catatan', 'ringkasan', 'total_baris'],
            static fn (string $column): bool => Schema::hasColumn('laporan', $column)
        ));

        if ($columnsToDrop !== []) {
            Schema::table('laporan', function (Blueprint $table) use ($columnsToDrop): void {
                $table->dropColumn($columnsToDrop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('laporan')) {
            return;
        }

        Schema::table('laporan', function (Blueprint $table): void {
            if (! Schema::hasColumn('laporan', 'pengguna_id')) {
                $table->foreignId('pengguna_id')
                    ->nullable()
                    ->constrained('pengguna', 'id_pengguna')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('laporan', 'total_baris')) {
                $table->integer('total_baris')->default(0);
            }
            if (! Schema::hasColumn('laporan', 'ringkasan')) {
                $table->json('ringkasan')->nullable();
            }
            if (! Schema::hasColumn('laporan', 'catatan')) {
                $table->text('catatan')->nullable();
            }
        });
    }
};
