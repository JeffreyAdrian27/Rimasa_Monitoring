<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrewProyekTunjangan extends Model
{
    protected $table = 'crew_proyek_tunjangan';

    protected $fillable = ['crew_id', 'proyek_status_id', 'nominal_harian', 'is_active'];

    protected function casts(): array
    {
        return [
            'nominal_harian' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function proyekStatus(): BelongsTo
    {
        return $this->belongsTo(ProyekStatus::class);
    }
}
