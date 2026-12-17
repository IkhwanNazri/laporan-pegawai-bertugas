<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\LantikanController;
use App\Mail\SuratLantikanMail;
use App\Models\LogAudit;
use App\Models\SuratLantikan;
use App\Models\TemplatSurat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use App\Models\User;
use App\Notifications\UserInboxNotification;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * Surat lantikan PKA / PPKJ.
 *   Admin / Superadmin : muat naik surat lantikan, muat turun surat & pengesahan.
 *   PKA / PPKJ         : muat turun surat sendiri, muat naik pengesahan (surat ditandatangani).
 */
class SuratLantikanController extends Controller
{
    private const PERATURAN_FAIL = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';

    private const MESEJ_FAIL = [
        'fail.required' => 'Sila pilih fail surat.',
        'fail.mimes' => 'Fail mestilah PDF, JPG atau PNG.',
        'fail.max' => 'Saiz fail tidak boleh melebihi 5 MB.',
    ];

    /** Admin: muat naik / ganti surat lantikan bagi pemegang lantikan */
    public function muatNaikLantikan(Request $request, string $jenis, User $user)
    {
        $peranan = LantikanController::JENIS[$jenis] ?? abort(404);
        abort_unless(in_array($jenis, LantikanController::DIBENARKAN[auth()->user()->role] ?? [], true), 403);
        abort_unless($user->role === $peranan['role'], 422, "Pengguna ini bukan {$peranan['singkatan']}.");

        $request->validate(['fail' => self::PERATURAN_FAIL], self::MESEJ_FAIL);

        $surat = SuratLantikan::firstOrNew(['user_id' => $user->id, 'jenis' => $jenis]);
        $this->padamFail($surat->fail_lantikan, $surat->fail_pengesahan);

        $fail = $request->file('fail');
        $surat->fill([
            'fail_lantikan' => $this->simpan($fail, $user),
            'nama_fail_lantikan' => $fail->getClientOriginalName(),
            'dimuat_naik_oleh' => auth()->id(),
            // Surat baharu: pengesahan lama tidak lagi sah
            'fail_pengesahan' => null,
            'nama_fail_pengesahan' => null,
            'disahkan_pada' => null,
        ])->save();

        LogAudit::rekod('muat_naik_surat', 'lantikan', "Surat lantikan {$peranan['singkatan']} dimuat naik untuk {$user->name}.", $user);

        $emel = $this->maklumkanPemegang($surat, $peranan['nama']);

        return back()->with($emel ? 'success' : 'error', "Surat lantikan {$user->name} dimuat naik."
            . ($emel ? ' E-mel makluman telah dihantar.' : ' Tetapi e-mel tidak dapat dihantar (tiada e-mel / gagal).'));
    }

