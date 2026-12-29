<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = ['nama', 'kategori_cuti', 'extra_cuti_hari', 'extra_cuti_nominal'];

    protected $casts = [
        'extra_cuti_hari' => 'integer',
        'extra_cuti_nominal' => 'float',
    ];

    protected function nama(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null,
            set: fn (?string $value) => $value !== null ? mb_strtoupper(trim($value), 'UTF-8') : null,
        );
    }

    public const EXCLUDED_EXTRA_CUTI_DIUANGKAN = [
        'ADMINISTRASI UMUM',
        'CREWING STAFF',
        'DOCUMENT CONTROL',
        'MARKETING ENGGINEER',
        'MARKETING ENGINEER',
        'SITE ENGINEER',
        'SITE ENGINEER MANAGER',
        'SITE MANAGER',
        'SPV COST CONTROL',
        'STAFF ACCOUNTING & TAX',
        'STAFF MINERA',
    ];

    public static function isExcludedFromExtraCutiDiuangkan(?string $nama): bool
    {
        $normalized = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $nama)), 'UTF-8');

        return in_array($normalized, self::EXCLUDED_EXTRA_CUTI_DIUANGKAN, true);
    }

    /**
     * Aturan Hak Cuti Diuangkan per 6 bulan berdasarkan Lampiran Cuti TB & Tongkang.
     *
     * @return array{hak_cuti: int, extra_cuti_hari: int, total_cuti: int, extra_cuti_nominal: int}
     */
    public function cutiDiuangkanRule(): array
    {
        $name = mb_strtoupper(trim((string) $this->nama), 'UTF-8');

        if (self::isExcludedFromExtraCutiDiuangkan($name)) {
            return [
                'hak_cuti' => 6,
                'extra_cuti_hari' => 0,
                'default_extra_cuti_hari' => 0,
                'total_cuti' => 6,
                'extra_cuti_nominal' => 0.0,
                'default_extra_cuti_nominal' => 0.0,
            ];
        }

        // Tier 1: Extra 2 hari + Rp 2.000.000 (Nakhoda, KKM, Barge Master, Operator Crane)
        if (
            str_contains($name, 'NAKHODA')
            || str_contains($name, 'KKM')
            || str_contains($name, 'BARGE MASTER')
            || preg_match('/\bBM\b/', $name)
            || str_contains($name, 'OPERATOR CRANE')
        ) {
            $defaultNominal = 2000000;
            $extraHari = 2;
        } elseif (
            str_contains($name, 'MUALIM')
            || str_contains($name, 'MASINIS')
            || str_contains($name, 'SPV')
            || str_contains($name, 'PELAKSANA')
        ) {
            // Tier 2: Extra 1 hari + Rp 1.300.000 (Mualim, Masinis, Spv / Pelaksana)
            $defaultNominal = 1300000;
            $extraHari = 1;
        } else {
            // Tier 3: Extra 0 hari + Rp 800.000 (Jurumudi, Oiler, Skipper, HSE, General Support, Rigger, Welder, Helper, Winchi, Sopir, Mekanik, dll.)
            $defaultNominal = 800000;
            $extraHari = 0;
        }

        $hasCustomRule = $this->extra_cuti_nominal !== null;
        $resolvedExtraHari = $hasCustomRule && $this->extra_cuti_hari !== null
            ? max(0, (int) $this->extra_cuti_hari)
            : $extraHari;
        $nominal = $hasCustomRule
            ? (float) $this->extra_cuti_nominal
            : (float) $defaultNominal;

        return [
            'hak_cuti' => 6,
            'extra_cuti_hari' => $resolvedExtraHari,
            'default_extra_cuti_hari' => $extraHari,
            'total_cuti' => 6 + $resolvedExtraHari,
            'extra_cuti_nominal' => $nominal,
            'default_extra_cuti_nominal' => (float) $defaultNominal,
        ];
    }
}
