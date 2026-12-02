<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id('id_pesanan');
            $table->foreignId('pengguna_id')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('kode_pesanan', 30)->unique();
            $table->string('nama_pelanggan', 100);
            $table->text('alamat');
            $table->string('no_telepon', 20);
            $table->decimal('total_harga', 12, 2);
            $table->decimal('ongkos_kirim', 9, 2)->default(0);
            $table->string('status_pembayaran', 20)->default('pending')->index();
            $table->timestamp('tanggal_bayar')->nullable();
            $table->timestamp('batas_pembayaran')->nullable()->index();
            $table->timestamp('tanggal_pengajuan_batal')->nullable();
            $table->string('metode_pembayaran', 100)->default('Transfer Bank');
            $table->string('status', 30)->default('Belum Dibayar');
            $table->string('no_resi', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
