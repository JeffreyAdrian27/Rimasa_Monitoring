<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cicilan extends Model
{
    protected $table = 'cicilan';

    protected $fillable = ['crew_id', 'total_pinjaman', 'nominal_per_periode', 'sisa_pinjaman', 'keterangan', 'is_active'];

    protected function casts(): array
    {
        return [
            'total_pinjaman' => 'decimal:2',
            'nominal_per_periode' => 'decimal:2',
            'sisa_pinjaman' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }
}
