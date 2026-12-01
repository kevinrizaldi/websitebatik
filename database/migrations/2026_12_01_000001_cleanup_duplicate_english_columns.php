<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sinkronisasi data ke kolom Bahasa Indonesia lalu hapus kolom duplikat Bahasa Inggris.
     */
    public function up(): void
    {
        // 1. categories
        if (Schema::hasTable('categories')) {
            if (Schema::hasColumn('categories', 'name')) {
                DB::statement("UPDATE `categories` SET `nama_kategori` = COALESCE(NULLIF(`nama_kategori`, ''), `name`)");
            }
            if (Schema::hasColumn('categories', 'description')) {
                DB::statement("UPDATE `categories` SET `deskripsi` = COALESCE(`deskripsi`, `description`)");
            }
            if (Schema::hasColumn('categories', 'image')) {
                DB::statement("UPDATE `categories` SET `gambar` = COALESCE(`gambar`, `image`)");
            }

            Schema::table('categories', function (Blueprint $table): void {
                $cols = array_values(array_filter(
                    ['name', 'description', 'image'],
                    static fn (string $c): bool => Schema::hasColumn('categories', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        // 2. products
        if (Schema::hasTable('products')) {
            if (Schema::hasColumn('products', 'category_id')) {
                DB::statement("UPDATE `products` SET `kategori_id` = COALESCE(`kategori_id`, `category_id`)");
            }
            if (Schema::hasColumn('products', 'name')) {
                DB::statement("UPDATE `products` SET `nama` = COALESCE(NULLIF(`nama`, ''), `name`)");
            }
            if (Schema::hasColumn('products', 'product_type')) {
                DB::statement("UPDATE `products` SET `jenis_produk` = COALESCE(`jenis_produk`, `product_type`)");
            }
            if (Schema::hasColumn('products', 'category')) {
                DB::statement("UPDATE `products` SET `kategori` = COALESCE(NULLIF(`kategori`, ''), `category`)");
            }
            if (Schema::hasColumn('products', 'price')) {
                DB::statement("UPDATE `products` SET `harga` = CASE WHEN `harga` = 0 AND `price` > 0 THEN `price` ELSE `harga` END");
            }
            if (Schema::hasColumn('products', 'stock')) {
                DB::statement("UPDATE `products` SET `stok` = CASE WHEN `stok` = 0 AND `stock` > 0 THEN `stock` ELSE `stok` END");
            }
            if (Schema::hasColumn('products', 'weight')) {
                DB::statement("UPDATE `products` SET `berat` = COALESCE(NULLIF(`berat`, 0), `weight`, 300)");
            }
            if (Schema::hasColumn('products', 'description')) {
                DB::statement("UPDATE `products` SET `deskripsi` = COALESCE(`deskripsi`, `description`)");
            }
            if (Schema::hasColumn('products', 'size')) {
                DB::statement("UPDATE `products` SET `ukuran` = COALESCE(`ukuran`, `size`)");
            }
            if (Schema::hasColumn('products', 'size_stock')) {
                DB::statement("UPDATE `products` SET `stok_ukuran` = COALESCE(`stok_ukuran`, `size_stock`)");
            }
            if (Schema::hasColumn('products', 'image')) {
                DB::statement("UPDATE `products` SET `gambar` = COALESCE(`gambar`, `image`)");
            }
            if (Schema::hasColumn('products', 'other_images')) {
                DB::statement("UPDATE `products` SET `gambar_lainnya` = COALESCE(`gambar_lainnya`, `other_images`)");
            }

            Schema::table('products', function (Blueprint $table): void {
                if (Schema::hasColumn('products', 'category_id')) {
                    $table->dropForeign(['category_id']);
                }
                $cols = array_values(array_filter([
                    'category_id', 'name', 'product_type', 'category',
                    'price', 'stock', 'weight', 'description',
                    'size', 'size_stock', 'image', 'other_images',
                ], static fn (string $c): bool => Schema::hasColumn('products', $c)));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }

                $indexes = collect(DB::select("SHOW INDEX FROM `products`"))->pluck('Key_name')->unique()->all();
                if (! in_array('products_kategori_id_foreign', $indexes, true)) {
                    $table->foreign('kategori_id', 'products_kategori_id_foreign')
                        ->references('id')
                        ->on('categories')
                        ->nullOnDelete();
                }
            });
        }

        // 3. addresses
        if (Schema::hasTable('addresses')) {
            if (Schema::hasColumn('addresses', 'label')) {
                DB::statement("UPDATE `addresses` SET `label_alamat` = COALESCE(NULLIF(`label_alamat`, ''), `label`)");
            }
            if (Schema::hasColumn('addresses', 'recipient_name')) {
                DB::statement("UPDATE `addresses` SET `penerima` = COALESCE(NULLIF(`penerima`, ''), `recipient_name`)");
            }
            if (Schema::hasColumn('addresses', 'phone')) {
                DB::statement("UPDATE `addresses` SET `no_telepon` = COALESCE(NULLIF(`no_telepon`, ''), `phone`)");
            }
            if (Schema::hasColumn('addresses', 'full_address')) {
                DB::statement("UPDATE `addresses` SET `alamat_lengkap` = COALESCE(NULLIF(`alamat_lengkap`, ''), `full_address`)");
            }
            if (Schema::hasColumn('addresses', 'city')) {
                DB::statement("UPDATE `addresses` SET `kota` = COALESCE(NULLIF(`kota`, ''), `city`)");
            }
            if (Schema::hasColumn('addresses', 'province')) {
                DB::statement("UPDATE `addresses` SET `provinsi` = COALESCE(`provinsi`, `province`)");
            }
            if (Schema::hasColumn('addresses', 'district')) {
                DB::statement("UPDATE `addresses` SET `kecamatan` = COALESCE(`kecamatan`, `district`)");
            }
            if (Schema::hasColumn('addresses', 'postal_code')) {
                DB::statement("UPDATE `addresses` SET `kode_pos` = COALESCE(`kode_pos`, `postal_code`)");
            }
            if (Schema::hasColumn('addresses', 'is_primary')) {
                DB::statement("UPDATE `addresses` SET `is_utama` = GREATEST(COALESCE(`is_utama`, 0), COALESCE(`is_primary`, 0))");
            }

            Schema::table('addresses', function (Blueprint $table): void {
                $cols = array_values(array_filter([
                    'label', 'recipient_name', 'phone', 'full_address',
                    'city', 'province', 'district', 'postal_code', 'is_primary',
                ], static fn (string $c): bool => Schema::hasColumn('addresses', $c)));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        // 4. cart_items
        if (Schema::hasTable('cart_items')) {
            if (Schema::hasColumn('cart_items', 'product_id')) {
                DB::statement("UPDATE `cart_items` SET `produk_id` = COALESCE(`produk_id`, `product_id`)");
            }
            if (Schema::hasColumn('cart_items', 'size')) {
                DB::statement("UPDATE `cart_items` SET `ukuran` = COALESCE(`ukuran`, `size`)");
            }
            if (Schema::hasColumn('cart_items', 'variant')) {
                DB::statement("UPDATE `cart_items` SET `varian` = COALESCE(`varian`, `variant`)");
            }
            if (Schema::hasColumn('cart_items', 'quantity')) {
                DB::statement("UPDATE `cart_items` SET `qty` = COALESCE(NULLIF(`qty`, 0), `quantity`, 1)");
            }

            Schema::table('cart_items', function (Blueprint $table): void {
                if (Schema::hasColumn('cart_items', 'product_id')) {
                    $table->dropForeign(['product_id']);
                }
                $cols = array_values(array_filter(
                    ['product_id', 'size', 'variant', 'quantity'],
                    static fn (string $c): bool => Schema::hasColumn('cart_items', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }

                $indexes = collect(DB::select("SHOW INDEX FROM `cart_items`"))->pluck('Key_name')->unique()->all();
                if (! in_array('cart_items_produk_id_foreign', $indexes, true)) {
                    $table->unsignedBigInteger('produk_id')->nullable(false)->change();
                    $table->foreign('produk_id', 'cart_items_produk_id_foreign')
                        ->references('id')
                        ->on('products')
                        ->cascadeOnDelete();
                }
            });
        }

        // 5. order_items
        if (Schema::hasTable('order_items')) {
            if (Schema::hasColumn('order_items', 'product_id')) {
                DB::statement("UPDATE `order_items` SET `produk_id` = COALESCE(`produk_id`, `product_id`)");
            }
            if (Schema::hasColumn('order_items', 'product_name')) {
                DB::statement("UPDATE `order_items` SET `produk_name` = COALESCE(NULLIF(`produk_name`, ''), `product_name`)");
            }

            Schema::table('order_items', function (Blueprint $table): void {
                if (Schema::hasColumn('order_items', 'product_id')) {
                    $table->dropForeign(['product_id']);
                }
                $cols = array_values(array_filter(
                    ['product_id', 'product_name'],
                    static fn (string $c): bool => Schema::hasColumn('order_items', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }

                $indexes = collect(DB::select("SHOW INDEX FROM `order_items`"))->pluck('Key_name')->unique()->all();
                if (! in_array('order_items_produk_id_foreign', $indexes, true)) {
                    $table->foreign('produk_id', 'order_items_produk_id_foreign')
                        ->references('id')
                        ->on('products')
                        ->nullOnDelete();
                }
            });
        }

        // 6. payments
        if (Schema::hasTable('payments')) {
            if (Schema::hasColumn('payments', 'status')) {
                DB::statement("UPDATE `payments` SET `status_pembayaran` = COALESCE(NULLIF(`status_pembayaran`, ''), `status`, 'pending')");
            }
            if (Schema::hasColumn('payments', 'payment_type')) {
                DB::statement("UPDATE `payments` SET `metode_pembayaran` = COALESCE(`metode_pembayaran`, `payment_type`)");
            }
            if (Schema::hasColumn('payments', 'gross_amount')) {
                DB::statement("UPDATE `payments` SET `jumlah_bayar` = CASE WHEN `jumlah_bayar` = 0 AND `gross_amount` > 0 THEN `gross_amount` ELSE `jumlah_bayar` END");
            }
            if (Schema::hasColumn('payments', 'paid_at')) {
                DB::statement("UPDATE `payments` SET `tanggal_bayar` = COALESCE(`tanggal_bayar`, `paid_at`)");
            }
            if (Schema::hasColumn('payments', 'raw_notification')) {
                DB::statement("UPDATE `payments` SET `payment_response` = COALESCE(`payment_response`, `raw_notification`)");
            }

            Schema::table('payments', function (Blueprint $table): void {
                $indexes = collect(DB::select("SHOW INDEX FROM `payments`"))->pluck('Key_name')->unique()->all();
                // Buat index baru terlebih dahulu agar FK order_id tetap memiliki index pendukung
                if (! in_array('payments_status_pembayaran_index', $indexes, true)) {
                    $table->index('status_pembayaran', 'payments_status_pembayaran_index');
                }
                if (! in_array('payments_order_id_status_pembayaran_index', $indexes, true)) {
                    $table->index(['order_id', 'status_pembayaran'], 'payments_order_id_status_pembayaran_index');
                }

                if (in_array('payments_order_id_status_index', $indexes, true)) {
                    $table->dropIndex('payments_order_id_status_index');
                }
                if (in_array('payments_status_index', $indexes, true)) {
                    $table->dropIndex('payments_status_index');
                }

                $cols = array_values(array_filter(
                    ['status', 'payment_type', 'gross_amount', 'paid_at', 'raw_notification'],
                    static fn (string $c): bool => Schema::hasColumn('payments', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        // 7. shipments
        if (Schema::hasTable('shipments')) {
            if (Schema::hasColumn('shipments', 'courier')) {
                DB::statement("UPDATE `shipments` SET `ekspedisi` = COALESCE(NULLIF(`ekspedisi`, ''), `courier`)");
            }
            if (Schema::hasColumn('shipments', 'tracking_number')) {
                DB::statement("UPDATE `shipments` SET `no_resi` = COALESCE(`no_resi`, `tracking_number`)");
            }
            if (Schema::hasColumn('shipments', 'shipped_at')) {
                DB::statement("UPDATE `shipments` SET `tanggal_kirim` = COALESCE(`tanggal_kirim`, `shipped_at`)");
            }
            if (Schema::hasColumn('shipments', 'shipping_status')) {
                DB::statement("UPDATE `shipments` SET `status_pengiriman` = COALESCE(NULLIF(`status_pengiriman`, ''), `shipping_status`, 'Menunggu Pengiriman')");
            }
            if (Schema::hasColumn('shipments', 'notes')) {
                DB::statement("UPDATE `shipments` SET `catatan` = COALESCE(`catatan`, `notes`)");
            }

            Schema::table('shipments', function (Blueprint $table): void {
                $cols = array_values(array_filter(
                    ['courier', 'tracking_number', 'shipped_at', 'shipping_status', 'notes'],
                    static fn (string $c): bool => Schema::hasColumn('shipments', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        // 8. reviews
        if (Schema::hasTable('reviews')) {
            if (Schema::hasColumn('reviews', 'product_id')) {
                DB::statement("UPDATE `reviews` SET `produk_id` = COALESCE(`produk_id`, `product_id`)");
            }
            if (Schema::hasColumn('reviews', 'image_path')) {
                DB::statement("UPDATE `reviews` SET `photos` = JSON_ARRAY(`image_path`) WHERE (`photos` IS NULL OR JSON_LENGTH(`photos`) = 0) AND `image_path` IS NOT NULL AND `image_path` != ''");
            }

            Schema::table('reviews', function (Blueprint $table): void {
                $indexes = collect(DB::select("SHOW INDEX FROM `reviews`"))->pluck('Key_name')->unique()->all();
                $table->unsignedBigInteger('produk_id')->nullable(false)->change();
                if (! in_array('reviews_produk_id_foreign', $indexes, true)) {
                    $table->foreign('produk_id', 'reviews_produk_id_foreign')
                        ->references('id')
                        ->on('products')
                        ->cascadeOnDelete();
                }
                if (! in_array('reviews_order_produk_unique', $indexes, true)) {
                    $table->unique(['order_id', 'produk_id'], 'reviews_order_produk_unique');
                }

                if (in_array('reviews_order_product_unique', $indexes, true)) {
                    $table->dropUnique('reviews_order_product_unique');
                }
                if (Schema::hasColumn('reviews', 'product_id')) {
                    $table->dropForeign(['product_id']);
                }

                $cols = array_values(array_filter(
                    ['product_id', 'image_path'],
                    static fn (string $c): bool => Schema::hasColumn('reviews', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }

    /**
     * Reverse the migrations (struktur pembersihan bersifat satu arah setelah backup).
     */
    public function down(): void
    {
        // Sengaja dikosongkan; gunakan backup SQL jika perlu rollback penuh.
    }
};
