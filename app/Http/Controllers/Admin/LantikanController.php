<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JadualPkaController;
use App\Models\LogAudit;
use App\Models\Pegawai;
use App\Models\PengecualianBertugas;
use App\Models\SuratLantikan;
use App\Models\TemplatSurat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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
        'admin' => ['ppkj', 'pka'],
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
        // Lantikan PPKJ / PKA kini dalam Pengurusan
        return redirect()->route('pengurusan.index', ['seksyen' => 'lantikan', 'jenis' => $jenis]);
    }

    /** Props senarai lantikan bagi satu jenis (ppkj | pka), dikongsi dengan seksyen Lantikan dalam Pengurusan */
    public function propsIndex(string $jenis): array
    {
        $this->pastikanDibenarkan($jenis);
        $config = self::JENIS[$jenis];
        $pegawais = $this->pegawaiAktif();

        // Surat lantikan pemegang lantikan jenis ini, ikut user_id
        $surat = SuratLantikan::where('jenis', $jenis)->get()->keyBy('user_id')->map->ringkasan();
        $denganSurat = fn (Collection $bahagians) => $bahagians->map(function (array $b) use ($surat) {
            $b['pegawai'] = collect($b['pegawai'])->map(fn ($p) => [...$p, 'surat' => $surat[$p['user_id']] ?? null])->values();

            return $b;
        });

        return [
            'jenis' => ['kod' => $jenis, ...$config],
            'bahagians' => $denganSurat($this->kumpulIkutBahagian($pegawais)),
            'akaunTest' => $this->akaunTest($pegawais)->map(fn ($p) => [...$p, 'surat' => $surat[$p['user_id']] ?? null])->values(),
            'senaraiAras' => JadualPkaController::ARAS,
            'templatAktif' => TemplatSurat::aktifUntuk($jenis)?->only(['id', 'nama']),
        ];
    }

    /**
     * Akaun dalam jadual users yang tiada dalam pegawai aktif (akaun test / dummy),
     * dipapar dalam tab TEST supaya boleh dilantik untuk ujian.
     */
    private function akaunTest(Collection $pegawais): Collection
    {
        return User::whereNotIn('no_ic', $pegawais->pluck('nokp'))
            ->whereNotIn('role', array_keys(self::DIBENARKAN))
            ->orderBy('name')
            ->get(['id', 'name', 'no_ic', 'role', 'aras', 'sayap'])
            ->map(fn (User $u) => [
                'nokp' => $u->no_ic,
                'name' => $u->name,
                'jawatan' => 'Akaun test',
                'gred' => null,
                'user_id' => $u->id,
                'role' => $u->role,
                'aras' => $u->aras,
                'sayap' => $u->sayap,
                'kecuali_gred' => false,
                'dikecualikan' => false,
            ]);
    }

    /** Lantik akaun test (tiada dalam jadual pegawais): tukar role sahaja */
    private function lantikAkaunTest(string $nokp, array $config, ?string $aras, ?string $sayap)
    {
        $user = User::where('no_ic', $nokp)
            ->whereNotIn('no_ic', Pegawai::where('aktif', true)->pluck('nokp'))
            ->firstOrFail();

        if (! in_array($user->role, [self::PEGAWAI_BERTUGAS, $config['role']], true)) {
            return back()->with('error', e($user->name).' memegang peranan lain. Gugurkan dahulu.');
        }

        $roleLama = $user->role;
        User::tanpaAudit(fn () => $user->update(['role' => $config['role'], ...$this->atributAras($aras, $sayap)]));
        LogAudit::rekod('lantik', 'lantikan', "{$user->name} (akaun test) dilantik sebagai {$config['singkatan']}{$this->teksAras($aras, $sayap)}.", $user,
            nilaiLama: ['role' => $roleLama], nilaiBaru: ['role' => $config['role'], 'aras' => $aras, 'sayap' => $sayap]);

        return back()->with('success', "{$user->name} dilantik sebagai {$config['singkatan']}{$this->teksAras($aras, $sayap)}.");
    }

    /**
     * Akaun dicipta automatik jika pegawai belum pernah log masuk.
     * Superadmin dan pemegang lantikan lain dilangkau (perlu digugurkan dahulu).
     */
    public function store(Request $request, string $jenis)
    {
        $this->pastikanDibenarkan($jenis);
        $config = self::JENIS[$jenis];
        $data = $request->validate([
            'nokp' => 'required|string|max:20',
            // PKA: wajib pilih aras yang dijaga
            'aras' => [$jenis === 'pka' ? 'required' : 'nullable', 'in:' . implode(',', JadualPkaController::ARAS)],
            'sayap' => [$jenis === 'pka' ? 'required' : 'nullable', 'in:kiri,kanan'],
        ], ['aras.required' => 'Sila pilih aras untuk PKA ini.', 'sayap.required' => 'Sila pilih sayap (kiri atau kanan) untuk PKA ini.']);
        $aras = $jenis === 'pka' ? $data['aras'] : null;
        $sayap = $jenis === 'pka' ? $data['sayap'] : null;

        $pegawai = Pegawai::where('nokp', $data['nokp'])->where('aktif', true)->first();
        if (! $pegawai) {
            return $this->lantikAkaunTest($data['nokp'], $config, $aras, $sayap);
        }
        $user = User::where('no_ic', $pegawai->nokp)->first();

        if ($user && ! in_array($user->role, [self::PEGAWAI_BERTUGAS, $config['role']], true)) {
            return back()->with('error', e($pegawai->name).' memegang peranan lain. Gugurkan dahulu.');
        }

        $roleLama = $user?->role;
        $dilantik = User::tanpaAudit(function () use ($pegawai, $user, $config, $aras, $sayap) {
            $u = $this->lantik($pegawai, $user, $config['role']);
            if ($aras) {
                $u->update($this->atributAras($aras, $sayap));
            }

            return $u;
        });
        LogAudit::rekod('lantik', 'lantikan', "{$pegawai->name} dilantik sebagai {$config['singkatan']}{$this->teksAras($aras, $sayap)}.", $dilantik,
            nilaiLama: ['role' => $roleLama], nilaiBaru: ['role' => $config['role'], 'aras' => $aras, 'sayap' => $sayap]);

        return back()->with('success', "{$pegawai->name} dilantik sebagai {$config['singkatan']}{$this->teksAras($aras, $sayap)}.");
    }

    private function atributAras(?string $aras, ?string $sayap = null): array
    {
        return $aras ? ['aras' => $aras, 'sayap' => $sayap] : [];
    }

    private function teksAras(?string $aras, ?string $sayap = null): string
    {
        if (! $aras) {
            return '';
        }

        return $sayap ? " (Aras {$aras}, sayap {$sayap})" : " (Aras {$aras})";
    }

    /**
     * Gugurkan lantikan: kembali jadi Pegawai Bertugas.
     */
    public function destroy(string $jenis, User $user)
    {
        $this->pastikanDibenarkan($jenis);
        abort_unless($user->role === self::JENIS[$jenis]['role'], 404);

        User::tanpaAudit(fn () => $user->update(['role' => self::PEGAWAI_BERTUGAS, 'aras' => null, 'sayap' => null]));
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

        $users = User::whereIn('no_ic', $pegawais->pluck('nokp'))->get(['id', 'no_ic', 'role', 'aras', 'sayap'])->keyBy('no_ic');

        return $pegawais->each(function ($p) use ($users) {
            $p->user_id = $users[$p->nokp]->id ?? null;
            $p->role = $users[$p->nokp]->role ?? null;
            $p->aras = $users[$p->nokp]->aras ?? null;
            $p->sayap = $users[$p->nokp]->sayap ?? null;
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
                    ...$p->only('nokp', 'name', 'jawatan', 'gred', 'kategori', 'user_id', 'role', 'aras', 'sayap'),
                    'kecuali_gred' => $p->dikecualikanIkutGred(),
                    'dikecualikan' => PengecualianBertugas::adakah((string) $p->nokp),
                ])->values(),
            ])
            ->sortBy('nama')
            ->values();
    }
}
