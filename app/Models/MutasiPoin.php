<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiPoin extends Model
{
    protected $table = 'mutasi_poin';

    protected $fillable = [
        'pelanggan_id', 'pesanan_id', 'jenis_mutasi', 'jumlah_poin', 'keterangan',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}