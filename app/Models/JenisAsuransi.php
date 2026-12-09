<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisAsuransi extends Model
{
    protected $table = 'jenis_asuransi';

    protected $fillable = ['kode', 'nama', 'kategori_aset'];
}
