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
        'pin',
        'nama',
        'jabatan_id',
        'nama_bank',
        'no_rekening',
        'nama_pemilik_rekening',
        'bpjs_tk',
        'bpjs_kes',
        'pph',
        'pin_hash',
        'gaji_pokok_encrypted',
        'tunjangan_proyek',
        'tgl_hired',
        'tgl_resign',
        'catatan_resign',
        'tempat_lahir',
        'tgl_lahir',
        'alamat',
        'no_hp',
        'agama',
        'pendidikan_terakhir',
        'status_pernikahan',
        'nama_pasangan',
        'anak_1',
        'anak_2',
        'anak_3',
        'anak_4',
        'anak_5',
        'jenis_kelamin',
        'status_pajak',
        'kontak_emergency',
        'nama_kontak_emergency',
        'hubungan_emergency',
        'no_bpjs_tk',
        'no_bpjs_kes',
        'kode_bpjs_tk',
        'armada_id',
        'proyek_status_id',
        'is_active',
    ];

    protected $hidden = ['pin_hash', 'gaji_pokok_encrypted'];

    protected function casts(): array
    {
        return [
            'tgl_hired' => 'date:Y-m-d',
            'tgl_resign' => 'date:Y-m-d',
            'tgl_lahir' => 'date:Y-m-d',
            'pph' => 'float',
            'tunjangan_proyek' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public static function generateNextPin(?string $tglHired = null): string
    {
        $yy = $tglHired && strlen($tglHired) >= 4
            ? substr($tglHired, 2, 2)
            : Carbon::today()->format('y');

        $maxSeq = static::where('pin', 'like', $yy . '%')
            ->pluck('pin')
            ->map(function ($p) {
                $suffix = substr((string) $p, 2);

                return ctype_digit($suffix) ? (int) $suffix : 0;
            })
            ->max();

        $next = ((int) ($maxSeq ?? 0)) + 1;

        return $yy . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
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
     * Hitung jatah cuti per siklus 6 bulan berdasarkan tgl_hired:
     * - Siklus 0 (6 bulan pertama sejak join): jatah cuti = 0 (cuti baru didapat di next periode setelah 6 bulan).
     * - Siklus >= 1 (setelah 6 bulan dari join, reset tiap 6 bulan):
     *   - Jatah dasar = 6 hari.
     *   - Cuti extra didapat jika pada siklus 6 bulan SEBELUMNYA crew bekerja di proyek minimal 3 bulan berbeda
     *     (Kategori A = +1 hari -> total 7 hr, Kategori B = +2 hari -> total 8 hr).
     */
    public function leaveQuotaForDate(?Carbon $refDate = null): array
    {
        $ref = ($refDate ? $refDate->copy() : Carbon::today())->startOfDay();
        $hasTglHired = $this->tgl_hired !== null;
        $anchor = $hasTglHired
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

        // Hitung bulan kerja di proyek pada siklus INI (untuk acuan cuti extra siklus berikutnya)
        $bulanProyekCurrentList = AbsensiHarian::where('crew_id', $this->id)
            ->where('status_kehadiran', 'hadir')
            ->where('is_approved', true)
            ->whereDate('tanggal', '>=', $cycleStart->toDateString())
            ->whereDate('tanggal', '<=', $cycleEnd->toDateString())
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $jabatan = $this->relationLoaded('jabatan') ? $this->jabatan : $this->jabatan()->first();
        $kategoriCuti = strtoupper((string) ($jabatan?->kategori_cuti ?: 'A'));
        if (! in_array($kategoriCuti, ['A', 'B'], true)) {
            $kategoriCuti = 'A';
        }
        $extraAturan = $kategoriCuti === 'B' ? 2 : 1;
        $syaratBulanProyek = 3;

        $isFirstCycle = $hasTglHired && $cycleIndex === 0;

        if ($isFirstCycle) {
            // 6 bulan pertama sejak join: belum dapat jatah cuti; proyek di siklus ini menjadi syarat extra periode berikutnya
            $jatahDasar = 0;
            $prevCycleStart = null;
            $prevCycleEnd = null;
            $bulanProyekList = $bulanProyekCurrentList;
            $bulanProyek = count($bulanProyekList);
            $extraEligible = false;
            $extraCuti = 0;
            $nextCycleExtraEligible = $bulanProyek >= $syaratBulanProyek;
        } else {
            // Siklus >= 1 (setelah 6 bulan dari join): dapat jatah dasar 6 hari + extra dari siklus 6 bulan sebelumnya
            $jatahDasar = 6;
            $prevStart = $anchor->copy()->addMonthsNoOverflow(($cycleIndex - 1) * 6);
            $prevEnd = $cycleStart->copy()->subDay();
            $prevCycleStart = $prevStart->toDateString();
            $prevCycleEnd = $prevEnd->toDateString();

            $bulanProyekList = AbsensiHarian::where('crew_id', $this->id)
                ->where('status_kehadiran', 'hadir')
                ->where('is_approved', true)
                ->whereDate('tanggal', '>=', $prevCycleStart)
                ->whereDate('tanggal', '<=', $prevCycleEnd)
                ->pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                ->unique()
                ->sort()
                ->values()
                ->all();

            $bulanProyek = count($bulanProyekList);
            $extraEligible = $bulanProyek >= $syaratBulanProyek;
            $extraCuti = $extraEligible ? $extraAturan : 0;
            $nextCycleExtraEligible = count($bulanProyekCurrentList) >= $syaratBulanProyek;
        }

        $jatah = $jatahDasar + $extraCuti;

        return [
            'is_first_cycle' => $isFirstCycle,
            'jatah_dasar' => $jatahDasar,
            'extra_cuti' => $extraCuti,
            'extra_aturan' => $extraAturan,
            'extra_eligible' => $extraEligible,
            'next_cycle_extra_eligible' => $nextCycleExtraEligible,
            'kategori_cuti' => $kategoriCuti,
            'bulan_proyek' => $bulanProyek,
            'syarat_bulan_proyek' => $syaratBulanProyek,
            'bulan_proyek_list' => $bulanProyekList,
            'bulan_proyek_current' => count($bulanProyekCurrentList),
            'bulan_proyek_current_list' => $bulanProyekCurrentList,
            'prev_cycle_start' => $prevCycleStart,
            'prev_cycle_end' => $prevCycleEnd,
            'jatah' => $jatah,
            'terpakai' => $terpakai,
            'sisa' => max(0, $jatah - $terpakai),
            'lebih' => max(0, $terpakai - $jatah),
            'cycle_start' => $cycleStart->toDateString(),
            'cycle_end' => $cycleEnd->toDateString(),
        ];
    }
}
