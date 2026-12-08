<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kata laluan dijana sistem (dihantar ke e-mel semasa pengaktifan) sah 30 hari;
     * kata laluan pilihan pengguna sah 90 hari.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('kata_laluan_tamat_pada')->nullable()->after('kata_laluan_ditukar_pada');
            $table->boolean('kata_laluan_dijana')->default(false)->after('kata_laluan_tamat_pada');
        });

        DB::table('users')->whereNotNull('kata_laluan_ditukar_pada')
            ->update(['kata_laluan_tamat_pada' => DB::raw('DATE_ADD(kata_laluan_ditukar_pada, INTERVAL 90 DAY)')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kata_laluan_tamat_pada', 'kata_laluan_dijana']);
        });
    }
};
