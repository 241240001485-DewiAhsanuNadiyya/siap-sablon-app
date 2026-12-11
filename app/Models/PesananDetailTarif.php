<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananDetailTarif extends Model
{
    protected $table = 'pesanan_detail_tarif';

    protected $fillable = [
        'pesanan_detail_id', 'aturan_tarif_id', 'jumlah_kena_tarif',
        'tarif_satuan_snapshot', 'total_biaya_tambahan',
    ];

    protected $casts = [
        'tarif_satuan_snapshot' => 'decimal:2',
        'total_biaya_tambahan' => 'decimal:2',
    ];

    public function pesananDetail()
    {
        return $this->belongsTo(PesananDetail::class, 'pesanan_detail_id');
    }

    public function aturanTarif()
    {
        return $this->belongsTo(AturanTarifTambahan::class, 'aturan_tarif_id');
    }
}