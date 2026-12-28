<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\Crew;
use App\Models\Lokasi;
use App\Models\MutasiCrew;
use App\Models\ProyekStatus;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    public function matrix(Request $request): JsonResponse
    {
        $startStr = $request->string('start_date', now()->subDays(6)->toDateString())->toString();
        $endStr = $request->string('end_date', now()->addDays(7)->toDateString())->toString();
        $armadaId = $request->integer('armada_id');
        $lokasiFilter = trim($request->string('lokasi', '')->toString());
        $search = trim($request->string('search', '')->toString());

        $start = Carbon::parse($startStr)->startOfDay();
        $end = Carbon::parse($endStr)->startOfDay();
        if ($end->lt($start)) {
            $end = $start->copy();
        }
        // Cap range to 366 days (1 full year) so multi-month ranges like Feb-Dec display completely
        if ($start->diffInDays($end) > 365) {
            $end = $start->copy()->addDays(365);
        }

        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $dt) {
            $dates[] = [
                'date' => $dt->toDateString(),
                'day' => $dt->format('d'),
                'month' => $dt->format('M'),
                'weekday' => $dt->locale('id')->isoFormat('dd'),
                'is_weekend' => $dt->isWeekend(),
            ];
        }

        $crewQuery = Crew::with(['jabatan', 'armada', 'proyekStatus'])
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC");

        if ($armadaId === -1) {
            $crewQuery->whereNull('armada_id');
        } elseif ($armadaId > 0) {
            $crewQuery->where('armada_id', $armadaId);
        }
        if ($search !== '') {
            $crewQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('pin', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $crews = $crewQuery->get();

        $absensiRows = AbsensiHarian::with(['armada:id,kode,lokasi', 'proyekStatus:id,nama'])
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->whereIn('crew_id', $crews->pluck('id'))
            ->get()
            ->groupBy('crew_id');

        $lokasiMaster = ProyekStatus::where('kategori', 'proyek')->orderBy('nama')->get();
        $lokasiCodeMap = $lokasiMaster->mapWithKeys(fn (ProyekStatus $p) => [mb_strtolower(trim($p->nama)) => $p->kode ?: strtoupper(mb_substr($p->nama, 0, 1))])->all();

        $lokasiOptions = $lokasiMaster->pluck('nama')
            ->merge(Armada::whereNotNull('lokasi')->distinct()->pluck('lokasi'))
            ->merge(AbsensiHarian::whereNotNull('lokasi')->distinct()->pluck('lokasi'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $matrixRows = [];
        foreach ($crews as $crew) {
            $crewAbs = ($absensiRows->get($crew->id) ?? collect())->keyBy(fn ($a) => $a->tanggal->toDateString());
            $cells = [];
            $matchesLokasi = $lokasiFilter === '';

            foreach ($dates as $d) {
                $rec = $crewAbs->get($d['date']);
                if (! $rec) {
                    $cells[$d['date']] = null;
                    continue;
                }

                $lok = $rec->lokasi ?: $rec->armada?->lokasi;
                if ($lokasiFilter !== '' && strcasecmp((string) $lok, $lokasiFilter) === 0) {
                    $matchesLokasi = true;
                }

                $code = $this->cellCode($rec->status_kehadiran, $lok, $lokasiCodeMap);
                $cells[$d['date']] = [
                    'code' => $code,
                    'status' => $rec->status_kehadiran,
                    'menit_terlambat' => (int) ($rec->menit_terlambat ?? 0),
                    'lokasi' => $lok,
                    'armada_kode' => $rec->armada?->kode,
                    'proyek' => $rec->proyekStatus?->nama,
                    'is_approved' => (bool) $rec->is_approved,
                ];
            }

            if (! $matchesLokasi) {
                continue;
            }

            $matrixRows[] = [
                'crew_id' => $crew->id,
                'pin' => $crew->pin,
                'nama' => $crew->nama,
                'jabatan' => $crew->jabatan?->nama,
                'armada_id' => $crew->armada_id,
                'armada_kode' => $crew->armada?->kode ?? 'Rumah/HO',
                'lokasi_default' => $crew->proyekStatus?->nama ?? $crew->armada?->lokasi ?? 'RUMAH',
                'cells' => $cells,
            ];
        }

        return response()->json([
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'dates' => $dates,
            'rows' => $matrixRows,
            'masters' => [
                'crews' => Crew::where('is_active', true)->orderBy('nama')->get(['id', 'pin', 'nama', 'armada_id', 'proyek_status_id']),
                'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))->orderBy('kode')->get(),
                'proyek_status' => $lokasiMaster,
                'lokasi_list' => $lokasiOptions,
                'lokasi_master' => $lokasiMaster->map(fn (ProyekStatus $p) => ['id' => $p->id, 'kode' => $p->kode ?: strtoupper(mb_substr($p->nama, 0, 1)), 'nama' => $p->nama])->values(),
            ],
        ]);
    }

    public function storeRange(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_ids' => ['required', 'array', 'min:1'],
            'crew_ids.*' => ['required', 'exists:crews,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'armada_id' => ['nullable', 'exists:armada,id'],
            'proyek_status_id' => ['nullable', 'exists:proyek_status,id'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'status_kehadiran' => ['required', 'in:hadir,standby,alfa,sakit,izin,cuti,rumah,ho'],
            'menit_terlambat' => ['nullable', 'integer', 'min:0', 'max:50000'],
        ]);

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        if ($start->diffInDays($end) > 61) {
            return response()->json(['message' => 'Rentang tanggal maksimal 62 hari per sekali input.'], 422);
        }

        $armada = ! empty($data['armada_id']) ? Armada::find($data['armada_id']) : null;
        $allowLokasi = in_array($data['status_kehadiran'], ['hadir', 'standby'], true);
        $proyek = $allowLokasi && ! empty($data['proyek_status_id']) ? ProyekStatus::find($data['proyek_status_id']) : null;

        $lokasi = $allowLokasi ? trim((string) ($data['lokasi'] ?? '')) : ($data['status_kehadiran'] === 'ho' ? 'HO' : '');
        if ($allowLokasi) {
            if ($proyek) {
                $lokasi = $proyek->nama;
            } elseif ($lokasi !== '') {
                $matchedProyek = ProyekStatus::where('kategori', 'proyek')->whereRaw('LOWER(nama) = ?', [mb_strtolower($lokasi)])->first();
                if ($matchedProyek) {
                    $proyek = $matchedProyek;
                }
            } elseif ($armada && $armada->lokasi) {
                $lokasi = (string) $armada->lokasi;
                $proyek = ProyekStatus::where('kategori', 'proyek')->whereRaw('LOWER(nama) = ?', [mb_strtolower($lokasi)])->first();
            }
        }

        $user = $request->user();
        $saved = 0;
        $skippedApproved = 0;

        $totalMenitInput = $data['status_kehadiran'] === 'ho'
            ? max(0, (int) ($data['menit_terlambat'] ?? 0))
            : 0;

        foreach ($data['crew_ids'] as $crewId) {
            $terlambatAssigned = false;

            foreach (CarbonPeriod::create($start, $end) as $dt) {
                $tgl = $dt->toDateString();
                $existing = AbsensiHarian::whereDate('tanggal', $tgl)->where('crew_id', $crewId)->first();

                if ($existing && $existing->is_approved && ! $user->isAdmin()) {
                    $skippedApproved++;
                    continue;
                }

                // Catat total menit terlambat SEKALI saja (pada hari pertama yg tersimpan), tidak dikalikan per hari
                $menitTerlambat = 0;
                if ($totalMenitInput > 0 && ! $terlambatAssigned) {
                    $menitTerlambat = $totalMenitInput;
                    $terlambatAssigned = true;
                }

                AbsensiHarian::updateOrCreate(
                    ['tanggal' => $tgl, 'crew_id' => $crewId],
                    [
                        'armada_id' => $data['armada_id'] ?? null,
                        'proyek_status_id' => $proyek?->id ?? ($data['proyek_status_id'] ?? null),
                        'lokasi' => $lokasi !== '' ? $lokasi : null,
                        'status_kehadiran' => $data['status_kehadiran'],
                        'menit_terlambat' => $menitTerlambat,
                        'input_by' => $user->id,
                    ]
                );
                $saved++;
            }

            $this->syncCrewPositionFromLatestAbsensi((int) $crewId);
        }

        if ($saved > 0) {
            PayrollController::recalculateOpenGeneratedPeriodes($data['crew_ids']);
        }

        AuditLog::record('input_absensi_range', 'absensi', 'AbsensiHarian', "{$start->toDateString()}..{$end->toDateString()}", null, [
            'crew_count' => count($data['crew_ids']),
            'saved_cells' => $saved,
            'lokasi' => $lokasi,
            'status' => $data['status_kehadiran'],
        ]);

        $msg = "{$saved} data absensi rentang tanggal berhasil disimpan.";
        if ($skippedApproved > 0) {
            $msg .= " ({$skippedApproved} tanggal dilewati karena sudah di-approve.)";
        }

        return response()->json(['message' => $msg, 'saved' => $saved]);
    }

    private function syncCrewPositionFromLatestAbsensi(int $crewId): void
    {
        $latest = AbsensiHarian::where('crew_id', $crewId)
            ->whereIn('status_kehadiran', ['hadir', 'standby', 'rumah', 'ho'])
            ->orderByDesc('tanggal')
            ->first();

        if (! $latest) {
            return;
        }

        $crew = Crew::find($crewId);
        if (! $crew) {
            return;
        }

        if ($latest->status_kehadiran === 'hadir') {
            $crew->update([
                'armada_id' => $latest->armada_id,
                'proyek_status_id' => $latest->proyek_status_id,
            ]);
        } elseif ($latest->status_kehadiran === 'standby') {
            $crew->update([
                'armada_id' => $latest->armada_id,
                'proyek_status_id' => null,
            ]);
        } elseif ($latest->status_kehadiran === 'rumah') {
            $crew->update([
                'armada_id' => null,
                'proyek_status_id' => $latest->proyek_status_id ?? $crew->proyek_status_id,
            ]);
        } else {
            $crew->update([
                'armada_id' => null,
                'proyek_status_id' => null,
            ]);
        }
    }

    private function cellCode(string $status, ?string $lokasi, array $lokasiCodeMap = []): string
    {
        if ($status !== 'hadir') {
            return match ($status) {
                'standby' => 'STB',
                'alfa' => 'A',
                'sakit' => 'SKT',
                'izin' => 'IZN',
                'cuti' => 'C',
                'mutasi_out' => 'MO',
                'mutasi_in' => 'MI',
                'rumah' => 'R',
                'ho' => 'HO',
                default => 'H',
            };
        }

        if (! $lokasi) {
            return 'H';
        }

        $key = mb_strtolower(trim($lokasi));
        if (isset($lokasiCodeMap[$key])) {
            return $lokasiCodeMap[$key];
        }

        return strtoupper(mb_substr(trim($lokasi), 0, 1));
    }
    public function index(Request $request): JsonResponse
    {
        $tanggal = $request->string('tanggal', now()->toDateString())->toString();
        $armadaId = $request->integer('armada_id');

        $query = AbsensiHarian::with(['crew.jabatan', 'armada', 'proyekStatus', 'inputUser:id,name', 'approvedUser:id,name'])
            ->whereDate('tanggal', $tanggal);

        if ($armadaId > 0) {
            $query->where('armada_id', $armadaId);
        }

        $records = $query->orderBy('armada_id')->orderBy('crew_id')->get();
        $savedCrewIds = $records->pluck('crew_id')->all();

        // Always include active crews that do not yet have a record on this date
        $defaults = [];
        $prevMap = AbsensiHarian::whereDate('tanggal', '<', $tanggal)
            ->whereIn('status_kehadiran', ['hadir', 'standby', 'rumah', 'ho'])
            ->orderByDesc('tanggal')
            ->get()
            ->unique('crew_id')
            ->keyBy('crew_id');

        $crewQuery = Crew::with(['jabatan', 'armada', 'proyekStatus'])
            ->where('is_active', true);

        if (! empty($savedCrewIds)) {
            $crewQuery->whereNotIn('id', $savedCrewIds);
        }
        if ($armadaId === -1) {
            $crewQuery->whereNull('armada_id');
        } elseif ($armadaId > 0) {
            $crewQuery->where('armada_id', $armadaId);
        }

        foreach ($crewQuery->orderBy('armada_id')->orderBy('nama')->get() as $crew) {
            $prev = $prevMap->get($crew->id);
            $defaults[] = [
                'crew_id' => $crew->id,
                'pin' => $crew->pin,
                'nik' => $crew->nik,
                'crew_nama' => $crew->nama,
                'jabatan' => $crew->jabatan?->nama,
                'armada_id' => $prev?->armada_id ?? $crew->armada_id,
                'armada_kode' => $crew->armada?->kode ?? 'Rumah/HO',
                'proyek_status_id' => $prev?->proyek_status_id ?? $crew->proyek_status_id,
                'lokasi' => $prev?->lokasi ?? $crew->proyekStatus?->nama ?? $crew->armada?->lokasi ?? 'Rumah/HO',
                'status_kehadiran' => $prev?->status_kehadiran ?? ($crew->armada_id ? 'hadir' : 'rumah'),
                'is_approved' => false,
                'from_default' => true,
            ];
        }

        $lokasiMaster = ProyekStatus::where('kategori', 'proyek')->orderBy('nama')->get();
        $lokasiCodeMap = $lokasiMaster->mapWithKeys(fn (ProyekStatus $p) => [mb_strtolower(trim($p->nama)) => $p->kode ?: strtoupper(mb_substr($p->nama, 0, 1))])->all();

        $lokasiOptions = $lokasiMaster->pluck('nama')
            ->merge(Armada::whereNotNull('lokasi')->distinct()->pluck('lokasi'))
            ->merge(AbsensiHarian::whereNotNull('lokasi')->distinct()->pluck('lokasi'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $proyekMaster = ProyekStatus::where('kategori', 'proyek')->orderBy('nama')->get();

        return response()->json([
            'tanggal' => $tanggal,
            'records' => $records,
            'defaults' => $defaults,
            'crews' => Crew::where('is_active', true)->orderBy('nama')->get(['id', 'pin', 'nama', 'armada_id', 'proyek_status_id']),
            'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))->orderBy('kode')->get(),
            'proyek_status' => $proyekMaster,
            'lokasi_list' => $proyekMaster->pluck('nama')->values(),
            'lokasi_master' => $proyekMaster->map(fn (ProyekStatus $p) => ['id' => $p->id, 'kode' => $p->kode ?: strtoupper(mb_substr($p->nama, 0, 1)), 'nama' => $p->nama])->values(),
            'mutasi' => MutasiCrew::with(['crew:id,nama', 'dariArmada:id,kode', 'keArmada:id,kode'])->orderByDesc('tanggal_efektif')->limit(30)->get(),
        ]);
    }

    public function storeBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.crew_id' => ['required', 'exists:crews,id'],
            'items.*.armada_id' => ['nullable', 'exists:armada,id'],
            'items.*.proyek_status_id' => ['nullable', 'exists:proyek_status,id'],
            'items.*.lokasi' => ['nullable', 'string', 'max:120'],
            'items.*.status_kehadiran' => ['required', 'in:hadir,standby,alfa,sakit,izin,cuti,rumah,ho'],
            'items.*.menit_terlambat' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        $user = $request->user();
        $saved = 0;

        foreach ($data['items'] as $item) {
            $existing = AbsensiHarian::whereDate('tanggal', $data['tanggal'])
                ->where('crew_id', $item['crew_id'])
                ->first();

            // FR-CRW-04: Approved attendance is locked unless admin
            if ($existing && $existing->is_approved && ! $user->isAdmin()) {
                continue;
            }

            AbsensiHarian::updateOrCreate(
                ['tanggal' => $data['tanggal'], 'crew_id' => $item['crew_id']],
                [
                    'armada_id' => $item['armada_id'] ?? null,
                    'proyek_status_id' => $item['proyek_status_id'] ?? null,
                    'lokasi' => $item['lokasi'] ?? null,
                    'status_kehadiran' => $item['status_kehadiran'],
                    'menit_terlambat' => $item['status_kehadiran'] === 'ho' ? max(0, (int) ($item['menit_terlambat'] ?? 0)) : 0,
                    'input_by' => $user->id,
                ]
            );
            $this->syncCrewPositionFromLatestAbsensi((int) $item['crew_id']);
            $saved++;
        }

        if ($saved > 0) {
            PayrollController::recalculateOpenGeneratedPeriodes(array_column($data['items'], 'crew_id'));
        }

        AuditLog::record('input_absensi', 'absensi', 'AbsensiHarian', $data['tanggal'], null, ['count' => $saved]);

        return response()->json(['message' => "{$saved} data absensi harian tersimpan."]);
    }

    public function accList(Request $request): JsonResponse
    {
        $startDate = trim($request->string('start_date', '')->toString());
        $endDate = trim($request->string('end_date', '')->toString());
        $armadaId = $request->integer('armada_id');
        $status = $request->string('status', 'pending')->toString(); // pending, approved, all

        $baseQuery = AbsensiHarian::with(['crew.jabatan', 'armada', 'proyekStatus', 'inputUser:id,name', 'approvedUser:id,name']);

        if ($startDate !== '' && $endDate !== '') {
            $baseQuery->whereBetween('tanggal', [$startDate, $endDate]);
        } elseif ($startDate !== '') {
            $baseQuery->whereDate('tanggal', '>=', $startDate);
        } elseif ($endDate !== '') {
            $baseQuery->whereDate('tanggal', '<=', $endDate);
        }

        if ($armadaId === -1) {
            $baseQuery->where(function ($q) {
                $q->whereNull('armada_id')->orWhere('status_kehadiran', 'ho');
            });
        } elseif ($armadaId > 0) {
            $baseQuery->where('armada_id', $armadaId);
        }

        $pendingCount = (clone $baseQuery)->where('is_approved', false)->count();
        $approvedCount = (clone $baseQuery)->where('is_approved', true)->count();

        $listQuery = clone $baseQuery;
        if ($status === 'pending') {
            $listQuery->where('is_approved', false);
        } elseif ($status === 'approved') {
            $listQuery->where('is_approved', true);
        }

        $records = $listQuery->orderByDesc('tanggal')->orderBy('armada_id')->orderBy('crew_id')->get();

        return response()->json([
            'records' => $records,
            'counts' => [
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'all' => $pendingCount + $approvedCount,
            ],
            'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))->orderBy('kode')->get(),
        ]);
    }

    public function approveArmada(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'exists:absensi_harian,id'],
            'tanggal' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'armada_id' => ['nullable', 'integer'],
            'approve_all' => ['nullable', 'boolean'],
        ]);

        $query = AbsensiHarian::where('is_approved', false);

        if (! empty($data['ids'])) {
            $query->whereIn('id', $data['ids']);
        } elseif (! empty($data['tanggal'])) {
            $query->whereDate('tanggal', $data['tanggal']);
        } elseif (! empty($data['start_date']) || ! empty($data['end_date']) || ! empty($data['approve_all'])) {
            if (! empty($data['start_date']) && ! empty($data['end_date'])) {
                $query->whereBetween('tanggal', [$data['start_date'], $data['end_date']]);
            } elseif (! empty($data['start_date'])) {
                $query->whereDate('tanggal', '>=', $data['start_date']);
            } elseif (! empty($data['end_date'])) {
                $query->whereDate('tanggal', '<=', $data['end_date']);
            }
        } else {
            return response()->json(['message' => 'Pilih data atau rentang tanggal yang akan di-approve.'], 422);
        }

        if (isset($data['armada_id']) && (int) $data['armada_id'] === -1) {
            $query->where(function ($q) {
                $q->whereNull('armada_id')->orWhere('status_kehadiran', 'ho');
            });
        } elseif (! empty($data['armada_id']) && (int) $data['armada_id'] > 0) {
            $query->where('armada_id', (int) $data['armada_id']);
        }

        $affectedCrewIds = (clone $query)->pluck('crew_id')->unique()->values()->all();

        $count = $query->update([
            'is_approved' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if ($count > 0 && ! empty($affectedCrewIds)) {
            PayrollController::recalculateOpenGeneratedPeriodes($affectedCrewIds);
        }

        AuditLog::record('approve_absensi', 'absensi', 'AbsensiHarian', $data['tanggal'] ?? 'batch', null, [
            'ids_count' => count($data['ids'] ?? []),
            'armada_id' => $data['armada_id'] ?? 'all',
            'approved_rows' => $count,
        ]);

        return response()->json(['message' => "{$count} data absensi berhasil di-approve dan dikunci."]);
    }

    public function rejectAbsensi(Request $request, AbsensiHarian $absensi): JsonResponse
    {
        if ($absensi->is_approved && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Data yang sudah di-approve hanya dapat dibuka kuncinya oleh Admin.'], 403);
        }

        if ($absensi->is_approved) {
            // Admin unlock
            $absensi->update([
                'is_approved' => false,
                'approved_by' => null,
                'approved_at' => null,
            ]);
            AuditLog::record('unlock_absensi', 'absensi', 'AbsensiHarian', (string) $absensi->id);
            PayrollController::recalculateOpenGeneratedPeriodes([(int) $absensi->crew_id]);

            return response()->json(['message' => 'Kunci approval dibuka kembali (status: Menunggu Acc).']);
        }

        $id = (string) $absensi->id;
        $absensi->delete();
        AuditLog::record('reject_absensi', 'absensi', 'AbsensiHarian', $id);

        return response()->json(['message' => 'Data absensi ditolak dan dikembalikan untuk diinput ulang.']);
    }

    public function deleteList(Request $request): JsonResponse
    {
        $startDate = $request->string('start_date', now()->subDays(7)->toDateString())->toString();
        $endDate = $request->string('end_date', now()->addDays(7)->toDateString())->toString();
        $armadaId = $request->integer('armada_id');
        $status = $request->string('status', 'all')->toString(); // all, pending, approved
        $search = trim($request->string('search', '')->toString());

        $baseQuery = AbsensiHarian::with(['crew.jabatan', 'armada', 'proyekStatus', 'inputUser:id,name', 'approvedUser:id,name'])
            ->whereBetween('tanggal', [$startDate, $endDate]);

        if ($armadaId === -1) {
            $baseQuery->where(function ($q) {
                $q->whereNull('armada_id')->orWhere('status_kehadiran', 'ho');
            });
        } elseif ($armadaId > 0) {
            $baseQuery->where('armada_id', $armadaId);
        }

        if ($search !== '') {
            $baseQuery->whereHas('crew', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('pin', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $pendingCount = (clone $baseQuery)->where('is_approved', false)->count();
        $approvedCount = (clone $baseQuery)->where('is_approved', true)->count();

        $listQuery = clone $baseQuery;
        if ($status === 'pending') {
            $listQuery->where('is_approved', false);
        } elseif ($status === 'approved') {
            $listQuery->where('is_approved', true);
        }

        $records = $listQuery->orderByDesc('tanggal')->orderBy('armada_id')->orderBy('crew_id')->get();

        return response()->json([
            'records' => $records,
            'counts' => [
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'all' => $pendingCount + $approvedCount,
            ],
            'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))->orderBy('kode')->get(),
        ]);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'exists:absensi_harian,id'],
            'delete_all_filtered' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'armada_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:all,pending,approved'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = AbsensiHarian::query();

        if (! empty($data['ids'])) {
            $query->whereIn('id', $data['ids']);
        } elseif (! empty($data['delete_all_filtered']) && ! empty($data['start_date']) && ! empty($data['end_date'])) {
            $query->whereBetween('tanggal', [$data['start_date'], $data['end_date']]);

            $armadaId = (int) ($data['armada_id'] ?? 0);
            if ($armadaId === -1) {
                $query->where(function ($q) {
                    $q->whereNull('armada_id')->orWhere('status_kehadiran', 'ho');
                });
            } elseif ($armadaId > 0) {
                $query->where('armada_id', $armadaId);
            }

            $status = $data['status'] ?? 'all';
            if ($status === 'pending') {
                $query->where('is_approved', false);
            } elseif ($status === 'approved') {
                $query->where('is_approved', true);
            }

            $search = trim((string) ($data['search'] ?? ''));
            if ($search !== '') {
                $query->whereHas('crew', function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('pin', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            }
        } else {
            return response()->json(['message' => 'Pilih data absensi yang akan dihapus.'], 422);
        }

        $affectedCrewIds = (clone $query)->pluck('crew_id')->unique()->values()->all();
        $deletedCount = (clone $query)->count();

        if ($deletedCount === 0) {
            return response()->json(['message' => 'Tidak ada data absensi yang cocok untuk dihapus.'], 422);
        }

        $query->delete();

        foreach ($affectedCrewIds as $crewId) {
            $this->syncCrewPositionFromLatestAbsensi((int) $crewId);
        }

        if (! empty($affectedCrewIds)) {
            PayrollController::recalculateOpenGeneratedPeriodes($affectedCrewIds);
        }

        AuditLog::record('delete_absensi', 'absensi', 'AbsensiHarian', 'bulk', null, [
            'deleted_rows' => $deletedCount,
            'affected_crews' => count($affectedCrewIds),
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'armada_id' => $data['armada_id'] ?? null,
            'status' => $data['status'] ?? null,
        ]);

        return response()->json([
            'message' => "{$deletedCount} data absensi berhasil dihapus. Periode cut off yang masih terbuka otomatis dihitung ulang.",
            'deleted' => $deletedCount,
        ]);
    }

    public function storeMutasi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'ke_armada_id' => ['nullable', 'exists:armada,id'],
            'proyek_status_id' => ['nullable', 'exists:proyek_status,id'],
            'tanggal_efektif' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $crew = Crew::findOrFail($data['crew_id']);
        $dariArmadaId = $crew->armada_id;

        $mutasi = MutasiCrew::create([
            'crew_id' => $crew->id,
            'dari_armada_id' => $dariArmadaId,
            'ke_armada_id' => $data['ke_armada_id'] ?? null,
            'proyek_status_id' => $data['proyek_status_id'] ?? $crew->proyek_status_id,
            'tanggal_efektif' => $data['tanggal_efektif'],
            'keterangan' => $data['keterangan'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $crew->update([
            'armada_id' => $data['ke_armada_id'] ?? null,
            'proyek_status_id' => $data['ke_armada_id'] ? ($data['proyek_status_id'] ?? $crew->proyek_status_id) : null,
        ]);

        AuditLog::record('mutasi_crew', 'absensi', 'Crew', (string) $crew->id, ['armada_id' => $dariArmadaId], ['armada_id' => $data['ke_armada_id']]);

        return response()->json(['message' => 'Mutasi crew berhasil dicatat.', 'mutasi' => $mutasi], 201);
    }
}
