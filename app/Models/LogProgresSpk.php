<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogProgresSpk extends Model
{
    protected $table = 'log_progres_spk';

    protected $fillable = [
        'spk_id', 'tahapan_id', 'user_id', 'status_sebelum', 'status_sesudah', 'catatan',
    ];
}
