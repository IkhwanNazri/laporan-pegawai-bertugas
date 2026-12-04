<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

// use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable ;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'no_ic',
        'password',
        'bahagian_id',
        'role'
    ];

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
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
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
