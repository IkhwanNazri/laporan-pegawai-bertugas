<?php

namespace App\Http\Controllers\ppkj;

use App\Http\Controllers\Controller;
use App\Models\LaporanBertugas;
use App\Notifications\UserInboxNotification;
use App\Services\MaklumanLaporan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PengesahanController extends Controller
{

    public function index()
    {
        $bahagianId = auth()->user()->bahagian_id;


        $laporans = LaporanBertugas::with(['jadual.bahagian', 'jadual.pegawai', 'penghantar:id,name'])

           ->where('status_pengesahan', 'dihantar_ppkj')
           ->whereHas('jadual', function ($query) use ($bahagianId) {
            $query->where('bahagian_id', $bahagianId);
        })
            ->orderBy('updated_at', 'desc')
            ->paginate(10)
            // Perkara bertanda X (rosak / tidak patuh) beserta catatan pegawai bertugas
            ->through(fn (LaporanBertugas $l) => [...$l->toArray(), 'isu' => $l->isu()]);

        return Inertia::render('PPKJ/Pengesahan', [
            'laporans' => $laporans,
            'muatTurun' => \App\Http\Controllers\LaporanMuatTurunController::pilihan(),
        ]);
    }


    /**
     * Demo SPB 9/12/2026 perkara 8: isu belum selesai (perkara senarai semak bertanda X)
     * bagi laporan bahagian PPKJ yang belum berstatus selesai.
     */
    public function isu(Request $request)
    {
        $semua = self::isuBelumSelesai(auth()->user()->bahagian_id);
        $halaman = max(1, (int) $request->query('page', 1));

        $laporans = new \Illuminate\Pagination\LengthAwarePaginator(
            $semua->forPage($halaman, 10)->values(), $semua->count(), 10, $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return Inertia::render('PPKJ/Isu', [
            'laporans' => $laporans,
            'jumlahIsu' => $semua->sum(fn ($l) => count($l['isu'])),
        ]);
    }

    /** Laporan (bukan draf, belum selesai) yang ada isu, terbaru dahulu */
    public static function isuBelumSelesai(?string $bahagianId): \Illuminate\Support\Collection
    {
        return LaporanBertugas::dihantar()
            ->with(['jadual.bahagian', 'jadual.pegawai', 'penghantar:id,name'])
            ->where('status_pengesahan', '!=', 'selesai')
            // PPKJ menanda "Tiada tindakan": tidak dihantar ke Isu & Aduan
            ->where(fn ($q) => $q->whereNull('tindakan_ppkj')->orWhere('tindakan_ppkj', '!=', 'tiada'))
            ->whereHas('jadual', fn ($q) => $q->where('bahagian_id', $bahagianId))
            ->orderByDesc('tarikh_laporan')
            ->get()
            ->map(fn (LaporanBertugas $l) => [...$l->toArray(), 'isu' => $l->isu()])
            // PPKJ menanda "Perlu tindakan": dihantar walaupun tiada perkara bertanda X
            ->filter(fn ($l) => $l['isu'] !== [] || $l['tindakan_ppkj'] === 'perlu')
            ->values();
    }

    public function sahkan(Request $request, string $id)
    {
        // PPKJ hanya melihat laporan dan boleh meninggalkan ulasan (pilihan Perlu/Tiada tindakan sudah dibuang)
        $request->validate([
            'ulasan_ppkj' => 'nullable|string|max:2000',
        ]);

        // Hanya laporan bahagian PPKJ sendiri yang menunggu pengesahan
        $laporan = LaporanBertugas::where('status_pengesahan', 'dihantar_ppkj')
            ->whereHas('jadual', fn ($q) => $q->where('bahagian_id', auth()->user()->bahagian_id))
            ->findOrFail($id);


        $laporan->update([
            'ulasan_ppkj' => $request->ulasan_ppkj,
            'status_pengesahan' => 'disahkan',
        ]);

        $ulasan = $request->ulasan_ppkj ? " Ulasan: {$request->ulasan_ppkj}" : '';
        $ulasanPka = $request->ulasan_ppkj ? " Ulasan PPKJ: {$request->ulasan_ppkj}." : ' PPKJ tidak meninggalkan ulasan.';

        UserInboxNotification::kepadaPemilikLaporan(
            $laporan,
            'Laporan Disahkan oleh PPKJ',
            "Laporan {$laporan->kod_laporan} telah disahkan oleh PPKJ.{$ulasan}",
            'disahkan',
        );

        // Lampiran D langkah 8: PPKJ memulangkan laporan kepada PKA untuk tindakan
        MaklumanLaporan::kePka(
            $laporan,
            'Laporan Disahkan oleh PPKJ',
            "Laporan {$laporan->kod_laporan} telah disahkan oleh PPKJ dan dipulangkan kepada anda.{$ulasanPka} Sila semak ulasan dan tetapkan tindakan (Sudah / Belum Bertindak).",
            'disahkan',
        );

        return redirect()->route('ppkj.pengesahan.index')->with('success', 'Laporan berjaya disahkan oleh PPKJ dan dihantar semula ke PKA.');
    }
}
