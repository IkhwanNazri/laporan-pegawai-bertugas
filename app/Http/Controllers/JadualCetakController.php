<?php

namespace App\Http\Controllers;

use App\Models\Bahagian;
use App\Models\Jadual;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Paparan & eksport PDF jadual mengikut format rasmi Garis Panduan (Pindaan 2024):
 * - Lampiran A: penggiliran harian (satu baris setiap hari bekerja)
 * - Lampiran B: penggiliran mingguan (satu baris setiap minggu Isnin-Jumaat)
 * Satu lampiran = satu Bahagian/Unit + Aras + Bulan.
 */
class JadualCetakController extends Controller
{
    public const RUJUKAN = 'KPN.BKP.PA.100-1/7/1 (3)';

    private const BULAN = [1 => 'JANUARI', 'FEBRUARI', 'MAC', 'APRIL', 'MEI', 'JUN', 'JULAI', 'OGOS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DISEMBER'];

    private const HARI = [1 => 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu', 'Ahad'];

    /** Halaman "Lihat": pilih bahagian/aras/bulan/jenis, pratonton lampiran & muat turun PDF */
    public function index(Request $request)
    {
        $tapis = $this->tapis($request);

        return Inertia::render('PKA/Jadual/Cetak', [
            'tapis' => $tapis,
            'bahagians' => Bahagian::whereIn('id', Jadual::skopPka()->select('bahagian_id'))->orderBy('nama_bahagian')->get(['id', 'nama_bahagian']),
            'senaraiAras' => JadualPkaController::arasDibenarkan(),
            'bilanganLampiran' => $this->senaraiLampiran($tapis)->count(),
        ]);
    }

    /** Pratonton HTML (dipaparkan dalam iframe halaman "Lihat") */
    public function pratonton(Request $request)
    {
        return view('jadual.lampiran', [
            'lampirans' => $this->senaraiLampiran($this->tapis($request)),
            'pdf' => false,
        ]);
    }

    public function pdf(Request $request)
    {
        $tapis = $this->tapis($request);

        $pdf = Pdf::loadView('jadual.lampiran', [
            'lampirans' => $this->senaraiLampiran($tapis),
            'pdf' => true,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Jadual-Pegawai-Bertugas-' . $tapis['bulan'] . '.pdf');
    }

    private function tapis(Request $request): array
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->input('bulan')) ? $request->input('bulan') : now()->format('Y-m');

        return [
            'bulan' => $bulan,
            'bahagian' => (string) $request->input('bahagian', ''),
            'aras' => in_array($request->input('aras'), JadualPkaController::arasDibenarkan(), true) ? $request->input('aras') : '',
            'jenis' => in_array($request->input('jenis'), ['harian', 'mingguan'], true) ? $request->input('jenis') : '',
        ];
    }

    /**
     * Senarai lampiran untuk dicetak. Jika bahagian + aras + jenis dipilih, lampiran itu
     * dipaparkan walaupun kosong (boleh dicetak sebagai borang). Selain itu, satu lampiran
     * bagi setiap gabungan bahagian/aras/jenis yang ada jadual dalam bulan itu.
     */
    private function senaraiLampiran(array $tapis): Collection
    {
        [$awal, $akhir] = $this->julatBulan($tapis['bulan']);

        $jaduals = Jadual::skopPka()->with(['bahagian', 'pegawai.personel', 'pegawaiGanti'])
            ->when($tapis['bahagian'], fn ($q, $id) => $q->where('bahagian_id', $id))
            ->when($tapis['aras'], fn ($q, $aras) => $q->where('aras', $aras))
            // Lampiran A (harian) turut memaparkan pegawai mingguan pada setiap hari minggunya
            ->when($tapis['jenis'] === 'mingguan', fn ($q) => $q->where('jenis', 'mingguan'))
            ->where(function ($q) use ($awal, $akhir) {
                $q->where(fn ($h) => $h->where('jenis', 'harian')->whereBetween('tarikh', [$awal->toDateString(), $akhir->toDateString()]))
                  ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')
                      ->whereDate('tarikh_mula', '<=', $akhir->copy()->addDays(6))
                      ->whereDate('tarikh_tamat', '>=', $awal->copy()->subDays(6)));
            })
            ->get();

        // Setiap bahagian + aras: Lampiran A guna semua jadual (harian + mingguan),
        // Lampiran B hanya jadual mingguan.
        $kumpulan = collect();
        foreach ($jaduals->groupBy(fn (Jadual $j) => $j->bahagian_id . '|' . $j->aras) as $bahagianAras => $senarai) {
            $mingguan = $senarai->where('jenis', 'mingguan');

            if ($tapis['jenis'] !== 'mingguan' && $this->barisHarianAdaPegawai($senarai, $tapis['bulan'])) {
                $kumpulan[$bahagianAras . '|harian'] = $senarai;
            }
            if ($tapis['jenis'] !== 'harian' && $mingguan->isNotEmpty()) {
                $kumpulan[$bahagianAras . '|mingguan'] = $mingguan;
            }
        }

        if ($tapis['bahagian'] && $tapis['aras'] && $tapis['jenis']) {
            $kunci = $tapis['bahagian'] . '|' . $tapis['aras'] . '|' . $tapis['jenis'];
            $kumpulan = collect([$kunci => $kumpulan->get($kunci, collect())]);
        }

        $bahagianNama = Bahagian::whereIn('id', $kumpulan->keys()->map(fn ($k) => explode('|', $k)[0]))->pluck('nama_bahagian', 'id');

        return $kumpulan
            ->map(function (Collection $senarai, string $kunci) use ($tapis, $awal, $bahagianNama) {
                [$bahagianId, $aras, $jenis] = explode('|', $kunci);

                return [
                    'jenis' => $jenis,
                    'lampiran' => $jenis === 'mingguan' ? 'B' : 'A',
                    'bahagian' => $bahagianNama[$bahagianId] ?? '-',
                    'aras' => $aras,
                    'bulan' => self::BULAN[$awal->month] . ' ' . $awal->year,
                    'baris' => $jenis === 'mingguan'
                        ? $this->barisMingguan($senarai, $tapis['bulan'])
                        : $this->barisHarian($senarai, $tapis['bulan']),
                ];
            })
            ->sortBy(fn ($l) => [$l['bahagian'], (int) $l['aras'], $l['lampiran']])
            ->values();
    }

