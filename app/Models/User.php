<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'pin', 'role', 'is_active',
    ];

    protected $hidden = [
        'password', 'pin', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function pesananDibuat()
    {
        return $this->hasMany(Pesanan::class, 'user_id');
    }

    public function spkDipimpin()
    {
        return $this->hasMany(SpkProduksi::class, 'kepala_produksi_id');
    }

    public function logTahapanDikerjakan()
    {
        return $this->hasMany(SpkTahapanLog::class, 'operator_id');
    }
}