<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pengaturan_toko');
        Schema::dropIfExists('store_settings');
    }

    public function down(): void
    {
        if (Schema::hasTable('pengaturan_toko')) {
            return;
        }

        Schema::create('pengaturan_toko', function (Blueprint $table): void {
            $table->bigIncrements('id_pengaturan_toko');
            $table->string('nama_toko')->default('Website Batik Official');
            $table->string('kota_asal')->default('Kota Pekalongan');
            $table->string('provinsi_asal')->default('Jawa Tengah');
            $table->string('kode_pos_asal')->default('51111');
            $table->text('alamat_asal')->nullable();
            $table->string('no_telepon_toko')->nullable();
            $table->string('email_toko')->nullable();
            $table->text('deskripsi_toko')->nullable();
            $table->timestamps();
        });
    }
};
