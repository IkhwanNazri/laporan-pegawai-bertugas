<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\BahagianController;
use App\Http\Controllers\Admin\LantikanController;
use App\Http\Controllers\Admin\TemplatSuratController;
use App\Http\Controllers\Admin\UserController;
use App\Models\Bahagian;
use App\Models\TemplatSurat;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Pengurusan (Admin sahaja): Bahagian, Pengguna, Lantikan PPKJ/PKA dan Surat Lantikan.
 * Setiap seksyen guna controller asal; controller ini hanya mengumpul props ikut seksyen yang dipilih.
 */
class PengurusanController extends Controller
{
    public const SEKSYEN = ['bahagian', 'pengguna', 'lantikan', 'surat'];

    public function index(Request $request)
    {
        $seksyen = in_array($request->query('seksyen'), self::SEKSYEN, true)
            ? $request->query('seksyen')
            : null; // tiada seksyen = papar menu kad sahaja

        return Inertia::render('Pengurusan/Index', [
            'seksyen' => $seksyen,
            'ringkasan' => $this->ringkasan(),
            // Hanya seksyen yang dipilih dimuatkan, supaya halaman tidak berat
            'jenis' => $seksyen === 'lantikan' ? $this->jenisLantikan($request) : null,
            'isi' => $this->dataSeksyen($seksyen, $request),
        ]);
    }

    /** Bilangan ringkas untuk setiap kad seksyen */
    private function ringkasan(): array
    {
        $bilAras = Bahagian::selectRaw("coalesce(aras, 'tiada') as aras, count(*) as bil")
            ->groupBy('aras')
            ->pluck('bil', 'aras');

        return [
            'bahagian' => [
                'jumlah' => (int) $bilAras->sum(),
                'belumAras' => (int) ($bilAras['tiada'] ?? 0),
            ],
            'pengguna' => ['jumlah' => User::count()],
            'lantikan' => [
                'ppkj' => User::where('role', LantikanController::JENIS['ppkj']['role'])->count(),
                'pka' => User::where('role', LantikanController::JENIS['pka']['role'])->count(),
            ],
            'surat' => ['templat' => TemplatSurat::where('aktif', true)->count()],
        ];
    }

    private function dataSeksyen(?string $seksyen, Request $request): array|object
    {
        return match ($seksyen) {
            null => (object) [],
            'bahagian' => BahagianController::propsSenarai($request),
            'pengguna' => UserController::propsSenarai($request),
            // Tanpa jenis = papar pilihan PPKJ / PKA sahaja
            'lantikan' => $this->jenisLantikan($request)
                ? app(LantikanController::class)->propsIndex($this->jenisLantikan($request))
                : (object) [],
            'surat' => app(TemplatSuratController::class)->propsSenarai($request),
        };
    }

    private function jenisLantikan(Request $request): ?string
    {
        return in_array($request->query('jenis'), array_keys(LantikanController::JENIS), true)
            ? $request->query('jenis')
            : null;
    }
}
