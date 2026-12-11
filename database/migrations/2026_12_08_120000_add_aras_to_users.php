<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Aras yang dijaga oleh PKA (dipilih semasa lantikan PKA) */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('aras', 10)->nullable()->after('bahagian_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('aras');
        });
    }
};
