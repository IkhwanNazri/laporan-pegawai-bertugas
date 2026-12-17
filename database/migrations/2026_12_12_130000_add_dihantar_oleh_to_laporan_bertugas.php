<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Demo SPB 9/12/2026 perkara 5: wakil (pegawai ganti pilihan PKA) boleh mengisi, mengemas kini
     * (draf) dan menghantar LPB bagi pihak pegawai bertugas. Rekod siapa yang menghantar & bila.
     */
    public function up(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->foreignId('dihantar_oleh')->nullable()->after('tarikh_laporan')->constrained('users')->nullOnDelete();
            $table->timestamp('dihantar_pada')->nullable()->after('dihantar_oleh');
        });

        // Data lama: dianggap dihantar oleh pegawai bertugas pada masa laporan dicipta
        DB::table('laporan_bertugas')->join('jaduals', 'jaduals.id', '=', 'laporan_bertugas.jadual_id')
            ->whereNull('laporan_bertugas.dihantar_pada')
            ->update([
                'laporan_bertugas.dihantar_oleh' => DB::raw('(SELECT id FROM users WHERE users.id = jaduals.user_id)'),
                'laporan_bertugas.dihantar_pada' => DB::raw('laporan_bertugas.created_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dihantar_oleh');
            $table->dropColumn('dihantar_pada');
        });
    }
};
