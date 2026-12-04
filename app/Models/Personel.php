<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sumber asal data pegawai (DB personel, jadual pegawais).
 * Hanya dibaca oleh `php artisan pegawai:segerak`; sistem guna model Pegawai.
 */
class Personel extends Model
{
    protected $connection = 'personel';

    protected $table = 'pegawais';

    protected $guarded = [];

    /**
     * Cari bahagian pegawai dalam sistem ini (jadual bahagians).
     * Jika belum wujud, cipta dari jadual bahagian dalam DB personel.
     */
    public function bahagianSistem(): ?Bahagian
    {
        $asal = DB::connection('personel')->table('bahagian')->find($this->bahagian_id);

        if (! $asal) {
            return null;
        }

        $nama = Str::upper(trim($asal->bahagian));

        $bahagian = Bahagian::whereRaw('UPPER(nama_bahagian) = ?', [$nama])->first();

        if ($bahagian) {
            return $bahagian;
        }

        $kod = Str::upper(trim($asal->singkatan ?: 'BHG'.$asal->id));
        if (Bahagian::where('kod_bahagian', $kod)->exists()) {
            $kod .= '-'.$asal->id;
        }

        return Bahagian::create(['kod_bahagian' => $kod, 'nama_bahagian' => $nama]);
    }
}
