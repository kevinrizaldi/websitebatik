<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_keranjang', function (Blueprint $table) {
            $table->id('id_item_keranjang');
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->string('kode_produk', 50);
            $table->string('ukuran', 50)->nullable();
            $table->integer('qty')->default(1);
            $table->boolean('selected')->default(true);
            $table->timestamps();

            $table->foreign('kode_produk')->references('kode_produk')->on('produk')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_keranjang');
    }
};
