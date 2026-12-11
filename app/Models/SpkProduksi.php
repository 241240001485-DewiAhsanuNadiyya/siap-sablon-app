<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpkProduksi extends Model
{
    protected $table = 'spk_produksi';

    protected $fillable = [
        'nomor_spk', 'pesanan_id', 'kepala_produksi_id', 'progres_persen',
        'status_spk', 'instruksi_khusus', 'mulai_pada', 'selesai_pada',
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
}