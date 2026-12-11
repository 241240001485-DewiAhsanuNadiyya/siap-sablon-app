<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KatalogHarga extends Model
{
    protected $table = 'katalog_harga';

    protected $fillable = [
        'kategori_id', 'nama_paket', 'jenis_kain', 'model_lengan', 'ukuran', 'harga_jual', 'hpp_kain', 'is_active',
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'hpp_kain' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_id');
    }
}