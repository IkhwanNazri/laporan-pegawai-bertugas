<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Salinan semua pegawai daripada DB personel, dengan kategori:
     *   sub           Setiausaha Bahagian (PPKJ)
     *   dikecualikan  gred 48 ke atas / gred kanan tanpa nombor (garis panduan perenggan 6)
     *   layak         boleh dijadualkan bertugas
     * Diisi oleh: php artisan pegawai:segerak
     */
    public function up(): void
    {
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->string('nokp', 20)->unique();
            $table->string('name');
            $table->string('jawatan');
            $table->string('gred');
            $table->unsignedSmallInteger('gred_no')->nullable();
            $table->string('kategori', 20)->index();
            $table->boolean('aktif')->default(true)->index();

            $table->uuid('bahagian_id')->nullable();
            $table->foreign('bahagian_id')->references('id')->on('bahagians')->nullOnDelete();

            $table->string('email')->nullable();
            $table->string('tel')->nullable();
            $table->string('tel_bimbit')->nullable();

            // Rujukan asal dalam DB personel
            $table->unsignedBigInteger('personel_id')->nullable();
            $table->unsignedBigInteger('personel_bahagian_id')->nullable();

            $table->timestamp('disegerak_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};
