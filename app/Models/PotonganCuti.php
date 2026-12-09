<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PotonganCuti extends Model
{
    protected $table = 'potongan_cuti';

    protected $fillable = ['crew_id', 'tanggal', 'nominal', 'keterangan', 'periode_cutoff_id', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'nominal' => 'decimal:2'];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }
}
