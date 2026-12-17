<?php

namespace App\Http\Controllers;

use App\Models\LaporanBertugas;
use App\Notifications\UserInboxNotification;
use App\Models\Jadual;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Bahagian;
use App\Models\User;


class LaporanPkaController extends Controller
{


    /** Tab status di halaman Laporan PKA => status_pengesahan yang diliputi */
    public const TAB = [
        'semua' => null,
        'menunggu_ppkj' => ['dihantar_ppkj', 'dihantar', 'dalam_proses', 'menunggu_pka'],
        'sedang_bertindak' => ['disahkan'], // tiada tab dalam UI sekarang; kekal dalam "Semua"
        'belum' => ['menunggu_tindakan_user', 'ditolak'], // kunci mesti sama dengan TAB dalam Laporan/PKA/Index.vue
        'selesai' => ['selesai'],
    ];
        public const SUSUNAN = [
        'tarikh_desc' => ['tarikh', 'desc'],     // tarikh tugas terbaru dulu
        'tarikh_asc'  => ['tarikh', 'asc'],
        'dibuat_desc' => ['created_at', 'desc'], // laporan dihantar terbaru
        'dibuat_asc'  => ['created_at', 'asc'],
        'nama_asc'    => ['nama', 'asc'],        // nama pegawai A-Z
        'nama_desc'   => ['nama', 'desc'],
    ];

    /** Nilai tindakan PKA yang dibenarkan (nilai lama 'Sudah/Belum Bertindak' masih diterima untuk data sedia ada) */
    private const TINDAKAN = 'Tiada,Belum,Selesai,Sudah Bertindak,Belum Bertindak';

