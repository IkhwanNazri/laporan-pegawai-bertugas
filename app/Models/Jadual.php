<?php

namespace App\Models;

use Carbon\Carbon;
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

    /**
     * Laporan terkini (kod lama yang menganggap satu laporan bagi setiap jadual).
     * Jadual mingguan ada satu laporan bagi setiap hari bekerja: guna laporans().
     */
    public function laporan()
    {
        return $this->hasOne(LaporanBertugas::class, 'jadual_id')->latestOfMany('tarikh_laporan');
    }

    /** Semua laporan jadual ini (harian: 1, mingguan: satu bagi setiap hari bekerja) */
    public function laporans()
    {
        return $this->hasMany(LaporanBertugas::class, 'jadual_id')->orderBy('tarikh_laporan');
    }

    /** Hari yang perlu dilaporkan (Y-m-d): harian = tarikh jadual; mingguan = Isnin-Jumaat dalam julat */
    public function hariBertugas(): array
    {
        if ($this->jenis !== 'mingguan' || ! $this->tarikh_mula) {
            return [Carbon::parse($this->tarikh)->toDateString()];
        }

        $hari = [];
        for ($d = Carbon::parse($this->tarikh_mula); $d->lte(Carbon::parse($this->tarikh_tamat ?? $this->tarikh_mula)); $d->addDay()) {
            if ($d->isWeekday()) {
                $hari[] = $d->toDateString();
            }
        }

        return $hari ?: [Carbon::parse($this->tarikh_mula)->toDateString()];
    }

    /** Hari bertugas yang sudah ada laporan (Y-m-d) */
    public function hariSudahLapor(): array
    {
        $laporans = $this->relationLoaded('laporans') ? $this->laporans : $this->laporans()->get(['id', 'jadual_id', 'tarikh_laporan']);

        return $laporans->map(fn ($l) => Carbon::parse($l->tarikh_laporan)->toDateString())->all();
    }

    /** Hari bertugas yang belum ada laporan (Y-m-d) */
    public function hariBelumLapor(): array
    {
        return array_values(array_diff($this->hariBertugas(), $this->hariSudahLapor()));
    }

    /**
     * Hari yang boleh dilaporkan sekarang: belum dilaporkan dan bukan hari akan datang
     * (laporan diserahkan pada hari bertugas atau selewat-lewatnya pagi hari berikutnya).
     */
    public function hariBolehLapor(): array
    {
        $hariIni = now()->toDateString();

        return array_values(array_filter($this->hariBelumLapor(), fn ($t) => $t <= $hariIni));
    }
}
