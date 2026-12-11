<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Concerns\Diaudit;

class Jadual extends Model
{
    use HasUuids, Diaudit;

    protected string $modulAudit = 'jadual';

    /** Status e-mel direkod sebagai tindakan 'hantar_emel' secara berasingan */
    protected array $abaikanAudit = ['emel_status', 'emel_dihantar_ke', 'emel_dihantar_pada', 'emel_bilangan'];

    public function labelAudit(): string
    {
        $tarikh = $this->jenis === 'mingguan' && $this->tarikh_mula
            ? "{$this->tarikh_mula} hingga {$this->tarikh_tamat}"
            : (string) $this->tarikh;

        return trim(($this->pegawai?->name ?? '') . " ({$this->jenis}, {$tarikh}, Aras {$this->aras})");
    }

    protected $fillable = [
        'bahagian_id', 'user_id', 'tarikh', 'aras', 'pegawai_ganti_id', 'no_telefon','jenis','tarikh_mula','tarikh_tamat',
        'emel_status', 'emel_dihantar_ke', 'emel_dihantar_pada', 'emel_bilangan', 'peringatan_auto_pada',
    ];

    protected $casts = [
        'emel_dihantar_pada' => 'datetime',
        'peringatan_auto_pada' => 'datetime',
    ];

    /** PKA: hanya jadual bagi bahagian di aras sendiri. Peranan lain: semua. */
    public function scopeSkopPka($query)
    {
        $ids = auth()->user()?->bahagianIdsDiurus();

        return $ids === null ? $query : $query->whereIn('bahagian_id', $ids);
    }

    public function bahagian()
    {
        return $this->belongsTo(Bahagian::class, 'bahagian_id');
    }

    public function pegawai()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pegawaiGanti()
    {
        return $this->belongsTo(User::class, 'pegawai_ganti_id');
    }

    public function laporan()
    {
        return $this->hasOne(LaporanBertugas::class, 'jadual_id');
    }
}
