<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogRevisiSpk extends Model
{
    protected $table = 'log_revisi_spk';

    protected $fillable = ['spk_id', 'user_id', 'versi_spk', 'snapshot_spk', 'catatan'];

    protected $casts = ['snapshot_spk' => 'array'];

    public function spk()
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
