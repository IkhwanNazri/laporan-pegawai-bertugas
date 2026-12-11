<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Aras tempat bahagian berada: PKA hanya nampak bahagian di aras yang sama */
    public function up(): void
    {
        Schema::table('bahagians', function (Blueprint $table) {
            $table->string('aras', 10)->nullable()->index()->after('nama_bahagian');
        });
    }

    public function down(): void
    {
        Schema::table('bahagians', function (Blueprint $table) {
            $table->dropColumn('aras');
        });
    }
};
