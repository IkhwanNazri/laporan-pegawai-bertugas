<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Zon masa aplikasi ditukar dari UTC ke Asia/Kuala_Lumpur (config/app.php, APP_TIMEZONE).
     * Masa lama disimpan dalam UTC, jadi semua lajur timestamp/datetime dianjak +8 jam.
     * Lajur tarikh sahaja (date) tidak terjejas.
     *
     * PENTING: jalankan dalam deploy yang sama dengan penukaran APP_TIMEZONE, sebelum
     * rekod baharu ditulis. Migration ini hanya sekali jalan (direkod dalam jadual migrations).
     */
    private const JAM = 8;

    public function up(): void
    {
        $this->anjak(self::JAM);
    }

    public function down(): void
    {
        $this->anjak(-self::JAM);
    }

    private function anjak(int $jam): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return; // Pangkalan data ujian (sqlite) sentiasa baharu: tiada data lama
        }

        $lajur = collect(DB::select(
            "SELECT table_name AS t, column_name AS c FROM information_schema.columns
             WHERE table_schema = ? AND data_type IN ('timestamp', 'datetime')",
            [DB::getDatabaseName()]
        ))->groupBy('t');

        DB::transaction(function () use ($lajur, $jam) {
            foreach ($lajur as $jadual => $senarai) {
                // Semua lajur satu jadual dalam satu UPDATE: elak ON UPDATE CURRENT_TIMESTAMP menimpa lajur lain
                $set = $senarai->map(fn ($x) => "`{$x->c}` = IF(`{$x->c}` IS NULL, NULL, DATE_ADD(`{$x->c}`, INTERVAL {$jam} HOUR))")->implode(', ');
                DB::statement("UPDATE `{$jadual}` SET {$set}");
            }
        });
    }
};
