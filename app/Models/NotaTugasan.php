<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaTugasan extends Model
{
    public const STATUS = ['belum', 'sedang', 'siap'];

    public const WARNA = ['kuning', 'jambu', 'biru', 'hijau', 'ungu'];

    protected $fillable = ['user_id', 'tajuk', 'butiran', 'status', 'warna', 'siap_pada'];

    protected $casts = ['siap_pada' => 'datetime'];
}
