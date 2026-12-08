<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PengaktifanAkaunMail;
use App\Models\LogAudit;
use App\Models\Pegawai;
use App\Models\User;
use App\Notifications\UserInboxNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use function Illuminate\Support\defer;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/**
 * Pengaktifan akaun & lupa kata laluan.
 *
 * Pengaktifan (akaun belum pernah log masuk):
 *   No. KP -> sistem jana kata laluan rawak -> dihantar ke e-mel rasmi -> pengguna log masuk.
 *   Kata laluan dijana sah 30 hari; pengguna diingatkan menukarnya kepada kata laluan sendiri.
 *
 * Lupa kata laluan (akaun sudah aktif):
 *   Pautan sekali guna (60 minit) dihantar ke e-mel -> pengguna tetapkan kata laluan sendiri.
 *   Kata laluan semasa kekal sah sehingga pautan digunakan (orang lain tidak boleh "reset" akaun anda).
 *
 * E-mel dihantar selepas respons dipulangkan (defer) supaya popup tidak menunggu pelayan e-mel.
 */
class PengaktifanController extends Controller
{
    public const TEMPOH_PAUTAN_MINIT = 60;

    /** Tempoh ikon salin dalam e-mel pengaktifan boleh digunakan */
    public const TEMPOH_SALIN_MINIT = 24 * 60;

    private const HAD_CUBAAN = 3;          // permintaan
    private const HAD_TEMPOH_SAAT = 900;   // setiap 15 minit

    /**
     * Semakan pantas semasa pengguna menaip No. KP di halaman login.
     * status: aktif | menunggu (kata laluan sudah dihantar) | belum_aktif | ralat
     */
    public function semak(Request $request): JsonResponse
    {
        $noIc = $this->noIc($request);
        if (strlen($noIc) < 3) {
            return response()->json(['status' => 'ralat', 'mesej' => 'No. KP tidak lengkap.']);
        }

        [$user, $pegawai, $ralat] = $this->cariAkaun($noIc, ciptaJikaTiada: false);
        if ($ralat) {
            return response()->json(['status' => 'ralat', 'mesej' => $ralat]);
        }

        return response()->json(['status' => match (true) {
            $user?->sudahAktif() => 'aktif',
            $user?->adaKataLaluan() => 'menunggu',
            default => 'belum_aktif',
        }]);
    }

