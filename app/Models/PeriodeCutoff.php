<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeCutoff extends Model
{
    protected $table = 'periode_cutoff';

    protected $fillable = ['nama', 'tanggal_mulai', 'tanggal_selesai', 'status', 'closed_by', 'closed_at'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'closed_at' => 'datetime',
        ];
    }

    public function slipGaji(): HasMany
    {
        return $this->hasMany(SlipGaji::class);
    }
}
