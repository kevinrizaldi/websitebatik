<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom yang sudah tidak terpakai pada tabel produk dan pesanan.
     */
    public function up(): void
    {
        if (Schema::hasTable('produk') && Schema::hasColumn('produk', 'admin_id')) {
            Schema::table('produk', function (Blueprint $table): void {
                $foreignKeys = collect(DB::select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produk' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
                ))->pluck('CONSTRAINT_NAME')->all();

                if (in_array('products_admin_id_foreign', $foreignKeys, true)) {
                    $table->dropForeign('products_admin_id_foreign');
                }

                $indexes = collect(DB::select('SHOW INDEX FROM `produk`'))->pluck('Key_name')->unique()->all();
                if (in_array('products_admin_id_foreign', $indexes, true)) {
                    $table->dropIndex('products_admin_id_foreign');
                }

                $table->dropColumn('admin_id');
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                $indexes = collect(DB::select('SHOW INDEX FROM `pesanan`'))->pluck('Key_name')->unique()->all();
                if (in_array('orders_midtrans_order_id_unique', $indexes, true)) {
                    $table->dropUnique('orders_midtrans_order_id_unique');
                }

                $cols = array_values(array_filter([
                    'bukti_pembayaran',
                    'midtrans_order_id',
                    'snap_token',
                    'tipe_pembayaran',
                    'transaction_id',
                    'notifikasi_mentah',
                ], static fn (string $c): bool => Schema::hasColumn('pesanan', $c)));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('produk') && ! Schema::hasColumn('produk', 'admin_id')) {
            Schema::table('produk', function (Blueprint $table): void {
                $table->unsignedBigInteger('admin_id')->nullable()->after('id');
                $table->foreign('admin_id', 'products_admin_id_foreign')
                    ->references('id')
                    ->on('pengguna')
                    ->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('pesanan')) {
            Schema::table('pesanan', function (Blueprint $table): void {
                if (! Schema::hasColumn('pesanan', 'midtrans_order_id')) {
                    $table->string('midtrans_order_id', 50)->nullable()->unique('orders_midtrans_order_id_unique')->after('ongkos_kirim');
                }
                if (! Schema::hasColumn('pesanan', 'snap_token')) {
                    $table->string('snap_token', 100)->nullable()->after('midtrans_order_id');
                }
                if (! Schema::hasColumn('pesanan', 'tipe_pembayaran')) {
                    $table->string('tipe_pembayaran', 50)->nullable()->after('status_pembayaran');
                }
                if (! Schema::hasColumn('pesanan', 'transaction_id')) {
                    $table->string('transaction_id', 100)->nullable()->after('tipe_pembayaran');
                }
                if (! Schema::hasColumn('pesanan', 'notifikasi_mentah')) {
                    $table->json('notifikasi_mentah')->nullable()->after('tanggal_pengajuan_batal');
                }
                if (! Schema::hasColumn('pesanan', 'bukti_pembayaran')) {
                    $table->string('bukti_pembayaran')->nullable()->after('metode_pembayaran');
                }
            });
        }
    }
};