    /** Lampiran A: setiap hari bekerja (Isnin-Jumaat) dalam bulan */
    private function barisHarian(Collection $jaduals, string $bulan): array
    {
        [$awal, $akhir] = $this->julatBulan($bulan);
        $baris = [];
        foreach (CarbonPeriod::create($awal, $akhir) as $hari) {
            if ($hari->isWeekend()) {
                continue;
            }
            $baris[] = [
                'tarikh' => $hari->format('j/n/Y') . ' (' . self::HARI[$hari->dayOfWeekIso] . ')',
                'pegawai' => $this->maklumatPegawai($this->jadualPadaHari($jaduals, $hari)),
            ];
        }

        return $baris;
    }

    /** Jadual harian pada tarikh itu, atau jadual mingguan yang meliputi tarikh itu */
    private function jadualPadaHari(Collection $jaduals, Carbon $hari): Collection
    {
        return $jaduals->filter(fn (Jadual $j) => $j->jenis === 'mingguan'
            ? $hari->between(Carbon::parse($j->tarikh_mula ?? $j->tarikh)->startOfDay(), Carbon::parse($j->tarikh_tamat ?? $j->tarikh)->endOfDay())
            : Carbon::parse($j->tarikh)->isSameDay($hari));
    }

    /** Elak Lampiran A kosong bagi jadual mingguan yang hanya bertindih dengan bulan bersebelahan */
    private function barisHarianAdaPegawai(Collection $jaduals, string $bulan): bool
    {
        return collect($this->barisHarian($jaduals, $bulan))->contains(fn ($b) => ! empty($b['pegawai']));
    }

    /** Lampiran B: minggu Isnin-Jumaat yang hari Jumaatnya jatuh dalam bulan itu */
    private function barisMingguan(Collection $jaduals, string $bulan): array
    {
        [$awal, $akhir] = $this->julatBulan($bulan);

        $isnin = $awal->copy()->startOfWeek(Carbon::MONDAY);
        if ($isnin->copy()->addDays(4)->lt($awal)) {
            $isnin->addWeek();
        }

        $baris = [];
        $bil = 1;
        while (($jumaat = $isnin->copy()->addDays(4))->lte($akhir)) {
            $dalamMinggu = $jaduals->filter(fn (Jadual $j) => Carbon::parse($j->tarikh_mula ?? $j->tarikh)->lte($jumaat)
                && Carbon::parse($j->tarikh_tamat ?? $j->tarikh)->gte($isnin));

            $baris[] = [
                'minggu' => 'MINGGU ' . $bil++,
                'tarikh' => $isnin->format('j/n/Y') . ' – ' . $jumaat->format('j/n/Y'),
                'pegawai' => $this->maklumatPegawai($dalamMinggu),
            ];
            $isnin->addWeek();
        }

        return $baris;
    }

    private function maklumatPegawai(Collection $jaduals): array
    {
        return $jaduals->map(fn (Jadual $j) => [
            'nama' => $j->pegawai?->name ?? '-',
            'jawatan' => $j->pegawai?->personel?->jawatan,
            'gred' => $j->pegawai?->personel?->gred,
            'telefon' => $j->no_telefon ?: ($j->pegawai?->personel?->tel_bimbit ?: $j->pegawai?->personel?->tel),
            'ganti' => $j->pegawaiGanti?->name,
        ])->values()->all();
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function julatBulan(string $bulan): array
    {
        $awal = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfDay();

        return [$awal, $awal->copy()->endOfMonth()->startOfDay()];
    }
}
