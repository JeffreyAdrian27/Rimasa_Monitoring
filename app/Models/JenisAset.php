<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisAset extends Model
{
    protected $table = 'jenis_aset';

    protected $fillable = ['kode', 'nama', 'kategori'];

    public function standarDokumen(): HasMany
    {
        return $this->hasMany(StandarDokumen::class);
    }
}
