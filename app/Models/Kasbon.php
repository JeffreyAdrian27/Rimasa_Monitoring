<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kasbon extends Model
{
    protected $table = 'kasbon';

    protected $fillable = [
        'crew_id',
        'tanggal',
        'nominal',
        'jumlah_cicilan',
        'cicilan_terbayar',
        'nominal_per_bulan',
        'jadwal_cicilan',
        'keterangan',
        'periode_cutoff_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'nominal' => 'decimal:2',
            'nominal_per_bulan' => 'decimal:2',
            'jadwal_cicilan' => 'array',
        ];
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    /**
     * Get the exact deduction amount for a 1-indexed installment number.
     */
    public function nominalForInstallment(int $installmentNo): float
    {
        $jadwal = is_array($this->jadwal_cicilan) ? array_values($this->jadwal_cicilan) : [];
        if ($installmentNo >= 1 && isset($jadwal[$installmentNo - 1])) {
            return round((float) $jadwal[$installmentNo - 1]);
        }

        $totalCicilan = max(1, (int) ($this->jumlah_cicilan ?? 1));

        return $this->nominal_per_bulan !== null
            ? (float) $this->nominal_per_bulan
            : round(((float) $this->nominal) / $totalCicilan);
    }

    /**
     * Get the remaining unpaid balance (respecting custom per-installment schedule if set).
     */
    public function remainingNominal(): float
    {
        $totalCicilan = max(1, (int) ($this->jumlah_cicilan ?? 1));
        $terbayar = (int) ($this->cicilan_terbayar ?? 0);
        if ($terbayar >= $totalCicilan) {
            return 0.0;
        }
        if ($terbayar === 0) {
            return (float) $this->nominal;
        }

        $jadwal = is_array($this->jadwal_cicilan) ? array_values($this->jadwal_cicilan) : [];
        if (count($jadwal) === $totalCicilan) {
            $sum = 0.0;
            for ($i = $terbayar; $i < $totalCicilan; $i++) {
                $sum += (float) ($jadwal[$i] ?? 0);
            }

            return max(0.0, round($sum));
        }

        $perBln = $this->nominal_per_bulan !== null
            ? (float) $this->nominal_per_bulan
            : round(((float) $this->nominal) / $totalCicilan);

        return max(0.0, min((float) $this->nominal, round($perBln * ($totalCicilan - $terbayar))));
    }
}
