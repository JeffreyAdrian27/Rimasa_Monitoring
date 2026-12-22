<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\Crew;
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

        $rows = $crews->map(function (Crew $crew) use ($refDate) {
            $jabatan = $crew->jabatan;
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
            $statusKelayakan = 'belum_join';
            $alasanTidakBerlaku = 'Tanggal join belum diisi';

            if ($tglJoin) {
                $lamaLayarBulan = $tglJoin->lte($refDate) ? (int) $tglJoin->diffInMonths($refDate) : 0;

                if ($lamaLayarBulan < 6) {
                    $jatuhTempoCuti = $tglJoin->copy()->addMonthsNoOverflow(6)->toDateString();
                    $jatuhTempoCutiTerakhir = $tglJoin->copy()->addMonthsNoOverflow(12)->subDay()->toDateString();
                    $statusKelayakan = 'belum_6_bulan';
                    $alasanTidakBerlaku = "Masa kerja baru {$lamaLayarBulan} bulan (minimal 6 bulan)";
                } else {
                    $cycleIndex = intdiv($lamaLayarBulan, 6);
                    $cycleStart = $tglJoin->copy()->addMonthsNoOverflow($cycleIndex * 6);
                    $cycleEnd = $tglJoin->copy()->addMonthsNoOverflow(($cycleIndex + 1) * 6)->subDay();

                    $jatuhTempoCuti = $cycleStart->toDateString();
                    $jatuhTempoCutiTerakhir = $cycleEnd->toDateString();

                    // Cek apakah crew pernah mengambil cuti (approved) pada siklus 6 bulan aktif ini
                    $cutiTerpakai = AbsensiHarian::where('crew_id', $crew->id)
                        ->where('status_kehadiran', 'cuti')
                        ->where('is_approved', true)
                        ->whereDate('tanggal', '>=', $jatuhTempoCuti)
                        ->whereDate('tanggal', '<=', $jatuhTempoCutiTerakhir)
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

            $upahBasic = (float) $crew->gaji_pokok;
            $upahHarian = $upahBasic / 30;
            $hakCuti = $rule['hak_cuti'];
            $extraCutiHari = $rule['extra_cuti_hari'];
            $totalHariCuti = $rule['total_cuti'];
            $extraCutiNominal = $rule['extra_cuti_nominal'];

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
                'tgl_join' => $tglJoin?->toDateString(),
                'jatuh_tempo_cuti' => $jatuhTempoCuti,
                'jatuh_tempo_cuti_terakhir' => $jatuhTempoCutiTerakhir,
                'lama_layar_bulan' => $lamaLayarBulan,
                'hak_cuti' => $hakCuti,
                'extra_cuti_hari' => $extraCutiHari,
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
        })->values();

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
            'armada' => $armada,
            'jabatan_rules' => $jabatanRules,
        ]);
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
}
