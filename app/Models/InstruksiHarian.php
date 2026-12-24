<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstruksiHarian extends Model
{
    protected $table = 'instruksi_harian';

    protected $fillable = ['user_id', 'tanggal', 'judul', 'instruksi', 'prioritas', 'is_active'];

    protected $casts = ['tanggal' => 'date', 'is_active' => 'boolean'];
}