    public function minta(Request $request): JsonResponse
    {
        $request->validate(['no_ic' => 'required|string|max:20'], ['no_ic.required' => 'Sila masukkan No. Kad Pengenalan.']);

        $noIc = $this->noIc($request);
        $kunci = 'aktif:' . $noIc . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::HAD_CUBAAN)) {
            $minit = (int) ceil(RateLimiter::availableIn($kunci) / 60);

            return $this->ralat("Terlalu banyak permintaan. Sila cuba lagi dalam {$minit} minit.", 429);
        }
        RateLimiter::hit($kunci, self::HAD_TEMPOH_SAAT);

        [$user, , $ralat] = $this->cariAkaun($noIc, ciptaJikaTiada: true);
        if ($ralat) {
            return $this->ralat($ralat);
        }

        $emel = $user->emailRasmi();
        if (! $emel) {
            LogAudit::rekod('minta_pengaktifan', 'auth', 'Gagal: tiada e-mel dalam rekod.', $user, pengguna: $user);

            return $this->ralat('Tiada e-mel rasmi dalam rekod anda. Sila hubungi PKA atau Pentadbir sistem untuk mendapatkan kata laluan sementara.');
        }

        $user->loadMissing('bahagian');

        if ($user->sudahAktif()) {
            // Lupa kata laluan: pautan, kata laluan semasa tidak diubah
            $pautan = URL::temporarySignedRoute('akaun.tetapkan', now()->addMinutes(self::TEMPOH_PAUTAN_MINIT), [
                'user' => $user->id,
                'cap' => $user->capKataLaluan(),
            ]);
            $mel = new PengaktifanAkaunMail($user, pautan: $pautan);
            $jenis = 'pautan';
            $keterangan = 'Pautan set semula kata laluan dihantar ke ' . User::sorokEmel($emel) . '.';
        } else {
            // Pengaktifan: kata laluan dijana & dihantar terus
            $kataLaluan = User::tanpaAudit(fn () => $user->janaKataLaluan());
            // Ikon "Salin" dalam e-mel membuka halaman sistem yang boleh menyalin kata laluan.
            // Kata laluan disimpan terenkrip dalam cache selama pautan sah sahaja.
            Cache::put(self::kunciSalin($user), Crypt::encryptString($kataLaluan), now()->addMinutes(self::TEMPOH_SALIN_MINIT));
            $pautanSalin = URL::temporarySignedRoute('akaun.salin', now()->addMinutes(self::TEMPOH_SALIN_MINIT), [
                'user' => $user->id,
                'cap' => $user->capKataLaluan(),
            ]);
            $mel = new PengaktifanAkaunMail($user, kataLaluan: $kataLaluan, pautanSalin: $pautanSalin);
            $jenis = 'kata_laluan';
            $keterangan = 'Kata laluan dijana dan dihantar ke ' . User::sorokEmel($emel) . '.';

            $user->notify(new UserInboxNotification(
                'Sila Tukar Kata Laluan',
                'Anda log masuk menggunakan kata laluan yang dijana sistem. Sila tukar kepada kata laluan anda sendiri sebelum '
                    . $user->kata_laluan_tamat_pada->format('d/m/Y') . ' di halaman Profil.',
                'tindakan',
                '/profile',
            ));
        }

        LogAudit::rekod('minta_pengaktifan', 'auth', $keterangan, $user, pengguna: $user);

        // Hantar selepas respons dipulangkan: popup terus dipaparkan
        defer(function () use ($emel, $mel, $user) {
            try {
                Mail::to($emel)->send($mel);
            } catch (\Throwable $e) {
                report($e);
                LogAudit::rekod('minta_pengaktifan', 'auth', 'E-mel gagal dihantar ke ' . User::sorokEmel($emel) . '.', $user, pengguna: $user);
            }
        });

        return response()->json([
            'jenis' => $jenis,
            'emel' => User::sorokEmel($emel),
            'minit' => self::TEMPOH_PAUTAN_MINIT,
            'hari' => User::TEMPOH_KATA_LALUAN_DIJANA_HARI,
        ]);
    }

    /**
     * Ikon salin dalam e-mel pengaktifan: buka halaman log masuk dengan panel salin kata laluan.
     * Tidak log masuk; selepas disalin, kad menggelongsor ke borang log masuk (No. KP sudah diisi).
     */
    public function salin(Request $request, User $user)
    {
        $simpanan = $user->kata_laluan_dijana && $this->pautanSah($request, $user)
            ? Cache::get(self::kunciSalin($user))
            : null;

        if (! $simpanan) {
            return redirect()->route('login')->with('status_ralat',
                'Pautan salin kata laluan sudah tamat tempoh. Sila taip kata laluan dari e-mel, atau tekan "Lupa kata laluan?".');
        }

        return Inertia::render('Auth/Login', [
            'noIcAwal' => $user->no_ic,
            'kataLaluanSalin' => Crypt::decryptString($simpanan),
        ]);
    }

    private static function kunciSalin(User $user): string
    {
        return 'kata-laluan-sementara:' . $user->id;
    }

    /**
     * @return array{0: ?User, 1: ?Pegawai, 2: ?string} [akaun, rekod pegawai, mesej ralat]
     */
    private function cariAkaun(string $noIc, bool $ciptaJikaTiada): array
    {
        $pegawai = Pegawai::where('nokp', $noIc)->first();
        $user = User::where('no_ic', $noIc)->first();

        if ($pegawai && ! $pegawai->aktif) {
            return [null, $pegawai, 'Rekod pegawai ini tidak aktif.'];
        }
        if (! $user && $pegawai && ! $pegawai->bolehDapatAkaun()) {
            return [null, $pegawai, 'Pegawai gred 48 ke atas dikecualikan daripada tugas Pegawai Bertugas dan tidak memerlukan akaun. Hubungi PKA bahagian anda jika anda dilantik.'];
        }
        if (! $user && ! $pegawai) {
            return [null, null, 'No. KP tidak dijumpai dalam rekod pegawai.'];
        }

        if ($ciptaJikaTiada) {
            // Akaun dicipta pada pengaktifan pertama (role & bahagian ikut rekod pegawai)
            $user ??= $pegawai->penggunaSistem();
            if ($pegawai && ! $user->bahagian_id) {
                $user->update(['bahagian_id' => $pegawai->bahagianSistem()?->id]);
            }
        }

        return [$user, $pegawai, null];
    }

    private function noIc(Request $request): string
    {
        return preg_replace('/[^0-9A-Za-z]/', '', (string) $request->input('no_ic'));
    }

    public function borang(Request $request, User $user)
    {
        if (! $this->pautanSah($request, $user)) {
            return $this->pautanTidakSah();
        }

        return Inertia::render('Auth/TetapkanKataLaluan', [
            'nama' => $user->name,
            'noIc' => $user->no_ic,
            'bahagian' => $user->bahagian?->nama_bahagian,
            'sudahAktif' => $user->sudahAktif(),
            'urlSimpan' => $request->fullUrl(),
        ]);
    }

    public function simpan(Request $request, User $user)
    {
        if (! $this->pautanSah($request, $user)) {
            return $this->pautanTidakSah();
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', self::peraturanKataLaluan()],
        ], [
            'password.required' => 'Sila masukkan kata laluan baharu.',
            ...self::mesejKataLaluan(),
        ]);

        $baharu = ! $user->sudahAktif();
        User::tanpaAudit(fn () => $user->tetapkanKataLaluan($data['password']));
        LogAudit::rekod('tetapkan_kata_laluan', 'auth',
            $baharu ? 'Akaun diaktifkan dan kata laluan ditetapkan.' : 'Kata laluan ditetapkan semula melalui pautan e-mel.',
            $user, pengguna: $user);

        return redirect()->route('login')->with('status',
            ($baharu ? 'Akaun anda telah diaktifkan.' : 'Kata laluan anda telah ditetapkan semula.') . ' Sila log masuk dengan No. KP dan kata laluan baharu.');
    }

    /** Minimum 8 aksara, ada huruf dan nombor */
    public static function peraturanKataLaluan(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    /** Mesej Bahasa Melayu bagi peraturan kata laluan */
    public static function mesejKataLaluan(): array
    {
        return [
            'password.min' => 'Kata laluan mesti sekurang-kurangnya 8 aksara.',
            'password.letters' => 'Kata laluan mesti mengandungi sekurang-kurangnya satu huruf.',
            'password.numbers' => 'Kata laluan mesti mengandungi sekurang-kurangnya satu nombor.',
            'password.confirmed' => 'Pengesahan kata laluan tidak sepadan.',
        ];
    }

    private function pautanSah(Request $request, User $user): bool
    {
        return $request->hasValidSignature()
            && hash_equals($user->capKataLaluan(), (string) $request->query('cap'));
    }

    private function pautanTidakSah()
    {
        return redirect()->route('login')->with('status_ralat',
            'Pautan tidak sah, sudah digunakan atau tamat tempoh. Sila klik "Aktifkan akaun / Lupa kata laluan" untuk mendapatkan pautan baharu.');
    }

    private function ralat(string $mesej, int $kod = 422): JsonResponse
    {
        return response()->json(['message' => $mesej, 'errors' => ['no_ic' => [$mesej]]], $kod);
    }
}
