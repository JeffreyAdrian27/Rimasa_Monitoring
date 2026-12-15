<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = ['nama', 'kategori_cuti', 'extra_cuti_hari'];

    protected $casts = [
        'extra_cuti_hari' => 'integer',
    ];
}
