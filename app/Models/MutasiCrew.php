<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiCrew extends Model
{
    protected $table = 'mutasi_crew';

    protected $fillable = ['crew_id', 'dari_armada_id', 'ke_armada_id', 'proyek_status_id', 'tanggal_efektif', 'keterangan', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal_efektif' => 'date:Y-m-d'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function dariArmada(): BelongsTo
    {
        return $this->belongsTo(Armada::class, 'dari_armada_id');
    }

    public function keArmada(): BelongsTo
    {
        return $this->belongsTo(Armada::class, 'ke_armada_id');
    }
}
