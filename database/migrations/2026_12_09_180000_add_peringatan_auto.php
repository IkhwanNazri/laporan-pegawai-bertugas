<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Peringatan automatik PKA: tetapan per pengguna + tanda jadual yang sudah diperingatkan */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('tetapan_peringatan')->nullable();
        });
        Schema::table('jaduals', function (Blueprint $table) {
            $table->timestamp('peringatan_auto_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tetapan_peringatan');
        });
        Schema::table('jaduals', function (Blueprint $table) {
            $table->dropColumn('peringatan_auto_pada');
        });
    }
};
