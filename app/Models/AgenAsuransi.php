<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgenAsuransi extends Model
{
    protected $table = 'agen_asuransi';

    protected $fillable = ['nama', 'pic_nama', 'kontak'];
}
