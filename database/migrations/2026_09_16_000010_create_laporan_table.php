<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->string('jenis_laporan', 50)->index();
            $table->string('judul', 150);
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_akhir')->nullable();
            $table->string('filter_status', 50)->nullable();
            $table->string('format', 20)->default('snapshot');
            $table->integer('total_pesanan')->default(0);
            $table->decimal('total_pendapatan', 15, 2)->default(0);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
