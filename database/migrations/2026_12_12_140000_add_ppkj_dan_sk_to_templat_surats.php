<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Demo SPB 9/12/2026 perkara 2:
     *  (a) Templat surat lantikan PKA disediakan oleh PPKJ masing-masing (bahagian_id), nombor fail
     *      rujukan diisi oleh Admin. bahagian_id null = templat umum Admin.
     *  (c) Salinan makluman (s.k.) pada surat lantikan.
     */
    public function up(): void
    {
        Schema::table('templat_surats', function (Blueprint $table) {
            $table->foreignUuid('bahagian_id')->nullable()->after('jenis')->constrained('bahagians')->nullOnDelete();
            $table->text('salinan_kepada')->nullable()->after('penandatangan_bahagian');
            $table->foreignId('dibuat_oleh')->nullable()->after('aktif')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('templat_surats', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bahagian_id');
            $table->dropConstrainedForeignId('dibuat_oleh');
            $table->dropColumn('salinan_kepada');
        });
    }
};
