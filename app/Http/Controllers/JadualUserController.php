<?php

namespace App\Http\Controllers;

use App\Models\Jadual;
// use App\Models\Bahagian;
// use App\Models\User;

// use Illuminate\Http\Request;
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
            ]);

        return Inertia::render('Jadual/User/Index', ['jaduals' => $jaduals, 'senarai' => $senarai]);
    }
    //   public function create()
    // {
    //     $bahagians = Bahagian::all();

    //     $pegawais = User::whereIn('role', ['pegawai_bertugas', 'pegawai_keselamatan_aras','penolong_pegawai_keselamatan_jabatan'])->get();

    //     return view('jadual.create', compact('bahagians', 'pegawais'));
    // }
}
