<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;

/**
 * Pegawai yang dikecualikan secara manual oleh Admin/Superadmin (halaman Lantikan).
 */
class PengecualianBertugas extends Model
{
    use Diaudit;

    protected string $modulAudit = 'pengecualian';

    protected $table = 'pengecualian_bertugas';

    public function labelAudit(): string
    {
        return (string) $this->nama;
    }

    protected $fillable = ['nokp', 'nama', 'dikecualikan_oleh'];

    /** @var array<string, true>|null No. KP dikecualikan (cache sepanjang satu request) */
    private static ?array $senarai = null;

    public static function adakah(string $nokp): bool
    {
        self::$senarai ??= array_fill_keys(self::pluck('nokp')->all(), true);

        return isset(self::$senarai[$nokp]);
    }

    public static function kosongkanCache(): void
    {
        self::$senarai = null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::kosongkanCache());
        static::deleted(fn () => self::kosongkanCache());
    }
}
