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
        Schema::table('users', function (Blueprint $table) {
            $table->string('customer_code', 30)->nullable()->unique()->after('id');
        });

        // Generate customer_code untuk user yang sudah ada
        $users = DB::table('users')->whereNull('customer_code')->get();

        foreach ($users as $user) {
            do {
                $code = 'CST-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            } while (DB::table('users')->where('customer_code', $code)->exists());

            DB::table('users')->where('id', $user->id)->update(['customer_code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('customer_code');
        });
    }
};
