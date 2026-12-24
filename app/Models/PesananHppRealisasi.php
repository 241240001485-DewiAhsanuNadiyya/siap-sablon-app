<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananHppRealisasi extends Model
{
    protected $table = 'pesanan_hpp_realisasi';

    protected $fillable = [
        'pesanan_id', 'komponen_hpp_id', 'nama_komponen_snapshot',
        'kelompok_biaya', 'sumber_data', 'nominal_estimasi', 'nominal_aktual', 'keterangan',
    ];

    protected $casts = [
        'nominal_estimasi' => 'decimal:2',
        'nominal_aktual' => 'decimal:2',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function komponenHpp()
    {
        return $this->belongsTo(KomponenHpp::class, 'komponen_hpp_id');
    }
}