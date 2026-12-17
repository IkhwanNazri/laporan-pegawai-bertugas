<?php

namespace App\Http\Controllers;

use App\Models\Bahagian;
use App\Models\Jadual;
use App\Models\LaporanBertugas;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Demo SPB 9/12/2026 perkara 9: penjanaan & muat turun laporan.
 *  (a) Laporan pematuhan jadual: ikut bahagian & julat tarikh, tertakluk peranan (PDF / CSV).
 *  (b) Laporan harian (LPB, format Lampiran C): ikut bahagian & tarikh (PDF).
 *
 * Skop peranan: PKA = bahagian di aras sendiri; PPKJ = bahagian sendiri; Admin/Superadmin = semua.
 */
class LaporanMuatTurunController extends Controller
{
    /** Laporan dianggap tepat masa jika dihantar sebelum jam ini pada hari bekerja berikutnya (Lampiran C) */
    private const HAD_JAM = '09:00';

    /** Pilihan jenis laporan Admin/Superadmin */
    public function jenis()
    {
        return Inertia::render('Laporan/Admin/JenisLaporan', [
            'ringkasan' => [
                'laporan' => \App\Models\LaporanBertugas::dihantar()->count(),
                'selesai' => \App\Models\LaporanBertugas::dihantar()->where('status_pengesahan', 'selesai')->count(),
                'jadual' => \App\Models\Jadual::count(),
            ],
        ]);
    }

    /** Halaman Laporan Admin/Superadmin (PKA & PPKJ: section dalam halaman laporan masing-masing) */
    public function index(Request $request)
    {
        return Inertia::render('Laporan/MuatTurun', self::pilihan());
    }

    /** Data borang muat turun: bahagian dalam skop pengguna + tarikh lalai */
    public static function pilihan(): array
    {
        $skop = (new self)->skopBahagian();

        return [
            'bahagians' => Bahagian::when($skop !== null, fn ($q) => $q->whereIn('id', $skop))
                ->orderBy('kod_bahagian')->get(['id', 'kod_bahagian', 'nama_bahagian', 'aras']),
            'lalai' => [
                'dari' => now()->startOfMonth()->toDateString(),
                'hingga' => now()->toDateString(),
                'tarikh' => now()->toDateString(),
            ],
        ];
    }

    /** (a) Laporan pematuhan jadual */
    public function pematuhan(Request $request)
    {
        $data = $request->validate([
            'dari' => 'required|date',
            'hingga' => 'required|date|after_or_equal:dari',
            'bahagian_id' => 'nullable|string|max:64',
            'format' => 'nullable|in:pdf,csv',
        ]);
        $dari = Carbon::parse($data['dari'])->startOfDay();
        $hingga = Carbon::parse($data['hingga'])->startOfDay();
        abort_if($dari->diffInDays($hingga) > 366, 422, 'Julat tarikh maksimum ialah setahun.');

        $baris = $this->barisPematuhan($dari, $hingga, $this->bahagianDipilih($data['bahagian_id'] ?? null));
        $ringkasan = $this->ringkasan($baris);
        $tajukBahagian = $this->tajukBahagian($data['bahagian_id'] ?? null);
        $namaFail = 'Laporan-Pematuhan-' . $dari->format('Ymd') . '-' . $hingga->format('Ymd');

        if (($data['format'] ?? 'pdf') === 'csv') {
            return $this->csv($baris, $namaFail);
        }

        return Pdf::loadView('laporan.muat-turun.pematuhan', [
            'baris' => $baris,
            'ringkasan' => $ringkasan,
            'dari' => $dari,
            'hingga' => $hingga,
            'bahagian' => $tajukBahagian,
            'dijana' => now(),
            'oleh' => auth()->user()->name,
        ])->setPaper('a4', 'landscape')->download("{$namaFail}.pdf");
    }

    /** (b) Laporan harian: semua LPB bagi tarikh & bahagian dipilih, format Lampiran C */
    public function harian(Request $request)
    {
        $data = $request->validate([
            'tarikh' => 'required|date',
            'bahagian_id' => 'nullable|string|max:64',
        ]);
        $tarikh = Carbon::parse($data['tarikh'])->toDateString();
        $bahagianIds = $this->bahagianDipilih($data['bahagian_id'] ?? null);

        $laporans = LaporanBertugas::dihantar()
            ->with(['jadual.bahagian', 'jadual.pegawai', 'penghantar:id,name'])
            ->whereDate('tarikh_laporan', $tarikh)
            ->whereHas('jadual', fn ($q) => $q->when($bahagianIds !== null, fn ($b) => $b->whereIn('bahagian_id', $bahagianIds)))
            ->get()
            ->sortBy(fn ($l) => [$l->jadual?->aras, $l->jadual?->bahagian?->kod_bahagian])
            ->values();

        if ($laporans->isEmpty()) {
            return back()->with('error', 'Tiada laporan dihantar bagi tarikh ' . Carbon::parse($tarikh)->format('d/m/Y') . ' dalam skop dipilih.');
        }

        return Pdf::loadView('laporan.muat-turun.harian', [
            'laporans' => $laporans,
            'senaraiSemak' => LaporanBertugas::SENARAI_SEMAK,
        ])->setPaper('a4', 'portrait')->download('Laporan-Harian-' . str_replace('-', '', $tarikh) . '.pdf');
    }

    // ------------------------------------------------------------------