    /** Admin: jana surat lantikan (PDF) daripada templat aktif, kemudian hantar seperti muat naik biasa */
    public function janaDariTemplat(string $jenis, User $user)
    {
        $peranan = LantikanController::JENIS[$jenis] ?? abort(404);
        abort_unless(in_array($jenis, LantikanController::DIBENARKAN[auth()->user()->role] ?? [], true), 403);
        abort_unless($user->role === $peranan['role'], 422, "Pengguna ini bukan {$peranan['singkatan']}.");

        $user->loadMissing(['personel.bahagian', 'bahagian']);
        // PKA: templat PPKJ bahagian pegawai (jika ada), jika tidak templat umum Admin
        $templat = TemplatSurat::untuk($jenis, $user);
        if (! $templat) {
            return back()->with('error', "Tiada templat surat aktif bagi lantikan {$peranan['singkatan']}. Sila sediakan di menu Surat Lantikan.");
        }
        if ($templat->perluNoRujukan()) {
            return back()->with('error', "Templat \"{$templat->nama}\" yang disediakan PPKJ belum ada nombor fail rujukan. Sila isi di menu Surat Lantikan dahulu.");
        }
        $kandungan = Pdf::loadView('surat.lantikan', ['surat' => $templat->isi(TemplatSurat::nilaiUntuk($user, $jenis)), 'pdf' => true])
            ->setPaper('a4', 'portrait')->output();

        $surat = SuratLantikan::firstOrNew(['user_id' => $user->id, 'jenis' => $jenis]);
        $this->padamFail($surat->fail_lantikan, $surat->fail_pengesahan);

        $laluan = "surat-lantikan/{$user->id}/" . Str::random(32) . '.pdf';
        Storage::disk(SuratLantikan::DISK)->put($laluan, $kandungan);

        $surat->fill([
            'fail_lantikan' => $laluan,
            'nama_fail_lantikan' => 'Surat-Lantikan-' . $peranan['singkatan'] . '-' . Str::slug(Str::limit($user->name, 40, '')) . '.pdf',
            'dimuat_naik_oleh' => auth()->id(),
            'fail_pengesahan' => null,
            'nama_fail_pengesahan' => null,
            'disahkan_pada' => null,
        ])->save();

        LogAudit::rekod('jana_surat', 'lantikan', "Surat lantikan {$peranan['singkatan']} dijana daripada templat \"{$templat->nama}\" untuk {$user->name}.", $user);

        $emel = $this->maklumkanPemegang($surat, $peranan['nama']);

        return back()->with($emel ? 'success' : 'error', "Surat lantikan {$user->name} dijana daripada templat."
            . ($emel ? ' E-mel makluman telah dihantar.' : ' Tetapi e-mel tidak dapat dihantar (tiada e-mel / gagal).'));
    }

    /** Admin: padam surat lantikan (dan pengesahan) seorang pegawai; kad kembali ke "Belum dihantar" */
    public function padamLantikan(string $jenis, User $user)
    {
        $peranan = LantikanController::JENIS[$jenis] ?? abort(404);
        abort_unless(in_array($jenis, LantikanController::DIBENARKAN[auth()->user()->role] ?? [], true), 403);

        $surat = SuratLantikan::where('user_id', $user->id)->where('jenis', $jenis)->firstOrFail();
        $this->padamFail($surat->fail_lantikan, $surat->fail_pengesahan);
        $surat->delete();

        LogAudit::rekod('padam', 'lantikan', "Surat lantikan {$peranan['singkatan']} {$user->name} dipadam.", $user);

        return back()->with('success', "Surat lantikan {$user->name} telah dipadam.");
    }

    /** Admin: pratonton surat (templat aktif + butiran sebenar pegawai) sebelum dijana & dihantar */
    public function pratontonPegawai(string $jenis, User $user)
    {
        $peranan = LantikanController::JENIS[$jenis] ?? abort(404);
        abort_unless(in_array($jenis, LantikanController::DIBENARKAN[auth()->user()->role] ?? [], true), 403);
        abort_unless($user->role === $peranan['role'], 422, "Pengguna ini bukan {$peranan['singkatan']}.");

        $user->loadMissing(['personel.bahagian', 'bahagian']);
        $templat = TemplatSurat::untuk($jenis, $user) ?? abort(404, 'Tiada templat aktif.');

        return view('surat.lantikan', ['surat' => $templat->isi(TemplatSurat::nilaiUntuk($user, $jenis)), 'pdf' => false]);
    }

    /** PKA / PPKJ: senarai surat lantikan sendiri */
    public function index()
    {
        return Inertia::render('SuratLantikan/Index', [
            'surats' => SuratLantikan::where('user_id', auth()->id())->latest()->get()
                ->map(fn (SuratLantikan $s) => [
                    ...$s->ringkasan(),
                    'peranan' => LantikanController::JENIS[$s->jenis]['nama'] ?? strtoupper($s->jenis),
                ]),
        ]);
    }

