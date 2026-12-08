<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\Pegawai;
use App\Models\PengecualianBertugas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Lantik PPKJ / PKA ikut bahagian, dari senarai pegawai dalam jadual pegawais.
 * {jenis} dalam URL: ppkj | pka
 */
class LantikanController extends Controller
{
    public const JENIS = [
        'ppkj' => [
            'role' => 'penolong_pegawai_keselamatan_jabatan',
            'singkatan' => 'PPKJ',
            'nama' => 'Penolong Pegawai Keselamatan Jabatan',
            'jawatan_dicadangkan' => Pegawai::JAWATAN_SUB,
        ],
        'pka' => [
            'role' => 'pegawai_keselamatan_aras',
            'singkatan' => 'PKA',
            'nama' => 'Pegawai Keselamatan Aras',
            'jawatan_dicadangkan' => null,
        ],
    ];

    private const PEGAWAI_BERTUGAS = 'pegawai_bertugas';

    /** Lantikan yang dibenarkan bagi setiap peranan pentadbir */
    public const DIBENARKAN = [
        'superadmin' => ['ppkj', 'pka'],
        'admin' => ['pka'],
    ];

    private function pastikanDibenarkan(string $jenis): void
    {
        abort_unless(
            in_array($jenis, self::DIBENARKAN[auth()->user()->role] ?? [], true),
            403,
            'Anda hanya dibenarkan melantik ' . implode(' / ', array_map('strtoupper', self::DIBENARKAN[auth()->user()->role] ?? [])) . '.'
        );
    }

    public function index(string $jenis)
    {
        $this->pastikanDibenarkan($jenis);
        $config = self::JENIS[$jenis];
        $pegawais = $this->pegawaiAktif();

        return Inertia::render('Admin/Lantikan/Index', [
            'jenis' => ['kod' => $jenis, ...$config],
            'bahagians' => $this->kumpulIkutBahagian($pegawais),
            'luarPersonel' => $this->dilantikLuarPersonel($config['role'], $pegawais),
        ]);
    }

    /**
     * Akaun dicipta automatik jika pegawai belum pernah log masuk.
     * Superadmin dan pemegang lantikan lain dilangkau (perlu digugurkan dahulu).
     */
    public function store(Request $request, string $jenis)
    {
        $this->pastikanDibenarkan($jenis);
        $config = self::JENIS[$jenis];
        $data = $request->validate(['nokp' => 'required|string|max:20']);

        $pegawai = Pegawai::where('nokp', $data['nokp'])->where('aktif', true)->firstOrFail();
        $user = User::where('no_ic', $pegawai->nokp)->first();

        if ($user && ! in_array($user->role, [self::PEGAWAI_BERTUGAS, $config['role']], true)) {
            return back()->with('error', e($pegawai->name).' memegang peranan lain. Gugurkan dahulu.');
        }

        $roleLama = $user?->role;
        $dilantik = User::tanpaAudit(fn () => $this->lantik($pegawai, $user, $config['role']));
        LogAudit::rekod('lantik', 'lantikan', "{$pegawai->name} dilantik sebagai {$config['singkatan']}.", $dilantik,
            nilaiLama: ['role' => $roleLama], nilaiBaru: ['role' => $config['role']]);

        return back()->with('success', "{$pegawai->name} dilantik sebagai {$config['singkatan']}.");
    }

    /**
     * Gugurkan lantikan: kembali jadi Pegawai Bertugas.
     */
    public function destroy(string $jenis, User $user)
    {
        $this->pastikanDibenarkan($jenis);
        abort_unless($user->role === self::JENIS[$jenis]['role'], 404);

        User::tanpaAudit(fn () => $user->update(['role' => self::PEGAWAI_BERTUGAS]));
        LogAudit::rekod('gugur_lantikan', 'lantikan', "{$user->name} digugurkan sebagai " . self::JENIS[$jenis]['singkatan'] . '.', $user,
            nilaiLama: ['role' => self::JENIS[$jenis]['role']], nilaiBaru: ['role' => self::PEGAWAI_BERTUGAS]);

        return back()->with('success', "{$user->name} tidak lagi ".self::JENIS[$jenis]['singkatan'].'.');
    }

