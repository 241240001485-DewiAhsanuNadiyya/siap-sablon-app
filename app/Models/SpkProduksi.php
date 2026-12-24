<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpkProduksi extends Model
{
    protected $table = 'spk_produksi';

    protected $fillable = [
        'nomor_spk', 'pesanan_id', 'pesanan_detail_id', 'kepala_produksi_id', 'progres_persen',
        'status_spk', 'versi_spk', 'status_desain', 'instruksi_khusus', 'warna_kain',
        'jenis_tinta', 'posisi_sablon', 'jumlah_warna_screen', 'mockup_url',
        'mulai_pada', 'selesai_pada',
    ];

    protected $casts = [
        'mulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function kepalaProduksi()
    {
        return $this->belongsTo(User::class, 'kepala_produksi_id');
    }

    public function tahapanLog()
    {
        return $this->hasMany(SpkTahapanLog::class, 'spk_id');
    }

    public function detail()
    {
        return $this->belongsTo(PesananDetail::class, 'pesanan_detail_id');
    }

    public function logBaca()
    {
        return $this->hasMany(LogBacaSpk::class, 'spk_id');
    }

    public function logRevisi()
    {
        return $this->hasMany(LogRevisiSpk::class, 'spk_id');
    }

    public function logProgres()
    {
        return $this->hasMany(LogProgresSpk::class, 'spk_id');
    }
}