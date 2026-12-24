<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\Crew;
use App\Models\CutiDiuangkan;
use App\Models\Jabatan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CutiDiuangkanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tanggalRefStr = $request->string('tanggal', Carbon::today()->toDateString())->toString();
        $refDate = Carbon::parse($tanggalRefStr)->startOfDay();

        $crews = Crew::with(['jabatan', 'armada'])
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC")
            ->get();

        // Map crew_id + jatuh_tempo_cuti yang sudah pernah diajukan agar tidak dobel pengajuan di siklus yang sama
        $existingKeys = CutiDiuangkan::get(['crew_id', 'jatuh_tempo_cuti'])
            ->map(fn (CutiDiuangkan $x) => $x->crew_id . '|' . ($x->jatuh_tempo_cuti?->toDateString() ?? ''))
            ->flip()
            ->all();

        $rows = $crews->map(fn (Crew $crew) => $this->evaluateCrew($crew, $refDate, $existingKeys))->values();

        $submissions = CutiDiuangkan::with(['crew:id,pin,nik,nama,nama_bank,no_rekening,nama_pemilik_rekening'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get()
            ->map(function (CutiDiuangkan $s) {
                return [
                    'id' => $s->id,
                    'tanggal_pengajuan' => $s->tanggal_pengajuan?->toDateString(),
                    'crew_id' => $s->crew_id,
                    'pin' => $s->crew?->pin,
                    'nik' => $s->crew?->nik,
                    'nama' => $s->crew?->nama ?? '-',
                    'jabatan' => mb_strtoupper((string) ($s->jabatan ?? '-'), 'UTF-8'),
                    'armada_id' => $s->armada_id,
                    'nama_kapal' => $s->nama_kapal ?: 'Rumah / HO',
                    'tgl_join' => $s->tgl_join?->toDateString(),
                    'jatuh_tempo_cuti' => $s->jatuh_tempo_cuti?->toDateString(),
                    'jatuh_tempo_cuti_terakhir' => $s->jatuh_tempo_cuti_terakhir?->toDateString(),
                    'lama_layar_bulan' => (int) $s->lama_layar_bulan,
                    'hak_cuti' => (int) $s->hak_cuti,
                    'extra_cuti_hari' => (int) $s->extra_cuti_hari,
                    'total_cuti' => (int) $s->total_cuti,
                    'upah_basic' => (float) $s->upah_basic,
                    'upah_harian' => (float) $s->upah_harian,
                    'extra_cuti_nominal' => (float) $s->extra_cuti_nominal,
                    'cuti_diuangkan' => (float) $s->cuti_diuangkan,
                    'keterangan' => $s->keterangan,
                    'no_rekening' => $s->crew?->no_rekening,
                    'nama_bank' => $s->crew?->nama_bank,
                    'nama_pemilik_rekening' => $s->crew?->nama_pemilik_rekening ?: ($s->crew?->nama ?? '-'),
                ];
            })
            ->values();

        $armada = Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        $jabatanRules = Jabatan::orderBy('nama')->get()->map(fn (Jabatan $j) => [
            'id' => $j->id,
            'nama' => $j->nama,
            ...$j->cutiDiuangkanRule(),
        ])->values();

        return response()->json([
            'tanggal_ref' => $refDate->toDateString(),
            'rows' => $rows,
            'submissions' => $submissions,
            'armada' => $armada,
            'jabatan_rules' => $jabatanRules,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_pengajuan' => ['required', 'date'],
            'crew_ids' => ['required', 'array', 'min:1'],
            'crew_ids.*' => ['required', 'integer', 'exists:crews,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $refDate = Carbon::parse($data['tanggal_pengajuan'])->startOfDay();
        $crewIds = array_values(array_unique(array_map('intval', $data['crew_ids'])));

        $crews = Crew::with(['jabatan', 'armada'])
            ->whereIn('id', $crewIds)
            ->where('is_active', true)
            ->get();

        $existingKeys = CutiDiuangkan::whereIn('crew_id', $crewIds)
            ->get(['crew_id', 'jatuh_tempo_cuti'])
            ->map(fn (CutiDiuangkan $x) => $x->crew_id . '|' . ($x->jatuh_tempo_cuti?->toDateString() ?? ''))
            ->flip()
            ->all();

        $created = 0;
        $skipped = [];

        foreach ($crews as $crew) {
            $eval = $this->evaluateCrew($crew, $refDate, $existingKeys);
            if (! $eval['eligible']) {
                $skipped[] = "{$crew->nama} ({$eval['alasan_tidak_berlaku']})";
                continue;
            }

            CutiDiuangkan::create([
                'tanggal_pengajuan' => $refDate->toDateString(),
                'crew_id' => $crew->id,
                'armada_id' => $eval['armada_id'],
                'nama_kapal' => $eval['nama_kapal'],
                'jabatan' => $eval['jabatan'],
                'tgl_join' => $eval['tgl_join'],
                'jatuh_tempo_cuti' => $eval['jatuh_tempo_cuti'],
                'jatuh_tempo_cuti_terakhir' => $eval['jatuh_tempo_cuti_terakhir'],
                'lama_layar_bulan' => $eval['lama_layar_bulan'],
                'hak_cuti' => $eval['hak_cuti'],
                'extra_cuti_hari' => $eval['extra_cuti_hari'],
                'total_cuti' => $eval['total_cuti'],
                'upah_basic' => $eval['upah_basic'],
                'upah_harian' => $eval['upah_harian'],
                'extra_cuti_nominal' => $eval['extra_cuti_nominal'],
                'cuti_diuangkan' => $eval['cuti_diuangkan'],
                'keterangan' => isset($data['keterangan']) ? trim((string) $data['keterangan']) : null,
                'created_by' => $request->user()?->id,
            ]);
            $created++;
        }

        if ($created === 0) {
            return response()->json([
                'message' => 'Tidak ada crew yang dapat diajukan: ' . implode('; ', $skipped),
            ], 422);
        }

        AuditLog::record('create_cuti_diuangkan', 'penggajian', 'CutiDiuangkan', $refDate->toDateString(), null, [
            'tanggal_pengajuan' => $refDate->toDateString(),
            'created_count' => $created,
            'crew_ids' => $crewIds,
        ]);

        $msg = "{$created} crew berhasil diajukan untuk Cuti Diuangkan.";
        if (! empty($skipped)) {
            $msg .= ' Dilewati: ' . implode('; ', $skipped);
        }

        return response()->json(['message' => $msg, 'created' => $created], 201);
    }

    public function destroy(CutiDiuangkan $cutiDiuangkan): JsonResponse
    {
        $id = (string) $cutiDiuangkan->id;
        $cutiDiuangkan->delete();

        AuditLog::record('delete_cuti_diuangkan', 'penggajian', 'CutiDiuangkan', $id);

        return response()->json(['message' => 'Data pengajuan cuti diuangkan berhasil dihapus.']);
    }

    public function updateRules(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.id' => ['required', 'integer', 'exists:jabatan,id'],
            'rules.*.extra_cuti_nominal' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($data['rules'] as $item) {
            Jabatan::where('id', $item['id'])->update([
                'extra_cuti_nominal' => round((float) $item['extra_cuti_nominal']),
            ]);
        }

        AuditLog::record('update_cuti_diuangkan_rules', 'penggajian', 'Jabatan', 'bulk', null, [
            'count' => count($data['rules']),
        ]);

        return response()->json([
            'message' => 'Pengaturan Extra Cuti Diuangkan per jabatan berhasil disimpan.',
        ]);
    }

    private function evaluateCrew(Crew $crew, Carbon $refDate, array $existingKeys): array
    {
        $jabatan = $crew->jabatan;
        $jatahTipe = ((int) ($crew->jatah_cuti_tipe ?? 6)) === 12 ? 12 : 6;
        $rule = $jabatan ? $jabatan->cutiDiuangkanRule() : [
            'hak_cuti' => 6,
            'extra_cuti_hari' => 0,
            'total_cuti' => 6,
            'extra_cuti_nominal' => 800000,
        ];

        $tglJoin = $crew->tgl_hired?->copy()->startOfDay();
        $lamaLayarBulan = 0;
        $jatuhTempoCuti = null;
        $jatuhTempoCutiTerakhir = null;
        $cutiTerpakai = 0;
        $bulanProyek = 0;
        $extraEligible = false;
        $statusKelayakan = 'belum_join';
        $alasanTidakBerlaku = 'Tanggal join belum diisi';
        $hakCuti = $jatahTipe === 12 ? 12 : (int) $rule['hak_cuti'];
        $extraCutiAturan = $jatahTipe === 12 ? 0 : (int) $rule['extra_cuti_hari'];

        if ($tglJoin) {
            $lamaLayarBulan = $tglJoin->lte($refDate) ? (int) $tglJoin->diffInMonths($refDate) : 0;

            if ($jatahTipe === 12) {
                $joinYear = (int) $tglJoin->year;
                $refYear = (int) $refDate->year;
                $prorataTahunPertama = ((int) $tglJoin->month === 1 && (int) $tglJoin->day === 1)
                    ? 12
                    : max(0, min(12, 12 - (int) $tglJoin->month));

                if ($refYear <= $joinYear) {
                    $hakCuti = $prorataTahunPertama;
                    $jatuhTempoCuti = Carbon::create($joinYear + 1, 1, 1)->toDateString();
                    $jatuhTempoCutiTerakhir = null;
                    $statusKelayakan = 'belum_1_jan';
                    $alasanTidakBerlaku = 'Skema 12 hr/thn: baru aktif pada 01-01-' . ($joinYear + 1);
                } else {
                    $hakCuti = $refYear === $joinYear + 1 ? $prorataTahunPertama : 12;
                    $cycleStart = Carbon::create($refYear, 1, 1)->startOfDay();
                    $cycleEnd = Carbon::create($refYear, 12, 31)->startOfDay();
                    $cycleEndStr = $cycleEnd->toDateString();

                    $jatuhTempoCuti = $cycleStart->toDateString();
                    $jatuhTempoCutiTerakhir = $cycleEnd->lte($refDate) ? $cycleEndStr : null;

                    if ($hakCuti <= 0) {
                        $statusKelayakan = 'belum_1_jan';
                        $alasanTidakBerlaku = 'Join Desember: jatah 12 hari mulai aktif 01-01-' . ($joinYear + 2);
                    } else {
                        $cycleKey = $crew->id . '|' . $jatuhTempoCuti;
                        if (isset($existingKeys[$cycleKey])) {
                            $statusKelayakan = 'sudah_diajukan';
                            $alasanTidakBerlaku = 'Sudah diajukan pada periode tahun ini';
                        } else {
                            $cutiTerpakai = AbsensiHarian::where('crew_id', $crew->id)
                                ->where('status_kehadiran', 'cuti')
                                ->where('is_approved', true)
                                ->whereDate('tanggal', '>=', $jatuhTempoCuti)
                                ->whereDate('tanggal', '<=', $cycleEndStr)
                                ->count();

                            if ($cutiTerpakai > 0) {
                                $statusKelayakan = 'sudah_cuti';
                                $alasanTidakBerlaku = "Sudah menggunakan jatah cuti ({$cutiTerpakai} hari) pada tahun ini";
                            } else {
                                $statusKelayakan = 'memenuhi_syarat';
                                $alasanTidakBerlaku = null;
                            }
                        }
                    }
                }
            } elseif ($lamaLayarBulan < 6) {
                $jatuhTempoCuti = $tglJoin->copy()->addMonthsNoOverflow(6)->toDateString();
                $jatuhTempoCutiTerakhir = null;
                $statusKelayakan = 'belum_6_bulan';
                $alasanTidakBerlaku = "Masa kerja baru {$lamaLayarBulan} bulan (minimal 6 bulan)";
            } else {
                $cycleIndex = intdiv($lamaLayarBulan, 6);
                $cycleStart = $tglJoin->copy()->addMonthsNoOverflow($cycleIndex * 6);
                $cycleEnd = $tglJoin->copy()->addMonthsNoOverflow(($cycleIndex + 1) * 6)->subDay();
                $cycleEndStr = $cycleEnd->toDateString();

                $jatuhTempoCuti = $cycleStart->toDateString();
                // Jatuh tempo terakhir hanya ditampilkan jika sudah melewati/mencapai tanggal pengajuan
                $jatuhTempoCutiTerakhir = $cycleEnd->lte($refDate) ? $cycleEndStr : null;

                // Cek syarat Extra Cuti dari hasil absensi hadir proyek yang sudah di-ACC pada siklus 6 bulan sebelumnya (minimal 3 bulan)
                $prevCycleStart = $tglJoin->copy()->addMonthsNoOverflow(($cycleIndex - 1) * 6)->toDateString();
                $prevCycleEnd = $cycleStart->copy()->subDay()->toDateString();
                $bulanProyek = AbsensiHarian::where('crew_id', $crew->id)
                    ->where('status_kehadiran', 'hadir')
                    ->where('is_approved', true)
                    ->whereDate('tanggal', '>=', $prevCycleStart)
                    ->whereDate('tanggal', '<=', $prevCycleEnd)
                    ->pluck('tanggal')
                    ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                    ->unique()
                    ->count();
                $extraEligible = $bulanProyek >= 3;

                $cycleKey = $crew->id . '|' . $jatuhTempoCuti;
                if (isset($existingKeys[$cycleKey])) {
                    $statusKelayakan = 'sudah_diajukan';
                    $alasanTidakBerlaku = 'Sudah diajukan pada siklus jatuh tempo ini';
                } else {
                    $cutiTerpakai = AbsensiHarian::where('crew_id', $crew->id)
                        ->where('status_kehadiran', 'cuti')
                        ->where('is_approved', true)
                        ->whereDate('tanggal', '>=', $jatuhTempoCuti)
                        ->whereDate('tanggal', '<=', $cycleEndStr)
                        ->count();

                    if ($cutiTerpakai > 0) {
                        $statusKelayakan = 'sudah_cuti';
                        $alasanTidakBerlaku = "Sudah menggunakan jatah cuti ({$cutiTerpakai} hari) pada siklus ini";
                    } else {
                        $statusKelayakan = 'memenuhi_syarat';
                        $alasanTidakBerlaku = null;
                    }
                }
            }
        }

        $upahBasic = (float) $crew->gaji_pokok;
        $upahHarian = $upahBasic / 30;
        $extraCutiHari = $extraEligible ? $extraCutiAturan : 0;
        $totalHariCuti = $hakCuti + $extraCutiHari;
        $extraCutiNominal = $jatahTipe === 12 ? 0.0 : (float) $rule['extra_cuti_nominal'];

        $eligible = $statusKelayakan === 'memenuhi_syarat';
        $cutiDiuangkan = $eligible
            ? round(($totalHariCuti * $upahHarian) + $extraCutiNominal)
            : 0.0;

        return [
            'crew_id' => $crew->id,
            'pin' => $crew->pin,
            'nik' => $crew->nik,
            'nama' => $crew->nama,
            'jabatan' => $jabatan?->nama ?? '-',
            'armada_id' => $crew->armada_id,
            'nama_kapal' => $crew->armada ? ($crew->armada->nama ?: $crew->armada->kode) : 'Rumah / HO',
            'jatah_cuti_tipe' => $jatahTipe,
            'tgl_join' => $tglJoin?->toDateString(),
            'jatuh_tempo_cuti' => $jatuhTempoCuti,
            'jatuh_tempo_cuti_terakhir' => $jatuhTempoCutiTerakhir,
            'lama_layar_bulan' => $lamaLayarBulan,
            'hak_cuti' => $hakCuti,
            'extra_cuti_hari' => $extraCutiHari,
            'extra_cuti_aturan' => $extraCutiAturan,
            'bulan_proyek' => $bulanProyek,
            'extra_eligible' => $extraEligible,
            'total_cuti' => $totalHariCuti,
            'upah_basic' => $upahBasic,
            'upah_harian' => round($upahHarian, 2),
            'extra_cuti_nominal' => $extraCutiNominal,
            'cuti_diuangkan' => $cutiDiuangkan,
            'cuti_terpakai' => $cutiTerpakai,
            'eligible' => $eligible,
            'status_kelayakan' => $statusKelayakan,
            'alasan_tidak_berlaku' => $alasanTidakBerlaku,
            'no_rekening' => $crew->no_rekening,
            'nama_bank' => $crew->nama_bank,
            'nama_pemilik_rekening' => $crew->nama_pemilik_rekening ?: $crew->nama,
        ];
    }
}
