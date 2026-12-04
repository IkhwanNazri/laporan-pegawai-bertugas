<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pegawai yang dikecualikan daripada jadual & laporan Pegawai Bertugas oleh Admin/Superadmin.
 * Dikunci ikut No. KP (pegawai mungkin belum ada akaun sistem). Gred 48 ke atas sudah
 * dikecualikan secara automatik (garis panduan perenggan 6); jadual ini untuk pengecualian tambahan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengecualian_bertugas', function (Blueprint $table) {
            $table->id();
            $table->string('nokp', 20)->unique();
            $table->string('nama');
            $table->foreignId('dikecualikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengecualian_bertugas');
    }
};
