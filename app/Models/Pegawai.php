<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Pegawai dalam DB sistem (salinan DB personel), dibahagi ikut kategori.
 * Inilah sumber data pegawai untuk seluruh sistem: log masuk, borang jadual,
 * lantikan dan senarai pengganti. DB personel hanya dibaca oleh:
 *   php artisan pegawai:segerak
 */
class Pegawai extends Model
{
    public const KATEGORI_SUB = 'sub';
    public const KATEGORI_DIKECUALIKAN = 'dikecualikan';
    public const KATEGORI_LAYAK = 'layak';

    public const LABEL_KATEGORI = [
        self::KATEGORI_SUB => 'Setiausaha Bahagian',
        self::KATEGORI_DIKECUALIKAN => 'Gred 48 ke atas (dikecualikan)',
        self::KATEGORI_LAYAK => 'Layak bertugas',
    ];

    /** Jawatan Setiausaha Bahagian: dilantik sebagai PPKJ */
    public const JAWATAN_SUB = 'Setiausaha Bahagian';

    /** Garis panduan perenggan 6: gred 48 ke atas dikecualikan daripada bertugas */
    public const GRED_DIKECUALIKAN = 48;

    protected $guarded = [];

    protected $casts = [
        'aktif' => 'boolean',
        'gred_no' => 'integer',
        'disegerak_pada' => 'datetime',
    ];

    /**
     * Nombor gred daripada teks gred.
     * Cth. "M48 (M) KUPJ" -> 48, "FT22 (TBK)" -> 22, "54(K)" -> 54.
     * Gred tanpa nombor (cth. "UTAMA C", "JUSA") -> null (gred kanan).
     */
    public static function nomborGred(?string $gred): ?int
    {
        if (preg_match('/\d+/', (string) $gred, $m)) {
            return (int) $m[0];
        }

        // Staf kontrak direkod ikut kelayakan akademik: anggaran gred setara
        return match (Str::upper(trim((string) $gred))) {
            'SPM' => 19,
            'DIPLOMA' => 29,
            'IJAZAH' => 41,
            default => null,
        };
    }

    /**
     * SUB didahulukan: Setiausaha Bahagian biasanya juga gred 48 ke atas,
     * tetapi perlu akaun sebagai PPKJ.
     */
    public static function kategoriUntuk(?string $jawatan, ?string $gred): string
    {
        if (trim((string) $jawatan) === self::JAWATAN_SUB) {
            return self::KATEGORI_SUB;
        }

        $nombor = self::nomborGred($gred);

        return $nombor === null || $nombor >= self::GRED_DIKECUALIKAN
            ? self::KATEGORI_DIKECUALIKAN
            : self::KATEGORI_LAYAK;
    }

    // ---------------- Hubungan & skop ----------------

    public function bahagian(): BelongsTo
    {
        return $this->belongsTo(Bahagian::class, 'bahagian_id');
    }

    public function scopeSub(Builder $query): Builder
    {
        return $query->where('kategori', self::KATEGORI_SUB);
    }

    public function scopeDikecualikan(Builder $query): Builder
    {
        return $query->where('kategori', self::KATEGORI_DIKECUALIKAN);
    }

    public function scopeLayak(Builder $query): Builder
    {
        return $query->where('kategori', self::KATEGORI_LAYAK);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    // ---------------- Peraturan ----------------

    /** Tidak dijadualkan ikut kategori (SUB atau gred 48 ke atas) */
    public function dikecualikanIkutGred(): bool
    {
        return $this->kategori !== self::KATEGORI_LAYAK;
    }

    /** Layak dijadualkan / dipilih dalam borang jadual & laporan */
    public function layakBertugas(): bool
    {
        return $this->aktif
            && $this->kategori === self::KATEGORI_LAYAK
            && ! PengecualianBertugas::adakah((string) $this->nokp);
    }

    /** Boleh dapat akaun baru dalam users ketika log masuk kali pertama */
    public function bolehDapatAkaun(): bool
    {
        return $this->kategori !== self::KATEGORI_DIKECUALIKAN;
    }

    /** Role automatik: SUB -> PPKJ, yang lain -> Pegawai Bertugas */
    public function roleSistem(): string
    {
        return $this->kategori === self::KATEGORI_SUB
            ? 'penolong_pegawai_keselamatan_jabatan'
            : 'pegawai_bertugas';
    }

    /** Bahagian sistem (sudah dipadankan masa segerak) */
    public function bahagianSistem(): ?Bahagian
    {
        return $this->bahagian;
    }

    /**
     * Akaun sistem bagi pegawai ini; dicipta jika belum wujud
     * (sama seperti log masuk kali pertama).
     */
    public function penggunaSistem(): User
    {
        return User::firstOrCreate(['no_ic' => $this->nokp], [
            'name' => $this->name,
            'password' => Str::random(40),
            'role' => $this->roleSistem(),
            'bahagian_id' => $this->bahagian_id,
        ]);
    }
}
