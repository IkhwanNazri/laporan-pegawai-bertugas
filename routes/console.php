<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Jadual;
use App\Models\LaporanBertugas;
use App\Models\User;
use App\Notifications\PkaSystemNotification;
use App\Notifications\UserInboxNotification;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Peringatan kepada pegawai bertugas hari ini (harian & mingguan) yang belum hantar laporan
Artisan::command('jadual:peringatan', function () {
    $hariIni = now('Asia/Kuala_Lumpur')->toDateString();

    $jaduals = Jadual::with(['pegawai', 'pegawaiGanti'])
        ->whereDoesntHave('laporan')
        ->where(function ($q) use ($hariIni) {
            $q->where(fn ($h) => $h->where('jenis', '!=', 'mingguan')->whereDate('tarikh', $hariIni))
              ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')
                  ->whereDate('tarikh_mula', '<=', $hariIni)
                  ->whereDate('tarikh_tamat', '>=', $hariIni));
        })
        ->get();

    $jumlah = 0;
    foreach ($jaduals as $jadual) {
        foreach (array_filter([$jadual->pegawai, $jadual->pegawaiGanti]) as $pegawai) {
            $pegawai->notify(new PkaSystemNotification(
                'Peringatan Tugasan Hari Ini',
                'Anda bertugas hari ini di Aras ' . $jadual->aras . '. Sila lengkapkan laporan sebelum meninggalkan pejabat.',
                url('/user/jadual'),
                '-',
                $pegawai->name,
                'baharu'
            ));
            $jumlah++;
        }
    }

    $this->info("$jumlah peringatan dihantar.");
})->purpose('Hantar peringatan kepada pegawai bertugas hari ini');

Schedule::command('jadual:peringatan')->weekdays()->dailyAt('16:00')->timezone('Asia/Kuala_Lumpur');

// Nota Perbincangan 15/09/2026 (Lampiran C): peringatan jam 7.30 pagi sehari selepas bertugas
// jika Laporan Pegawai Bertugas (LPB) belum dihantar
Artisan::command('laporan:peringatan-pegawai', function () {
    $semalam = now('Asia/Kuala_Lumpur')->subDay();
    while ($semalam->isWeekend()) {
        $semalam->subDay(); // Isnin: rujuk hari bekerja sebelumnya (Jumaat)
    }
    $tarikh = $semalam->toDateString();

    $jaduals = Jadual::with(['pegawai', 'pegawaiGanti'])
        ->whereDoesntHave('laporan')
        ->where(function ($q) use ($tarikh) {
            $q->where(fn ($h) => $h->where('jenis', '!=', 'mingguan')->whereDate('tarikh', $tarikh))
              ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')
                  ->whereDate('tarikh_mula', '<=', $tarikh)
                  ->whereDate('tarikh_tamat', '>=', $tarikh));
        })
        ->get();

    $jumlah = 0;
    foreach ($jaduals as $jadual) {
        // Pengganti bertanggungjawab jika ada; jika tidak, pegawai asal
        $pegawai = $jadual->pegawaiGanti ?? $jadual->pegawai;
        if (! $pegawai) {
            continue;
        }
        $pegawai->notify(new UserInboxNotification(
            'Peringatan: Laporan Belum Dihantar',
            'Laporan Pegawai Bertugas bagi ' . $semalam->format('d/m/Y') . ' (Aras ' . $jadual->aras . ') belum dihantar. Sila lengkapkan sebelum jam 9.00 pagi.',
            'peringatan',
            url('/user/jadual'),
            ['jadual_id' => $jadual->id],
        ));
        $jumlah++;
    }

    $this->info("$jumlah peringatan laporan dihantar.");
})->purpose('Peringatan 7.30 pagi: LPB semalam belum dihantar');

