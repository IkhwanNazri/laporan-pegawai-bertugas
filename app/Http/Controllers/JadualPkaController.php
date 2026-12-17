<?php

namespace App\Http\Controllers;

use App\Models\Jadual;
use App\Models\LaporanBertugas;
use App\Models\LogAudit;
use App\Models\User;
use App\Models\Bahagian;
use App\Models\Pegawai;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;
use App\Mail\JadualBertugasMail;
use App\Notifications\UserInboxNotification;
use App\Services\MaklumanPengganti;
use App\Services\EmelJadual;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class JadualPkaController extends Controller
{
    /**
     * Zon waktu untuk paparan. Pangkalan data menyimpan masa dalam UTC (config app.timezone),
     * jadi tukar hanya semasa memaparkan supaya rekod lama kekal betul.
     */
    public const ZON_PAPARAN = 'Asia/Kuala_Lumpur';

    /** Aras yang dikawal oleh Pegawai Bertugas */
    public const ARAS = ['5', '6', '7', '8', '9', '10'];

    /** Pilihan susunan senarai jadual: kunci => [kolum, arah] */
    public const SUSUNAN = [
        'tarikh_asc' => ['tarikh', 'asc'],
        'tarikh_desc' => ['tarikh', 'desc'],
        'dibuat_desc' => ['created_at', 'desc'],
        'dibuat_asc' => ['created_at', 'asc'],
        'nama_asc' => ['nama', 'asc'],
        'nama_desc' => ['nama', 'desc'],
    ];

    /** Aras yang boleh dipilih: PKA hanya aras sendiri */
    public static function arasDibenarkan(): array
    {
        $user = auth()->user();
        if ($user?->role !== 'pegawai_keselamatan_aras') {
            return self::ARAS;
        }

        return $user->aras ? [(string) $user->aras] : [];
    }

    public function index(Request $request)
    {
        $tapis = [
            'bulan' => $request->input('bulan', now(self::ZON_PAPARAN)->format('Y-m')), // '' = semua bulan
            'bahagian' => $request->input('bahagian', ''),
            'pegawai' => $request->input('pegawai', ''),
            'jenis' => in_array($request->input('jenis'), ['harian', 'mingguan'], true) ? $request->input('jenis') : '',
            'emel' => in_array($request->input('emel'), ['dihantar', 'belum', 'gagal'], true) ? $request->input('emel') : '',
            'susun' => array_key_exists($request->input('susun'), self::SUSUNAN) ? $request->input('susun') : 'tarikh_asc',
        ];

        $query = Jadual::query()
            ->skopPka()
            ->with(['bahagian', 'pegawai.personel', 'pegawaiGanti', 'laporans:id,jadual_id,tarikh_laporan,status_pengesahan'])
            ->when($tapis['bulan'], function ($q, $bulan) {
                [$tahun, $bln] = array_pad(explode('-', $bulan), 2, null);
                $q->whereYear('tarikh', (int) $tahun)->whereMonth('tarikh', (int) $bln);
            })
            ->when($tapis['bahagian'], fn ($q, $id) => $q->where('bahagian_id', $id))
            ->when($tapis['pegawai'], fn ($q, $id) => $q->where('user_id', $id))
            ->when($tapis['jenis'], fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($tapis['emel'] === 'dihantar', fn ($q) => $q->where('emel_status', 'dihantar'))
            ->when($tapis['emel'] === 'gagal', fn ($q) => $q->whereIn('emel_status', ['gagal', 'tiada_emel']))
            ->when($tapis['emel'] === 'belum', fn ($q) => $q->whereNull('emel_status'));

        [$kolum, $arah] = self::SUSUNAN[$tapis['susun']];
        if ($kolum === 'nama') {
            $query->orderBy(User::select('name')->whereColumn('users.id', 'jaduals.user_id'), $arah);
        } else {
            $query->orderBy($kolum, $arah);
        }

        $jaduals = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Jadual $j) => $this->barisJadual($j));

        // Pilihan penapis: bahagian & pegawai yang ada jadual
        $bahagians = Bahagian::whereIn('id', Jadual::skopPka()->select('bahagian_id'))
            ->orderBy('nama_bahagian')
            ->get(['id', 'nama_bahagian']);

        // bahagian ikut jadual (pegawai boleh ada jadual di lebih satu bahagian)
        $bahagianPegawai = Jadual::skopPka()->select('user_id', 'bahagian_id')->distinct()->get()
            ->groupBy('user_id')
            ->map(fn ($baris) => $baris->pluck('bahagian_id')->values());

        $pegawais = User::whereIn('id', $bahagianPegawai->keys())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'bahagian_ids' => $bahagianPegawai[$u->id] ?? [],
            ]);

        return Inertia::render('PKA/Jadual/Index', [
            'jaduals' => $jaduals,
            'tapis' => $tapis,
            'bahagians' => $bahagians,
            'pegawais' => $pegawais,
            'bacaSahaja' => $this->bacaSahaja(),
        ]);
    }

    /** Admin/Superadmin hanya melihat senarai; mengubah jadual kekal tugas PKA */
    private function bacaSahaja(): bool
    {
        return auth()->user()?->role !== 'pegawai_keselamatan_aras';
    }

    /** Masa (UTC dalam DB) -> "11/12/2026, 9:05 PM" waktu Kuala Lumpur, format 12 jam */
    public static function masaKL($masa): ?string
    {
        if (! $masa) {
            return null;
        }
        return Carbon::parse($masa)->timezone(self::ZON_PAPARAN)->format('d/m/Y, g:i A');
    }

    /** Satu baris jadual untuk senarai & modal (format sama) */
    private function barisJadual(Jadual $j): array
    {
        // Selesai: setiap hari bertugas sudah ada laporan yang dihantar (draf tidak dikira)
        $hariDihantar = $j->laporans
            ->where('status_pengesahan', '!=', LaporanBertugas::DRAF)
            ->map(fn ($l) => Carbon::parse($l->tarikh_laporan)->toDateString())
            ->all();
        $selesai = array_diff($j->hariBertugas(), $hariDihantar) === [];

        return [
            'selesai' => $selesai,
            'id' => $j->id,
            'jenis' => $j->jenis,
            'tarikh' => $j->tarikh,
            'tarikh_mula' => $j->tarikh_mula,
            'tarikh_tamat' => $j->tarikh_tamat,
            'aras' => $j->aras,
            'bahagian' => $j->bahagian?->nama_bahagian,
            'bahagian_id' => $j->bahagian_id,
            'pegawai' => $j->pegawai ? ['id' => $j->pegawai->id, 'name' => $j->pegawai->name] : null,
            'pegawai_ganti' => $j->pegawaiGanti?->name,
            'email' => $j->pegawai?->emailRasmi(),
            'emel_status' => $j->emel_status,
            'emel_dihantar_ke' => $j->emel_dihantar_ke,
            'emel_dihantar_pada' => self::masaKL($j->emel_dihantar_pada),
            'emel_bilangan' => $j->emel_bilangan,
            'dibuat_pada' => self::masaKL($j->created_at),
        ];
    }

    public function create()
    {
        return $this->paparBorang('harian');
    }

    // 3. Simpan Data Jadual Baru Ke Database
    public function store(Request $request)
    {

        [$data, $pegawaiDipilih] = $this->dataJadual($request);

        if ($ralat = $this->semakBertindih($data)) {
            return back()->withInput()->with('error', $ralat);
        }

        $jadual = Jadual::create($data);

        // Hantar e-mel kepada pegawai (e-mel sebenar dari DB personel)
        $jadual->setRelation('pegawai', $pegawaiDipilih);
        $status = $this->hantarEmelJadual($jadual);
        $this->maklumkanPetiMasuk($jadual);
        if ($jadual->pegawai_ganti_id) {
            MaklumanPengganti::hantar($jadual);
        }

        $mesej = match ($status) {
            'dihantar' => 'Jadual bertugas berjaya ditambah dan e-mel telah dihantar.',
            'tiada_emel' => 'Jadual bertugas berjaya ditambah, tetapi pegawai tiada e-mel dalam rekod personel.',
            default => 'Jadual bertugas berjaya ditambah, tetapi e-mel gagal dihantar. Sila cuba hantar semula.',
        };

        return redirect()->route('pka.jadual.index')->with($status === 'dihantar' ? 'success' : 'error', $mesej);
    }
    public function edit(string $id)
    {
        $jadual = Jadual::skopPka()->with(['pegawai.personel', 'pegawaiGanti'])->findOrFail($id);

        return $this->paparBorang($jadual->jenis === 'mingguan' ? 'mingguan' : 'harian', $jadual);
    }

    public function update(Request $request, string $id)
    {
        $jadual = Jadual::skopPka()->findOrFail($id);
        $request->merge(['jenis' => $jadual->jenis]); // jenis tidak boleh ditukar semasa edit

        [$data, $pegawaiDipilih] = $this->dataJadual($request);

        if ($ralat = $this->semakBertindih($data, $jadual->id)) {
            return back()->withInput()->with('error', $ralat);
        }

        $jadual->fill($data);
        $berubah = $jadual->isDirty(['user_id', 'tarikh', 'tarikh_mula', 'tarikh_tamat', 'aras']);
        // Pengganti baharu (atau tugasan berubah): maklumkan pengganti
        $maklumPengganti = $jadual->pegawai_ganti_id && ($jadual->isDirty('pegawai_ganti_id') || $berubah);
        if ($berubah) {
            // Maklumat tugas berubah: e-mel lama tidak lagi tepat
            $jadual->fill(['emel_status' => null, 'emel_dihantar_ke' => null, 'emel_dihantar_pada' => null, 'emel_bilangan' => 0]);
        }
        $jadual->save();

        if ($maklumPengganti) {
            MaklumanPengganti::hantar($jadual->fresh());
        }

        if (! $request->boolean('hantar_emel')) {
            return redirect()->route('pka.jadual.index')->with('success', 'Jadual bertugas berjaya dikemas kini.');
        }

        $jadual->setRelation('pegawai', $pegawaiDipilih);
        $status = $this->hantarEmelJadual($jadual);
        if ($status === 'dihantar') {
            $this->maklumkanPetiMasuk($jadual, false, 'Jadual Bertugas Dikemas Kini');
        }

        return redirect()->route('pka.jadual.index')->with(
            $status === 'dihantar' ? 'success' : 'error',
            match ($status) {
                'dihantar' => 'Jadual dikemas kini dan e-mel makluman telah dihantar.',
                'tiada_emel' => 'Jadual dikemas kini, tetapi pegawai tiada e-mel dalam rekod personel.',
                default => 'Jadual dikemas kini, tetapi e-mel gagal dihantar. Sila cuba hantar semula.',
            }
        );
    }

    public function jadualPka()
{
    $userId = auth()->id();

    $jaduals = Jadual::with(['bahagian', 'pegawaiGanti'])
        ->where('user_id', $userId)
        ->orWhere('pegawai_ganti_id', $userId)
        ->orderBy('tarikh', 'desc')
        ->paginate(10);

    return view('jadual.pka', compact('jaduals'));
}

    public function harian()
    {
        return $this->paparBorang('harian');
    }


    public function mingguan()
    {
        return $this->paparBorang('mingguan');
    }
    public function pilihan()
{
    // Halakan ke fail view pilihan anda
    return Inertia::render('PKA/Jadual/Pilihan');
}
public function destroy(string $id)
{
    $jadual = Jadual::skopPka()->findOrFail($id);
    $jadual->delete();

    return redirect()->route('pka.jadual.index')->with('success', 'Jadual bertugas berjaya dipadam.');
}
public function reminder($id)
{
    $jadual = Jadual::skopPka()->with(['pegawai.personel', 'bahagian'])->findOrFail($id);
    $status = $this->hantarEmelJadual($jadual);

    if ($status === 'tiada_emel') {
        return redirect()->back()->with('error', 'Pegawai ini tiada alamat emel dalam rekod personel.');
    }
    if ($status === 'gagal') {
        return redirect()->back()->with('error', 'E-mel gagal dihantar kepada ' . $jadual->pegawai?->name . '. Sila cuba lagi.');
    }

    $this->maklumkanPetiMasuk($jadual, true);

    return redirect()->back()->with(
        'success',
        'Emel peringatan berjaya dihantar kepada ' . $jadual->pegawai->name . '.'
    );
}
    public function bulkEmail(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return back()->with('error', 'Sila pilih jadual terlebih dahulu.');
        }

        $jaduals = Jadual::skopPka()->with(['pegawai.personel', 'bahagian'])
            ->whereIn('id', $ids)
            ->get();

        $kiraan = ['dihantar' => 0, 'gagal' => 0, 'tiada_emel' => 0];

        foreach ($jaduals as $jadual) {
            $status = $this->hantarEmelJadual($jadual);
            $kiraan[$status]++;

            if ($status === 'dihantar') {
                $this->maklumkanPetiMasuk($jadual, true);
            }
        }

        $mesej = "{$kiraan['dihantar']} emel peringatan berjaya dihantar.";
        if ($kiraan['tiada_emel']) {
            $mesej .= " {$kiraan['tiada_emel']} pegawai tiada e-mel.";
        }
        if ($kiraan['gagal']) {
            $mesej .= " {$kiraan['gagal']} gagal dihantar.";
        }

        return back()->with($kiraan['dihantar'] ? 'success' : 'error', $mesej);
    }


    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return back()->with('error', 'Sila pilih jadual terlebih dahulu.');
        }

        // Padam satu per satu supaya setiap jadual direkod dalam log audit
        Jadual::skopPka()->with('pegawai')->whereIn('id', $ids)->get()->each->delete();

        return back()->with(
            'success',
            'Jadual yang dipilih berjaya dipadam.'
        );
    }

    /**
     * Salinan e-mel jadual ke peti masuk sistem Pegawai Bertugas (/user/email).
     */
    private function maklumkanPetiMasuk(Jadual $jadual, bool $peringatan = false, ?string $tajuk = null): void
    {
        EmelJadual::maklumkanPetiMasuk($jadual, $peringatan, $tajuk);
    }

    /**
     * Borang jadual (harian / mingguan). Senarai pegawai dari jadual pegawais:
     * aktif dan kategori layak (SUB & gred 48 ke atas dikecualikan). PKA tapis ikut bahagian di borang.
     */
    private function paparBorang(string $jenis, ?Jadual $jadual = null)
    {
        // PKA: hanya pegawai dari bahagian di aras sendiri
        $bahagianDiurus = auth()->user()->bahagianIdsDiurus();

        $pegawais = Pegawai::aktif()->layak()
            ->whereNotNull('bahagian_id')
            ->when($bahagianDiurus !== null, fn ($q) => $q->whereIn('bahagian_id', $bahagianDiurus))
            ->orderBy('name')
            ->get(['nokp', 'name', 'jawatan', 'gred', 'gred_no', 'kategori', 'aktif', 'bahagian_id', 'email'])
            ->filter(fn (Pegawai $p) => $p->layakBertugas())
            ->map(fn (Pegawai $p) => [
                'nokp' => $p->nokp,
                'name' => $p->name,
                'jawatan' => $p->jawatan,
                'gred' => $p->gred,
                'gred_no' => $p->gred_no,
                'bahagian_id' => $p->bahagian_id,
                'email' => $p->email,
            ])
            ->values();

        $bilangan = $pegawais->countBy('bahagian_id');

        $bahagians = Bahagian::whereIn('id', $bilangan->keys())
            ->orderBy('nama_bahagian')
            ->get(['id', 'nama_bahagian', 'kod_bahagian'])
            ->map(fn (Bahagian $b) => [
                'id' => $b->id,
                'nama' => $b->nama_bahagian,
                'singkatan' => $b->kod_bahagian,
                'bilangan' => $bilangan[$b->id],
            ])
            ->values();

        // Jadual sedia ada (skop PKA) untuk pratonton jadual penuh di borang: 1 bulan lalu hingga 3 bulan depan
        $awal = now()->startOfMonth()->subMonth()->toDateString();
        $akhir = now()->addMonths(3)->endOfMonth()->toDateString();
        $jadualSedia = Jadual::skopPka()->with(['bahagian', 'pegawai.personel', 'pegawaiGanti'])
            ->where(function ($q) use ($awal, $akhir) {
                $q->where(fn ($h) => $h->where('jenis', 'harian')->whereBetween('tarikh', [$awal, $akhir]))
                  ->orWhere(fn ($m) => $m->where('jenis', 'mingguan')
                      ->whereDate('tarikh_mula', '<=', $akhir)
                      ->whereDate('tarikh_tamat', '>=', $awal));
            })
            ->when($jadual, fn ($q) => $q->where('id', '!=', $jadual->id)) // mod edit: jadual ini dipapar sebagai draf
            ->get()
            ->map(fn (Jadual $j) => [
                'id' => $j->id,
                'jenis' => $j->jenis,
                'tarikh' => $j->tarikh,
                'tarikh_mula' => $j->tarikh_mula,
                'tarikh_tamat' => $j->tarikh_tamat,
                'aras' => (string) $j->aras,
                'bahagian_id' => $j->bahagian_id,
                'bahagian' => $j->bahagian?->kod_bahagian ?: $j->bahagian?->nama_bahagian,
                'jawatan' => $j->pegawai?->personel?->jawatan,
                'gred' => $j->pegawai?->personel?->gred,
                'telefon' => $j->no_telefon ?: ($j->pegawai?->personel?->tel_bimbit ?: $j->pegawai?->personel?->tel),
                'pegawai' => $j->pegawai?->name,
                'ganti' => $j->pegawaiGanti?->name,
            ])
            ->values();

        return Inertia::render('PKA/Jadual/Form', [
            'jenis' => $jenis,
            'jadualSedia' => $jadualSedia,
            'bahagians' => $bahagians,
            'pegawais' => $pegawais,
            'senaraiAras' => self::arasDibenarkan(),
            'gredDikecualikan' => Pegawai::GRED_DIKECUALIKAN,
            'jadual' => $jadual ? [
                'id' => $jadual->id,
                'pegawai_nokp' => $jadual->pegawai?->no_ic,
                'pegawai_ganti_nokp' => $jadual->pegawaiGanti?->no_ic,
                'bahagian_personel_id' => $jadual->pegawai?->personel?->bahagian_id,
                'aras' => (string) $jadual->aras,
                'tarikh' => $jadual->tarikh,
                'tarikh_mula' => $jadual->tarikh_mula,
                'tarikh_tamat' => $jadual->tarikh_tamat,
            ] : null,
        ]);
    }

    private function personelLayak(string $nokp, string $medan): Pegawai
    {
        $personel = Pegawai::where('nokp', $nokp)->first();

        if (! $personel || ! $personel->layakBertugas()) {
            throw ValidationException::withMessages([
                $medan => 'Pegawai dipilih tidak aktif atau bergred ' . Pegawai::GRED_DIKECUALIKAN . ' ke atas (dikecualikan).',
            ]);
        }

        return $personel;
    }

    /**
     * Hantar e-mel jadual & rekod status pada jadual.
     *
     * @return string dihantar | gagal | tiada_emel
     */
    private function hantarEmelJadual(Jadual $jadual): string
    {
        return EmelJadual::hantar($jadual);
    }

    /**
     * Sahkan input borang jadual (cipta / edit).
     *
     * @return array{0: array, 1: User} [data untuk disimpan, pegawai bertugas]
     */
    private function dataJadual(Request $request): array
    {
        $jenis = $request->jenis === 'mingguan' ? 'mingguan' : 'harian';
        $request->merge([
            'jenis' => $jenis,
            'tarikh' => $jenis === 'mingguan' ? $request->tarikh_mula : $request->tarikh,
        ]);

        // Pegawai dipilih dari DB personel (ikut bahagian, bawah gred 48).
        $request->validate([
            'pegawai_nokp' => 'required|string',
            'pegawai_ganti_nokp' => 'nullable|string|different:pegawai_nokp',
            'tarikh' => 'required|date',
            'aras' => ['required', 'in:' . implode(',', self::arasDibenarkan())],
            'tarikh_mula' => 'required_if:jenis,mingguan|nullable|date',
            'tarikh_tamat' => 'required_if:jenis,mingguan|nullable|date|after_or_equal:tarikh_mula',
        ], [
            'pegawai_nokp.required' => 'Sila pilih pegawai bertugas.',
            'pegawai_ganti_nokp.different' => 'Pegawai ganti mestilah berbeza daripada pegawai bertugas.',
            'tarikh.required' => 'Sila pilih tarikh tugas.',
            'aras.in' => 'Aras dipilih tidak dibenarkan untuk akaun anda.',
        ]);

        $personel = $this->personelLayak($request->pegawai_nokp, 'pegawai_nokp');
        $pegawai = $personel->penggunaSistem()->setRelation('personel', $personel);
        $pegawaiGanti = $request->filled('pegawai_ganti_nokp')
            ? $this->personelLayak($request->pegawai_ganti_nokp, 'pegawai_ganti_nokp')->penggunaSistem()
            : null;

        $bahagian = $personel->bahagianSistem();
        if (! $bahagian) {
            throw ValidationException::withMessages([
                'pegawai_nokp' => 'Bahagian pegawai ini tidak dijumpai dalam rekod personel.',
            ]);
        }

        $bahagianDiurus = auth()->user()->bahagianIdsDiurus();
        if ($bahagianDiurus !== null && ! in_array($bahagian->id, $bahagianDiurus, true)) {
            throw ValidationException::withMessages([
                'pegawai_nokp' => 'Pegawai ini bukan dari bahagian di aras anda.',
            ]);
        }

        return [[
            'bahagian_id' => $bahagian->id,
            'user_id' => $pegawai->id,
            'pegawai_ganti_id' => $pegawaiGanti?->id,
            'jenis' => $jenis,
            'tarikh' => $request->tarikh,
            'tarikh_mula' => $jenis === 'mingguan' ? $request->tarikh_mula : null,
            'tarikh_tamat' => $jenis === 'mingguan' ? $request->tarikh_tamat : null,
            'aras' => $request->aras,
            // No telefon diambil automatik dari rekod personel (dipapar dalam Lampiran A/B)
            'no_telefon' => $personel->tel_bimbit ?: $personel->tel,
        ], $pegawai];
    }

    /**
     * Satu bahagian + aras hanya boleh ada seorang pegawai bertugas bagi satu tarikh.
     */
    private function semakBertindih(array $data, ?string $abaikanId = null): ?string
    {
        $mula = $data['tarikh_mula'] ?? $data['tarikh'];
        $tamat = $data['tarikh_tamat'] ?? $data['tarikh'];

        $bertindih = Jadual::with('pegawai')
            ->where('bahagian_id', $data['bahagian_id'])
            ->where('aras', $data['aras'])
            ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->where(function ($q) use ($mula, $tamat) {
                $q->where(fn ($m) => $m->where('jenis', 'mingguan')
                    ->whereDate('tarikh_mula', '<=', $tamat)
                    ->whereDate('tarikh_tamat', '>=', $mula))
                  ->orWhere(fn ($h) => $h->where('jenis', 'harian')
                    ->whereBetween('tarikh', [$mula, $tamat]));
            })
            ->first();

        if (! $bertindih) {
            return null;
        }

        return 'Tarikh tersebut telah digunakan untuk Aras ' . e($data['aras'])
            . ' oleh <strong class="text-white bg-blue-500 px-6 py-1 rounded-full font-semibold gap-3">'
            . e($bertindih->pegawai?->name) . '</strong>.';
    }
}
