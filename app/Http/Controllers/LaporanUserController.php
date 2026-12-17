<?php

namespace App\Http\Controllers;

use App\Models\LaporanBertugas;
use App\Models\Jadual;
use App\Models\User;
use App\Notifications\PkaSystemNotification;
use App\Services\MaklumanLaporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
        $query = LaporanBertugas::with(['jadual.bahagian', 'jadual.pegawai', 'jadual.pegawaiGanti', 'penghantar:id,name'])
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
            'dihantar_pada' => optional($l->dihantar_pada ?? $l->created_at)->toIso8601String(),
            'dihantar_oleh' => $l->penghantar?->name,
            'pegawai' => $l->jadual?->pegawai?->name,
            'jenis' => $l->jadual?->jenis ?? 'harian',
            'tarikh' => $l->tarikh_laporan?->toDateString() ?? $l->jadual?->tarikh,
            'tarikh_laporan' => $l->tarikh_laporan?->toDateString(),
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

    $hari = [];
    $tarikhDipilih = null;

    if ($jadualId) {
        $jadual = Jadual::with(['bahagian', 'laporans', 'pegawai:id,name'])->findOrFail($jadualId);

        $this->authorize('create', [LaporanBertugas::class, $jadual]);

        // Mingguan: satu laporan bagi setiap hari bekerja. Senarai hari + status untuk dipilih.
        $sudah = $jadual->hariSudahLapor();
        $hariIni = now()->toDateString();
        $hari = collect($jadual->hariBertugas())->map(fn ($t) => [
            'tarikh' => $t,
            'sudah' => in_array($t, $sudah, true),
            'akanDatang' => $t > $hariIni,
        ])->all();
        $boleh = $jadual->hariBolehLapor();
        $tarikhDipilih = in_array($request->query('tarikh'), $boleh, true) ? $request->query('tarikh')
            : (in_array($hariIni, $boleh, true) ? $hariIni : ($boleh[0] ?? null));
        // Harian: kekalkan tingkah laku asal (boleh diisi walaupun sebelum tarikh)
        if ($jadual->jenis !== 'mingguan') {
            $tarikhDipilih = $jadual->hariBelumLapor()[0] ?? null;
        }
        $jadual->unsetRelation('laporans');
    }

    return Inertia::render('Laporan/User/Create', [
        'jadual' => $jadual,
        'hari' => $hari,
        'tarikhDipilih' => $tarikhDipilih,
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

        // Slot laporan = (jadual, hari) yang belum dilaporkan. Harian: satu slot; mingguan: satu
        // slot bagi setiap hari bekerja yang sudah tiba (hari akan datang belum boleh dilaporkan).
        $jaduals = Jadual::with(['bahagian', 'laporans'])
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhere('pegawai_ganti_id', $userId))
            ->orderBy('tarikh')
            ->get()
            ->flatMap(fn (Jadual $j) => collect($j->jenis === 'mingguan' ? $j->hariBolehLapor() : $j->hariBelumLapor())
                ->map(function ($t) use ($j) {
                    $slot = clone $j;
                    $slot->unsetRelation('laporans');
                    $slot->setAttribute('tarikh_laporan', $t);
                    $slot->setAttribute('slot', "{$j->id}|{$t}");

                    return $slot;
                }))
            ->sortBy('tarikh_laporan')
            ->values();

        // Pilih ikut ?jadual_id (& ?tarikh), kalau tiada: hari ini, kalau tiada: yang paling awal
        $dipilih = $jaduals->first(fn ($s) => $s->id === $request->query('jadual_id')
                && (! $request->query('tarikh') || $s->tarikh_laporan === $request->query('tarikh')))
            ?? $jaduals->first(fn ($s) => Carbon::parse($s->tarikh_laporan)->isToday())
            ?? $jaduals->first();

        return view('dashboard.user-mobile', [
            'jaduals' => $jaduals,
            'dipilih' => $dipilih,
            'pegawais' => $this->senaraiPengganti($jaduals->pluck('bahagian_id')->unique()),
        ]);
    }

    /**
     * Calon pegawai terakhir / pengganti: pegawai aktif kategori layak (bawah gred 48)
     * dalam jadual pegawais, bagi bahagian jadual user. bahagian_id = id bahagian sistem.
     */
    private function senaraiPengganti(\Illuminate\Support\Collection $bahagianIds): \Illuminate\Support\Collection
    {
        return \App\Models\Pegawai::aktif()->layak()
            ->whereIn('bahagian_id', $bahagianIds)
            ->where('nokp', '!=', (string) Auth::user()->no_ic)
            ->orderBy('name')
            ->get(['nokp', 'name', 'jawatan', 'kategori', 'aktif', 'bahagian_id'])
            ->filter(fn ($p) => $p->layakBertugas())
            ->map(fn ($p) => [
                'name' => $p->name,
                'jawatan' => $p->jawatan,
                'bahagian_id' => $p->bahagian_id,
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
            'tarikh_laporan' => 'nullable|date_format:Y-m-d',
        ]);

        $jadual = Jadual::findOrFail($request->jadual_id);

        $this->authorize('create', [LaporanBertugas::class, $jadual]);

        // Satu laporan bagi setiap hari bertugas
        $tarikhLaporan = $this->tarikhLaporan($request, $jadual);
        $dataSenaraiSemak = [
            'status' => $request->input('status', []),
            'catatan' => $request->input('catatan', [])
        ];

        $kodLaporan = 'LAP-' . date('Ymd') . '-' . rand(100, 999);
        $draf = $request->boolean('draf');

        $laporan = LaporanBertugas::create([
            'kod_laporan' => $kodLaporan,
            'jadual_id' => $request->jadual_id,
            'tarikh_laporan' => $tarikhLaporan,
            'senarai_semak' => $dataSenaraiSemak,
            'ulasan' => $request->ulasan,
            'catatan_tambahan' => $request->catatan_tambahan,
            'nama_pegawai_terakhir' => $request->nama_pegawai_terakhir,
            'status_pengesahan' => $draf ? LaporanBertugas::DRAF : 'dihantar_ppkj',
            'dihantar_oleh' => $draf ? null : Auth::id(),
            'dihantar_pada' => $draf ? null : now(),
        ]);

        if ($draf) {
            return redirect()->route('user.laporan.index')
                ->with('success', 'Draf laporan disimpan. Anda boleh mengemas kini dan menghantarnya kepada PPKJ kemudian.');
        }

        $this->maklumkanLaporanBaharu($laporan, $jadual, $request->nama_pegawai_terakhir);

        // Borang mobile: kembali ke halaman mobile
        if ($request->boolean('dari_mobile')) {
            return redirect()->route('user.laporan.mobile')->with('success', 'Laporan bertugas berjaya dihantar dan sedang menunggu pengesahan.');
        }

        return redirect()->route('user.laporan.index')->with('success', 'Laporan bertugas berjaya dihantar dan sedang menunggu pengesahan.');
    }

    /**
     * Maklumkan PPKJ & PKA tentang laporan yang baru dihantar.
     * Wakil (pegawai ganti) menghantar bagi pihak pegawai bertugas: nyatakan dalam mesej.
     */
    private function maklumkanLaporanBaharu(LaporanBertugas $laporan, Jadual $jadual, ?string $pegawaiTerakhir): void
    {
        $jadual->loadMissing(['bahagian', 'pegawai']);
        $namaUser = Auth::user()->name;
        $bagiPihak = $jadual->user_id !== Auth::id() && $jadual->pegawai
            ? " (wakil, bagi pihak {$jadual->pegawai->name})" : '';

        $this->hantarNotifikasiKePpkj(
            'Laporan Baharu Dicipta',
            "Pegawai {$namaUser}{$bagiPihak} telah menghantar laporan bertugas baharu.",
            route('ppkj.pengesahan.index'),
            $laporan->kod_laporan,
            'baharu',
            $jadual->bahagian_id
        );

        // Maklumkan PKA aras berkenaan (peti masuk + e-mel)
        $laporan->setRelation('jadual', $jadual);
        MaklumanLaporan::kePka(
            $laporan,
            'Laporan Baharu Dihantar',
            "Pegawai {$namaUser}{$bagiPihak} telah menghantar laporan bertugas ({$laporan->kod_laporan}) bertarikh "
                . Carbon::parse($laporan->tarikh_laporan)->format('d/m/Y') . ' bagi '
                . ($jadual->bahagian?->kod_bahagian ?? '-') . ", Aras {$jadual->aras}. Laporan kini menunggu pengesahan PPKJ."
                . ($pegawaiTerakhir ? " Pegawai terakhir meninggalkan pejabat: {$pegawaiTerakhir}." : ''),
            'baharu',
        );
    }

    /**
     * Tarikh laporan yang sah: hari bertugas jadual yang belum dilaporkan.
     * Mingguan: wajib hari bekerja dalam julat dan bukan hari akan datang (lalai: hari ini).
     */
    private function tarikhLaporan(Request $request, Jadual $jadual): string
    {
        $belum = $jadual->hariBelumLapor();
        $mingguan = $jadual->jenis === 'mingguan';
        $tarikh = $request->input('tarikh_laporan')
            ?? ($mingguan ? now()->toDateString() : ($belum[0] ?? $jadual->hariBertugas()[0]));

        if (! in_array($tarikh, $jadual->hariBertugas(), true)) {
            throw ValidationException::withMessages(['tarikh_laporan' => 'Tarikh laporan bukan hari bertugas bagi jadual ini.']);
        }
        if (! in_array($tarikh, $belum, true)) {
            throw ValidationException::withMessages(['tarikh_laporan' => 'Laporan bagi tarikh ' . Carbon::parse($tarikh)->format('d/m/Y') . ' telah dihantar.']);
        }
        if ($mingguan && $tarikh > now()->toDateString()) {
            throw ValidationException::withMessages(['tarikh_laporan' => 'Laporan hanya boleh dihantar pada atau selepas hari bertugas.']);
        }

        return $tarikh;
    }

    /** Laporan boleh dikemas kini semasa draf, atau selepas dihantar selagi PPKJ belum bertindak */
    private const BOLEH_KEMAS_KINI = [LaporanBertugas::DRAF, 'dihantar_ppkj'];

    /** Sambung / kemas kini laporan (borang sama seperti laporan baharu) */
    public function edit(string $id)
    {
        $laporan = LaporanBertugas::with('jadual.bahagian', 'jadual.pegawai')->findOrFail($id);
        $this->authorize('update', $laporan);
        abort_unless(in_array($laporan->status_pengesahan, self::BOLEH_KEMAS_KINI, true), 403, 'Laporan ini tidak boleh dikemas kini lagi.');

        $tarikh = $laporan->tarikh_laporan?->toDateString();

        return Inertia::render('Laporan/User/Create', [
            'jadual' => $laporan->jadual,
            'laporan' => $laporan->only(['id', 'kod_laporan', 'senarai_semak', 'ulasan', 'catatan_tambahan', 'nama_pegawai_terakhir', 'status_pengesahan']),
            'hari' => [['tarikh' => $tarikh, 'sudah' => false, 'akanDatang' => false]],
            'tarikhDipilih' => $tarikh,
            'bahagians' => \App\Models\Bahagian::orderBy('kod_bahagian')->get(['id', 'kod_bahagian', 'nama_bahagian']),
            'pegawais' => User::where('role', 'pegawai_bertugas')->orderBy('name')->get(['id', 'name', 'bahagian_id']),
        ]);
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

        $laporan = LaporanBertugas::with('jadual')->findOrFail($id);
        $this->authorize('update', $laporan);
        abort_unless(in_array($laporan->status_pengesahan, self::BOLEH_KEMAS_KINI, true), 403, 'Laporan ini tidak boleh dikemas kini lagi.');

        $wasDraf = $laporan->status_pengesahan === LaporanBertugas::DRAF;
        $kekalDraf = $wasDraf && $request->boolean('draf');

        $laporan->update([
            'senarai_semak' => ['status' => $request->input('status', []), 'catatan' => $request->input('catatan', [])],
            'ulasan' => $request->ulasan,
            'catatan_tambahan' => $request->catatan_tambahan,
            'nama_pegawai_terakhir' => $request->nama_pegawai_terakhir,
            'status_pengesahan' => $kekalDraf ? LaporanBertugas::DRAF : 'dihantar_ppkj',
            'dihantar_oleh' => $kekalDraf ? null : Auth::id(),
            'dihantar_pada' => $kekalDraf ? null : ($wasDraf ? now() : $laporan->dihantar_pada),
        ]);

        if ($kekalDraf) {
            return redirect()->route('user.laporan.index')->with('success', 'Draf laporan dikemas kini.');
        }

        // Draf yang baru dihantar = laporan baharu bagi PPKJ / PKA
        if ($wasDraf) {
            $this->maklumkanLaporanBaharu($laporan, $laporan->jadual, $request->nama_pegawai_terakhir);

            return redirect()->route('user.laporan.index')->with('success', 'Laporan bertugas berjaya dihantar dan sedang menunggu pengesahan.');
        }

        $this->hantarNotifikasiKePpkj(
            'Laporan Dikemas Kini',
            'Pegawai ' . Auth::user()->name . ' telah mengemas kini borang laporan (' . $laporan->kod_laporan . ').',
            route('ppkj.pengesahan.index'),
            $laporan->kod_laporan,
            'kemaskini',
            $laporan->jadual?->bahagian_id,
        );

        MaklumanLaporan::kePka(
            $laporan,
            'Laporan Dikemas Kini',
            'Pegawai ' . Auth::user()->name . " telah mengemas kini laporan {$laporan->kod_laporan} sebelum disahkan PPKJ.",
            'kemaskini',
        );

        return redirect()->route('user.laporan.index')->with('success', 'Laporan berjaya dikemas kini.');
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

        // Maklumkan PKA aras berkenaan
        $namaUser = Auth::user()->name ?? 'Pegawai Bertugas';
        MaklumanLaporan::kePka(
            $laporan,
            'Laporan Telah Diselesaikan',
            "Pegawai {$namaUser} telah melengkapkan ulasan tindakan bagi laporan {$laporan->kod_laporan}. Status terkini: SELESAI.",
            'selesai',
            $namaUser,
        );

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
