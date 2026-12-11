<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Jejak audit sistem. Rekod hanya ditambah melalui LogAudit::rekod(); tidak boleh diubah atau dipadam.
 */
class LogAudit extends Model
{
    public const UPDATED_AT = null;

    public const LABEL_TINDAKAN = [
        'cipta' => 'Cipta',
        'kemas_kini' => 'Kemas kini',
        'padam' => 'Padam',
        'log_masuk' => 'Log masuk',
        'log_keluar' => 'Log keluar',
        'log_masuk_gagal' => 'Log masuk gagal',
        'hantar_emel' => 'Hantar e-mel',
        'lantik' => 'Lantik',
        'gugur_lantikan' => 'Gugur lantikan',
        'kecualikan' => 'Kecualikan',
        'batal_kecuali' => 'Batal pengecualian',
        'minta_pengaktifan' => 'Minta pengaktifan',
        'tetapkan_kata_laluan' => 'Tetapkan kata laluan',
        'tukar_kata_laluan' => 'Tukar kata laluan',
        'reset_kata_laluan' => 'Reset kata laluan',
        'tukar_peranan' => 'Tukar peranan',
        'muat_naik_surat' => 'Muat naik surat lantikan',
        'sahkan_surat' => 'Pengesahan surat lantikan',
        'pilih_pengganti' => 'Pilih pegawai pengganti',
        'jana_surat' => 'Jana surat lantikan',
    ];

    public const LABEL_MODUL = [
        'auth' => 'Log Masuk',
        'jadual' => 'Jadual',
        'laporan' => 'Laporan',
        'pengguna' => 'Pengguna',
        'bahagian' => 'Bahagian',
        'lantikan' => 'Lantikan',
        'pengecualian' => 'Pengecualian',
        'templat_surat' => 'Templat Surat',
    ];

    protected $guarded = [];

    protected $casts = [
        'nilai_lama' => 'array',
        'nilai_baru' => 'array',
        'created_at' => 'datetime',
    ];

    public static function rekod(
        string $tindakan,
        string $modul,
        ?string $keterangan = null,
        ?Model $subjek = null,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?User $pengguna = null,
    ): void {
        $pengguna ??= Auth::user();
        $request = app()->runningInConsole() ? null : request();

        try {
            static::create([
                'user_id' => $pengguna?->id,
                'nama_pengguna' => $pengguna?->name ?? (app()->runningInConsole() ? 'Sistem (konsol)' : null),
                'peranan' => $pengguna?->role,
                'tindakan' => $tindakan,
                'modul' => $modul,
                'subjek_jenis' => $subjek ? class_basename($subjek) : null,
                'subjek_id' => $subjek?->getKey() !== null ? (string) $subjek->getKey() : null,
                'keterangan' => $keterangan ? mb_substr($keterangan, 0, 500) : null,
                'nilai_lama' => $nilaiLama ?: null,
                'nilai_baru' => $nilaiBaru ?: null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            ]);
        } catch (\Throwable $e) {
            // Kegagalan log tidak boleh menggagalkan tindakan pengguna
            report($e);
        }
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log audit tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Log audit tidak boleh dipadam.'));
    }
}
