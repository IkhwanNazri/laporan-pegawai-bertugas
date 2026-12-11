<?php

namespace App\Services;

use App\Mail\PenggantiBertugasMail;
use App\Models\Jadual;
use App\Models\LogAudit;
use App\Models\User;
use App\Notifications\PkaSystemNotification;
use App\Notifications\UserInboxNotification;
use Illuminate\Support\Facades\Mail;

/**
 * Maklumkan pegawai pengganti (e-mel + peti masuk) apabila dia dipilih.
 * Pengganti terus nampak jadual itu dan boleh menghantar laporan (LaporanBertugasPolicy).
 */
class MaklumanPengganti
{
    /**
     * @param  User|null  $olehPegawai  pegawai bertugas yang memilih sendiri (null = dipilih oleh PKA)
     * @return bool e-mel berjaya dihantar
     */
    public static function hantar(Jadual $jadual, ?User $olehPegawai = null): bool
    {
        $jadual->loadMissing(['pegawai', 'pegawaiGanti.personel', 'bahagian']);
        $pengganti = $jadual->pegawaiGanti;
        if (! $pengganti) {
            return false;
        }

        $tempoh = \App\Mail\JadualBertugasMail::tempoh($jadual);
        $pengganti->notify(new UserInboxNotification(
            'Anda Dipilih Sebagai Pegawai Pengganti',
            "Anda menggantikan {$jadual->pegawai?->name} sebagai Pegawai Bertugas pada {$tempoh}, Aras {$jadual->aras}"
                . ($jadual->bahagian ? ", {$jadual->bahagian->nama_bahagian}" : '') . '. Anda bertanggungjawab melengkapkan laporan tugasan ini.',
            'jadual',
            route('user.jadual.index'),
            ['jadual_id' => $jadual->id],
        ));

        // Pegawai bertugas memilih sendiri: PKA aras itu dimaklumkan
        if ($olehPegawai) {
            $aras = $jadual->bahagian?->aras;
            $pkas = $aras ? User::where('role', 'pegawai_keselamatan_aras')->where('aras', $aras)->get() : collect();
            foreach ($pkas as $pka) {
                $pka->notify(new PkaSystemNotification(
                    'Pegawai Pengganti Dipilih',
                    "{$olehPegawai->name} memilih {$pengganti->name} sebagai pegawai pengganti pada {$tempoh} ({$jadual->bahagian?->kod_bahagian}, Aras {$jadual->aras}).",
                    route('pka.jadual.index'),
                    '-',
                    $olehPegawai->name,
                    'kemaskini',
                ));
            }
        }

        $email = $pengganti->emailRasmi();
        if (! $email) {
            return false;
        }

        try {
            Mail::to($email)->send(new PenggantiBertugasMail($jadual, $olehPegawai?->name));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        LogAudit::rekod('hantar_emel', 'jadual', "E-mel pegawai pengganti dihantar kepada {$pengganti->name}.", $jadual, nilaiBaru: ['kepada' => $email]);

        return true;
    }
}