    /** Tiada/Selesai (dan 'Sudah Bertindak' lama) -> selesai; Belum -> pulang kepada pegawai */
    private static function statusDaripadaTindakan(string $tindakan): string
    {
        return match ($tindakan) {
            'Belum', 'Belum Bertindak' => 'menunggu_tindakan_user',
            default => 'selesai',
        };
    }

    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TAB) ? $request->query('tab') : 'semua';
        $cari = trim((string) $request->query('cari', ''));
        $bulan = $this->tarikhBulan($request->query('bulan'));
        $bahagian = (string) $request->query('bahagian', '');
        $dari = $this->tarikhSah($request->query('dari'));
        $hingga = $this->tarikhSah($request->query('hingga'));
        $susun = array_key_exists($request->query('susun'), self::SUSUNAN) ? $request->query('susun') : 'tarikh_desc';

        $asas = fn () => $this->pertanyaanTapis($request);

        $laporans = $asas()->with(['jadual.bahagian', 'jadual.pegawai', 'penghantar:id,name'])
            ->when(self::TAB[$tab], fn ($q, $status) => $q->whereIn('status_pengesahan', $status))
                       ->tap(function ($q) use ($susun) {
                [$kolum, $arah] = self::SUSUNAN[$susun];
                match ($kolum) {
                    'tarikh' => $q->orderBy('tarikh_laporan', $arah),
                    'nama' => $q->orderBy(User::select('users.name')
                        ->join('jaduals', 'jaduals.user_id', '=', 'users.id')
                        ->whereColumn('jaduals.id', 'laporan_bertugas.jadual_id'), $arah),
                    default => $q->orderBy($kolum, $arah),
                };
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString()
            // Perkara bertanda X (rosak / tidak patuh) beserta catatan pegawai bertugas
            ->through(fn (LaporanBertugas $l) => [...$l->toArray(), 'isu' => $l->isu()]);

        $kiraan = collect(self::TAB)->map(fn ($status) => $asas()
            ->when($status, fn ($q) => $q->whereIn('status_pengesahan', $status))->count());
            $bahagians = Bahagian::whereIn('id', Jadual::whereIn('id', LaporanBertugas::skopPka()->select('jadual_id'))
                ->select('bahagian_id'))
            ->orderBy('nama_bahagian')
            ->get(['id', 'nama_bahagian']);

        return Inertia::render('Laporan/PKA/Index', [
            'laporans' => $laporans,
             'bahagians' => $bahagians,
            'kiraan' => $kiraan,
            'tapis' => ['tab' => $tab, 'cari' => $cari, 'bulan' => $bulan, 'bahagian' => $bahagian, 'dari' => $dari, 'hingga' => $hingga, 'susun' => $susun],
            'muatTurun' => LaporanMuatTurunController::pilihan(),
            'bacaSahaja' => auth()->user()?->role !== 'pegawai_keselamatan_aras', // Admin/Superadmin: lihat sahaja
        ]);
    }

    private function tarikhSah($nilai): string
    {
        $nilai = (string) $nilai;

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) && strtotime($nilai) !== false ? $nilai : '';
    }

    private function tarikhBulan($nilai): string
    {
        $nilai = (string) $nilai;

        return preg_match('/^\d{4}-\d{2}(-\d{2})?$/', $nilai) ? $nilai : ''; // YYYY-MM atau YYYY-MM-DD sahaja
    }

    /** Pertanyaan laporan dengan skop peranan + penapis (tab dikecualikan; guna oleh senarai, kiraan dan eksport) */
    private function pertanyaanTapis(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $bulan = $this->tarikhBulan($request->query('bulan'));
        $bahagian = (string) $request->query('bahagian', '');
        $dari = $this->tarikhSah($request->query('dari'));
        $hingga = $this->tarikhSah($request->query('hingga'));

        return LaporanBertugas::skopPka()->dihantar() // draf pegawai tidak dilihat PKA
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('kod_laporan', 'like', "%{$cari}%")
                ->orWhere('ulasan', 'like', "%{$cari}%")
                ->orWhereHas('jadual.pegawai', fn ($p) => $p->where('name', 'like', "%{$cari}%"))
                ->orWhereHas('jadual.bahagian', fn ($b) => $b->where('kod_bahagian', 'like', "%{$cari}%"))))
            ->when($bulan, function ($q) use ($bulan) {
                if (strlen($bulan) === 10) {              // 2026-12-09 → satu hari
                    $q->whereDate('tarikh_laporan', $bulan);
                    return;
                }
                [$tahun, $bln] = explode('-', $bulan);    // 2026-12 → sebulan
                $q->whereYear('tarikh_laporan', (int) $tahun)->whereMonth('tarikh_laporan', (int) $bln);
            })
            ->when($dari, fn ($q) => $q->whereDate('tarikh_laporan', '>=', $dari))
            ->when($hingga, fn ($q) => $q->whereDate('tarikh_laporan', '<=', $hingga))
            ->when($bahagian, fn ($q) => $q->whereHas('jadual', fn ($j) => $j->where('bahagian_id', $bahagian)));
    }

    /** Eksport senarai (ikut penapis semasa) ke CSV yang dibuka dalam Excel */
    public function eksport(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TAB) ? $request->query('tab') : 'semua';
        $baris = $this->pertanyaanTapis($request)
            ->with(['jadual.bahagian', 'jadual.pegawai'])
            ->when(self::TAB[$tab], fn ($q, $status) => $q->whereIn('status_pengesahan', $status))
            ->orderBy('tarikh_laporan', 'desc')->get();

        $nama = 'Laporan-Penuh-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel baca UTF-8
            fputcsv($out, ['Kod Laporan', 'Tarikh Tugas', 'Pegawai', 'Bahagian', 'Aras', 'Status', 'Isu (X)', 'Tindakan PKA', 'Ulasan PPKJ']);
            foreach ($baris as $l) {
                fputcsv($out, [
                    $l->kod_laporan,
                    $l->tarikh_laporan ? \Carbon\Carbon::parse($l->tarikh_laporan)->format('d/m/Y') : '',
                    $l->jadual?->pegawai?->name,
                    $l->jadual?->bahagian?->nama_bahagian,
                    $l->jadual?->aras,
                    $l->status_pengesahan,
                    collect($l->isu())->map(fn ($i) => $i['perkara'] . ($i['catatan'] ? " ({$i['catatan']})" : ''))->implode('; '),
                    $l->status_tindakan_pka,
                    $l->ulasan_ppkj,
                ]);
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** PKA betulkan butiran laporan (ulasan, catatan, pegawai terakhir) */
    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'ulasan' => 'nullable|string|max:2000',
            'catatan_tambahan' => 'nullable|string|max:2000',
            'nama_pegawai_terakhir' => 'nullable|string|max:255',
            'ulasan_ppkj' => 'nullable|string|max:2000',
            'status_tindakan_pka' => 'nullable|in:' . self::TINDAKAN,
        ]);

        $laporan = LaporanBertugas::skopPka()->dihantar()->findOrFail($id);

        // Status tindakan berubah → selaraskan status pengesahan (sama logik dengan selesaikanLaporan)
        if (($data['status_tindakan_pka'] ?? null) && $data['status_tindakan_pka'] !== $laporan->status_tindakan_pka) {
            $data['status_pengesahan'] = self::statusDaripadaTindakan($data['status_tindakan_pka']);
        }

        $laporan->update($data);

        return back()->with('success', 'Laporan berjaya dikemas kini.');
    }

    public function destroy(string $id)
    {
        $laporan = LaporanBertugas::skopPka()->dihantar()->findOrFail($id);
        $kod = $laporan->kod_laporan;
        $laporan->delete();

        return back()->with('success', "Laporan {$kod} telah dipadam.");
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'string'])['ids'];

        // Satu per satu supaya setiap laporan direkod dalam log audit
        $senarai = LaporanBertugas::skopPka()->dihantar()->whereIn('id', $ids)->get();
        $senarai->each->delete();

        return back()->with('success', $senarai->count() . ' laporan telah dipadam.');
    }

    public function create(Request $request)
    {
        $jadualId = $request->query('jadual_id');
        $jadual = Jadual::skopPka()->with('bahagian')->findOrFail($jadualId);

        return view('pka.laporan.create', compact('jadual'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jadual_id' => ['required', function ($attr, $nilai, $gagal) {
                if (! Jadual::skopPka()->whereKey($nilai)->exists()) {
                    $gagal('Jadual tidak dijumpai atau bukan dari aras anda.');
                }
            }],
            'status' => 'required|array',
            'catatan' => 'nullable|array',
            'ulasan' => 'nullable|string',
            'catatan_tambahan' => 'nullable|string',
            'nama_pegawai_terakhir' => 'nullable|string|max:255',
        ]);

        $dataSenaraiSemak = [
            'status' => $request->input('status', []),
            'catatan' => $request->input('catatan', [])
        ];

        $kodLaporan = 'LAP-' . date('Ymd') . '-' . rand(100, 999);

        LaporanBertugas::create([
            'kod_laporan' => $kodLaporan,
            'jadual_id' => $request->jadual_id,
            'senarai_semak' => $dataSenaraiSemak,
            'ulasan' => $request->ulasan,
            'catatan_tambahan' => $request->catatan_tambahan,
            'nama_pegawai_terakhir' => $request->nama_pegawai_terakhir,
            'status_pengesahan' => 'dalam_proses',
        ]);

        return redirect()->route('pka.jadual.index')->with('success', 'Laporan bertugas berjaya dihantar.');
    }

    public function laporanb(Request $request)
    {
        $jadualId = $request->query('jadual_id');

        $jadual = null;
        if ($jadualId) {
            $jadual = Jadual::skopPka()->with('bahagian')->find($jadualId);
        }

        return view('pka.laporan.laporanb', compact('jadual'));
    }

    // =========================================================
    // 2. BAHAGIAN PENGESAHAN & TINDAKAN LAPORAN (PKA)
    // =========================================================

    public function senaraiPengesahan()
    {
        $laporans = LaporanBertugas::skopPka()->with(['jadual.bahagian', 'jadual.pegawai'])
            ->whereIn('status_pengesahan', ['dalam_proses', 'menunggu_pka'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('pengesahan.index', compact('laporans'));
    }

    public function sahkanLaporan(Request $request, string $id)
    {
        $request->validate([
            'status_pengesahan' => 'required|in:disahkan,ditolak',
        ]);

        $laporan = LaporanBertugas::skopPka()->dihantar()->findOrFail($id);
        $laporan->update([
            'status_pengesahan' => $request->status_pengesahan,
        ]);

        $mesej = $request->status_pengesahan === 'disahkan'
                 ? 'Laporan telah disahkan.'
                 : 'Laporan telah ditolak.';

        $disahkan = $request->status_pengesahan === 'disahkan';
        UserInboxNotification::kepadaPemilikLaporan(
            $laporan,
            $disahkan ? 'Laporan Anda Disahkan' : 'Laporan Anda Ditolak',
            $disahkan
                ? "Laporan {$laporan->kod_laporan} telah disahkan oleh PKA."
                : "Laporan {$laporan->kod_laporan} telah ditolak oleh PKA. Sila semak dan kemas kini laporan anda.",
            $disahkan ? 'disahkan' : 'ditolak',
        );

        return redirect()->route('pka.pengesahan.index')->with('success', $mesej);
    }

    public function hantarKePPKJ(string $id)
    {
        $laporan = LaporanBertugas::skopPka()->dihantar()->findOrFail($id);

        $laporan->update([
            'status_pengesahan' => 'dihantar_ppkj'
        ]);

        UserInboxNotification::kepadaPemilikLaporan(
            $laporan,
            'Laporan Dihantar ke PPKJ',
            "Laporan {$laporan->kod_laporan} telah disemak oleh PKA dan dihantar kepada PPKJ untuk pengesahan.",
            'kemaskini',
        );

        return redirect()->back()->with('success', 'Laporan telah disemak dan dihantar kepada PPKJ.');
    }

    public function selesaikanLaporan(Request $request, string $id)
{
    $request->validate([
        'status_tindakan_pka' => 'required|in:' . self::TINDAKAN,
    ]);

    $laporan = LaporanBertugas::skopPka()->dihantar()->findOrFail($id);

    // Tentukan status pengesahan berdasarkan pilihan tindakan
    $statusPengesahan = self::statusDaripadaTindakan($request->status_tindakan_pka);

    $laporan->update([
        'status_tindakan_pka' => $request->status_tindakan_pka,
        'status_pengesahan'   => $statusPengesahan,
    ]);

    $selesai = $statusPengesahan === 'selesai';
    UserInboxNotification::kepadaPemilikLaporan(
        $laporan,
        $selesai ? 'Laporan Selesai' : 'Laporan Dalam Tindakan PKA',
        $selesai
            ? "Laporan {$laporan->kod_laporan} telah selesai sepenuhnya. Terima kasih."
            : "PKA sedang menindak isu dalam laporan {$laporan->kod_laporan}. Tiada tindakan diperlukan daripada anda.",
        $selesai ? 'selesai' : 'tindakan',
    );

    $mesej = $selesai
             ? 'Laporan disahkan dan telah selesai sepenuhnya.'
             : 'Status dikemaskini: isu masih dalam tindakan PKA. Tandakan Selesai bila siap.';

    return redirect()->back()->with('success', $mesej);
}
}
