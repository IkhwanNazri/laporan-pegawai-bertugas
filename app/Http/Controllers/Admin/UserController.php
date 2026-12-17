<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Bahagian;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Http\Controllers\Controller;

class UserController extends Controller
{

    /** Peranan yang boleh ditukar antara satu sama lain melalui dropdown dalam senarai */
    public const PERANAN_BOLEH_TUKAR = ['pegawai_keselamatan_aras', 'pegawai_bertugas'];

    public const SUSUNAN = [
        'terbaru' => ['created_at', 'desc'],
        'lama' => ['created_at', 'asc'],
        'nama' => ['name', 'asc'],
        'nama_za' => ['name', 'desc'],
    ];

    public function index(Request $request)
    {
        // Senarai pengguna kini ialah seksyen Pengguna dalam Pengurusan
        return redirect()->route('pengurusan.index', array_merge($request->query(), ['seksyen' => 'pengguna']));
    }

    /** Props senarai pengguna (tapis peranan, carian & susunan), dikongsi dengan seksyen Pengguna dalam Pengurusan */
    public static function propsSenarai(Request $request): array
    {
        $tapis = [
            'cari' => trim((string) $request->input('cari')),
            'peranan' => (string) $request->input('peranan'),
            'susun' => array_key_exists($request->input('susun'), self::SUSUNAN) ? $request->input('susun') : 'terbaru',
        ];
        [$lajur, $arah] = self::SUSUNAN[$tapis['susun']];

        $users = User::with('bahagian')
            ->when($tapis['cari'], fn ($q, $cari) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$cari}%")
                ->orWhere('no_ic', 'like', "%{$cari}%")))
            ->when($tapis['peranan'], fn ($q, $peranan) => $q->where('role', $peranan))
            ->orderBy($lajur, $arah)
            ->paginate(10)
            ->withQueryString();

        return [
            'users' => $users,
            'tapis' => $tapis,
            'bilPeranan' => User::selectRaw('role, count(*) as bil')->groupBy('role')->pluck('bil', 'role'),
        ];
    }

    /**
     * Tukar peranan PKA <-> Pegawai Bertugas terus dari senarai pengguna.
     * Peranan lain (Superadmin, Admin, PPKJ) tidak boleh ditukar di sini.
     */
    public function tukarPeranan(Request $request, User $pengguna)
    {
        abort_unless(in_array($pengguna->role, self::PERANAN_BOLEH_TUKAR, true), 403, 'Peranan pengguna ini tidak boleh ditukar di sini.');
        $data = $request->validate(['role' => 'required|in:' . implode(',', self::PERANAN_BOLEH_TUKAR)]);

        if ($data['role'] === $pengguna->role) {
            return back();
        }

        $roleLama = $pengguna->role;
        $baru = ['role' => $data['role']];
        if ($data['role'] === 'pegawai_bertugas') {
            $baru['aras'] = null; // aras dan sayap hanya untuk PKA
            $baru['sayap'] = null;
        }

        User::tanpaAudit(fn () => $pengguna->update($baru));
        LogAudit::rekod('tukar_peranan', 'pengguna', "Peranan {$pengguna->name} ditukar.", $pengguna,
            nilaiLama: ['role' => $roleLama], nilaiBaru: ['role' => $data['role']]);

        $label = $data['role'] === 'pegawai_bertugas' ? 'Pegawai Bertugas' : 'Pegawai Keselamatan Aras (PKA)';

        return back()->with('success', "{$pengguna->name} kini {$label}.");
    }

    /** Admin tidak boleh mengurus akaun Superadmin */
    private function pastikanBolehUrus(User $pengguna): void
    {
        abort_if(auth()->user()->role !== 'superadmin' && $pengguna->role === 'superadmin', 403, 'Hanya Superadmin boleh mengurus akaun Superadmin.');
    }

    /** Peranan yang boleh diberi semasa tambah pengguna (Admin tidak boleh cipta Superadmin) */
    public static function perananDibenarkan(): array
    {
        $semua = ['superadmin', 'admin', 'pegawai_keselamatan_aras', 'pegawai_bertugas', 'penolong_pegawai_keselamatan_jabatan'];

        return auth()->user()->role === 'superadmin' ? $semua : array_values(array_diff($semua, ['superadmin']));
    }


    public function create()
    {
        $bahagians = Bahagian::all();
        return Inertia::render('Admin/Pengguna/Create', ['bahagians' => $bahagians, 'perananDibenarkan' => self::perananDibenarkan()]);
    }


    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'no_ic' => 'required|string|unique:users,no_ic',
            'password' => 'required|string|min:3',
            'role' => 'required|in:' . implode(',', self::perananDibenarkan()),
            'bahagian_id' => 'required|exists:bahagians,id',
        ]);

        // Kata laluan diberi oleh Superadmin = sementara: pengguna wajib tukar selepas log masuk
        User::create([
            'name' => $request->name,
            'no_ic' => $request->no_ic,
            'password' => $request->password,
            'role' => $request->role,
            'bahagian_id' => $request->bahagian_id,
            'diaktifkan_pada' => now(),
            'kata_laluan_ditukar_pada' => now(),
            'wajib_tukar_kata_laluan' => true,
        ]);

        return redirect()->to($this->urlSenarai())->with('success', 'Pengguna baru berjaya ditambah.');
    }


    /**
     * Sandaran bagi pegawai tanpa e-mel: jana kata laluan sementara (dipapar sekali sahaja).
     * Pengguna wajib menukarnya selepas log masuk.
     */
    public function resetKataLaluan(User $pengguna)
    {
        abort_if($pengguna->id === auth()->id(), 403, 'Tukar kata laluan sendiri melalui halaman Profil.');
        $this->pastikanBolehUrus($pengguna);

        $sementara = Str::password(10, symbols: false);
        User::tanpaAudit(fn () => $pengguna->tetapkanKataLaluan($sementara, sementara: true));
        LogAudit::rekod('reset_kata_laluan', 'pengguna', "Kata laluan sementara dijana untuk {$pengguna->name}.", $pengguna);

        return back()->with('success',
            "Kata laluan sementara untuk {$pengguna->name}: {$sementara} — serahkan sendiri kepada pegawai. Kata laluan ini hanya dipaparkan sekali dan wajib ditukar selepas log masuk.");
    }

    public function destroy(string$id)
    {
        $user = User::findOrFail($id);
        abort_if($user->id === auth()->id(), 403, 'Anda tidak boleh memadam akaun sendiri.');
        $this->pastikanBolehUrus($user);
        $user->delete();

        return redirect()->to($this->urlSenarai())->with('success', 'Pengguna berjaya dipadam.');
    }

    /** Selepas tambah / padam, kembali ke seksyen Pengguna dalam Pengurusan */
    private function urlSenarai(): string
    {
        return route('pengurusan.index', ['seksyen' => 'pengguna']);
    }

}
