<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StandarDokumen extends Model
{
    protected $table = 'standar_dokumen';

    protected $fillable = ['jenis_aset_id', 'jenis_dokumen_id'];

    protected function casts(): array
    {
        return [];
    }

    public function jenisAset(): BelongsTo
    {
        return $this->belongsTo(JenisAset::class);
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class);
    }
}
