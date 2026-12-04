<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jaduals', function (Blueprint $table) {
            // dihantar | gagal | tiada_emel (null = belum pernah dihantar)
            $table->string('emel_status', 20)->nullable()->after('jenis');
            $table->string('emel_dihantar_ke')->nullable()->after('emel_status');
            $table->timestamp('emel_dihantar_pada')->nullable()->after('emel_dihantar_ke');
            $table->unsignedInteger('emel_bilangan')->default(0)->after('emel_dihantar_pada');
        });
    }

    public function down(): void
    {
        Schema::table('jaduals', function (Blueprint $table) {
            $table->dropColumn(['emel_status', 'emel_dihantar_ke', 'emel_dihantar_pada', 'emel_bilangan']);
        });
    }
};
