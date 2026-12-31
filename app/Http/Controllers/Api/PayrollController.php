<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\Cicilan;
use App\Models\Claim;
use App\Models\Crew;
use App\Models\CrewProyekTunjangan;
use App\Models\CrewTunjangan;
use App\Models\Kasbon;
use App\Models\PeriodeCutoff;
use App\Models\PotonganCuti;
use App\Models\ProyekStatus;
use App\Models\SlipGaji;
use App\Models\SlipGajiDetail;
use App\Models\UangMakanCrew;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $proyekMaster = ProyekStatus::where('kategori', 'proyek')->orderBy('nama')->get();
        $periodes = PeriodeCutoff::orderByDesc('tanggal_mulai')
            ->orderByDesc('tanggal_selesai')
            ->orderByDesc('id')
            ->get();

        $periodeId = $request->integer('periode_id');
        $activePeriode = $periodeId > 0
            ? $periodes->firstWhere('id', $periodeId)
            : $periodes->first();

        $absensiByCrew = collect();
        $absensiHoByCrew = collect();
        $cutiByCrew = collect();
        if ($activePeriode) {
            $absensiByCrew = AbsensiHarian::with('proyekStatus')
                ->whereDate('tanggal', '>=', $activePeriode->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $activePeriode->tanggal_selesai->toDateString())
                ->where('is_approved', true)
                ->whereIn('status_kehadiran', ['hadir', 'rumah'])
                ->get()
                ->groupBy('crew_id');

            $absensiHoByCrew = AbsensiHarian::whereDate('tanggal', '>=', $activePeriode->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $activePeriode->tanggal_selesai->toDateString())
                ->where('is_approved', true)
                ->where('status_kehadiran', 'ho')
                ->get(['id', 'crew_id'])
                ->groupBy('crew_id');

            $cutiByCrew = AbsensiHarian::with(['crew.jabatan'])
                ->whereDate('tanggal', '>=', $activePeriode->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $activePeriode->tanggal_selesai->toDateString())
                ->where('is_approved', true)
                ->where('status_kehadiran', 'cuti')
                ->orderBy('tanggal')
                ->get()
                ->groupBy('crew_id');
        }

        $cutiAbsensi = $cutiByCrew
            ->map(function ($rows) {
                $crew = $rows->first()->crew;
                if (!$crew) {
                    return null;
                }
                $hari = $rows->count();
                $upahHarian = round($crew->gaji_pokok / 30, 2);

                return [
                    'crew_id' => $crew->id,
                    'nik' => $crew->nik,
                    'nama' => $crew->nama,
                    'jabatan' => $crew->jabatan?->nama,
                    'hari_cuti' => $hari,
                    'upah_harian' => $upahHarian,
                    'total_potongan' => round(($crew->gaji_pokok / 30) * $hari),
                    'tanggal_list' => $rows->map(fn ($r) => $r->tanggal->toDateString())->values(),
                ];
            })
            ->filter()
            ->values();

        $crewSettings = Crew::with(['jabatan', 'armada', 'proyekStatus', 'tunjanganTambahan', 'tunjanganSubmittedUser:id,name'])
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC")
            ->get()
            ->map(function (Crew $c) use ($absensiByCrew, $absensiHoByCrew) {
                $gajiPokok = $c->gaji_pokok;
                $tunjanganProyek = (float) ($c->tunjangan_proyek ?? 0);
                $tunjanganOpr = (float) ($c->tunjangan_opr ?? 0);
                $crewAbs = $absensiByCrew->get($c->id) ?? collect();
                $crewHoAbs = $absensiHoByCrew->get($c->id) ?? collect();
                $totalHariHadir = min(30, $crewAbs->count());
                $totalHariOpr = min(25, $crewAbs->count() + $crewHoAbs->count());
                $tarifHarianProyek = $tunjanganProyek / 30;
                $totalTunjanganProyek = round($tarifHarianProyek * $totalHariHadir);
                $tarifHarianOpr = $tunjanganOpr / 25;
                $totalTunjanganOpr = round($tarifHarianOpr * $totalHariOpr);

                return [
                    'id' => $c->id,
                    'pin' => $c->pin,
                    'nik' => $c->nik,
                    'nama' => $c->nama,
                    'jabatan' => $c->jabatan?->nama,
                    'armada_id' => $c->armada_id,
                    'armada_kode' => $c->armada?->kode,
                    'armada_nama' => $c->armada?->nama,
                    'gaji_pokok' => $gajiPokok,
                    'tunjangan_proyek' => $tunjanganProyek,
                    'tunjangan_opr' => $tunjanganOpr,
                    'tunjangan_approval_status' => $c->tunjangan_approval_status ?: 'approved',
                    'tunjangan_approval_note' => $c->tunjangan_approval_note,
                    'tunjangan_pending_payload' => $c->tunjangan_pending_payload,
                    'tunjangan_submitted_by_name' => $c->tunjanganSubmittedUser?->name,
                    'tunjangan_has_approved_data' => $tunjanganProyek > 0 || $tunjanganOpr > 0 || $c->tunjanganTambahan->isNotEmpty(),
                    'tunjangan_locked' => (($c->tunjangan_approval_status ?: 'approved') === 'pending')
                        || ((($c->tunjangan_approval_status ?: 'approved') === 'approved') && ($tunjanganProyek > 0 || $tunjanganOpr > 0 || $c->tunjanganTambahan->isNotEmpty())),
                    'upah_harian' => round($gajiPokok / 30, 2),
                    'bpjs_tk' => (float) ($c->bpjs_tk ?? 0),
                    'bpjs_kes' => (float) ($c->bpjs_kes ?? 0),
                    'absensi_summary' => [
                        'total_hari_hadir' => $totalHariHadir,
                        'total_hari_opr' => $totalHariOpr,
                        'tarif_bulanan' => $tunjanganProyek,
                        'tarif_harian' => round($tarifHarianProyek),
                        'total_tunjangan_proyek' => $totalTunjanganProyek,
                        'tarif_harian_opr' => round($tarifHarianOpr),
                        'total_tunjangan_opr' => $totalTunjanganOpr,
                    ],
                    'tunjangan_tambahan' => $c->tunjanganTambahan->map(fn (CrewTunjangan $t) => [
                        'id' => $t->id,
                        'nama' => $t->nama,
                        'nominal' => (float) $t->nominal,
                        'tipe' => $t->tipe,
                        'is_active' => (bool) $t->is_active,
                    ])->values(),
                ];
            });

        $slips = SlipGaji::with(['crew.jabatan', 'crew.armada.jenisAset', 'crew.tunjanganTambahan', 'periode', 'details'])
            ->where(function ($q) {
                $q->where('status', '!=', 'draft')
                    ->orWhereHas('crew', fn ($c) => $c->where('is_active', true));
            })
            ->orderByDesc('id')
            ->get()
            ->each(function (SlipGaji $slip) {
                if ($slip->crew) {
                    $slip->crew->setAttribute('gaji_pokok', $slip->crew->gaji_pokok);
                }
            });

        return response()->json([
            'periodes' => $periodes,
            'active_periode_id' => $activePeriode?->id,
            'slips' => $slips,
            'kasbon' => Kasbon::with('crew:id,nama')->orderByDesc('tanggal')->limit(50)->get(),
            'cicilan' => Cicilan::with('crew:id,nama')->where('is_active', true)->get(),
            'claim' => Claim::with('crew:id,nama')->orderByDesc('tanggal')->limit(50)->get(),
            'potongan_cuti' => PotonganCuti::with('crew:id,nama')->orderByDesc('tanggal')->limit(50)->get(),
            'cuti_absensi' => $cutiAbsensi,
            'uang_makan' => UangMakanCrew::with([
                'periode:id,nama',
                'crew:id,pin,nik,nama,jabatan_id,armada_id,nama_bank,no_rekening,nama_pemilik_rekening',
                'crew.jabatan:id,nama',
                'crew.armada:id,kode,nama',
                'proyekStatus:id,kode,nama,uang_makan_darat,uang_makan_laut',
            ])
                ->orderByDesc('id')
                ->limit(200)
                ->get(),
            'crews' => Crew::where('is_active', true)
                ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC")
                ->get(['id', 'pin', 'nama']),
            'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama', 'lokasi']),
            'proyek_master' => $proyekMaster,
            'crew_settings' => $crewSettings,
            'can_approve_tunjangan' => $request->user()->isAdmin()
                || $request->user()->hasPagePermission('acc_tunjangan', 'approve'),
        ]);
    }

    public function saveCrewMaster(Request $request, Crew $crew): JsonResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat menambah atau mengubah tunjangan secara langsung. Gunakan menu Acc Tunjangan untuk ACC atau Revisi.',
            ], 403);
        }

        $canApprove = $user->hasPagePermission('acc_tunjangan', 'approve');

        $currentStatus = $crew->tunjangan_approval_status ?: 'approved';
        $hasApprovedData = (float) ($crew->tunjangan_proyek ?? 0) > 0
            || (float) ($crew->tunjangan_opr ?? 0) > 0
            || $crew->tunjanganTambahan()->exists();

        if (! $canApprove && $currentStatus === 'pending') {
            return response()->json([
                'message' => 'Pengajuan tunjangan crew ini sedang menunggu ACC Admin dan tidak dapat diubah sebelum ada permintaan revisi.',
            ], 403);
        }

        $data = $request->validate([
            'tunjangan_proyek' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_opr' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_tambahan' => ['present', 'array'],
            'tunjangan_tambahan.*.nama' => ['required', 'string', 'max:120'],
            'tunjangan_tambahan.*.nominal' => ['required', 'numeric', 'min:0'],
            'tunjangan_tambahan.*.tipe' => ['required', 'in:per_periode,per_hari'],
            'tunjangan_tambahan.*.is_active' => ['required', 'boolean'],
        ]);

        $normalizedTambahan = [];
        foreach ($data['tunjangan_tambahan'] as $tt) {
            $nama = trim((string) $tt['nama']);
            if ($nama === '') {
                continue;
            }
            $normalizedTambahan[] = [
                'nama' => self::formatTunjanganName($nama),
                'nominal' => (float) $tt['nominal'],
                'tipe' => $tt['tipe'],
                'is_active' => (bool) $tt['is_active'],
            ];
        }

        if (! $canApprove) {
            $proposedProyek = (float) ($data['tunjangan_proyek'] ?? 0);
            $proposedOpr = (float) ($data['tunjangan_opr'] ?? 0);
            $proposedTambahan = $normalizedTambahan;

            if ($currentStatus === 'approved') {
                // Pertahankan tunjangan yang sudah di-ACC & terisi; hanya izinkan pengisian yang masih kosong atau penambahan tunjangan baru
                $approvedProyek = (float) ($crew->tunjangan_proyek ?? 0);
                $approvedOpr = (float) ($crew->tunjangan_opr ?? 0);
                $approvedTambahanRows = $crew->tunjanganTambahan()->get();

                $finalProyek = $approvedProyek > 0 ? $approvedProyek : $proposedProyek;
                $finalOpr = $approvedOpr > 0 ? $approvedOpr : $proposedOpr;

                $approvedTambahanList = $approvedTambahanRows->map(fn (CrewTunjangan $t) => [
                    'nama' => self::formatTunjanganName($t->nama),
                    'nominal' => (float) $t->nominal,
                    'tipe' => $t->tipe ?: 'per_hari',
                    'is_active' => (bool) $t->is_active,
                ])->values()->all();

                $approvedKeys = [];
                foreach ($approvedTambahanList as $at) {
                    $approvedKeys[mb_strtolower($at['nama'])] = true;
                }

                $newAdditions = [];
                foreach ($normalizedTambahan as $nt) {
                    $k = mb_strtolower($nt['nama']);
                    if (! isset($approvedKeys[$k]) && $nt['nominal'] > 0) {
                        $newAdditions[] = $nt;
                        $approvedKeys[$k] = true;
                    }
                }

                $hasAnyNewChange = ($approvedProyek <= 0 && $finalProyek > 0)
                    || ($approvedOpr <= 0 && $finalOpr > 0)
                    || ! empty($newAdditions);

                if (! $hasAnyNewChange) {
                    return response()->json([
                        'message' => 'Tidak ada tunjangan baru yang ditambahkan. Tunjangan yang sudah di-ACC terkunci kecuali diminta revisi oleh Admin.',
                    ], 422);
                }

                $proposedProyek = $finalProyek;
                $proposedOpr = $finalOpr;
                $proposedTambahan = array_merge($approvedTambahanList, $newAdditions);
            }

            $crew->update([
                'tunjangan_approval_status' => 'pending',
                'tunjangan_approval_note' => null,
                'tunjangan_submitted_by' => $user->id,
                'tunjangan_pending_payload' => [
                    'tunjangan_proyek' => $proposedProyek,
                    'tunjangan_opr' => $proposedOpr,
                    'tunjangan_tambahan' => $proposedTambahan,
                ],
            ]);

            AuditLog::record('submit_crew_tunjangan', 'penggajian', 'Crew', (string) $crew->id, null, [
                'crew' => $crew->nama,
                'status' => 'pending',
            ]);

            return response()->json([
                'message' => "Pengajuan tunjangan untuk {$crew->nama} berhasil dikirim ke menu Acc Tunjangan (Menunggu ACC Admin).",
            ]);
        }

        $crewUpdates = [
            'tunjangan_approval_status' => 'approved',
            'tunjangan_approval_note' => null,
            'tunjangan_pending_payload' => null,
        ];
        if (array_key_exists('tunjangan_proyek', $data)) {
            $crewUpdates['tunjangan_proyek'] = (float) ($data['tunjangan_proyek'] ?? 0);
        }
        if (array_key_exists('tunjangan_opr', $data)) {
            $crewUpdates['tunjangan_opr'] = (float) ($data['tunjangan_opr'] ?? 0);
        }
        $crew->update($crewUpdates);

        // Replace additional allowances cleanly (Gaji Pokok is read-only/disabled here)
        $crew->tunjanganTambahan()->delete();
        foreach ($normalizedTambahan as $tt) {
            CrewTunjangan::create([
                'crew_id' => $crew->id,
                'nama' => $tt['nama'],
                'nominal' => $tt['nominal'],
                'tipe' => $tt['tipe'],
                'is_active' => $tt['is_active'],
            ]);
        }

        AuditLog::record('update_crew_tunjangan', 'penggajian', 'Crew', (string) $crew->id, null, [
            'crew' => $crew->nama,
            'tunjangan_proyek' => (float) $crew->tunjangan_proyek,
            'tunjangan_count' => count($normalizedTambahan),
        ]);

        self::recalculateOpenGeneratedPeriodes([$crew->id]);

        return response()->json(['message' => "Tunjangan untuk {$crew->nama} berhasil disimpan."]);
    }

    public function approveCrewTunjangan(Request $request, Crew $crew): JsonResponse
    {
        $payload = $crew->tunjangan_pending_payload;
        if (! is_array($payload)) {
            $crew->update([
                'tunjangan_approval_status' => 'approved',
                'tunjangan_approval_note' => null,
                'tunjangan_pending_payload' => null,
            ]);
            return response()->json(['message' => "Tunjangan {$crew->nama} sudah berstatus Approved."]);
        }

        $crew->update([
            'tunjangan_proyek' => (float) ($payload['tunjangan_proyek'] ?? 0),
            'tunjangan_opr' => (float) ($payload['tunjangan_opr'] ?? 0),
            'tunjangan_approval_status' => 'approved',
            'tunjangan_approval_note' => null,
            'tunjangan_pending_payload' => null,
        ]);

        $crew->tunjanganTambahan()->delete();
        foreach (($payload['tunjangan_tambahan'] ?? []) as $tt) {
            $nama = trim((string) ($tt['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            CrewTunjangan::create([
                'crew_id' => $crew->id,
                'nama' => self::formatTunjanganName($nama),
                'nominal' => (float) ($tt['nominal'] ?? 0),
                'tipe' => $tt['tipe'] ?? 'per_hari',
                'is_active' => (bool) ($tt['is_active'] ?? true),
            ]);
        }

        AuditLog::record('approve_crew_tunjangan', 'penggajian', 'Crew', (string) $crew->id, null, [
            'crew' => $crew->nama,
            'tunjangan_proyek' => (float) $crew->tunjangan_proyek,
            'tunjangan_opr' => (float) $crew->tunjangan_opr,
        ]);

        self::recalculateOpenGeneratedPeriodes([$crew->id]);

        return response()->json([
            'message' => "Pengajuan tunjangan {$crew->nama} berhasil di-ACC dan diterapkan ke slip gaji.",
        ]);
    }

    public function reviseCrewTunjangan(Request $request, Crew $crew): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ]);

        // Jika sebelumnya sudah approved (belum ada pending payload), salin data aktif agar pegawai bisa langsung merevisi
        $pendingPayload = $crew->tunjangan_pending_payload;
        if (! is_array($pendingPayload)) {
            $pendingPayload = [
                'tunjangan_proyek' => (float) ($crew->tunjangan_proyek ?? 0),
                'tunjangan_opr' => (float) ($crew->tunjangan_opr ?? 0),
                'tunjangan_tambahan' => $crew->tunjanganTambahan()->get()->map(fn (CrewTunjangan $t) => [
                    'nama' => $t->nama,
                    'nominal' => (float) $t->nominal,
                    'tipe' => $t->tipe ?: 'per_hari',
                    'is_active' => (bool) $t->is_active,
                ])->values()->all(),
            ];
        }

        $crew->update([
            'tunjangan_approval_status' => 'revision',
            'tunjangan_approval_note' => trim($data['note']),
            'tunjangan_pending_payload' => $pendingPayload,
        ]);

        AuditLog::record('revise_crew_tunjangan', 'penggajian', 'Crew', (string) $crew->id, null, [
            'crew' => $crew->nama,
            'note' => trim($data['note']),
        ]);

        return response()->json([
            'message' => "Tunjangan {$crew->nama} dibuka untuk revisi oleh pegawai.",
        ]);
    }

    public function tunjanganAccList(Request $request): JsonResponse
    {
        $status = $request->string('status', 'pending')->toString();
        $search = trim($request->string('search', '')->toString());
        $armadaId = $request->integer('armada_id');

        $baseQuery = Crew::with(['jabatan', 'armada', 'tunjanganTambahan', 'tunjanganSubmittedUser:id,name'])
            ->where('is_active', true);

        if ($armadaId === -1) {
            $baseQuery->whereNull('armada_id');
        } elseif ($armadaId > 0) {
            $baseQuery->where('armada_id', $armadaId);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('pin', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $pendingCount = (clone $baseQuery)->where('tunjangan_approval_status', 'pending')->count();
        $revisionCount = (clone $baseQuery)->where('tunjangan_approval_status', 'revision')->count();
        $approvedCount = (clone $baseQuery)->where(function ($q) {
            $q->where('tunjangan_approval_status', 'approved')->orWhereNull('tunjangan_approval_status');
        })->count();

        $listQuery = clone $baseQuery;
        if ($status === 'pending') {
            $listQuery->where('tunjangan_approval_status', 'pending');
        } elseif ($status === 'revision') {
            $listQuery->where('tunjangan_approval_status', 'revision');
        } elseif ($status === 'approved') {
            $listQuery->where(function ($q) {
                $q->where('tunjangan_approval_status', 'approved')->orWhereNull('tunjangan_approval_status');
            });
        }

        $records = $listQuery
            ->orderByRaw("CASE tunjangan_approval_status WHEN 'pending' THEN 0 WHEN 'revision' THEN 1 ELSE 2 END ASC")
            ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC")
            ->get()
            ->map(function (Crew $c) {
                return [
                    'id' => $c->id,
                    'pin' => $c->pin,
                    'nik' => $c->nik,
                    'nama' => $c->nama,
                    'jabatan' => $c->jabatan?->nama,
                    'armada_kode' => $c->armada?->kode,
                    'armada_nama' => $c->armada ? ($c->armada->nama ?: $c->armada->kode) : 'HO',
                    'tunjangan_proyek' => (float) ($c->tunjangan_proyek ?? 0),
                    'tunjangan_opr' => (float) ($c->tunjangan_opr ?? 0),
                    'tunjangan_tambahan' => $c->tunjanganTambahan->map(fn (CrewTunjangan $t) => [
                        'nama' => $t->nama,
                        'nominal' => (float) $t->nominal,
                        'is_active' => (bool) $t->is_active,
                    ])->values(),
                    'tunjangan_approval_status' => $c->tunjangan_approval_status ?: 'approved',
                    'tunjangan_approval_note' => $c->tunjangan_approval_note,
                    'tunjangan_pending_payload' => $c->tunjangan_pending_payload,
                    'tunjangan_submitted_by_name' => $c->tunjanganSubmittedUser?->name,
                ];
            })
            ->values();

        return response()->json([
            'records' => $records,
            'counts' => [
                'pending' => $pendingCount,
                'revision' => $revisionCount,
                'approved' => $approvedCount,
                'all' => $pendingCount + $revisionCount + $approvedCount,
            ],
            'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))->orderBy('kode')->get(['id', 'kode', 'nama', 'lokasi']),
        ]);
    }

    public function approveCrewTunjanganBulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:crews,id'],
        ]);

        $crews = Crew::whereIn('id', $data['ids'])
            ->where('tunjangan_approval_status', '!=', 'approved')
            ->get();

        $approvedIds = [];
        foreach ($crews as $crew) {
            $payload = $crew->tunjangan_pending_payload;
            if (is_array($payload)) {
                $crew->update([
                    'tunjangan_proyek' => (float) ($payload['tunjangan_proyek'] ?? 0),
                    'tunjangan_opr' => (float) ($payload['tunjangan_opr'] ?? 0),
                    'tunjangan_approval_status' => 'approved',
                    'tunjangan_approval_note' => null,
                    'tunjangan_pending_payload' => null,
                ]);
                $crew->tunjanganTambahan()->delete();
                foreach (($payload['tunjangan_tambahan'] ?? []) as $tt) {
                    $nama = trim((string) ($tt['nama'] ?? ''));
                    if ($nama === '') continue;
                    CrewTunjangan::create([
                        'crew_id' => $crew->id,
                        'nama' => self::formatTunjanganName($nama),
                        'nominal' => (float) ($tt['nominal'] ?? 0),
                        'tipe' => $tt['tipe'] ?? 'per_hari',
                        'is_active' => (bool) ($tt['is_active'] ?? true),
                    ]);
                }
            } else {
                $crew->update([
                    'tunjangan_approval_status' => 'approved',
                    'tunjangan_approval_note' => null,
                    'tunjangan_pending_payload' => null,
                ]);
            }
            $approvedIds[] = (int) $crew->id;
        }

        if (! empty($approvedIds)) {
            self::recalculateOpenGeneratedPeriodes($approvedIds);
            AuditLog::record('approve_crew_tunjangan_bulk', 'penggajian', 'Crew', 'bulk', null, [
                'approved_count' => count($approvedIds),
                'crew_ids' => $approvedIds,
            ]);
        }

        return response()->json([
            'message' => count($approvedIds) . ' pengajuan tunjangan crew berhasil di-ACC & diterapkan.',
        ]);
    }

    public function importTunjangan(Request $request): JsonResponse
    {
        if ($request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat mengimpor tunjangan secara langsung. Import tunjangan dilakukan oleh Pegawai.',
            ], 403);
        }

        $payload = $request->validate([
            'replace_existing' => ['sometimes', 'boolean'],
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*.row_number' => ['nullable', 'integer'],
            'rows.*.pin' => ['nullable', 'string', 'max:30'],
            'rows.*.nik' => ['nullable', 'string', 'max:50'],
            'rows.*.nama' => ['nullable', 'string', 'max:150'],
            'rows.*.has_tunjangan_proyek' => ['sometimes', 'boolean'],
            'rows.*.tunjangan_proyek' => ['nullable', 'numeric', 'min:0'],
            'rows.*.has_tunjangan_opr' => ['sometimes', 'boolean'],
            'rows.*.tunjangan_opr' => ['nullable', 'numeric', 'min:0'],
            'rows.*.tunjangan_tambahan' => ['nullable', 'array'],
            'rows.*.tunjangan_tambahan.*.nama' => ['required', 'string', 'max:120'],
            'rows.*.tunjangan_tambahan.*.nominal' => ['required', 'numeric', 'min:0'],
        ]);

        $replaceExisting = (bool) ($payload['replace_existing'] ?? true);

        // Preload crews for fast matching by NIK -> PIN -> Nama
        $allCrews = Crew::all();
        $byNik = [];
        $byPin = [];
        $byNama = [];
        foreach ($allCrews as $c) {
            if ($c->nik) {
                $byNik[mb_strtolower(trim($c->nik))] = $c;
            }
            if ($c->pin) {
                $byPin[mb_strtolower(trim($c->pin))] = $c;
            }
            if ($c->nama) {
                $byNama[mb_strtolower(trim($c->nama))] = $c;
            }
        }

        $user = $request->user();
        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat menambah atau mengubah tunjangan secara langsung. Gunakan menu Acc Tunjangan untuk ACC atau Revisi.',
            ], 403);
        }

        $canApprove = $user->hasPagePermission('acc_tunjangan', 'approve');
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $affectedCrewIds = [];

        foreach ($payload['rows'] as $idx => $r) {
            $rowNum = $r['row_number'] ?? ($idx + 2);
            $nik = trim((string) ($r['nik'] ?? ''));
            $pin = trim((string) ($r['pin'] ?? ''));
            $nama = trim((string) ($r['nama'] ?? ''));

            $crew = null;
            if ($nik !== '' && isset($byNik[mb_strtolower($nik)])) {
                $crew = $byNik[mb_strtolower($nik)];
            } elseif ($pin !== '' && isset($byPin[mb_strtolower($pin)])) {
                $crew = $byPin[mb_strtolower($pin)];
            } elseif ($nama !== '' && isset($byNama[mb_strtolower($nama)])) {
                $crew = $byNama[mb_strtolower($nama)];
            }

            if (! $crew) {
                $skipped++;
                $ident = trim(implode(' / ', array_filter([$nik, $pin, $nama]))) ?: '-';
                $errors[] = "Baris {$rowNum} ({$ident}): Crew tidak ditemukan di Master Crew.";
                continue;
            }

            $incoming = $r['tunjangan_tambahan'] ?? [];
            if (! $canApprove) {
                $currSt = $crew->tunjangan_approval_status ?: 'approved';
                $hasApproved = (float) ($crew->tunjangan_proyek ?? 0) > 0
                    || (float) ($crew->tunjangan_opr ?? 0) > 0
                    || $crew->tunjanganTambahan()->exists();
                if ($currSt === 'pending' || ($currSt === 'approved' && $hasApproved)) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum} ({$crew->nama}): Tunjangan sudah di-ACC & terkunci (butuh permintaan revisi dari Admin).";
                    continue;
                }
                $pendingTambahan = [];
                if ($replaceExisting) {
                    foreach ($incoming as $tt) {
                        $ttNama = trim((string) ($tt['nama'] ?? ''));
                        $ttNom = (float) ($tt['nominal'] ?? 0);
                        if ($ttNama === '' || $ttNom <= 0) {
                            continue;
                        }
                        $pendingTambahan[] = [
                            'nama' => self::formatTunjanganName($ttNama),
                            'nominal' => $ttNom,
                            'tipe' => 'per_hari',
                            'is_active' => true,
                        ];
                    }
                } else {
                    $map = [];
                    foreach ($crew->tunjanganTambahan()->get() as $ex) {
                        $map[mb_strtolower(trim($ex->nama))] = [
                            'nama' => self::formatTunjanganName($ex->nama),
                            'nominal' => (float) $ex->nominal,
                            'tipe' => $ex->tipe ?: 'per_hari',
                            'is_active' => (bool) $ex->is_active,
                        ];
                    }
                    foreach ($incoming as $tt) {
                        $ttNama = trim((string) ($tt['nama'] ?? ''));
                        $ttNom = (float) ($tt['nominal'] ?? 0);
                        if ($ttNama === '') {
                            continue;
                        }
                        $k = mb_strtolower($ttNama);
                        if ($ttNom <= 0) {
                            unset($map[$k]);
                        } else {
                            $map[$k] = [
                                'nama' => self::formatTunjanganName($ttNama),
                                'nominal' => $ttNom,
                                'tipe' => 'per_hari',
                                'is_active' => true,
                            ];
                        }
                    }
                    $pendingTambahan = array_values($map);
                }

                $crew->update([
                    'tunjangan_approval_status' => 'pending',
                    'tunjangan_approval_note' => null,
                    'tunjangan_submitted_by' => $user->id,
                    'tunjangan_pending_payload' => [
                        'tunjangan_proyek' => ! empty($r['has_tunjangan_proyek']) ? (float) ($r['tunjangan_proyek'] ?? 0) : (float) ($crew->tunjangan_proyek ?? 0),
                        'tunjangan_opr' => ! empty($r['has_tunjangan_opr']) ? (float) ($r['tunjangan_opr'] ?? 0) : (float) ($crew->tunjangan_opr ?? 0),
                        'tunjangan_tambahan' => $pendingTambahan,
                    ],
                ]);
                $updated++;
                continue;
            }

            if (! empty($r['has_tunjangan_proyek'])) {
                $crew->update([
                    'tunjangan_proyek' => (float) ($r['tunjangan_proyek'] ?? 0),
                ]);
            }
            if (! empty($r['has_tunjangan_opr'])) {
                $crew->update([
                    'tunjangan_opr' => (float) ($r['tunjangan_opr'] ?? 0),
                ]);
            }

            if ($replaceExisting) {
                $crew->tunjanganTambahan()->delete();
                foreach ($incoming as $tt) {
                    $ttNama = trim((string) ($tt['nama'] ?? ''));
                    $ttNom = (float) ($tt['nominal'] ?? 0);
                    if ($ttNama === '' || $ttNom <= 0) {
                        continue;
                    }
                    CrewTunjangan::create([
                        'crew_id' => $crew->id,
                        'nama' => self::formatTunjanganName($ttNama),
                        'nominal' => $ttNom,
                        'tipe' => 'per_hari',
                        'is_active' => true,
                    ]);
                }
            } else {
                $existingMap = [];
                foreach ($crew->tunjanganTambahan()->get() as $ex) {
                    $existingMap[mb_strtolower(trim($ex->nama))] = $ex;
                }
                foreach ($incoming as $tt) {
                    $ttNama = trim((string) ($tt['nama'] ?? ''));
                    $ttNom = (float) ($tt['nominal'] ?? 0);
                    if ($ttNama === '') {
                        continue;
                    }
                    $key = mb_strtolower($ttNama);
                    if (isset($existingMap[$key])) {
                        if ($ttNom <= 0) {
                            $existingMap[$key]->delete();
                        } else {
                            $existingMap[$key]->update([
                                'nama' => $ttNama,
                                'nominal' => $ttNom,
                                'tipe' => 'per_hari',
                                'is_active' => true,
                            ]);
                        }
                    } elseif ($ttNom > 0) {
                        CrewTunjangan::create([
                            'crew_id' => $crew->id,
                            'nama' => $ttNama,
                            'nominal' => $ttNom,
                            'tipe' => 'per_hari',
                            'is_active' => true,
                        ]);
                    }
                }
            }

            $affectedCrewIds[] = $crew->id;
            $updated++;
        }

        if (! empty($affectedCrewIds)) {
            self::recalculateOpenGeneratedPeriodes($affectedCrewIds);
        }

        AuditLog::record('import_tunjangan', 'penggajian', 'Crew', implode(',', array_slice(array_unique($affectedCrewIds), 0, 50)), null, [
            'updated' => $updated,
            'skipped' => $skipped,
            'replace_existing' => $replaceExisting,
        ]);

        return response()->json([
            'message' => "Import tunjangan selesai: {$updated} crew diperbarui, {$skipped} dilewati.",
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
        ]);
    }

    public function saveCrewBpjs(Request $request, Crew $crew): JsonResponse
    {
        $data = $request->validate([
            'bpjs_tk' => ['required', 'numeric', 'min:0'],
            'bpjs_kes' => ['required', 'numeric', 'min:0'],
        ]);

        $old = ['bpjs_tk' => $crew->bpjs_tk, 'bpjs_kes' => $crew->bpjs_kes];
        $crew->update($data);

        AuditLog::record('update_crew_bpjs', 'penggajian', 'Crew', (string) $crew->id, $old, $data);
        self::recalculateOpenGeneratedPeriodes([$crew->id]);

        return response()->json(['message' => "Potongan BPJS TK & BPJS Kes untuk {$crew->nama} berhasil disimpan."]);
    }

    public function saveCrewBpjsBulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_ids' => ['required', 'array', 'min:1'],
            'crew_ids.*' => ['integer', 'exists:crews,id'],
            'bpjs_tk' => ['required', 'numeric', 'min:0'],
            'bpjs_kes' => ['required', 'numeric', 'min:0'],
        ]);

        $crewIds = array_values(array_unique($data['crew_ids']));

        Crew::whereIn('id', $crewIds)->update([
            'bpjs_tk' => $data['bpjs_tk'],
            'bpjs_kes' => $data['bpjs_kes'],
        ]);

        AuditLog::record('bulk_update_crew_bpjs', 'penggajian', 'Crew', implode(',', $crewIds), null, [
            'crew_count' => count($crewIds),
            'bpjs_tk' => $data['bpjs_tk'],
            'bpjs_kes' => $data['bpjs_kes'],
        ]);
        self::recalculateOpenGeneratedPeriodes($crewIds);

        return response()->json([
            'message' => 'Potongan BPJS TK & BPJS Kesehatan berhasil diterapkan untuk ' . count($crewIds) . ' crew.',
        ]);
    }

    public function destroyCrewBpjs(Crew $crew): JsonResponse
    {
        $old = ['bpjs_tk' => $crew->bpjs_tk, 'bpjs_kes' => $crew->bpjs_kes];
        $crew->update([
            'bpjs_tk' => 0,
            'bpjs_kes' => 0,
        ]);

        AuditLog::record('delete_crew_bpjs', 'penggajian', 'Crew', (string) $crew->id, $old, [
            'bpjs_tk' => 0,
            'bpjs_kes' => 0,
        ]);
        self::recalculateOpenGeneratedPeriodes([$crew->id]);

        return response()->json(['message' => "Potongan BPJS untuk {$crew->nama} berhasil dihapus."]);
    }

    public function storePotonganCuti(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cuti = PotonganCuti::create($data + ['created_by' => $request->user()->id]);
        AuditLog::record('create_potongan_cuti', 'penggajian', 'PotonganCuti', (string) $cuti->id, null, $data);
        self::recalculateOpenGeneratedPeriodes([(int) $data['crew_id']]);

        return response()->json(['message' => 'Potongan cuti dicatat.', 'data' => $cuti], 201);
    }

    public function destroyPotonganCuti(PotonganCuti $potonganCuti): JsonResponse
    {
        $id = (string) $potonganCuti->id;
        $crewId = (int) $potonganCuti->crew_id;
        $potonganCuti->delete();
        AuditLog::record('delete_potongan_cuti', 'penggajian', 'PotonganCuti', $id);
        self::recalculateOpenGeneratedPeriodes([$crewId]);

        return response()->json(['message' => 'Data potongan cuti dihapus.']);
    }

    private static function isCrewEligibleForUangMakan(Crew $crew): bool
    {
        if ($crew->armada_id !== null) {
            return true;
        }

        $jabatan = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) ($crew->jabatan?->nama ?? ''))));

        return in_array($jabatan, ['site engineer', 'site engineer manager'], true);
    }

    public function storeUangMakan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'crew_ids' => ['required', 'array', 'min:1'],
            'crew_ids.*' => ['integer', 'exists:crews,id'],
            'proyek_status_id' => ['required', 'exists:proyek_status,id'],
            'jenis' => ['required', 'in:darat,laut'],
            'jumlah_hari' => ['nullable', 'integer', 'min:1', 'max:62'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $lokasi = ProyekStatus::findOrFail($data['proyek_status_id']);
        $tarif = $data['jenis'] === 'laut'
            ? (float) ($lokasi->uang_makan_laut ?? 0)
            : (float) ($lokasi->uang_makan_darat ?? 0);

        if ($tarif <= 0) {
            $labelJenis = $data['jenis'] === 'laut' ? 'Uang Makan Laut' : 'Uang Makan Darat';

            return response()->json([
                'message' => "Tarif {$labelJenis} untuk lokasi {$lokasi->nama} masih Rp 0. Atur terlebih dahulu di Master Proyek / Lokasi.",
            ], 422);
        }

        $tglMulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $tglSelesai = Carbon::parse($data['tanggal_selesai'])->startOfDay();
        $defaultHari = (int) $tglMulai->diffInDays($tglSelesai) + 1;
        $jumlahHari = (int) ($data['jumlah_hari'] ?? $defaultHari);
        $total = round($tarif * $jumlahHari);
        $bulan = $tglMulai->format('Y-m');
        $crewIds = array_values(array_unique($data['crew_ids']));
        $ineligibleHoCrews = Crew::with('jabatan:id,nama')
            ->whereIn('id', $crewIds)
            ->get()
            ->filter(fn (Crew $c) => ! self::isCrewEligibleForUangMakan($c))
            ->pluck('nama')
            ->values();

        if ($ineligibleHoCrews->isNotEmpty()) {
            return response()->json([
                'message' => 'Crew HO tidak mendapat uang makan (kecuali jabatan Site Engineer & Site Engineer Manager): ' . $ineligibleHoCrews->implode(', ') . '.',
            ], 422);
        }

        $duplicateCrews = UangMakanCrew::with('crew:id,nama')
            ->whereIn('crew_id', $crewIds)
            ->whereDate('tanggal_mulai', '<=', $tglSelesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $tglMulai->toDateString())
            ->get()
            ->map(fn (UangMakanCrew $u) => $u->crew?->nama ?? ('Crew #' . $u->crew_id))
            ->unique()
            ->values();

        if ($duplicateCrews->isNotEmpty()) {
            return response()->json([
                'message' => 'Crew berikut sudah diajukan uang makan pada periode yang sama / tumpang tindih: ' . $duplicateCrews->implode(', ') . '.',
            ], 422);
        }

        foreach ($crewIds as $crewId) {
            UangMakanCrew::create([
                'bulan' => $bulan,
                'periode_cutoff_id' => null,
                'sub_periode' => 'range',
                'tanggal_mulai' => $tglMulai->toDateString(),
                'tanggal_selesai' => $tglSelesai->toDateString(),
                'crew_id' => $crewId,
                'proyek_status_id' => $lokasi->id,
                'jenis' => $data['jenis'],
                'jumlah_hari' => $jumlahHari,
                'tarif' => $tarif,
                'total' => $total,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => $request->user()->id,
            ]);
        }

        AuditLog::record('create_uang_makan', 'penggajian', 'UangMakanCrew', 'bulk:' . count($crewIds), null, [
            'crew_ids' => $crewIds,
            'tanggal_mulai' => $tglMulai->toDateString(),
            'tanggal_selesai' => $tglSelesai->toDateString(),
            'crew_count' => count($crewIds),
            'lokasi' => $lokasi->nama,
            'jenis' => $data['jenis'],
            'jumlah_hari' => $jumlahHari,
            'tarif' => $tarif,
            'total_per_crew' => $total,
        ]);
        self::recalculateOpenGeneratedPeriodes($crewIds);

        return response()->json([
            'message' => 'Uang makan berhasil dicatat untuk ' . count($crewIds) . ' crew.',
        ], 201);
    }

    public function updateUangMakan(Request $request, UangMakanCrew $uangMakan): JsonResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'crew_id' => ['required', 'integer', 'exists:crews,id'],
            'proyek_status_id' => ['required', 'exists:proyek_status,id'],
            'jenis' => ['required', 'in:darat,laut'],
            'jumlah_hari' => ['nullable', 'integer', 'min:1', 'max:62'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $targetCrew = Crew::with('jabatan:id,nama')->findOrFail((int) $data['crew_id']);
        if (! self::isCrewEligibleForUangMakan($targetCrew)) {
            return response()->json([
                'message' => "Crew HO ({$targetCrew->nama}) tidak mendapat uang makan kecuali jabatan Site Engineer atau Site Engineer Manager.",
            ], 422);
        }

        $lokasi = ProyekStatus::findOrFail($data['proyek_status_id']);
        $tarif = $data['jenis'] === 'laut'
            ? (float) ($lokasi->uang_makan_laut ?? 0)
            : (float) ($lokasi->uang_makan_darat ?? 0);

        if ($tarif <= 0) {
            $labelJenis = $data['jenis'] === 'laut' ? 'Uang Makan Laut' : 'Uang Makan Darat';

            return response()->json([
                'message' => "Tarif {$labelJenis} untuk lokasi {$lokasi->nama} masih Rp 0. Atur terlebih dahulu di Master Proyek / Lokasi.",
            ], 422);
        }

        $tglMulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $tglSelesai = Carbon::parse($data['tanggal_selesai'])->startOfDay();
        $defaultHari = (int) $tglMulai->diffInDays($tglSelesai) + 1;
        $jumlahHari = (int) ($data['jumlah_hari'] ?? $defaultHari);
        $total = round($tarif * $jumlahHari);
        $bulan = $tglMulai->format('Y-m');

        $hasDuplicate = UangMakanCrew::where('crew_id', (int) $data['crew_id'])
            ->where('id', '!=', $uangMakan->id)
            ->whereDate('tanggal_mulai', '<=', $tglSelesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $tglMulai->toDateString())
            ->exists();

        if ($hasDuplicate) {
            return response()->json([
                'message' => "Crew {$targetCrew->nama} sudah memiliki data uang makan pada periode yang sama / tumpang tindih.",
            ], 422);
        }

        $oldCrewId = (int) $uangMakan->crew_id;
        $old = $uangMakan->only(['tanggal_mulai', 'tanggal_selesai', 'crew_id', 'proyek_status_id', 'jenis', 'jumlah_hari', 'tarif', 'total', 'keterangan']);

        $uangMakan->update([
            'bulan' => $bulan,
            'tanggal_mulai' => $tglMulai->toDateString(),
            'tanggal_selesai' => $tglSelesai->toDateString(),
            'crew_id' => (int) $data['crew_id'],
            'proyek_status_id' => $lokasi->id,
            'jenis' => $data['jenis'],
            'jumlah_hari' => $jumlahHari,
            'tarif' => $tarif,
            'total' => $total,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_uang_makan', 'penggajian', 'UangMakanCrew', (string) $uangMakan->id, $old, [
            'tanggal_mulai' => $tglMulai->toDateString(),
            'tanggal_selesai' => $tglSelesai->toDateString(),
            'crew_id' => (int) $data['crew_id'],
            'lokasi' => $lokasi->nama,
            'jenis' => $data['jenis'],
            'jumlah_hari' => $jumlahHari,
            'tarif' => $tarif,
            'total' => $total,
        ]);

        $affectedCrews = array_values(array_unique([$oldCrewId, (int) $data['crew_id']]));
        self::recalculateOpenGeneratedPeriodes($affectedCrews);

        return response()->json([
            'message' => 'Data uang makan berhasil diperbarui.',
            'uang_makan' => $uangMakan->fresh(),
        ]);
    }

    public function destroyUangMakan(UangMakanCrew $uangMakan): JsonResponse
    {
        $id = (string) $uangMakan->id;
        $crewId = (int) $uangMakan->crew_id;
        $uangMakan->delete();
        AuditLog::record('delete_uang_makan', 'penggajian', 'UangMakanCrew', $id);
        self::recalculateOpenGeneratedPeriodes([$crewId]);

        return response()->json(['message' => 'Data uang makan dihapus.']);
    }

    public function bulkDeleteUangMakan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $ids = array_values(array_unique($data['ids']));
        $rows = UangMakanCrew::whereIn('id', $ids)->get(['id', 'crew_id']);
        $crewIds = $rows->pluck('crew_id')->unique()->values()->all();
        $deletedCount = UangMakanCrew::whereIn('id', $rows->pluck('id')->all())->delete();

        if ($deletedCount > 0) {
            AuditLog::record('bulk_delete_uang_makan', 'penggajian', 'UangMakanCrew', 'bulk:' . $deletedCount, null, [
                'deleted_count' => $deletedCount,
                'ids' => $rows->pluck('id')->all(),
            ]);
            if (! empty($crewIds)) {
                self::recalculateOpenGeneratedPeriodes($crewIds);
            }
        }

        return response()->json([
            'message' => "{$deletedCount} data uang makan terpilih berhasil dihapus.",
        ]);
    }

    private function formatPeriodeCutoffName(string $mulai, string $selesai): string
    {
        $months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        $start = Carbon::parse($mulai);
        $end = Carbon::parse($selesai);
        $startMon = $months[$start->month - 1] ?? strtoupper($start->format('M'));
        $endMon = $months[$end->month - 1] ?? strtoupper($end->format('M'));

        if ($start->year === $end->year) {
            return "GAJI {$start->day} {$startMon} - {$end->day} {$endMon} {$end->year}";
        }

        return "GAJI {$start->day} {$startMon} {$start->year} - {$end->day} {$endMon} {$end->year}";
    }

    public function storePeriode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $duplicate = PeriodeCutoff::whereDate('tanggal_mulai', $data['tanggal_mulai'])
            ->whereDate('tanggal_selesai', $data['tanggal_selesai'])
            ->first();

        if ($duplicate) {
            return response()->json([
                'message' => "Periode cut off untuk rentang tanggal tersebut sudah ada ({$duplicate->nama}). Tidak dapat membuat periode yang sama.",
            ], 422);
        }

        $nama = $this->formatPeriodeCutoffName($data['tanggal_mulai'], $data['tanggal_selesai']);

        $periode = PeriodeCutoff::create([
            'nama' => $nama,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'status' => 'open',
        ]);

        return response()->json(['message' => "Periode cut off {$nama} berhasil dibuat.", 'periode' => $periode], 201);
    }

    public function updatePeriode(Request $request, PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status === 'closed') {
            return response()->json(['message' => 'Periode cut off yang sudah ditutup dan terkunci tidak dapat diubah.'], 422);
        }

        $data = $request->validate([
            'nama' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $duplicate = PeriodeCutoff::whereDate('tanggal_mulai', $data['tanggal_mulai'])
            ->whereDate('tanggal_selesai', $data['tanggal_selesai'])
            ->where('id', '!=', $periode->id)
            ->first();

        if ($duplicate) {
            return response()->json([
                'message' => "Periode cut off untuk rentang tanggal tersebut sudah ada ({$duplicate->nama}). Tidak dapat menggunakan periode yang sama.",
            ], 422);
        }

        $nama = $this->formatPeriodeCutoffName($data['tanggal_mulai'], $data['tanggal_selesai']);
        $old = $periode->only(['nama', 'tanggal_mulai', 'tanggal_selesai']);
        $payload = [
            'nama' => $nama,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
        ];
        $periode->update($payload);

        AuditLog::record('update_periode', 'penggajian', 'PeriodeCutoff', (string) $periode->id, $old, $payload);
        if ($periode->slipGaji()->exists()) {
            self::recalculatePeriode($periode->fresh());
        }

        return response()->json(['message' => 'Periode cut off berhasil diperbarui.', 'periode' => $periode]);
    }

    public function destroyPeriode(PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status === 'closed') {
            return response()->json(['message' => 'Periode cut off yang sudah ditutup dan terkunci tidak dapat dihapus.'], 422);
        }

        $id = (string) $periode->id;
        $nama = $periode->nama;
        $periode->delete();

        AuditLog::record('delete_periode', 'penggajian', 'PeriodeCutoff', $id, ['nama' => $nama], null);

        return response()->json(['message' => "Periode {$nama} beserta slip gaji draft di dalamnya berhasil dihapus."]);
    }

    public function storeKasbon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_cicilan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'jadwal_cicilan' => ['nullable', 'array'],
            'jadwal_cicilan.*' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'periode_cutoff_id' => ['nullable', 'exists:periode_cutoff,id'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $nominalTotal = round((float) $data['nominal']);
        $jadwal = null;

        if (! empty($data['jadwal_cicilan'])) {
            $jadwal = array_values(array_map(fn ($v) => round((float) $v), $data['jadwal_cicilan']));
            if (count($jadwal) !== $cicilan) {
                return response()->json([
                    'message' => "Jumlah rincian cicilan (" . count($jadwal) . ") harus sama dengan jumlah cicilan ({$cicilan}x).",
                ], 422);
            }
            $sumJadwal = round(array_sum($jadwal));
            if ($sumJadwal !== $nominalTotal) {
                $selisih = abs($nominalTotal - $sumJadwal);
                $ket = $sumJadwal < $nominalTotal ? 'kurang' : 'lebih';

                return response()->json([
                    'message' => "Total rincian cicilan (Rp " . number_format($sumJadwal, 0, ',', '.') . ") {$ket} Rp " . number_format($selisih, 0, ',', '.') . " dari total tagihan kasbon (Rp " . number_format($nominalTotal, 0, ',', '.') . ").",
                ], 422);
            }
        }

        $perBulan = round($nominalTotal / $cicilan);

        $kasbon = Kasbon::create(collect($data)->except('jadwal_cicilan')->all() + [
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => 0,
            'nominal_per_bulan' => $perBulan,
            'jadwal_cicilan' => $jadwal,
            'created_by' => $request->user()->id,
        ]);
        AuditLog::record('create_kasbon', 'penggajian', 'Kasbon', (string) $kasbon->id, null, $data + ['nominal_per_bulan' => $perBulan]);
        self::recalculateOpenGeneratedPeriodes([(int) $kasbon->crew_id]);

        return response()->json(['message' => "Kasbon dicatat ({$cicilan}x cicilan, total Rp " . number_format($nominalTotal, 0, ',', '.') . ').', 'kasbon' => $kasbon], 201);
    }

    public function updateKasbon(Request $request, Kasbon $kasbon): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_cicilan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'jadwal_cicilan' => ['nullable', 'array'],
            'jadwal_cicilan.*' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $nominalTotal = round((float) $data['nominal']);
        $jadwal = null;

        if (! empty($data['jadwal_cicilan'])) {
            $jadwal = array_values(array_map(fn ($v) => round((float) $v), $data['jadwal_cicilan']));
            if (count($jadwal) !== $cicilan) {
                return response()->json([
                    'message' => "Jumlah rincian cicilan (" . count($jadwal) . ") harus sama dengan jumlah cicilan ({$cicilan}x).",
                ], 422);
            }
            $sumJadwal = round(array_sum($jadwal));
            if ($sumJadwal !== $nominalTotal) {
                $selisih = abs($nominalTotal - $sumJadwal);
                $ket = $sumJadwal < $nominalTotal ? 'kurang' : 'lebih';

                return response()->json([
                    'message' => "Total rincian cicilan (Rp " . number_format($sumJadwal, 0, ',', '.') . ") {$ket} Rp " . number_format($selisih, 0, ',', '.') . " dari total tagihan kasbon (Rp " . number_format($nominalTotal, 0, ',', '.') . ").",
                ], 422);
            }
        }

        $perBulan = round($nominalTotal / $cicilan);
        $old = $kasbon->only(['crew_id', 'tanggal', 'nominal', 'jumlah_cicilan', 'nominal_per_bulan', 'jadwal_cicilan', 'keterangan']);

        $kasbon->update([
            'crew_id' => $data['crew_id'],
            'tanggal' => $data['tanggal'],
            'nominal' => $data['nominal'],
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => min((int) ($kasbon->cicilan_terbayar ?? 0), $cicilan),
            'nominal_per_bulan' => $perBulan,
            'jadwal_cicilan' => $jadwal,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_kasbon', 'penggajian', 'Kasbon', (string) $kasbon->id, $old, $data + ['nominal_per_bulan' => $perBulan]);
        self::recalculateOpenGeneratedPeriodes([(int) $kasbon->crew_id]);

        return response()->json([
            'message' => "Kasbon diperbarui ({$cicilan}x cicilan, total Rp " . number_format($nominalTotal, 0, ',', '.') . ').',
            'kasbon' => $kasbon,
        ]);
    }

    public function storeClaim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_cicilan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'jadwal_cicilan' => ['nullable', 'array'],
            'jadwal_cicilan.*' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'periode_cutoff_id' => ['nullable', 'exists:periode_cutoff,id'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $nominalTotal = round((float) $data['nominal']);
        $jadwal = null;

        if (! empty($data['jadwal_cicilan'])) {
            $jadwal = array_values(array_map(fn ($v) => round((float) $v), $data['jadwal_cicilan']));
            if (count($jadwal) !== $cicilan) {
                return response()->json([
                    'message' => "Jumlah rincian cicilan (" . count($jadwal) . ") harus sama dengan jumlah cicilan ({$cicilan}x).",
                ], 422);
            }
            $sumJadwal = round(array_sum($jadwal));
            if ($sumJadwal !== $nominalTotal) {
                $selisih = abs($nominalTotal - $sumJadwal);
                $ket = $sumJadwal < $nominalTotal ? 'kurang' : 'lebih';

                return response()->json([
                    'message' => "Total rincian cicilan (Rp " . number_format($sumJadwal, 0, ',', '.') . ") {$ket} Rp " . number_format($selisih, 0, ',', '.') . " dari total tagihan klaim (Rp " . number_format($nominalTotal, 0, ',', '.') . ").",
                ], 422);
            }
        }

        $perBulan = round($nominalTotal / $cicilan);

        $claim = Claim::create(collect($data)->except('jadwal_cicilan')->all() + [
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => 0,
            'nominal_per_bulan' => $perBulan,
            'jadwal_cicilan' => $jadwal,
            'created_by' => $request->user()->id,
        ]);
        AuditLog::record('create_claim', 'penggajian', 'Claim', (string) $claim->id, null, $data + ['nominal_per_bulan' => $perBulan]);
        self::recalculateOpenGeneratedPeriodes([(int) $claim->crew_id]);

        return response()->json(['message' => "Klaim dicatat ({$cicilan}x cicilan, total Rp " . number_format($nominalTotal, 0, ',', '.') . ').', 'claim' => $claim], 201);
    }

    public function updateClaim(Request $request, Claim $claim): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_cicilan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'jadwal_cicilan' => ['nullable', 'array'],
            'jadwal_cicilan.*' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $nominalTotal = round((float) $data['nominal']);
        $jadwal = null;

        if (! empty($data['jadwal_cicilan'])) {
            $jadwal = array_values(array_map(fn ($v) => round((float) $v), $data['jadwal_cicilan']));
            if (count($jadwal) !== $cicilan) {
                return response()->json([
                    'message' => "Jumlah rincian cicilan (" . count($jadwal) . ") harus sama dengan jumlah cicilan ({$cicilan}x).",
                ], 422);
            }
            $sumJadwal = round(array_sum($jadwal));
            if ($sumJadwal !== $nominalTotal) {
                $selisih = abs($nominalTotal - $sumJadwal);
                $ket = $sumJadwal < $nominalTotal ? 'kurang' : 'lebih';

                return response()->json([
                    'message' => "Total rincian cicilan (Rp " . number_format($sumJadwal, 0, ',', '.') . ") {$ket} Rp " . number_format($selisih, 0, ',', '.') . " dari total tagihan klaim (Rp " . number_format($nominalTotal, 0, ',', '.') . ").",
                ], 422);
            }
        }

        $perBulan = round($nominalTotal / $cicilan);
        $old = $claim->only(['crew_id', 'tanggal', 'nominal', 'jumlah_cicilan', 'nominal_per_bulan', 'jadwal_cicilan', 'keterangan']);

        $claim->update([
            'crew_id' => $data['crew_id'],
            'tanggal' => $data['tanggal'],
            'nominal' => $data['nominal'],
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => min((int) ($claim->cicilan_terbayar ?? 0), $cicilan),
            'nominal_per_bulan' => $perBulan,
            'jadwal_cicilan' => $jadwal,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_claim', 'penggajian', 'Claim', (string) $claim->id, $old, $data + ['nominal_per_bulan' => $perBulan]);
        self::recalculateOpenGeneratedPeriodes([(int) $claim->crew_id]);

        return response()->json([
            'message' => "Klaim diperbarui ({$cicilan}x cicilan, total Rp " . number_format($nominalTotal, 0, ',', '.') . ').',
            'claim' => $claim,
        ]);
    }

    public function storeCicilan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'total_pinjaman' => ['required', 'numeric', 'min:1'],
            'nominal_per_periode' => ['required', 'numeric', 'min:1'],
            'sisa_pinjaman' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cicilan = Cicilan::create([
            'crew_id' => $data['crew_id'],
            'total_pinjaman' => $data['total_pinjaman'],
            'nominal_per_periode' => $data['nominal_per_periode'],
            'sisa_pinjaman' => $data['sisa_pinjaman'] ?? $data['total_pinjaman'],
            'keterangan' => $data['keterangan'] ?? null,
            'is_active' => true,
        ]);

        AuditLog::record('create_cicilan', 'penggajian', 'Cicilan', (string) $cicilan->id, null, $data);
        self::recalculateOpenGeneratedPeriodes([(int) $data['crew_id']]);

        return response()->json(['message' => 'Cicilan crew berhasil dicatat.', 'cicilan' => $cicilan], 201);
    }

    public function destroyKasbon(Kasbon $kasbon): JsonResponse
    {
        $id = (string) $kasbon->id;
        $crewId = (int) $kasbon->crew_id;
        $kasbon->delete();
        AuditLog::record('delete_kasbon', 'penggajian', 'Kasbon', $id);
        self::recalculateOpenGeneratedPeriodes([$crewId]);

        return response()->json(['message' => 'Data kasbon dihapus.']);
    }

    public function destroyCicilan(Cicilan $cicilan): JsonResponse
    {
        $id = (string) $cicilan->id;
        $crewId = (int) $cicilan->crew_id;
        $cicilan->delete();
        AuditLog::record('delete_cicilan', 'penggajian', 'Cicilan', $id);
        self::recalculateOpenGeneratedPeriodes([$crewId]);

        return response()->json(['message' => 'Data cicilan dihapus.']);
    }

    public function destroyClaim(Claim $claim): JsonResponse
    {
        $id = (string) $claim->id;
        $crewId = (int) $claim->crew_id;
        $claim->delete();
        AuditLog::record('delete_claim', 'penggajian', 'Claim', $id);
        self::recalculateOpenGeneratedPeriodes([$crewId]);

        return response()->json(['message' => 'Data claim dihapus.']);
    }

    public static function removeDraftSlipsForCrew(int $crewId): void
    {
        $draftSlips = SlipGaji::where('crew_id', $crewId)
            ->where('status', 'draft')
            ->whereHas('periode', fn ($q) => $q->where('status', 'open'))
            ->get();

        foreach ($draftSlips as $slip) {
            $slip->details()->delete();
            $slip->delete();
        }
    }

    public static function formatTunjanganName(string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $name) ?? $name);
        if ($clean === '') {
            return '';
        }

        $acronyms = ['OPR', 'T25', 'HO', 'BPJS', 'TK', 'PPH', 'HSE', 'KKM', 'BM', 'IT', 'HR', 'SPV'];
        $words = explode(' ', $clean);

        $formatted = array_map(function (string $w) use ($acronyms) {
            $stripped = strtoupper(trim($w, '()[].,/-'));
            if (in_array($stripped, $acronyms, true)) {
                return strtoupper($w);
            }
            return mb_convert_case(mb_strtolower($w, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }, $words);

        return implode(' ', $formatted);
    }

    public static function recalculateOpenGeneratedPeriodes(?array $onlyCrewIds = null): void
    {
        $openPeriodes = PeriodeCutoff::where('status', 'open')
            ->whereHas('slipGaji')
            ->get();

        foreach ($openPeriodes as $periode) {
            self::recalculatePeriode($periode, $onlyCrewIds);
        }
    }

    public function generateSlips(Request $request, PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status === 'closed') {
            return response()->json(['message' => 'Periode cut off sudah ditutup dan terkunci.'], 422);
        }

        $generated = self::recalculatePeriode($periode);

        AuditLog::record('generate_slip_gaji', 'penggajian', 'PeriodeCutoff', (string) $periode->id, null, ['slips' => $generated]);

        return response()->json(['message' => "{$generated} slip gaji berhasil dihitung. Perubahan data pada periode ini selanjutnya otomatis menghitung ulang."]);
    }

    public static function recalculatePeriode(PeriodeCutoff $periode, ?array $onlyCrewIds = null): int
    {
        if ($periode->status === 'closed') {
            return 0;
        }

        $mulaiStr = $periode->tanggal_mulai->toDateString();
        $selesaiStr = $periode->tanggal_selesai->toDateString();

        $crewQuery = Crew::with(['jabatan', 'proyekStatus', 'proyekTunjangan', 'tunjanganTambahan'])
            ->where('is_active', true);

        if ($onlyCrewIds !== null) {
            $crewIds = array_values(array_unique(array_filter(array_map('intval', $onlyCrewIds))));
            if (empty($crewIds)) {
                return 0;
            }
            $crewQuery->whereIn('id', $crewIds);
        } else {
            // Hapus slip draft milik crew yang sudah resign / nonaktif pada periode open ini
            $staleSlips = SlipGaji::where('periode_cutoff_id', $periode->id)
                ->where('status', 'draft')
                ->whereHas('crew', fn ($c) => $c->where('is_active', false))
                ->get();
            foreach ($staleSlips as $stale) {
                $stale->details()->delete();
                $stale->delete();
            }
        }

        $periodeMulaiDate = $periode->tanggal_mulai->copy()->startOfDay();
        $periodeSelesaiDate = $periode->tanggal_selesai->copy()->startOfDay();
        $crews = $crewQuery->get();
        $generated = 0;

        $removeDraftSlipInPeriode = function (int $crewId) use ($periode): void {
            $existingDraft = SlipGaji::where('periode_cutoff_id', $periode->id)
                ->where('crew_id', $crewId)
                ->where('status', 'draft')
                ->first();
            if ($existingDraft) {
                $existingDraft->details()->delete();
                $existingDraft->delete();
            }
        };

        foreach ($crews as $crew) {
            $crewHiredDate = $crew->tgl_hired ? $crew->tgl_hired->copy()->startOfDay() : null;

            // Jika crew baru join setelah periode cut off berakhir, jangan dihitung & hapus slip draft jika ada
            if ($crewHiredDate && $crewHiredDate->gt($periodeSelesaiDate)) {
                $removeDraftSlipInPeriode($crew->id);
                continue;
            }

            $gajiPokok = $crew->gaji_pokok;
            // Upah harian SELALU gaji_pokok / 30 (terlepas bulan 28/29/30/31 hari)
            $upahHarian = $gajiPokok / 30;

            // Crew status 'hadir' (di proyek) maupun 'rumah' dihitung upah harian & tunjangan
            $absensiApproved = AbsensiHarian::with('proyekStatus')
                ->where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->whereIn('status_kehadiran', ['hadir', 'rumah'])
                ->get();

            // Crew status 'standby' (STB) mendapat upah harian proyek (gaji pokok / 30), tanpa tunjangan
            $hariStandby = AbsensiHarian::where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->where('status_kehadiran', 'standby')
                ->count();

            // Crew status 'ho' (HO) mendapat upah harian HO (gaji pokok / 25 × hari kerja HO), tanpa tunjangan
            // dan dapat memiliki potongan keterlambatan: total_menit_terlambat × (gaji pokok / 25 / 480)
            $absensiHoApproved = AbsensiHarian::where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->where('status_kehadiran', 'ho')
                ->get(['id', 'menit_terlambat']);
            $hariHoRaw = $absensiHoApproved->count();
            $totalMenitTerlambatHo = (int) $absensiHoApproved->sum('menit_terlambat');

            // Hitung absensi cuti & alfa approved pada periode ini & cek jatah cuti per siklus 6 bulan (dari tgl_hired)
            $hariCuti = AbsensiHarian::where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->where('status_kehadiran', 'cuti')
                ->count();

            $hariBelumJoinRaw = ($crewHiredDate && $crewHiredDate->gt($periodeMulaiDate))
                ? (int) $periodeMulaiDate->diffInDays(min($crewHiredDate, $periodeSelesaiDate->copy()->addDay()))
                : 0;

            $alfaQuery = AbsensiHarian::where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->whereIn('status_kehadiran', ['alfa', 'sakit', 'izin']);
            if ($crewHiredDate && $crewHiredDate->gt($periodeMulaiDate)) {
                $alfaQuery->whereDate('tanggal', '>=', $crewHiredDate->toDateString());
            }
            $hariAlfaEksplisit = $alfaQuery->count();

            // Jika crew sama sekali belum memiliki absensi approved di periode ini, jangan dihitung & jangan muncul di rekap
            $totalAbsensiPeriode = $absensiApproved->count() + $hariStandby + $hariHoRaw + $hariCuti + $hariAlfaEksplisit;
            if ($totalAbsensiPeriode === 0) {
                $removeDraftSlipInPeriode($crew->id);
                continue;
            }

            $quota = $crew->leaveQuotaForDate($periode->tanggal_selesai);
            $usedBeforePeriod = AbsensiHarian::where('crew_id', $crew->id)
                ->where('status_kehadiran', 'cuti')
                ->where('is_approved', true)
                ->whereDate('tanggal', '>=', $quota['cycle_start'])
                ->whereDate('tanggal', '<', $mulaiStr)
                ->count();
            $remainingBefore = max(0, $quota['jatah'] - $usedBeforePeriod);
            $hariCutiDalamJatah = min($hariCuti, $remainingBefore);
            $hariCutiLebih = max(0, $hariCuti - $hariCutiDalamJatah);

            // Total hari Alpha = alfa eksplisit + kelebihan cuti di atas total jatah (dasar + extra)
            // Pada bulan 31 hari pun, setiap hari Alpha tetap mengurangi gaji pokok (maks 30 - totalHariAlfa),
            // dan setiap hari Cuti maupun Alpha mengurangi tunjangan (maks 30 - (cuti + alfa)).
            $totalHariAlfa = $hariAlfaEksplisit + $hariCutiLebih;
            $maxHariUpah = max(0, 30 - $totalHariAlfa);
            $maxHariTunjangan = max(0, 30 - ($hariCuti + $hariAlfaEksplisit));

            // Hari kerja untuk Tunjangan (Proyek & Tambahan): hanya hadir di proyek (standby, ho, cuti, alpha tidak dapat tunjangan)
            $hariKerja = min($maxHariTunjangan, $absensiApproved->count());
            // Jika crew bekerja di HO (tidak ada hari hadir/standby proyek), hari Cuti dalam jatah ikut ke hitungan HO (Basic / 25)
            $maxHariHo = max(0, 25 - $totalHariAlfa);
            $isHoPeriod = ($absensiApproved->count() === 0 && $hariStandby === 0) && ($hariHoRaw > 0 || $crew->armada_id === null);
            if ($isHoPeriod) {
                $hariKerjaProyek = 0;
                $hariKerjaHo = min($maxHariHo, $hariHoRaw + $hariCutiDalamJatah);
            } else {
                $hariKerjaProyek = min($maxHariUpah, $absensiApproved->count() + $hariStandby + $hariCutiDalamJatah);
                $hariKerjaHo = min($maxHariHo, $hariHoRaw);
            }

            $divisorBasic = $isHoPeriod ? 25 : 30;
            $hariBelumJoin = min($divisorBasic, $hariBelumJoinRaw);
            $totalHariPotonganAbsensi = min($divisorBasic, $totalHariAlfa + $hariBelumJoin);
            $potonganAbsensi = $totalHariPotonganAbsensi > 0 && $gajiPokok > 0
                ? round(($gajiPokok / $divisorBasic) * $totalHariPotonganAbsensi)
                : 0;

            $pendapatanDetails = [
                [
                    'jenis' => 'pendapatan',
                    'komponen' => 'Basic',
                    'nominal' => round($gajiPokok),
                ],
            ];

            // Tunjangan proyek per crew: nominal 1 bulan ÷ 30 × hari kerja (cuti & alpha otomatis memotong tunjangan)
            $tunjProyekBulanan = (float) ($crew->tunjangan_proyek ?? 0);
            if ($hariKerja > 0 && $tunjProyekBulanan > 0) {
                $subtotalProyek = round(($tunjProyekBulanan / 30) * $hariKerja);
                if ($subtotalProyek > 0) {
                    $pendapatanDetails[] = [
                        'jenis' => 'pendapatan',
                        'komponen' => "Tunjangan Proyek ({$hariKerja}/30 hr)",
                        'nominal' => $subtotalProyek,
                    ];
                }
            }

            // Tunjangan OPR (T25) khusus crew yang memilikinya: berlaku baik di HO maupun di Proyek, pembagi 25
            $tunjOprBulanan = (float) ($crew->tunjangan_opr ?? 0);
            $maxHariTunjanganOpr = max(0, 25 - ($hariCuti + $hariAlfaEksplisit));
            $hariKerjaOpr = min($maxHariTunjanganOpr, $absensiApproved->count() + $hariHoRaw);
            if ($hariKerjaOpr > 0 && $tunjOprBulanan > 0) {
                $subtotalOpr = round(($tunjOprBulanan / 25) * $hariKerjaOpr);
                if ($subtotalOpr > 0) {
                    $pendapatanDetails[] = [
                        'jenis' => 'pendapatan',
                        'komponen' => "Tunjangan OPR (T25) ({$hariKerjaOpr}/25 hr)",
                        'nominal' => $subtotalOpr,
                    ];
                }
            }

            // Tunjangan Kinerja, Tunjangan Komunikasi, & Tunjangan Lain per crew
            // Semua tunjangan hanya didapat saat crew bekerja (nominal 1 bulan ÷ 30 × hari kerja).
            // Hari cuti / alfa / tidak bekerja otomatis tidak mendapat tunjangan.
            if ($hariKerja > 0) {
                foreach ($crew->tunjanganTambahan->where('is_active', true) as $tunj) {
                    $nom = (float) $tunj->nominal;
                    if ($nom <= 0) {
                        continue;
                    }

                    $sub = round(($nom / 30) * $hariKerja);
                    if ($sub <= 0) {
                        continue;
                    }

                    $tunjNamaFormatted = self::formatTunjanganName((string) $tunj->nama);
                    $label = $hariKerja < 30 ? "{$tunjNamaFormatted} ({$hariKerja}/30 hr)" : $tunjNamaFormatted;

                    $pendapatanDetails[] = [
                        'jenis' => 'pendapatan',
                        'komponen' => $label,
                        'nominal' => $sub,
                    ];
                }
            }

            $totalPendapatan = collect($pendapatanDetails)->sum('nominal');

            $bpjsTk = (float) ($crew->bpjs_tk ?? 0);
            $bpjsKes = (float) ($crew->bpjs_kes ?? 0);
            $pph = (float) ($crew->pph ?? 0);

            // Hitung urutan periode cut off secara kronologis untuk menentukan cicilan ke-berapa pada periode ini
            $orderedPeriodes = PeriodeCutoff::orderBy('tanggal_mulai')->orderBy('id')->get();
            $resolveInstallmentNo = function ($recordTanggal) use ($orderedPeriodes, $periode, $selesaiStr): ?int {
                $recDate = $recordTanggal instanceof \Carbon\CarbonInterface
                    ? $recordTanggal->toDateString()
                    : (string) $recordTanggal;
                if ($recDate === '' || $recDate > $selesaiStr) {
                    return null;
                }
                $idx = 0;
                foreach ($orderedPeriodes as $p) {
                    if ($p->tanggal_selesai->toDateString() < $recDate) {
                        continue;
                    }
                    $idx++;
                    if ($p->id === $periode->id) {
                        return $idx;
                    }
                }
                return null;
            };

            // Kasbon & Klaim aktif: dipotong otomatis sesuai urutan periode (Des = 1/2, Jan = 2/2, Feb = lunas/tidak terpotong)
            $allKasbons = Kasbon::where('crew_id', $crew->id)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->get();

            $allClaims = Claim::where('crew_id', $crew->id)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->get();

            $kasbonLangsungTotal = 0.0;
            $kasbonCicilanItems = [];
            foreach ($allKasbons as $k) {
                $totalCicilan = max(1, (int) ($k->jumlah_cicilan ?? 1));
                $ke = $resolveInstallmentNo($k->tanggal);
                if ($ke === null || $ke > $totalCicilan) {
                    continue;
                }
                $potonganBln = $k->nominalForInstallment($ke);

                if ($totalCicilan <= 1) {
                    $kasbonLangsungTotal += $potonganBln;
                } else {
                    $kasbonCicilanItems[] = [
                        'jenis' => 'pengurang',
                        'komponen' => "Cicilan Kasbon ({$ke}/{$totalCicilan})",
                        'nominal' => $potonganBln,
                    ];
                }
            }

            $claimLangsungTotal = 0.0;
            $claimCicilanItems = [];
            foreach ($allClaims as $cl) {
                $totalCicilan = max(1, (int) ($cl->jumlah_cicilan ?? 1));
                $ke = $resolveInstallmentNo($cl->tanggal);
                if ($ke === null || $ke > $totalCicilan) {
                    continue;
                }
                $potonganBln = $cl->nominalForInstallment($ke);

                if ($totalCicilan <= 1) {
                    $claimLangsungTotal += $potonganBln;
                } else {
                    $claimCicilanItems[] = [
                        'jenis' => 'pengurang',
                        'komponen' => "Cicilan Klaim ({$ke}/{$totalCicilan})",
                        'nominal' => $potonganBln,
                    ];
                }
            }

            $pengurangDetails = [];
            if ($bpjsTk > 0) {
                $pengurangDetails[] = ['jenis' => 'pengurang', 'komponen' => 'BPJS TK', 'nominal' => $bpjsTk];
            }
            if ($bpjsKes > 0) {
                $pengurangDetails[] = ['jenis' => 'pengurang', 'komponen' => 'BPJS Kesehatan', 'nominal' => $bpjsKes];
            }
            if ($kasbonLangsungTotal > 0) {
                $pengurangDetails[] = ['jenis' => 'pengurang', 'komponen' => 'Kasbon', 'nominal' => $kasbonLangsungTotal];
            }
            if ($claimLangsungTotal > 0) {
                $pengurangDetails[] = ['jenis' => 'pengurang', 'komponen' => 'Klaim', 'nominal' => $claimLangsungTotal];
            }

            // Baris Cicilan hanya muncul jika cicilan yang dipilih > 1 bulan dan masih dalam masa cicilan (ke <= jumlah_cicilan)
            foreach ($kasbonCicilanItems as $item) {
                if (($item['nominal'] ?? 0) > 0) {
                    $pengurangDetails[] = $item;
                }
            }
            foreach ($claimCicilanItems as $item) {
                if (($item['nominal'] ?? 0) > 0) {
                    $pengurangDetails[] = $item;
                }
            }

            // Potongan Absensi (sakit, alpha, izin, kelebihan cuti, dan hari sebelum tanggal join)
            if ($totalHariPotonganAbsensi > 0 && $potonganAbsensi > 0) {
                $pengurangDetails[] = [
                    'jenis' => 'pengurang',
                    'komponen' => "Potongan Absensi ({$totalHariPotonganAbsensi} hr)",
                    'nominal' => $potonganAbsensi,
                ];
            }

            // Potongan keterlambatan HO: total menit terlambat × (Basic / 25 / 480)
            if ($totalMenitTerlambatHo > 0 && $gajiPokok > 0) {
                $potonganTerlambatHo = round($totalMenitTerlambatHo * ($gajiPokok / 25 / 480));
                if ($potonganTerlambatHo > 0) {
                    $pengurangDetails[] = [
                        'jenis' => 'pengurang',
                        'komponen' => "Potongan Terlambat ({$totalMenitTerlambatHo} mnt)",
                        'nominal' => $potonganTerlambatHo,
                    ];
                }
            }

            if ($pph > 0) {
                $pengurangDetails[] = ['jenis' => 'pengurang', 'komponen' => 'PPh', 'nominal' => $pph];
            }

            $totalPengurang = collect($pengurangDetails)->sum('nominal');
            $gajiBersih = max(0, $totalPendapatan - $totalPengurang);

            $slip = SlipGaji::updateOrCreate(
                ['periode_cutoff_id' => $periode->id, 'crew_id' => $crew->id],
                [
                    'total_pendapatan' => $totalPendapatan,
                    'total_pengurang' => $totalPengurang,
                    'gaji_bersih' => $gajiBersih,
                    'status' => 'draft',
                ]
            );

            $slip->details()->delete();

            foreach (array_merge($pendapatanDetails, $pengurangDetails) as $d) {
                SlipGajiDetail::create($d + ['slip_gaji_id' => $slip->id]);
            }

            $generated++;
        }

        return $generated;
    }

    public function closePeriode(Request $request, PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status === 'closed') {
            return response()->json(['message' => 'Periode sudah ditutup sebelumnya.'], 422);
        }

        $periode->update([
            'status' => 'closed',
            'closed_by' => $request->user()->id,
            'closed_at' => now(),
        ]);

        // Sinkronkan cicilan_terbayar secara akurat berdasarkan jumlah periode CLOSED sejak tanggal Kasbon/Klaim
        $this->syncClosedInstallmentCounts();

        $periode->slipGaji()->update(['status' => 'final']);

        AuditLog::record('close_periode', 'penggajian', 'PeriodeCutoff', (string) $periode->id, ['status' => 'open'], ['status' => 'closed']);

        return response()->json(['message' => "Periode {$periode->nama} telah ditutup, dikunci, dan cicilan Kasbon/Klaim bulan ini otomatis tercatat terbayar."]);
    }

    public function reopenPeriode(Request $request, PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status !== 'closed') {
            return response()->json(['message' => 'Periode sudah dalam status terbuka (open).'], 422);
        }

        $periode->update([
            'status' => 'open',
            'closed_by' => null,
            'closed_at' => null,
        ]);

        $periode->slipGaji()->update(['status' => 'draft']);
        $this->syncClosedInstallmentCounts();

        AuditLog::record('reopen_periode', 'penggajian', 'PeriodeCutoff', (string) $periode->id, ['status' => 'closed'], ['status' => 'open']);

        return response()->json(['message' => "Periode {$periode->nama} berhasil dibuka kembali. Silakan klik Hitung Slip Gaji untuk memperbarui slip."]);
    }

    private function syncClosedInstallmentCounts(): void
    {
        $closedPeriodes = PeriodeCutoff::where('status', 'closed')->orderBy('tanggal_mulai')->get();
        foreach (Kasbon::all() as $k) {
            $recDate = $k->tanggal?->toDateString();
            if (! $recDate) {
                continue;
            }
            $paid = $closedPeriodes->filter(fn ($p) => $p->tanggal_selesai->toDateString() >= $recDate)->count();
            $k->update(['cicilan_terbayar' => min((int) ($k->jumlah_cicilan ?? 1), $paid)]);
        }
        foreach (Claim::all() as $cl) {
            $recDate = $cl->tanggal?->toDateString();
            if (! $recDate) {
                continue;
            }
            $paid = $closedPeriodes->filter(fn ($p) => $p->tanggal_selesai->toDateString() >= $recDate)->count();
            $cl->update(['cicilan_terbayar' => min((int) ($cl->jumlah_cicilan ?? 1), $paid)]);
        }
    }
}
