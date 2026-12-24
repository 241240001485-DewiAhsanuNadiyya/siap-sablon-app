<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiKasAlokasi extends Model
{
    protected $table = 'transaksi_kas_alokasi';

    protected $fillable = [
        'transaksi_kas_id', 'pesanan_id', 'kelompok_biaya', 'qty_acuan', 'nominal_alokasi',
    ];

    protected $casts = ['nominal_alokasi' => 'decimal:2'];

    public function transaksiKas()
    {
        return $this->belongsTo(TransaksiKas::class, 'transaksi_kas_id');
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
