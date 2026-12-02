<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alamat', function (Blueprint $table) {
            $table->id('id_alamat');
            $table->foreignId('pengguna_id')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->string('label_alamat', 50)->default('Rumah');
            $table->string('penerima', 100)->nullable();
            $table->string('no_telepon', 20)->nullable();
            $table->text('alamat_lengkap')->nullable();
            $table->string('detail_lainnya', 150)->nullable();
            $table->string('kota', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->boolean('is_utama')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alamat');
    }
};
