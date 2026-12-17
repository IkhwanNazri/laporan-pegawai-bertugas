<?php

namespace App\Models;

use App\Http\Controllers\Admin\LantikanController;
use Illuminate\Database\Eloquent\Model;

/**
 * Templat surat lantikan PKA / PPKJ.
 * Medan teks boleh mengandungi pemegang tempat seperti {nama}, diganti semasa surat dijana.
 *
 * bahagian_id null  = templat umum (Admin).
 * bahagian_id diisi = templat surat PKA yang disediakan oleh PPKJ bahagian itu (Demo SPB 9/12/2026
 * perkara 2a); nombor fail rujukan diisi oleh Admin sebelum boleh digunakan.
 */
class TemplatSurat extends Model
{
    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean', 'akuan_penerimaan' => 'boolean'];

    /** Pemegang tempat yang disokong => keterangan */
    public const PEMEGANG = [
        'nama' => 'Nama penuh pegawai',
        'no_kp' => 'No. Kad Pengenalan',
        'jawatan' => 'Jawatan pegawai',
        'gred' => 'Gred pegawai',
        'bahagian' => 'Bahagian / Unit pegawai',
        'aras' => 'Aras dijaga (PKA)',
        'peranan' => 'Nama penuh lantikan (cth. Pegawai Keselamatan Aras)',
        'singkatan' => 'Singkatan lantikan (PKA / PPKJ)',
        'tarikh' => 'Tarikh surat (cth. 9 Disember 2026)',
        'tahun' => 'Tahun semasa',
        'ppkj_nama' => 'Nama PPKJ bahagian pegawai (penandatangan surat PKA)',
        'ppkj_jawatan' => 'Jawatan PPKJ bahagian pegawai',
    ];

    /** Pemegang tempat khas bagi jenis lantikan tertentu (selain ini: semua jenis) */
    public const PEMEGANG_KHAS = [
        'aras' => ['pka'],
        'ppkj_nama' => ['pka'],
        'ppkj_jawatan' => ['pka'],
    ];

    public function pengemas()
    {
        return $this->belongsTo(User::class, 'dikemas_kini_oleh');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function bahagian()
    {
        return $this->belongsTo(Bahagian::class);
    }

    /** Templat umum (Admin) yang aktif bagi jenis lantikan */
    public static function aktifUntuk(string $jenis): ?self
    {
        return static::where('jenis', $jenis)->whereNull('bahagian_id')->where('aktif', true)->latest('updated_at')->first();
    }

    /** Templat aktif yang disediakan PPKJ bagi bahagian tertentu */
    public static function aktifBahagian(string $jenis, ?string $bahagianId): ?self
    {
        return $bahagianId
            ? static::where('jenis', $jenis)->where('bahagian_id', $bahagianId)->where('aktif', true)->latest('updated_at')->first()
            : null;
    }

    /**
     * Templat untuk menjana surat seorang pegawai: surat PKA guna templat PPKJ bahagian pegawai
     * jika ada, jika tidak templat umum Admin.
     */
    public static function untuk(string $jenis, ?User $user): ?self
    {
        $bahagianId = $user?->bahagian_id ?? $user?->personel?->bahagianSistem()?->id;

        return ($jenis === 'pka' ? static::aktifBahagian($jenis, $bahagianId) : null) ?? static::aktifUntuk($jenis);
    }

    /** Templat PPKJ yang belum diisi nombor fail rujukan oleh Admin (belum boleh digunakan) */
    public function perluNoRujukan(): bool
    {
        return $this->bahagian_id !== null && trim((string) $this->no_rujukan) === '';
    }

    /** Nilai pemegang tempat bagi seorang pegawai */
    public static function nilaiUntuk(?User $user, string $jenis): array
    {
        $peranan = LantikanController::JENIS[$jenis] ?? ['nama' => strtoupper($jenis), 'singkatan' => strtoupper($jenis)];
        $rekod = $user?->personel;
        $tarikh = now()->locale('ms');

        return [
            'nama' => $user?->name ?? 'NAMA PEGAWAI',
            'no_kp' => $user?->no_ic ?? '000000-00-0000',
            'jawatan' => $rekod?->jawatan ?? 'Jawatan Pegawai',
            'gred' => $rekod?->gred ?? 'Gred',
            'bahagian' => $user?->bahagian?->nama_bahagian ?? $rekod?->bahagian?->nama_bahagian ?? 'Bahagian / Unit',
            'aras' => $user?->aras ?? '-',
            'peranan' => $peranan['nama'],
            'singkatan' => $peranan['singkatan'],
            'tarikh' => $tarikh->translatedFormat('j F Y'),
            'tahun' => $tarikh->format('Y'),
            ...static::nilaiPpkj($user),
        ];
    }

    /** PPKJ bagi bahagian pegawai (penandatangan surat lantikan PKA) */
    private static function nilaiPpkj(?User $user): array
    {
        $bahagianId = $user?->bahagian_id ?? $user?->personel?->bahagianSistem()?->id;
        $ppkj = $bahagianId
            ? User::with('personel')->where('role', 'penolong_pegawai_keselamatan_jabatan')->where('bahagian_id', $bahagianId)->orderBy('name')->first()
            : null;

        return [
            'ppkj_nama' => $ppkj?->name ?? 'NAMA PPKJ',
            'ppkj_jawatan' => $ppkj?->personel?->jawatan ?? 'Penolong Pegawai Keselamatan Jabatan',
        ];
    }

    /** Contoh nilai untuk pratonton */
    public static function nilaiContoh(string $jenis): array
    {
        return [
            ...static::nilaiUntuk(null, $jenis),
            'nama' => 'NAMA PEGAWAI CONTOH',
            'no_kp' => '900101-01-1234',
            'jawatan' => 'Penolong Pegawai Tadbir',
            'gred' => 'N29',
            'bahagian' => 'Bahagian Khidmat Pengurusan',
            'aras' => '7',
            'ppkj_nama' => 'NAMA PPKJ CONTOH',
            'ppkj_jawatan' => 'Penolong Setiausaha',
        ];
    }

    public static function ganti(?string $teks, array $nilai): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $nilai) ? $nilai[$m[1]] : $m[0], (string) $teks);
    }

    /** Semua medan surat dengan pemegang tempat telah diganti */
    public function isi(array $nilai): array
    {
        $perenggan = collect(preg_split("/\R\s*\R/", trim($this->kandungan)))
            ->map(fn ($p) => trim(static::ganti(preg_replace('/\s*\R\s*/', ' ', $p), $nilai)))
            ->filter()->values()->all();

        return [
            'no_rujukan' => static::ganti($this->no_rujukan, $nilai),
            'tajuk' => static::ganti($this->tajuk, $nilai),
            'perenggan' => $perenggan,
            'penandatangan_nama' => static::ganti($this->penandatangan_nama, $nilai),
            'penandatangan_jawatan' => static::ganti($this->penandatangan_jawatan, $nilai),
            'penandatangan_bahagian' => static::ganti($this->penandatangan_bahagian, $nilai),
            // s.k. (salinan kepada): satu penerima bagi setiap baris
            'salinan_kepada' => collect(preg_split('/\R/', (string) $this->salinan_kepada))
                ->map(fn ($b) => trim(static::ganti($b, $nilai)))->filter()->values()->all(),
            'akuan_penerimaan' => $this->akuan_penerimaan,
            'nilai' => $nilai,
        ];
    }
}
