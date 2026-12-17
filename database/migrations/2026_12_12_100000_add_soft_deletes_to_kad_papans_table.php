<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kad tersuai yang dipadam dari papan pemuka boleh dikembalikan (senarai "Kad dipadam") */
    public function up(): void
    {
        Schema::table('kad_papans', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('kad_papans', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
