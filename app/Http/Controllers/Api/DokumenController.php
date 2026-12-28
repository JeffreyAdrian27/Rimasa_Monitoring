<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\DokumenArmada;
use App\Models\DokumenRiwayat;
use App\Models\DokumenWajibTemplate;
use App\Models\JenisDokumen;
use App\Models\StoredFile;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenController extends Controller
{
    public function index(): JsonResponse
    {
        $today = Carbon::today();
        $armadaList = Armada::with('jenisAset')
            ->where('is_active', true)
            ->whereHas('jenisAset', fn ($q) => $q->where('kode', '!=', 'CRN')->where('kategori', '!=', 'crane'))
            ->orderBy('kode')
            ->get();
        $vesselIds = $armadaList->pluck('id')->all();
        $jenisList = JenisDokumen::orderBy('nama')->get();
        $templateCategories = DB::table('dokumen_template_kategori')->orderBy('id')->get(['key', 'nama']);
        $templates = DokumenWajibTemplate::with('jenisDokumen')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('kategori_dokumen');

        $allDocs = DokumenArmada::with(['armada.jenisAset', 'jenisDokumen', 'parent'])
            ->whereIn('armada_id', $vesselIds)
            ->orderByDesc('is_active_version')
            ->orderBy('armada_id')
            ->orderBy('jenis_dokumen_id')
            ->orderByDesc('id')
            ->get();

        $wajibSetByVessel = [];
        foreach ($armadaList as $vessel) {
            $cat = $vessel->kategori_dokumen ?: $this->inferKategori($vessel);
            foreach (($templates->get($cat) ?? collect()) as $tpl) {
                $wajibSetByVessel[$vessel->id][$tpl->jenis_dokumen_id] = true;
            }
        }

        $formattedDocs = $allDocs->map(function (DokumenArmada $d) use ($today, $wajibSetByVessel) {
            $formatted = $this->formatDocument($d, $today);
            $formatted['is_wajib'] = isset($wajibSetByVessel[$d->armada_id][$d->jenis_dokumen_id]);

            return $formatted;
        });

        // Active docs indexed by [armada_id][jenis_dokumen_id]
        $activeByVesselAndType = [];
        foreach ($formattedDocs as $doc) {
            if (! $doc['is_active_version']) {
                continue;
            }
            $aid = $doc['armada_id'];
            $jid = $doc['jenis_dokumen_id'];
            // Keep most recent active doc per vessel + certificate type
            if (! isset($activeByVesselAndType[$aid][$jid])) {
                $activeByVesselAndType[$aid][$jid] = $doc;
            }
        }

        // 1. Checklist kelengkapan wajib per kapal
        $checklistPerKapal = [];
        $totalMissingWajib = 0;
        foreach ($armadaList as $vessel) {
            $cat = $vessel->kategori_dokumen ?: $this->inferKategori($vessel);
            $requiredItems = $templates->get($cat) ?? collect();

            $items = [];
            $validCount = 0;
            $expiringCount = 0;
            $expiredCount = 0;
            $missingCount = 0;

            foreach ($requiredItems as $tpl) {
                $doc = $activeByVesselAndType[$vessel->id][$tpl->jenis_dokumen_id] ?? null;
                if (! $doc) {
                    $missingCount++;
                    $totalMissingWajib++;
                    $items[] = [
                        'jenis_dokumen_id' => $tpl->jenis_dokumen_id,
                        'jenis_dokumen_nama' => $tpl->jenisDokumen?->nama ?? '-',
                        'status_berlaku' => 'missing',
                        'dokumen_id' => null,
                        'no_dokumen' => null,
                        'effective_berlaku_off' => null,
                        'tgl_endorse' => null,
                        'is_permanen' => false,
                        'no_po' => null,
                        'status_proses' => null,
                        'has_file' => false,
                        'preview_url' => null,
                        'download_url' => null,
                    ];
                } else {
                    $st = $doc['status_berlaku'];
                    if ($st === 'valid') {
                        $validCount++;
                    } elseif ($st === 'expired') {
                        $expiredCount++;
                    } elseif ($st === 'expiring_30') {
                        $expiringCount++;
                    } else {
                        $missingCount++;
                        $totalMissingWajib++;
                    }

                    $items[] = [
                        'jenis_dokumen_id' => $tpl->jenis_dokumen_id,
                        'jenis_dokumen_nama' => $tpl->jenisDokumen?->nama ?? '-',
                        'status_berlaku' => $st,
                        'dokumen_id' => $doc['id'],
                        'no_dokumen' => $doc['no_dokumen'],
                        'effective_berlaku_off' => $doc['effective_berlaku_off'],
                        'tgl_endorse' => $doc['tgl_endorse'],
                        'is_permanen' => $doc['is_permanen'],
                        'no_po' => $doc['no_po'],
                        'status_proses' => $doc['status_proses'],
                        'has_file' => $doc['has_file'],
                        'preview_url' => $doc['preview_url'],
                        'download_url' => $doc['download_url'],
                    ];
                }
            }

            $totalWajib = $requiredItems->count();
            $terpenuhi = max(0, $totalWajib - $missingCount);
            $dockingDays = $vessel->next_docking ? $today->diffInDays($vessel->next_docking, false) : null;

            $checklistPerKapal[] = [
                'armada_id' => $vessel->id,
                'kode' => $vessel->kode,
                'nama' => $vessel->nama,
                'jenis_aset' => $vessel->jenisAset?->nama,
                'kategori_dokumen' => $cat,
                'next_docking' => $vessel->next_docking?->toDateString(),
                'docking_days_left' => $dockingDays,
                'total_wajib' => $totalWajib,
                'terpenuhi' => $terpenuhi,
                'valid' => $validCount,
                'expiring' => $expiringCount,
                'expired' => $expiredCount,
                'missing' => $missingCount,
                'items' => $items,
            ];
        }

        // 2. Auto-Generated Matrix View (replaces manual DOK. LEGAL KAPAL)
        $matrixRows = [];
        foreach ($jenisList as $jd) {
            $cells = [];
            foreach ($armadaList as $vessel) {
                $cat = $vessel->kategori_dokumen ?: $this->inferKategori($vessel);
                $isWajib = ($templates->get($cat) ?? collect())->contains('jenis_dokumen_id', $jd->id);
                $doc = $activeByVesselAndType[$vessel->id][$jd->id] ?? null;

                if ($doc) {
                    $cells[$vessel->id] = [
                        'status' => $doc['status_berlaku'],
                        'dokumen_id' => $doc['id'],
                        'no_dokumen' => $doc['no_dokumen'],
                        'berlaku_off' => $doc['effective_berlaku_off'],
                        'tgl_endorse' => $doc['tgl_endorse'],
                        'is_permanen' => $doc['is_permanen'],
                        'no_po' => $doc['no_po'],
                        'is_wajib' => $isWajib,
                    ];
                } else {
                    $cells[$vessel->id] = [
                        'status' => $isWajib ? 'missing' : 'na',
                        'dokumen_id' => null,
                        'no_dokumen' => null,
                        'berlaku_off' => null,
                        'tgl_endorse' => null,
                        'is_permanen' => false,
                        'no_po' => null,
                        'is_wajib' => $isWajib,
                    ];
                }
            }

            $matrixRows[] = [
                'jenis_dokumen_id' => $jd->id,
                'nama' => $jd->nama,
                'cells' => $cells,
            ];
        }

        // 3. Summary & Early Warning Alerts (H-30, H-14, H-7, Expired — 1 bulan sebelum expired)
        $activeDocs = $formattedDocs->where('is_active_version', true)->values();
        $alerts = $activeDocs
            ->filter(fn ($d) => in_array($d['status_berlaku'], ['expired', 'expiring_30'], true))
            ->sortBy('min_days_left')
            ->values();

        $summary = [
            'total_aktif' => $activeDocs->count(),
            'valid' => $activeDocs->where('status_berlaku', 'valid')->count(),
            'expiring_soon' => $activeDocs->where('status_berlaku', 'expiring_30')->count(),
            'expired' => $activeDocs->where('status_berlaku', 'expired')->count(),
            'missing_wajib' => $totalMissingWajib,
            'in_progress_po' => $activeDocs->whereIn('status_proses', ['on_process', 'survey'])->count(),
        ];

        $templateMap = [];
        foreach ($templateCategories as $tc) {
            $templateMap[$tc->key] = ($templates->get($tc->key) ?? collect())->pluck('jenis_dokumen_id')->values();
        }

        return response()->json([
            'dokumen' => $formattedDocs->values(),
            'summary' => $summary,
            'alerts' => $alerts,
            'checklist_per_kapal' => $checklistPerKapal,
            'matrix' => [
                'vessels' => $armadaList->map(fn (Armada $a) => [
                    'id' => $a->id,
                    'kode' => $a->kode,
                    'nama' => $a->nama,
                    'kategori_dokumen' => $a->kategori_dokumen ?: $this->inferKategori($a),
                    'next_docking' => $a->next_docking?->toDateString(),
                ])->values(),
                'rows' => $matrixRows,
            ],
            'armada' => $armadaList,
            'jenis_dokumen' => $jenisList,
            'template_categories' => $templateCategories->values(),
            'templates' => $templateMap,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'armada_id' => ['required', 'exists:armada,id'],
            'jenis_dokumen_id' => ['required', 'exists:jenis_dokumen,id'],
            'parent_id' => ['nullable', 'exists:dokumen_armada,id'],
            'versi' => ['nullable', 'string', 'max:20'],
            'no_dokumen' => ['nullable', 'string', 'max:150'],
            'penerbit' => ['nullable', 'string', 'max:200'],
            'berlaku_on' => ['nullable', 'date'],
            'berlaku_off' => ['nullable', 'date'],
            'is_permanen' => ['boolean'],
            'ikut_dokumen_induk' => ['boolean'],
            'tgl_endorse' => ['nullable', 'date'],
            'agen_pengurus' => ['nullable', 'string', 'max:120'],
            'no_po' => ['nullable', 'string', 'max:80'],
            'status_proses' => ['nullable', 'in:on_process,survey,issued,expired'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'biaya_terakhir' => ['nullable', 'numeric', 'min:0'],
        ]);

        $isPermanen = (bool) ($data['is_permanen'] ?? false);
        $ikutInduk = (bool) ($data['ikut_dokumen_induk'] ?? false);

        if ($isPermanen) {
            $data['berlaku_off'] = null;
        }
        if ($ikutInduk && ! empty($data['parent_id'])) {
            $parent = DokumenArmada::find($data['parent_id']);
            if ($parent) {
                $data['berlaku_off'] = $parent->berlaku_off?->toDateString();
            }
        }

        // Parent–Child Versioning: if creating a renewal/new version (not just inheriting parent expiry),
        // supersede the old active version so it becomes historical archive and stops triggering false alarms.
        if (! empty($data['parent_id']) && ! $ikutInduk) {
            DokumenArmada::where('id', $data['parent_id'])->update(['is_active_version' => false]);
            DokumenArmada::where('armada_id', $data['armada_id'])
                ->where('jenis_dokumen_id', $data['jenis_dokumen_id'])
                ->where('is_active_version', true)
                ->update(['is_active_version' => false]);
        }

        $dok = DokumenArmada::create([
            'armada_id' => $data['armada_id'],
            'jenis_dokumen_id' => $data['jenis_dokumen_id'],
            'parent_id' => $data['parent_id'] ?? null,
            'versi' => trim((string) ($data['versi'] ?? '')) ?: '1',
            'is_active_version' => true,
            'no_dokumen' => $data['no_dokumen'] ?? null,
            'penerbit' => $data['penerbit'] ?? null,
            'berlaku_on' => $data['berlaku_on'] ?? null,
            'berlaku_off' => $data['berlaku_off'] ?? null,
            'is_permanen' => $isPermanen,
            'ikut_dokumen_induk' => $ikutInduk,
            'tgl_endorse' => $data['tgl_endorse'] ?? null,
            'agen_pengurus' => $data['agen_pengurus'] ?? null,
            'no_po' => $data['no_po'] ?? null,
            'status_proses' => $data['status_proses'] ?? 'issued',
            'keterangan' => $data['keterangan'] ?? null,
            'biaya_terakhir' => $data['biaya_terakhir'] ?? 0,
        ]);

        DokumenRiwayat::create([
            'dokumen_armada_id' => $dok->id,
            'no_dokumen' => $dok->no_dokumen ?: '-',
            'berlaku_on' => $dok->berlaku_on,
            'berlaku_off' => $dok->berlaku_off,
            'agen_pengurus' => $dok->agen_pengurus,
            'biaya' => $dok->biaya_terakhir ?? 0,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('create_dokumen', 'dokumen', 'DokumenArmada', (string) $dok->id, null, [
            'armada_id' => $dok->armada_id,
            'jenis_dokumen_id' => $dok->jenis_dokumen_id,
            'versi' => $dok->versi,
            'no_po' => $dok->no_po,
        ]);

        return response()->json(['message' => 'Dokumen armada berhasil disimpan.', 'dokumen' => $dok], 201);
    }

    public function update(Request $request, DokumenArmada $dokumen): JsonResponse
    {
        $data = $request->validate([
            'armada_id' => ['sometimes', 'exists:armada,id'],
            'jenis_dokumen_id' => ['sometimes', 'exists:jenis_dokumen,id'],
            'parent_id' => ['nullable', 'exists:dokumen_armada,id'],
            'versi' => ['nullable', 'string', 'max:20'],
            'is_active_version' => ['sometimes', 'boolean'],
            'no_dokumen' => ['nullable', 'string', 'max:150'],
            'penerbit' => ['nullable', 'string', 'max:200'],
            'berlaku_on' => ['nullable', 'date'],
            'berlaku_off' => ['nullable', 'date'],
            'is_permanen' => ['boolean'],
            'ikut_dokumen_induk' => ['boolean'],
            'tgl_endorse' => ['nullable', 'date'],
            'agen_pengurus' => ['nullable', 'string', 'max:120'],
            'no_po' => ['nullable', 'string', 'max:80'],
            'status_proses' => ['nullable', 'in:on_process,survey,issued,expired'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'biaya_terakhir' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (! empty($data['is_permanen'])) {
            $data['berlaku_off'] = null;
        }

        $old = $dokumen->only(['no_dokumen', 'berlaku_on', 'berlaku_off', 'tgl_endorse', 'no_po', 'status_proses']);
        $dokumen->update($data);

        DokumenRiwayat::create([
            'dokumen_armada_id' => $dokumen->id,
            'no_dokumen' => $dokumen->no_dokumen ?: '-',
            'berlaku_on' => $dokumen->berlaku_on,
            'berlaku_off' => $dokumen->berlaku_off,
            'agen_pengurus' => $dokumen->agen_pengurus,
            'biaya' => $dokumen->biaya_terakhir ?? 0,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('update_dokumen', 'dokumen', 'DokumenArmada', (string) $dokumen->id, $old, [
            'no_dokumen' => $dokumen->no_dokumen,
            'no_po' => $dokumen->no_po,
            'status_proses' => $dokumen->status_proses,
        ]);

        return response()->json(['message' => 'Dokumen diperbarui dan riwayat tersimpan.']);
    }

    public function destroy(DokumenArmada $dokumen): JsonResponse
    {
        $id = (string) $dokumen->id;
        if ($dokumen->file_path) {
            StoredFile::deleteByPath($dokumen->file_path);
        }
        $dokumen->delete();

        AuditLog::record('delete_dokumen', 'dokumen', 'DokumenArmada', $id);

        return response()->json(['message' => 'Dokumen armada berhasil dihapus.']);
    }

    public function storeJenisDokumen(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $nama = trim($data['nama']);
        $jenis = JenisDokumen::firstOrCreate(
            ['nama' => $nama],
            ['keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: 'Sertifikat tambahan / tidak wajib']
        );

        AuditLog::record('create_jenis_dokumen', 'dokumen', 'JenisDokumen', (string) $jenis->id, null, ['nama' => $jenis->nama]);

        return response()->json([
            'message' => "Jenis sertifikat \"{$jenis->nama}\" siap digunakan.",
            'jenis_dokumen' => $jenis,
        ], 201);
    }

    public function storeTemplateCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'copy_from' => ['nullable', 'string', 'exists:dokumen_template_kategori,key'],
        ]);

        $nama = trim($data['nama']);
        $baseKey = Str::slug($nama, '_');
        if ($baseKey === '') {
            $baseKey = 'template_' . time();
        }

        $key = $baseKey;
        $suffix = 2;
        while (DB::table('dokumen_template_kategori')->where('key', $key)->exists()) {
            $key = "{$baseKey}_{$suffix}";
            $suffix++;
        }

        $now = now();
        DB::table('dokumen_template_kategori')->insert([
            'key' => $key,
            'nama' => $nama,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (! empty($data['copy_from'])) {
            $srcRows = DokumenWajibTemplate::where('kategori_dokumen', $data['copy_from'])->orderBy('sort_order')->get();
            foreach ($srcRows as $idx => $r) {
                DokumenWajibTemplate::create([
                    'kategori_dokumen' => $key,
                    'jenis_dokumen_id' => $r->jenis_dokumen_id,
                    'sort_order' => $idx + 1,
                ]);
            }
        }

        AuditLog::record('create_dokumen_template_category', 'dokumen', 'DokumenWajibTemplate', $key, null, ['nama' => $nama]);

        return response()->json([
            'message' => "Template kapal \"{$nama}\" berhasil dibuat.",
            'category' => ['key' => $key, 'nama' => $nama],
        ], 201);
    }

    public function destroyTemplateCategory(string $key): JsonResponse
    {
        $cat = DB::table('dokumen_template_kategori')->where('key', $key)->first();
        if (! $cat) {
            return response()->json(['message' => 'Template kapal tidak ditemukan.'], 404);
        }

        if (DB::table('dokumen_template_kategori')->count() <= 1) {
            return response()->json(['message' => 'Minimal harus ada 1 template kapal yang tersisa.'], 422);
        }

        DokumenWajibTemplate::where('kategori_dokumen', $key)->delete();
        Armada::where('kategori_dokumen', $key)->update(['kategori_dokumen' => null]);
        DB::table('dokumen_template_kategori')->where('key', $key)->delete();

        AuditLog::record('delete_dokumen_template_category', 'dokumen', 'DokumenWajibTemplate', $key, ['nama' => $cat->nama], null);

        return response()->json(['message' => "Template kapal \"{$cat->nama}\" berhasil dihapus."]);
    }

    public function updateTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kategori_dokumen' => ['required', 'string', 'exists:dokumen_template_kategori,key'],
            'jenis_dokumen_ids' => ['present', 'array'],
            'jenis_dokumen_ids.*' => ['integer', 'exists:jenis_dokumen,id'],
        ]);

        $cat = $data['kategori_dokumen'];
        $ids = array_values(array_unique($data['jenis_dokumen_ids']));

        DokumenWajibTemplate::where('kategori_dokumen', $cat)->delete();
        foreach ($ids as $idx => $jdId) {
            DokumenWajibTemplate::create([
                'kategori_dokumen' => $cat,
                'jenis_dokumen_id' => $jdId,
                'sort_order' => $idx + 1,
            ]);
        }

        AuditLog::record('update_dokumen_template', 'dokumen', 'DokumenWajibTemplate', $cat, null, [
            'kategori_dokumen' => $cat,
            'total_wajib' => count($ids),
        ]);

        return response()->json([
            'message' => 'Template sertifikat wajib berhasil diperbarui (' . count($ids) . ' sertifikat).',
        ]);
    }

    public function updateVesselProfile(Request $request, Armada $armada): JsonResponse
    {
        $data = $request->validate([
            'kategori_dokumen' => ['required', 'string', 'exists:dokumen_template_kategori,key'],
            'next_docking' => ['nullable', 'date'],
        ]);

        $old = $armada->only(['kategori_dokumen', 'next_docking']);
        $armada->update($data);

        AuditLog::record('update_vessel_docking', 'dokumen', 'Armada', (string) $armada->id, $old, $data);

        return response()->json(['message' => "Profil dokumen & jadwal docking {$armada->nama} berhasil diperbarui."]);
    }

    public function uploadFile(Request $request, DokumenArmada $dokumen): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
        ]);

        $stored = StoredFile::putUploadedFile('dokumen', $request->file('file'), $dokumen->file_path);

        $dokumen->update([
            'file_path' => $stored['path'],
            'file_original_name' => $stored['original_name'],
        ]);

        AuditLog::record('upload_dokumen_file', 'dokumen', 'DokumenArmada', (string) $dokumen->id, null, [
            'original_name' => $dokumen->file_original_name,
            'size_bytes' => $stored['size'],
        ]);

        $sizeMb = number_format($stored['size'] / 1048576, 2);
        $origMb = number_format($stored['original_size'] / 1048576, 2);
        $msg = $stored['size'] < $stored['original_size']
            ? "File scan dokumen dikompres ({$origMb} MB → {$sizeMb} MB) dan tersimpan permanen di database."
            : "File scan dokumen ({$sizeMb} MB) tersimpan permanen di database.";

        return response()->json(['message' => $msg]);
    }

    public function compressStoredFiles(): JsonResponse
    {
        $stats = StoredFile::compressAllExisting();

        AuditLog::record('compress_stored_files', 'dokumen', 'StoredFile', 'bulk', null, $stats);

        $beforeMb = number_format($stats['before_bytes'] / 1048576, 2);
        $afterMb = number_format($stats['after_bytes'] / 1048576, 2);
        $savedMb = number_format($stats['saved_bytes'] / 1048576, 2);

        if ($stats['processed'] === 0) {
            return response()->json([
                'message' => 'Belum ada file tersimpan di database untuk dikompres.',
                'stats' => $stats,
            ]);
        }

        if ($stats['compressed'] === 0) {
            $extra = ! $stats['gs_available']
                ? ' (Ghostscript tidak terpasang di lingkungan lokal Windows ini; kompresi PDF otomatis aktif di server Render/Linux.)'
                : '';

            return response()->json([
                'message' => "Diperiksa {$stats['processed']} file ({$beforeMb} MB). Semua file sudah optimal.{$extra}",
                'stats' => $stats,
            ]);
        }

        return response()->json([
            'message' => "Kompresi selesai: {$stats['compressed']} dari {$stats['processed']} file berhasil diperkecil ({$beforeMb} MB → {$afterMb} MB, hemat {$savedMb} MB).",
            'stats' => $stats,
        ]);
    }

    public function downloadFile(DokumenArmada $dokumen): Response
    {
        $found = StoredFile::readByPath(
            $dokumen->file_path,
            $dokumen->file_original_name ?: ('dokumen-' . $dokumen->id . '.pdf')
        );
        if (! $found) {
            abort(404, 'File tidak ditemukan di server. Silakan upload ulang file scan dokumen ini.');
        }

        $safeName = str_replace('"', '', $found['name']);

        return response($found['content'], 200, [
            'Content-Type' => $found['mime'],
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'Content-Length' => (string) strlen($found['content']),
        ]);
    }

    public function previewFile(Request $request, DokumenArmada $dokumen): Response|JsonResponse
    {
        $ext = strtolower(pathinfo((string) $dokumen->file_path, PATHINFO_EXTENSION));
        $found = StoredFile::readByPath(
            $dokumen->file_path,
            $dokumen->file_original_name ?: ('dokumen-' . $dokumen->id . '.' . ($ext ?: 'pdf'))
        );
        if (! $found) {
            return response()->json([
                'message' => 'File tidak ditemukan di server. Silakan upload ulang file scan dokumen ini.',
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

    public function exportCsv(Request $request): StreamedResponse
    {
        $today = Carbon::today();
        $armadaId = $request->integer('armada_id');
        $statusFilter = trim($request->string('status', '')->toString());
        $search = mb_strtolower(trim($request->string('search', '')->toString()));
        $includeHistory = $request->boolean('include_history', false);

        $query = DokumenArmada::with(['armada.jenisAset', 'jenisDokumen', 'parent'])
            ->whereHas('armada.jenisAset', fn ($q) => $q->where('kode', '!=', 'CRN')->where('kategori', '!=', 'crane'))
            ->orderBy('armada_id')
            ->orderBy('jenis_dokumen_id');

        if ($armadaId > 0) {
            $query->where('armada_id', $armadaId);
        }
        if (! $includeHistory) {
            $query->where('is_active_version', true);
        }

        $rows = $query->get()
            ->map(fn (DokumenArmada $d) => $this->formatDocument($d, $today))
            ->filter(function (array $d) use ($statusFilter, $search) {
                if ($statusFilter !== '' && $d['status_berlaku'] !== $statusFilter) {
                    return false;
                }
                if ($search !== '') {
                    $hay = mb_strtolower(implode(' ', [
                        $d['armada']['nama'] ?? '',
                        $d['jenis_dokumen']['nama'] ?? '',
                        $d['no_dokumen'] ?? '',
                        $d['penerbit'] ?? '',
                        $d['no_po'] ?? '',
                    ]));
                    if (! str_contains($hay, $search)) {
                        return false;
                    }
                }
                return true;
            });

        $filename = 'monitoring-dokumen-kapal-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Kapal',
                'Versi',
                'Nama Sertifikat',
                'No Dokumen',
                'Penerbit',
                'Tgl Terbit',
                'Tgl Expired',
                'Tgl Endorse',
                'Status',
                'Sisa Hari',
                'No PO',
                'Status Proses',
                'Keterangan',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    ($r['armada']['kode'] ?? '') . ' - ' . ($r['armada']['nama'] ?? ''),
                    $r['versi'],
                    $r['jenis_dokumen']['nama'] ?? '',
                    $r['no_dokumen'] ?? '-',
                    $r['penerbit'] ?? '-',
                    $r['berlaku_on'] ?? '-',
                    $r['is_permanen'] ? 'PERMANEN' : ($r['effective_berlaku_off'] ?? '-'),
                    $r['tgl_endorse'] ?? '-',
                    strtoupper($r['status_label']),
                    $r['min_days_left'] !== null ? $r['min_days_left'] . ' hari' : '-',
                    $r['no_po'] ?? '-',
                    $r['status_proses'] ?? '-',
                    $r['keterangan'] ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formatDocument(DokumenArmada $d, Carbon $today): array
    {
        $effectiveOff = $d->berlaku_off;
        if ($d->ikut_dokumen_induk && $d->parent && $d->parent->berlaku_off) {
            $effectiveOff = $d->parent->berlaku_off;
        }

        $daysToExpire = (! $d->is_permanen && $effectiveOff) ? (int) $today->diffInDays($effectiveOff, false) : null;
        $daysToEndorse = $d->tgl_endorse ? (int) $today->diffInDays($d->tgl_endorse, false) : null;

        $candidates = array_filter([$daysToExpire, $daysToEndorse], fn ($v) => $v !== null);
        $minDays = ! empty($candidates) ? min($candidates) : null;
        $alertSource = null;
        if ($minDays !== null) {
            $alertSource = ($daysToEndorse !== null && $daysToEndorse === $minDays) ? 'endorse' : 'expired';
        }

        if (! $d->is_active_version) {
            $status = 'superseded';
            $statusLabel = 'Arsip (Versi Lama)';
            $warningBucket = null;
        } elseif ($d->is_permanen) {
            if ($daysToEndorse !== null && $daysToEndorse < 0) {
                $status = 'expired';
                $statusLabel = 'Endorse Terlambat';
                $warningBucket = 'expired';
            } elseif ($daysToEndorse !== null && $daysToEndorse <= 30) {
                $status = 'expiring_30';
                $statusLabel = 'Endorse ≤ 30 Hr';
                $warningBucket = $this->warningBucket($daysToEndorse);
            } else {
                $status = 'valid';
                $statusLabel = 'Permanen';
                $warningBucket = null;
            }
        } elseif ($minDays === null) {
            $status = 'missing';
            $statusLabel = 'Belum Lengkap';
            $warningBucket = null;
        } elseif ($minDays < 0) {
            $status = 'expired';
            $statusLabel = $alertSource === 'endorse' ? 'Endorse Expired' : 'Expired';
            $warningBucket = 'expired';
        } elseif ($minDays <= 30) {
            $status = 'expiring_30';
            $statusLabel = $alertSource === 'endorse' ? "Endorse H-{$minDays}" : "Expired H-{$minDays}";
            $warningBucket = $this->warningBucket($minDays);
        } else {
            $status = 'valid';
            $statusLabel = 'Valid';
            $warningBucket = null;
        }

        $effectiveProses = $d->status_proses;
        if (! in_array($effectiveProses, ['on_process', 'survey', 'issued', 'expired'], true)) {
            $effectiveProses = match ($effectiveProses) {
                'proses_survei' => 'survey',
                'draft_po', 'belum_diajukan', 'sementara_terbit' => 'on_process',
                default => 'issued',
            };
        }
        if ($status === 'expired' && ! in_array($effectiveProses, ['on_process', 'survey'], true)) {
            $effectiveProses = 'expired';
        }

        return array_merge($d->toArray(), [
            'status_proses' => $effectiveProses,
            'effective_berlaku_off' => $effectiveOff?->toDateString(),
            'days_to_expire' => $daysToExpire,
            'days_to_endorse' => $daysToEndorse,
            'min_days_left' => $minDays,
            'alert_source' => $alertSource,
            'status_berlaku' => $status,
            'status_label' => $statusLabel,
            'warning_bucket' => $warningBucket,
            'has_file' => ! empty($d->file_path),
            'download_url' => $d->file_path ? "/files/dokumen/{$d->id}" : null,
            'preview_url' => $d->file_path ? "/files/dokumen/{$d->id}/preview" : null,
        ]);
    }

    private function warningBucket(int $days): string
    {
        if ($days < 0) {
            return 'expired';
        }
        if ($days <= 7) {
            return 'H-7';
        }
        if ($days <= 14) {
            return 'H-14';
        }
        return 'H-30';
    }

    private function inferKategori(Armada $a): ?string
    {
        $kode = strtoupper($a->jenisAset?->kode ?? '');
        $nama = strtoupper($a->nama ?? '');
        if ($kode === 'CRN') {
            return null;
        }
        if (str_contains($nama, 'KITY')) {
            return 'tongkang_kity_ii';
        }
        if ($kode === 'TK') {
            return 'tongkang_barge';
        }
        return 'tugboat';
    }
}
