<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Seed avatar ikon (DiceBear) pilihan pengguna. Tiada muat naik fail.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar', 40)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });
    }
};
