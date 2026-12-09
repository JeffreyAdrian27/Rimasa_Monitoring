<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kasbon extends Model
{
    protected $table = 'kasbon';

    protected $fillable = [
        'crew_id',
        'tanggal',
        'nominal',
        'jumlah_cicilan',
        'cicilan_terbayar',
        'nominal_per_bulan',
        'keterangan',
        'periode_cutoff_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'nominal' => 'decimal:2',
            'nominal_per_bulan' => 'decimal:2',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }
}
