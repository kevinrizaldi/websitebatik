<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengiriman', function (Blueprint $table) {
            $table->id('id_pengiriman');
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan', 'id_pesanan')->cascadeOnDelete();
            $table->string('ekspedisi', 100)->default('JNE Reguler');
            $table->string('no_resi', 50)->nullable();
            $table->timestamp('tanggal_kirim')->nullable();
            $table->string('status_pengiriman', 40)->default('Menunggu Pengiriman');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman');
    }
};
