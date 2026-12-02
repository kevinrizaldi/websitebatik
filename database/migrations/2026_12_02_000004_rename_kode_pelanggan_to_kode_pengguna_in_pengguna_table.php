<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Ubah nama kolom kode_pelanggan menjadi kode_pengguna pada tabel pengguna
     * dan pastikan seluruh data pengguna memiliki prefix sesuai perannya (ADM / CST).
     */
    public function up(): void
    {
        if (! Schema::hasTable('pengguna')) {
            return;
        }

        Schema::table('pengguna', function (Blueprint $table): void {
            if (Schema::hasColumn('pengguna', 'kode_pelanggan') && ! Schema::hasColumn('pengguna', 'kode_pengguna')) {
                $table->renameColumn('kode_pelanggan', 'kode_pengguna');
            }
        });

        if (! Schema::hasColumn('pengguna', 'kode_pengguna')) {
            return;
        }

        $users = DB::table('pengguna')->select('id_pengguna', 'peran', 'kode_pengguna')->get();

        foreach ($users as $user) {
            $prefix = strtolower((string) ($user->peran ?? '')) === 'admin' ? 'ADM' : 'CST';
            $currentCode = $user->kode_pengguna;

            if (is_string($currentCode) && str_starts_with($currentCode, $prefix.'-')) {
                continue;
            }

            if (is_string($currentCode) && preg_match('/^[A-Z]+-(.+)$/', $currentCode, $matches) === 1) {
                $candidate = $prefix.'-'.$matches[1];
                $exists = DB::table('pengguna')
                    ->where('kode_pengguna', $candidate)
                    ->where('id_pengguna', '!=', $user->id_pengguna)
                    ->exists();

                if (! $exists) {
                    DB::table('pengguna')
                        ->where('id_pengguna', $user->id_pengguna)
                        ->update(['kode_pengguna' => $candidate]);

                    continue;
                }
            }

            do {
                $newCode = $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(6));
            } while (DB::table('pengguna')->where('kode_pengguna', $newCode)->exists());

            DB::table('pengguna')
                ->where('id_pengguna', $user->id_pengguna)
                ->update(['kode_pengguna' => $newCode]);
        }
    }

    /**
     * Kembalikan nama kolom kode_pengguna menjadi kode_pelanggan pada tabel pengguna.
     */
    public function down(): void
    {
        if (! Schema::hasTable('pengguna')) {
            return;
        }

        Schema::table('pengguna', function (Blueprint $table): void {
            if (Schema::hasColumn('pengguna', 'kode_pengguna') && ! Schema::hasColumn('pengguna', 'kode_pelanggan')) {
                $table->renameColumn('kode_pengguna', 'kode_pelanggan');
            }
        });
    }
};
