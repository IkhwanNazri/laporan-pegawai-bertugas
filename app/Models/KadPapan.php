<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kad tersuai pada papan pemuka. Dipaparkan dengan kunci "kad:<id>" dalam susunan_papan pengguna.
 */
class KadPapan extends Model
{
    public const IKON = ['nota', 'loceng', 'kalendar', 'laporan', 'pautan', 'bintang', 'amaran', 'telefon'];

    public const WARNA = ['ungu', 'biru', 'hijau', 'kuning', 'jambu', 'merah', 'gelap'];

    protected $fillable = ['user_id', 'tajuk', 'teks', 'ikon', 'warna', 'pautan'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
