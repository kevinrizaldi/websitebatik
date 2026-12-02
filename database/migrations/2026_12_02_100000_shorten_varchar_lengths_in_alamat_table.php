<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan panjang kolom VARCHAR pada tabel alamat ke ukuran standar.
     */
    public function up(): void
    {
        if (! Schema::hasTable('alamat')) {
            return;
        }

        Schema::table('alamat', function (Blueprint $table): void {
            if (Schema::hasColumn('alamat', 'label_alamat')) {
                $table->string('label_alamat', 50)->default('Rumah')->change();
            }
            if (Schema::hasColumn('alamat', 'penerima')) {
                $table->string('penerima', 100)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'no_telepon')) {
                $table->string('no_telepon', 20)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'detail_lainnya')) {
                $table->string('detail_lainnya', 150)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'kota')) {
                $table->string('kota', 100)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'provinsi')) {
                $table->string('provinsi', 100)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'kecamatan')) {
                $table->string('kecamatan', 100)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'kode_pos')) {
                $table->string('kode_pos', 10)->nullable()->change();
            }
        });
    }

    /**
     * Mengembalikan panjang kolom VARCHAR ke default 255.
     */
    public function down(): void
    {
        if (! Schema::hasTable('alamat')) {
            return;
        }

        Schema::table('alamat', function (Blueprint $table): void {
            if (Schema::hasColumn('alamat', 'label_alamat')) {
                $table->string('label_alamat', 255)->default('Rumah')->change();
            }
            if (Schema::hasColumn('alamat', 'penerima')) {
                $table->string('penerima', 255)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'no_telepon')) {
                $table->string('no_telepon', 255)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'detail_lainnya')) {
                $table->string('detail_lainnya', 255)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'kota')) {
                $table->string('kota', 255)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'provinsi')) {
                $table->string('provinsi', 255)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'kecamatan')) {
                $table->string('kecamatan', 255)->nullable()->change();
            }
            if (Schema::hasColumn('alamat', 'kode_pos')) {
                $table->string('kode_pos', 255)->nullable()->change();
            }
        });
    }
};
