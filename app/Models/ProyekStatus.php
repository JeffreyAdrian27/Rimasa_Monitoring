<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProyekStatus extends Model
{
    protected $table = 'proyek_status';

    protected $fillable = ['kode', 'nama', 'kategori', 'tunjangan_proyek', 'uang_makan_darat', 'uang_makan_laut', 'premi_laut', 'uang_makan', 'keterangan', 'is_active'];

    protected function casts(): array
    {
        return [
            'tunjangan_proyek' => 'decimal:2',
            'uang_makan_darat' => 'decimal:2',
            'uang_makan_laut' => 'decimal:2',
            'premi_laut' => 'decimal:2',
            'uang_makan' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
