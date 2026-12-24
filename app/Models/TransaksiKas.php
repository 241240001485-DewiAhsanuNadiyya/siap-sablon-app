<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiKas extends Model
{
    protected $table = 'transaksi_kas';

    protected $fillable = [
        'user_id', 'pesanan_id', 'pembayaran_id', 'jenis_kas',
        'metode_pembayaran', 'status_verifikasi', 'kelompok_biaya', 'diverifikasi_oleh',
        'diverifikasi_pada', 'claim_pin_confirmed_at',
        'kategori_kas', 'nominal', 'tanggal_transaksi', 'keterangan', 'bukti_nota',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_transaksi' => 'date',
        'diverifikasi_pada' => 'datetime',
        'claim_pin_confirmed_at' => 'datetime',
    ];

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function alokasi()
    {
        return $this->hasMany(TransaksiKasAlokasi::class, 'transaksi_kas_id');
    }
}