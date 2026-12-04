<?php

namespace App\Http\Controllers;

use App\Models\LaporanBertugas;
use App\Models\Jadual;
use App\Models\User;
use App\Notifications\PkaSystemNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class LaporanUserController extends Controller
{
    /**
     * Paparkan senarai jadual untuk Pegawai Bertugas
     */
    use AuthorizesRequests;
    public function index()
    {
        $userId = Auth::id();

        // Cari laporan di mana jadual terikat dengan User ini (sebagai pegawai bertugas atau pegawai ganti)
        $query = LaporanBertugas::with(['jadual.bahagian', 'jadual.pegawai', 'jadual.pegawaiGanti'])
            ->whereHas('jadual', function ($q) use ($userId) {
    $q->where('user_id', $userId)
      ->orWhere('pegawai_ganti_id', $userId);
})
            ->orderBy('created_at', 'desc');

        $laporans = (clone $query)->paginate(10);

        // Versi mobile: semua laporan dalam satu senarai ringkas (tapis dibuat di telefon)
        $senarai = $query->get()->map(fn ($l) => [
            'id' => $l->id,
            'kod_laporan' => $l->kod_laporan,
            'status' => $l->status_pengesahan,
            'ulasan' => $l->ulasan,
            'ulasan_ppkj' => $l->ulasan_ppkj,
            'catatan_tambahan' => $l->catatan_tambahan,
            'nama_pegawai_terakhir' => $l->nama_pegawai_terakhir,
            'dihantar_pada' => optional($l->created_at)->toIso8601String(),
            'jenis' => $l->jadual?->jenis ?? 'harian',
            'tarikh' => $l->jadual?->tarikh,
            'tarikh_mula' => $l->jadual?->tarikh_mula ?? $l->jadual?->tarikh,
            'tarikh_tamat' => $l->jadual?->tarikh_tamat ?? $l->jadual?->tarikh,
            'aras' => $l->jadual?->aras,
            'kod_bahagian' => $l->jadual?->bahagian?->kod_bahagian,
            'bahagian' => $l->jadual?->bahagian?->nama_bahagian,
            'sebagai_pengganti' => $l->jadual?->pegawai_ganti_id === $userId,
        ]);

        return Inertia::render('Laporan/User/Index', ['laporans' => $laporans, 'senarai' => $senarai]);
    }

    public function create(Request $request)
    {
        $jadualId = $request->query('jadual_id');


        $jadual = Jadual::with('bahagian')->findOrFail($jadualId);

    $this->authorize('create', [LaporanBertugas::class, $jadual]);

       return view('laporan.user.create', compact('jadual'));
    }

    // public function hantarKePka(string $id)
    // {
    //     // Cari laporan berdasarkan ID
    //     $laporan = LaporanBertugas::findOrFail($id);
    //       $this->authorize('update', $laporan);

    //     // Tukar status supaya PKA boleh mula menyemak
    //     $laporan->update([
    //         'status_pengesahan' => 'dalam_proses'
    //     ]);

    //     // Hantar notifikasi kepada semua PKA
    //     $this->hantarNotifikasiKePka(
    //         'Laporan Dihantar',
    //         'Pegawai ' . Auth::user()->name . ' telah menghantar laporan untuk semakan PKA.',
    //         route('pka.laporan.index')
    //     );

    //     return redirect()->back()->with('success', 'Laporan berjaya dihantar kepada Pegawai Keselamatan Aras untuk pengesahan.');
    // }

    public function laporanb(Request $request)
    {
         $jadualId = $request->query('jadual_id');

    $jadual = null;

    if ($jadualId) {
        $jadual = Jadual::with('bahagian')->findOrFail($jadualId);

        $this->authorize('create', [LaporanBertugas::class, $jadual]);
    }

    return Inertia::render('Laporan/User/Create', [
        'jadual' => $jadual,
        'bahagians' => \App\Models\Bahagian::orderBy('kod_bahagian')->get(['id', 'kod_bahagian', 'nama_bahagian']),
        'pegawais' => User::where('role', 'pegawai_bertugas')->orderBy('name')->get(['id', 'name', 'bahagian_id']),
    ]);
    }

    /**
     * Borang laporan versi mobile (3 langkah) — Blade + Alpine.
     */
    public function mobile(Request $request)
    {
        $userId = Auth::id();

        // Jadual milik user (atau pengganti) yang belum ada laporan
        $jaduals = Jadual::with('bahagian')
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhere('pegawai_ganti_id', $userId))
            ->whereDoesntHave('laporan')
            ->orderBy('tarikh')
            ->get();

        // Pilih ikut ?jadual_id, kalau tiada: jadual hari ini, kalau tiada: yang paling awal
        $dipilih = $jaduals->firstWhere('id', $request->query('jadual_id'))
            ?? $jaduals->first(fn ($j) => \Carbon\Carbon::parse($j->tarikh)->isToday())
            ?? $jaduals->first();

        return view('dashboard.user-mobile', [
            'jaduals' => $jaduals,
            'dipilih' => $dipilih,
            'pegawais' => $this->senaraiPengganti($jaduals->pluck('bahagian_id')->unique()),
        ]);
    }

    /**
     * Calon pegawai terakhir / pengganti: pegawai aktif dalam DB personel yang layak bertugas
     * (bawah gred 48), bagi bahagian jadual user. bahagian_id = id bahagian sistem (jaduals.bahagian_id).
     */
    private function senaraiPengganti(\Illuminate\Support\Collection $bahagianIds): \Illuminate\Support\Collection
    {
        $namaKeId = \App\Models\Bahagian::whereIn('id', $bahagianIds)->get(['id', 'nama_bahagian'])
            ->mapWithKeys(fn ($b) => [\Illuminate\Support\Str::upper(trim($b->nama_bahagian)) => $b->id]);

        if ($namaKeId->isEmpty()) {
            return collect();
        }

        // Padankan bahagian personel dengan bahagian sistem ikut nama (sama seperti Personel::bahagianSistem)
        $personelKeSistem = \Illuminate\Support\Facades\DB::connection('personel')->table('bahagian')->get(['id', 'bahagian'])
            ->mapWithKeys(fn ($b) => [$b->id => $namaKeId[\Illuminate\Support\Str::upper(trim($b->bahagian))] ?? null])
            ->filter();

        return \App\Models\Personel::where('stat_pegawai', 1)
            ->whereIn('bahagian_id', $personelKeSistem->keys())
            ->where('nokp', '!=', (string) Auth::user()->no_ic)
            ->orderBy('name')
            ->get(['nokp', 'name', 'jawatan', 'gred', 'bahagian_id', 'stat_pegawai'])
            ->filter(fn ($p) => $p->layakBertugas())
            ->map(fn ($p) => [
                'name' => $p->name,
                'jawatan' => $p->jawatan,
                'bahagian_id' => $personelKeSistem[$p->bahagian_id],
            ])
            ->values();
    }

    public function store(Request $request)
    {
        $request->validate([
            'jadual_id' => 'required|exists:jaduals,id',
            'status' => 'required|array',
            'catatan' => 'nullable|array',
            'ulasan' => 'nullable|string',
            'catatan_tambahan' => 'nullable|string',
            'nama_pegawai_terakhir' => 'nullable|string|max:255',
        ]);

        $jadual = Jadual::findOrFail($request->jadual_id);

        $this->authorize('create', [LaporanBertugas::class, $jadual]);
        $dataSenaraiSemak = [
            'status' => $request->input('status', []),
            'catatan' => $request->input('catatan', [])
        ];

        $kodLaporan = 'LAP-' . date('Ymd') . '-' . rand(100, 999);


        $laporan = LaporanBertugas::create([
            'kod_laporan' => $kodLaporan,
            'jadual_id' => $request->jadual_id,
            'senarai_semak' => $dataSenaraiSemak,
            'ulasan' => $request->ulasan,
            'catatan_tambahan' => $request->catatan_tambahan,
            'nama_pegawai_terakhir' => $request->nama_pegawai_terakhir,
            'status_pengesahan' => 'dihantar_ppkj',
        ]);


        $this->hantarNotifikasiKePpkj(
                'Laporan Baharu Dicipta',
                'Pegawai ' . Auth::user()->name . ' telah menghantar laporan bertugas baharu.',
                route('ppkj.pengesahan.index'),
                $kodLaporan,
                'baharu',
                $jadual->bahagian_id

            );

        // Maklumkan PKA jika pegawai terakhir ditetapkan (pengesahan akan ditambah kemudian)
        if ($request->filled('nama_pegawai_terakhir')) {
            $namaUser = Auth::user()->name;
            foreach (User::where('role', 'pegawai_keselamatan_aras')->get() as $pka) {
                $pka->notify(new PkaSystemNotification(
                    'Pegawai Terakhir Ditetapkan',
                    'Pegawai ' . $namaUser . ' menetapkan ' . $request->nama_pegawai_terakhir . ' sebagai pegawai terakhir meninggalkan pejabat (' . $kodLaporan . ').',
                    route('pka.laporan.index'),
                    $kodLaporan,
                    $namaUser,
                    'baharu'
                ));
            }
        }

        // Borang mobile: kembali ke halaman mobile
        if ($request->boolean('dari_mobile')) {
            return redirect()->route('user.laporan.mobile')->with('success', 'Laporan bertugas berjaya dihantar dan sedang menunggu pengesahan.');
        }

        return redirect()->route('user.laporan.index')->with('success', 'Laporan bertugas berjaya dihantar dan sedang menunggu pengesahan.');
    }

    public function edit(string $id)
    {
        $laporan = LaporanBertugas::with('jadual.bahagian')->findOrFail($id);
         $this->authorize('update', $laporan);

        return view('laporan.user.edit', compact('laporan'));
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'status' => 'required|array',
            'catatan' => 'nullable|array',
            'ulasan' => 'nullable|string',
            'catatan_tambahan' => 'nullable|string',
            'nama_pegawai_terakhir' => 'nullable|string|max:255',
        ]);

        $laporan = LaporanBertugas::findOrFail($id);
        $this->authorize('update', $laporan);

        $dataSenaraiSemak = [
            'status' => $request->input('status', []),
            'catatan' => $request->input('catatan', [])
        ];

        // Kemas kini data dan tukar status semula kepada 'dalam_proses'
        $laporan->update([
            'senarai_semak' => $dataSenaraiSemak,
            'ulasan' => $request->ulasan,
            'catatan_tambahan' => $request->catatan_tambahan,
            'nama_pegawai_terakhir' => $request->nama_pegawai_terakhir,
            'status_pengesahan' => 'dihantar_ppkj',
        ]);

        // HANTAR NOTIFIKASI KEPADA PKA
        $this->hantarNotifikasiKePpkj(
            'Laporan Dikemas Kini',
            'Pegawai ' . Auth::user()->name . ' telah mengemas kini borang laporan (' . $laporan->kod_laporan . ').',
            route('ppkj.pengesahan.sahkan', ['id' => $laporan->id]),
        );

        return redirect()->route('user.laporan.index')->with('success', 'Laporan berjaya dikemas kini dan dihantar semula kepada PKA.');
    }
    public function hantarKePPKJ(string $id)
    {
        $laporan = LaporanBertugas::findOrFail($id);

        $laporan->update([
            'status_pengesahan' => 'dihantar_ppkj'
        ]);

        return redirect()->back()->with('success', 'Laporan telah disemak dan dihantar kepada PPKJ.');
    }







    /**
     * Fungsi Helper untuk menghantar notifikasi kepada semua PKA
     */
    public function updateUlasan(Request $request, string $id)
    {
        $request->validate([
            'ulasan' => 'required|string',
        ]);

        $laporan = LaporanBertugas::findOrFail($id);
        $this->authorize('update', $laporan);

        $laporan->update([
            'ulasan' => $request->ulasan,
            'status_tindakan_pka' => 'Sudah Bertindak',
            'status_pengesahan' => 'selesai',
        ]);

        // Notifikasi kepada semua PKA
        $namaUser = Auth::user()->name ?? 'Pegawai Bertugas';
        foreach (User::where('role', 'pegawai_keselamatan_aras')->get() as $pka) {
            $pka->notify(new PkaSystemNotification(
                'Laporan Telah Diselesaikan',
                'Pegawai ' . $namaUser . ' telah melengkapkan ulasan tindakan. Status terkini: SELESAI.',
                route('pka.laporan.index'),
                $laporan->kod_laporan,
                $namaUser,
                'selesai'
            ));
        }

        return redirect()->back()->with('success', 'Ulasan berjaya dikemas kini dan laporan telah diselesaikan sepenuhnya.');
    }

  private function hantarNotifikasiKePpkj(string $tajuk, string $mesej, $url = '#', $kodLaporan = '-', $kategori = 'baharu',$bahagianId = null)
    {
        $pkkjUsers = User::where('role', 'penolong_pegawai_keselamatan_jabatan')
        ->where('bahagian_id',$bahagianId)->get();
        $namaUser = Auth::user()->name ?? 'Pegawai Bertugas';

        foreach ($pkkjUsers as $pkkj) {
            $pkkj->notify(new PkaSystemNotification(
                $tajuk,
                $mesej,
                $url,
                $kodLaporan,
                $namaUser,
                $kategori
            ));
        }
    }
}
