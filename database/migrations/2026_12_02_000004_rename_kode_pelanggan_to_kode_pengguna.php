<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengguna')) {
            return;
        }

        if (Schema::hasColumn('pengguna', 'kode_pelanggan') && ! Schema::hasColumn('pengguna', 'kode_pengguna')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->renameColumn('kode_pelanggan', 'kode_pengguna');
            });
        }

        if (! Schema::hasColumn('pengguna', 'kode_pengguna')) {
            return;
        }

        $admins = DB::table('pengguna')
            ->where('peran', 'admin')
            ->get(['id_pengguna', 'kode_pengguna']);

        foreach ($admins as $admin) {
            if (is_string($admin->kode_pengguna) && str_starts_with($admin->kode_pengguna, 'ADM-')) {
                continue;
            }

            do {
                $code = 'ADM-'.date('Ymd').'-'.strtoupper(Str::random(6));
            } while (DB::table('pengguna')->where('kode_pengguna', $code)->exists());

            DB::table('pengguna')
                ->where('id_pengguna', $admin->id_pengguna)
                ->update(['kode_pengguna' => $code]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengguna')
            && Schema::hasColumn('pengguna', 'kode_pengguna')
            && ! Schema::hasColumn('pengguna', 'kode_pelanggan')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->renameColumn('kode_pengguna', 'kode_pelanggan');
            });
        }
    }
};
