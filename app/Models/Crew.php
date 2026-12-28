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
        'tunjangan_opr',
        'jatah_cuti_tipe',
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
        'approval_status',
        'approval_note',
        'submitted_by',
        'approved_by',
        'approved_at',
        'tunjangan_approval_status',
        'tunjangan_approval_note',
        'tunjangan_pending_payload',
        'tunjangan_submitted_by',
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
            'tunjangan_opr' => 'float',
            'jatah_cuti_tipe' => 'integer',
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
            'tunjangan_pending_payload' => 'array',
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

    public function submittedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function tunjanganSubmittedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tunjangan_submitted_by');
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
     * Hitung jatah cuti crew:
     * 1) Tipe 6 (default — per siklus 6 bulan berdasarkan tgl_hired):
     *    - Siklus 0 (6 bulan pertama sejak join): jatah cuti = 0.
     *    - Siklus >= 1 (reset tiap 6 bulan): jatah dasar = 6 hari + extra (Kategori A +1 / B +2 jika >= 3 bln proyek siklus lalu).
     * 2) Tipe 12 (tahunan — reset setiap 1 Januari):
     *    - Tahun join (sebelum 1 Januari pertama): jatah = 0.
     *    - 1 Januari tahun pertama setelah join (tahun_join + 1): prorata = 12 - bulan_join (kecuali join 1 Jan => 12).
     *      Contoh: join Oktober 2026 => di 1 Januari 2027 dapat 12 - 10 = 2 hari.
     *    - 1 Januari tahun kedua dst (tahun_join + 2 dst): full 12 hari setiap 1 Januari.
     */
    public function leaveQuotaForDate(?Carbon $refDate = null): array
    {
        $ref = ($refDate ? $refDate->copy() : Carbon::today())->startOfDay();
        $jatahTipe = ((int) ($this->jatah_cuti_tipe ?? 6)) === 12 ? 12 : 6;
        $hasTglHired = $this->tgl_hired !== null;

        if ($jatahTipe === 12) {
            $cycleStart = Carbon::create($ref->year, 1, 1)->startOfDay();
            $cycleEnd = Carbon::create($ref->year, 12, 31)->startOfDay();

            $terpakai = AbsensiHarian::where('crew_id', $this->id)
                ->where('status_kehadiran', 'cuti')
                ->where('is_approved', true)
                ->whereDate('tanggal', '>=', $cycleStart->toDateString())
                ->whereDate('tanggal', '<=', $cycleEnd->toDateString())
                ->count();

            $isFirstCycle = false;
            $isProrated = false;
            if (! $hasTglHired) {
                $jatahDasar = 12;
            } else {
                $join = $this->tgl_hired->copy()->startOfDay();
                $joinYear = (int) $join->year;
                $refYear = (int) $ref->year;

                if ($refYear <= $joinYear) {
                    $isFirstCycle = true;
                    $jatahDasar = 0;
                } elseif ($refYear === $joinYear + 1) {
                    if ((int) $join->month === 1 && (int) $join->day === 1) {
                        $jatahDasar = 12;
                    } else {
                        $jatahDasar = max(0, min(12, 12 - (int) $join->month));
                        $isProrated = $jatahDasar < 12;
                    }
                } else {
                    $jatahDasar = 12;
                }
            }

            $jatah = $jatahDasar;

            return [
                'jatah_cuti_tipe' => 12,
                'is_first_cycle' => $isFirstCycle,
                'is_prorated' => $isProrated,
                'jatah_dasar' => $jatahDasar,
                'extra_cuti' => 0,
                'extra_aturan' => 0,
                'extra_eligible' => false,
                'next_cycle_extra_eligible' => false,
                'kategori_cuti' => '-',
                'bulan_proyek' => 0,
                'syarat_bulan_proyek' => 0,
                'bulan_proyek_list' => [],
                'bulan_proyek_current' => 0,
                'bulan_proyek_current_list' => [],
                'prev_cycle_start' => null,
                'prev_cycle_end' => null,
                'jatah' => $jatah,
                'terpakai' => $terpakai,
                'sisa' => max(0, $jatah - $terpakai),
                'lebih' => max(0, $terpakai - $jatah),
                'cycle_start' => $cycleStart->toDateString(),
                'cycle_end' => $cycleEnd->toDateString(),
            ];
        }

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
            'jatah_cuti_tipe' => 6,
            'is_first_cycle' => $isFirstCycle,
            'is_prorated' => false,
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
