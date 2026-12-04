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

    /** Garis panduan perenggan 6: gred 48 ke atas dikecualikan daripada bertugas */
    public const GRED_DIKECUALIKAN = 48;

    /**
     * Nombor gred daripada teks gred personel.
     * Cth. "M48 (M) KUPJ" -> 48, "FT22 (TBK)" -> 22, "54(K)" -> 54.
     * Gred tanpa nombor (cth. "UTAMA C", "JUSA") -> null (gred kanan).
     */
    public static function nomborGred(?string $gred): ?int
    {
        if (preg_match('/\d+/', (string) $gred, $m)) {
            return (int) $m[0];
        }

        // Staf kontrak direkod ikut kelayakan akademik: anggaran gred setara
        return match (Str::upper(trim((string) $gred))) {
            'SPM' => 19,
            'DIPLOMA' => 29,
            'IJAZAH' => 41,
            default => null,
        };
    }

    /** Gred 48 ke atas (atau gred kanan tanpa nombor): dikecualikan secara automatik */
    public function dikecualikanIkutGred(): bool
    {
        $nombor = self::nomborGred($this->gred);

        return $nombor === null || $nombor >= self::GRED_DIKECUALIKAN;
    }

    /** Layak dijadualkan / dipilih dalam borang jadual & laporan */
    public function layakBertugas(): bool
    {
        return (int) $this->stat_pegawai === 1
            && ! $this->dikecualikanIkutGred()
            && ! PengecualianBertugas::adakah((string) $this->nokp);
    }

    /**
     * Akaun sistem bagi pegawai ini; dicipta jika belum wujud
     * (sama seperti log masuk kali pertama).
     */
    public function penggunaSistem(): User
    {
        $user = User::where('no_ic', $this->nokp)->first();

        if (! $user) {
            $user = User::create([
                'name' => $this->name,
                'no_ic' => $this->nokp,
                'password' => Str::random(40),
                'role' => $this->roleSistem(),
                'bahagian_id' => $this->bahagianSistem()?->id,
            ]);
        }

        return $user;
    }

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
