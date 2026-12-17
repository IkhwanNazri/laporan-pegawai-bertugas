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
        'kod_laporan', 'jadual_id', 'tarikh_laporan', 'dihantar_oleh', 'dihantar_pada', 'ulasan', 'masa_tandatangan','senarai_semak','status_pengesahan','ulasan_ppkj','tindakan_ppkj','status_tindakan_pka',
        'nama_pegawai_terakhir', 'catatan_tambahan',
    ];

    protected $casts = [
        'masa_tandatangan' => 'datetime',
        'tarikh_laporan' => 'date:Y-m-d',
        'dihantar_pada' => 'datetime',
          'senarai_semak' => 'array',
    ];

    /** PKA: hanya laporan bagi jadual bahagian di aras sendiri */
    public function scopeSkopPka($query)
    {
        return auth()->user()?->bahagianIdsDiurus() === null
            ? $query
            : $query->whereHas('jadual', fn ($q) => $q->skopPka());
    }

    /** Senarai semak Bahagian A (Lampiran C). Sama seperti resources/js/Pages/Laporan/senaraiSemak.js */
    public const SENARAI_SEMAK = [
        1 => ['Semua pegawai telah meninggalkan pejabat pada jam 6.00 petang', null],
        2 => ['Pegawai bekerja lebih masa (selepas jam 6.00 petang)', null],
        3 => ['Pintu dikunci', ['Pintu kecemasan', 'Pintu bilik pegawai', 'Bilik lain (stor/fail)']],
        4 => ['Suis ruang gunasama dimatikan', ['Lampu gunasama', 'Mesin fotostat/pejabat']],
        5 => ['Workstation', ['Suis komputer dimatikan', 'Dokumen terperingkat tidak di atas meja']],
        6 => ['Bilik mesyuarat', ['Suis elektrik dimatikan', 'Peralatan makan/minum dikemaskan']],
        7 => ['Bilik pantry', ['Paip air ditutup', 'Suis peralatan elektrik dimatikan']],
    ];

    /**
     * Isu = perkara senarai semak yang ditanda X (tidak patuh). Perkara 2 (kerja lebih masa) ialah
     * makluman, bukan pematuhan, jadi tidak dikira sebagai isu.
     *
     * @return array<int, array{perkara: string, catatan: ?string}>
     */
    public function isu(): array
    {
        $status = $this->senarai_semak['status'] ?? [];
        $catatan = $this->senarai_semak['catatan'] ?? [];
        $isu = [];
        foreach (self::SENARAI_SEMAK as $bil => [$tajuk, $sub]) {
            if ($bil === 2) {
                continue;
            }
            foreach ($sub ? array_keys($sub) : [null] as $i) {
                $nilai = $i === null ? ($status[$bil] ?? null) : ($status[$bil][$i] ?? null);
                if (is_string($nilai) && strtoupper($nilai) === 'X') {
                    $isu[] = [
                        'perkara' => $i === null ? $tajuk : "{$tajuk}: {$sub[$i]}",
                        'catatan' => $i === null ? ($catatan[$bil] ?? null) : ($catatan[$bil][$i] ?? null),
                    ];
                }
            }
        }

        return $isu;
    }

    /** Draf: disimpan oleh pegawai / wakil tetapi belum dihantar kepada PPKJ (tidak dilihat PKA/PPKJ) */
    public const DRAF = 'draf';

    /** Laporan yang telah dihantar (bukan draf) */
    public function scopeDihantar($query)
    {
        return $query->where('status_pengesahan', '!=', self::DRAF);
    }

    public function penghantar()
    {
        return $this->belongsTo(User::class, 'dihantar_oleh');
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
