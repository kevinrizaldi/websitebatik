<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah seluruh kolom nominal decimal(12,2) menjadi decimal(9,2)
     * (maksimal 9.999.999,99 sehingga nominal jutaan tetap tertampung).
     */
    public function up(): void
    {
        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'harga')) {
                    $table->decimal('harga', 9, 2)->default(0)->change();
                }
                if (Schema::hasColumn('produk', 'harga_coret')) {
                    $table->decimal('harga_coret', 9, 2)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('item_pesanan', 'harga')) {
                    $table->decimal('harga', 9, 2)->default(0)->change();
                }
                if (Schema::hasColumn('item_pesanan', 'subtotal')) {
                    $table->decimal('subtotal', 9, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('pesanan', 'total_harga')) {
                    $table->decimal('total_harga', 9, 2)->change();
                }
                if (Schema::hasColumn('pesanan', 'ongkos_kirim')) {
                    $table->decimal('ongkos_kirim', 9, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table): void {
                if (Schema::hasColumn('pembayaran', 'jumlah_bayar')) {
                    $table->decimal('jumlah_bayar', 9, 2)->default(0)->change();
                }
            });
        }
    }

    /**
     * Kembalikan kolom nominal ke decimal(12,2).
     */
    public function down(): void
    {
        if (Schema::hasTable('produk')) {
            Schema::table('produk', function (Blueprint $table): void {
                if (Schema::hasColumn('produk', 'harga')) {
                    $table->decimal('harga', 12, 2)->default(0)->change();
                }
                if (Schema::hasColumn('produk', 'harga_coret')) {
                    $table->decimal('harga_coret', 12, 2)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('item_pesanan')) {
            Schema::table('item_pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('item_pesanan', 'harga')) {
                    $table->decimal('harga', 12, 2)->default(0)->change();
                }
                if (Schema::hasColumn('item_pesanan', 'subtotal')) {
                    $table->decimal('subtotal', 12, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                if (Schema::hasColumn('pesanan', 'total_harga')) {
                    $table->decimal('total_harga', 12, 2)->change();
                }
                if (Schema::hasColumn('pesanan', 'ongkos_kirim')) {
                    $table->decimal('ongkos_kirim', 12, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table): void {
                if (Schema::hasColumn('pembayaran', 'jumlah_bayar')) {
                    $table->decimal('jumlah_bayar', 12, 2)->default(0)->change();
                }
            });
        }
    }
};
