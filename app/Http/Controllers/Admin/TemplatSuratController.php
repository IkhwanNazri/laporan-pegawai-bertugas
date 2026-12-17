<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahagian;
use App\Models\LogAudit;
use App\Models\SuratLantikan;
use App\Models\TemplatSurat;
use App\Models\User;
use App\Notifications\UserInboxNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

/**
 * CMS templat surat lantikan PKA / PPKJ.
 *
 * Admin & Superadmin (/admin/surat-lantikan): semua templat; templat umum; isi nombor fail rujukan.
 * PPKJ (/ppkj/templat-surat): templat surat PKA bagi bahagian sendiri sahaja (Demo SPB 9/12/2026
 * perkara 2a). Nombor fail rujukan dikunci untuk PPKJ dan diisi oleh Admin sebelum templat digunakan.
 */
class TemplatSuratController extends Controller
{
    public function index(Request $request)
    {
        // Admin & Superadmin: senarai templat kini dalam Pengurusan. PPKJ kekal di halaman sendiri.
        if (! $this->ppkj()) {
            return redirect()->route('pengurusan.index', array_merge($request->query(), ['seksyen' => 'surat']));
        }

        return Inertia::render('Admin/TemplatSurat/Index', $this->propsSenarai($request));
    }

    /** Props senarai templat (Admin: semua; PPKJ: templat PKA bahagian sendiri), dikongsi dengan seksyen Surat Lantikan dalam Pengurusan */
    public function propsSenarai(Request $request): array
    {
        $ppkj = $this->ppkj();
        $jenis = $ppkj ? 'pka'
            : (in_array($request->input('jenis'), array_keys(LantikanController::JENIS), true) ? $request->input('jenis') : '');

        return [
            'asas' => $this->asas(),
            'ppkj' => $ppkj,
            'tapis' => ['jenis' => $jenis],
            'templats' => $this->skop()->with(['pengemas:id,name', 'pembuat:id,name', 'bahagian:id,kod_bahagian,nama_bahagian'])
                ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
                ->orderBy('jenis')->orderByRaw('bahagian_id is not null')->orderByDesc('aktif')->latest('updated_at')->get()
                ->map(fn (TemplatSurat $t) => [
                    'id' => $t->id,
                    'nama' => $t->nama,
                    'jenis' => $t->jenis,
                    'tajuk' => $t->tajuk,
                    'aktif' => $t->aktif,
                    'no_rujukan' => $t->no_rujukan,
                    'perlu_no_rujukan' => $t->perluNoRujukan(),
                    'bahagian' => $t->bahagian ? "{$t->bahagian->kod_bahagian} · {$t->bahagian->nama_bahagian}" : null,
                    'dibuat_oleh' => $t->pembuat?->name,
                    'dikemas_kini' => $t->updated_at?->format('d/m/Y h:i A'),
                    'oleh' => $t->pengemas?->name,
                ]),
            'bilJenis' => $this->skop()->selectRaw('jenis, count(*) as bil')->groupBy('jenis')->pluck('bil', 'jenis'),
            // Perkara 2c: PPKJ melihat senarai PKA yang telah dilantik bagi bahagiannya
            'pkaDilantik' => $ppkj ? $this->pkaDilantik() : null,
        ];
    }

    public function create(Request $request)
    {
        $ppkj = $this->ppkj();

        return $this->borang(new TemplatSurat([
            'jenis' => $ppkj || $request->input('jenis') !== 'ppkj' ? 'pka' : 'ppkj',
            // PPKJ: nombor fail rujukan diisi oleh Admin kemudian
            'no_rujukan' => $ppkj ? '' : 'KPN.BKP.PA.100-1/7/1 ( )',
            'tajuk' => 'Pelantikan Sebagai {peranan} ({singkatan})',
            'kandungan' => "Dengan hormatnya saya merujuk kepada perkara di atas.\n\nSukacita dimaklumkan bahawa tuan/puan dilantik sebagai {peranan} ({singkatan}) bagi {bahagian}, Kementerian Perpaduan Negara berkuat kuasa mulai {tarikh}.\n\nSehubungan dengan itu, tuan/puan adalah bertanggungjawab melaksanakan tugas-tugas sebagaimana yang ditetapkan dalam Garis Panduan Pelaksanaan Sistem Pegawai Bertugas Kementerian Perpaduan Negara (Pindaan 2024).\n\nTuan/puan dikehendaki menandatangani akuan penerimaan di bawah dan memuat naik semula surat ini melalui Sistem Pegawai Bertugas sebagai pengesahan.",
            'penandatangan_nama' => $ppkj ? '{ppkj_nama}' : null,
            'penandatangan_jawatan' => $ppkj ? 'Penolong Pegawai Keselamatan Jabatan' : 'Pegawai Keselamatan Jabatan',
            'penandatangan_bahagian' => $ppkj ? '{bahagian}' : null,
            'salinan_kepada' => "Pegawai Keselamatan Jabatan\nKetua Penolong Setiausaha, Bahagian Khidmat Pengurusan\nFail Peribadi Pegawai",
            'akuan_penerimaan' => true,
            'aktif' => $ppkj,
        ]));
    }

