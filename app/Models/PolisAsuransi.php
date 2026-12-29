<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolisAsuransi extends Model
{
    protected $table = 'polis_asuransi';

    protected $fillable = [
        'armada_id',
        'parent_id',
        'is_active_version',
        'status_polis',
        'cancelled_at',
        'alasan_batal',
        'aset_type',
        'aset_id',
        'jenis_asuransi_id',
        'perusahaan_asuransi_id',
        'agen_asuransi_id',
        'no_polis',
        'qs',
        'nilai_pertanggungan',
        'nilai_premi',
        'berlaku_on',
        'berlaku_off',
        'share_sejenis',
        'shared_armada_ids',
        'keterangan',
        'file_path',
        'file_original_name',
    ];

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'is_active_version' => 'boolean',
            'share_sejenis' => 'boolean',
            'shared_armada_ids' => 'array',
            'nilai_pertanggungan' => 'decimal:2',
            'nilai_premi' => 'decimal:2',
            'berlaku_on' => 'date:Y-m-d',
            'berlaku_off' => 'date:Y-m-d',
            'cancelled_at' => 'date:Y-m-d',
        ];
    }

    public function armada(): BelongsTo
    {
        return $this->belongsTo(Armada::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function jenisAsuransi(): BelongsTo
    {
        return $this->belongsTo(JenisAsuransi::class);
    }

    public function perusahaanAsuransi(): BelongsTo
    {
        return $this->belongsTo(PerusahaanAsuransi::class);
    }

    public function agenAsuransi(): BelongsTo
    {
        return $this->belongsTo(AgenAsuransi::class);
    }
}
