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
    public function index()
    {
        // Ambil ID pengguna yang sedang log masuk
        $userId = Auth::id();

        // Hanya paparkan jadual di mana pegawai ini terlibat (sebagai pegawai atau pengganti)
        $jaduals = Jadual::with(['bahagian', 'pegawai', 'pegawaiGanti','laporan'])
            ->where('user_id', $userId)
            ->orWhere('pegawai_ganti_id', $userId)
            ->orderBy('tarikh', 'desc')
            ->paginate(10);

        // Versi mobile: semua jadual (bilangan kecil bagi seorang pegawai) untuk kalendar & senarai
        $senarai = Jadual::with(['bahagian', 'pegawai', 'pegawaiGanti', 'laporan'])
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhere('pegawai_ganti_id', $userId))
            ->orderBy('tarikh')
            ->get()
            ->map(fn (Jadual $j) => [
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
        });

        return Inertia::render('Jadual/User/Index', [
            'jaduals' => $jaduals,
            'senarai' => $senarai,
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