    /**
     * Kecualikan pegawai daripada jadual & laporan (tidak muncul dalam borang).
     */
    public function kecualikan(Request $request)
    {
        $data = $request->validate(['nokp' => 'required|string|max:20']);
        $pegawai = Pegawai::where('nokp', $data['nokp'])->firstOrFail();

        PengecualianBertugas::updateOrCreate(
            ['nokp' => $pegawai->nokp],
            ['nama' => $pegawai->name, 'dikecualikan_oleh' => auth()->id()],
        );

        return back()->with('success', "{$pegawai->name} dikecualikan daripada jadual dan laporan Pegawai Bertugas.");
    }

    public function batalKecuali(string $nokp)
    {
        $rekod = PengecualianBertugas::where('nokp', $nokp)->firstOrFail();
        $rekod->delete();

        return back()->with('success', "{$rekod->nama} boleh dijadualkan semula.");
    }

    private function lantik(Pegawai $pegawai, ?User $user, string $role): User
    {
        if ($user) {
            $user->update([
                'role' => $role,
                'bahagian_id' => $user->bahagian_id ?: $pegawai->bahagianSistem()?->id,
            ]);

            return $user;
        }

        return User::create([
            'name' => $pegawai->name,
            'no_ic' => $pegawai->nokp,
            'password' => Str::random(40),
            'role' => $role,
            'bahagian_id' => $pegawai->bahagianSistem()?->id,
        ]);
    }

    /**
     * Semua pegawai aktif berserta bahagian sistem dan akaun sistem (jika ada).
     */
    private function pegawaiAktif(): Collection
    {
        $pegawais = Pegawai::query()
            ->leftJoin('bahagians as b', 'b.id', '=', 'pegawais.bahagian_id')
            ->where('pegawais.aktif', true)
            ->orderBy('pegawais.name')
            ->get([
                'pegawais.nokp', 'pegawais.name', 'pegawais.jawatan', 'pegawais.gred', 'pegawais.kategori',
                'b.id as bahagian_id', 'b.kod_bahagian as singkatan', 'b.nama_bahagian',
            ]);

        $users = User::whereIn('no_ic', $pegawais->pluck('nokp'))->get(['id', 'no_ic', 'role'])->keyBy('no_ic');

        return $pegawais->each(function ($p) use ($users) {
            $p->user_id = $users[$p->nokp]->id ?? null;
            $p->role = $users[$p->nokp]->role ?? null;
        });
    }

    private function kumpulIkutBahagian(Collection $pegawais): Collection
    {
        return $pegawais
            ->groupBy('bahagian_id')
            ->map(fn (Collection $ahli) => [
                'id' => $ahli->first()->bahagian_id,
                'singkatan' => $ahli->first()->singkatan ?: '-',
                'nama' => $ahli->first()->nama_bahagian ?: 'Tiada Bahagian',
                'pegawai' => $ahli->map(fn ($p) => [
                    ...$p->only('nokp', 'name', 'jawatan', 'gred', 'kategori', 'user_id', 'role'),
                    'kecuali_gred' => $p->dikecualikanIkutGred(),
                    'dikecualikan' => PengecualianBertugas::adakah((string) $p->nokp),
                ])->values(),
            ])
            ->sortBy('nama')
            ->values();
    }

    /**
     * Pemegang lantikan yang tiada / tidak aktif dalam personel, supaya masih boleh digugurkan.
     */
    private function dilantikLuarPersonel(string $role, Collection $pegawais): Collection
    {
        return User::where('role', $role)
            ->whereNotIn('no_ic', $pegawais->pluck('nokp'))
            ->orderBy('name')
            ->get(['id', 'name', 'no_ic']);
    }
}
