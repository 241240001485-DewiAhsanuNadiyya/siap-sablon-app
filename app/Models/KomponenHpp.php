<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomponenHpp extends Model
{
    protected $table = 'komponen_hpp';

    protected $fillable = [
        'nama_komponen', 'kelompok_biaya', 'satuan_hitung', 'nilai_biaya', 'berlaku_maklun', 'is_active',
    ];

    protected $casts = [
        'nilai_biaya' => 'decimal:2',
        'berlaku_maklun' => 'boolean',
        'is_active' => 'boolean',
    ];
}