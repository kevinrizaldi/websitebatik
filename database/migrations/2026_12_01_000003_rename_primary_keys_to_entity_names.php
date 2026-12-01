<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peta nama tabel bisnis ke nama kolom Primary Key barunya.
     *
     * @var array<string, string>
     */
    private const PK_MAP = [
        'pengguna' => 'id_pengguna',
        'kategori' => 'id_kategori',
        'produk' => 'id_produk',
        'alamat' => 'id_alamat',
        'item_keranjang' => 'id_item_keranjang',
        'pesanan' => 'id_pesanan',
        'item_pesanan' => 'id_item_pesanan',
        'pembayaran' => 'id_pembayaran',
        'pengiriman' => 'id_pengiriman',
        'ulasan' => 'id_ulasan',
        'pengaturan_toko' => 'id_pengaturan_toko',
        'laporan' => 'id_laporan',
        'otp_verifikasi_email' => 'id_otp_verifikasi_email',
        'otp_reset_sandi' => 'id_otp_reset_sandi',
    ];

    /**
     * Ubah seluruh Primary Key tabel bisnis dari `id` menjadi `id_<nama_tabel>`.
     */
    public function up(): void
    {
        $this->migratePrimaryKeys(toEntityPk: true);
    }

    /**
     * Kembalikan seluruh Primary Key tabel bisnis dari `id_<nama_tabel>` menjadi `id`.
     */
    public function down(): void
    {
        $this->migratePrimaryKeys(toEntityPk: false);
    }

    private function migratePrimaryKeys(bool $toEntityPk): void
    {
        /** @var array<string, list<array<string, mixed>>> $droppedForeignKeys */
        $droppedForeignKeys = [];

        // 1. Kumpulkan & drop seluruh FK yang merujuk ke PK tabel target
        foreach (array_keys(self::PK_MAP) as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $matchingFks = [];
            foreach (Schema::getForeignKeys($tableName) as $fk) {
                $foreignTable = $fk['foreign_table'] ?? null;
                if (! is_string($foreignTable) || ! array_key_exists($foreignTable, self::PK_MAP)) {
                    continue;
                }

                $expectedOldRef = $toEntityPk ? 'id' : self::PK_MAP[$foreignTable];
                if (in_array($expectedOldRef, $fk['foreign_columns'] ?? [], true)) {
                    $matchingFks[] = $fk;
                }
            }

            if ($matchingFks === []) {
                continue;
            }

            $droppedForeignKeys[$tableName] = $matchingFks;
            Schema::table($tableName, function (Blueprint $table) use ($matchingFks): void {
                foreach ($matchingFks as $fk) {
                    if (! empty($fk['name'])) {
                        $table->dropForeign($fk['name']);
                    } else {
                        $table->dropForeign($fk['columns']);
                    }
                }
            });
        }

        // 2. Rename kolom Primary Key pada setiap tabel bisnis
        foreach (self::PK_MAP as $tableName => $entityPk) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $from = $toEntityPk ? 'id' : $entityPk;
            $to = $toEntityPk ? $entityPk : 'id';

            if (Schema::hasColumn($tableName, $from) && ! Schema::hasColumn($tableName, $to)) {
                Schema::table($tableName, function (Blueprint $table) use ($from, $to): void {
                    $table->renameColumn($from, $to);
                });
            }
        }

        // 3. Buat ulang FK agar merujuk ke nama kolom Primary Key yang baru
        foreach ($droppedForeignKeys as $tableName => $fks) {
            Schema::table($tableName, function (Blueprint $table) use ($fks, $toEntityPk): void {
                foreach ($fks as $fk) {
                    $foreignTable = $fk['foreign_table'];
                    $fromRef = $toEntityPk ? 'id' : self::PK_MAP[$foreignTable];
                    $toRef = $toEntityPk ? self::PK_MAP[$foreignTable] : 'id';

                    $newReferences = array_map(
                        static fn (string $col): string => $col === $fromRef ? $toRef : $col,
                        $fk['foreign_columns']
                    );

                    $constraint = $table->foreign($fk['columns'], $fk['name'] ?: null)
                        ->references($newReferences)
                        ->on($foreignTable);

                    if (! empty($fk['on_delete'])) {
                        $constraint->onDelete(strtolower((string) $fk['on_delete']));
                    }
                    if (! empty($fk['on_update'])) {
                        $constraint->onUpdate(strtolower((string) $fk['on_update']));
                    }
                }
            });
        }
    }
};
