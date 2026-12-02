<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan panjang kolom VARCHAR yang masih 255 pada tabel bisnis ke ukuran standar.
     */
    public function up(): void
    {
        if (Schema::hasTable('pengguna')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->string('nama', 100)->change();
                $table->string('email', 150)->change();
                $table->string('google_id', 50)->nullable()->change();
                $table->string('no_telepon', 20)->nullable()->change();
                $table->string('jenis_kelamin', 20)->nullable()->change();
                $table->string('tanggal_lahir', 20)->nullable()->change();
                $table->string('peran', 20)->default('customer')->change();
            });
        }

        if (Schema::hasTable('kategori')) {
            Schema::table('kategori', function (Blueprint $table): void {
                $table->string('nama_kategori', 100)->nullable()->change();
                $table->string('slug', 100)->change();
            });
        }

        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                $table->string('nama', 150)->nullable()->change();
                $table->string('kode_produk', 50)->change();
                $table->string('kategori', 100)->nullable()->change();
                $table->string('status', 30)->default('Tersedia')->change();
                $table->string('material', 100)->nullable()->change();
                $table->string('ukuran', 50)->nullable()->change();
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $table->string('kode_pesanan', 50)->change();
                $table->string('nama_pelanggan', 100)->change();
                $table->string('no_telepon', 20)->change();
                $table->string('metode_pembayaran', 50)->default('Transfer Bank')->change();
                $table->string('no_resi', 50)->nullable()->change();
                $table->string('status', 40)->default('Belum Dibayar')->change();
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                $table->string('nama_produk', 150)->nullable()->change();
            });
        }

        if (Schema::hasTable('pengiriman')) {
            Schema::table('pengiriman', function (Blueprint $table): void {
                $table->string('ekspedisi', 100)->default('JNE Reguler')->change();
                $table->string('no_resi', 50)->nullable()->change();
                $table->string('status_pengiriman', 50)->default('Menunggu Pengiriman')->change();
            });
        }

        if (Schema::hasTable('item_keranjang')) {
            Schema::table('item_keranjang', function (Blueprint $table): void {
                $table->string('session_id', 100)->nullable()->change();
                $table->string('ukuran', 20)->nullable()->change();
            });
        }

        if (Schema::hasTable('laporan')) {
            Schema::table('laporan', function (Blueprint $table): void {
                $table->string('judul', 150)->change();
            });
        }

        if (Schema::hasTable('otp_verifikasi_email')) {
            Schema::table('otp_verifikasi_email', function (Blueprint $table): void {
                $table->string('email', 150)->change();
            });
        }

        if (Schema::hasTable('otp_reset_sandi')) {
            Schema::table('otp_reset_sandi', function (Blueprint $table): void {
                $table->string('email', 150)->change();
            });
        }
    }

    /**
     * Mengembalikan panjang kolom VARCHAR ke default 255.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengguna')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->string('nama', 255)->change();
                $table->string('email', 255)->change();
                $table->string('google_id', 255)->nullable()->change();
                $table->string('no_telepon', 255)->nullable()->change();
                $table->string('jenis_kelamin', 255)->nullable()->change();
                $table->string('tanggal_lahir', 255)->nullable()->change();
                $table->string('peran', 255)->default('customer')->change();
            });
        }

        if (Schema::hasTable('kategori')) {
            Schema::table('kategori', function (Blueprint $table): void {
                $table->string('nama_kategori', 255)->nullable()->change();
                $table->string('slug', 255)->change();
            });
        }

        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                $table->string('nama', 255)->nullable()->change();
                $table->string('kode_produk', 255)->change();
                $table->string('kategori', 255)->nullable()->change();
                $table->string('status', 255)->default('Tersedia')->change();
                $table->string('material', 255)->nullable()->change();
                $table->string('ukuran', 255)->nullable()->change();
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $table->string('kode_pesanan', 255)->change();
                $table->string('nama_pelanggan', 255)->change();
                $table->string('no_telepon', 255)->change();
                $table->string('metode_pembayaran', 255)->default('Transfer Bank')->change();
                $table->string('no_resi', 255)->nullable()->change();
                $table->string('status', 255)->default('Belum Dibayar')->change();
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                $table->string('nama_produk', 255)->nullable()->change();
            });
        }

        if (Schema::hasTable('pengiriman')) {
            Schema::table('pengiriman', function (Blueprint $table): void {
                $table->string('ekspedisi', 255)->default('JNE Reguler')->change();
                $table->string('no_resi', 255)->nullable()->change();
                $table->string('status_pengiriman', 255)->default('Menunggu Pengiriman')->change();
            });
        }

        if (Schema::hasTable('item_keranjang')) {
            Schema::table('item_keranjang', function (Blueprint $table): void {
                $table->string('session_id', 255)->nullable()->change();
                $table->string('ukuran', 255)->nullable()->change();
            });
        }

        if (Schema::hasTable('laporan')) {
            Schema::table('laporan', function (Blueprint $table): void {
                $table->string('judul', 255)->change();
            });
        }

        if (Schema::hasTable('otp_verifikasi_email')) {
            Schema::table('otp_verifikasi_email', function (Blueprint $table): void {
                $table->string('email', 255)->change();
            });
        }

        if (Schema::hasTable('otp_reset_sandi')) {
            Schema::table('otp_reset_sandi', function (Blueprint $table): void {
                $table->string('email', 255)->change();
            });
        }
    }
};
