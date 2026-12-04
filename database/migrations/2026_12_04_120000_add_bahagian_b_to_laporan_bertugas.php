<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bahagian B borang (Lampiran C): pegawai terakhir / pengganti & catatan tambahan.
 * Borang sudah menghantar medan ini tetapi kolumnya belum wujud, jadi data hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->string('nama_pegawai_terakhir')->nullable()->after('ulasan');
            $table->text('catatan_tambahan')->nullable()->after('nama_pegawai_terakhir');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->dropColumn(['nama_pegawai_terakhir', 'catatan_tambahan']);
        });
    }
};
