<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Concerns\Diaudit;
use App\Models\User;

class Bahagian extends Model
{
    use HasUuids, Diaudit;

    protected string $modulAudit = 'bahagian';

    protected $table = 'bahagians';

    public function labelAudit(): string
    {
        return (string) $this->nama_bahagian;
    }
    protected $fillable = ['kod_bahagian', 'nama_bahagian', 'aras'];

    public function users()
    {
        return $this->hasMany(User::class, 'bahagian_id');
    }

    public function jaduals()
    {
        return $this->hasMany(Jadual::class, 'bahagian_id');
    }
}
