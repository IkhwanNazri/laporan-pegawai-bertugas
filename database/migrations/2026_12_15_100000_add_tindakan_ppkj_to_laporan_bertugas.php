<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Keputusan PPKJ semasa mengesahkan: 'tiada' tindakan atau 'perlu' tindakan (dihantar ke Isu & Aduan). */
    public function up(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->string('tindakan_ppkj', 10)->nullable()->after('ulasan_ppkj');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_bertugas', function (Blueprint $table) {
            $table->dropColumn('tindakan_ppkj');
        });
    }
};
