<?php

namespace App\Http\Controllers\Admin;

use App\Models\Bahagian;
use App\Http\Controllers\Controller;
use App\Http\Controllers\JadualPkaController;
use Illuminate\Http\Request;

class BahagianController extends Controller
{

    public function index(Request $request)
    {
        // Senarai bahagian kini dalam Pengurusan
        return redirect()->route('pengurusan.index', array_merge($request->query(), ['seksyen' => 'bahagian']));
    }

    /** Props senarai bahagian (carian & tapis aras), dikongsi dengan seksyen Bahagian dalam Pengurusan */
    public static function propsSenarai(Request $request): array
    {
        $tapis = [
            'cari' => trim((string) $request->input('cari')),
            // '' = semua, 'tiada' = belum ditetapkan, atau nombor aras
            'aras' => (string) $request->input('aras'),
        ];

        $bahagians = Bahagian::query()
            ->when($tapis['cari'], fn ($q, $cari) => $q->where(fn ($q) => $q
                ->where('kod_bahagian', 'like', "%{$cari}%")
                ->orWhere('nama_bahagian', 'like', "%{$cari}%")))
            ->when($tapis['aras'] === 'tiada', fn ($q) => $q->whereNull('aras'))
            ->when(in_array($tapis['aras'], JadualPkaController::ARAS, true), fn ($q) => $q->where('aras', $tapis['aras']))
            ->orderBy('kod_bahagian')
            ->paginate(25)
            ->withQueryString();

        return [
            'bahagians' => $bahagians,
            'tapis' => $tapis,
            'senaraiAras' => JadualPkaController::ARAS,
            'bilAras' => Bahagian::selectRaw("coalesce(aras, 'tiada') as aras, count(*) as bil")->groupBy('aras')->pluck('bil', 'aras'),
        ];
    }

    /** Tetapkan aras bahagian (PKA aras itu akan nampak bahagian ini) */
    public function update(Request $request, Bahagian $bahagian)
    {
        $data = $request->validate([
            'aras' => 'nullable|in:' . implode(',', JadualPkaController::ARAS),
        ]);

        $bahagian->update(['aras' => $data['aras'] ?: null]);

        return back()->with('success', $bahagian->kod_bahagian . ($bahagian->aras ? " kini di Aras {$bahagian->aras}." : ' tiada aras.'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'kod_bahagian' => 'required|string|unique:bahagians,kod_bahagian|max:50',
            'nama_bahagian' => 'required|string|max:255',
            'aras' => 'nullable|in:' . implode(',', JadualPkaController::ARAS),
        ]);

        Bahagian::create([
            'kod_bahagian' => strtoupper($request->kod_bahagian),
            'nama_bahagian' => $request->nama_bahagian,
            'aras' => $request->aras ?: null,
        ]);

        return redirect()->route('pengurusan.index', ['seksyen' => 'bahagian'])
            ->with('success', 'Bahagian baru berjaya ditambah.');
    }

    public function destroy(string $id)
    {
        $bahagian = Bahagian::findOrFail($id);
        $bahagian->delete();

        return redirect()->route('pengurusan.index', ['seksyen' => 'bahagian'])
            ->with('success', 'Bahagian berjaya dipadam.');
    }
}
