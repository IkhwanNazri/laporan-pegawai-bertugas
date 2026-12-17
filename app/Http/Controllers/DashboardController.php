<?php

namespace App\Http\Controllers;

use App\Models\Bahagian;
use App\Models\Jadual;
use App\Models\SuratLantikan;
use App\Models\User;
use App\Models\LaporanBertugas;
use App\Services\PapanPemuka;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $role = auth()->user()->role;

        $data = match ($role) {
            'admin' => ['ringkasanAdmin' => $this->ringkasanAdmin()],
            'pegawai_keselamatan_aras' => [
                'card' => $this->card(),
                'events' => $this->events(),
                'mainTask' => $this->mainTask(),
                'semuaJadual' => $this->semuaJadual(),
            ],
            'superadmin' => [
                'card' => $this->card(),
                'events' => $this->events(),
            ],
            'penolong_pegawai_keselamatan_jabatan' => $this->ppkj(),
            default => [
                // Hanya jadual di mana user ini pegawai bertugas atau pengganti
                'jaduals' => Jadual::with(['pegawai', 'bahagian', 'laporan'])
                    ->where(fn ($q) => $q->where('user_id', auth()->id())->orWhere('pegawai_ganti_id', auth()->id()))
                    ->orderBy('tarikh')->get(),
            ],
        };

        // Papan pemuka desktop (semua peranan); data lama di atas kekal untuk paparan mobile
        $data['papan'] = (new PapanPemuka(auth()->user()))->untukPeranan();
        $data['susunan'] = auth()->user()->susunan_papan;
        $data['kadSendiri'] = auth()->user()->bolehTetapan()
            ? auth()->user()->kadPapan()->oldest()->get(['id', 'tajuk', 'teks', 'ikon', 'warna', 'pautan'])
            : [];
        // Kad tersuai yang dipadam (soft delete): boleh dikembalikan dari senarai "Kad dipadam"
        $data['kadDipadam'] = auth()->user()->bolehTetapan()
            ? auth()->user()->kadPapan()->onlyTrashed()->latest('deleted_at')->get(['id', 'tajuk'])
            : [];

        return Inertia::render('Dashboard/Index', $data);
    }

    // Kad "Dalam Proses" & "Laporan"
    private function card(): array
    {
        return [
            'jadualDalamProses' => Jadual::skopPka()->with('pegawai')
                ->whereDoesntHave('laporan', fn ($q) => $q->where('status_pengesahan', 'selesai'))
                ->latest('tarikh')->take(2)->get(),
            'laporanDalamProses' => LaporanBertugas::skopPka()->with('jadual.pegawai')
                ->where('status_pengesahan', 'dalam_proses')
                ->latest()->take(2)->get(),
        ];
    }

    // Event untuk FullCalendar
    private function events()
    {
        return Jadual::skopPka()->with(['pegawai', 'bahagian'])->orderBy('tarikh')->get()->map(fn ($j) => [
            'id' => $j->id,
            'title' => $j->pegawai->name ?? 'Tiada Pegawai',
            'start' => $j->tarikh,
            'color' => strtolower($j->jenis ?? '') === 'mingguan' ? '#10b981' : '#3b82f6',
            'extendedProps' => [
                'pegawai' => $j->pegawai->name ?? 'Tiada Pegawai',
                'bahagian' => $j->bahagian->kod_bahagian ?? '-',
                'aras' => $j->aras ?? '-',
                'jenis' => ucfirst($j->jenis ?? 'Harian'),
                'telefon' => $j->no_telefon ?? '-',
            ],
        ])->values();
    }

    // Main Task PKA: jadual + peratus senarai semak yang bertanda '/'
    private function mainTask()
    {
        $jaduals = Jadual::skopPka()->with(['pegawai', 'bahagian', 'laporan'])->orderBy('tarikh')->paginate(5);

        $jaduals->getCollection()->transform(function ($jadual) {
            $status = collect($jadual->laporan?->senarai_semak['status'] ?? [])->flatten();
            $jadual->progress = $status->count()
                ? (int) round($status->filter(fn ($s) => $s === '/')->count() / $status->count() * 100)
                : 0;

            return $jadual;
        });

        return $jaduals;
    }

    private function semuaJadual()
    {
        return Jadual::skopPka()->with('pegawai')->withExists('laporan as ada_laporan')->orderBy('tarikh')->get();
    }

    /**
     * Simpan susunan kad papan pemuka (seret & lepas). null = set semula ke susunan asal.
     * Bentuk: { statistik: [...], utama: [...], sisi: [...] } — senarai kunci kad.
     */
    public function simpanSusunan(Request $request)
    {
        $data = $request->validate([
            'susunan' => 'nullable|array',
            'susunan.*' => 'array|max:60',
            'susunan.*.*' => 'string|max:60',
        ]);

        // arkib: kunci kad yang disorok dari papan pemuka (boleh dipulihkan)
        // padam: kunci kad terbina yang dibuang (kembali hanya bila susunan diset semula)
        $susunan = isset($data['susunan'])
            ? array_intersect_key($data['susunan'], array_flip(['statistik', 'utama', 'sisi', 'arkib', 'padam']))
            : null;

        User::tanpaAudit(fn () => $request->user()->update(['susunan_papan' => $susunan ?: null]));

        return response()->noContent();
    }

    /** Home Admin: status lantikan, aras bahagian & surat lantikan */
    private function ringkasanAdmin(): array
    {
        $lantikan = fn (string $role, string $jenis) => [
            'jumlah' => User::where('role', $role)->count(),
            'bahagian_ada' => User::where('role', $role)->whereNotNull('bahagian_id')->distinct()->count('bahagian_id'),
            'surat_belum' => User::where('role', $role)
                ->whereDoesntHave('suratLantikan', fn ($q) => $q->where('jenis', $jenis))->count(),
            'surat_menunggu' => SuratLantikan::where('jenis', $jenis)->whereNull('disahkan_pada')
                ->whereHas('user', fn ($q) => $q->where('role', $role))->count(),
            'surat_disahkan' => SuratLantikan::where('jenis', $jenis)->whereNotNull('disahkan_pada')
                ->whereHas('user', fn ($q) => $q->where('role', $role))->count(),
        ];

        return [
            'jumlahBahagian' => Bahagian::count(),
            'bahagianTiadaAras' => Bahagian::whereNull('aras')->count(),
            'pkaTiadaAras' => User::where('role', 'pegawai_keselamatan_aras')->where(fn ($q) => $q->whereNull('aras')->orWhereNull('sayap'))->count(),
            'pka' => $lantikan('pegawai_keselamatan_aras', 'pka'),
            'ppkj' => $lantikan('penolong_pegawai_keselamatan_jabatan', 'ppkj'),
            'aras' => $this->petaAras(),
            'pengesahanTerkini' => SuratLantikan::with('user:id,name')->whereNotNull('disahkan_pada')
                ->latest('disahkan_pada')->take(5)->get()
                ->map(fn (SuratLantikan $s) => [
                    'id' => $s->id,
                    'nama' => $s->user?->name,
                    'jenis' => strtoupper($s->jenis),
                    'pada' => $s->disahkan_pada->format('d/m/Y h:i A'),
                    'url' => route('surat-lantikan.muat-turun', [$s->id, 'pengesahan']),
                ]),
        ];
    }

    /** Setiap aras (atas ke bawah): bahagian di aras itu & PKA yang menjaganya */
    private function petaAras(): array
    {
        $bahagian = Bahagian::whereNotNull('aras')->orderBy('kod_bahagian')->get(['kod_bahagian', 'aras'])->groupBy('aras');
        $pka = User::where('role', 'pegawai_keselamatan_aras')->whereNotNull('aras')->orderBy('name')->get(['name', 'aras'])->groupBy('aras');

        return collect(JadualPkaController::ARAS)->reverse()->map(fn ($aras) => [
            'aras' => $aras,
            'bahagian' => ($bahagian[$aras] ?? collect())->pluck('kod_bahagian')->values(),
            'pka' => ($pka[$aras] ?? collect())->pluck('name')->values(),
        ])->values()->all();
    }

    private function ppkj(): array
    {
        $jaduals = Jadual::with(['pegawai', 'bahagian', 'laporan'])
            ->whereHas('laporan', fn ($q) => $q->dihantar())
            ->latest('updated_at')
            ->get();

        return [
            'recent' => $jaduals->filter(fn ($j) => $j->laporan?->status_pengesahan !== 'selesai')->take(5)->values(),
            'history' => $jaduals->filter(fn ($j) => $j->laporan?->status_pengesahan === 'selesai')->take(5)->values(),
        ];
    }
}
