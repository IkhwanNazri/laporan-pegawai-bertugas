<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Julat tarikh untuk jadual mingguan. Kolum ini pernah ditambah terus pada
     * DB tempatan tanpa migration, jadi semak dulu supaya tak gagal di situ.
     */
    public function up(): void
    {
        Schema::table('jaduals', function (Blueprint $table) {
            if (! Schema::hasColumn('jaduals', 'tarikh_mula')) {
                $table->date('tarikh_mula')->nullable()->after('jenis');
            }
            if (! Schema::hasColumn('jaduals', 'tarikh_tamat')) {
                $table->date('tarikh_tamat')->nullable()->after('tarikh_mula');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jaduals', function (Blueprint $table) {
            $table->dropColumn(['tarikh_mula', 'tarikh_tamat']);
        });
    }
};
