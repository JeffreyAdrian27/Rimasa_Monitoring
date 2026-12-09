<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlipGajiDetail extends Model
{
    protected $table = 'slip_gaji_detail';

    protected $fillable = ['slip_gaji_id', 'jenis', 'komponen', 'nominal'];

    protected function casts(): array
    {
        return ['nominal' => 'decimal:2'];
    }
}
