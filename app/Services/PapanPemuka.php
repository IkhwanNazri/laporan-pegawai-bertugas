<?php

namespace App\Services;

use App\Http\Controllers\ppkj\PengesahanController as PpkjPengesahanController;

use App\Http\Controllers\JadualPkaController;
use App\Models\Bahagian;
use App\Models\Jadual;
use App\Models\LaporanBertugas;
use App\Models\LogAudit;
use App\Models\SuratLantikan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data papan pemuka desktop, satu bentuk untuk semua peranan:
 *   statistik  4 kad dengan carta kecil (area | garis | bar | donut)
 *   sorotan    senarai utama (tugasan / laporan / tindakan) + angka ringkasan
 *   panel      senarai sisi kanan (orang / aktiviti)
 *   peringatan satu nota tindakan di bawah panel
 *   kalender   acara untuk kalendar bulanan
 */
class PapanPemuka
{
    private const BULAN = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];

    private const LABEL_STATUS = [
        'draf' => 'Draf (belum dihantar)',
        'dalam_proses' => 'Menunggu PKA',
        'menunggu_pka' => 'Menunggu PKA',
        'dihantar_ppkj' => 'Menunggu PPKJ',
        'disahkan' => 'Disahkan',
        'ditolak' => 'Ditolak',
        'menunggu_tindakan_user' => 'Perlu tindakan',
        'selesai' => 'Selesai',
    ];

    public function __construct(private User $user) {}

    public function untukPeranan(): array
    {
        return match ($this->user->role) {
            'superadmin' => $this->superadmin(),
            'admin' => $this->admin(),
            'pegawai_keselamatan_aras' => $this->pka(),
            'penolong_pegawai_keselamatan_jabatan' => $this->ppkj(),
            default => $this->pegawaiBertugas(),
        };
    }

    // =====================================================================
    // PERANAN
    // =====================================================================

    private function superadmin(): array
    {
        $jadual = Jadual::query();
        $laporan = LaporanBertugas::dihantar(); // draf belum dihantar tidak dikira

        return [
            'statistik' => [
                $this->kad('Pengguna', User::count(), 'akaun', 'area', $this->siriBulanan(User::query(), 'created_at'), '/admin/pengguna'),
                $this->kad('Jadual', (clone $jadual)->count(), 'tugasan', 'bar', $this->siriBulanan(clone $jadual, 'tarikh')),
                $this->kad('Laporan', (clone $laporan)->count(), 'dihantar', 'garis', $this->siriMingguan(clone $laporan)),
                $this->kadStatusLaporan(clone $laporan),
            ],
            'sorotan' => $this->sorotanTugasan(clone $jadual, 'Tugasan minggu ini'),
            'panel' => $this->panelAktiviti(),
            'peringatan' => $this->peringatanAras(),
            'kalender' => $this->kalender(clone $jadual),
        ];
    }

    private function admin(): array
    {
        $pka = User::where('role', 'pegawai_keselamatan_aras');
        $ppkj = User::where('role', 'penolong_pegawai_keselamatan_jabatan');
        $jumlahBahagian = Bahagian::count();
        $beraras = Bahagian::whereNotNull('aras')->count();
        $surat = SuratLantikan::query();

        // PKA ikut aras (bar)
        $pkaIkutAras = (clone $pka)->whereNotNull('aras')->get(['aras'])->countBy('aras');

        return [
            'statistik' => [
                $this->kad('PKA dilantik', (clone $pka)->count(), 'pegawai', 'bar', [
                    'label' => array_map(fn ($a) => "A{$a}", JadualPkaController::ARAS),
                    'nilai' => array_map(fn ($a) => (int) ($pkaIkutAras[$a] ?? 0), JadualPkaController::ARAS),
                ], '/admin/lantikan/pka'),
                $this->kad('PPKJ dilantik', (clone $ppkj)->count(), 'pegawai', 'area',
                    $this->siriBulanan(clone $ppkj, 'updated_at'), '/admin/lantikan/ppkj'),
                $this->kad('Bahagian beraras', $beraras, "/ {$jumlahBahagian}", 'donut', [
                    'label' => ['Ada aras', 'Belum'],
                    'nilai' => [$beraras, $jumlahBahagian - $beraras],
                ], '/admin/bahagian'),
                $this->kad('Surat disahkan', (clone $surat)->whereNotNull('disahkan_pada')->count(), 'surat', 'donut', [
                    'label' => ['Disahkan', 'Menunggu', 'Belum dihantar'],
                    'nilai' => [
                        (clone $surat)->whereNotNull('disahkan_pada')->count(),
                        (clone $surat)->whereNull('disahkan_pada')->count(),
                        User::whereIn('role', ['pegawai_keselamatan_aras', 'penolong_pegawai_keselamatan_jabatan'])->whereDoesntHave('suratLantikan')->count(),
                    ],
                ]),
            ],
            'sorotan' => $this->sorotanTindakanAdmin($jumlahBahagian, $beraras),
            'panel' => [
                'tajuk' => 'PKA ikut aras',
                'sub' => 'Setiap aras dijaga oleh PKA',
                'senarai' => collect(JadualPkaController::ARAS)->reverse()->map(function ($aras) {
                    $nama = User::where('role', 'pegawai_keselamatan_aras')->where('aras', $aras)->orderBy('name')->pluck('name');
                    $kod = Bahagian::where('aras', $aras)->orderBy('kod_bahagian')->pluck('kod_bahagian');

                    return [
                        'inisial' => $aras,
                        'nama' => $nama->first() ?? 'Tiada PKA',
                        'sub' => $kod->isNotEmpty() ? "Aras {$aras} · " . $kod->implode(', ') : "Aras {$aras} · tiada bahagian",
                        'amaran' => $nama->isEmpty() && $kod->isNotEmpty(),
                    ];
                })->values()->all(),
            ],
            'peringatan' => $this->peringatanAras(),
            'kalender' => $this->kalender(Jadual::query()),
        ];
    }

    private function pka(): array
    {
        $jadual = Jadual::skopPka();
        $laporan = LaporanBertugas::skopPka()->dihantar();
        $menunggu = (clone $laporan)->whereIn('status_pengesahan', ['dalam_proses', 'menunggu_pka'])->count();

        return [
            'statistik' => [
                $this->kad('Jadual bulan ini', (clone $jadual)->whereMonth('tarikh', now()->month)->whereYear('tarikh', now()->year)->count(),
                    'tugasan', 'bar', $this->siriBulanan(clone $jadual, 'tarikh'), '/pka/jadual'),
                $this->kad('Laporan diterima', (clone $laporan)->count(), 'laporan', 'garis', $this->siriMingguan(clone $laporan), '/pka/laporan'),
                $this->kad('Menunggu semakan', $menunggu, 'laporan', 'area',
                    $this->siriMingguan((clone $laporan)->whereIn('status_pengesahan', ['dalam_proses', 'menunggu_pka'])), '/pka/laporan'),
                $this->kadStatusLaporan(clone $laporan),
            ],
            'sorotan' => $this->sorotanTugasan(clone $jadual, 'Tugasan minggu ini', '/pka/jadual'),
            'panel' => $this->panelPegawaiAkanDatang(clone $jadual),
            'peringatan' => $menunggu
                ? ['tajuk' => "{$menunggu} laporan menunggu semakan anda", 'teks' => 'Semak dan hantar kepada PPKJ.', 'href' => '/pka/laporan']
                : ($this->user->aras ? null : ['tajuk' => 'Aras anda belum ditetapkan', 'teks' => 'Hubungi Admin untuk menetapkan aras.', 'href' => null]),
            'kalender' => $this->kalender(clone $jadual),
        ];
    }

    private function ppkj(): array
    {
        $laporan = LaporanBertugas::dihantar(); // draf belum dihantar tidak dikira
        $menunggu = (clone $laporan)->where('status_pengesahan', 'dihantar_ppkj');

        return [
            'statistik' => [
                $this->kad('Laporan diterima', (clone $laporan)->count(), 'laporan', 'garis', $this->siriMingguan(clone $laporan), '/ppkj/pengesahan'),
                $this->kad('Menunggu pengesahan', (clone $menunggu)->count(), 'laporan', 'area', $this->siriMingguan(clone $menunggu), '/ppkj/pengesahan'),
                $this->kad('Selesai', (clone $laporan)->where('status_pengesahan', 'selesai')->count(), 'laporan', 'bar',
                    $this->siriBulanan((clone $laporan)->where('status_pengesahan', 'selesai'), 'updated_at')),
                $this->kadStatusLaporan(clone $laporan),
            ],
            'sorotan' => $this->sorotanLaporan((clone $menunggu)->latest(), 'Menunggu pengesahan anda', '/ppkj/pengesahan'),
            // Demo SPB 9/12/2026 perkara 8: isu belum selesai untuk pemantauan & tindakan susulan
            'panel' => [
                'tajuk' => 'Isu & Aduan',
                'sub' => 'Isu belum selesai',
                'href' => '/ppkj/isu',
                'senarai' => PpkjPengesahanController::isuBelumSelesai($this->user->bahagian_id)->take(6)
                    ->map(fn (array $l) => [
                        'inisial' => (string) count($l['isu']),
                        'nama' => $l['jadual']['pegawai']['name'] ?? '-',
                        'sub' => Carbon::parse($l['tarikh_laporan'])->format('d/m') . ' · Aras ' . ($l['jadual']['aras'] ?? '-')
                            . ' · ' . $l['isu'][0]['perkara'] . (count($l['isu']) > 1 ? ' +' . (count($l['isu']) - 1) : ''),
                        'amaran' => true,
                    ])->all(),
            ],
            'peringatan' => ($n = (clone $menunggu)->count())
                ? ['tajuk' => "{$n} laporan menunggu pengesahan", 'teks' => 'Sahkan laporan Pegawai Bertugas.', 'href' => '/ppkj/pengesahan']
                : null,
            'kalender' => $this->kalender(Jadual::whereHas('laporan', fn ($q) => $q->dihantar())),
        ];
    }

    private function pegawaiBertugas(): array
    {
        $id = $this->user->id;
        $jadual = Jadual::where(fn ($q) => $q->where('user_id', $id)->orWhere('pegawai_ganti_id', $id));
        $laporan = LaporanBertugas::whereHas('jadual', fn ($q) => $q->where('user_id', $id)->orWhere('pegawai_ganti_id', $id));
        $akanDatang = (clone $jadual)->whereDate('tarikh', '>=', today());

        // PKA aras tempat pegawai bertugas (untuk dihubungi)
        $aras = (clone $jadual)->with('bahagian')->get()->pluck('bahagian.aras')->filter()->unique();
        $pkas = User::where('role', 'pegawai_keselamatan_aras')->whereIn('aras', $aras)->orderBy('name')->get(['name', 'aras', 'sayap']);

        $seterusnya = (clone $akanDatang)->with('bahagian')->orderBy('tarikh')->first();

        return [
            'statistik' => [
                $this->kad('Jumlah tugasan', (clone $jadual)->count(), 'tugasan', 'bar', $this->siriBulanan(clone $jadual, 'tarikh'), '/user/jadual'),
                $this->kad('Laporan dihantar', (clone $laporan)->count(), 'laporan', 'garis', $this->siriMingguan(clone $laporan), '/user/laporan'),
                $this->kad('Akan datang', (clone $akanDatang)->count(), 'tugasan', 'area', $this->siriBulanan(clone $akanDatang, 'tarikh', ke_depan: true), '/user/jadual'),
                $this->kadStatusLaporan(clone $laporan),
            ],
            'sorotan' => $this->sorotanTugasan(clone $jadual, 'Tugasan anda', '/user/jadual', pegawaiSendiri: true),
            'panel' => [
                'tajuk' => 'PKA anda',
                'sub' => 'Hubungi jika ada masalah tugasan',
                'senarai' => $pkas->map(fn (User $u) => [
                    'inisial' => $this->inisial($u->name),
                    'nama' => $u->name,
                    'sub' => "PKA Aras {$u->aras}" . ($u->sayap ? ' · ' . ucfirst($u->sayap) : ''),
                ])->all(),
            ],
            'peringatan' => $seterusnya ? [
                'tajuk' => 'Tugasan seterusnya ' . $this->bilaLagi($seterusnya->tarikh),
                'teks' => Carbon::parse($seterusnya->tarikh)->format('d/m/Y') . " · Aras {$seterusnya->aras}, " . ($seterusnya->bahagian?->kod_bahagian ?? '-'),
                'href' => '/user/jadual',
            ] : null,
            'kalender' => $this->kalender(clone $jadual),
        ];
    }

    // =====================================================================
    // BLOK
    // =====================================================================

    private function kad(string $tajuk, int|float $nilai, string $unit, string $carta, array $siri, ?string $href = null): array
    {
        return [...compact('tajuk', 'nilai', 'unit', 'carta', 'siri', 'href'), 'nota' => $this->nota($carta, $siri)];
    }

    /**
     * Nota kecil di bawah nombor kad:
     *   siri bulanan / mingguan -> perubahan berbanding tempoh lepas
     *   donut                   -> bahagian terbesar
     */
    private function nota(string $carta, array $siri): ?array
    {
        $nilai = $siri['nilai'] ?? [];
        $label = $siri['label'] ?? [];

        if ($carta === 'donut') {
            if (! array_sum($nilai)) {
                return null;
            }
            $i = array_search(max($nilai), $nilai, true);

            return ['arah' => 'sama', 'nilai' => $nilai[$i], 'teks' => mb_strtolower((string) $label[$i])];
        }

        if (count($nilai) < 2) {
            return null;
        }
        $tempoh = match (true) {
            in_array($label[0] ?? '', self::BULAN, true) => 'bulan lepas',
            str_contains((string) ($label[0] ?? ''), '/') => 'minggu lepas',
            default => null,
        };
        if (! $tempoh) {
            return null;
        }
        $beza = end($nilai) - prev($nilai);

        return ['arah' => $beza > 0 ? 'naik' : ($beza < 0 ? 'turun' : 'sama'), 'nilai' => abs($beza), 'teks' => "berbanding {$tempoh}"];
    }

    private function kadStatusLaporan(Builder $laporan): array
    {
        $kiraan = $laporan->get(['status_pengesahan'])->countBy(fn ($l) => self::LABEL_STATUS[$l->status_pengesahan] ?? 'Lain-lain');
        $jumlah = $kiraan->sum();
        $selesai = (int) ($kiraan['Selesai'] ?? 0);

        return $this->kad('Status laporan', $jumlah ? round($selesai / $jumlah * 100) : 0, '% selesai', 'donut', [
            'label' => $kiraan->keys()->values()->all(),
            'nilai' => $kiraan->values()->all(),
        ]);
    }

    private function sorotanTugasan(Builder $jadual, string $tajuk, ?string $href = null, bool $pegawaiSendiri = false): array
    {
        $awal = now()->startOfWeek();
        $akhir = now()->endOfWeek();
        $minggu = (clone $jadual)->whereBetween('tarikh', [$awal->toDateString(), $akhir->toDateString()]);

        $senarai = $pegawaiSendiri
            ? (clone $jadual)->whereDate('tarikh', '>=', today())->orderBy('tarikh')
            : (clone $minggu)->orderBy('tarikh');

        $baris = $senarai->with(['pegawai', 'bahagian', 'laporan'])->take(4)->get();
        if ($baris->isEmpty()) {
            $baris = (clone $jadual)->with(['pegawai', 'bahagian', 'laporan'])->latest('tarikh')->take(4)->get();
        }

        $jumlahMinggu = (clone $minggu)->count();
        $berlapor = (clone $minggu)->whereHas('laporan', fn ($q) => $q->dihantar())->count();

        return [
            'tajuk' => $tajuk,
            'sub' => 'Minggu ' . $awal->format('d/m') . ' – ' . $akhir->format('d/m/Y'),
            'nilai' => $jumlahMinggu,
            'unit' => 'tugasan minggu ini',
            'naik' => ['nilai' => $berlapor, 'label' => 'sudah lapor'],
            'turun' => ['nilai' => $jumlahMinggu - $berlapor, 'label' => 'belum lapor'],
            'href' => $href,
            'senarai' => $baris->map(fn (Jadual $j) => [
                'id' => $j->id,
                'inisial' => $pegawaiSendiri ? Carbon::parse($j->tarikh)->format('d') : $this->inisial($j->pegawai?->name),
                'tajuk' => $pegawaiSendiri ? ($j->bahagian?->nama_bahagian ?? '-') : ($j->pegawai?->name ?? '-'),
                'sub' => ($pegawaiSendiri ? '' : ($j->bahagian?->kod_bahagian ?? '-') . ' · ') . "Aras {$j->aras} · " . ucfirst($j->jenis ?? 'harian'),
                'nilai' => Carbon::parse($j->tarikh)->format('d/m/Y'),
                'status' => $this->statusJadual($j),
            ])->all(),
        ];
    }

    private function sorotanLaporan(Builder $laporan, string $tajuk, string $href): array
    {
        $jumlah = (clone $laporan)->count();
        $mingguIni = (clone $laporan)->where('created_at', '>=', now()->startOfWeek())->count();

        return [
            'tajuk' => $tajuk,
            'sub' => 'Laporan terkini',
            'nilai' => $jumlah,
            'unit' => 'laporan',
            'naik' => ['nilai' => $mingguIni, 'label' => 'minggu ini'],
            'turun' => null,
            'href' => $href,
            'senarai' => (clone $laporan)->with(['jadual.pegawai', 'jadual.bahagian'])->take(4)->get()
                ->map(fn (LaporanBertugas $l) => [
                    'id' => $l->id,
                    'inisial' => $this->inisial($l->jadual?->pegawai?->name),
                    'tajuk' => $l->jadual?->pegawai?->name ?? '-',
                    'sub' => ($l->kod_laporan ?? '-') . ' · ' . ($l->jadual?->bahagian?->kod_bahagian ?? '-'),
                    'nilai' => $l->created_at?->format('d/m/Y'),
                    'status' => ['label' => self::LABEL_STATUS[$l->status_pengesahan] ?? $l->status_pengesahan, 'nada' => $this->nadaStatus($l->status_pengesahan)],
                ])->all(),
        ];
    }

    private function sorotanTindakanAdmin(int $jumlahBahagian, int $beraras): array
    {
        $baris = collect();
        if ($t = $jumlahBahagian - $beraras) {
            $baris->push(['tajuk' => "{$t} bahagian belum ada aras", 'sub' => 'PKA tidak nampak bahagian ini', 'href' => '/admin/bahagian?aras=tiada', 'status' => ['label' => 'Tetapkan', 'nada' => 'amaran']]);
        }
        foreach (['pka' => 'pegawai_keselamatan_aras', 'ppkj' => 'penolong_pegawai_keselamatan_jabatan'] as $jenis => $role) {
            $belum = User::where('role', $role)->whereDoesntHave('suratLantikan', fn ($q) => $q->where('jenis', $jenis))->count();
            if ($belum) {
                $baris->push(['tajuk' => "{$belum} " . strtoupper($jenis) . ' belum terima surat', 'sub' => 'Muat naik surat lantikan', 'href' => "/admin/lantikan/{$jenis}", 'status' => ['label' => 'Muat naik', 'nada' => 'info']]);
            }
        }
        if ($n = User::where('role', 'pegawai_keselamatan_aras')->where(fn ($q) => $q->whereNull('aras')->orWhereNull('sayap'))->count()) {
            $baris->push(['tajuk' => "{$n} PKA belum lengkap aras / sayap", 'sub' => 'Lantik semula dan pilih aras serta sayap', 'href' => '/admin/lantikan/pka', 'status' => ['label' => 'Lantik', 'nada' => 'amaran']]);
        }
        if ($n = SuratLantikan::whereNull('disahkan_pada')->count()) {
            $baris->push(['tajuk' => "{$n} surat menunggu pengesahan", 'sub' => 'Menunggu PKA / PPKJ muat naik semula', 'href' => '/admin/lantikan/pka', 'status' => ['label' => 'Menunggu', 'nada' => 'neutral']]);
        }

        return [
            'tajuk' => 'Perlu tindakan',
            'sub' => 'Perkara yang memerlukan Admin',
            'nilai' => $baris->count(),
            'unit' => 'perkara',
            'naik' => ['nilai' => $beraras, 'label' => 'bahagian beraras'],
            'turun' => ['nilai' => $jumlahBahagian - $beraras, 'label' => 'belum'],
            'href' => null,
            'senarai' => $baris->take(4)->map(fn ($b, $i) => [
                'id' => $i,
                'inisial' => '!',
                'tajuk' => $b['tajuk'],
                'sub' => $b['sub'],
                'nilai' => null,
                'href' => $b['href'],
                'status' => $b['status'],
            ])->values()->all(),
        ];
    }

    private function panelAktiviti(): array
    {
        return [
            'tajuk' => 'Aktiviti terkini',
            'sub' => 'Daripada log audit',
            'senarai' => LogAudit::whereNotIn('tindakan', ['log_masuk', 'log_keluar'])->latest('created_at')->take(6)->get()
                ->map(fn (LogAudit $l) => [
                    'inisial' => $this->inisial($l->nama_pengguna),
                    'nama' => $l->nama_pengguna ?? 'Sistem',
                    'sub' => \Illuminate\Support\Str::limit((string) $l->keterangan, 48),
                ])->all(),
        ];
    }

    /**
     * Pegawai bertugas: giliran semasa & akan datang (mingguan dikira sehingga tarikh tamat).
     * Jika tiada, papar giliran terkini supaya panel tidak kosong.
     */
    private function panelPegawaiAkanDatang(Builder $jadual): array
    {
        $hariIni = today()->toDateString();
        $akanDatang = (clone $jadual)->with(['pegawai', 'bahagian'])
            ->where(fn ($q) => $q->whereDate('tarikh', '>=', $hariIni)
                ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')->whereDate('tarikh_tamat', '>=', $hariIni)))
            ->orderBy('tarikh')->take(6)->get();

        $terkini = $akanDatang->isEmpty();
        $senarai = $terkini
            ? (clone $jadual)->with(['pegawai', 'bahagian'])->latest('tarikh')->take(6)->get()
            : $akanDatang;

        return [
            'tajuk' => 'Pegawai bertugas',
            'sub' => $terkini ? 'Tiada giliran akan datang · giliran terkini' : 'Giliran semasa & akan datang',
            'senarai' => $senarai->map(fn (Jadual $j) => [
                'inisial' => $this->inisial($j->pegawai?->name),
                'nama' => $j->pegawai?->name ?? 'Pegawai tidak dijumpai',
                'sub' => $this->julatJadual($j) . ' · ' . ($j->bahagian?->kod_bahagian ?? '-') . ", Aras {$j->aras}",
            ])->all(),
        ];
    }

    /** 12/11 (harian) atau 07/12–11/12 (mingguan) */
    private function julatJadual(Jadual $j): string
    {
        $mula = Carbon::parse($j->jenis === 'mingguan' && $j->tarikh_mula ? $j->tarikh_mula : $j->tarikh)->format('d/m');

        return $j->jenis === 'mingguan' && $j->tarikh_tamat
            ? $mula . '–' . Carbon::parse($j->tarikh_tamat)->format('d/m')
            : $mula;
    }

    private function peringatanAras(): ?array
    {
        $n = Bahagian::whereNull('aras')->count();

        return $n ? ['tajuk' => "{$n} bahagian belum ada aras", 'teks' => 'Tetapkan supaya PKA boleh menyemaknya.', 'href' => '/admin/bahagian?aras=tiada'] : null;
    }

    /** Acara kalendar: setiap hari bekerja yang diliputi jadual */
    private function kalender(Builder $jadual): array
    {
        return (clone $jadual)->with(['pegawai', 'bahagian', 'laporan', 'laporans'])
            ->whereDate('tarikh', '>=', now()->subMonths(3)->startOfMonth())
            ->orderBy('tarikh')->get()
            ->flatMap(function (Jadual $j) {
                $mula = Carbon::parse($j->jenis === 'mingguan' && $j->tarikh_mula ? $j->tarikh_mula : $j->tarikh);
                $tamat = Carbon::parse($j->jenis === 'mingguan' && $j->tarikh_tamat ? $j->tarikh_tamat : $j->tarikh);
                $acara = [];
                for ($d = $mula->copy(); $d->lte($tamat); $d->addDay()) {
                    if ($j->jenis === 'mingguan' && $d->isWeekend()) {
                        continue;
                    }
                    $acara[] = [
                        'id' => $j->id . '-' . $d->format('Ymd'),
                        'tarikh' => $d->toDateString(),
                        'tajuk' => $j->pegawai?->name ?? '-',
                        'sub' => ($j->bahagian?->kod_bahagian ?? '-') . " · Aras {$j->aras}",
                        'jenis' => $j->jenis === 'mingguan' ? 'mingguan' : 'harian',
                        'status' => $this->statusJadual($j, $d->toDateString())['label'],
                    ];
                }

                return $acara;
            })->values()->all();
    }

    // =====================================================================
    // PEMBANTU
    // =====================================================================

    /** Kiraan 6 bulan (ke belakang, atau ke depan) mengikut lajur tarikh */
    private function siriBulanan(Builder $query, string $lajur, int $bulan = 6, bool $ke_depan = false): array
    {
        $mula = $ke_depan ? now()->startOfMonth() : now()->subMonths($bulan - 1)->startOfMonth();
        $tamat = $mula->copy()->addMonths($bulan)->subSecond();
        $kiraan = (clone $query)->whereBetween($lajur, [$mula, $tamat])->get([$lajur])
            ->countBy(fn ($r) => Carbon::parse($r->{$lajur})->format('Y-m'));

        $label = $nilai = [];
        for ($i = 0; $i < $bulan; $i++) {
            $b = $mula->copy()->addMonths($i);
            $label[] = self::BULAN[$b->month - 1];
            $nilai[] = (int) ($kiraan[$b->format('Y-m')] ?? 0);
        }

        return compact('label', 'nilai');
    }

    /** Kiraan 8 minggu terakhir mengikut created_at */
    private function siriMingguan(Builder $query, int $minggu = 8): array
    {
        $mula = now()->startOfWeek()->subWeeks($minggu - 1);
        $kiraan = (clone $query)->where('created_at', '>=', $mula)->get(['created_at'])
            ->countBy(fn ($r) => Carbon::parse($r->created_at)->startOfWeek()->format('Y-m-d'));

        $label = $nilai = [];
        for ($i = 0; $i < $minggu; $i++) {
            $w = $mula->copy()->addWeeks($i);
            $label[] = $w->format('d/m');
            $nilai[] = (int) ($kiraan[$w->format('Y-m-d')] ?? 0);
        }

        return compact('label', 'nilai');
    }

    /**
     * Status jadual. Mingguan: 1 hari = 1 laporan, jadi $hari memberi status laporan hari itu;
     * tanpa $hari, hari lepas yang belum dilaporkan dikira "Belum lapor".
     */
    private function statusJadual(Jadual $j, ?string $hari = null): array
    {
        if ($j->jenis === 'mingguan' && $j->tarikh_mula) {
            if ($hari) {
                $l = $j->laporans->first(fn ($l) => Carbon::parse($l->tarikh_laporan)->toDateString() === $hari);
                if (! $l) {
                    return Carbon::parse($hari)->endOfDay()->isPast()
                        ? ['label' => 'Belum lapor', 'nada' => 'bahaya']
                        : ['label' => 'Akan datang', 'nada' => 'neutral'];
                }

                return ['label' => self::LABEL_STATUS[$l->status_pengesahan] ?? $l->status_pengesahan, 'nada' => $this->nadaStatus($l->status_pengesahan)];
            }
            $tertunggak = count(array_filter($j->hariBelumLapor(), fn ($t) => $t < today()->toDateString()));
            if ($tertunggak) {
                return ['label' => "Belum lapor ({$tertunggak} hari)", 'nada' => 'bahaya'];
            }
        }

        $s = $j->laporan?->status_pengesahan;
        if (! $s) {
            return Carbon::parse($j->tarikh_tamat ?? $j->tarikh)->endOfDay()->isPast()
                ? ['label' => 'Belum lapor', 'nada' => 'bahaya']
                : ['label' => 'Akan datang', 'nada' => 'neutral'];
        }

        return ['label' => self::LABEL_STATUS[$s] ?? $s, 'nada' => $this->nadaStatus($s)];
    }

    private function nadaStatus(?string $s): string
    {
        return match ($s) {
            'selesai', 'disahkan' => 'jaya',
            'ditolak' => 'bahaya',
            'menunggu_tindakan_user', 'dalam_proses', 'menunggu_pka' => 'amaran',
            'dihantar_ppkj' => 'info',
            default => 'neutral',
        };
    }

    private function inisial(?string $nama): string
    {
        $perkataan = collect(preg_split('/\s+/', trim((string) $nama)))
            ->reject(fn ($p) => in_array(mb_strtolower($p), ['bin', 'binti', 'bt', 'b.', 'a/l', 'a/p', '@'], true))
            ->filter()->take(2);

        return $perkataan->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
    }

    private function bilaLagi(string $tarikh): string
    {
        $hari = (int) today()->diffInDays(Carbon::parse($tarikh), false);

        return match (true) {
            $hari <= 0 => 'hari ini',
            $hari === 1 => 'esok',
            default => "dalam {$hari} hari",
        };
    }
}
