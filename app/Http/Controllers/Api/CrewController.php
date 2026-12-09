<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Armada;
use App\Models\ArmadaLokasiHistory;
use App\Models\AuditLog;
use App\Models\Crew;
use App\Models\DokumenArmada;
use App\Models\Jabatan;
use App\Models\JenisAset;
use App\Models\Lokasi;
use App\Models\ProyekStatus;
use App\Models\StandarDokumen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CrewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $canViewSensitive = $request->user()->hasPagePermission('slip_gaji', 'view');

        $crews = Crew::with(['jabatan', 'armada', 'proyekStatus'])
            ->orderBy('nama')
            ->get()
            ->map(function (Crew $c) use ($canViewSensitive) {
                $row = [
                    'id' => $c->id,
                    'nik' => $c->nik,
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
                    'cuti_quota' => $c->leaveQuotaForDate(),
                    'is_active' => $c->is_active,
                ];

                if ($canViewSensitive) {
                    $row['gaji_pokok'] = $c->gaji_pokok;
                }

                return $row;
            });

        $proyekMaster = ProyekStatus::where('kategori', 'proyek')->orderBy('nama')->get();

        return response()->json([
            'crews' => $crews,
            'can_view_sensitive' => $canViewSensitive,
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
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:40', 'unique:crews,nik'],
            'nama' => ['required', 'string', 'max:120'],
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'nama_bank' => ['required', 'string', 'max:80'],
            'no_rekening' => ['required', 'string', 'max:60'],
            'nama_pemilik_rekening' => ['required', 'string', 'max:120'],
            'tgl_hired' => ['nullable', 'date'],
            'gaji_pokok' => ['nullable', 'numeric', 'min:0'],
        ]);

        $crew = new Crew([
            'nik' => trim($data['nik']),
            'nama' => trim($data['nama']),
            'jabatan_id' => $data['jabatan_id'],
            'nama_bank' => trim($data['nama_bank']),
            'no_rekening' => trim($data['no_rekening']),
            'nama_pemilik_rekening' => trim($data['nama_pemilik_rekening']),
            'tgl_hired' => $data['tgl_hired'] ?? now()->toDateString(),
            'is_active' => true,
        ]);
        if (isset($data['gaji_pokok'])) {
            $crew->setGajiPokokValue($data['gaji_pokok']);
        }
        $crew->save();

        AuditLog::record('create_crew', 'crew', 'Crew', (string) $crew->id, null, ['nik' => $crew->nik, 'nama' => $crew->nama]);

        return response()->json(['message' => 'Data crew berhasil ditambahkan.', 'id' => $crew->id], 201);
    }

    public function update(Request $request, Crew $crew): JsonResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:40', Rule::unique('crews', 'nik')->ignore($crew->id)],
            'nama' => ['required', 'string', 'max:120'],
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'nama_bank' => ['required', 'string', 'max:80'],
            'no_rekening' => ['required', 'string', 'max:60'],
            'nama_pemilik_rekening' => ['required', 'string', 'max:120'],
            'tgl_hired' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $crew->only(['nik', 'nama', 'jabatan_id', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening', 'tgl_hired']);

        $crew->fill([
            'nik' => trim($data['nik']),
            'nama' => trim($data['nama']),
            'jabatan_id' => $data['jabatan_id'],
            'nama_bank' => trim($data['nama_bank']),
            'no_rekening' => trim($data['no_rekening']),
            'nama_pemilik_rekening' => trim($data['nama_pemilik_rekening']),
            'tgl_hired' => $data['tgl_hired'] ?? $crew->tgl_hired,
        ]);
        if (array_key_exists('is_active', $data)) {
            $crew->is_active = (bool) $data['is_active'];
        }
        $crew->save();

        AuditLog::record('update_crew', 'crew', 'Crew', (string) $crew->id, $old, $crew->only(['nik', 'nama', 'jabatan_id', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening']));

        return response()->json(['message' => 'Data crew berhasil diperbarui.']);
    }

    public function toggleActive(Crew $crew): JsonResponse
    {
        $old = ['is_active' => (bool) $crew->is_active];
        $newStatus = ! $crew->is_active;
        $crew->update(['is_active' => $newStatus]);

        AuditLog::record('toggle_crew_active', 'crew', 'Crew', (string) $crew->id, $old, ['is_active' => $newStatus]);

        $msg = $newStatus
            ? "Crew {$crew->nama} diaktifkan kembali."
            : "Crew {$crew->nama} dinonaktifkan (Not Recruited).";

        return response()->json(['message' => $msg, 'is_active' => $newStatus]);
    }

    public function destroy(Crew $crew): JsonResponse
    {
        $nama = $crew->nama;
        $id = (string) $crew->id;
        $crew->delete();

        AuditLog::record('delete_crew', 'crew', 'Crew', $id, ['nama' => $nama], null);

        return response()->json(['message' => "Crew {$nama} berhasil dihapus."]);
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
        ]);

        $armada = Armada::create(collect($data)->except('keterangan')->all());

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
            'tunjangan_proyek' => ['required', 'numeric', 'min:0'],
            'uang_makan_darat' => ['nullable', 'numeric', 'min:0'],
            'uang_makan_laut' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $ps = ProyekStatus::create([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
            'kategori' => 'proyek',
            'tunjangan_proyek' => $data['tunjangan_proyek'],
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
            'tunjangan_proyek' => ['required', 'numeric', 'min:0'],
            'uang_makan_darat' => ['nullable', 'numeric', 'min:0'],
            'uang_makan_laut' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $proyekStatus->only(['kode', 'nama', 'tunjangan_proyek', 'uang_makan_darat', 'uang_makan_laut', 'keterangan']);
        $proyekStatus->update([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
            'tunjangan_proyek' => $data['tunjangan_proyek'],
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

    public function destroyLokasi(Lokasi $lokasi): JsonResponse
    {
        $nama = $lokasi->nama;
        $id = (string) $lokasi->id;
        $lokasi->delete();

        AuditLog::record('delete_lokasi', 'crew', 'Lokasi', $id, ['nama' => $nama], null);

        return response()->json(['message' => "Lokasi {$nama} berhasil dihapus."]);
    }
}
