<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kad tersuai papan pemuka (Tetapan > Kad papan pemuka), milik setiap PKA / Admin */
    public function up(): void
    {
        Schema::create('kad_papans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tajuk', 80);
            $table->string('teks', 300)->nullable();
            $table->string('ikon', 30)->default('nota');
            $table->string('warna', 20)->default('ungu');
            $table->string('pautan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kad_papans');
    }
};
