<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanLoyalty extends Model
{
    protected $table = 'aturan_loyalty';

    protected $fillable = [
        'is_active', 'syarat_minimal_qty', 'nominal_per_poin', 'nilai_tukar_per_poin', 'masa_berlaku_hari',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'nominal_per_poin' => 'decimal:2',
        'nilai_tukar_per_poin' => 'decimal:2',
    ];
}