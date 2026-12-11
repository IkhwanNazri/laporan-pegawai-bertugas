<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Concerns\Diaudit;

class LaporanBertugas extends Model
{
    use HasUuids, Diaudit;

    protected string $modulAudit = 'laporan';

    public function labelAudit(): string
    {
        return (string) $this->kod_laporan;
    }


    protected $table = 'laporan_bertugas';

    protected $fillable = [
        'kod_laporan', 'jadual_id', 'ulasan', 'masa_tandatangan','senarai_semak','status_pengesahan','ulasan_ppkj','status_tindakan_pka',
        'nama_pegawai_terakhir', 'catatan_tambahan',
    ];

    protected $casts = [
        'masa_tandatangan' => 'datetime',
          'senarai_semak' => 'array',
    ];

    /** PKA: hanya laporan bagi jadual bahagian di aras sendiri */
    public function scopeSkopPka($query)
    {
        return auth()->user()?->bahagianIdsDiurus() === null
            ? $query
            : $query->whereHas('jadual', fn ($q) => $q->skopPka());
    }

    public function jadual()
    {
        return $this->belongsTo(Jadual::class, 'jadual_id');
    }

    public function senaraiSemak()
    {
        return $this->hasMany(SenaraiSemak::class, 'laporan_id');
    }

    // public function bahagianB()
    // {
    //     return $this->hasOne(LaporanBahagianB::class, 'laporan_id');
    // }

    public function pengesahan()
    {
        return $this->hasOne(Pengesahan::class, 'laporan_id');
    }
}
