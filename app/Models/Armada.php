<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Armada extends Model
{
    protected $table = 'armada';

    protected $fillable = [
        'kode',
        'nama',
        'merk',
        'tipe_unit',
        'serial_number',
        'no_lambung_sejenis',
        'jenis_aset_id',
        'kategori_dokumen',
        'lokasi',
        'lokasi_mulai',
        'lokasi_selesai',
        'next_docking',
        'is_active',
        'perlu_asuransi',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'perlu_asuransi' => 'boolean',
            'lokasi_mulai' => 'date:Y-m-d',
            'lokasi_selesai' => 'date:Y-m-d',
            'next_docking' => 'date:Y-m-d',
        ];
    }

    public function jenisAset(): BelongsTo
    {
        return $this->belongsTo(JenisAset::class);
    }

    public function lokasiHistory(): HasMany
    {
        return $this->hasMany(ArmadaLokasiHistory::class)->orderByDesc('tanggal_mulai')->orderByDesc('id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenArmada::class);
    }

    public function crews(): HasMany
    {
        return $this->hasMany(Crew::class);
    }
}
