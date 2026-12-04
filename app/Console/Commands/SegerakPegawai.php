<?php

namespace App\Console\Commands;

use App\Models\Pegawai;
use App\Models\Personel;
use Illuminate\Console\Command;

/**
 * Salin semua pegawai daripada DB personel ke jadual pegawais sistem ini,
 * dan tetapkan kategori (SUB / dikecualikan gred 48 / layak bertugas).
 * Selamat dijalankan berulang kali: rekod sedia ada dikemas kini ikut No. KP.
 */
class SegerakPegawai extends Command
{
    protected $signature = 'pegawai:segerak';

    protected $description = 'Salin pegawai dari DB personel ke jadual pegawais dan tetapkan kategori';

    public function handle(): int
    {
        $sekarang = now();
        $bahagianSistem = []; // personel bahagian_id => uuid bahagian sistem (elak query berulang)
        $nokpDijumpai = [];

        $personels = Personel::query()->orderBy('id')->get();
        $bar = $this->output->createProgressBar($personels->count());

        foreach ($personels as $p) {
            $nokp = trim((string) $p->nokp);
            if ($nokp === '') {
                $bar->advance();
                continue;
            }

            $bahagianSistem[$p->bahagian_id] ??= $p->bahagianSistem()?->id;

            Pegawai::updateOrCreate(['nokp' => $nokp], [
                'name' => $p->name,
                'jawatan' => trim((string) $p->jawatan),
                'gred' => trim((string) $p->gred),
                'gred_no' => Personel::nomborGred($p->gred),
                'kategori' => Pegawai::kategoriUntuk($p->jawatan, $p->gred),
                'aktif' => (int) $p->stat_pegawai === 1,
                'bahagian_id' => $bahagianSistem[$p->bahagian_id],
                'email' => $p->email ?: null,
                'tel' => $p->tel ?: null,
                'tel_bimbit' => $p->tel_bimbit ?: null,
                'personel_id' => $p->id,
                'personel_bahagian_id' => $p->bahagian_id,
                'disegerak_pada' => $sekarang,
            ]);

            $nokpDijumpai[] = $nokp;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // Pegawai yang sudah tiada dalam personel: tandakan tidak aktif (tidak dipadam,
        // supaya jadual & laporan lama masih boleh dirujuk).
        $hilang = Pegawai::whereNotIn('nokp', $nokpDijumpai)->where('aktif', true)
            ->update(['aktif' => false, 'disegerak_pada' => $sekarang]);

        $this->table(['Kategori', 'Aktif', 'Tidak aktif'], collect(Pegawai::LABEL_KATEGORI)->map(fn ($label, $k) => [
            $label,
            Pegawai::where('kategori', $k)->where('aktif', true)->count(),
            Pegawai::where('kategori', $k)->where('aktif', false)->count(),
        ])->values());

        $this->info(count($nokpDijumpai).' pegawai disegerak.'.($hilang ? " {$hilang} ditanda tidak aktif (tiada lagi dalam personel)." : ''));

        return self::SUCCESS;
    }
}
