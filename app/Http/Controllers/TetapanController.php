<?php

namespace App\Http\Controllers;

use App\Models\Jadual;
use App\Models\KadPapan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Tetapan (PKA & Admin): Profil, kad tersuai papan pemuka, peringatan automatik (PKA sahaja).
 * Kad milik pengguna sendiri; dipaparkan di papan pemuka (boleh disusun & diarkib di sana).
 */
class TetapanController extends Controller
{
    public const SEKSYEN = ['profil', 'papan', 'peringatan'];

    public function index(Request $request)
    {
        $user = $request->user();
        $seksyen = in_array($request->query('seksyen'), self::SEKSYEN, true) ? $request->query('seksyen') : 'profil';
        $bolehPeringatan = $user->role === 'pegawai_keselamatan_aras';
        if ($seksyen === 'peringatan' && ! $bolehPeringatan) {
            $seksyen = 'profil';
        }
        $arkib = $user->susunan_papan['arkib'] ?? [];

        return Inertia::render('Tetapan/Index', [
            'seksyen' => $seksyen,
            'user' => $user->load('bahagian'),
            'kad' => $user->kadPapan()->latest()->get()
                ->map(fn (KadPapan $k) => [...$k->toArray(), 'diarkib' => in_array("kad:{$k->id}", $arkib, true)]),
            'pilihan' => ['ikon' => KadPapan::IKON, 'warna' => KadPapan::WARNA],
            'peringatan' => $bolehPeringatan ? [
                'tetapan' => $user->peringatanAuto(),
                'akanDatang' => $this->akanDatang($user),
            ] : null,
        ]);
    }

    /** PKA: simpan tetapan peringatan automatik (e-mel kepada pegawai bertugas sebelum tarikh tugas) */
    public function simpanPeringatan(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'pegawai_keselamatan_aras', 403);

        $data = $request->validate([
            'aktif' => 'required|boolean',
            'hari_sebelum' => 'required|integer|in:0,1,2,3',
            'masa' => ['required', 'regex:/^(0[7-9]|1[0-7]):(00|30)$/'],
        ]);

        $user->update(['tetapan_peringatan' => [...$user->peringatanAuto(), ...$data, 'aktif' => (bool) $data['aktif'], 'hari_sebelum' => (int) $data['hari_sebelum']]]);

        return back()->with('success', $data['aktif'] ? 'Peringatan automatik dihidupkan.' : 'Peringatan automatik dimatikan.');
    }

    /** Pratonton: jadual akan datang di aras PKA & bila peringatan akan dihantar */
    private function akanDatang($user): array
    {
        $ids = $user->bahagianIdsDiurus() ?? [];
        $t = $user->peringatanAuto();
        $hariIni = now('Asia/Kuala_Lumpur')->toDateString();

        return Jadual::with('pegawai:id,name')
            ->whereIn('bahagian_id', $ids)
            ->where(fn ($q) => $q
                ->where(fn ($h) => $h->where('jenis', '!=', 'mingguan')->whereDate('tarikh', '>=', $hariIni))
                ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')->whereDate('tarikh_mula', '>=', $hariIni)))
            ->orderByRaw("CASE WHEN jenis = 'mingguan' THEN tarikh_mula ELSE tarikh END")
            ->limit(6)
            ->get()
            ->map(function (Jadual $j) use ($t) {
                $tugas = Carbon::parse($j->jenis === 'mingguan' ? $j->tarikh_mula : $j->tarikh);
                $hantar = $t['hari_sebelum'] > 0 ? $tugas->copy()->subWeekdays($t['hari_sebelum']) : $tugas->copy();

                return [
                    'id' => $j->id,
                    'pegawai' => $j->pegawai?->name,
                    'jenis' => $j->jenis,
                    'tugas' => $tugas->toDateString(),
                    'hantar' => $hantar->toDateString(),
                    'sudah' => $j->peringatan_auto_pada !== null,
                ];
            })
            ->all();
    }

    public function store(Request $request)
    {
        $request->user()->kadPapan()->create($this->sahkan($request));

        return back()->with('success', 'Kad baharu ditambah ke papan pemuka.');
    }

    public function update(Request $request, KadPapan $kad)
    {
        $this->milik($request, $kad);
        $kad->update($this->sahkan($request));

        return back()->with('success', 'Kad dikemas kini.');
    }

    public function destroy(Request $request, KadPapan $kad)
    {
        $this->milik($request, $kad);
        $kad->delete();

        return back()->with('success', 'Kad dipadam.');
    }

    private function sahkan(Request $request): array
    {
        return $request->validate([
            'tajuk' => 'required|string|max:80',
            'teks' => 'nullable|string|max:300',
            'ikon' => ['required', Rule::in(KadPapan::IKON)],
            'warna' => ['required', Rule::in(KadPapan::WARNA)],
            // Pautan dalaman sahaja (cth. /pka/laporan) atau URL penuh https
            'pautan' => ['nullable', 'string', 'max:255', 'regex:#^(/[^/\s][^\s]*|/|https?://\S+)$#'],
        ], ['pautan.regex' => 'Pautan mesti bermula dengan / (halaman sistem) atau https://']);
    }

    private function milik(Request $request, KadPapan $kad): void
    {
        abort_unless($kad->user_id === $request->user()->id, 403);
    }
}
