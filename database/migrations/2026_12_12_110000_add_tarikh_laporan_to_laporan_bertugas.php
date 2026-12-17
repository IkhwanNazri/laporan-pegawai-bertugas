<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu laporan bagi setiap hari bertugas (Lampiran C: laporan diserahkan pada hari bertugas).
     * Jadual mingguan (Isnin-Jumaat) kini ada satu laporan bagi setiap hari bekerja.
     */
    public function up(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->date('tarikh_laporan')->nullable()->after('jadual_id');
        });

        // Data lama: harian = tarikh jadual; mingguan = tarikh laporan dicipta jika dalam julat, jika tidak hari pertama
        DB::table('laporan_bertugas')->join('jaduals', 'jaduals.id', '=', 'laporan_bertugas.jadual_id')
            ->select('laporan_bertugas.id', 'laporan_bertugas.created_at', 'jaduals.jenis', 'jaduals.tarikh', 'jaduals.tarikh_mula', 'jaduals.tarikh_tamat')
            ->orderBy('laporan_bertugas.id')
            ->each(function ($l) {
                $tarikh = $l->tarikh;
                if ($l->jenis === 'mingguan' && $l->tarikh_mula) {
                    $dicipta = substr((string) $l->created_at, 0, 10);
                    $tarikh = $dicipta >= $l->tarikh_mula && $dicipta <= $l->tarikh_tamat ? $dicipta : $l->tarikh_mula;
                }
                DB::table('laporan_bertugas')->where('id', $l->id)->update(['tarikh_laporan' => substr((string) $tarikh, 0, 10)]);
            });

        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->unique(['jadual_id', 'tarikh_laporan']);
        });
    }

    public function down(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->dropUnique(['jadual_id', 'tarikh_laporan']);
            $table->dropColumn('tarikh_laporan');
        });
    }
};
