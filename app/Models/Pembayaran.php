<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'pesanan_id', 'user_id', 'jenis_bayar', 'metode_bayar',
        'nominal', 'tanggal_bayar', 'bukti_transfer',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_bayar' => 'datetime',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaksiKas()
    {
        return $this->hasOne(TransaksiKas::class, 'pembayaran_id');
    }
}