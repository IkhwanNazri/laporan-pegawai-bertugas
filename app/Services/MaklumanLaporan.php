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

        $penerima = User::where('role', 'pegawai_keselamatan_aras')->where('aras', $aras)->get();
        $url = route('pka.laporan.index');
        $kod = $laporan->kod_laporan ?? '-';
        $oleh ??= auth()->user()?->name ?? 'Sistem';

        // E-mel SMTP perlahan: hantar selepas respons dipulangkan kepada pengguna (defer), bukan semasa submit
        defer(function () use ($penerima, $tajuk, $mesej, $url, $kod, $oleh, $kategori) {
            foreach ($penerima as $pka) {
                try {
                    $pka->notify(new PkaSystemNotification($tajuk, $mesej, $url, $kod, $oleh, $kategori));
                } catch (\Throwable $e) {
                    // Peti masuk (database) sudah disimpan; e-mel gagal tidak menghalang tindakan
                    report($e);
                }
            }
        });

        return $penerima->count();
    }
}
