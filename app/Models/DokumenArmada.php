<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DokumenArmada extends Model
{
    protected $table = 'dokumen_armada';

    protected $fillable = [
        'armada_id',
        'jenis_dokumen_id',
        'parent_id',
        'versi',
        'is_active_version',
        'no_dokumen',
        'penerbit',
        'berlaku_on',
        'berlaku_off',
        'is_permanen',
        'ikut_dokumen_induk',
        'tgl_endorse',
        'agen_pengurus',
        'no_po',
        'status_proses',
        'keterangan',
        'biaya_terakhir',
        'file_path',
        'file_original_name',
    ];

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'berlaku_on' => 'date:Y-m-d',
            'berlaku_off' => 'date:Y-m-d',
            'tgl_endorse' => 'date:Y-m-d',
            'is_active_version' => 'boolean',
            'is_permanen' => 'boolean',
            'ikut_dokumen_induk' => 'boolean',
            'biaya_terakhir' => 'decimal:2',
        ];
    }

    public function armada(): BelongsTo
    {
        return $this->belongsTo(Armada::class);
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(DokumenRiwayat::class);
    }
}