    /** Bahagian yang boleh dilihat pengguna (null = semua) */
    private function skopBahagian(): ?array
    {
        $user = auth()->user();

        return match ($user->role) {
            'pegawai_keselamatan_aras' => $user->bahagianIdsDiurus(),
            'penolong_pegawai_keselamatan_jabatan' => $user->bahagian_id ? [$user->bahagian_id] : [],
            default => null,
        };
    }

    /** Bahagian dipilih dalam skop pengguna (null = semua dalam skop) */
    private function bahagianDipilih(?string $bahagianId): ?array
    {
        $skop = $this->skopBahagian();
        if ($bahagianId) {
            abort_if($skop !== null && ! in_array($bahagianId, $skop, true), 403, 'Bahagian ini di luar skop anda.');

            return [$bahagianId];
        }

        return $skop;
    }

    private function tajukBahagian(?string $bahagianId): string
    {
        if ($bahagianId) {
            $b = Bahagian::find($bahagianId);

            return $b ? "{$b->kod_bahagian} - {$b->nama_bahagian}" : '-';
        }

        return match (auth()->user()->role) {
            'pegawai_keselamatan_aras' => 'Semua bahagian Aras ' . (auth()->user()->aras ?? '-'),
            'penolong_pegawai_keselamatan_jabatan' => 'Bahagian sendiri',
            default => 'Semua bahagian',
        };
    }

    /**
     * Satu baris bagi setiap hari bertugas (mingguan dipecah ikut hari bekerja) dalam julat.
     */
    private function barisPematuhan(Carbon $dari, Carbon $hingga, ?array $bahagianIds): Collection
    {
        $hariIni = today()->toDateString();

        return Jadual::with(['bahagian', 'pegawai:id,name', 'pegawaiGanti:id,name', 'laporans' => fn ($q) => $q->dihantar()->with('penghantar:id,name')])
            ->when($bahagianIds !== null, fn ($q) => $q->whereIn('bahagian_id', $bahagianIds))
            ->where(fn ($q) => $q->where(fn ($h) => $h->where('jenis', '!=', 'mingguan')->whereBetween('tarikh', [$dari->toDateString(), $hingga->toDateString()]))
                ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')
                    ->whereDate('tarikh_mula', '<=', $hingga)->whereDate('tarikh_tamat', '>=', $dari)))
            ->get()
            ->flatMap(fn (Jadual $j) => collect($j->hariBertugas())
                ->filter(fn ($t) => $t >= $dari->toDateString() && $t <= $hingga->toDateString())
                ->map(function ($t) use ($j, $hariIni) {
                    $l = $j->laporans->first(fn ($l) => $l->tarikh_laporan?->toDateString() === $t);
                    $had = Carbon::parse($t)->nextWeekday()->setTimeFromTimeString(self::HAD_JAM);
                    $status = match (true) {
                        (bool) $l => $l->dihantar_pada && $l->dihantar_pada->lte($had) ? 'Tepat masa' : 'Lewat',
                        $t >= $hariIni => 'Belum tiba',
                        default => 'Tidak dihantar',
                    };

                    return [
                        'tarikh' => $t,
                        'jenis' => $j->jenis === 'mingguan' ? 'Mingguan' : 'Harian',
                        'aras' => $j->aras,
                        'bahagian' => $j->bahagian?->kod_bahagian ?? '-',
                        'pegawai' => $j->pegawai?->name ?? '-',
                        'wakil' => $l && $l->dihantar_oleh && $l->dihantar_oleh !== $j->user_id ? $l->penghantar?->name : null,
                        'kod_laporan' => $l?->kod_laporan,
                        'dihantar_pada' => $l?->dihantar_pada?->format('d/m/Y H:i'),
                        'status' => $status,
                        'isu' => $l ? count($l->isu()) : null,
                        'status_laporan' => $l?->status_pengesahan,
                    ];
                }))
            ->sortBy(fn ($b) => [$b['tarikh'], $b['aras'], $b['bahagian']])
            ->values();
    }

    private function ringkasan(Collection $baris): array
    {
        $perlu = $baris->where('status', '!=', 'Belum tiba');
        $dihantar = $perlu->whereIn('status', ['Tepat masa', 'Lewat'])->count();
        $tepat = $perlu->where('status', 'Tepat masa')->count();

        return [
            'hari' => $perlu->count(),
            'dihantar' => $dihantar,
            'tepat' => $tepat,
            'lewat' => $dihantar - $tepat,
            'tidak' => $perlu->where('status', 'Tidak dihantar')->count(),
            'isu' => $baris->sum('isu'),
            'peratus' => $perlu->count() ? round($dihantar / $perlu->count() * 100, 1) : 0,
            'peratus_tepat' => $perlu->count() ? round($tepat / $perlu->count() * 100, 1) : 0,
        ];
    }

    private function csv(Collection $baris, string $namaFail): StreamedResponse
    {
        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel baca UTF-8
            fputcsv($out, ['Tarikh', 'Jenis', 'Aras', 'Bahagian', 'Pegawai Bertugas', 'Dihantar oleh wakil', 'Kod Laporan', 'Masa Dihantar', 'Status Pematuhan', 'Bil. Isu (X)', 'Status Laporan']);
            foreach ($baris as $b) {
                fputcsv($out, [
                    Carbon::parse($b['tarikh'])->format('d/m/Y'), $b['jenis'], $b['aras'], $b['bahagian'], $b['pegawai'],
                    $b['wakil'] ?? '', $b['kod_laporan'] ?? '', $b['dihantar_pada'] ?? '', $b['status'], $b['isu'] ?? '', $b['status_laporan'] ?? '',
                ]);
            }
            fclose($out);
        }, "{$namaFail}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
