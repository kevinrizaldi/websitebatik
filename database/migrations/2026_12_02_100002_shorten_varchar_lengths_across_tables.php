<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan panjang kolom VARCHAR pada tabel aplikasi agar sesuai dengan isinya.
     */
    public function up(): void
    {
        if (Schema::hasTable('item_keranjang')) {
            Schema::table('item_keranjang', function (Blueprint $table): void {
                if (Schema::hasColumn('item_keranjang', 'session_id')) {
                    $table->string('session_id', 100)->nullable()->change();
                }
                if (Schema::hasColumn('item_keranjang', 'ukuran')) {
                    $table->string('ukuran', 50)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('item_pesanan', 'nama_produk')) {
                    $table->string('nama_produk', 150)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('kategori')) {
            Schema::table('kategori', function (Blueprint $table): void {
                if (Schema::hasColumn('kategori', 'nama_kategori')) {
                    $table->string('nama_kategori', 50)->nullable()->change();
                }
                if (Schema::hasColumn('kategori', 'slug')) {
                    $table->string('slug', 60)->change();
                }
                if (Schema::hasColumn('kategori', 'gambar')) {
                    $table->string('gambar', 150)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('laporan')) {
            Schema::table('laporan', function (Blueprint $table): void {
                if (Schema::hasColumn('laporan', 'judul')) {
                    $table->string('judul', 150)->change();
                }
            });
        }

        if (Schema::hasTable('otp_reset_sandi')) {
            Schema::table('otp_reset_sandi', function (Blueprint $table): void {
                if (Schema::hasColumn('otp_reset_sandi', 'email')) {
                    $table->string('email', 150)->change();
                }
            });
        }

        if (Schema::hasTable('otp_verifikasi_email')) {
            Schema::table('otp_verifikasi_email', function (Blueprint $table): void {
                if (Schema::hasColumn('otp_verifikasi_email', 'email')) {
                    $table->string('email', 150)->change();
                }
            });
        }

        if (Schema::hasTable('pengguna')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                if (Schema::hasColumn('pengguna', 'nama')) {
                    $table->string('nama', 100)->change();
                }
                if (Schema::hasColumn('pengguna', 'email')) {
                    $table->string('email', 150)->change();
                }
                if (Schema::hasColumn('pengguna', 'google_id')) {
                    $table->string('google_id', 50)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'no_telepon')) {
                    $table->string('no_telepon', 20)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'jenis_kelamin')) {
                    $table->string('jenis_kelamin', 20)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'tanggal_lahir')) {
                    $table->string('tanggal_lahir', 20)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'peran')) {
                    $table->string('peran', 20)->default('customer')->change();
                }
            });
        }

        if (Schema::hasTable('pengiriman')) {
            Schema::table('pengiriman', function (Blueprint $table): void {
                if (Schema::hasColumn('pengiriman', 'ekspedisi')) {
                    $table->string('ekspedisi', 100)->default('JNE Reguler')->change();
                }
                if (Schema::hasColumn('pengiriman', 'no_resi')) {
                    $table->string('no_resi', 50)->nullable()->change();
                }
                if (Schema::hasColumn('pengiriman', 'status_pengiriman')) {
                    $table->string('status_pengiriman', 40)->default('Menunggu Pengiriman')->change();
                }
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('pesanan', 'kode_pesanan')) {
                    $table->string('kode_pesanan', 30)->change();
                }
                if (Schema::hasColumn('pesanan', 'nama_pelanggan')) {
                    $table->string('nama_pelanggan', 100)->change();
                }
                if (Schema::hasColumn('pesanan', 'no_telepon')) {
                    $table->string('no_telepon', 20)->change();
                }
                if (Schema::hasColumn('pesanan', 'metode_pembayaran')) {
                    $table->string('metode_pembayaran', 100)->default('Transfer Bank')->change();
                }
                if (Schema::hasColumn('pesanan', 'status')) {
                    $table->string('status', 30)->default('Belum Dibayar')->change();
                }
                if (Schema::hasColumn('pesanan', 'no_resi')) {
                    $table->string('no_resi', 50)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'nama')) {
                    $table->string('nama', 150)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'kode_produk')) {
                    $table->string('kode_produk', 50)->change();
                }
                if (Schema::hasColumn('produk', 'kategori')) {
                    $table->string('kategori', 50)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'status')) {
                    $table->string('status', 30)->default('Tersedia')->change();
                }
                if (Schema::hasColumn('produk', 'material')) {
                    $table->string('material', 100)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'ukuran')) {
                    $table->string('ukuran', 50)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'gambar')) {
                    $table->string('gambar', 150)->nullable()->change();
                }
            });
        }
    }

    /**
     * Mengembalikan panjang kolom VARCHAR ke default 255.
     */
    public function down(): void
    {
        if (Schema::hasTable('item_keranjang')) {
            Schema::table('item_keranjang', function (Blueprint $table): void {
                if (Schema::hasColumn('item_keranjang', 'session_id')) {
                    $table->string('session_id', 255)->nullable()->change();
                }
                if (Schema::hasColumn('item_keranjang', 'ukuran')) {
                    $table->string('ukuran', 255)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('item_pesanan', 'nama_produk')) {
                    $table->string('nama_produk', 255)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('kategori')) {
            Schema::table('kategori', function (Blueprint $table): void {
                if (Schema::hasColumn('kategori', 'nama_kategori')) {
                    $table->string('nama_kategori', 255)->nullable()->change();
                }
                if (Schema::hasColumn('kategori', 'slug')) {
                    $table->string('slug', 255)->change();
                }
                if (Schema::hasColumn('kategori', 'gambar')) {
                    $table->string('gambar', 255)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('laporan')) {
            Schema::table('laporan', function (Blueprint $table): void {
                if (Schema::hasColumn('laporan', 'judul')) {
                    $table->string('judul', 255)->change();
                }
            });
        }

        if (Schema::hasTable('otp_reset_sandi')) {
            Schema::table('otp_reset_sandi', function (Blueprint $table): void {
                if (Schema::hasColumn('otp_reset_sandi', 'email')) {
                    $table->string('email', 255)->change();
                }
            });
        }

        if (Schema::hasTable('otp_verifikasi_email')) {
            Schema::table('otp_verifikasi_email', function (Blueprint $table): void {
                if (Schema::hasColumn('otp_verifikasi_email', 'email')) {
                    $table->string('email', 255)->change();
                }
            });
        }

        if (Schema::hasTable('pengguna')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                if (Schema::hasColumn('pengguna', 'nama')) {
                    $table->string('nama', 255)->change();
                }
                if (Schema::hasColumn('pengguna', 'email')) {
                    $table->string('email', 255)->change();
                }
                if (Schema::hasColumn('pengguna', 'google_id')) {
                    $table->string('google_id', 255)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'no_telepon')) {
                    $table->string('no_telepon', 255)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'jenis_kelamin')) {
                    $table->string('jenis_kelamin', 255)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'tanggal_lahir')) {
                    $table->string('tanggal_lahir', 255)->nullable()->change();
                }
                if (Schema::hasColumn('pengguna', 'peran')) {
                    $table->string('peran', 255)->default('customer')->change();
                }
            });
        }

        if (Schema::hasTable('pengiriman')) {
            Schema::table('pengiriman', function (Blueprint $table): void {
                if (Schema::hasColumn('pengiriman', 'ekspedisi')) {
                    $table->string('ekspedisi', 255)->default('JNE Reguler')->change();
                }
                if (Schema::hasColumn('pengiriman', 'no_resi')) {
                    $table->string('no_resi', 255)->nullable()->change();
                }
                if (Schema::hasColumn('pengiriman', 'status_pengiriman')) {
                    $table->string('status_pengiriman', 255)->default('Menunggu Pengiriman')->change();
                }
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('pesanan', 'kode_pesanan')) {
                    $table->string('kode_pesanan', 255)->change();
                }
                if (Schema::hasColumn('pesanan', 'nama_pelanggan')) {
                    $table->string('nama_pelanggan', 255)->change();
                }
                if (Schema::hasColumn('pesanan', 'no_telepon')) {
                    $table->string('no_telepon', 255)->change();
                }
                if (Schema::hasColumn('pesanan', 'metode_pembayaran')) {
                    $table->string('metode_pembayaran', 255)->default('Transfer Bank')->change();
                }
                if (Schema::hasColumn('pesanan', 'status')) {
                    $table->string('status', 255)->default('Belum Dibayar')->change();
                }
                if (Schema::hasColumn('pesanan', 'no_resi')) {
                    $table->string('no_resi', 255)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'nama')) {
                    $table->string('nama', 255)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'kode_produk')) {
                    $table->string('kode_produk', 255)->change();
                }
                if (Schema::hasColumn('produk', 'kategori')) {
                    $table->string('kategori', 255)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'status')) {
                    $table->string('status', 255)->default('Tersedia')->change();
                }
                if (Schema::hasColumn('produk', 'material')) {
                    $table->string('material', 255)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'ukuran')) {
                    $table->string('ukuran', 255)->nullable()->change();
                }
                if (Schema::hasColumn('produk', 'gambar')) {
                    $table->string('gambar', 255)->nullable()->change();
                }
            });
        }
    }
};
