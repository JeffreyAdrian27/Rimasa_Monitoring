<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = ['nama', 'kategori_cuti', 'extra_cuti_hari'];

    protected $casts = [
        'extra_cuti_hari' => 'integer',
    ];

    protected function nama(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null,
            set: fn (?string $value) => $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null,
        );
    }
}
