<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan', function (Blueprint $table) {
            $table->id('id_item_pesanan');
            $table->foreignId('pesanan_id')->constrained('pesanan', 'id_pesanan')->cascadeOnDelete();
            $table->string('kode_produk', 50)->nullable();
            $table->string('nama_produk', 150)->nullable();
            $table->decimal('harga', 9, 2)->default(0);
            $table->integer('jumlah')->default(1);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('kode_produk')->references('kode_produk')->on('produk')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan');
    }
};
