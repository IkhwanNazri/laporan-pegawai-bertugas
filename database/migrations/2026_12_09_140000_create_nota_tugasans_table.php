<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nota tugasan (sticky note) Superadmin: senarai perkara yang perlu diedit / disiapkan */
    public function up(): void
    {
        Schema::create('nota_tugasans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tajuk', 120);
            $table->text('butiran')->nullable();
            $table->string('status', 10)->default('belum'); // belum | sedang | siap
            $table->string('warna', 10)->default('kuning');
            $table->timestamp('siap_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_tugasans');
    }
};
