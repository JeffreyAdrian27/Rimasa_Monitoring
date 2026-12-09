<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SlipGaji extends Model
{
    protected $table = 'slip_gaji';

    protected $fillable = ['periode_cutoff_id', 'crew_id', 'total_pendapatan', 'total_pengurang', 'gaji_bersih', 'status'];

    protected function casts(): array
    {
        return [
            'total_pendapatan' => 'decimal:2',
            'total_pengurang' => 'decimal:2',
            'gaji_bersih' => 'decimal:2',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeCutoff::class, 'periode_cutoff_id');
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(SlipGajiDetail::class);
    }
}
