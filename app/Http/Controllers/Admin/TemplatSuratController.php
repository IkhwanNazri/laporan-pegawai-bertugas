<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\TemplatSurat;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * CMS templat surat lantikan PKA / PPKJ (Admin & Superadmin).
 * Templat aktif digunakan untuk menjana surat lantikan di halaman Lantikan.
 */
class TemplatSuratController extends Controller
{
    public function index(Request $request)
    {
        $jenis = in_array($request->input('jenis'), array_keys(LantikanController::JENIS), true) ? $request->input('jenis') : '';

        return Inertia::render('Admin/TemplatSurat/Index', [
            'tapis' => ['jenis' => $jenis],
            'templats' => TemplatSurat::with('pengemas:id,name')
                ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
                ->orderBy('jenis')->orderByDesc('aktif')->latest('updated_at')->get()
                ->map(fn (TemplatSurat $t) => [
                    'id' => $t->id,
                    'nama' => $t->nama,
                    'jenis' => $t->jenis,
                    'tajuk' => $t->tajuk,
                    'aktif' => $t->aktif,
                    'dikemas_kini' => $t->updated_at?->format('d/m/Y h:i A'),
                    'oleh' => $t->pengemas?->name,
                ]),
            'bilJenis' => TemplatSurat::selectRaw('jenis, count(*) as bil')->groupBy('jenis')->pluck('bil', 'jenis'),
        ]);
    }

    public function create(Request $request)
    {
        return $this->borang(new TemplatSurat([
            'jenis' => $request->input('jenis') === 'ppkj' ? 'ppkj' : 'pka',
            'no_rujukan' => 'KPN.BKP.PA.100-1/7/1 ( )',
            'tajuk' => 'Pelantikan Sebagai {peranan} ({singkatan})',
            'kandungan' => "Dengan hormatnya saya merujuk kepada perkara di atas.\n\nSukacita dimaklumkan bahawa tuan/puan dilantik sebagai {peranan} ({singkatan}) bagi {bahagian}, Kementerian Perpaduan Negara berkuat kuasa mulai {tarikh}.\n\nSehubungan dengan itu, tuan/puan adalah bertanggungjawab melaksanakan tugas-tugas sebagaimana yang ditetapkan dalam Garis Panduan Pelaksanaan Sistem Pegawai Bertugas Kementerian Perpaduan Negara (Pindaan 2024).\n\nTuan/puan dikehendaki menandatangani akuan penerimaan di bawah dan memuat naik semula surat ini melalui Sistem Pegawai Bertugas sebagai pengesahan.",
            'penandatangan_jawatan' => 'Pegawai Keselamatan Jabatan',
            'akuan_penerimaan' => true,
        ]));
    }

    public function store(Request $request)
    {
        $templat = TemplatSurat::create([...$this->sahkan($request), 'dikemas_kini_oleh' => auth()->id()]);
        if ($templat->aktif) {
            $this->jadikanSatuSatunyaAktif($templat);
        }
        LogAudit::rekod('cipta', 'templat_surat', "Templat surat \"{$templat->nama}\" dicipta.", $templat);

        return redirect()->route('admin.surat-lantikan.index')->with('success', 'Templat surat berjaya disimpan.');
    }

    public function edit(TemplatSurat $templat)
    {
        return $this->borang($templat);
    }

    public function update(Request $request, TemplatSurat $templat)
    {
        $templat->update([...$this->sahkan($request), 'dikemas_kini_oleh' => auth()->id()]);
        if ($templat->aktif) {
            $this->jadikanSatuSatunyaAktif($templat);
        }
        LogAudit::rekod('kemas_kini', 'templat_surat', "Templat surat \"{$templat->nama}\" dikemas kini.", $templat);

        return redirect()->route('admin.surat-lantikan.index')->with('success', 'Templat surat berjaya dikemas kini.');
    }

    public function destroy(TemplatSurat $templat)
    {
        $nama = $templat->nama;
        $templat->delete();
        LogAudit::rekod('padam', 'templat_surat', "Templat surat \"{$nama}\" dipadam.");

        return back()->with('success', "Templat \"{$nama}\" dipadam.");
    }

    /** Jadikan templat ini yang digunakan untuk jenis lantikannya */
    public function aktifkan(TemplatSurat $templat)
    {
        $templat->update(['aktif' => true]);
        $this->jadikanSatuSatunyaAktif($templat);
        LogAudit::rekod('kemas_kini', 'templat_surat', "Templat surat \"{$templat->nama}\" diaktifkan.", $templat);

        return back()->with('success', "\"{$templat->nama}\" kini templat aktif bagi lantikan " . strtoupper($templat->jenis) . '.');
    }

    /** Pratonton surat dengan data contoh (HTML, tab baharu) */
    public function pratonton(TemplatSurat $templat)
    {
        return view('surat.lantikan', ['surat' => $templat->isi(TemplatSurat::nilaiContoh($templat->jenis)), 'pdf' => false]);
    }

    private function borang(TemplatSurat $templat)
    {
        return Inertia::render('Admin/TemplatSurat/Form', [
            'templat' => $templat->only(['id', 'nama', 'jenis', 'no_rujukan', 'tajuk', 'kandungan', 'penandatangan_nama', 'penandatangan_jawatan', 'penandatangan_bahagian', 'akuan_penerimaan', 'aktif']),
            'pemegang' => TemplatSurat::PEMEGANG,
            'pemegangKhas' => TemplatSurat::PEMEGANG_KHAS,
            'contoh' => ['pka' => TemplatSurat::nilaiContoh('pka'), 'ppkj' => TemplatSurat::nilaiContoh('ppkj')],
            'jenisLantikan' => collect(LantikanController::JENIS)->map(fn ($j) => $j['singkatan'] . ' · ' . $j['nama']),
        ]);
    }

    private function sahkan(Request $request): array
    {
        return $request->validate([
            'nama' => 'required|string|max:120',
            'jenis' => 'required|in:' . implode(',', array_keys(LantikanController::JENIS)),
            'no_rujukan' => 'nullable|string|max:120',
            'tajuk' => 'required|string|max:200',
            'kandungan' => 'required|string|max:10000',
            'penandatangan_nama' => 'required|string|max:120',
            'penandatangan_jawatan' => 'required|string|max:120',
            'penandatangan_bahagian' => 'nullable|string|max:150',
            'akuan_penerimaan' => 'boolean',
            'aktif' => 'boolean',
        ], [
            'kandungan.required' => 'Sila isi kandungan surat.',
            'penandatangan_nama.required' => 'Sila isi nama penandatangan.',
        ]);
    }

    private function jadikanSatuSatunyaAktif(TemplatSurat $templat): void
    {
        TemplatSurat::where('jenis', $templat->jenis)->whereKeyNot($templat->id)->update(['aktif' => false]);
    }
}
