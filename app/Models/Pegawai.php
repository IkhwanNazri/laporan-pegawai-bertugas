<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pegawai dalam DB sistem (salinan DB personel), dibahagi ikut kategori.
 * Diisi dan dikemas kini oleh: php artisan pegawai:segerak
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

    protected $guarded = [];

    protected $casts = [
        'aktif' => 'boolean',
        'gred_no' => 'integer',
        'disegerak_pada' => 'datetime',
    ];

    /**
     * SUB didahulukan: Setiausaha Bahagian biasanya juga gred 48 ke atas,
     * tetapi perlu akaun sebagai PPKJ.
     */
    public static function kategoriUntuk(?string $jawatan, ?string $gred): string
    {
        if (trim((string) $jawatan) === Personel::JAWATAN_PPKJ) {
            return self::KATEGORI_SUB;
        }

        $nombor = Personel::nomborGred($gred);

        return $nombor === null || $nombor >= Personel::GRED_DIKECUALIKAN
            ? self::KATEGORI_DIKECUALIKAN
            : self::KATEGORI_LAYAK;
    }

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

    /** Boleh dapat akaun baru dalam users ketika log masuk kali pertama */
    public function bolehDapatAkaun(): bool
    {
        return $this->kategori !== self::KATEGORI_DIKECUALIKAN;
    }
}
