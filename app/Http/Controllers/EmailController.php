<?php

namespace App\Http\Controllers;

use App\Models\Jadual;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Inertia\Inertia;

/**
 * Peti masuk e-mel (dibina daripada notifikasi database pengguna).
 * - PKA/lain-lain : /pka/email-preview  + /pka/email-raw/{id}
 * - Pegawai Bertugas: /user/email       + /user/email/{id}/papar
 */
class EmailController extends Controller
{
    private const PENGIRIM = [
        'jadual' => 'Jadual Bertugas',
        'peringatan' => 'Peringatan Tugas',
        'disahkan' => 'Pengesahan Laporan',
        'ditolak' => 'Pengesahan Laporan',
        'selesai' => 'Pengesahan Laporan',
        'tindakan' => 'Tindakan Diperlukan',
    ];

    public function index(Request $request)
    {
        return $this->paparPetiMasuk($request, '/pka/email-raw');
    }

    public function indexUser(Request $request)
    {
        return $this->paparPetiMasuk($request, '/user/email', '/papar');
    }

    public function papar(Request $request, ?string $id = null)
    {
        $notifikasi = $id ? $request->user()->notifications()->find($id) : null;

        if (! $notifikasi) {
            return "<div style='font-family:sans-serif; text-align:center; padding:50px; color:#6b7280;'>Sila pilih e-mel dari senarai untuk membaca kandungan.</div>";
        }

        $notifikasi->markAsRead();

        return $this->janaKandungan($notifikasi, $request->user()->name);
    }

    /**
     * Notifikasi belum dibaca terkini (JSON) untuk popup "island" di telefon.
     */
    public function terkini(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'belum_dibaca' => $user->unreadNotifications()->count(),
            'terkini' => $user->unreadNotifications()->latest()->take(5)->get()->map(fn ($n) => [
                'id' => $n->id,
                'tajuk' => $n->data['tajuk'] ?? 'Pemberitahuan',
                'mesej' => $n->data['mesej'] ?? '',
                'kategori' => $n->data['kategori'] ?? 'baharu',
                'pengirim' => self::PENGIRIM[$n->data['kategori'] ?? ''] ?? 'Sistem Pegawai Bertugas',
                'masa' => $n->created_at->diffForHumans(null, true, true),
            ]),
        ]);
    }

    /** Padam satu e-mel (notifikasi) milik pengguna sendiri */
    public function padam(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->delete();

        return back()->with('success', 'E-mel telah dipadam.');
    }

    /** Padam beberapa e-mel sekaligus (ids[]), hanya milik pengguna sendiri */
    public function padamBanyak(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'string'])['ids'];
        $bil = $request->user()->notifications()->whereIn('id', $ids)->delete();

        return back()->with('success', "{$bil} e-mel telah dipadam.");
    }

    public function tandaSemuaDibaca(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    private function paparPetiMasuk(Request $request, string $asas, string $akhiran = '')
    {
        $user = $request->user();

        return Inertia::render('PKA/Email', [
            'emails' => $user->notifications()->latest()->get()->map(fn ($n) => [
                'id' => $n->id,
                'tajuk' => $n->data['tajuk'] ?? 'Pemberitahuan',
                'mesej' => $n->data['mesej'] ?? 'Sila semak butiran e-mel...',
                'kategori' => $n->data['kategori'] ?? 'baharu',
                'pengirim' => self::PENGIRIM[$n->data['kategori'] ?? ''] ?? 'Sistem Pegawai Bertugas',
                'url' => $n->data['url'] ?? null,
                'unread' => $n->unread(),
                'masa' => $n->created_at->diffForHumans(null, true, true),
                'tarikh' => $n->created_at->format('d/m/Y h:i A'),
            ]),
            'unread' => $user->unreadNotifications()->count(),
            'urlPapar' => ['asas' => $asas, 'akhiran' => $akhiran],
        ]);
    }

    private function janaKandungan(DatabaseNotification $notifikasi, string $namaUser): string
    {
        $data = $notifikasi->data;

        // E-mel jadual/peringatan: guna templat yang sama dengan e-mel sebenar
        if (in_array($data['kategori'] ?? null, ['jadual', 'peringatan'], true) && ! empty($data['jadual_id'])) {
            $jadual = Jadual::with('bahagian')->find($data['jadual_id']);
            if ($jadual) {
                return view('emails.jadual-bertugas', ['jadual' => $jadual])->render();
            }
        }

        return (new MailMessage)
            ->markdown('emails.pka_notification', [
                'tajuk' => $data['tajuk'] ?? 'Pemberitahuan Sistem',
                'mesej' => $data['mesej'] ?? 'Tiada mesej.',
                'kodLaporan' => $data['kodLaporan'] ?? $data['kod_laporan'] ?? '-',
                'namaUser' => $namaUser,
                'kategori' => $data['kategori'] ?? 'baharu',
                'url' => $data['url'] ?? '#',
                'masa' => $notifikasi->created_at->format('d/m/Y h:i A'),
            ])
            ->render();
    }
}
