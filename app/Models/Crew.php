<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Crew extends Model
{
    protected $fillable = [
        'nik',
        'nama',
        'jabatan_id',
        'nama_bank',
        'no_rekening',
        'nama_pemilik_rekening',
        'bpjs_tk',
        'bpjs_kes',
        'pin_hash',
        'gaji_pokok_encrypted',
        'tgl_hired',
        'armada_id',
        'proyek_status_id',
        'is_active',
    ];

    protected $hidden = ['pin_hash', 'gaji_pokok_encrypted'];

    protected function casts(): array
    {
        return [
            'tgl_hired' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function armada(): BelongsTo
    {
        return $this->belongsTo(Armada::class);
    }

    public function proyekStatus(): BelongsTo
    {
        return $this->belongsTo(ProyekStatus::class);
    }

    public function proyekTunjangan(): HasMany
    {
        return $this->hasMany(CrewProyekTunjangan::class);
    }

    public function tunjanganTambahan(): HasMany
    {
        return $this->hasMany(CrewTunjangan::class);
    }

    public function getGajiPokokAttribute(): float
    {
        if (! $this->gaji_pokok_encrypted) {
            return 0.0;
        }

        try {
            return (float) Crypt::decryptString($this->gaji_pokok_encrypted);
        } catch (\Throwable) {
            return 0.0;
        }
    }

    public function setGajiPokokValue(float|int|string $amount): void
    {
        $this->gaji_pokok_encrypted = Crypt::encryptString((string) $amount);
    }

    /**
     * Hitung jatah cuti 6 hari per siklus 6 bulan berdasarkan tgl_hired (otomatis reset tiap 6 bulan).
     */
    public function leaveQuotaForDate(?Carbon $refDate = null): array
    {
        $ref = ($refDate ? $refDate->copy() : Carbon::today())->startOfDay();
        $anchor = $this->tgl_hired
            ? $this->tgl_hired->copy()->startOfDay()
            : Carbon::create($ref->year, 1, 1)->startOfDay();

        $cycleIndex = $ref->lt($anchor)
            ? 0
            : intdiv((int) $anchor->diffInMonths($ref), 6);

        $cycleStart = $anchor->copy()->addMonthsNoOverflow($cycleIndex * 6);
        $cycleEnd = $anchor->copy()->addMonthsNoOverflow(($cycleIndex + 1) * 6)->subDay();

        $terpakai = AbsensiHarian::where('crew_id', $this->id)
            ->where('status_kehadiran', 'cuti')
            ->where('is_approved', true)
            ->whereDate('tanggal', '>=', $cycleStart->toDateString())
            ->whereDate('tanggal', '<=', $cycleEnd->toDateString())
            ->count();

        $jatah = 6;

        return [
            'jatah' => $jatah,
            'terpakai' => $terpakai,
            'sisa' => max(0, $jatah - $terpakai),
            'lebih' => max(0, $terpakai - $jatah),
            'cycle_start' => $cycleStart->toDateString(),
            'cycle_end' => $cycleEnd->toDateString(),
        ];
    }
}
