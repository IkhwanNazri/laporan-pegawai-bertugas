<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Personel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Lantik PPKJ / PKA ikut bahagian, dari senarai pegawai dalam DB personel.
 * {jenis} dalam URL: ppkj | pka
 */
class LantikanController extends Controller
{
    public const JENIS = [
        'ppkj' => [
            'role' => 'penolong_pegawai_keselamatan_jabatan',
            'singkatan' => 'PPKJ',
            'nama' => 'Penolong Pegawai Keselamatan Jabatan',
            'jawatan_dicadangkan' => Personel::JAWATAN_PPKJ,
        ],
        'pka' => [
            'role' => 'pegawai_keselamatan_aras',
            'singkatan' => 'PKA',
            'nama' => 'Pegawai Keselamatan Aras',
            'jawatan_dicadangkan' => null,
        ],
    ];

    private const PEGAWAI_BERTUGAS = 'pegawai_bertugas';

    public function index(string $jenis)
    {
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
        $config = self::JENIS[$jenis];
        $data = $request->validate(['nokp' => 'required|string|max:20']);

        $pegawai = Personel::where('nokp', $data['nokp'])->where('stat_pegawai', 1)->firstOrFail();
        $user = User::where('no_ic', $pegawai->nokp)->first();

        if ($user && ! in_array($user->role, [self::PEGAWAI_BERTUGAS, $config['role']], true)) {
            return back()->with('error', e($pegawai->name).' memegang peranan lain. Gugurkan dahulu.');
        }

        $this->lantik($pegawai, $user, $config['role']);

        return back()->with('success', "{$pegawai->name} dilantik sebagai {$config['singkatan']}.");
    }

    /**
     * Gugurkan lantikan: kembali jadi Pegawai Bertugas.
     */
    public function destroy(string $jenis, User $user)
    {
        abort_unless($user->role === self::JENIS[$jenis]['role'], 404);

        $user->update(['role' => self::PEGAWAI_BERTUGAS]);

        return back()->with('success', "{$user->name} tidak lagi ".self::JENIS[$jenis]['singkatan'].'.');
    }

    private function lantik(Personel $pegawai, ?User $user, string $role): void
    {
        if ($user) {
            $user->update([
                'role' => $role,
                'bahagian_id' => $user->bahagian_id ?: $pegawai->bahagianSistem()?->id,
            ]);

            return;
        }

        User::create([
            'name' => $pegawai->name,
            'no_ic' => $pegawai->nokp,
            'password' => Str::random(40),
            'role' => $role,
            'bahagian_id' => $pegawai->bahagianSistem()?->id,
        ]);
    }

    /**
     * Semua pegawai aktif berserta bahagian (personel) dan akaun sistem (jika ada).
     */
    private function pegawaiAktif(): Collection
    {
        $pegawais = Personel::query()
            ->leftJoin('bahagian as b', 'b.id', '=', 'pegawais.bahagian_id')
            ->where('pegawais.stat_pegawai', 1)
            ->orderBy('pegawais.name')
            ->get([
                'pegawais.nokp', 'pegawais.name', 'pegawais.jawatan', 'pegawais.gred',
                'b.id as bahagian_id', 'b.singkatan', 'b.bahagian as nama_bahagian', 'b.susunan_bahagian',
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
                'susunan' => $ahli->first()->susunan_bahagian,
                'pegawai' => $ahli->map->only('nokp', 'name', 'jawatan', 'gred', 'user_id', 'role')->values(),
            ])
            ->sortBy([['susunan', 'asc'], ['nama', 'asc']])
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
