<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kad tersuai pada papan pemuka. Dipaparkan dengan kunci "kad:<id>" dalam susunan_papan pengguna.
 * Soft delete: kad dipadam masuk senarai "Kad dipadam" dan boleh dikembalikan atau dipadam kekal.
 */
class KadPapan extends Model
{
    use SoftDeletes;

    public const IKON = ['nota', 'loceng', 'kalendar', 'laporan', 'pautan', 'bintang', 'amaran', 'telefon'];

    public const WARNA = ['ungu', 'biru', 'hijau', 'kuning', 'jambu', 'merah', 'gelap'];

    protected $fillable = ['user_id', 'tajuk', 'teks', 'ikon', 'warna', 'pautan'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
