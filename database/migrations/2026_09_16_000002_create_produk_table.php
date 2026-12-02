<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table) {
            $table->string('kode_produk', 50)->primary();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori', 'id_kategori')->nullOnDelete();
            $table->string('nama', 150)->nullable();
            $table->string('kategori', 50)->nullable();
            $table->decimal('harga', 9, 2)->default(0);
            $table->decimal('harga_coret', 9, 2)->nullable();
            $table->integer('stok')->default(0);
            $table->unsignedInteger('berat')->default(300);
            $table->string('status', 30)->default('Tersedia');
            $table->boolean('unggulan')->default(false);
            $table->text('deskripsi')->nullable();
            $table->string('ukuran', 150)->nullable();
            $table->text('panduan_ukuran')->nullable();
            $table->json('stok_ukuran')->nullable();
            $table->json('gambar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
