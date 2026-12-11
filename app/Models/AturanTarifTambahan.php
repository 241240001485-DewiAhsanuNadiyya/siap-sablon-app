<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanTarifTambahan extends Model
{
    protected $table = 'aturan_tarif_tambahan';

    protected $fillable = [
        'nama_aturan', 'tipe_aturan', 'batas_gratis', 'tarif_per_pcs', 'is_active',
    ];

    protected $casts = [
        'tarif_per_pcs' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}