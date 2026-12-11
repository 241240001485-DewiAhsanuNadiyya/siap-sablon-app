<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriProduk extends Model
{
    protected $table = 'kategori_produk';

    protected $fillable = [
        'nama_kategori', 'butuh_kain_ukuran', 'is_active',
    ];

    protected $casts = [
        'butuh_kain_ukuran' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function katalogHarga()
    {
        return $this->hasMany(KatalogHarga::class, 'kategori_id');
    }
}