    /** PKA / PPKJ: muat naik surat yang ditandatangani (belum dihantar kepada Admin) */
    public function muatNaikPengesahan(Request $request, SuratLantikan $surat)
    {
        abort_unless($surat->user_id === auth()->id(), 403);
        $request->validate(['fail' => self::PERATURAN_FAIL], self::MESEJ_FAIL);

        $this->padamFail($surat->fail_pengesahan);
        $fail = $request->file('fail');
        $surat->update([
            'fail_pengesahan' => $this->simpan($fail, $surat->user),
            'nama_fail_pengesahan' => $fail->getClientOriginalName(),
            'disahkan_pada' => null,
        ]);

        return back()->with('success', 'Surat ditandatangani telah dimuat naik. Klik "Sahkan & hantar ke Admin" untuk menghantarnya.');
    }

    /** PKA / PPKJ: sahkan lantikan & hantar surat ditandatangani kepada Admin */
    public function hantarKeAdmin(SuratLantikan $surat)
    {
        abort_unless($surat->user_id === auth()->id(), 403);
        if (! $surat->fail_pengesahan) {
            return back()->with('error', 'Sila muat naik surat yang telah ditandatangani dahulu.');
        }

        $surat->update(['disahkan_pada' => now()]);

        $user = auth()->user();
        $singkatan = LantikanController::JENIS[$surat->jenis]['singkatan'] ?? strtoupper($surat->jenis);
        LogAudit::rekod('sahkan_surat', 'lantikan', "{$user->name} mengesahkan dan menghantar surat lantikan {$singkatan} kepada Admin.", $user);

        foreach (User::whereIn('role', ['superadmin', 'admin'])->get() as $pentadbir) {
            $pentadbir->notify(new UserInboxNotification(
                'Pengesahan Surat Lantikan',
                "{$user->name} telah mengesahkan dan menghantar semula surat lantikan {$singkatan}.",
                'kemaskini',
                route('admin.lantikan.index', $surat->jenis),
            ));
        }

        return back()->with('success', 'Pengesahan dihantar. Admin telah dimaklumkan.');
    }

    /**
     * PKA / PPKJ: tandatangan automatik (demo). Jana semula surat daripada templat aktif dengan
     * akuan penerimaan bertandatangan digital, simpan sebagai pengesahan dan hantar kepada Admin.
     */
    public function tandatanganAuto(SuratLantikan $surat)
    {
        abort_unless($surat->user_id === auth()->id(), 403);
        $user = auth()->user();
        $peranan = LantikanController::JENIS[$surat->jenis] ?? abort(404);

        $user->loadMissing(['personel.bahagian', 'bahagian']);
        $templat = TemplatSurat::untuk($surat->jenis, $user);
        if (! $templat) {
            return back()->with('error', 'Tiada templat surat aktif. Sila hubungi Admin.');
        }
        $kandungan = Pdf::loadView('surat.lantikan', [
            'surat' => $templat->isi(TemplatSurat::nilaiUntuk($user, $surat->jenis)),
            'pdf' => true,
            'tandatangan' => ['nama' => $user->name, 'masa' => now()->format('d/m/Y h:i A')],
        ])->setPaper('a4', 'portrait')->output();

        $this->padamFail($surat->fail_pengesahan);
        $laluan = "surat-lantikan/{$user->id}/" . Str::random(32) . '.pdf';
        Storage::disk(SuratLantikan::DISK)->put($laluan, $kandungan);

        $surat->update([
            'fail_pengesahan' => $laluan,
            'nama_fail_pengesahan' => 'Pengesahan-Surat-Lantikan-' . $peranan['singkatan'] . '-' . Str::slug(Str::limit($user->name, 40, '')) . '.pdf',
            'disahkan_pada' => now(),
        ]);

        LogAudit::rekod('sahkan_surat', 'lantikan', "{$user->name} menandatangani secara digital dan menghantar surat lantikan {$peranan['singkatan']} kepada Admin.", $user);

        foreach (User::whereIn('role', ['superadmin', 'admin'])->get() as $pentadbir) {
            $pentadbir->notify(new UserInboxNotification(
                'Pengesahan Surat Lantikan',
                "{$user->name} telah menandatangani dan menghantar semula surat lantikan {$peranan['singkatan']}.",
                'kemaskini',
                route('admin.lantikan.index', $surat->jenis),
            ));
        }

        return back()->with('success', 'Surat ditandatangani secara digital dan dihantar kepada Admin.');
    }

