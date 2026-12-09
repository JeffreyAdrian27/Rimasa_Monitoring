<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerusahaanAsuransi extends Model
{
    protected $table = 'perusahaan_asuransi';

    protected $fillable = ['nama', 'agen', 'pic_nama', 'kontak'];
}
