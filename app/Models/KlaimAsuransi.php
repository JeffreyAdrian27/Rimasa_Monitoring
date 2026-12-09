<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlaimAsuransi extends Model
{
    protected $table = 'klaim_asuransi';

    protected $fillable = [
        'armada_id',
        'polis_asuransi_id',
        'agen_asuransi_id',
        'tanggal_kejadian',
        'no_laporan',
        'deskripsi_kejadian',
        'estimasi_klaim',
        'nilai_disetujui',
        'status_klaim',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kejadian' => 'date:Y-m-d',
            'estimasi_klaim' => 'decimal:2',
            'nilai_disetujui' => 'decimal:2',
        ];
    }

    public function armada(): BelongsTo
    {
        return $this->belongsTo(Armada::class);
    }

    public function polis(): BelongsTo
    {
        return $this->belongsTo(PolisAsuransi::class, 'polis_asuransi_id');
    }

    public function agen(): BelongsTo
    {
        return $this->belongsTo(AgenAsuransi::class, 'agen_asuransi_id');
    }
}
