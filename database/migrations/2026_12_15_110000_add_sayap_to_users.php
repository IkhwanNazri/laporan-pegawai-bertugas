<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sayap aras yang dijaga oleh PKA (kiri / kanan), dipilih semasa lantikan PKA */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sayap', 5)->nullable()->after('aras');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sayap');
        });
    }
};
