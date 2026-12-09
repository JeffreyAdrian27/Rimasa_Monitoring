<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UangMakanCrew extends Model
{
    protected $table = 'uang_makan_crew';

    protected $fillable = [
        'bulan',
        'periode_cutoff_id',
        'sub_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'crew_id',
        'proyek_status_id',
        'jenis',
        'jumlah_hari',
        'tarif',
        'total',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'jumlah_hari' => 'integer',
            'tarif' => 'decimal:2',
            'total' => 'decimal:2',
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

    public function proyekStatus(): BelongsTo
    {
        return $this->belongsTo(ProyekStatus::class, 'proyek_status_id');
    }
}
