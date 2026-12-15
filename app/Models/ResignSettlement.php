<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResignSettlement extends Model
{
    protected $fillable = [
        'crew_id',
        'tanggal_resign',
        'periode_mulai',
        'periode_selesai',
        'hari_kerja',
        'total_pendapatan',
        'total_pengurang',
        'gaji_bersih',
        'kurang_bayar_crew',
        'kurang_bayar_terbayar',
        'status',
        'catatan',
        'details',
        'pembayaran_langsung',
        'settled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_resign' => 'date:Y-m-d',
            'periode_mulai' => 'date:Y-m-d',
            'periode_selesai' => 'date:Y-m-d',
            'total_pendapatan' => 'float',
            'total_pengurang' => 'float',
            'gaji_bersih' => 'float',
            'kurang_bayar_crew' => 'float',
            'kurang_bayar_terbayar' => 'float',
            'details' => 'array',
            'pembayaran_langsung' => 'array',
            'settled_at' => 'datetime',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
