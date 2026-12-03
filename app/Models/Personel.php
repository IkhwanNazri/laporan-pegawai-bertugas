<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Personel extends Model
{
    protected $connection = 'personel';

    protected $table = 'pegawais';

    protected $guarded = [];

    public const JAWATAN_PPKJ = 'Setiausaha Bahagian';

    /**
     * Role automatik ikut jawatan:
     * - Setiausaha Bahagian  -> PPKJ
     * - Yang lain            -> Pegawai Bertugas
     */
    public function roleSistem(): string
    {
        if (trim($this->jawatan) === self::JAWATAN_PPKJ) {
            return 'penolong_pegawai_keselamatan_jabatan';
        }

        return 'pegawai_bertugas';
    }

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
