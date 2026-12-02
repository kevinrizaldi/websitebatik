<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table) {
            $table->id('id_ulasan');
            $table->string('kode_produk', 50);
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan', 'id_pesanan')->nullOnDelete();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            $table->string('nama_pelanggan', 100);
            $table->unsignedTinyInteger('rating');
            $table->text('komentar');
            $table->json('tags')->nullable();
            $table->json('foto')->nullable();
            $table->string('status', 30)->default('Menunggu');
            $table->timestamps();

            $table->foreign('kode_produk')->references('kode_produk')->on('produk')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unique(['pesanan_id', 'kode_produk']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
