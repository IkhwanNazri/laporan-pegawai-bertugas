<?php

namespace App\Services;

use App\Models\LaporanBertugas;
use App\Models\User;
use App\Notifications\PkaSystemNotification;

/**
 * Maklumkan PKA (peti masuk + e-mel) tentang pergerakan laporan di aras mereka:
 * dihantar, dikemas kini, disahkan / dipulangkan PPKJ, diselesaikan.
 *
 * Garis panduan Lampiran D langkah 8-9: PPKJ memulangkan laporan kepada PKA,
 * PKA menyemak ulasan PPKJ dan mengambil tindakan.
 */
class MaklumanLaporan
{
    public static function kePka(LaporanBertugas $laporan, string $tajuk, string $mesej, string $kategori, ?string $oleh = null): int
    {
        $laporan->loadMissing('jadual.bahagian');
        $aras = $laporan->jadual?->bahagian?->aras ?? $laporan->jadual?->aras;
        if (! $aras) {
            return 0;
        }

        $bil = 0;
        foreach (User::where('role', 'pegawai_keselamatan_aras')->where('aras', $aras)->get() as $pka) {
            try {
                $pka->notify(new PkaSystemNotification(
                    $tajuk,
                    $mesej,
                    route('pka.laporan.index'),
                    $laporan->kod_laporan ?? '-',
                    $oleh ?? (auth()->user()?->name ?? 'Sistem'),
                    $kategori,
                ));
                $bil++;
            } catch (\Throwable $e) {
                // Peti masuk (database) sudah disimpan; e-mel gagal tidak menghalang tindakan
                report($e);
            }
        }

        return $bil;
    }
}
