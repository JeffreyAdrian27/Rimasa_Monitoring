<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokumenRiwayat extends Model
{
    protected $table = 'dokumen_riwayat';

    protected $fillable = ['dokumen_armada_id', 'no_dokumen', 'berlaku_on', 'berlaku_off', 'agen_pengurus', 'biaya', 'created_by'];

    protected function casts(): array
    {
        return [
            'berlaku_on' => 'date:Y-m-d',
            'berlaku_off' => 'date:Y-m-d',
            'biaya' => 'decimal:2',
        ];
    }
}
