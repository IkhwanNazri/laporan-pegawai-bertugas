<?php

namespace App\Http\Controllers;

use App\Models\Jadual;
use App\Models\LogAudit;
use App\Models\Pegawai;
use App\Notifications\UserInboxNotification;
use App\Services\MaklumanPengganti;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class JadualUserController extends Controller
{
    /**
     * Paparkan senarai jadual untuk Pegawai Bertugas
     */
    public function index(Request $request)
    {
        // Ambil ID pengguna yang sedang log masuk
        $userId = Auth::id();

        // Hanya paparkan jadual di mana pegawai ini terlibat (sebagai pegawai atau pengganti)
        $jaduals = Jadual::with(['bahagian', 'pegawai', 'pegawaiGanti', 'laporan', 'laporans:id,jadual_id,tarikh_laporan'])
            ->where('user_id', $userId)
            ->orWhere('pegawai_ganti_id', $userId)
            ->orderBy('tarikh', 'desc')
            ->paginate(10);

        // Versi mobile: semua jadual (bilangan kecil bagi seorang pegawai) untuk kalendar & senarai
        $senarai = Jadual::with(['bahagian', 'pegawai', 'pegawaiGanti', 'laporan', 'laporans:id,jadual_id,tarikh_laporan'])
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhere('pegawai_ganti_id', $userId))
            ->orderBy('tarikh')
            ->get()
            ->map(fn (Jadual $j) => [
                ...$this->kemajuanLaporan($j),
                'id' => $j->id,
                'jenis' => $j->jenis === 'mingguan' ? 'mingguan' : 'harian',
                'tarikh' => $j->tarikh,
                'tarikh_mula' => $j->tarikh_mula ?? $j->tarikh,
                'tarikh_tamat' => $j->tarikh_tamat ?? $j->tarikh,
                'aras' => $j->aras,
                'bahagian' => $j->bahagian?->nama_bahagian,
                'kod_bahagian' => $j->bahagian?->kod_bahagian,
                'pegawai' => $j->pegawai?->name,
                'pegawai_ganti' => $j->pegawaiGanti?->name,
                'sebagai_pengganti' => (int) $j->pegawai_ganti_id === (int) $userId && (int) $j->user_id !== (int) $userId,
                'status_laporan' => $j->laporan?->status_pengesahan,
                'boleh_pilih_pengganti' => $this->bolehPilihPengganti($j, (int) $userId),
                'bahagian_id' => $j->bahagian_id,
            ]);

        // Tambah maklumat untuk jadual desktop
        $jaduals->getCollection()->each(function (Jadual $j) use ($userId) {
            $j->boleh_pilih_pengganti = $this->bolehPilihPengganti($j, (int) $userId);
            $j->forceFill($this->kemajuanLaporan($j));
            $j->unsetRelation('laporans');
        });

        return Inertia::render('Jadual/User/Index', [
            'jaduals' => $jaduals,
            'senarai' => $senarai,
            'jadualAras' => $this->jadualAras($request),
            'calonPengganti' => $this->calonPengganti($senarai->where('boleh_pilih_pengganti', true)->pluck('bahagian_id')->unique()),
        ]);
    }

    /**
     * Pegawai bertugas memilih (atau membatalkan) pegawai pengganti sendiri.
     * Pengganti mesti layak bertugas dan dari bahagian yang sama.
     */
    public function pilihPengganti(Request $request, string $id)
    {
        $jadual = Jadual::with(['laporan', 'pegawaiGanti'])->findOrFail($id);
        abort_unless($this->bolehPilihPengganti($jadual, (int) Auth::id()), 403, 'Pengganti tidak boleh ditukar bagi jadual ini.');

        $data = $request->validate(['pegawai_nokp' => 'nullable|string']);
        $penggantiLama = $jadual->pegawaiGanti;

        if (empty($data['pegawai_nokp'])) {
            $jadual->update(['pegawai_ganti_id' => null]);
            $penggantiLama?->notify(new UserInboxNotification(
                'Lantikan Pengganti Dibatalkan',
                Auth::user()->name . ' telah membatalkan anda sebagai pegawai pengganti.',
                'kemaskini',
                route('user.jadual.index'),
            ));
            LogAudit::rekod('pilih_pengganti', 'jadual', Auth::user()->name . ' membatalkan pegawai pengganti.', $jadual,
                nilaiLama: ['pengganti' => $penggantiLama?->name], nilaiBaru: ['pengganti' => null]);

            return back()->with('success', 'Pegawai pengganti dibatalkan.');
        }

        $calon = Pegawai::where('nokp', $data['pegawai_nokp'])->first();
        if (! $calon || ! $calon->layakBertugas() || $calon->bahagian_id !== $jadual->bahagian_id || $calon->nokp === Auth::user()->no_ic) {
            throw ValidationException::withMessages(['pegawai_nokp' => 'Pegawai ini tidak layak menjadi pengganti (mesti dari bahagian yang sama dan layak bertugas).']);
        }

        $pengganti = $calon->penggunaSistem();
        $jadual->update(['pegawai_ganti_id' => $pengganti->id]);
        LogAudit::rekod('pilih_pengganti', 'jadual', Auth::user()->name . " memilih {$pengganti->name} sebagai pegawai pengganti.", $jadual,
            nilaiLama: ['pengganti' => $penggantiLama?->name], nilaiBaru: ['pengganti' => $pengganti->name]);

        $emel = MaklumanPengganti::hantar($jadual->fresh(), Auth::user());

        return back()->with('success', "{$pengganti->name} dipilih sebagai pegawai pengganti dan PKA telah dimaklumkan."
            . ($emel ? ' E-mel telah dihantar kepada pengganti.' : ' (Pengganti tiada e-mel; makluman dihantar ke peti masuk sistem.)'));
    }

    /**
     * Demo SPB 9/12/2026 perkara 4: Pegawai Bertugas boleh melihat jadual bertugas keseluruhan
     * bagi sebulan, untuk aras sendiri sahaja. (Penapis wing kanan/kiri: belum, tiada data wing.)
     * Aras: aras pengguna -> aras bahagian -> aras jadual terkini pegawai.
     */
    private function jadualAras(Request $request): array
    {
        $user = Auth::user()->loadMissing('bahagian');
        $aras = $user->aras ?: $user->bahagian?->aras
            ?: Jadual::where(fn ($q) => $q->where('user_id', $user->id)->orWhere('pegawai_ganti_id', $user->id))
                ->latest('tarikh')->value('aras');

        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
        $awal = Carbon::parse("{$bulan}-01")->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $senarai = ! $aras ? collect() : Jadual::with(['pegawai:id,name', 'pegawaiGanti:id,name', 'bahagian:id,kod_bahagian,nama_bahagian'])
            ->where('aras', $aras)
            ->where(fn ($q) => $q->where(fn ($h) => $h->where('jenis', '!=', 'mingguan')->whereBetween('tarikh', [$awal->toDateString(), $akhir->toDateString()]))
                ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')
                    ->whereDate('tarikh_mula', '<=', $akhir)->whereDate('tarikh_tamat', '>=', $awal)))
            ->orderBy('tarikh')
            ->get()
            ->map(fn (Jadual $j) => [
                'id' => $j->id,
                'jenis' => $j->jenis === 'mingguan' ? 'mingguan' : 'harian',
                'tarikh_mula' => $j->tarikh_mula ?? $j->tarikh,
                'tarikh_tamat' => $j->tarikh_tamat ?? $j->tarikh,
                'pegawai' => $j->pegawai?->name ?? '-',
                'wakil' => $j->pegawaiGanti?->name,
                'kod_bahagian' => $j->bahagian?->kod_bahagian,
                'no_telefon' => $j->no_telefon,
                'saya' => $j->user_id === $user->id || $j->pegawai_ganti_id === $user->id,
            ])->values();

        return [
            'aras' => $aras,
            'bulan' => $bulan,
            'sebelum' => $awal->copy()->subMonth()->format('Y-m'),
            'selepas' => $awal->copy()->addMonth()->format('Y-m'),
            'senarai' => $senarai,
        ];
    }

    /**
     * Kemajuan laporan (1 hari bertugas = 1 laporan). Mingguan: laporan_jumlah = bil. hari bekerja;
     * boleh_isi = ada hari yang sudah tiba tetapi belum dilaporkan.
     */
    private function kemajuanLaporan(Jadual $j): array
    {
        $boleh = $j->jenis === 'mingguan' ? $j->hariBolehLapor() : $j->hariBelumLapor();

        return [
            'laporan_dihantar' => count($j->hariSudahLapor()),
            'laporan_jumlah' => count($j->hariBertugas()),
            'boleh_isi' => $boleh !== [],
            'tarikh_isi' => $boleh[0] ?? null,
        ];
    }

    /** Hanya pegawai asal, sebelum tarikh tugas berakhir dan sebelum laporan dihantar */
    private function bolehPilihPengganti(Jadual $j, int $userId): bool
    {
        $tamat = $j->tarikh_tamat ?? $j->tarikh;

        return (int) $j->user_id === $userId
            && ! $j->laporan
            && $tamat && Carbon::parse($tamat)->endOfDay()->isFuture();
    }

    /** Pegawai layak bertugas bagi setiap bahagian (kecuali diri sendiri) */
    private function calonPengganti($bahagianIds): array
    {
        if ($bahagianIds->isEmpty()) {
            return [];
        }

        return Pegawai::aktif()->layak()
            ->whereIn('bahagian_id', $bahagianIds->values())
            ->where('nokp', '!=', (string) Auth::user()->no_ic)
            ->orderBy('name')
            ->get(['nokp', 'name', 'jawatan', 'gred', 'gred_no', 'kategori', 'aktif', 'bahagian_id'])
            ->filter(fn (Pegawai $p) => $p->layakBertugas())
            ->groupBy('bahagian_id')
            ->map(fn ($senarai) => $senarai->map(fn (Pegawai $p) => ['nokp' => $p->nokp, 'name' => $p->name, 'jawatan' => $p->jawatan])->values())
            ->all();
    }

}