    /** Muat turun: Admin / Superadmin, atau pemilik surat */
    public function muatTurun(SuratLantikan $surat, string $fail)
    {
        abort_unless(in_array($fail, SuratLantikan::FAIL, true), 404);
        abort_unless(
            in_array(auth()->user()->role, ['superadmin', 'admin'], true) || $surat->user_id === auth()->id(),
            403
        );

        $laluan = $fail === 'lantikan' ? $surat->fail_lantikan : $surat->fail_pengesahan;
        $nama = $fail === 'lantikan' ? $surat->nama_fail_lantikan : $surat->nama_fail_pengesahan;
        abort_unless($laluan && Storage::disk(SuratLantikan::DISK)->exists($laluan), 404, 'Fail tidak dijumpai.');

        return Storage::disk(SuratLantikan::DISK)->download($laluan, $nama);
    }

    /** Papar fail dalam pelayar (inline) untuk pratonton: Admin / Superadmin, atau pemilik surat */
    public function lihat(SuratLantikan $surat, string $fail)
    {
        abort_unless(in_array($fail, SuratLantikan::FAIL, true), 404);
        abort_unless(
            in_array(auth()->user()->role, ['superadmin', 'admin'], true) || $surat->user_id === auth()->id(),
            403
        );

        $laluan = $fail === 'lantikan' ? $surat->fail_lantikan : $surat->fail_pengesahan;
        $nama = $fail === 'lantikan' ? $surat->nama_fail_lantikan : $surat->nama_fail_pengesahan;
        abort_unless($laluan && Storage::disk(SuratLantikan::DISK)->exists($laluan), 404, 'Fail tidak dijumpai.');

        return Storage::disk(SuratLantikan::DISK)->response($laluan, $nama, ['Content-Disposition' => 'inline; filename="' . addslashes((string) $nama) . '"']);
    }

    private function simpan(UploadedFile $fail, User $user): string
    {
        return $fail->store("surat-lantikan/{$user->id}", SuratLantikan::DISK);
    }

    private function padamFail(?string ...$laluan): void
    {
        $ada = array_filter($laluan);
        if ($ada) {
            Storage::disk(SuratLantikan::DISK)->delete($ada);
        }
    }

    /** E-mel (berserta lampiran) + peti masuk sistem. Pulang true jika e-mel dihantar. */
    private function maklumkanPemegang(SuratLantikan $surat, string $namaPeranan): bool
    {
        $user = $surat->user;
        $user->notify(new UserInboxNotification(
            'Surat Lantikan ' . $namaPeranan,
            'Surat lantikan anda telah dimuat naik. Sila muat turun, tandatangan dan muat naik semula sebagai pengesahan.',
            'kemaskini',
            route('surat-lantikan.index'),
        ));

        $email = $user->emailRasmi();
        if (! $email) {
            return false;
        }

        // Perkara 2c: salinan makluman e-mel lantikan PKA kepada PPKJ bahagian pegawai
        $salinan = $surat->jenis === 'pka' && $user->bahagian_id
            ? User::where('role', 'penolong_pegawai_keselamatan_jabatan')->where('bahagian_id', $user->bahagian_id)->get()
                ->map(fn (User $p) => $p->emailRasmi())->filter()->unique()->values()->all()
            : [];

        try {
            Mail::to($email)->cc($salinan)->send(new SuratLantikanMail($surat, $namaPeranan));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        LogAudit::rekod('hantar_emel', 'lantikan', "E-mel surat lantikan dihantar kepada {$user->name}.", $user, nilaiBaru: ['kepada' => $email, 'sk' => $salinan]);

        return true;
    }
}
