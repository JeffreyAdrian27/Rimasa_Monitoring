<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CutiDiuangkan extends Model
{
    protected $table = 'cuti_diuangkan';

    protected $fillable = [
        'tanggal_pengajuan',
        'crew_id',
        'armada_id',
        'nama_kapal',
        'jabatan',
        'tgl_join',
        'jatuh_tempo_cuti',
        'jatuh_tempo_cuti_terakhir',
        'lama_layar_bulan',
        'hak_cuti',
        'extra_cuti_hari',
        'total_cuti',
        'upah_basic',
        'upah_harian',
        'extra_cuti_nominal',
        'cuti_diuangkan',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'date:Y-m-d',
            'tgl_join' => 'date:Y-m-d',
            'jatuh_tempo_cuti' => 'date:Y-m-d',
            'jatuh_tempo_cuti_terakhir' => 'date:Y-m-d',
            'lama_layar_bulan' => 'integer',
            'hak_cuti' => 'integer',
            'extra_cuti_hari' => 'integer',
            'total_cuti' => 'integer',
            'upah_basic' => 'decimal:2',
            'upah_harian' => 'decimal:2',
            'extra_cuti_nominal' => 'decimal:2',
            'cuti_diuangkan' => 'decimal:2',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function armada(): BelongsTo
    {
        return $this->belongsTo(Armada::class);
    }
}