// Peringatan jam 10 pagi kepada PPKJ jika pengesahan LPB masih belum dibuat
Artisan::command('laporan:peringatan-ppkj', function () {
    $mulaHariIni = now('Asia/Kuala_Lumpur')->startOfDay();

    $laporans = LaporanBertugas::with('jadual')
        ->where('status_pengesahan', 'dihantar_ppkj')
        ->where('created_at', '<', $mulaHariIni)
        ->get()
        ->groupBy(fn ($l) => $l->jadual?->bahagian_id);

    $jumlah = 0;
    foreach ($laporans as $bahagianId => $senarai) {
        if (! $bahagianId) {
            continue;
        }
        foreach (User::where('role', 'penolong_pegawai_keselamatan_jabatan')->where('bahagian_id', $bahagianId)->get() as $ppkj) {
            $ppkj->notify(new PkaSystemNotification(
                'Peringatan Pengesahan LPB',
                $senarai->count() . ' Laporan Pegawai Bertugas masih menunggu pengesahan anda. Pengesahan perlu dibuat selewat-lewatnya jam 9.00 pagi.',
                url('/ppkj/pengesahan'),
                '-',
                $ppkj->name,
                'peringatan'
            ));
            $jumlah++;
        }
    }

    $this->info("$jumlah peringatan PPKJ dihantar.");
})->purpose('Peringatan 10 pagi: LPB belum disahkan PPKJ');

Schedule::command('laporan:peringatan-pegawai')->weekdays()->dailyAt('07:30')->timezone('Asia/Kuala_Lumpur');
Schedule::command('laporan:peringatan-ppkj')->weekdays()->dailyAt('10:00')->timezone('Asia/Kuala_Lumpur');

// Peringatan automatik PKA (Tetapan > Peringatan automatik): e-mel + peti masuk kepada pegawai
// bertugas N hari bekerja sebelum tarikh tugas, pada masa yang dipilih PKA. Setiap jadual sekali sahaja.
Artisan::command('jadual:peringatan-auto', function () {
    $kini = now('Asia/Kuala_Lumpur');
    $slot = $kini->format('H:i');
    $jumlah = 0;

    // Masa tepat ikut minit. Jika penjadual terlewat, masih dihantar dalam 30 minit selepas masa dipilih
    // (setiap jadual hanya sekali kerana peringatan_auto_pada).
    $pkas = User::where('role', 'pegawai_keselamatan_aras')->whereNotNull('tetapan_peringatan')->get()
        ->filter(function (User $u) use ($kini) {
            $t = $u->peringatanAuto();
            if (! $t['aktif']) {
                return false;
            }
            $masa = $kini->copy()->setTimeFromTimeString($t['masa']);

            return $kini->greaterThanOrEqualTo($masa) && $masa->diffInMinutes($kini) <= 30;
        });

    foreach ($pkas as $pka) {
        $t = $pka->peringatanAuto();
        $tarikh = ($t['hari_sebelum'] > 0 ? $kini->copy()->addWeekdays($t['hari_sebelum']) : $kini->copy())->toDateString();

        $jaduals = Jadual::with(['pegawai.personel', 'bahagian'])
            ->whereIn('bahagian_id', $pka->bahagianIdsDiurus() ?? [])
            ->whereNull('peringatan_auto_pada')
            ->where(fn ($q) => $q
                ->where(fn ($h) => $h->where('jenis', '!=', 'mingguan')->whereDate('tarikh', $tarikh))
                ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')->whereDate('tarikh_mula', $tarikh)))
            ->get();

        $dihantar = 0;
        foreach ($jaduals as $jadual) {
            if (\App\Services\EmelJadual::hantar($jadual) === 'dihantar') {
                \App\Services\EmelJadual::maklumkanPetiMasuk($jadual, true);
                $dihantar++;
            }
            $jadual->update(['peringatan_auto_pada' => now()]);
        }

        if ($jaduals->isEmpty()) {
            continue; // tiada apa dihantar: jangan timpa rekod "kali terakhir"
        }

        $pka->update(['tetapan_peringatan' => [...$t, 'terakhir' => [
            'pada' => $kini->toDateTimeString(),
            'tarikh_tugas' => $tarikh,
            'jumlah' => $jaduals->count(),
            'dihantar' => $dihantar,
        ]]]);
        $jumlah += $dihantar;
    }

    $this->info("$jumlah peringatan automatik dihantar ({$pkas->count()} PKA, slot $slot).");
})->purpose('Peringatan automatik PKA: e-mel jadual kepada pegawai sebelum tarikh tugas');

Schedule::command('jadual:peringatan-auto')->weekdays()->everyMinute()->timezone('Asia/Kuala_Lumpur');
