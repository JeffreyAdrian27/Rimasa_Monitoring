<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Armada;
use App\Models\Crew;
use App\Models\DokumenArmada;
use App\Models\PolisAsuransi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $days = max(7, min(365, (int) $request->integer('days', 30)));
        $today = now()->toDateString();
        $threshold = now()->addDays($days)->toDateString();

        $dokumen = DokumenArmada::with(['armada.jenisAset', 'jenisDokumen'])
            ->where('is_active_version', true)
            ->where('is_permanen', false)
            ->whereHas('armada.jenisAset', fn ($q) => $q->where('kode', '!=', 'CRN')->where('kategori', '!=', 'crane'))
            ->orderBy('berlaku_off')
            ->get();

        $dokumenExpired = $dokumen->filter(fn ($d) => $d->berlaku_off && $d->berlaku_off->toDateString() < $today)->values();
        $dokumenExpiring = $dokumen->filter(fn ($d) => $d->berlaku_off && $d->berlaku_off->toDateString() >= $today && $d->berlaku_off->toDateString() <= $threshold)->values();

        $armadaAll = Armada::with('jenisAset')->where('is_active', true)->orderBy('kode')->get();
        $armadaMap = $armadaAll->keyBy('id');

        $polis = PolisAsuransi::with(['armada.jenisAset', 'jenisAsuransi', 'perusahaanAsuransi', 'agenAsuransi'])
            ->where('is_active_version', true)
            ->where('status_polis', 'aktif')
            ->orderBy('berlaku_off')
            ->get()
            ->map(function (PolisAsuransi $p) use ($armadaMap) {
                $unit = $p->armada ?? $armadaMap->get($p->armada_id);
                $asetLabel = $unit ? ($unit->kode . ' — ' . $unit->nama) : '-';

                return array_merge($p->toArray(), ['aset_label' => $asetLabel]);
            });

        $asuransiExpired = $polis->filter(fn ($p) => $p['berlaku_off'] && $p['berlaku_off'] < $today)->values();
        $asuransiExpiring = $polis->filter(fn ($p) => $p['berlaku_off'] && $p['berlaku_off'] >= $today && $p['berlaku_off'] <= $threshold)->values();

        // Uninsured assets from unified armada (respecting active policies & crane no_lambung_sejenis sharing)
        $coveredArmadaIds = [];
        $coveredCodes = [];
        foreach ($polis as $p) {
            if (! $p['berlaku_off'] || $p['berlaku_off'] < $today) {
                continue;
            }
            if (! empty($p['armada_id'])) {
                $coveredArmadaIds[$p['armada_id']] = true;
            }
            if (! empty($p['shared_armada_ids']) && is_array($p['shared_armada_ids'])) {
                foreach ($p['shared_armada_ids'] as $sid) {
                    $coveredArmadaIds[(int) $sid] = true;
                }
            }
            $unit = $armadaMap->get($p['armada_id']);
            if ($unit && ! empty($p['share_sejenis']) && ! empty($unit->no_lambung_sejenis)) {
                foreach (preg_split('/[\s,;]+/', strtoupper($unit->no_lambung_sejenis)) ?: [] as $tok) {
                    if (preg_match('/^([A-Z]+)(\d+)-([A-Z]*)(\d+)$/', $tok, $m)) {
                        for ($i = (int) $m[2]; $i <= (int) $m[4] && ($i - (int) $m[2]) <= 50; $i++) {
                            $coveredCodes[$m[1] . $i] = true;
                        }
                    } elseif ($tok !== '') {
                        $coveredCodes[$tok] = true;
                    }
                }
            }
        }

        $belumAsuransi = $armadaAll
            ->filter(fn (Armada $a) => ($a->perlu_asuransi ?? true) && ! isset($coveredArmadaIds[$a->id]) && ! isset($coveredCodes[strtoupper($a->kode)]))
            ->map(function (Armada $a) {
                $isCrane = strtoupper((string) $a->jenisAset?->kode) === 'CRN'
                    || strtolower((string) $a->jenisAset?->kategori) === 'crane';

                return [
                    'tipe' => $isCrane ? 'Crane' : ('Kapal (' . ($a->jenisAset?->kode ?? '-') . ')'),
                    'kode' => $a->kode,
                    'nama' => $isCrane && ($a->merk || $a->tipe_unit) ? trim("{$a->merk} {$a->tipe_unit}") : $a->nama,
                    'lokasi' => $isCrane ? ($a->serial_number ?: '-') : ($a->lokasi ?: '-'),
                ];
            })
            ->values();

        return response()->json([
            'days_window' => $days,
            'summary' => [
                'total_crew' => Crew::where('is_active', true)->count(),
                'total_armada' => Armada::where('is_active', true)->count(),
                'dokumen_expired_count' => $dokumenExpired->count(),
                'dokumen_expiring_count' => $dokumenExpiring->count(),
                'asuransi_expired_count' => $asuransiExpired->count(),
                'asuransi_expiring_count' => $asuransiExpiring->count(),
                'belum_asuransi_count' => $belumAsuransi->count(),
            ],
            'dokumen_expired' => $dokumenExpired,
            'dokumen_expiring' => $dokumenExpiring,
            'asuransi_expired' => $asuransiExpired,
            'asuransi_expiring' => $asuransiExpiring,
            'belum_asuransi' => $belumAsuransi,
        ]);
    }
}
