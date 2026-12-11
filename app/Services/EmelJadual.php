<?php

namespace App\Services;

use App\Mail\JadualBertugasMail;
use App\Models\Jadual;
use App\Models\LogAudit;
use App\Models\User;
use App\Notifications\UserInboxNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * E-mel & makluman peti masuk jadual bertugas.
 * Dikongsi oleh JadualPkaController (hantar manual) dan command jadual:peringatan-auto.
 */
class EmelJadual
{
    /** @return 'dihantar'|'gagal'|'tiada_emel' */
    public static function hantar(Jadual $jadual): string
    {
        $email = $jadual->pegawai?->emailRasmi();

        if (! $email) {
            $jadual->update(['emel_status' => 'tiada_emel', 'emel_dihantar_ke' => null]);
            LogAudit::rekod('hantar_emel', 'jadual', 'E-mel jadual tidak dihantar: ' . ($jadual->pegawai?->name ?? 'pegawai') . ' tiada e-mel.', $jadual, nilaiBaru: ['status' => 'tiada_emel']);

            return 'tiada_emel';
        }

        try {
            Mail::to($email)->send(new JadualBertugasMail($jadual));
        } catch (\Throwable $e) {
            report($e);
            $jadual->update(['emel_status' => 'gagal', 'emel_dihantar_ke' => $email]);
            LogAudit::rekod('hantar_emel', 'jadual', 'E-mel jadual gagal dihantar kepada ' . ($jadual->pegawai?->name ?? $email) . '.', $jadual, nilaiBaru: ['status' => 'gagal', 'kepada' => $email]);

            return 'gagal';
        }

        $jadual->update([
            'emel_status' => 'dihantar',
            'emel_dihantar_ke' => $email,
            'emel_dihantar_pada' => now(),
            'emel_bilangan' => $jadual->emel_bilangan + 1,
        ]);
        LogAudit::rekod('hantar_emel', 'jadual', 'E-mel jadual dihantar kepada ' . ($jadual->pegawai?->name ?? $email) . '.', $jadual, nilaiBaru: ['status' => 'dihantar', 'kepada' => $email]);

        return 'dihantar';
    }

    public static function maklumkanPetiMasuk(Jadual $jadual, bool $peringatan = false, ?string $tajuk = null): void
    {
        $pegawai = $jadual->pegawai ?? User::find($jadual->user_id);
        if (! $pegawai) {
            return;
        }

        $jadual->loadMissing('bahagian');
        $tarikh = $jadual->jenis === 'mingguan' && $jadual->tarikh_mula
            ? Carbon::parse($jadual->tarikh_mula)->format('d/m/Y') . ' - ' . Carbon::parse($jadual->tarikh_tamat)->format('d/m/Y')
            : Carbon::parse($jadual->tarikh)->format('d/m/Y');

        $pegawai->notify(new UserInboxNotification(
            $tajuk ?? ($peringatan ? 'Peringatan Jadual Bertugas' : 'Jadual Bertugas Baharu'),
            'Anda dijadualkan bertugas (' . $jadual->jenis . ') pada ' . $tarikh . ', Aras ' . $jadual->aras
                . ($jadual->bahagian ? ', ' . $jadual->bahagian->nama_bahagian : '') . '.',
            $peringatan ? 'peringatan' : 'jadual',
            route('user.jadual.index'),
            ['jadual_id' => $jadual->id],
        ));
    }
}
