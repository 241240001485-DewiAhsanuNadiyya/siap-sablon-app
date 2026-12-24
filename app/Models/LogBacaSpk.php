<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogBacaSpk extends Model
{
    protected $table = 'log_baca_spk';

    protected $fillable = ['spk_id', 'user_id', 'versi_spk', 'dibaca_pada'];

    protected $casts = ['dibaca_pada' => 'datetime'];

    public function spk()
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