    public function store(Request $request)
    {
        $data = $this->sahkan($request);
        if ($this->ppkj()) {
            $data = [...$data, 'jenis' => 'pka', 'bahagian_id' => auth()->user()->bahagian_id, 'no_rujukan' => null];
        }

        $templat = TemplatSurat::create([...$data, 'dikemas_kini_oleh' => auth()->id(), 'dibuat_oleh' => auth()->id()]);
        if ($templat->aktif) {
            $this->jadikanSatuSatunyaAktif($templat);
        }
        LogAudit::rekod('cipta', 'templat_surat', "Templat surat \"{$templat->nama}\" dicipta.", $templat);
        $this->maklumkanAdminJikaPerlu($templat);

        return redirect($this->asas())->with('success', 'Templat surat berjaya disimpan.'
            . ($templat->perluNoRujukan() ? ' Admin akan dimaklumkan untuk mengisi nombor fail rujukan.' : ''));
    }

    public function edit(TemplatSurat $templat)
    {
        $this->pastikanDalamSkop($templat);

        return $this->borang($templat);
    }

    public function update(Request $request, TemplatSurat $templat)
    {
        $this->pastikanDalamSkop($templat);
        $data = $this->sahkan($request);
        if ($this->ppkj()) {
            // PPKJ tidak boleh menukar jenis, bahagian atau nombor fail rujukan
            unset($data['jenis'], $data['no_rujukan']);
        }

        $templat->update([...$data, 'dikemas_kini_oleh' => auth()->id()]);
        if ($templat->aktif) {
            $this->jadikanSatuSatunyaAktif($templat);
        }
        LogAudit::rekod('kemas_kini', 'templat_surat', "Templat surat \"{$templat->nama}\" dikemas kini.", $templat);

        return redirect($this->asas())->with('success', 'Templat surat berjaya dikemas kini.');
    }

    public function destroy(TemplatSurat $templat)
    {
        $this->pastikanDalamSkop($templat);
        $nama = $templat->nama;
        $templat->delete();
        LogAudit::rekod('padam', 'templat_surat', "Templat surat \"{$nama}\" dipadam.");

        return back()->with('success', "Templat \"{$nama}\" dipadam.");
    }

    /** Jadikan templat ini yang digunakan untuk jenis lantikannya (dalam bahagiannya) */
    public function aktifkan(TemplatSurat $templat)
    {
        $this->pastikanDalamSkop($templat);
        $templat->update(['aktif' => true]);
        $this->jadikanSatuSatunyaAktif($templat);
        LogAudit::rekod('kemas_kini', 'templat_surat', "Templat surat \"{$templat->nama}\" diaktifkan.", $templat);

        return back()->with('success', "\"{$templat->nama}\" kini templat aktif bagi lantikan " . strtoupper($templat->jenis)
            . ($templat->bahagian_id ? ' (bahagian ' . ($templat->bahagian?->kod_bahagian ?? '-') . ')' : '') . '.');
    }

    /** Admin: isi nombor fail rujukan bagi templat (terutamanya templat yang disediakan PPKJ) */
    public function noRujukan(Request $request, TemplatSurat $templat)
    {
        abort_if($this->ppkj(), 403);
        $data = $request->validate(['no_rujukan' => 'required|string|max:120'], ['no_rujukan.required' => 'Sila isi nombor fail rujukan.']);

        $templat->update([...$data, 'dikemas_kini_oleh' => auth()->id()]);
        LogAudit::rekod('kemas_kini', 'templat_surat', "No. fail rujukan templat \"{$templat->nama}\" ditetapkan: {$data['no_rujukan']}.", $templat);

        // Maklumkan PPKJ penyedia bahawa templat sudah boleh digunakan
        $templat->pembuat?->notify(new UserInboxNotification(
            'Templat Surat PKA Sedia Digunakan',
            "Admin telah mengisi nombor fail rujukan ({$data['no_rujukan']}) bagi templat \"{$templat->nama}\". Surat lantikan PKA bahagian anda kini dijana menggunakan templat ini.",
            'selesai',
            url('/ppkj/templat-surat'),
        ));

        return back()->with('success', "Nombor fail rujukan bagi \"{$templat->nama}\" disimpan.");
    }

    /** Pratonton surat dengan data contoh (HTML, tab baharu) */
    public function pratonton(TemplatSurat $templat)
    {
        $this->pastikanDalamSkop($templat);

        return view('surat.lantikan', ['surat' => $templat->isi(TemplatSurat::nilaiContoh($templat->jenis)), 'pdf' => false]);
    }

