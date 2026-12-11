<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Templat surat lantikan PKA / PPKJ (diurus oleh Admin).
     * Satu templat aktif bagi setiap jenis; digunakan untuk menjana surat lantikan (PDF).
     */
    public function up(): void
    {
        Schema::create('templat_surats', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jenis', 10)->index(); // pka | ppkj
            $table->string('no_rujukan')->nullable();
            $table->string('tajuk');
            $table->text('kandungan');
            $table->string('penandatangan_nama');
            $table->string('penandatangan_jawatan');
            $table->string('penandatangan_bahagian')->nullable();
            $table->boolean('akuan_penerimaan')->default(true);
            $table->boolean('aktif')->default(false);
            $table->foreignId('dikemas_kini_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('templat_surats');
    }
};
