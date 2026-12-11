<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Susunan kad papan pemuka pilihan pengguna (seret & lepas) */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('susunan_papan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('susunan_papan');
        });
    }
};