    // ------------------------------------------------------------------

    private function ppkj(): bool
    {
        return auth()->user()->role === 'penolong_pegawai_keselamatan_jabatan';
    }

    private function asas(): string
    {
        return $this->ppkj() ? '/ppkj/templat-surat' : '/admin/surat-lantikan';
    }

    /** PPKJ: templat PKA bahagian sendiri; Admin: semua */
    private function skop()
    {
        return TemplatSurat::query()->when($this->ppkj(), fn ($q) => $q
            ->where('jenis', 'pka')->where('bahagian_id', auth()->user()->bahagian_id));
    }

    private function pastikanDalamSkop(TemplatSurat $templat): void
    {
        abort_unless($this->skop()->whereKey($templat->id)->exists(), 403, 'Templat ini di luar skop anda.');
    }

    /** PKA bahagian PPKJ dan status surat lantikan masing-masing */
    private function pkaDilantik(): array
    {
        $bahagianId = auth()->user()->bahagian_id;
        $surat = SuratLantikan::where('jenis', 'pka')->get()->keyBy('user_id');

        return User::where('role', 'pegawai_keselamatan_aras')->where('bahagian_id', $bahagianId)->orderBy('aras')->orderBy('name')
            ->get(['id', 'name', 'aras', 'email'])
            ->map(function (User $u) use ($surat) {
                $s = $surat->get($u->id);

                return [
                    'nama' => $u->name,
                    'aras' => $u->aras,
                    'status' => ! $s ? 'Surat belum dihantar' : ($s->disahkan_pada ? 'Disahkan ' . $s->disahkan_pada->format('d/m/Y')
                        : ($s->fail_pengesahan ? 'Menunggu semakan Admin' : 'Menunggu akuan PKA')),
                    'selesai' => (bool) $s?->disahkan_pada,
                ];
            })->all();
    }

    /** Templat PPKJ tanpa nombor fail rujukan: maklumkan Admin & Superadmin (peti masuk) */
    private function maklumkanAdminJikaPerlu(TemplatSurat $templat): void
    {
        if (! $templat->perluNoRujukan()) {
            return;
        }
        $bahagian = Bahagian::find($templat->bahagian_id);
        Notification::send(
            User::whereIn('role', ['admin', 'superadmin'])->get(),
            new UserInboxNotification(
                'Templat Surat PKA Perlu No. Fail Rujukan',
                auth()->user()->name . ' (PPKJ ' . ($bahagian?->kod_bahagian ?? '-') . ") telah menyediakan templat surat lantikan PKA \"{$templat->nama}\". Sila isi nombor fail rujukan supaya templat boleh digunakan.",
                'tindakan',
                url('/admin/surat-lantikan?jenis=pka'),
            )
        );
    }

    private function borang(TemplatSurat $templat)
    {
        return Inertia::render('Admin/TemplatSurat/Form', [
            'asas' => $this->asas(),
            'ppkj' => $this->ppkj(),
            'templat' => [
                ...$templat->only(['id', 'nama', 'jenis', 'no_rujukan', 'tajuk', 'kandungan', 'penandatangan_nama', 'penandatangan_jawatan', 'penandatangan_bahagian', 'salinan_kepada', 'akuan_penerimaan', 'aktif']),
                'bahagian' => $templat->bahagian?->nama_bahagian ?? ($this->ppkj() ? auth()->user()->bahagian?->nama_bahagian : null),
            ],
            'pemegang' => TemplatSurat::PEMEGANG,
            'pemegangKhas' => TemplatSurat::PEMEGANG_KHAS,
            'contoh' => ['pka' => TemplatSurat::nilaiContoh('pka'), 'ppkj' => TemplatSurat::nilaiContoh('ppkj')],
            'jenisLantikan' => collect(LantikanController::JENIS)
                ->when($this->ppkj(), fn ($c) => $c->only('pka'))
                ->map(fn ($j) => $j['singkatan'] . ' · ' . $j['nama']),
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
            'salinan_kepada' => 'nullable|string|max:2000',
            'akuan_penerimaan' => 'boolean',
            'aktif' => 'boolean',
        ], [
            'kandungan.required' => 'Sila isi kandungan surat.',
            'penandatangan_nama.required' => 'Sila isi nama penandatangan.',
        ]);
    }

    /** Satu templat aktif bagi setiap jenis dalam skop yang sama (umum, atau satu bahagian) */
    private function jadikanSatuSatunyaAktif(TemplatSurat $templat): void
    {
        TemplatSurat::where('jenis', $templat->jenis)
            ->where(fn ($q) => $templat->bahagian_id ? $q->where('bahagian_id', $templat->bahagian_id) : $q->whereNull('bahagian_id'))
            ->whereKeyNot($templat->id)->update(['aktif' => false]);
    }
}
