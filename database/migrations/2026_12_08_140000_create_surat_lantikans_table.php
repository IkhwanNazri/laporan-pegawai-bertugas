<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Surat lantikan PKA / PPKJ:
     *   fail_lantikan    dimuat naik oleh Admin semasa / selepas lantikan
     *   fail_pengesahan  surat ditandatangani, dimuat naik semula oleh PKA / PPKJ
     */
    public function up(): void
    {
        Schema::create('surat_lantikans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 10); // pka | ppkj

            $table->string('fail_lantikan');
            $table->string('nama_fail_lantikan');
            $table->foreignId('dimuat_naik_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->string('fail_pengesahan')->nullable();
            $table->string('nama_fail_pengesahan')->nullable();
            $table->timestamp('disahkan_pada')->nullable();

            $table->timestamps();
            $table->unique(['user_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_lantikans');
    }
};
