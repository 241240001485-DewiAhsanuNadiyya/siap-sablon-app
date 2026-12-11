<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpkTahapanLog extends Model
{
    protected $table = 'spk_tahapan_log';

    protected $fillable = [
        'spk_id', 'tahapan_id', 'operator_id', 'status',
        'foto_bukti', 'catatan_operator', 'waktu_mulai', 'waktu_selesai',
    ];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function spk()
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_id');
    }

    public function tahapan()
    {
        return $this->belongsTo(MasterTahapanProduksi::class, 'tahapan_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}