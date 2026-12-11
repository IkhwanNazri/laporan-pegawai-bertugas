<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratLantikan extends Model
{
    public const DISK = 'local';

    /** Jenis fail yang boleh dimuat turun */
    public const FAIL = ['lantikan', 'pengesahan'];

    protected $guarded = [];

    protected $casts = ['disahkan_pada' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function status(): string
    {
        return $this->disahkan_pada ? 'disahkan' : 'menunggu';
    }

    /** Data ringkas untuk paparan */
    public function ringkasan(): array
    {
        return [
            'id' => $this->id,
            'jenis' => $this->jenis,
            'status' => $this->status(),
            'nama_fail_lantikan' => $this->nama_fail_lantikan,
            'nama_fail_pengesahan' => $this->nama_fail_pengesahan,
            'dimuat_naik_pada' => $this->updated_at?->format('d/m/Y h:i A'),
            'disahkan_pada' => $this->disahkan_pada?->format('d/m/Y h:i A'),
            'url_lantikan' => route('surat-lantikan.muat-turun', [$this->id, 'lantikan']),
            'url_pengesahan' => $this->fail_pengesahan ? route('surat-lantikan.muat-turun', [$this->id, 'pengesahan']) : null,
            'lihat_lantikan' => route('surat-lantikan.lihat', [$this->id, 'lantikan']),
            'lihat_pengesahan' => $this->fail_pengesahan ? route('surat-lantikan.lihat', [$this->id, 'pengesahan']) : null,
            'imej_lantikan' => (bool) preg_match('/\.(jpe?g|png)$/i', (string) $this->fail_lantikan),
        ];
    }
}
