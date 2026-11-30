<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kode_laporan', 50)->unique();
            $table->string('jenis_laporan', 50)->index();
            $table->string('judul');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_akhir')->nullable();
            $table->string('filter_status', 50)->nullable();
            $table->string('format', 20)->default('snapshot');
            $table->integer('total_baris')->default(0);
            $table->integer('total_pesanan')->default(0);
            $table->decimal('total_pendapatan', 15, 2)->default(0);
            $table->json('ringkasan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporans');
    }
};
