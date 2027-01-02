<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Armada;
use App\Models\ArmadaLokasiHistory;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\Crew;
use App\Models\CutiDiuangkan;
use App\Models\DokumenArmada;
use App\Models\Jabatan;
use App\Models\JenisAset;
use App\Models\Kasbon;
use App\Models\Lokasi;
use App\Models\MutasiCrew;
use App\Models\ProyekStatus;
use App\Models\ResignSettlement;
use App\Models\SlipGaji;
use App\Models\StandarDokumen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CrewController extends Controller
{
    private static function parseSalaryRaiseMeta(Crew $c): array
    {
        $raw = (string) ($c->approval_note ?? '');
        if ($raw !== '' && str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ($decoded['type'] ?? null) === 'naik_gaji') {
                return [
                    'is_salary_raise' => true,
                    'old_gaji_pokok' => isset($decoded['old']) ? (float) $decoded['old'] : $c->gaji_pokok,
                    'pending_gaji_pokok' => isset($decoded['new']) ? (float) $decoded['new'] : null,
                    'display_note' => trim((string) ($decoded['note'] ?? '')) ?: null,
                ];
            }
        }

        return [
            'is_salary_raise' => in_array($c->approval_status, ['naik_gaji', 'naik_gaji_acc'], true),
            'old_gaji_pokok' => $c->gaji_pokok,
            'pending_gaji_pokok' => null,
            'display_note' => $raw !== '' ? $raw : null,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewSensitive = $user->hasPagePermission('slip_gaji', 'view');
        $canApproveCrew = $user->isAdmin() || $user->hasPagePermission('acc_crew', 'approve');

        $crews = Crew::with(['jabatan', 'armada', 'proyekStatus', 'submittedUser:id,name', 'approvedUser:id,name'])
            ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC")
            ->get()
            ->map(function (Crew $c) use ($canViewSensitive) {
                $approvalStatus = $c->approval_status ?: 'approved';
                $row = [
                    'id' => $c->id,
                    'nik' => $c->nik,
                    'pin' => $c->pin,
                    'nama' => $c->nama,
                    'jabatan_id' => $c->jabatan_id,
                    'jabatan' => $c->jabatan?->nama,
                    'nama_bank' => $c->nama_bank,
                    'no_rekening' => $c->no_rekening,
                    'nama_pemilik_rekening' => $c->nama_pemilik_rekening,
                    'armada_id' => $c->armada_id,
                    'armada_kode' => $c->armada?->kode,
                    'proyek_status_id' => $c->proyek_status_id,
                    'proyek_nama' => $c->proyekStatus?->nama,
                    'tgl_hired' => $c->tgl_hired?->toDateString(),
                    'tgl_resign' => $c->tgl_resign?->toDateString(),
                    'catatan_resign' => $c->catatan_resign,
                    'tempat_lahir' => $c->tempat_lahir,
                    'tgl_lahir' => $c->tgl_lahir?->toDateString(),
                    'alamat' => $c->alamat,
                    'no_hp' => $c->no_hp,
                    'agama' => $c->agama,
                    'pendidikan_terakhir' => $c->pendidikan_terakhir,
                    'status_pernikahan' => $c->status_pernikahan,
                    'nama_pasangan' => $c->nama_pasangan,
                    'anak_1' => $c->anak_1,
                    'anak_2' => $c->anak_2,
                    'anak_3' => $c->anak_3,
                    'anak_4' => $c->anak_4,
                    'anak_5' => $c->anak_5,
                    'jenis_kelamin' => $c->jenis_kelamin,
                    'status_pajak' => $c->status_pajak,
                    'kontak_emergency' => $c->kontak_emergency,
                    'nama_kontak_emergency' => $c->nama_kontak_emergency,
                    'hubungan_emergency' => $c->hubungan_emergency,
                    'no_bpjs_tk' => $c->no_bpjs_tk,
                    'no_bpjs_kes' => $c->no_bpjs_kes,
                    'kode_bpjs_tk' => $c->kode_bpjs_tk,
                    'jatah_cuti_tipe' => (int) ($c->jatah_cuti_tipe ?? 6),
                    'cuti_quota' => $c->leaveQuotaForDate(),
                    'is_active' => $c->is_active,
                    'approval_status' => $approvalStatus,
                    'approval_note' => self::parseSalaryRaiseMeta($c)['display_note'],
                    'submitted_by_name' => $c->submittedUser?->name,
                    'approved_by_name' => $c->approvedUser?->name,
                    'approved_at' => $c->approved_at?->toDateTimeString(),
                    'is_locked' => $approvalStatus === 'approved',
                ];

                if ($canViewSensitive) {
                    $meta = self::parseSalaryRaiseMeta($c);
                    $row['gaji_pokok'] = $c->gaji_pokok;
                    $row['pending_gaji_pokok'] = $meta['pending_gaji_pokok'];
                    $row['pph'] = (float) ($c->pph ?? 0);
                }

                return $row;
            });

        $proyekMaster = ProyekStatus::where('kategori', 'proyek')->orderBy('nama')->get();

        return response()->json([
            'crews' => $crews,
            'can_view_sensitive' => $canViewSensitive,
            'can_approve_crew' => $canApproveCrew,
            'masters' => [
                'jabatan' => Jabatan::orderBy('nama')->get(),
                'armada' => Armada::with(['jenisAset', 'lokasiHistory'])->orderBy('kode')->get(),
                'jenis_aset' => JenisAset::orderBy('kode')->get(),
                'proyek_status' => $proyekMaster,
                'lokasi' => $proyekMaster,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat menambah data crew secara langsung. Input data crew dilakukan oleh Pegawai.',
            ], 403);
        }

        $data = $request->validate([
            'nik' => ['required', 'string', 'max:40', Rule::unique('crews', 'nik')->where(fn ($q) => $q->whereNull('tgl_resign'))],
            'pin' => ['required', 'string', 'max:20', 'unique:crews,pin'],
            'nama' => ['required', 'string', 'max:120'],
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'nama_bank' => ['required', 'string', 'max:80'],
            'no_rekening' => ['required', 'string', 'max:60'],
            'nama_pemilik_rekening' => ['required', 'string', 'max:120'],
            'tgl_hired' => ['nullable', 'date'],
            'gaji_pokok' => ['nullable', 'numeric', 'min:0'],
            'pph' => ['nullable', 'numeric', 'min:0'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tgl_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'agama' => ['nullable', 'string', 'max:30'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:50'],
            'status_pernikahan' => ['nullable', 'string', 'max:30'],
            'nama_pasangan' => ['nullable', 'string', 'max:120'],
            'anak_1' => ['nullable', 'string', 'max:120'],
            'anak_2' => ['nullable', 'string', 'max:120'],
            'anak_3' => ['nullable', 'string', 'max:120'],
            'anak_4' => ['nullable', 'string', 'max:120'],
            'anak_5' => ['nullable', 'string', 'max:120'],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'status_pajak' => ['nullable', 'string', 'max:20'],
            'kontak_emergency' => ['nullable', 'string', 'max:30'],
            'nama_kontak_emergency' => ['nullable', 'string', 'max:120'],
            'hubungan_emergency' => ['nullable', 'string', 'max:60'],
            'no_bpjs_tk' => ['nullable', 'string', 'max:50'],
            'no_bpjs_kes' => ['nullable', 'string', 'max:50'],
            'kode_bpjs_tk' => ['nullable', 'string', 'max:50'],
        ], [
            'nik.unique' => 'NIK sudah terdaftar pada crew yang masih aktif / belum resign.',
            'pin.unique' => 'PIN sudah digunakan oleh crew lain.',
        ]);

        $tglHired = $data['tgl_hired'] ?? now()->toDateString();
        $pin = trim((string) $data['pin']);

        $crew = new Crew([
            'nik' => trim($data['nik']),
            'pin' => $pin,
            'nama' => trim($data['nama']),
            'jabatan_id' => $data['jabatan_id'],
            'nama_bank' => trim($data['nama_bank']),
            'no_rekening' => trim($data['no_rekening']),
            'nama_pemilik_rekening' => trim($data['nama_pemilik_rekening']),
            'tgl_hired' => $tglHired,
            'tempat_lahir' => isset($data['tempat_lahir']) ? trim((string) $data['tempat_lahir']) ?: null : null,
            'tgl_lahir' => $data['tgl_lahir'] ?? null,
            'alamat' => isset($data['alamat']) ? trim((string) $data['alamat']) ?: null : null,
            'no_hp' => isset($data['no_hp']) ? trim((string) $data['no_hp']) ?: null : null,
            'agama' => isset($data['agama']) ? trim((string) $data['agama']) ?: null : null,
            'pendidikan_terakhir' => isset($data['pendidikan_terakhir']) ? trim((string) $data['pendidikan_terakhir']) ?: null : null,
            'status_pernikahan' => isset($data['status_pernikahan']) ? trim((string) $data['status_pernikahan']) ?: null : null,
            'nama_pasangan' => isset($data['nama_pasangan']) ? trim((string) $data['nama_pasangan']) ?: null : null,
            'anak_1' => isset($data['anak_1']) ? trim((string) $data['anak_1']) ?: null : null,
            'anak_2' => isset($data['anak_2']) ? trim((string) $data['anak_2']) ?: null : null,
            'anak_3' => isset($data['anak_3']) ? trim((string) $data['anak_3']) ?: null : null,
            'anak_4' => isset($data['anak_4']) ? trim((string) $data['anak_4']) ?: null : null,
            'anak_5' => isset($data['anak_5']) ? trim((string) $data['anak_5']) ?: null : null,
            'jenis_kelamin' => isset($data['jenis_kelamin']) ? trim((string) $data['jenis_kelamin']) ?: null : null,
            'status_pajak' => isset($data['status_pajak']) ? trim((string) $data['status_pajak']) ?: null : null,
            'kontak_emergency' => isset($data['kontak_emergency']) ? trim((string) $data['kontak_emergency']) ?: null : null,
            'nama_kontak_emergency' => isset($data['nama_kontak_emergency']) ? trim((string) $data['nama_kontak_emergency']) ?: null : null,
            'hubungan_emergency' => isset($data['hubungan_emergency']) ? trim((string) $data['hubungan_emergency']) ?: null : null,
            'no_bpjs_tk' => isset($data['no_bpjs_tk']) ? trim((string) $data['no_bpjs_tk']) ?: null : null,
            'no_bpjs_kes' => isset($data['no_bpjs_kes']) ? trim((string) $data['no_bpjs_kes']) ?: null : null,
            'kode_bpjs_tk' => isset($data['kode_bpjs_tk']) ? trim((string) $data['kode_bpjs_tk']) ?: null : null,
            'pph' => ($request->user()->hasPagePermission('slip_gaji', 'view') && isset($data['pph'])) ? (float) $data['pph'] : 0,
            'is_active' => false,
            'approval_status' => 'pending',
            'approval_note' => null,
            'submitted_by' => $request->user()?->id,
        ]);
        if (isset($data['gaji_pokok']) && $request->user()->hasPagePermission('slip_gaji', 'view')) {
            $crew->setGajiPokokValue($data['gaji_pokok']);
        }
        $crew->save();

        AuditLog::record('create_crew', 'crew', 'Crew', (string) $crew->id, null, [
            'nik' => $crew->nik,
            'nama' => $crew->nama,
            'approval_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Pengajuan crew baru berhasil disimpan (Menunggu ACC di menu Acc Crew).',
            'id' => $crew->id,
        ], 201);
    }

    public function import(Request $request): JsonResponse
    {
        if ($request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat mengimpor data crew secara langsung. Import data crew dilakukan oleh Pegawai.',
            ], 403);
        }

        $payload = $request->validate([
            'update_existing' => ['sometimes', 'boolean'],
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*.pin' => ['nullable', 'string', 'max:20'],
            'rows.*.nik' => ['nullable', 'string', 'max:40'],
            'rows.*.nama' => ['nullable', 'string', 'max:120'],
            'rows.*.jabatan' => ['nullable', 'string', 'max:100'],
            'rows.*.tgl_hired' => ['nullable', 'string', 'max:30'],
            'rows.*.nama_bank' => ['nullable', 'string', 'max:80'],
            'rows.*.no_rekening' => ['nullable', 'string', 'max:60'],
            'rows.*.nama_pemilik_rekening' => ['nullable', 'string', 'max:120'],
            'rows.*.gaji_pokok' => ['nullable', 'numeric', 'min:0'],
            'rows.*.pph' => ['nullable', 'numeric', 'min:0'],
            'rows.*.tempat_lahir' => ['nullable', 'string', 'max:100'],
            'rows.*.tgl_lahir' => ['nullable', 'string', 'max:30'],
            'rows.*.alamat' => ['nullable', 'string', 'max:500'],
            'rows.*.no_hp' => ['nullable', 'string', 'max:30'],
            'rows.*.agama' => ['nullable', 'string', 'max:30'],
            'rows.*.pendidikan_terakhir' => ['nullable', 'string', 'max:50'],
            'rows.*.status_pernikahan' => ['nullable', 'string', 'max:30'],
            'rows.*.nama_pasangan' => ['nullable', 'string', 'max:120'],
            'rows.*.anak_1' => ['nullable', 'string', 'max:120'],
            'rows.*.anak_2' => ['nullable', 'string', 'max:120'],
            'rows.*.anak_3' => ['nullable', 'string', 'max:120'],
            'rows.*.anak_4' => ['nullable', 'string', 'max:120'],
            'rows.*.anak_5' => ['nullable', 'string', 'max:120'],
            'rows.*.jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'rows.*.status_pajak' => ['nullable', 'string', 'max:20'],
            'rows.*.kontak_emergency' => ['nullable', 'string', 'max:30'],
            'rows.*.nama_kontak_emergency' => ['nullable', 'string', 'max:120'],
            'rows.*.hubungan_emergency' => ['nullable', 'string', 'max:60'],
            'rows.*.no_bpjs_tk' => ['nullable', 'string', 'max:50'],
            'rows.*.no_bpjs_kes' => ['nullable', 'string', 'max:50'],
            'rows.*.kode_bpjs_tk' => ['nullable', 'string', 'max:50'],
            'rows.*.row_number' => ['nullable', 'integer'],
        ]);

        $updateExisting = (bool) ($payload['update_existing'] ?? false);
        $canEdit = $request->user()->hasPagePermission('master_crew', 'edit');
        $canViewSensitive = $request->user()->hasPagePermission('slip_gaji', 'view');

        // Cache jabatan case-insensitively
        $jabatanMap = [];
        foreach (Jabatan::all() as $j) {
            $jabatanMap[mb_strtolower(trim($j->nama))] = $j->id;
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($payload['rows'] as $idx => $r) {
            $rowNum = $r['row_number'] ?? ($idx + 2);
            $pin = trim((string) ($r['pin'] ?? ''));
            $nik = trim((string) ($r['nik'] ?? ''));
            $nama = trim((string) ($r['nama'] ?? ''));
            $jabatanNama = trim((string) ($r['jabatan'] ?? ''));
            $namaBank = trim((string) ($r['nama_bank'] ?? ''));
            $noRek = trim((string) ($r['no_rekening'] ?? ''));
            $pemilikRek = trim((string) ($r['nama_pemilik_rekening'] ?? ''));
            $rawTgl = trim((string) ($r['tgl_hired'] ?? ''));

            if ($pin === '' || $nik === '' || $nama === '') {
                $skipped++;
                $errors[] = "Baris {$rowNum}: PIN, NIK, dan Nama Karyawan wajib diisi.";
                continue;
            }

            if ($jabatanNama === '') {
                $skipped++;
                $errors[] = "Baris {$rowNum} ({$nama}): Jabatan wajib diisi.";
                continue;
            }

            $tglHired = null;
            if ($rawTgl !== '') {
                try {
                    $tglHired = Carbon::parse($rawTgl)->toDateString();
                } catch (\Throwable) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum} ({$nama}): Format Tanggal Join tidak valid ({$rawTgl}).";
                    continue;
                }
            } else {
                $tglHired = now()->toDateString();
            }

            // Resolve or create Jabatan
            $jabKey = mb_strtolower($jabatanNama);
            if (! isset($jabatanMap[$jabKey])) {
                $newJab = Jabatan::create(['nama' => $jabatanNama]);
                $jabatanMap[$jabKey] = $newJab->id;
            }
            $jabatanId = $jabatanMap[$jabKey];

            $existingByNik = Crew::where('nik', $nik)->whereNull('tgl_resign')->first();
            $existingByPin = Crew::where('pin', $pin)->first();

            if ($existingByNik && $existingByPin && $existingByNik->id !== $existingByPin->id) {
                $skipped++;
                $errors[] = "Baris {$rowNum} ({$nama}): Konflik data — NIK {$nik} dan PIN {$pin} terdaftar pada crew yang berbeda.";
                continue;
            }

            $existing = $existingByNik ?? $existingByPin;

            $tglLahir = null;
            $rawTglLahir = trim((string) ($r['tgl_lahir'] ?? ''));
            if ($rawTglLahir !== '') {
                try {
                    $tglLahir = Carbon::parse($rawTglLahir)->toDateString();
                } catch (\Throwable) {
                    $tglLahir = null;
                }
            }

            $biodataFields = [
                'tempat_lahir' => trim((string) ($r['tempat_lahir'] ?? '')) ?: null,
                'tgl_lahir' => $tglLahir,
                'alamat' => trim((string) ($r['alamat'] ?? '')) ?: null,
                'no_hp' => trim((string) ($r['no_hp'] ?? '')) ?: null,
                'agama' => trim((string) ($r['agama'] ?? '')) ?: null,
                'pendidikan_terakhir' => trim((string) ($r['pendidikan_terakhir'] ?? '')) ?: null,
                'status_pernikahan' => trim((string) ($r['status_pernikahan'] ?? '')) ?: null,
                'nama_pasangan' => trim((string) ($r['nama_pasangan'] ?? '')) ?: null,
                'anak_1' => trim((string) ($r['anak_1'] ?? '')) ?: null,
                'anak_2' => trim((string) ($r['anak_2'] ?? '')) ?: null,
                'anak_3' => trim((string) ($r['anak_3'] ?? '')) ?: null,
                'anak_4' => trim((string) ($r['anak_4'] ?? '')) ?: null,
                'anak_5' => trim((string) ($r['anak_5'] ?? '')) ?: null,
                'jenis_kelamin' => trim((string) ($r['jenis_kelamin'] ?? '')) ?: null,
                'status_pajak' => trim((string) ($r['status_pajak'] ?? '')) ?: null,
                'kontak_emergency' => trim((string) ($r['kontak_emergency'] ?? '')) ?: null,
                'nama_kontak_emergency' => trim((string) ($r['nama_kontak_emergency'] ?? '')) ?: null,
                'hubungan_emergency' => trim((string) ($r['hubungan_emergency'] ?? '')) ?: null,
                'no_bpjs_tk' => trim((string) ($r['no_bpjs_tk'] ?? '')) ?: null,
                'no_bpjs_kes' => trim((string) ($r['no_bpjs_kes'] ?? '')) ?: null,
                'kode_bpjs_tk' => trim((string) ($r['kode_bpjs_tk'] ?? '')) ?: null,
            ];

            if ($existing) {
                if (! $updateExisting || ! $canEdit) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum} ({$nama}): NIK {$nik} / PIN {$pin} sudah terdaftar (dilewati).";
                    continue;
                }

                $updatePayload = [
                    'nik' => $nik,
                    'pin' => $pin,
                    'nama' => $nama,
                    'jabatan_id' => $jabatanId,
                    'nama_bank' => $namaBank !== '' ? $namaBank : ($existing->nama_bank ?: '-'),
                    'no_rekening' => $noRek !== '' ? $noRek : ($existing->no_rekening ?: '-'),
                    'nama_pemilik_rekening' => $pemilikRek !== '' ? $pemilikRek : ($existing->nama_pemilik_rekening ?: $nama),
                    'tgl_hired' => $tglHired,
                ];
                foreach ($biodataFields as $bk => $bv) {
                    if ($bv !== null) {
                        $updatePayload[$bk] = $bv;
                    }
                }
                $existing->fill($updatePayload);
                if ($canViewSensitive) {
                    if (array_key_exists('gaji_pokok', $r) && $r['gaji_pokok'] !== null && $r['gaji_pokok'] !== '') {
                        $existing->setGajiPokokValue((float) $r['gaji_pokok']);
                    }
                    if (array_key_exists('pph', $r) && $r['pph'] !== null && $r['pph'] !== '') {
                        $existing->pph = (float) $r['pph'];
                    }
                }
                $existing->save();
                $updated++;
                continue;
            }

            $crew = new Crew(array_merge([
                'nik' => $nik,
                'pin' => $pin,
                'nama' => $nama,
                'jabatan_id' => $jabatanId,
                'nama_bank' => $namaBank !== '' ? $namaBank : '-',
                'no_rekening' => $noRek !== '' ? $noRek : '-',
                'nama_pemilik_rekening' => $pemilikRek !== '' ? $pemilikRek : $nama,
                'tgl_hired' => $tglHired,
                'pph' => ($canViewSensitive && isset($r['pph']) && $r['pph'] !== '') ? (float) $r['pph'] : 0,
                'is_active' => false,
                'approval_status' => 'pending',
                'approval_note' => null,
                'submitted_by' => $request->user()?->id,
            ], $biodataFields));
            if ($canViewSensitive && isset($r['gaji_pokok']) && $r['gaji_pokok'] !== '') {
                $crew->setGajiPokokValue((float) $r['gaji_pokok']);
            }
            $crew->save();
            $inserted++;
        }

        AuditLog::record('import_crew', 'crew', 'Crew', null, null, [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
        ]);
        if ($inserted > 0 || $updated > 0) {
            PayrollController::recalculateOpenGeneratedPeriodes();
        }

        return response()->json([
            'message' => "Import selesai: {$inserted} ditambahkan, {$updated} diperbarui, {$skipped} dilewati.",
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
        ]);
    }

    public function update(Request $request, Crew $crew): JsonResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat mengedit data crew secara langsung. Klik Revisi di menu Acc Crew agar Pegawai melakukan perbaikan.',
            ], 403);
        }

        $currentStatus = $crew->approval_status ?: 'approved';
        if ($currentStatus !== 'revision') {
            return response()->json([
                'message' => $currentStatus === 'pending'
                    ? 'Pengajuan crew sedang menunggu ACC dan tidak dapat diubah sebelum ada permintaan revisi.'
                    : 'Data crew ini sudah di-ACC dan terkunci. Edit hanya tersedia jika Admin memilih Perlu Revisi.',
            ], 403);
        }

        $data = $request->validate([
            'nik' => ['required', 'string', 'max:40', Rule::unique('crews', 'nik')->where(fn ($q) => $q->whereNull('tgl_resign'))->ignore($crew->id)],
            'pin' => ['required', 'string', 'max:20', Rule::unique('crews', 'pin')->ignore($crew->id)],
            'nama' => ['required', 'string', 'max:120'],
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'nama_bank' => ['required', 'string', 'max:80'],
            'no_rekening' => ['required', 'string', 'max:60'],
            'nama_pemilik_rekening' => ['required', 'string', 'max:120'],
            'tgl_hired' => ['nullable', 'date'],
            'gaji_pokok' => ['nullable', 'numeric', 'min:0'],
            'pph' => ['nullable', 'numeric', 'min:0'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tgl_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'agama' => ['nullable', 'string', 'max:30'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:50'],
            'status_pernikahan' => ['nullable', 'string', 'max:30'],
            'nama_pasangan' => ['nullable', 'string', 'max:120'],
            'anak_1' => ['nullable', 'string', 'max:120'],
            'anak_2' => ['nullable', 'string', 'max:120'],
            'anak_3' => ['nullable', 'string', 'max:120'],
            'anak_4' => ['nullable', 'string', 'max:120'],
            'anak_5' => ['nullable', 'string', 'max:120'],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'status_pajak' => ['nullable', 'string', 'max:20'],
            'kontak_emergency' => ['nullable', 'string', 'max:30'],
            'nama_kontak_emergency' => ['nullable', 'string', 'max:120'],
            'hubungan_emergency' => ['nullable', 'string', 'max:60'],
            'no_bpjs_tk' => ['nullable', 'string', 'max:50'],
            'no_bpjs_kes' => ['nullable', 'string', 'max:50'],
            'kode_bpjs_tk' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nik.unique' => 'NIK sudah terdaftar pada crew yang masih aktif / belum resign.',
            'pin.unique' => 'PIN sudah digunakan oleh crew lain.',
        ]);

        $old = $crew->only(['nik', 'pin', 'nama', 'jabatan_id', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening', 'tgl_hired']);

        $pinValue = trim((string) $data['pin']);

        $crew->fill([
            'nik' => trim($data['nik']),
            'pin' => $pinValue,
            'nama' => trim($data['nama']),
            'jabatan_id' => $data['jabatan_id'],
            'nama_bank' => trim($data['nama_bank']),
            'no_rekening' => trim($data['no_rekening']),
            'nama_pemilik_rekening' => trim($data['nama_pemilik_rekening']),
            'tgl_hired' => $data['tgl_hired'] ?? $crew->tgl_hired,
            'tempat_lahir' => array_key_exists('tempat_lahir', $data) ? (trim((string) $data['tempat_lahir']) ?: null) : $crew->tempat_lahir,
            'tgl_lahir' => array_key_exists('tgl_lahir', $data) ? ($data['tgl_lahir'] ?: null) : $crew->tgl_lahir,
            'alamat' => array_key_exists('alamat', $data) ? (trim((string) $data['alamat']) ?: null) : $crew->alamat,
            'no_hp' => array_key_exists('no_hp', $data) ? (trim((string) $data['no_hp']) ?: null) : $crew->no_hp,
            'agama' => array_key_exists('agama', $data) ? (trim((string) $data['agama']) ?: null) : $crew->agama,
            'pendidikan_terakhir' => array_key_exists('pendidikan_terakhir', $data) ? (trim((string) $data['pendidikan_terakhir']) ?: null) : $crew->pendidikan_terakhir,
            'status_pernikahan' => array_key_exists('status_pernikahan', $data) ? (trim((string) $data['status_pernikahan']) ?: null) : $crew->status_pernikahan,
            'nama_pasangan' => array_key_exists('nama_pasangan', $data) ? (trim((string) $data['nama_pasangan']) ?: null) : $crew->nama_pasangan,
            'anak_1' => array_key_exists('anak_1', $data) ? (trim((string) $data['anak_1']) ?: null) : $crew->anak_1,
            'anak_2' => array_key_exists('anak_2', $data) ? (trim((string) $data['anak_2']) ?: null) : $crew->anak_2,
            'anak_3' => array_key_exists('anak_3', $data) ? (trim((string) $data['anak_3']) ?: null) : $crew->anak_3,
            'anak_4' => array_key_exists('anak_4', $data) ? (trim((string) $data['anak_4']) ?: null) : $crew->anak_4,
            'anak_5' => array_key_exists('anak_5', $data) ? (trim((string) $data['anak_5']) ?: null) : $crew->anak_5,
            'jenis_kelamin' => array_key_exists('jenis_kelamin', $data) ? (trim((string) $data['jenis_kelamin']) ?: null) : $crew->jenis_kelamin,
            'status_pajak' => array_key_exists('status_pajak', $data) ? (trim((string) $data['status_pajak']) ?: null) : $crew->status_pajak,
            'kontak_emergency' => array_key_exists('kontak_emergency', $data) ? (trim((string) $data['kontak_emergency']) ?: null) : $crew->kontak_emergency,
            'nama_kontak_emergency' => array_key_exists('nama_kontak_emergency', $data) ? (trim((string) $data['nama_kontak_emergency']) ?: null) : $crew->nama_kontak_emergency,
            'hubungan_emergency' => array_key_exists('hubungan_emergency', $data) ? (trim((string) $data['hubungan_emergency']) ?: null) : $crew->hubungan_emergency,
            'no_bpjs_tk' => array_key_exists('no_bpjs_tk', $data) ? (trim((string) $data['no_bpjs_tk']) ?: null) : $crew->no_bpjs_tk,
            'no_bpjs_kes' => array_key_exists('no_bpjs_kes', $data) ? (trim((string) $data['no_bpjs_kes']) ?: null) : $crew->no_bpjs_kes,
            'kode_bpjs_tk' => array_key_exists('kode_bpjs_tk', $data) ? (trim((string) $data['kode_bpjs_tk']) ?: null) : $crew->kode_bpjs_tk,
        ]);
        if (array_key_exists('gaji_pokok', $data) && $data['gaji_pokok'] !== null && $request->user()->hasPagePermission('slip_gaji', 'view')) {
            $crew->setGajiPokokValue($data['gaji_pokok']);
        }
        if (array_key_exists('pph', $data) && $data['pph'] !== null && $request->user()->hasPagePermission('slip_gaji', 'view')) {
            $crew->pph = (float) $data['pph'];
        }
        if ($currentStatus === 'revision') {
            $crew->approval_status = 'pending';
            $crew->approval_note = null;
            $crew->submitted_by = $user?->id;
            $crew->is_active = false;
        } elseif ($currentStatus === 'pending') {
            $crew->is_active = false;
        } elseif (array_key_exists('is_active', $data)) {
            $crew->is_active = (bool) $data['is_active'];
        }
        $crew->save();

        AuditLog::record('update_crew', 'crew', 'Crew', (string) $crew->id, $old, $crew->only(['nik', 'nama', 'jabatan_id', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening', 'approval_status']));

        if (($crew->approval_status ?: 'approved') === 'approved') {
            PayrollController::recalculateOpenGeneratedPeriodes([$crew->id]);
        }

        $msg = $currentStatus === 'revision'
            ? 'Revisi data crew berhasil disimpan dan diajukan ulang (Menunggu ACC).'
            : 'Data crew berhasil diperbarui.';

        return response()->json(['message' => $msg]);
    }

    public function tagihanHistory(Crew $crew): JsonResponse
    {
        $crew->load(['jabatan', 'armada']);

        $kasbonRows = Kasbon::where('crew_id', $crew->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(function (Kasbon $k) {
                $totalCicilan = max(1, (int) ($k->jumlah_cicilan ?? 1));
                $terbayar = (int) ($k->cicilan_terbayar ?? 0);
                $nominal = (float) $k->nominal;
                $sisa = $k->remainingNominal();
                $sudahBayar = max(0.0, round($nominal - $sisa));

                return [
                    'id' => $k->id,
                    'jenis' => 'kasbon',
                    'tanggal' => $k->tanggal?->toDateString(),
                    'nominal' => $nominal,
                    'jumlah_cicilan' => $totalCicilan,
                    'cicilan_terbayar' => min($terbayar, $totalCicilan),
                    'nominal_per_bulan' => (float) ($k->nominal_per_bulan ?? round($nominal / $totalCicilan)),
                    'jadwal_cicilan' => is_array($k->jadwal_cicilan) ? array_values($k->jadwal_cicilan) : null,
                    'terbayar_nominal' => $sudahBayar,
                    'sisa_nominal' => $sisa,
                    'status' => $terbayar >= $totalCicilan ? 'lunas' : 'berjalan',
                    'keterangan' => $k->keterangan,
                ];
            })
            ->values();

        $claimRows = Claim::where('crew_id', $crew->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(function (Claim $cl) {
                $totalCicilan = max(1, (int) ($cl->jumlah_cicilan ?? 1));
                $terbayar = (int) ($cl->cicilan_terbayar ?? 0);
                $nominal = (float) $cl->nominal;
                $sisa = $cl->remainingNominal();
                $sudahBayar = max(0.0, round($nominal - $sisa));

                return [
                    'id' => $cl->id,
                    'jenis' => 'klaim',
                    'tanggal' => $cl->tanggal?->toDateString(),
                    'nominal' => $nominal,
                    'jumlah_cicilan' => $totalCicilan,
                    'cicilan_terbayar' => min($terbayar, $totalCicilan),
                    'nominal_per_bulan' => (float) ($cl->nominal_per_bulan ?? round($nominal / $totalCicilan)),
                    'jadwal_cicilan' => is_array($cl->jadwal_cicilan) ? array_values($cl->jadwal_cicilan) : null,
                    'terbayar_nominal' => $sudahBayar,
                    'sisa_nominal' => $sisa,
                    'status' => $terbayar >= $totalCicilan ? 'lunas' : 'berjalan',
                    'keterangan' => $cl->keterangan,
                ];
            })
            ->values();

        $totalKasbon = (float) $kasbonRows->sum('nominal');
        $sisaKasbon = (float) $kasbonRows->sum('sisa_nominal');
        $totalKlaim = (float) $claimRows->sum('nominal');
        $sisaKlaim = (float) $claimRows->sum('sisa_nominal');

        return response()->json([
            'crew' => [
                'id' => $crew->id,
                'pin' => $crew->pin,
                'nik' => $crew->nik,
                'nama' => $crew->nama,
                'jabatan' => $crew->jabatan?->nama,
                'armada' => $crew->armada ? "{$crew->armada->kode} - {$crew->armada->nama}" : 'Rumah / HO',
                'is_active' => (bool) $crew->is_active,
                'tgl_resign' => $crew->tgl_resign?->toDateString(),
            ],
            'summary' => [
                'jumlah_kasbon' => $kasbonRows->count(),
                'total_kasbon' => $totalKasbon,
                'sisa_kasbon' => $sisaKasbon,
                'jumlah_klaim' => $claimRows->count(),
                'total_klaim' => $totalKlaim,
                'sisa_klaim' => $sisaKlaim,
                'total_tagihan' => $totalKasbon + $totalKlaim,
                'total_sisa' => $sisaKasbon + $sisaKlaim,
            ],
            'kasbon' => $kasbonRows,
            'claim' => $claimRows,
        ]);
    }

    public function leaveDetail(Request $request, Crew $crew): JsonResponse
    {
        $monthParam = (string) $request->query('month', '');
        if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $refMonth = Carbon::createFromFormat('Y-m-d', $monthParam . '-01')->startOfMonth();
        } else {
            $refMonth = Carbon::today()->startOfMonth();
        }

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $monthDefs = [
            ['key' => 'prev', 'tag' => 'Bulan Kemarin', 'start' => $refMonth->copy()->subMonthNoOverflow()->startOfMonth()],
            ['key' => 'current', 'tag' => 'Bulan Ini', 'start' => $refMonth->copy()->startOfMonth()],
            ['key' => 'next', 'tag' => 'Bulan Depan', 'start' => $refMonth->copy()->addMonthNoOverflow()->startOfMonth()],
        ];

        $currentCycle = $crew->leaveQuotaForDate($refMonth->copy()->endOfMonth());

        $months = [];
        foreach ($monthDefs as $def) {
            $mStart = $def['start'];
            $mEnd = $mStart->copy()->endOfMonth();
            $quotaAtEnd = $crew->leaveQuotaForDate($mEnd);

            $records = AbsensiHarian::where('crew_id', $crew->id)
                ->where('status_kehadiran', 'cuti')
                ->whereDate('tanggal', '>=', $mStart->toDateString())
                ->whereDate('tanggal', '<=', $mEnd->toDateString())
                ->orderBy('tanggal')
                ->get(['tanggal', 'is_approved']);

            $approvedDays = $records->where('is_approved', true)->count();
            $pendingDays = $records->where('is_approved', false)->count();

            // Sisa jatah mengikuti total siklus 6 bulan yang menaungi bulan tersebut
            // (semua bulan dalam 1 siklus menampilkan sisa jatah siklus yang sama)
            $months[] = [
                'key' => $def['key'],
                'tag' => $def['tag'],
                'month' => $mStart->format('Y-m'),
                'label' => ($bulanNames[(int) $mStart->month] ?? $mStart->format('F')) . ' ' . $mStart->year,
                'approved_days' => $approvedDays,
                'pending_days' => $pendingDays,
                'dates' => $records->map(fn ($r) => [
                    'tanggal' => $r->tanggal->toDateString(),
                    'is_approved' => (bool) $r->is_approved,
                ])->values(),
                'cycle_start' => $quotaAtEnd['cycle_start'],
                'cycle_end' => $quotaAtEnd['cycle_end'],
                'jatah' => $quotaAtEnd['jatah'],
                'terpakai_sd_bulan' => $quotaAtEnd['terpakai'],
                'sisa_akhir_bulan' => $quotaAtEnd['sisa'],
                'lebih_akhir_bulan' => $quotaAtEnd['lebih'],
                'is_cycle_reset' => $def['key'] === 'next' && $quotaAtEnd['cycle_start'] !== $currentCycle['cycle_start'],
            ];
        }

        $cycleHistory = AbsensiHarian::where('crew_id', $crew->id)
            ->where('status_kehadiran', 'cuti')
            ->whereDate('tanggal', '>=', $currentCycle['cycle_start'])
            ->whereDate('tanggal', '<=', $currentCycle['cycle_end'])
            ->orderByDesc('tanggal')
            ->get(['tanggal', 'is_approved'])
            ->map(fn ($r) => [
                'tanggal' => $r->tanggal->toDateString(),
                'is_approved' => (bool) $r->is_approved,
            ])
            ->values();

        $nextResetDate = Carbon::parse($currentCycle['cycle_end'])->addDay()->toDateString();

        return response()->json([
            'crew' => [
                'id' => $crew->id,
                'nik' => $crew->nik,
                'nama' => $crew->nama,
                'jabatan' => $crew->jabatan?->nama,
                'kategori_cuti' => $currentCycle['kategori_cuti'],
                'jatah_cuti_tipe' => (int) ($crew->jatah_cuti_tipe ?? 6),
                'tgl_hired' => $crew->tgl_hired?->toDateString(),
            ],
            'selected_month' => $refMonth->format('Y-m'),
            'months' => $months,
            'active_cycle' => [
                'jatah_cuti_tipe' => $currentCycle['jatah_cuti_tipe'] ?? 6,
                'is_first_cycle' => $currentCycle['is_first_cycle'],
                'is_prorated' => $currentCycle['is_prorated'] ?? false,
                'jatah_dasar' => $currentCycle['jatah_dasar'],
                'extra_cuti' => $currentCycle['extra_cuti'],
                'extra_aturan' => $currentCycle['extra_aturan'],
                'extra_eligible' => $currentCycle['extra_eligible'],
                'next_cycle_extra_eligible' => $currentCycle['next_cycle_extra_eligible'],
                'kategori_cuti' => $currentCycle['kategori_cuti'],
                'bulan_proyek' => $currentCycle['bulan_proyek'],
                'syarat_bulan_proyek' => $currentCycle['syarat_bulan_proyek'],
                'bulan_proyek_list' => $currentCycle['bulan_proyek_list'],
                'bulan_proyek_current' => $currentCycle['bulan_proyek_current'],
                'bulan_proyek_current_list' => $currentCycle['bulan_proyek_current_list'],
                'prev_cycle_start' => $currentCycle['prev_cycle_start'],
                'prev_cycle_end' => $currentCycle['prev_cycle_end'],
                'jatah' => $currentCycle['jatah'],
                'terpakai' => $currentCycle['terpakai'],
                'sisa' => $currentCycle['sisa'],
                'lebih' => $currentCycle['lebih'],
                'cycle_start' => $currentCycle['cycle_start'],
                'cycle_end' => $currentCycle['cycle_end'],
                'next_reset_date' => $nextResetDate,
                'history' => $cycleHistory,
            ],
        ]);
    }

    public function updateJabatanLeaveRules(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.id' => ['required', 'integer', 'exists:jabatan,id'],
            'rules.*.kategori_cuti' => ['required', 'in:A,B'],
        ]);

        foreach ($data['rules'] as $rule) {
            $kategori = strtoupper($rule['kategori_cuti']);
            $extra = $kategori === 'B' ? 2 : 1;

            Jabatan::where('id', $rule['id'])->update([
                'kategori_cuti' => $kategori,
                'extra_cuti_hari' => $extra,
            ]);
        }

        AuditLog::record('update_jabatan_leave_rules', 'crew', 'Jabatan', 'bulk', null, [
            'updated_count' => count($data['rules']),
        ]);

        return response()->json([
            'message' => 'Aturan cuti extra per jabatan berhasil disimpan.',
            'jabatan' => Jabatan::orderBy('nama')->get(),
        ]);
    }

    public function updateCrewLeaveQuotas(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:crews,id'],
            'items.*.jatah_cuti_tipe' => ['required', 'integer', 'in:6,12'],
        ]);

        $affectedIds = [];
        foreach ($data['items'] as $item) {
            $tipe = ((int) $item['jatah_cuti_tipe']) === 12 ? 12 : 6;
            $updated = Crew::where('id', $item['id'])
                ->where('jatah_cuti_tipe', '!=', $tipe)
                ->update(['jatah_cuti_tipe' => $tipe]);
            if ($updated > 0) {
                $affectedIds[] = (int) $item['id'];
            }
        }

        if (! empty($affectedIds)) {
            PayrollController::recalculateOpenGeneratedPeriodes($affectedIds);
        }

        AuditLog::record('update_crew_leave_quotas', 'crew', 'Crew', 'bulk', null, [
            'updated_count' => count($affectedIds),
            'total_submitted' => count($data['items']),
        ]);

        return response()->json([
            'message' => 'Aturan jatah cuti crew (6 / 12 hari) berhasil disimpan.',
        ]);
    }

    public function toggleActive(Request $request, Crew $crew): JsonResponse
    {
        if ($request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat mengubah status Not Recruited / Recruit secara langsung. Klik Revisi di menu Acc Crew agar Pegawai yang memproses.',
            ], 403);
        }

        $status = $crew->approval_status ?: 'approved';
        if (! in_array($status, ['approved', 'revision'], true)) {
            return response()->json([
                'message' => "Crew {$crew->nama} masih menunggu ACC. Silakan proses ACC terlebih dahulu.",
            ], 422);
        }
        if (! $crew->is_active && $crew->tgl_resign) {
            return response()->json([
                'message' => "Crew {$crew->nama} sudah berstatus Resign. Jika direkrut lagi, tambahkan sebagai crew baru dengan NIK/PIN dan Tanggal Join baru.",
            ], 422);
        }

        $old = ['is_active' => (bool) $crew->is_active];
        $newStatus = ! $crew->is_active;
        $crew->update([
            'is_active' => $newStatus,
            'approval_status' => 'approved',
            'approval_note' => null,
        ]);

        AuditLog::record('toggle_crew_active', 'crew', 'Crew', (string) $crew->id, $old, ['is_active' => $newStatus]);
        if ($newStatus) {
            PayrollController::recalculateOpenGeneratedPeriodes([$crew->id]);
        } else {
            PayrollController::removeDraftSlipsForCrew($crew->id);
        }

        $msg = $newStatus
            ? "Crew {$crew->nama} diaktifkan kembali."
            : "Crew {$crew->nama} dinonaktifkan (Not Recruited).";

        return response()->json(['message' => $msg, 'is_active' => $newStatus]);
    }

    public function markResign(Request $request, Crew $crew): JsonResponse
    {
        if ($request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat memproses Resign secara langsung. Klik Revisi di menu Acc Crew agar Pegawai yang memproses.',
            ], 403);
        }

        $status = $crew->approval_status ?: 'approved';
        if (! in_array($status, ['approved', 'revision'], true)) {
            return response()->json([
                'message' => "Crew {$crew->nama} masih menunggu ACC dan belum dapat diproses Resign.",
            ], 422);
        }

        $data = $request->validate([
            'tgl_resign' => ['required', 'date'],
            'catatan_resign' => ['nullable', 'string', 'max:255'],
        ]);

        $old = ['is_active' => (bool) $crew->is_active, 'tgl_resign' => $crew->tgl_resign?->toDateString()];
        $crew->update([
            'is_active' => false,
            'tgl_resign' => $data['tgl_resign'],
            'catatan_resign' => isset($data['catatan_resign']) ? trim((string) $data['catatan_resign']) : null,
            'approval_status' => 'approved',
            'approval_note' => null,
        ]);

        AuditLog::record('resign_crew', 'crew', 'Crew', (string) $crew->id, $old, [
            'is_active' => false,
            'tgl_resign' => $data['tgl_resign'],
        ]);
        PayrollController::removeDraftSlipsForCrew($crew->id);

        return response()->json([
            'message' => "Crew {$crew->nama} ditandai Resign per {$data['tgl_resign']}. Lanjutkan perhitungan di Penggajian → Final Settlement (Resign).",
        ]);
    }

    public function destroy(Request $request, Crew $crew): JsonResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak dapat menghapus data crew secara langsung. Klik Revisi di menu Acc Crew agar Pegawai yang memproses.',
            ], 403);
        }

        $status = $crew->approval_status ?: 'approved';
        if ($status !== 'revision') {
            return response()->json([
                'message' => $status === 'pending'
                    ? 'Pengajuan crew sedang menunggu ACC dan tidak dapat dihapus sebelum ada permintaan revisi.'
                    : 'Data crew ini sudah di-ACC dan terkunci. Hapus hanya tersedia jika Admin memilih Perlu Revisi.',
            ], 403);
        }

        $nama = $crew->nama;
        $id = (string) $crew->id;
        $crew->delete();

        AuditLog::record('delete_crew', 'crew', 'Crew', $id, ['nama' => $nama], null);

        return response()->json(['message' => "Crew {$nama} berhasil dihapus."]);
    }

    public function accList(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewSensitive = $user->hasPagePermission('slip_gaji', 'view');
        $status = $request->string('status', 'pending')->toString();
        $search = trim($request->string('search', '')->toString());
        $jabatanId = $request->integer('jabatan_id');

        $baseQuery = Crew::with(['jabatan', 'armada', 'proyekStatus', 'submittedUser:id,name', 'approvedUser:id,name']);

        if ($jabatanId > 0) {
            $baseQuery->where('jabatan_id', $jabatanId);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('pin', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $pendingCount = (clone $baseQuery)->whereIn('approval_status', ['pending', 'naik_gaji_acc'])->count();
        $revisionCount = (clone $baseQuery)->whereIn('approval_status', ['revision', 'naik_gaji'])->count();
        $approvedCount = (clone $baseQuery)->where(function ($q) {
            $q->where('approval_status', 'approved')->orWhereNull('approval_status');
        })->count();

        $listQuery = clone $baseQuery;
        if ($status === 'pending') {
            $listQuery->whereIn('approval_status', ['pending', 'naik_gaji_acc']);
        } elseif ($status === 'revision') {
            $listQuery->whereIn('approval_status', ['revision', 'naik_gaji']);
        } elseif ($status === 'approved') {
            $listQuery->where(function ($q) {
                $q->where('approval_status', 'approved')->orWhereNull('approval_status');
            });
        }

        $records = $listQuery
            ->orderByRaw("CASE approval_status WHEN 'naik_gaji_acc' THEN 0 WHEN 'pending' THEN 1 WHEN 'naik_gaji' THEN 2 WHEN 'revision' THEN 3 ELSE 4 END ASC")
            ->orderByDesc('id')
            ->get()
            ->map(function (Crew $c) use ($canViewSensitive) {
                $approvalStatus = $c->approval_status ?: 'approved';
                $meta = self::parseSalaryRaiseMeta($c);
                $row = [
                    'id' => $c->id,
                    'pin' => $c->pin,
                    'nik' => $c->nik,
                    'nama' => $c->nama,
                    'jabatan_id' => $c->jabatan_id,
                    'jabatan' => $c->jabatan?->nama,
                    'nama_bank' => $c->nama_bank,
                    'no_rekening' => $c->no_rekening,
                    'nama_pemilik_rekening' => $c->nama_pemilik_rekening,
                    'tgl_hired' => $c->tgl_hired?->toDateString(),
                    'tgl_resign' => $c->tgl_resign?->toDateString(),
                    'tempat_lahir' => $c->tempat_lahir,
                    'tgl_lahir' => $c->tgl_lahir?->toDateString(),
                    'alamat' => $c->alamat,
                    'no_hp' => $c->no_hp,
                    'agama' => $c->agama,
                    'pendidikan_terakhir' => $c->pendidikan_terakhir,
                    'status_pernikahan' => $c->status_pernikahan,
                    'nama_pasangan' => $c->nama_pasangan,
                    'anak_1' => $c->anak_1,
                    'anak_2' => $c->anak_2,
                    'anak_3' => $c->anak_3,
                    'anak_4' => $c->anak_4,
                    'anak_5' => $c->anak_5,
                    'jenis_kelamin' => $c->jenis_kelamin,
                    'status_pajak' => $c->status_pajak,
                    'kontak_emergency' => $c->kontak_emergency,
                    'nama_kontak_emergency' => $c->nama_kontak_emergency,
                    'hubungan_emergency' => $c->hubungan_emergency,
                    'no_bpjs_tk' => $c->no_bpjs_tk,
                    'no_bpjs_kes' => $c->no_bpjs_kes,
                    'kode_bpjs_tk' => $c->kode_bpjs_tk,
                    'is_active' => (bool) $c->is_active,
                    'approval_status' => $approvalStatus,
                    'approval_note' => $meta['display_note'],
                    'submitted_by_name' => $c->submittedUser?->name,
                    'approved_by_name' => $c->approvedUser?->name,
                    'approved_at' => $c->approved_at?->toDateTimeString(),
                    'created_at' => $c->created_at?->toDateTimeString(),
                ];
                if ($canViewSensitive) {
                    $row['gaji_pokok'] = $c->gaji_pokok;
                    $row['pending_gaji_pokok'] = $meta['pending_gaji_pokok'];
                    $row['pph'] = (float) ($c->pph ?? 0);
                }
                return $row;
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
            'jabatan' => Jabatan::orderBy('nama')->get(['id', 'nama']),
            'can_view_sensitive' => $canViewSensitive,
        ]);
    }

    public function approveCrew(Request $request, Crew $crew): JsonResponse
    {
        if ($crew->approval_status === 'naik_gaji') {
            return response()->json([
                'message' => "Menunggu pegawai menginputkan nominal gaji baru untuk {$crew->nama}.",
            ], 422);
        }

        if ($crew->approval_status === 'naik_gaji_acc') {
            $meta = self::parseSalaryRaiseMeta($crew);
            $oldGaji = $crew->gaji_pokok;
            $newGaji = $meta['pending_gaji_pokok'];
            if ($newGaji === null || $newGaji < 0) {
                return response()->json([
                    'message' => 'Nominal perubahan gaji tidak valid. Kembalikan ke pegawai untuk diinput ulang.',
                ], 422);
            }

            $isDown = $newGaji < $oldGaji;
            $labelPerubahan = $isDown ? 'Penurunan gaji' : 'Kenaikan gaji';

            $crew->setGajiPokokValue($newGaji);
            $crew->approval_status = 'approved';
            $crew->approval_note = null;
            $crew->approved_by = $request->user()->id;
            $crew->approved_at = now();
            $crew->save();

            AuditLog::record($isDown ? 'approve_salary_decrease' : 'approve_salary_raise', 'crew', 'Crew', (string) $crew->id, [
                'gaji_pokok' => $oldGaji,
            ], [
                'nama' => $crew->nama,
                'pin' => $crew->pin,
                'gaji_pokok' => $newGaji,
                'direction' => $isDown ? 'turun' : 'naik',
                'note' => $meta['display_note'],
            ]);

            PayrollController::recalculateOpenGeneratedPeriodes([$crew->id]);

            return response()->json([
                'message' => "{$labelPerubahan} {$crew->nama} (Rp " . number_format($oldGaji, 0, ',', '.') . ' -> Rp ' . number_format($newGaji, 0, ',', '.') . ') berhasil di-ACC dan diterapkan.',
            ]);
        }

        $crew->update([
            'approval_status' => 'approved',
            'approval_note' => null,
            'is_active' => $crew->tgl_resign ? false : true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('approve_crew', 'crew', 'Crew', (string) $crew->id, null, [
            'nama' => $crew->nama,
            'pin' => $crew->pin,
        ]);

        PayrollController::recalculateOpenGeneratedPeriodes([$crew->id]);

        return response()->json([
            'message' => "Crew {$crew->nama} berhasil di-ACC, diaktifkan, dan dikunci.",
        ]);
    }

    public function approveBulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:crews,id'],
        ]);

        $crews = Crew::whereIn('id', $data['ids'])
            ->whereIn('approval_status', ['pending', 'revision', 'naik_gaji_acc'])
            ->get();

        $approvedIds = [];
        foreach ($crews as $crew) {
            if ($crew->approval_status === 'naik_gaji_acc') {
                $meta = self::parseSalaryRaiseMeta($crew);
                $oldGaji = $crew->gaji_pokok;
                $newGaji = $meta['pending_gaji_pokok'];
                if ($newGaji === null || $newGaji < 0) {
                    continue;
                }
                $isDown = $newGaji < $oldGaji;
                $crew->setGajiPokokValue($newGaji);
                $crew->approval_status = 'approved';
                $crew->approval_note = null;
                $crew->approved_by = $request->user()->id;
                $crew->approved_at = now();
                $crew->save();

                AuditLog::record($isDown ? 'approve_salary_decrease' : 'approve_salary_raise', 'crew', 'Crew', (string) $crew->id, [
                    'gaji_pokok' => $oldGaji,
                ], [
                    'nama' => $crew->nama,
                    'pin' => $crew->pin,
                    'gaji_pokok' => $newGaji,
                    'direction' => $isDown ? 'turun' : 'naik',
                    'note' => $meta['display_note'],
                ]);
            } else {
                $crew->update([
                    'approval_status' => 'approved',
                    'approval_note' => null,
                    'is_active' => $crew->tgl_resign ? false : true,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);
            }
            $approvedIds[] = (int) $crew->id;
        }

        if (! empty($approvedIds)) {
            PayrollController::recalculateOpenGeneratedPeriodes($approvedIds);
            AuditLog::record('approve_crew_bulk', 'crew', 'Crew', 'bulk', null, [
                'approved_count' => count($approvedIds),
                'crew_ids' => $approvedIds,
            ]);
        }

        return response()->json([
            'message' => count($approvedIds) . ' pengajuan crew berhasil di-ACC, diaktifkan, dan dikunci.',
        ]);
    }

    public function reviseCrew(Request $request, Crew $crew): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ]);

        $note = trim($data['note']);

        if ($crew->approval_status === 'naik_gaji_acc') {
            $crew->update([
                'approval_status' => 'naik_gaji',
                'approval_note' => $note,
                'approved_by' => $request->user()->id,
            ]);

            AuditLog::record('revise_salary_change', 'crew', 'Crew', (string) $crew->id, null, [
                'nama' => $crew->nama,
                'note' => $note,
            ]);

            return response()->json([
                'message' => "Pengajuan perubahan gaji {$crew->nama} dikembalikan ke pegawai untuk diperbaiki.",
            ]);
        }

        $wasPending = $crew->approval_status === 'pending';
        $crew->update([
            'approval_status' => 'revision',
            'approval_note' => $note,
            'is_active' => $wasPending ? false : (bool) $crew->is_active,
            'approved_by' => $request->user()->id,
            'approved_at' => null,
        ]);

        PayrollController::removeDraftSlipsForCrew($crew->id);

        AuditLog::record('revise_crew', 'crew', 'Crew', (string) $crew->id, null, [
            'nama' => $crew->nama,
            'note' => $note,
        ]);

        return response()->json([
            'message' => "Crew {$crew->nama} dikembalikan untuk revisi.",
        ]);
    }

    public function allowSalaryRaise(Request $request, Crew $crew): JsonResponse
    {
        if (! $crew->is_active || $crew->tgl_resign) {
            return response()->json([
                'message' => "Crew {$crew->nama} tidak aktif / sudah resign sehingga tidak dapat diberikan izin kenaikan gaji.",
            ], 422);
        }

        $status = $crew->approval_status ?: 'approved';
        if ($status !== 'approved') {
            return response()->json([
                'message' => "Izin kenaikan gaji hanya dapat diberikan untuk crew yang sudah berstatus Approved.",
            ], 422);
        }

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $note = trim((string) ($data['note'] ?? ''));

        $crew->update([
            'approval_status' => 'naik_gaji',
            'approval_note' => $note !== '' ? $note : 'Izin kenaikan gaji dari Admin',
            'approved_by' => $request->user()->id,
        ]);

        AuditLog::record('allow_salary_raise', 'crew', 'Crew', (string) $crew->id, [
            'gaji_pokok' => $crew->gaji_pokok,
        ], [
            'nama' => $crew->nama,
            'note' => $crew->approval_note,
        ]);

        return response()->json([
            'message' => "Izin kenaikan gaji untuk {$crew->nama} berhasil dibuka. Pegawai sekarang dapat menginput gaji pokok baru di Master Crew.",
        ]);
    }

    public function cancelSalaryRaise(Request $request, Crew $crew): JsonResponse
    {
        if (! in_array($crew->approval_status, ['naik_gaji', 'naik_gaji_acc'], true)) {
            return response()->json([
                'message' => "Crew {$crew->nama} tidak sedang dalam proses kenaikan gaji.",
            ], 422);
        }

        $crew->update([
            'approval_status' => 'approved',
            'approval_note' => null,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('cancel_salary_raise', 'crew', 'Crew', (string) $crew->id, null, [
            'nama' => $crew->nama,
        ]);

        return response()->json([
            'message' => "Izin kenaikan gaji untuk {$crew->nama} dibatalkan dan data kembali terkunci.",
        ]);
    }

    public function submitSalaryRaise(Request $request, Crew $crew): JsonResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return response()->json([
                'message' => 'Admin tidak menginput kenaikan gaji secara langsung. Pengajuan kenaikan gaji dilakukan oleh Pegawai lalu di-ACC oleh Admin.',
            ], 403);
        }

        if (! $crew->is_active || $crew->tgl_resign) {
            return response()->json([
                'message' => "Crew {$crew->nama} tidak aktif / sudah resign sehingga tidak dapat diajukan kenaikan gaji.",
            ], 422);
        }

        $status = $crew->approval_status ?: 'approved';
        if (! in_array($status, ['approved', 'naik_gaji'], true)) {
            return response()->json([
                'message' => $status === 'naik_gaji_acc'
                    ? "Pengajuan kenaikan gaji {$crew->nama} sedang menunggu ACC Admin."
                    : "Pengajuan kenaikan gaji hanya tersedia untuk crew yang sudah berstatus Approved.",
            ], 422);
        }

        $data = $request->validate([
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:250'],
        ]);

        $oldGaji = $crew->gaji_pokok;
        $newGaji = round((float) $data['gaji_pokok']);
        if ($newGaji === round($oldGaji)) {
            return response()->json([
                'message' => 'Nominal gaji pokok baru harus berbeda dari gaji pokok saat ini.',
            ], 422);
        }

        $isDown = $newGaji < $oldGaji;
        $labelPerubahan = $isDown ? 'penurunan gaji' : 'kenaikan gaji';
        $note = trim((string) ($data['note'] ?? ''));

        $payload = json_encode([
            'type' => 'naik_gaji',
            'old' => $oldGaji,
            'new' => $newGaji,
            'direction' => $isDown ? 'turun' : 'naik',
            'note' => $note !== '' ? $note : null,
        ], JSON_UNESCAPED_UNICODE);

        $crew->update([
            'approval_status' => 'naik_gaji_acc',
            'approval_note' => $payload,
            'submitted_by' => $user->id,
        ]);

        AuditLog::record($isDown ? 'submit_salary_decrease' : 'submit_salary_raise', 'crew', 'Crew', (string) $crew->id, [
            'gaji_pokok' => $oldGaji,
        ], [
            'nama' => $crew->nama,
            'pending_gaji_pokok' => $newGaji,
            'direction' => $isDown ? 'turun' : 'naik',
            'note' => $note,
        ]);

        return response()->json([
            'message' => "Pengajuan {$labelPerubahan} {$crew->nama} (Rp " . number_format($oldGaji, 0, ',', '.') . ' -> Rp ' . number_format($newGaji, 0, ',', '.') . ') berhasil dikirim ke Admin untuk di-ACC.',
        ]);
    }

    public function kontrakIndex(Request $request): JsonResponse
    {
        $logs = AuditLog::with('user:id,name')
            ->where('action', 'print_surat_kontrak')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $latestKontrakByCrew = [];
        $history = [];
        foreach ($logs as $log) {
            $crewId = (int) $log->target_id;
            $val = is_array($log->new_values) ? $log->new_values : [];
            $ke = (int) ($val['kontrak_ke'] ?? 0);
            if ($crewId > 0) {
                $existing = $latestKontrakByCrew[$crewId] ?? null;
                if (! $existing || $ke > ($existing['kontrak_ke'] ?? 0)) {
                    $mulai = $val['mulai_kerja'] ?? null;
                    $bulan = isset($val['jangka_waktu_bulan']) ? (int) $val['jangka_waktu_bulan'] : 6;
                    if ($bulan < 1 && ! empty($val['jangka_waktu']) && preg_match('/\d+/', (string) $val['jangka_waktu'], $m)) {
                        $bulan = max(1, (int) $m[0]);
                    }
                    $selesai = $val['tanggal_selesai'] ?? null;
                    if (! $selesai && $mulai) {
                        try {
                            $selesai = Carbon::parse($mulai)->addMonthsNoOverflow($bulan)->subDay()->toDateString();
                        } catch (\Throwable) {
                            $selesai = null;
                        }
                    }
                    $latestKontrakByCrew[$crewId] = [
                        'kontrak_ke' => $ke ?: 1,
                        'mulai_kerja' => $mulai,
                        'tanggal_selesai' => $selesai,
                        'jangka_waktu_bulan' => $bulan,
                        'penempatan' => $val['penempatan'] ?? null,
                        'nomor_surat' => $val['nomor_surat'] ?? null,
                    ];
                }
            }
            if (count($history) < 100) {
                $history[] = [
                    'id' => $log->id,
                    'crew_id' => $crewId,
                    'crew_nama' => $val['crew_nama'] ?? '-',
                    'pin' => $val['pin'] ?? '-',
                    'nomor_surat' => $val['nomor_surat'] ?? '-',
                    'kontrak_ke' => $ke ?: 1,
                    'tanggal_surat' => $val['tanggal_surat'] ?? null,
                    'mulai_kerja' => $val['mulai_kerja'] ?? null,
                    'tanggal_selesai' => $val['tanggal_selesai'] ?? null,
                    'jangka_waktu' => $val['jangka_waktu'] ?? '6 Bulan',
                    'jangka_waktu_bulan' => isset($val['jangka_waktu_bulan']) ? (int) $val['jangka_waktu_bulan'] : 6,
                    'penempatan' => $val['penempatan'] ?? '-',
                    'jabatan' => $val['jabatan'] ?? '-',
                    'upah_pokok' => isset($val['upah_pokok']) ? (float) $val['upah_pokok'] : 0,
                    'printed_by' => $log->user?->name ?? '-',
                    'printed_at' => $log->created_at?->toDateTimeString(),
                ];
            }
        }

        $today = Carbon::today();
        $crews = Crew::with(['jabatan', 'armada'])
            ->where(function ($q) {
                $q->where('approval_status', 'approved')
                    ->orWhereIn('approval_status', ['naik_gaji', 'naik_gaji_acc'])
                    ->orWhereNull('approval_status');
            })
            ->orderByRaw("CASE WHEN pin IS NULL OR pin = '' THEN 1 ELSE 0 END, CAST(pin AS UNSIGNED) ASC, pin ASC, nama ASC")
            ->get()
            ->map(function (Crew $c) use ($latestKontrakByCrew, $today) {
                $latest = $latestKontrakByCrew[$c->id] ?? null;
                $lastKe = (int) ($latest['kontrak_ke'] ?? 0);
                $lastSelesai = $latest['tanggal_selesai'] ?? null;
                $lastBulan = (int) ($latest['jangka_waktu_bulan'] ?? 6);
                $nextMulai = $c->tgl_hired?->toDateString() ?? $today->toDateString();
                $daysUntilExpiry = null;
                $renewalStatus = 'none'; // none | active | due_soon | expired

                if ($lastSelesai) {
                    try {
                        $endDate = Carbon::parse($lastSelesai)->startOfDay();
                        // Mulai kerja kontrak berikutnya = tepat +1 hari setelah kontrak sebelumnya berakhir
                        // Contoh: 1 Jan + 6 bln -> selesai 30 Jun -> kontrak ke-2 mulai 1 Jul
                        $nextMulai = $endDate->copy()->addDay()->toDateString();
                        $daysUntilExpiry = (int) $today->diffInDays($endDate, false);
                        if ($daysUntilExpiry < 0) {
                            $renewalStatus = 'expired';
                        } elseif ($daysUntilExpiry <= 30) {
                            $renewalStatus = 'due_soon';
                        } else {
                            $renewalStatus = 'active';
                        }
                    } catch (\Throwable) {
                        // ignore invalid date
                    }
                }

                $armadaLabel = $c->armada
                    ? trim(($c->armada->nama ?: $c->armada->kode))
                    : 'HO / Surabaya';

                return [
                    'id' => $c->id,
                    'pin' => $c->pin,
                    'nik' => $c->nik,
                    'nama' => $c->nama,
                    'jabatan' => $c->jabatan?->nama ?? '',
                    'armada_id' => $c->armada_id,
                    'armada_label' => $armadaLabel,
                    'tempat_lahir' => $c->tempat_lahir ?? '',
                    'tgl_lahir' => $c->tgl_lahir?->toDateString() ?? '',
                    'jenis_kelamin' => $c->jenis_kelamin ?? '',
                    'tgl_hired' => $c->tgl_hired?->toDateString() ?? '',
                    'gaji_pokok' => $c->gaji_pokok,
                    'jatah_cuti_tipe' => (int) ($c->jatah_cuti_tipe ?? 6),
                    'is_active' => (bool) $c->is_active,
                    'tgl_resign' => $c->tgl_resign?->toDateString(),
                    'last_kontrak_ke' => $lastKe,
                    'next_kontrak_ke' => $lastKe + 1,
                    'last_tanggal_selesai' => $lastSelesai,
                    'last_jangka_waktu_bulan' => $lastBulan,
                    'next_mulai_kerja' => $nextMulai,
                    'days_until_expiry' => $daysUntilExpiry,
                    'renewal_status' => $renewalStatus,
                ];
            })
            ->values();

        return response()->json([
            'crews' => $crews,
            'history' => $history,
        ]);
    }

    public function logKontrakPrint(Request $request, Crew $crew): JsonResponse
    {
        $data = $request->validate([
            'kontrak_ke' => ['required', 'integer', 'min:1', 'max:999'],
            'nomor_surat' => ['required', 'string', 'max:120'],
            'tanggal_surat' => ['required', 'date'],
            'mulai_kerja' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'jangka_waktu_bulan' => ['nullable', 'integer', 'min:1', 'max:120'],
            'jangka_waktu' => ['required', 'string', 'max:100'],
            'penempatan' => ['required', 'string', 'max:120'],
            'jabatan' => ['required', 'string', 'max:120'],
            'upah_pokok' => ['required', 'numeric', 'min:0'],
            'tempat_penerimaan' => ['nullable', 'string', 'max:100'],
            'pihak_pertama_nama' => ['nullable', 'string', 'max:120'],
            'pihak_pertama_jabatan' => ['nullable', 'string', 'max:120'],
        ]);

        AuditLog::record('print_surat_kontrak', 'crew', 'Crew', (string) $crew->id, null, [
            'crew_nama' => $crew->nama,
            'pin' => $crew->pin,
            'kontrak_ke' => (int) $data['kontrak_ke'],
            'nomor_surat' => trim($data['nomor_surat']),
            'tanggal_surat' => $data['tanggal_surat'],
            'mulai_kerja' => $data['mulai_kerja'] ?? null,
            'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            'jangka_waktu_bulan' => isset($data['jangka_waktu_bulan']) ? (int) $data['jangka_waktu_bulan'] : null,
            'jangka_waktu' => trim($data['jangka_waktu']),
            'penempatan' => trim($data['penempatan']),
            'jabatan' => trim($data['jabatan']),
            'upah_pokok' => (float) $data['upah_pokok'],
            'tempat_penerimaan' => trim((string) ($data['tempat_penerimaan'] ?? 'Surabaya')),
            'pihak_pertama_nama' => trim((string) ($data['pihak_pertama_nama'] ?? 'Hendra')),
            'pihak_pertama_jabatan' => trim((string) ($data['pihak_pertama_jabatan'] ?? 'HRGA Manager')),
        ]);

        return response()->json([
            'message' => 'Riwayat cetak surat kontrak berhasil dicatat.',
            'next_kontrak_ke' => ((int) $data['kontrak_ke']) + 1,
        ]);
    }

    public function logKontrakPrintBulk(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.crew_id' => ['required', 'integer', 'exists:crews,id'],
            'items.*.kontrak_ke' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.nomor_surat' => ['required', 'string', 'max:120'],
            'items.*.tanggal_surat' => ['required', 'date'],
            'items.*.mulai_kerja' => ['nullable', 'date'],
            'items.*.tanggal_selesai' => ['nullable', 'date'],
            'items.*.jangka_waktu_bulan' => ['nullable', 'integer', 'min:1', 'max:120'],
            'items.*.jangka_waktu' => ['required', 'string', 'max:100'],
            'items.*.penempatan' => ['required', 'string', 'max:120'],
            'items.*.jabatan' => ['required', 'string', 'max:120'],
            'items.*.upah_pokok' => ['required', 'numeric', 'min:0'],
            'items.*.tempat_penerimaan' => ['nullable', 'string', 'max:100'],
            'items.*.pihak_pertama_nama' => ['nullable', 'string', 'max:120'],
            'items.*.pihak_pertama_jabatan' => ['nullable', 'string', 'max:120'],
        ]);

        $crewIds = collect($payload['items'])->pluck('crew_id')->unique()->all();
        $crewMap = Crew::whereIn('id', $crewIds)->get()->keyBy('id');

        $count = 0;
        foreach ($payload['items'] as $item) {
            $crew = $crewMap->get((int) $item['crew_id']);
            if (! $crew) {
                continue;
            }
            AuditLog::record('print_surat_kontrak', 'crew', 'Crew', (string) $crew->id, null, [
                'crew_nama' => $crew->nama,
                'pin' => $crew->pin,
                'kontrak_ke' => (int) $item['kontrak_ke'],
                'nomor_surat' => trim($item['nomor_surat']),
                'tanggal_surat' => $item['tanggal_surat'],
                'mulai_kerja' => $item['mulai_kerja'] ?? null,
                'tanggal_selesai' => $item['tanggal_selesai'] ?? null,
                'jangka_waktu_bulan' => isset($item['jangka_waktu_bulan']) ? (int) $item['jangka_waktu_bulan'] : null,
                'jangka_waktu' => trim($item['jangka_waktu']),
                'penempatan' => trim($item['penempatan']),
                'jabatan' => trim($item['jabatan']),
                'upah_pokok' => (float) $item['upah_pokok'],
                'tempat_penerimaan' => trim((string) ($item['tempat_penerimaan'] ?? 'Surabaya')),
                'pihak_pertama_nama' => trim((string) ($item['pihak_pertama_nama'] ?? 'Hendra')),
                'pihak_pertama_jabatan' => trim((string) ($item['pihak_pertama_jabatan'] ?? 'HRGA Manager')),
            ]);
            $count++;
        }

        return response()->json([
            'message' => "{$count} surat kontrak berhasil dicatat ke riwayat dan siap dicetak.",
            'count' => $count,
        ]);
    }

    public function destroyKontrakLog(AuditLog $auditLog): JsonResponse
    {
        if ($auditLog->action !== 'print_surat_kontrak') {
            return response()->json([
                'message' => 'Data yang dipilih bukan riwayat surat kontrak.',
            ], 422);
        }

        $val = is_array($auditLog->new_values) ? $auditLog->new_values : [];
        $nomor = $val['nomor_surat'] ?? ('#' . $auditLog->id);
        $auditLog->delete();

        return response()->json([
            'message' => "Riwayat surat kontrak {$nomor} berhasil dihapus.",
        ]);
    }

    public function crewHistory(Request $request, Crew $crew): JsonResponse
    {
        $canViewSensitive = $request->user()->hasPagePermission('slip_gaji', 'view');
        $crew->load(['jabatan', 'armada', 'proyekStatus', 'tunjanganTambahan', 'submittedUser:id,name', 'approvedUser:id,name']);

        $slips = [];
        $latestSlip = null;
        if ($canViewSensitive) {
            $slipRows = SlipGaji::with(['periode', 'details'])
                ->where('crew_id', $crew->id)
                ->orderByDesc('id')
                ->get();

            $slips = $slipRows->map(function (SlipGaji $s) {
                return [
                    'id' => $s->id,
                    'periode_nama' => $s->periode?->nama ?? '-',
                    'tanggal_mulai' => $s->periode?->tanggal_mulai?->toDateString(),
                    'tanggal_selesai' => $s->periode?->tanggal_selesai?->toDateString(),
                    'status' => $s->status,
                    'total_pendapatan' => (float) $s->total_pendapatan,
                    'total_pengurang' => (float) $s->total_pengurang,
                    'gaji_bersih' => (float) $s->gaji_bersih,
                    'details' => $s->details->map(fn ($d) => [
                        'jenis' => $d->jenis,
                        'komponen' => $d->komponen,
                        'nominal' => (float) $d->nominal,
                    ])->values(),
                ];
            })->values()->all();

            $latestSlip = $slips[0] ?? null;
        }

        $mutasi = MutasiCrew::with(['dariArmada:id,kode,nama', 'keArmada:id,kode,nama'])
            ->where('crew_id', $crew->id)
            ->orderByDesc('tanggal_efektif')
            ->orderByDesc('id')
            ->get()
            ->map(fn (MutasiCrew $m) => [
                'id' => $m->id,
                'tanggal_efektif' => $m->tanggal_efektif?->toDateString(),
                'dari_armada' => $m->dariArmada ? ($m->dariArmada->nama ?: $m->dariArmada->kode) : 'Rumah / HO',
                'ke_armada' => $m->keArmada ? ($m->keArmada->nama ?: $m->keArmada->kode) : 'Rumah / HO',
                'keterangan' => $m->keterangan,
            ])
            ->values();

        $cutiDiuangkan = CutiDiuangkan::where('crew_id', $crew->id)
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CutiDiuangkan $cd) => [
                'id' => $cd->id,
                'tanggal_pengajuan' => $cd->tanggal_pengajuan?->toDateString(),
                'jatuh_tempo_cuti' => $cd->jatuh_tempo_cuti?->toDateString(),
                'total_cuti' => (int) $cd->total_cuti,
                'cuti_diuangkan' => $canViewSensitive ? (float) $cd->cuti_diuangkan : null,
                'keterangan' => $cd->keterangan,
            ])
            ->values();

        $resignSettlement = null;
        if ($canViewSensitive) {
            $rs = ResignSettlement::where('crew_id', $crew->id)->orderByDesc('id')->first();
            if ($rs) {
                $resignSettlement = [
                    'tanggal_resign' => $rs->tanggal_resign?->toDateString(),
                    'periode_mulai' => $rs->periode_mulai?->toDateString(),
                    'periode_selesai' => $rs->periode_selesai?->toDateString(),
                    'total_pendapatan' => (float) $rs->total_pendapatan,
                    'total_pengurang' => (float) $rs->total_pengurang,
                    'gaji_bersih' => (float) $rs->gaji_bersih,
                    'status' => $rs->status,
                ];
            }
        }

        $sisaKasbon = (float) Kasbon::where('crew_id', $crew->id)->get()->sum(fn (Kasbon $k) => $k->remainingNominal());
        $sisaKlaim = (float) Claim::where('crew_id', $crew->id)->get()->sum(fn (Claim $c) => $c->remainingNominal());

        return response()->json([
            'can_view_sensitive' => $canViewSensitive,
            'crew' => [
                'id' => $crew->id,
                'pin' => $crew->pin,
                'nik' => $crew->nik,
                'nama' => $crew->nama,
                'jabatan' => $crew->jabatan?->nama,
                'armada' => $crew->armada ? ($crew->armada->nama ?: $crew->armada->kode) : 'Rumah / HO',
                'proyek' => $crew->proyekStatus?->nama ?? '-',
                'tgl_hired' => $crew->tgl_hired?->toDateString(),
                'tgl_resign' => $crew->tgl_resign?->toDateString(),
                'is_active' => (bool) $crew->is_active,
                'approval_status' => $crew->approval_status ?: 'approved',
                'approved_by_name' => $crew->approvedUser?->name,
                'nama_bank' => $crew->nama_bank,
                'no_rekening' => $crew->no_rekening,
                'nama_pemilik_rekening' => $crew->nama_pemilik_rekening,
                'gaji_pokok' => $canViewSensitive ? $crew->gaji_pokok : null,
                'tunjangan_proyek' => $canViewSensitive ? (float) ($crew->tunjangan_proyek ?? 0) : null,
                'tunjangan_opr' => $canViewSensitive ? (float) ($crew->tunjangan_opr ?? 0) : null,
                'tunjangan_tambahan' => $canViewSensitive
                    ? $crew->tunjanganTambahan->where('is_active', true)->map(fn ($t) => [
                        'nama' => $t->nama,
                        'nominal' => (float) $t->nominal,
                    ])->values()
                    : [],
                'sisa_kasbon' => $sisaKasbon,
                'sisa_klaim' => $sisaKlaim,
                'cuti_quota' => $crew->leaveQuotaForDate(),
            ],
            'latest_slip' => $latestSlip,
            'slips' => $slips,
            'mutasi' => $mutasi,
            'cuti_diuangkan' => $cutiDiuangkan,
            'resign_settlement' => $resignSettlement,
        ]);
    }

    public function storeArmada(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:armada,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'merk' => ['nullable', 'string', 'max:100'],
            'tipe_unit' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'no_lambung_sejenis' => ['nullable', 'string', 'max:255'],
            'jenis_aset_id' => ['required', 'exists:jenis_aset,id'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'lokasi_mulai' => ['nullable', 'date'],
            'lokasi_selesai' => ['nullable', 'date', 'after_or_equal:lokasi_mulai'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'perlu_asuransi' => ['nullable', 'boolean'],
        ]);

        $payload = collect($data)->except('keterangan')->all();
        if (! array_key_exists('perlu_asuransi', $payload) || $payload['perlu_asuransi'] === null) {
            $payload['perlu_asuransi'] = true;
        }
        $armada = Armada::create($payload);

        // Auto-record initial location history if lokasi is provided
        if (! empty($data['lokasi'])) {
            ArmadaLokasiHistory::create([
                'armada_id' => $armada->id,
                'lokasi' => $data['lokasi'],
                'tanggal_mulai' => $data['lokasi_mulai'] ?? now()->toDateString(),
                'tanggal_selesai' => $data['lokasi_selesai'] ?? null,
                'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: 'Penempatan awal armada',
                'created_by' => $request->user()->id,
            ]);
        }

        // FR-DOK-01: Auto-create standard documents for this asset type
        $standards = StandarDokumen::where('jenis_aset_id', $armada->jenis_aset_id)->get();
        foreach ($standards as $std) {
            DokumenArmada::firstOrCreate(
                ['armada_id' => $armada->id, 'jenis_dokumen_id' => $std->jenis_dokumen_id]
            );
        }

        AuditLog::record('create_armada', 'crew', 'Armada', (string) $armada->id, null, $data);

        return response()->json(['message' => 'Armada berhasil ditambahkan beserta daftar dokumen standarnya.', 'armada' => $armada], 201);
    }

    public function updateArmada(Request $request, Armada $armada): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('armada', 'kode')->ignore($armada->id)],
            'nama' => ['required', 'string', 'max:120'],
            'merk' => ['nullable', 'string', 'max:100'],
            'tipe_unit' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'no_lambung_sejenis' => ['nullable', 'string', 'max:255'],
            'jenis_aset_id' => ['required', 'exists:jenis_aset,id'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'lokasi_mulai' => ['nullable', 'date'],
            'lokasi_selesai' => ['nullable', 'date', 'after_or_equal:lokasi_mulai'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'perlu_asuransi' => ['nullable', 'boolean'],
        ]);

        $old = [
            'kode' => $armada->kode,
            'nama' => $armada->nama,
            'jenis_aset_id' => $armada->jenis_aset_id,
            'lokasi' => $armada->lokasi,
            'lokasi_mulai' => $armada->lokasi_mulai?->format('Y-m-d'),
            'lokasi_selesai' => $armada->lokasi_selesai?->format('Y-m-d'),
        ];

        $newLokasi = $data['lokasi'] ?? null;
        $newMulai = $data['lokasi_mulai'] ?? null;
        $newSelesai = $data['lokasi_selesai'] ?? null;
        $keterangan = trim((string) ($data['keterangan'] ?? ''));

        $lokasiOrPeriodChanged = ! empty($newLokasi) && (
            $newLokasi !== $old['lokasi'] ||
            $newMulai !== $old['lokasi_mulai'] ||
            $newSelesai !== $old['lokasi_selesai'] ||
            $keterangan !== ''
        );

        $armada->update(collect($data)->except('keterangan')->all());

        if ($lokasiOrPeriodChanged) {
            $mulai = $newMulai ?: now()->toDateString();

            $existingSame = ArmadaLokasiHistory::where('armada_id', $armada->id)
                ->where('lokasi', $newLokasi)
                ->whereDate('tanggal_mulai', $mulai)
                ->first();

            if ($existingSame) {
                $existingSame->update([
                    'tanggal_selesai' => $newSelesai,
                    'keterangan' => $keterangan !== '' ? $keterangan : $existingSame->keterangan,
                ]);
            } else {
                // Close ALL previous open history rows so only the latest location is "Sekarang"
                $closeDate = date('Y-m-d', strtotime($mulai . ' -1 day'));
                $openRows = ArmadaLokasiHistory::where('armada_id', $armada->id)
                    ->whereNull('tanggal_selesai')
                    ->get();

                foreach ($openRows as $openRow) {
                    $startStr = $openRow->tanggal_mulai->toDateString();
                    $openRow->update([
                        'tanggal_selesai' => $closeDate >= $startStr ? $closeDate : $startStr,
                    ]);
                }

                ArmadaLokasiHistory::create([
                    'armada_id' => $armada->id,
                    'lokasi' => $newLokasi,
                    'tanggal_mulai' => $mulai,
                    'tanggal_selesai' => $newSelesai,
                    'keterangan' => $keterangan !== '' ? $keterangan : 'Perpindahan lokasi dari Master Armada',
                    'created_by' => $request->user()->id,
                ]);
            }
        }

        AuditLog::record('update_armada', 'crew', 'Armada', (string) $armada->id, $old, $data);

        return response()->json(['message' => 'Data armada berhasil diperbarui.']);
    }

    public function storeArmadaHistory(Request $request, Armada $armada): JsonResponse
    {
        $data = $request->validate([
            'lokasi' => ['required', 'string', 'max:120'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        // Close all previous open history rows on the move date so only the new position is "Sekarang"
        $closeDate = $data['tanggal_mulai'];
        $openRows = ArmadaLokasiHistory::where('armada_id', $armada->id)
            ->whereNull('tanggal_selesai')
            ->get();

        foreach ($openRows as $openRow) {
            $startStr = $openRow->tanggal_mulai->toDateString();
            $openRow->update([
                'tanggal_selesai' => $closeDate >= $startStr ? $closeDate : $startStr,
            ]);
        }

        $history = ArmadaLokasiHistory::create([
            'armada_id' => $armada->id,
            'lokasi' => $data['lokasi'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: 'Perpindahan posisi armada',
            'created_by' => $request->user()->id,
        ]);

        // Keep armada current location synced with the latest history record
        $latest = $armada->lokasiHistory()->first();
        if ($latest) {
            $armada->update([
                'lokasi' => $latest->lokasi,
                'lokasi_mulai' => $latest->tanggal_mulai,
                'lokasi_selesai' => $latest->tanggal_selesai,
            ]);
        }

        AuditLog::record('move_armada_position', 'armada', 'ArmadaLokasiHistory', (string) $history->id, null, $data);

        return response()->json(['message' => "Posisi armada {$armada->kode} berhasil dipindahkan ke {$data['lokasi']}.", 'history' => $history], 201);
    }

    public function destroyArmadaHistory(ArmadaLokasiHistory $history): JsonResponse
    {
        $armada = $history->armada;
        $id = (string) $history->id;
        $history->delete();

        if ($armada) {
            $latest = $armada->lokasiHistory()->first();
            $armada->update([
                'lokasi' => $latest?->lokasi,
                'lokasi_mulai' => $latest?->tanggal_mulai,
                'lokasi_selesai' => $latest?->tanggal_selesai,
            ]);
        }

        AuditLog::record('delete_armada_history', 'crew', 'ArmadaLokasiHistory', $id);

        return response()->json(['message' => 'Riwayat lokasi armada dihapus.']);
    }

    public function destroyArmada(Armada $armada): JsonResponse
    {
        $kode = $armada->kode;
        $id = (string) $armada->id;
        $armada->delete();

        AuditLog::record('delete_armada', 'crew', 'Armada', $id, ['kode' => $kode], null);

        return response()->json(['message' => "Armada {$kode} berhasil dihapus."]);
    }

    public function storeProyekStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'unique:proyek_status,kode'],
            'nama' => ['required', 'string', 'max:100', 'unique:proyek_status,nama'],
            'tunjangan_proyek' => ['nullable', 'numeric', 'min:0'],
            'uang_makan_darat' => ['nullable', 'numeric', 'min:0'],
            'uang_makan_laut' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $ps = ProyekStatus::create([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
            'kategori' => 'proyek',
            'tunjangan_proyek' => $data['tunjangan_proyek'] ?? 0,
            'uang_makan_darat' => $data['uang_makan_darat'] ?? 0,
            'uang_makan_laut' => $data['uang_makan_laut'] ?? 0,
            'premi_laut' => 0,
            'uang_makan' => 0,
            'keterangan' => $data['keterangan'] ?? null,
            'is_active' => true,
        ]);

        AuditLog::record('create_proyek', 'crew', 'ProyekStatus', (string) $ps->id, null, $data);

        return response()->json(['message' => 'Master proyek / lokasi berhasil ditambahkan.', 'data' => $ps], 201);
    }

    public function updateProyekStatus(Request $request, ProyekStatus $proyekStatus): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('proyek_status', 'kode')->ignore($proyekStatus->id)],
            'nama' => ['required', 'string', 'max:100', Rule::unique('proyek_status', 'nama')->ignore($proyekStatus->id)],
            'tunjangan_proyek' => ['nullable', 'numeric', 'min:0'],
            'uang_makan_darat' => ['nullable', 'numeric', 'min:0'],
            'uang_makan_laut' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $proyekStatus->only(['kode', 'nama', 'uang_makan_darat', 'uang_makan_laut', 'keterangan']);
        $proyekStatus->update([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
            'tunjangan_proyek' => $data['tunjangan_proyek'] ?? $proyekStatus->tunjangan_proyek ?? 0,
            'uang_makan_darat' => $data['uang_makan_darat'] ?? 0,
            'uang_makan_laut' => $data['uang_makan_laut'] ?? 0,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_proyek', 'crew', 'ProyekStatus', (string) $proyekStatus->id, $old, $data);

        return response()->json(['message' => 'Master proyek / lokasi berhasil diperbarui.']);
    }

    public function destroyProyekStatus(ProyekStatus $proyekStatus): JsonResponse
    {
        $nama = $proyekStatus->nama;
        $id = (string) $proyekStatus->id;
        $proyekStatus->delete();

        AuditLog::record('delete_proyek', 'crew', 'ProyekStatus', $id, ['nama' => $nama], null);

        return response()->json(['message' => "Proyek {$nama} berhasil dihapus."]);
    }

    public function storeLokasi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'unique:lokasi,kode'],
            'nama' => ['required', 'string', 'max:120', 'unique:lokasi,nama'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $data['kode'] = strtoupper(trim($data['kode']));
        $lokasi = Lokasi::create($data);

        AuditLog::record('create_lokasi', 'crew', 'Lokasi', (string) $lokasi->id, null, $data);

        return response()->json(['message' => 'Master lokasi berhasil ditambahkan.', 'lokasi' => $lokasi], 201);
    }

    public function updateLokasi(Request $request, Lokasi $lokasi): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('lokasi', 'kode')->ignore($lokasi->id)],
            'nama' => ['required', 'string', 'max:120', Rule::unique('lokasi', 'nama')->ignore($lokasi->id)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $data['kode'] = strtoupper(trim($data['kode']));
        $old = $lokasi->only(['kode', 'nama', 'keterangan']);
        $lokasi->update($data);

        AuditLog::record('update_lokasi', 'crew', 'Lokasi', (string) $lokasi->id, $old, $data);

        return response()->json(['message' => 'Master lokasi berhasil diperbarui.']);
    }

    public function storeJabatan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ]);

        $nama = trim($data['nama']);
        $existing = Jabatan::whereRaw('LOWER(nama) = ?', [strtolower($nama)])->first();

        if ($existing) {
            return response()->json([
                'message' => "Jabatan {$existing->nama} sudah tersedia dan langsung dipilih.",
                'jabatan' => $existing,
                'list' => Jabatan::orderBy('nama')->get(),
            ]);
        }

        $jabatan = Jabatan::create([
            'nama' => $nama,
            'kategori_cuti' => 'A',
            'extra_cuti_hari' => 1,
        ]);

        AuditLog::record('create_jabatan', 'crew', 'Jabatan', (string) $jabatan->id, null, [
            'nama' => $jabatan->nama,
            'kategori_cuti' => $jabatan->kategori_cuti,
        ]);

        return response()->json([
            'message' => "Jabatan {$jabatan->nama} berhasil ditambahkan.",
            'jabatan' => $jabatan,
            'list' => Jabatan::orderBy('nama')->get(),
        ], 201);
    }

    public function destroyLokasi(Lokasi $lokasi): JsonResponse
    {
        $nama = $lokasi->nama;
        $id = (string) $lokasi->id;
        $lokasi->delete();

        AuditLog::record('delete_lokasi', 'crew', 'Lokasi', $id, ['nama' => $nama], null);

        return response()->json(['message' => "Lokasi {$nama} berhasil dihapus."]);
    }
}
