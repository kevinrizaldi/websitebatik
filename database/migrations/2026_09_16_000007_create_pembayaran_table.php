<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->foreignId('pesanan_id')->constrained('pesanan', 'id_pesanan')->cascadeOnDelete();
            $table->string('midtrans_order_id', 50)->nullable()->unique();
            $table->string('snap_token', 100)->nullable();
            $table->text('snap_redirect_url')->nullable();
            $table->string('status_pembayaran', 50)->default('Menunggu Pembayaran')->index();
            $table->string('metode_pembayaran', 50)->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->json('detail_pembayaran')->nullable();
            $table->decimal('jumlah_bayar', 12, 2)->default(0);
            $table->timestamp('kedaluwarsa_pada')->nullable();
            $table->timestamp('tanggal_bayar')->nullable();
            $table->json('payment_response')->nullable();
            $table->timestamps();

            $table->index(['pesanan_id', 'status_pembayaran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
