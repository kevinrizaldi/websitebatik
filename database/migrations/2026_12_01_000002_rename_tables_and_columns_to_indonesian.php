<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah seluruh nama tabel bisnis dan sisa kolom Bahasa Inggris ke Bahasa Indonesia.
     */
    public function up(): void
    {
        // 1. Rename tabel-tabel bisnis ke Bahasa Indonesia
        $tableRenames = [
            'users' => 'pengguna',
            'categories' => 'kategori',
            'products' => 'produk',
            'addresses' => 'alamat',
            'cart_items' => 'item_keranjang',
            'orders' => 'pesanan',
            'order_items' => 'item_pesanan',
            'payments' => 'pembayaran',
            'shipments' => 'pengiriman',
            'reviews' => 'ulasan',
            'store_settings' => 'pengaturan_toko',
            'laporans' => 'laporan',
            'email_verification_otps' => 'otp_verifikasi_email',
            'password_reset_otps' => 'otp_reset_sandi',
        ];

        foreach ($tableRenames as $from => $to) {
            if (Schema::hasTable($from) && ! Schema::hasTable($to)) {
                Schema::rename($from, $to);
            }
        }

        // 2. Rename sisa kolom Inggris -> Indonesia di masing-masing tabel
        if (Schema::hasTable('pengguna')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                if (Schema::hasColumn('pengguna', 'customer_code')) {
                    $table->renameColumn('customer_code', 'kode_pelanggan');
                }
                if (Schema::hasColumn('pengguna', 'name')) {
                    $table->renameColumn('name', 'nama');
                }
                if (Schema::hasColumn('pengguna', 'phone')) {
                    $table->renameColumn('phone', 'no_telepon');
                }
                if (Schema::hasColumn('pengguna', 'role')) {
                    $table->renameColumn('role', 'peran');
                }
            });
        }

        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'is_featured')) {
                    $table->renameColumn('is_featured', 'unggulan');
                }
            });
        }

        if (Schema::hasTable('alamat')) {
            Schema::table('alamat', function (Blueprint $table): void {
                if (Schema::hasColumn('alamat', 'user_id')) {
                    $table->renameColumn('user_id', 'pengguna_id');
                }
            });
        }

        if (Schema::hasTable('item_keranjang')) {
            Schema::table('item_keranjang', function (Blueprint $table): void {
                if (Schema::hasColumn('item_keranjang', 'user_id')) {
                    $table->renameColumn('user_id', 'pengguna_id');
                }
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $renames = [
                    'user_id' => 'pengguna_id',
                    'code' => 'kode_pesanan',
                    'customer_name' => 'nama_pelanggan',
                    'address' => 'alamat',
                    'phone' => 'no_telepon',
                    'total_price' => 'total_harga',
                    'shipping_cost' => 'ongkos_kirim',
                    'payment_status' => 'status_pembayaran',
                    'payment_type' => 'tipe_pembayaran',
                    'paid_at' => 'tanggal_bayar',
                    'payment_deadline' => 'batas_pembayaran',
                    'cancel_requested_at' => 'tanggal_pengajuan_batal',
                    'raw_notification' => 'notifikasi_mentah',
                    'payment_method' => 'metode_pembayaran',
                    'payment_proof' => 'bukti_pembayaran',
                    'tracking_number' => 'no_resi',
                ];
                foreach ($renames as $from => $to) {
                    if (Schema::hasColumn('pesanan', $from)) {
                        $table->renameColumn($from, $to);
                    }
                }
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                $renames = [
                    'order_id' => 'pesanan_id',
                    'produk_name' => 'nama_produk',
                    'price' => 'harga',
                    'quantity' => 'jumlah',
                ];
                foreach ($renames as $from => $to) {
                    if (Schema::hasColumn('item_pesanan', $from)) {
                        $table->renameColumn($from, $to);
                    }
                }
            });
        }

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table): void {
                $renames = [
                    'order_id' => 'pesanan_id',
                    'payment_details' => 'detail_pembayaran',
                    'expires_at' => 'kedaluwarsa_pada',
                ];
                foreach ($renames as $from => $to) {
                    if (Schema::hasColumn('pembayaran', $from)) {
                        $table->renameColumn($from, $to);
                    }
                }
            });
        }

        if (Schema::hasTable('pengiriman')) {
            Schema::table('pengiriman', function (Blueprint $table): void {
                if (Schema::hasColumn('pengiriman', 'order_id')) {
                    $table->renameColumn('order_id', 'pesanan_id');
                }
            });
        }

        if (Schema::hasTable('ulasan')) {
            Schema::table('ulasan', function (Blueprint $table): void {
                $renames = [
                    'order_id' => 'pesanan_id',
                    'user_id' => 'pengguna_id',
                    'customer_name' => 'nama_pelanggan',
                    'comment' => 'komentar',
                    'photos' => 'foto',
                ];
                foreach ($renames as $from => $to) {
                    if (Schema::hasColumn('ulasan', $from)) {
                        $table->renameColumn($from, $to);
                    }
                }
            });
        }

        if (Schema::hasTable('laporan')) {
            Schema::table('laporan', function (Blueprint $table): void {
                if (Schema::hasColumn('laporan', 'user_id')) {
                    $table->renameColumn('user_id', 'pengguna_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Gunakan backup SQL untuk rollback penuh.
    }
};
