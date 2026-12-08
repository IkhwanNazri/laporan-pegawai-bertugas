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

    public function index()
    {
        $users = User::with('bahagian')->orderBy('created_at', 'desc')->paginate(10);
        return Inertia::render('Admin/Pengguna/Index', ['users' => $users]);
    }


    public function create()
    {
        $bahagians = Bahagian::all();
        return Inertia::render('Admin/Pengguna/Create', ['bahagians' => $bahagians]);
    }


    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'no_ic' => 'required|string|unique:users,no_ic',
            'password' => 'required|string|min:3',
            'role' => 'required|in:superadmin,admin,pegawai_keselamatan_aras,pegawai_bertugas,penolong_pegawai_keselamatan_jabatan',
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

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna baru berjaya ditambah.');
    }


    /**
     * Sandaran bagi pegawai tanpa e-mel: jana kata laluan sementara (dipapar sekali sahaja).
     * Pengguna wajib menukarnya selepas log masuk.
     */
    public function resetKataLaluan(User $pengguna)
    {
        abort_if($pengguna->id === auth()->id(), 403, 'Tukar kata laluan sendiri melalui halaman Profil.');

        $sementara = Str::password(10, symbols: false);
        User::tanpaAudit(fn () => $pengguna->tetapkanKataLaluan($sementara, sementara: true));
        LogAudit::rekod('reset_kata_laluan', 'pengguna', "Kata laluan sementara dijana untuk {$pengguna->name}.", $pengguna);

        return back()->with('success',
            "Kata laluan sementara untuk {$pengguna->name}: {$sementara} — serahkan sendiri kepada pegawai. Kata laluan ini hanya dipaparkan sekali dan wajib ditukar selepas log masuk.");
    }

    public function destroy(string$id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berjaya dipadam.');
    }

}
