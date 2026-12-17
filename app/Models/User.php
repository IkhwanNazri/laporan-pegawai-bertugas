<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

// use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Concerns\Diaudit;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, Diaudit;

    protected string $modulAudit = 'pengguna';

    public function labelAudit(): string
    {
        return (string) $this->name;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'avatar',
        'no_ic',
        'password',
        'bahagian_id',
        'aras',
        'sayap',
        'role',
        'susunan_papan',
        'tetapan_peringatan',
        'diaktifkan_pada',
        'kata_laluan_ditukar_pada',
        'kata_laluan_tamat_pada',
        'kata_laluan_dijana',
        'wajib_tukar_kata_laluan',
    ];

    /** Kata laluan pilihan pengguna perlu ditukar selepas tempoh ini (hari) */
    public const TEMPOH_KATA_LALUAN_HARI = 90;

    /** Kata laluan dijana sistem (e-mel pengaktifan) mesti ditukar dalam tempoh ini (hari) */
    public const TEMPOH_KATA_LALUAN_DIJANA_HARI = 30;

    /** Amaran dipaparkan bermula sekian hari sebelum kata laluan tamat */
    public const AMARAN_KATA_LALUAN_HARI = 7;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /**
     * Bahagian yang boleh diurus oleh pengguna ini.
     * PKA: hanya bahagian di aras sendiri (kosong jika aras belum ditetapkan).
     * Peranan lain: null (tiada sekatan).
     */
    public function suratLantikan()
    {
        return $this->hasMany(SuratLantikan::class);
    }

    /** Kad tersuai papan pemuka (Tetapan) */
    public function kadPapan()
    {
        return $this->hasMany(KadPapan::class);
    }

    /** Peranan yang ada menu Tetapan, kad tersuai & kad aktiviti di sidebar */
    public function bolehTetapan(): bool
    {
        return in_array($this->role, ['pegawai_keselamatan_aras', 'admin'], true);
    }

    /** Tetapan peringatan automatik PKA (digabung dengan nilai lalai) */
    public const PERINGATAN_LALAI = ['aktif' => false, 'hari_sebelum' => 1, 'masa' => '16:00', 'terakhir' => null];

    public function peringatanAuto(): array
    {
        return array_merge(self::PERINGATAN_LALAI, $this->tetapan_peringatan ?? []);
    }

    public function bahagianIdsDiurus(): ?array
    {
        if ($this->role !== 'pegawai_keselamatan_aras') {
            return null;
        }

        return $this->aras
            ? Bahagian::where('aras', $this->aras)->pluck('id')->all()
            : [];
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'diaktifkan_pada' => 'datetime',
            'kata_laluan_ditukar_pada' => 'datetime',
            'kata_laluan_tamat_pada' => 'datetime',
            'kata_laluan_dijana' => 'boolean',
            'susunan_papan' => 'array',
            'tetapan_peringatan' => 'array',
            'wajib_tukar_kata_laluan' => 'boolean',
        ];
    }

    // ---------------- Pengaktifan & kata laluan ----------------

    /** Sudah log masuk sekurang-kurangnya sekali dengan kata laluan sah */
    public function sudahAktif(): bool
    {
        return $this->diaktifkan_pada !== null;
    }

    /** Sudah ada kata laluan yang boleh digunakan (dijana & dihantar, atau ditetapkan) */
    public function adaKataLaluan(): bool
    {
        return $this->diaktifkan_pada !== null || $this->kata_laluan_tamat_pada !== null;
    }

    /** Baki hari sebelum kata laluan tamat (negatif = sudah tamat) */
    public function bakiHariKataLaluan(): int
    {
        $tamat = $this->kata_laluan_tamat_pada
            ?? ($this->kata_laluan_ditukar_pada ?? $this->diaktifkan_pada ?? now())->copy()->addDays(self::TEMPOH_KATA_LALUAN_HARI);

        return (int) floor(now()->diffInDays($tamat, false));
    }

    /**
     * Jana kata laluan rawak untuk dihantar ke e-mel (pengaktifan / lupa kata laluan).
     * Sah 30 hari; pengguna diminta menukar kepada kata laluan sendiri.
     */
    public function janaKataLaluan(): string
    {
        // Tanpa aksara mengelirukan (0/O, 1/l/I) supaya mudah disalin
        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        do {
            $kataLaluan = collect(range(1, 10))->map(fn () => $abjad[random_int(0, strlen($abjad) - 1)])->implode('');
        } while (! preg_match('/[A-Za-z]/', $kataLaluan) || ! preg_match('/\d/', $kataLaluan));

        $this->forceFill([
            'password' => $kataLaluan,
            'kata_laluan_ditukar_pada' => now(),
            'kata_laluan_tamat_pada' => now()->addDays(self::TEMPOH_KATA_LALUAN_DIJANA_HARI),
            'kata_laluan_dijana' => true,
            'wajib_tukar_kata_laluan' => false,
        ])->save();

        return $kataLaluan;
    }

    /** Mesti tukar sebelum boleh guna sistem: kata laluan sementara atau sudah tamat tempoh */
    public function mestiTukarKataLaluan(): bool
    {
        return $this->wajib_tukar_kata_laluan || $this->bakiHariKataLaluan() < 0;
    }

    /** Simpan kata laluan baharu yang dipilih sendiri oleh pengguna */
    public function tetapkanKataLaluan(string $kataLaluan, bool $sementara = false): void
    {
        $this->forceFill([
            'password' => $kataLaluan,
            'diaktifkan_pada' => $this->diaktifkan_pada ?? now(),
            'kata_laluan_ditukar_pada' => now(),
            'kata_laluan_tamat_pada' => now()->addDays(self::TEMPOH_KATA_LALUAN_HARI),
            'kata_laluan_dijana' => false,
            'wajib_tukar_kata_laluan' => $sementara,
        ])->save();
    }

    /** Cap jari kata laluan semasa: pautan pengaktifan jadi tidak sah selepas kata laluan berubah */
    public function capKataLaluan(): string
    {
        return substr(hash_hmac('sha256', (string) $this->password, (string) config('app.key')), 0, 20);
    }

    /** E-mel disorok untuk paparan: ikhwan@x.gov.my -> ik****@x.gov.my */
    public static function sorokEmel(string $emel): string
    {
        [$nama, $domain] = array_pad(explode('@', $emel, 2), 2, '');

        return mb_substr($nama, 0, 2) . str_repeat('*', max(mb_strlen($nama) - 2, 3)) . '@' . $domain;
    }
    public function bahagian()
    {
        return $this->belongsTo(Bahagian::class, 'bahagian_id');
    }

    /**
     * Rekod pegawai dalam jadual pegawais sistem (pegawais.nokp = users.no_ic).
     * Nama `personel` dikekalkan kerana banyak kod sedia ada guna $user->personel.
     */
    public function personel()
    {
        return $this->belongsTo(Pegawai::class, 'no_ic', 'nokp');
    }

    /**
     * E-mel sebenar untuk dihantar: utamakan e-mel dalam rekod pegawai,
     * jika tiada guna e-mel akaun sistem.
     */
    public function emailRasmi(): ?string
    {
        return $this->personel?->email ?: $this->email;
    }

    /** Notifikasi e-mel (saluran 'mail') dihantar ke e-mel rasmi, bukan users.email yang mungkin kosong */
    public function routeNotificationForMail($notification = null): ?string
    {
        return $this->emailRasmi();
    }

    /**
     * Bahagian pegawai: dari akaun sistem, atau dari DB personel (dan simpan).
     */
    public function bahagianRasmi(): ?Bahagian
    {
        if ($this->bahagian_id && $this->bahagian) {
            return $this->bahagian;
        }

        $bahagian = $this->personel?->bahagianSistem();
        if ($bahagian) {
            $this->update(['bahagian_id' => $bahagian->id]);
            $this->setRelation('bahagian', $bahagian);
        }

        return $bahagian;
    }

    public function jadualTugas()
    {
        return $this->hasMany(Jadual::class, 'user_id');
    }

    public function jadualGanti()
    {
        return $this->hasMany(Jadual::class, 'pegawai_ganti_id');
    }
}
