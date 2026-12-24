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
        'syarat_minimal_qty' => 'integer',
        'nominal_per_poin' => 'decimal:2',
        'nilai_tukar_per_poin' => 'decimal:2',
        'masa_berlaku_hari' => 'integer',
    ];

    public function isConfigured(): bool
    {
        return $this->syarat_minimal_qty > 0
            && $this->nominal_per_poin > 0
            && $this->nilai_tukar_per_poin > 0
            && $this->masa_berlaku_hari > 0;
    }
}