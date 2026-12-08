<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak audit: siapa buat apa, bila, pada rekod mana. Baca sahaja (tiada kemas kini / padam).
     */
    public function up(): void
    {
        Schema::create('log_audits', function (Blueprint $table) {
            $table->id();

            // Nama & peranan disalin supaya log kekal bermakna walaupun akaun dipadam / peranan berubah
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('nama_pengguna')->nullable();
            $table->string('peranan', 50)->nullable();

            $table->string('tindakan', 50)->index();   // cipta | kemas_kini | padam | log_masuk | ...
            $table->string('modul', 50)->index();      // jadual | laporan | pengguna | lantikan | auth | ...
            $table->string('subjek_jenis', 100)->nullable();
            $table->string('subjek_id', 64)->nullable();
            $table->string('keterangan', 500)->nullable();

            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();

            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subjek_jenis', 'subjek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audits');
    }
};
