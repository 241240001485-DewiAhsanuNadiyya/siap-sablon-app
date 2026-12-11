<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $fillable = [
        'nama_pelanggan', 'no_whatsapp', 'instansi_komunitas', 'saldo_poin', 'poin_kadaluarsa_pada',
    ];

    protected $casts = [
        'poin_kadaluarsa_pada' => 'date',
    ];

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'pelanggan_id');
    }

    public function mutasiPoin()
    {
        return $this->hasMany(MutasiPoin::class, 'pelanggan_id');
    }
}