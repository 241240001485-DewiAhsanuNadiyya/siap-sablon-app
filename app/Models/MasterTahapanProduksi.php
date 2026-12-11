<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterTahapanProduksi extends Model
{
    protected $table = 'master_tahapan_produksi';

    protected $fillable = [
        'urutan', 'nama_tahapan', 'bobot_persen', 'berlaku_maklun', 'status_publik_label', 'is_active',
    ];

    protected $casts = [
        'berlaku_maklun' => 'boolean',
        'is_active' => 'boolean',
    ];
}