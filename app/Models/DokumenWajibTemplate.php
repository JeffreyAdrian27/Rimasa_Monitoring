<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenWajibTemplate extends Model
{
    protected $table = 'dokumen_wajib_template';

    protected $fillable = ['kategori_dokumen', 'jenis_dokumen_id', 'sort_order'];

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class);
    }
}
