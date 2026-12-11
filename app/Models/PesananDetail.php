<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananDetail extends Model
{
    protected $table = 'pesanan_detail';

    protected $fillable = [
        'pesanan_id', 'katalog_id', 'nama_artikel', 'warna_kain',
        'qty', 'jumlah_warna', 'jumlah_sisi', 'harga_dasar_satuan',
        'biaya_tambahan_satuan', 'harga_akhir_satuan', 'subtotal_item',
        'hpp_kain_snapshot', 'file_mockup_desain', 'catatan_sablon',
    ];

    protected $casts = [
        'harga_dasar_satuan' => 'decimal:2',
        'biaya_tambahan_satuan' => 'decimal:2',
        'harga_akhir_satuan' => 'decimal:2',
        'subtotal_item' => 'decimal:2',
        'hpp_kain_snapshot' => 'decimal:2',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function katalog()
    {
        return $this->belongsTo(KatalogHarga::class, 'katalog_id');
    }

    public function tarifTambahan()
    {
        return $this->hasMany(PesananDetailTarif::class, 'pesanan_detail_id');
    }
}