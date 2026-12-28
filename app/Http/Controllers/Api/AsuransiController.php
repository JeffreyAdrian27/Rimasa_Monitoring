<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgenAsuransi;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\JenisAsuransi;
use App\Models\KlaimAsuransi;
use App\Models\PerusahaanAsuransi;
use App\Models\PolisAsuransi;
use App\Models\StoredFile;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AsuransiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $daysWindow = max(7, min(365, (int) $request->integer('days', 30)));
        $today = Carbon::today();

        $armadaList = Armada::with('jenisAset')
            ->where('is_active', true)
            ->orderBy('kode')
            ->get()
            ->map(function (Armada $a) {
                $isCrane = strtoupper((string) $a->jenisAset?->kode) === 'CRN'
                    || strtolower((string) $a->jenisAset?->kategori) === 'crane';

                return array_merge($a->toArray(), [
                    'is_crane' => $isCrane,
                    'kategori_aset' => $isCrane ? 'crane' : 'kapal',
                    'sejenis_list' => $this->expandHullNumbers($a->no_lambung_sejenis),
                ]);
            });

        $armadaById = $armadaList->keyBy('id');
        $jenisList = JenisAsuransi::orderBy('kategori_aset')->orderBy('kode')->get();

        $rawPolis = PolisAsuransi::with(['armada.jenisAset', 'jenisAsuransi', 'perusahaanAsuransi', 'agenAsuransi', 'parent'])
            ->orderByDesc('is_active_version')
            ->orderBy('berlaku_off')
            ->orderByDesc('id')
            ->get();

        $formattedPolis = $rawPolis->map(fn (PolisAsuransi $p) => $this->formatPolis($p, $armadaById, $today, $daysWindow));

        $activePolis = $formattedPolis->where('is_active_version', true)->values();

        // Early Warning Alerts (expired + expiring within selected days window)
        $alerts = $activePolis
            ->filter(fn ($p) => in_array($p['status_berlaku'], ['expired', 'segera_expired'], true))
            ->sortBy('days_left')
            ->values();

        // Build map of covered (armada_kode -> set of jenis_kode) including Crane shared policies
        $coveredByUnitCode = [];
        $notCoveredByUnitCode = [];
        foreach ($activePolis as $p) {
            $jenisKode = strtoupper((string) ($p['jenis_asuransi']['kode'] ?? ''));
            if ($jenisKode === '') {
                continue;
            }
            $codes = $p['covered_units'] ?? [];
            foreach ($codes as $code) {
                $k = strtoupper($code);
                if ($p['status_polis'] === 'not_covered') {
                    $notCoveredByUnitCode[$k][$jenisKode] = true;
                } elseif (in_array($p['status_berlaku'], ['aktif', 'segera_expired', 'belum_lengkap'], true)) {
                    $coveredByUnitCode[$k][$jenisKode] = true;
                }
            }
        }

        // Uninsured Gap Detection across active armada units that require insurance (perlu_asuransi = true)
        $uninsuredGaps = [];
        $excludedArmada = [];
        foreach ($armadaList as $unit) {
            $perluAsuransi = array_key_exists('perlu_asuransi', $unit) ? (bool) $unit['perlu_asuransi'] : true;
            if (! $perluAsuransi) {
                $excludedArmada[] = [
                    'armada_id' => $unit['id'],
                    'kode' => $unit['kode'],
                    'nama' => $unit['nama'],
                    'is_crane' => $unit['is_crane'],
                    'tipe_label' => $unit['is_crane'] ? 'Crane' : ('Kapal (' . ($unit['jenis_aset']['kode'] ?? '-') . ')'),
                    'merk_tipe' => trim(implode(' ', array_filter([$unit['merk'] ?? null, $unit['tipe_unit'] ?? null]))) ?: '-',
                    'serial_number' => $unit['serial_number'] ?: '-',
                    'lokasi' => $unit['lokasi'] ?: '-',
                ];
                continue;
            }

            $kodeUpper = strtoupper((string) $unit['kode']);
            $expected = $unit['is_crane'] ? ['CPM', 'MARINE', 'WOB'] : ['MHL', 'PNI'];
            $activeSet = array_keys($coveredByUnitCode[$kodeUpper] ?? []);
            $notCovSet = array_keys($notCoveredByUnitCode[$kodeUpper] ?? []);
            $missing = array_values(array_diff($expected, $activeSet, $notCovSet));

            if (! empty($missing)) {
                $uninsuredGaps[] = [
                    'armada_id' => $unit['id'],
                    'kode' => $unit['kode'],
                    'nama' => $unit['nama'],
                    'is_crane' => $unit['is_crane'],
                    'tipe_label' => $unit['is_crane'] ? 'Crane' : ('Kapal (' . ($unit['jenis_aset']['kode'] ?? '-') . ')'),
                    'merk_tipe' => trim(implode(' ', array_filter([$unit['merk'] ?? null, $unit['tipe_unit'] ?? null]))) ?: '-',
                    'serial_number' => $unit['serial_number'] ?: '-',
                    'lokasi' => $unit['lokasi'] ?: '-',
                    'active_coverages' => $activeSet,
                    'not_covered' => $notCovSet,
                    'missing_coverages' => $missing,
                    'fully_uninsured' => count($activeSet) === 0,
                ];
            }
        }

        $klaimList = KlaimAsuransi::with(['armada', 'polis.jenisAsuransi', 'agen'])
            ->orderByDesc('tanggal_kejadian')
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total_polis_aktif' => $activePolis->where('status_polis', 'aktif')->whereIn('status_berlaku', ['aktif', 'segera_expired', 'belum_lengkap'])->count(),
            'expired_count' => $activePolis->where('status_berlaku', 'expired')->count(),
            'expiring_count' => $activePolis->where('status_berlaku', 'segera_expired')->count(),
            'uninsured_units' => collect($uninsuredGaps)->where('fully_uninsured', true)->count(),
            'gap_units' => count($uninsuredGaps),
            'excluded_units' => count($excludedArmada),
            'total_sum_insured' => (float) $activePolis->where('status_polis', 'aktif')->whereIn('status_berlaku', ['aktif', 'segera_expired', 'belum_lengkap'])->sum('nilai_pertanggungan'),
            'total_premi' => (float) $activePolis->where('status_polis', 'aktif')->whereIn('status_berlaku', ['aktif', 'segera_expired', 'belum_lengkap'])->sum('nilai_premi'),
            'klaim_aktif' => $klaimList->whereIn('status_klaim', ['dilaporkan', 'survei_adjuster', 'menunggu_kelengkapan', 'proses_pencairan'])->count(),
        ];

        return response()->json([
            'days_window' => $daysWindow,
            'summary' => $summary,
            'polis' => $formattedPolis->values(),
            'alerts' => $alerts,
            'uninsured_gaps' => $uninsuredGaps,
            'excluded_armada' => $excludedArmada,
            'klaim' => $klaimList,
            'armada' => $armadaList->values(),
            'masters' => [
                'jenis_asuransi' => $jenisList,
                'perusahaan_asuransi' => PerusahaanAsuransi::orderBy('nama')->get(),
                'agen_asuransi' => AgenAsuransi::orderBy('nama')->get(),
            ],
        ]);
    }

    public function togglePerluAsuransi(Request $request, Armada $armada): JsonResponse
    {
        $data = $request->validate([
            'perlu_asuransi' => ['required', 'boolean'],
        ]);

        $old = (bool) $armada->perlu_asuransi;
        $new = (bool) $data['perlu_asuransi'];
        $armada->update(['perlu_asuransi' => $new]);

        AuditLog::record('toggle_perlu_asuransi', 'asuransi', 'Armada', (string) $armada->id, [
            'perlu_asuransi' => $old,
        ], [
            'kode' => $armada->kode,
            'nama' => $armada->nama,
            'perlu_asuransi' => $new,
        ]);

        return response()->json([
            'message' => $new
                ? "Unit {$armada->kode} ({$armada->nama}) diaktifkan kembali dalam pantauan asuransi."
                : "Unit {$armada->kode} ({$armada->nama}) ditandai tidak perlu asuransi dan disembunyikan dari daftar gap.",
            'armada' => $armada,
        ]);
    }

    public function syncExcludedArmada(Request $request): JsonResponse
    {
        $data = $request->validate([
            'excluded_armada_ids' => ['present', 'array'],
            'excluded_armada_ids.*' => ['integer', 'exists:armada,id'],
        ]);

        $excludedIds = array_values(array_unique(array_map('intval', $data['excluded_armada_ids'])));

        if (empty($excludedIds)) {
            Armada::where('is_active', true)->update(['perlu_asuransi' => true]);
        } else {
            Armada::where('is_active', true)
                ->whereIn('id', $excludedIds)
                ->update(['perlu_asuransi' => false]);
            Armada::where('is_active', true)
                ->whereNotIn('id', $excludedIds)
                ->update(['perlu_asuransi' => true]);
        }

        AuditLog::record('sync_excluded_asuransi', 'asuransi', 'Armada', 'bulk', null, [
            'excluded_count' => count($excludedIds),
            'excluded_armada_ids' => $excludedIds,
        ]);

        return response()->json([
            'message' => count($excludedIds) > 0
                ? count($excludedIds) . ' unit ditandai tidak perlu asuransi dan disembunyikan dari daftar peringatan/gap.'
                : 'Semua unit aktif kembali dipantau dalam daftar asuransi.',
            'excluded_count' => count($excludedIds),
        ]);
    }

    public function storePolis(Request $request): JsonResponse
    {
        $data = $this->validatePolis($request);
        $armada = Armada::with('jenisAset')->findOrFail($data['armada_id']);
        $isCrane = strtoupper((string) $armada->jenisAset?->kode) === 'CRN'
            || strtolower((string) $armada->jenisAset?->kategori) === 'crane';
        $isNotCovered = ($data['status_polis'] ?? 'aktif') === 'not_covered';

        $sharedIds = $isCrane && ! $isNotCovered
            ? array_values(array_unique(array_filter(array_map('intval', $data['shared_armada_ids'] ?? []), fn ($id) => $id > 0 && $id !== $armada->id)))
            : [];

        if (! $isNotCovered) {
            $ignoreIds = ! empty($data['parent_id']) ? [(int) $data['parent_id']] : [];
            if ($conflict = $this->findDuplicateActiveCoverage($armada->id, $sharedIds, (int) $data['jenis_asuransi_id'], $ignoreIds)) {
                return response()->json(['message' => $conflict], 422);
            }
        }

        // If renewing an existing policy, archive old active version
        if (! empty($data['parent_id'])) {
            PolisAsuransi::where('id', $data['parent_id'])->update(['is_active_version' => false]);
            PolisAsuransi::where('armada_id', $armada->id)
                ->where('jenis_asuransi_id', $data['jenis_asuransi_id'])
                ->where('is_active_version', true)
                ->update(['is_active_version' => false]);
        }

        $polis = PolisAsuransi::create([
            'armada_id' => $armada->id,
            'parent_id' => $data['parent_id'] ?? null,
            'is_active_version' => true,
            'status_polis' => $isNotCovered ? 'not_covered' : 'aktif',
            'aset_type' => $isCrane ? 'crane' : 'kapal',
            'aset_id' => $armada->id,
            'jenis_asuransi_id' => $data['jenis_asuransi_id'],
            'perusahaan_asuransi_id' => $isNotCovered ? null : ($data['perusahaan_asuransi_id'] ?? null),
            'agen_asuransi_id' => $isNotCovered ? null : ($data['agen_asuransi_id'] ?? null),
            'no_polis' => $isNotCovered ? null : ($data['no_polis'] ?? null),
            'nilai_pertanggungan' => $isNotCovered ? 0 : ($data['nilai_pertanggungan'] ?? 0),
            'nilai_premi' => $isNotCovered ? 0 : ($data['nilai_premi'] ?? 0),
            'berlaku_on' => $isNotCovered ? null : ($data['berlaku_on'] ?? null),
            'berlaku_off' => $isNotCovered ? null : ($data['berlaku_off'] ?? null),
            'share_sejenis' => $isCrane && ! $isNotCovered && (bool) ($data['share_sejenis'] ?? false),
            'shared_armada_ids' => $sharedIds,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record(
            ! empty($data['parent_id']) ? 'renew_polis' : 'create_polis',
            'asuransi',
            'PolisAsuransi',
            (string) $polis->id,
            null,
            ['armada_id' => $armada->id, 'jenis_asuransi_id' => $polis->jenis_asuransi_id, 'status_polis' => $polis->status_polis]
        );

        return response()->json([
            'message' => ! empty($data['parent_id'])
                ? 'Polis berhasil diperpanjang dan versi lama diarsipkan.'
                : 'Polis asuransi berhasil disimpan.',
            'polis' => $polis,
        ], 201);
    }

    public function updatePolis(Request $request, PolisAsuransi $polis): JsonResponse
    {
        $data = $this->validatePolis($request);
        $armada = Armada::with('jenisAset')->findOrFail($data['armada_id']);
        $isCrane = strtoupper((string) $armada->jenisAset?->kode) === 'CRN'
            || strtolower((string) $armada->jenisAset?->kategori) === 'crane';
        $isNotCovered = ($data['status_polis'] ?? 'aktif') === 'not_covered';

        $old = $polis->only(['no_polis', 'status_polis', 'nilai_pertanggungan', 'nilai_premi', 'berlaku_on', 'berlaku_off']);

        $sharedIds = $isCrane && ! $isNotCovered
            ? array_values(array_unique(array_filter(array_map('intval', $data['shared_armada_ids'] ?? []), fn ($id) => $id > 0 && $id !== $armada->id)))
            : [];

        if (! $isNotCovered) {
            if ($conflict = $this->findDuplicateActiveCoverage($armada->id, $sharedIds, (int) $data['jenis_asuransi_id'], [$polis->id])) {
                return response()->json(['message' => $conflict], 422);
            }
        }

        $polis->update([
            'armada_id' => $armada->id,
            'aset_type' => $isCrane ? 'crane' : 'kapal',
            'aset_id' => $armada->id,
            'status_polis' => $isNotCovered ? 'not_covered' : 'aktif',
            'jenis_asuransi_id' => $data['jenis_asuransi_id'],
            'perusahaan_asuransi_id' => $isNotCovered ? null : ($data['perusahaan_asuransi_id'] ?? null),
            'agen_asuransi_id' => $isNotCovered ? null : ($data['agen_asuransi_id'] ?? null),
            'no_polis' => $isNotCovered ? null : ($data['no_polis'] ?? null),
            'nilai_pertanggungan' => $isNotCovered ? 0 : ($data['nilai_pertanggungan'] ?? 0),
            'nilai_premi' => $isNotCovered ? 0 : ($data['nilai_premi'] ?? 0),
            'berlaku_on' => $isNotCovered ? null : ($data['berlaku_on'] ?? null),
            'berlaku_off' => $isNotCovered ? null : ($data['berlaku_off'] ?? null),
            'share_sejenis' => $isCrane && ! $isNotCovered && (bool) ($data['share_sejenis'] ?? false),
            'shared_armada_ids' => $sharedIds,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_polis', 'asuransi', 'PolisAsuransi', (string) $polis->id, $old, $polis->only(['no_polis', 'status_polis', 'nilai_pertanggungan', 'nilai_premi']));

        return response()->json(['message' => 'Polis asuransi berhasil diperbarui.']);
    }

    public function cancelPolis(Request $request, PolisAsuransi $polis): JsonResponse
    {
        $data = $request->validate([
            'cancelled_at' => ['required', 'date'],
            'alasan_batal' => ['required', 'string', 'max:255'],
        ]);

        $old = $polis->only(['status_polis', 'cancelled_at', 'alasan_batal']);

        $polis->update([
            'status_polis' => 'dibatalkan',
            'cancelled_at' => $data['cancelled_at'],
            'alasan_batal' => trim($data['alasan_batal']),
        ]);

        AuditLog::record('cancel_polis', 'asuransi', 'PolisAsuransi', (string) $polis->id, $old, [
            'status_polis' => 'dibatalkan',
            'cancelled_at' => $data['cancelled_at'],
            'alasan_batal' => trim($data['alasan_batal']),
        ]);

        return response()->json(['message' => 'Polis asuransi berhasil dibatalkan.']);
    }

    public function destroyPolis(PolisAsuransi $polis): JsonResponse
    {
        $id = (string) $polis->id;
        if ($polis->file_path) {
            StoredFile::deleteByPath($polis->file_path);
        }
        $polis->delete();
        AuditLog::record('delete_polis', 'asuransi', 'PolisAsuransi', $id);

        return response()->json(['message' => 'Polis asuransi berhasil dihapus.']);
    }

    public function uploadPolisFile(Request $request, PolisAsuransi $polis): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
        ]);

        $stored = StoredFile::putUploadedFile('asuransi', $request->file('file'), $polis->file_path);

        $polis->update([
            'file_path' => $stored['path'],
            'file_original_name' => $stored['original_name'],
        ]);

        AuditLog::record('upload_polis_file', 'asuransi', 'PolisAsuransi', (string) $polis->id, null, [
            'original_name' => $polis->file_original_name,
            'size_bytes' => $stored['size'],
        ]);

        $sizeMb = number_format($stored['size'] / 1048576, 2);
        $origMb = number_format($stored['original_size'] / 1048576, 2);
        $msg = $stored['size'] < $stored['original_size']
            ? "Softcopy polis dikompres ({$origMb} MB → {$sizeMb} MB) dan tersimpan permanen di database."
            : "Softcopy polis ({$sizeMb} MB) tersimpan permanen di database.";

        return response()->json(['message' => $msg]);
    }

    public function downloadPolisFile(PolisAsuransi $polis): Response
    {
        $found = StoredFile::readByPath(
            $polis->file_path,
            $polis->file_original_name ?: ('polis-' . $polis->id . '.pdf')
        );
        if (! $found) {
            abort(404, 'File polis tidak ditemukan di server. Silakan upload ulang softcopy polis ini.');
        }

        $safeName = str_replace('"', '', $found['name']);

        return response($found['content'], 200, [
            'Content-Type' => $found['mime'],
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'Content-Length' => (string) strlen($found['content']),
        ]);
    }

    public function previewPolisFile(Request $request, PolisAsuransi $polis): Response|JsonResponse
    {
        $ext = strtolower(pathinfo((string) $polis->file_path, PATHINFO_EXTENSION));
        $found = StoredFile::readByPath(
            $polis->file_path,
            $polis->file_original_name ?: ('polis-' . $polis->id . '.' . ($ext ?: 'pdf'))
        );
        if (! $found) {
            return response()->json([
                'message' => 'File polis tidak ditemukan di server. Silakan upload ulang softcopy polis ini.',
            ], 404);
        }

        // Return base64 JSON when requested by inline modal preview so download managers (e.g. IDM) never intercept it
        if ($request->boolean('inline_json')) {
            return response()->json([
                'mime' => $found['mime'],
                'name' => $found['name'],
                'data' => base64_encode($found['content']),
            ]);
        }

        $safeName = str_replace('"', '', $found['name']);

        return response($found['content'], 200, [
            'Content-Type' => $found['mime'],
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'Content-Length' => (string) strlen($found['content']),
        ]);
    }

    // --- KLAIM ASURANSI ---
    public function storeKlaim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'armada_id' => ['required', 'exists:armada,id'],
            'polis_asuransi_id' => ['nullable', 'exists:polis_asuransi,id'],
            'agen_asuransi_id' => ['nullable', 'exists:agen_asuransi,id'],
            'tanggal_kejadian' => ['required', 'date'],
            'no_laporan' => ['nullable', 'string', 'max:100'],
            'deskripsi_kejadian' => ['required', 'string', 'max:2000'],
            'estimasi_klaim' => ['nullable', 'numeric', 'min:0'],
            'nilai_disetujui' => ['nullable', 'numeric', 'min:0'],
            'status_klaim' => ['required', 'in:dilaporkan,survei_adjuster,menunggu_kelengkapan,proses_pencairan,cair,ditolak'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $klaim = KlaimAsuransi::create($data + [
            'estimasi_klaim' => $data['estimasi_klaim'] ?? 0,
            'nilai_disetujui' => $data['nilai_disetujui'] ?? 0,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('create_klaim_asuransi', 'asuransi', 'KlaimAsuransi', (string) $klaim->id, null, $data);

        return response()->json(['message' => 'Log klaim asuransi berhasil dicatat.', 'klaim' => $klaim], 201);
    }

    public function updateKlaim(Request $request, KlaimAsuransi $klaim): JsonResponse
    {
        $data = $request->validate([
            'armada_id' => ['required', 'exists:armada,id'],
            'polis_asuransi_id' => ['nullable', 'exists:polis_asuransi,id'],
            'agen_asuransi_id' => ['nullable', 'exists:agen_asuransi,id'],
            'tanggal_kejadian' => ['required', 'date'],
            'no_laporan' => ['nullable', 'string', 'max:100'],
            'deskripsi_kejadian' => ['required', 'string', 'max:2000'],
            'estimasi_klaim' => ['nullable', 'numeric', 'min:0'],
            'nilai_disetujui' => ['nullable', 'numeric', 'min:0'],
            'status_klaim' => ['required', 'in:dilaporkan,survei_adjuster,menunggu_kelengkapan,proses_pencairan,cair,ditolak'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $klaim->update($data);
        AuditLog::record('update_klaim_asuransi', 'asuransi', 'KlaimAsuransi', (string) $klaim->id, null, $data);

        return response()->json(['message' => 'Data klaim asuransi berhasil diperbarui.']);
    }

    public function updateKlaimStatus(Request $request, KlaimAsuransi $klaim): JsonResponse
    {
        $data = $request->validate([
            'status_klaim' => ['required', 'in:dilaporkan,survei_adjuster,menunggu_kelengkapan,proses_pencairan,cair,ditolak'],
        ]);

        $old = ['status_klaim' => $klaim->status_klaim];
        $klaim->update(['status_klaim' => $data['status_klaim']]);
        AuditLog::record('update_klaim_status', 'asuransi', 'KlaimAsuransi', (string) $klaim->id, $old, $data);

        return response()->json(['message' => 'Status klaim berhasil diperbarui.']);
    }

    public function destroyKlaim(KlaimAsuransi $klaim): JsonResponse
    {
        $id = (string) $klaim->id;
        $klaim->delete();
        AuditLog::record('delete_klaim_asuransi', 'asuransi', 'KlaimAsuransi', $id);

        return response()->json(['message' => 'Log klaim asuransi berhasil dihapus.']);
    }

    // --- MASTER PERUSAHAAN ASURANSI & AGEN/BROKER (TERPADU) ---
    public function storePerusahaan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'agen' => ['nullable', 'string', 'max:120'],
            'pic_nama' => ['nullable', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:120'],
        ]);

        $row = PerusahaanAsuransi::create($data);
        AuditLog::record('create_perusahaan_asuransi', 'asuransi', 'PerusahaanAsuransi', (string) $row->id, null, $data);

        return response()->json(['message' => 'Perusahaan asuransi & agen berhasil ditambahkan.', 'perusahaan' => $row], 201);
    }

    public function updatePerusahaan(Request $request, PerusahaanAsuransi $perusahaan): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'agen' => ['nullable', 'string', 'max:120'],
            'pic_nama' => ['nullable', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:120'],
        ]);

        $perusahaan->update($data);
        AuditLog::record('update_perusahaan_asuransi', 'asuransi', 'PerusahaanAsuransi', (string) $perusahaan->id, null, $data);

        return response()->json(['message' => 'Perusahaan asuransi & agen berhasil diperbarui.']);
    }

    public function destroyPerusahaan(PerusahaanAsuransi $perusahaan): JsonResponse
    {
        $id = (string) $perusahaan->id;
        $perusahaan->delete();
        AuditLog::record('delete_perusahaan_asuransi', 'asuransi', 'PerusahaanAsuransi', $id);

        return response()->json(['message' => 'Perusahaan asuransi berhasil dihapus.']);
    }

    public function storeAgen(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'pic_nama' => ['nullable', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:120'],
        ]);

        $row = AgenAsuransi::create($data);
        AuditLog::record('create_agen_asuransi', 'asuransi', 'AgenAsuransi', (string) $row->id, null, $data);

        return response()->json(['message' => 'Agen / broker berhasil ditambahkan.', 'agen' => $row], 201);
    }

    public function updateAgen(Request $request, AgenAsuransi $agen): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'pic_nama' => ['nullable', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:120'],
        ]);

        $agen->update($data);
        AuditLog::record('update_agen_asuransi', 'asuransi', 'AgenAsuransi', (string) $agen->id, null, $data);

        return response()->json(['message' => 'Agen / broker berhasil diperbarui.']);
    }

    public function destroyAgen(AgenAsuransi $agen): JsonResponse
    {
        $id = (string) $agen->id;
        $agen->delete();
        AuditLog::record('delete_agen_asuransi', 'asuransi', 'AgenAsuransi', $id);

        return response()->json(['message' => 'Agen / broker berhasil dihapus.']);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $today = Carbon::today();
        $includeHistory = $request->boolean('include_history', false);

        $armadaById = Armada::with('jenisAset')->get()->map(function (Armada $a) {
            $isCrane = strtoupper((string) $a->jenisAset?->kode) === 'CRN'
                || strtolower((string) $a->jenisAset?->kategori) === 'crane';

            return array_merge($a->toArray(), [
                'is_crane' => $isCrane,
                'sejenis_list' => $this->expandHullNumbers($a->no_lambung_sejenis),
            ]);
        })->keyBy('id');

        $query = PolisAsuransi::with(['armada.jenisAset', 'jenisAsuransi', 'perusahaanAsuransi', 'agenAsuransi', 'parent'])
            ->orderBy('berlaku_off');

        if (! $includeHistory) {
            $query->where('is_active_version', true);
        }

        $rows = $query->get()->map(fn (PolisAsuransi $p) => $this->formatPolis($p, $armadaById, $today, 30));
        $filename = 'rekap-asuransi-armada-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Aset',
                'Tipe',
                'Menaungi Unit Sejenis',
                'Coverage',
                'Status',
                'No Polis',
                'Perusahaan Asuransi',
                'Agen / Broker',
                'Nilai Pertanggungan (Rp)',
                'Nilai Premi (Rp)',
                'Berlaku On',
                'Berlaku Off',
                'Sisa Hari',
                'Keterangan',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['aset_label'],
                    $r['is_crane'] ? 'Crane' : 'Kapal',
                    ! empty($r['shared_sejenis']) ? implode(', ', $r['shared_sejenis']) : '-',
                    $r['jenis_asuransi']['kode'] ?? '-',
                    strtoupper($r['status_label']),
                    $r['no_polis'] ?? '-',
                    $r['perusahaan_asuransi']['nama'] ?? '-',
                    $r['perusahaan_asuransi']['agen'] ?? ($r['agen_asuransi']['nama'] ?? '-'),
                    $r['nilai_pertanggungan'],
                    $r['nilai_premi'],
                    $r['berlaku_on'] ?? '-',
                    $r['berlaku_off'] ?? '-',
                    $r['days_left'] !== null ? $r['days_left'] . ' hari' : '-',
                    $r['status_polis'] === 'dibatalkan'
                        ? trim('Dibatalkan ' . ($r['cancelled_at'] ?? '') . ($r['alasan_batal'] ? ' — ' . $r['alasan_batal'] : ''))
                        : ($r['keterangan'] ?? ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function findDuplicateActiveCoverage(int $primaryArmadaId, array $sharedArmadaIds, int $jenisAsuransiId, array $ignorePolisIds = []): ?string
    {
        $today = Carbon::today()->toDateString();
        $targetIds = array_values(array_unique(array_merge([$primaryArmadaId], $sharedArmadaIds)));

        $existing = PolisAsuransi::with(['armada', 'jenisAsuransi'])
            ->where('is_active_version', true)
            ->where('status_polis', 'aktif')
            ->where('jenis_asuransi_id', $jenisAsuransiId)
            ->whereNotNull('berlaku_off')
            ->where('berlaku_off', '>=', $today)
            ->when(! empty($ignorePolisIds), fn ($q) => $q->whereNotIn('id', $ignorePolisIds))
            ->get();

        if ($existing->isEmpty()) {
            return null;
        }

        $armadaCodes = Armada::whereIn('id', $targetIds)->pluck('kode', 'id');

        foreach ($existing as $p) {
            $coveredIds = array_values(array_unique(array_filter(array_merge(
                [$p->armada_id ? (int) $p->armada_id : 0],
                is_array($p->shared_armada_ids) ? array_map('intval', $p->shared_armada_ids) : []
            ))));

            foreach ($targetIds as $tid) {
                if (in_array($tid, $coveredIds, true)) {
                    $unitKode = $armadaCodes[$tid] ?? ('#' . $tid);
                    $covKode = $p->jenisAsuransi?->kode ?? 'coverage ini';
                    $ownerKode = $p->armada?->kode ?? '-';
                    $noPol = $p->no_polis ? " ({$p->no_polis})" : '';

                    return "Unit {$unitKode} sudah memiliki polis aktif untuk coverage {$covKode} pada {$ownerKode}{$noPol}.";
                }
            }
        }

        return null;
    }

    private function validatePolis(Request $request): array
    {
        $isNotCovered = $request->input('status_polis') === 'not_covered';

        return $request->validate([
            'armada_id' => ['required', 'exists:armada,id'],
            'parent_id' => ['nullable', 'exists:polis_asuransi,id'],
            'status_polis' => ['required', 'in:aktif,not_covered'],
            'jenis_asuransi_id' => ['required', 'exists:jenis_asuransi,id'],
            'perusahaan_asuransi_id' => [$isNotCovered ? 'nullable' : 'required', 'nullable', 'exists:perusahaan_asuransi,id'],
            'agen_asuransi_id' => ['nullable', 'exists:agen_asuransi,id'],
            'no_polis' => ['nullable', 'string', 'max:100'],
            'nilai_pertanggungan' => ['nullable', 'numeric', 'min:0'],
            'nilai_premi' => ['nullable', 'numeric', 'min:0'],
            'berlaku_on' => [$isNotCovered ? 'nullable' : 'required', 'nullable', 'date'],
            'berlaku_off' => [$isNotCovered ? 'nullable' : 'required', 'nullable', 'date', 'after_or_equal:berlaku_on'],
            'share_sejenis' => ['boolean'],
            'shared_armada_ids' => ['nullable', 'array'],
            'shared_armada_ids.*' => ['integer', 'exists:armada,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function formatPolis(PolisAsuransi $p, $armadaById, Carbon $today, int $daysWindow): array
    {
        $unit = $armadaById->get($p->armada_id);
        $isCrane = $unit ? (bool) $unit['is_crane'] : ($p->aset_type === 'crane');
        $kode = $unit['kode'] ?? '-';
        $nama = $unit['nama'] ?? '-';
        $sharedIds = is_array($p->shared_armada_ids) ? array_map('intval', $p->shared_armada_ids) : [];
        $sharedFromIds = [];
        foreach ($sharedIds as $sid) {
            $su = $armadaById->get($sid);
            if ($su && ! empty($su['kode'])) {
                $sharedFromIds[] = $su['kode'];
            }
        }
        $sejenis = array_values(array_unique(array_filter($sharedFromIds, fn ($c) => strtoupper($c) !== strtoupper($kode))));
        $coveredUnits = array_values(array_unique(array_filter(array_merge([$kode], $sejenis))));

        $daysLeft = ($p->status_polis === 'aktif' && $p->berlaku_off)
            ? (int) $today->diffInDays($p->berlaku_off, false)
            : null;

        $durationDays = ($p->berlaku_on && $p->berlaku_off)
            ? (int) $p->berlaku_on->diffInDays($p->berlaku_off)
            : null;

        if (! $p->is_active_version) {
            $status = 'superseded';
            $statusLabel = 'Arsip Perpanjangan';
            $bucket = null;
        } elseif ($p->status_polis === 'dibatalkan') {
            $status = 'dibatalkan';
            $statusLabel = 'Dibatalkan';
            $bucket = null;
        } elseif ($p->status_polis === 'not_covered') {
            $status = 'not_covered';
            $statusLabel = 'Tidak Diambil';
            $bucket = null;
        } elseif ($daysLeft === null) {
            $status = 'belum_lengkap';
            $statusLabel = 'Belum Lengkap';
            $bucket = null;
        } elseif ($daysLeft < 0) {
            $status = 'expired';
            $statusLabel = 'Expired';
            $bucket = 'expired';
        } elseif ($daysLeft <= $daysWindow) {
            $status = 'segera_expired';
            $statusLabel = "H-{$daysLeft}";
            $bucket = $daysLeft <= 7 ? 'H-7' : ($daysLeft <= 14 ? 'H-14' : ($daysLeft <= 30 ? 'H-30' : ($daysLeft <= 60 ? 'H-60' : 'H-90')));
        } else {
            $status = 'aktif';
            $statusLabel = 'Aktif';
            $bucket = null;
        }

        return array_merge($p->toArray(), [
            'is_crane' => $isCrane,
            'aset_kode' => $kode,
            'aset_label' => "{$kode} — {$nama}",
            'shared_sejenis' => $sejenis,
            'covered_units' => $coveredUnits,
            'days_left' => $daysLeft,
            'duration_days' => $durationDays,
            'is_short_term' => $durationDays !== null && $durationDays <= 14,
            'status_berlaku' => $status,
            'status_label' => $statusLabel,
            'warning_bucket' => $bucket,
            'prev_sum_insured' => $p->parent ? (float) $p->parent->nilai_pertanggungan : null,
            'prev_premi' => $p->parent ? (float) $p->parent->nilai_premi : null,
            'has_file' => ! empty($p->file_path),
            'preview_url' => $p->file_path ? "/files/asuransi/{$p->id}/preview" : null,
            'download_url' => $p->file_path ? "/files/asuransi/{$p->id}" : null,
        ]);
    }

    /**
     * Expand comma-separated or range hull numbers like "K20-K24" or "K20, K21, K22" into ["K20","K21",...].
     */
    private function expandHullNumbers(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }

        $result = [];
        foreach (preg_split('/[\s,;]+/', $raw) ?: [] as $token) {
            $token = strtoupper(trim($token));
            if ($token === '') {
                continue;
            }
            if (preg_match('/^([A-Z]+)(\d+)-([A-Z]*)(\d+)$/', $token, $m)) {
                $prefix = $m[1];
                $start = (int) $m[2];
                $end = (int) $m[4];
                if ($end >= $start && ($end - $start) <= 50) {
                    for ($i = $start; $i <= $end; $i++) {
                        $result[] = $prefix . $i;
                    }
                    continue;
                }
            }
            $result[] = $token;
        }

        return array_values(array_unique($result));
    }
}
