<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan panjang kolom VARCHAR pada tabel ulasan ke ukuran standar.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ulasan')) {
            return;
        }

        Schema::table('ulasan', function (Blueprint $table): void {
            if (Schema::hasColumn('ulasan', 'nama_pelanggan')) {
                $table->string('nama_pelanggan', 100)->change();
            }
            if (Schema::hasColumn('ulasan', 'status')) {
                $table->string('status', 30)->default('Menunggu')->change();
            }
        });
    }

    /**
     * Mengembalikan panjang kolom VARCHAR ke default 255.
     */
    public function down(): void
    {
        if (! Schema::hasTable('ulasan')) {
            return;
        }

        Schema::table('ulasan', function (Blueprint $table): void {
            if (Schema::hasColumn('ulasan', 'nama_pelanggan')) {
                $table->string('nama_pelanggan', 255)->change();
            }
            if (Schema::hasColumn('ulasan', 'status')) {
                $table->string('status', 255)->default('Menunggu')->change();
            }
        });
    }
};
