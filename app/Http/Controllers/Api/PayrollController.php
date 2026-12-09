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
        $periodes = PeriodeCutoff::orderByDesc('tanggal_mulai')->get();

        $periodeId = $request->integer('periode_id');
        $activePeriode = $periodeId > 0
            ? $periodes->firstWhere('id', $periodeId)
            : $periodes->first();

        $absensiByCrew = collect();
        $cutiByCrew = collect();
        if ($activePeriode) {
            $absensiByCrew = AbsensiHarian::with('proyekStatus')
                ->whereDate('tanggal', '>=', $activePeriode->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $activePeriode->tanggal_selesai->toDateString())
                ->where('is_approved', true)
                ->whereIn('status_kehadiran', ['hadir', 'rumah'])
                ->get()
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

        $crewSettings = Crew::with(['jabatan', 'armada', 'proyekStatus', 'tunjanganTambahan'])
            ->where('is_active', true)
            ->orderBy('nama')
            ->get()
            ->map(function (Crew $c) use ($absensiByCrew) {
                $gajiPokok = $c->gaji_pokok;
                $crewAbs = $absensiByCrew->get($c->id) ?? collect();
                $totalHariHadir = min(30, $crewAbs->count());

                $proyekItems = $crewAbs
                    ->map(fn ($a) => $a->proyekStatus ?? $c->proyekStatus)
                    ->filter()
                    ->groupBy('id')
                    ->map(function ($proyekGroup) {
                        $proyek = $proyekGroup->first();
                        $hari = min(30, $proyekGroup->count());
                        $tarifBulanan = (float) $proyek->tunjangan_proyek;
                        $tarif = $tarifBulanan / 30;

                        return [
                            'proyek_status_id' => $proyek->id,
                            'kode' => $proyek->kode ?: strtoupper(mb_substr($proyek->nama, 0, 1)),
                            'nama' => $proyek->nama,
                            'hari' => $hari,
                            'tarif_bulanan' => $tarifBulanan,
                            'tarif_harian' => round($tarif),
                            'subtotal' => round($hari * $tarif),
                        ];
                    })
                    ->values();

                return [
                    'id' => $c->id,
                    'nik' => $c->nik,
                    'nama' => $c->nama,
                    'jabatan' => $c->jabatan?->nama,
                    'armada_id' => $c->armada_id,
                    'armada_kode' => $c->armada?->kode,
                    'armada_nama' => $c->armada?->nama,
                    'gaji_pokok' => $gajiPokok,
                    'upah_harian' => round($gajiPokok / 30, 2),
                    'bpjs_tk' => (float) ($c->bpjs_tk ?? 0),
                    'bpjs_kes' => (float) ($c->bpjs_kes ?? 0),
                    'absensi_summary' => [
                        'total_hari_hadir' => $totalHariHadir,
                        'proyek_items' => $proyekItems,
                        'total_tunjangan_proyek' => $proyekItems->sum('subtotal'),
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

        return response()->json([
            'periodes' => $periodes,
            'active_periode_id' => $activePeriode?->id,
            'slips' => SlipGaji::with(['crew.jabatan', 'crew.armada', 'periode', 'details'])->orderByDesc('id')->get(),
            'kasbon' => Kasbon::with('crew:id,nama')->orderByDesc('tanggal')->limit(50)->get(),
            'cicilan' => Cicilan::with('crew:id,nama')->where('is_active', true)->get(),
            'claim' => Claim::with('crew:id,nama')->orderByDesc('tanggal')->limit(50)->get(),
            'potongan_cuti' => PotonganCuti::with('crew:id,nama')->orderByDesc('tanggal')->limit(50)->get(),
            'cuti_absensi' => $cutiAbsensi,
            'uang_makan' => UangMakanCrew::with(['periode:id,nama', 'crew:id,nik,nama', 'proyekStatus:id,kode,nama,uang_makan_darat,uang_makan_laut'])
                ->orderByDesc('id')
                ->limit(100)
                ->get(),
            'crews' => Crew::where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
            'armada' => Armada::orderBy('kode')->get(['id', 'kode', 'nama', 'lokasi']),
            'proyek_master' => $proyekMaster,
            'crew_settings' => $crewSettings,
        ]);
    }

    public function saveCrewMaster(Request $request, Crew $crew): JsonResponse
    {
        $data = $request->validate([
            'tunjangan_tambahan' => ['present', 'array'],
            'tunjangan_tambahan.*.nama' => ['required', 'string', 'max:120'],
            'tunjangan_tambahan.*.nominal' => ['required', 'numeric', 'min:0'],
            'tunjangan_tambahan.*.tipe' => ['required', 'in:per_periode,per_hari'],
            'tunjangan_tambahan.*.is_active' => ['required', 'boolean'],
        ]);

        // Replace additional allowances cleanly (Gaji Pokok is read-only/disabled here)
        $crew->tunjanganTambahan()->delete();
        foreach ($data['tunjangan_tambahan'] as $tt) {
            $nama = trim($tt['nama']);
            if ($nama === '') {
                continue;
            }
            CrewTunjangan::create([
                'crew_id' => $crew->id,
                'nama' => $nama,
                'nominal' => $tt['nominal'],
                'tipe' => $tt['tipe'],
                'is_active' => (bool) $tt['is_active'],
            ]);
        }

        AuditLog::record('update_crew_tunjangan', 'penggajian', 'Crew', (string) $crew->id, null, [
            'crew' => $crew->nama,
            'tunjangan_count' => count($data['tunjangan_tambahan']),
        ]);

        return response()->json(['message' => "Tunjangan untuk {$crew->nama} berhasil disimpan."]);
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

        return response()->json(['message' => 'Potongan cuti dicatat.', 'data' => $cuti], 201);
    }

    public function destroyPotonganCuti(PotonganCuti $potonganCuti): JsonResponse
    {
        $id = (string) $potonganCuti->id;
        $potonganCuti->delete();
        AuditLog::record('delete_potongan_cuti', 'penggajian', 'PotonganCuti', $id);

        return response()->json(['message' => 'Data potongan cuti dihapus.']);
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

        AuditLog::record('create_uang_makan', 'penggajian', 'UangMakanCrew', implode(',', $crewIds), null, [
            'tanggal_mulai' => $tglMulai->toDateString(),
            'tanggal_selesai' => $tglSelesai->toDateString(),
            'crew_count' => count($crewIds),
            'lokasi' => $lokasi->nama,
            'jenis' => $data['jenis'],
            'jumlah_hari' => $jumlahHari,
            'tarif' => $tarif,
            'total_per_crew' => $total,
        ]);

        return response()->json([
            'message' => 'Uang makan berhasil dicatat untuk ' . count($crewIds) . ' crew.',
        ], 201);
    }

    public function destroyUangMakan(UangMakanCrew $uangMakan): JsonResponse
    {
        $id = (string) $uangMakan->id;
        $uangMakan->delete();
        AuditLog::record('delete_uang_makan', 'penggajian', 'UangMakanCrew', $id);

        return response()->json(['message' => 'Data uang makan dihapus.']);
    }

    public function storePeriode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $periode = PeriodeCutoff::create($data + ['status' => 'open']);

        return response()->json(['message' => 'Periode cut off dibuat.', 'periode' => $periode], 201);
    }

    public function updatePeriode(Request $request, PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status === 'closed') {
            return response()->json(['message' => 'Periode cut off yang sudah ditutup dan terkunci tidak dapat diubah.'], 422);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $old = $periode->only(['nama', 'tanggal_mulai', 'tanggal_selesai']);
        $periode->update($data);

        AuditLog::record('update_periode', 'penggajian', 'PeriodeCutoff', (string) $periode->id, $old, $data);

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
            'keterangan' => ['nullable', 'string', 'max:255'],
            'periode_cutoff_id' => ['nullable', 'exists:periode_cutoff,id'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $perBulan = round(((float) $data['nominal']) / $cicilan);

        $kasbon = Kasbon::create($data + [
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => 0,
            'nominal_per_bulan' => $perBulan,
            'created_by' => $request->user()->id,
        ]);
        AuditLog::record('create_kasbon', 'penggajian', 'Kasbon', (string) $kasbon->id, null, $data + ['nominal_per_bulan' => $perBulan]);

        return response()->json(['message' => "Kasbon dicatat ({$cicilan}x cicilan @ Rp " . number_format($perBulan, 0, ',', '.') . '/bln).', 'kasbon' => $kasbon], 201);
    }

    public function updateKasbon(Request $request, Kasbon $kasbon): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_cicilan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $perBulan = round(((float) $data['nominal']) / $cicilan);
        $old = $kasbon->only(['crew_id', 'tanggal', 'nominal', 'jumlah_cicilan', 'nominal_per_bulan', 'keterangan']);

        $kasbon->update([
            'crew_id' => $data['crew_id'],
            'tanggal' => $data['tanggal'],
            'nominal' => $data['nominal'],
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => min((int) ($kasbon->cicilan_terbayar ?? 0), $cicilan),
            'nominal_per_bulan' => $perBulan,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_kasbon', 'penggajian', 'Kasbon', (string) $kasbon->id, $old, $data + ['nominal_per_bulan' => $perBulan]);

        return response()->json([
            'message' => "Kasbon diperbarui ({$cicilan}x cicilan @ Rp " . number_format($perBulan, 0, ',', '.') . '/bln).',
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
            'keterangan' => ['nullable', 'string', 'max:255'],
            'periode_cutoff_id' => ['nullable', 'exists:periode_cutoff,id'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $perBulan = round(((float) $data['nominal']) / $cicilan);

        $claim = Claim::create($data + [
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => 0,
            'nominal_per_bulan' => $perBulan,
            'created_by' => $request->user()->id,
        ]);
        AuditLog::record('create_claim', 'penggajian', 'Claim', (string) $claim->id, null, $data + ['nominal_per_bulan' => $perBulan]);

        return response()->json(['message' => "Klaim dicatat ({$cicilan}x cicilan @ Rp " . number_format($perBulan, 0, ',', '.') . '/bln).', 'claim' => $claim], 201);
    }

    public function updateClaim(Request $request, Claim $claim): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'exists:crews,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'jumlah_cicilan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $cicilan = max(1, (int) ($data['jumlah_cicilan'] ?? 1));
        $perBulan = round(((float) $data['nominal']) / $cicilan);
        $old = $claim->only(['crew_id', 'tanggal', 'nominal', 'jumlah_cicilan', 'nominal_per_bulan', 'keterangan']);

        $claim->update([
            'crew_id' => $data['crew_id'],
            'tanggal' => $data['tanggal'],
            'nominal' => $data['nominal'],
            'jumlah_cicilan' => $cicilan,
            'cicilan_terbayar' => min((int) ($claim->cicilan_terbayar ?? 0), $cicilan),
            'nominal_per_bulan' => $perBulan,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        AuditLog::record('update_claim', 'penggajian', 'Claim', (string) $claim->id, $old, $data + ['nominal_per_bulan' => $perBulan]);

        return response()->json([
            'message' => "Klaim diperbarui ({$cicilan}x cicilan @ Rp " . number_format($perBulan, 0, ',', '.') . '/bln).',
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

        return response()->json(['message' => 'Cicilan crew berhasil dicatat.', 'cicilan' => $cicilan], 201);
    }

    public function destroyKasbon(Kasbon $kasbon): JsonResponse
    {
        $id = (string) $kasbon->id;
        $kasbon->delete();
        AuditLog::record('delete_kasbon', 'penggajian', 'Kasbon', $id);

        return response()->json(['message' => 'Data kasbon dihapus.']);
    }

    public function destroyCicilan(Cicilan $cicilan): JsonResponse
    {
        $id = (string) $cicilan->id;
        $cicilan->delete();
        AuditLog::record('delete_cicilan', 'penggajian', 'Cicilan', $id);

        return response()->json(['message' => 'Data cicilan dihapus.']);
    }

    public function destroyClaim(Claim $claim): JsonResponse
    {
        $id = (string) $claim->id;
        $claim->delete();
        AuditLog::record('delete_claim', 'penggajian', 'Claim', $id);

        return response()->json(['message' => 'Data claim dihapus.']);
    }

    public function generateSlips(Request $request, PeriodeCutoff $periode): JsonResponse
    {
        if ($periode->status === 'closed') {
            return response()->json(['message' => 'Periode cut off sudah ditutup dan terkunci.'], 422);
        }

        $mulaiStr = $periode->tanggal_mulai->toDateString();
        $selesaiStr = $periode->tanggal_selesai->toDateString();

        $crews = Crew::with(['proyekStatus', 'proyekTunjangan', 'tunjanganTambahan'])->where('is_active', true)->get();
        $generated = 0;

        foreach ($crews as $crew) {
            $gajiPokok = $crew->gaji_pokok;
            // Upah harian SELALU gaji_pokok / 30 (terlepas bulan 28/29/30/31 hari)
            $upahHarian = $gajiPokok / 30;

            // Crew status 'hadir' maupun 'rumah' tetap dihitung upah harian & tunjangan proyek sesuai lokasi penempatannya
            $absensiApproved = AbsensiHarian::with('proyekStatus')
                ->where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->whereIn('status_kehadiran', ['hadir', 'rumah'])
                ->get();

            // Hitung absensi cuti approved pada periode ini & cek jatah cuti 6 hari per siklus 6 bulan (dari tgl_hired)
            $hariCuti = AbsensiHarian::where('crew_id', $crew->id)
                ->whereDate('tanggal', '>=', $mulaiStr)
                ->whereDate('tanggal', '<=', $selesaiStr)
                ->where('is_approved', true)
                ->where('status_kehadiran', 'cuti')
                ->count();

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

            // Hari hadir (untuk Tunjangan Proyek & Tunjangan Prorata — hari cuti tidak mendapat tunjangan!)
            $hariKerja = min(30, $absensiApproved->count());
            // Hari upah pokok: hari hadir + cuti dalam jatah 6 hari/6 bulan (maks 30 hari)
            $hariKerjaUpah = min(30, $hariKerja + $hariCutiDalamJatah);
            $upahDibayar = round($upahHarian * $hariKerjaUpah);

            $pendapatanDetails = [
                [
                    'jenis' => 'pendapatan',
                    'komponen' => "Upah Harian ({$hariKerjaUpah}/30 hr)",
                    'nominal' => $upahDibayar,
                ],
            ];

            // Tunjangan proyek otomatis dari absensi approved di masing-masing lokasi (termasuk status 'rumah' sesuai lokasi)
            $byProject = $absensiApproved
                ->map(fn ($a) => $a->proyekStatus ?? $crew->proyekStatus)
                ->filter()
                ->groupBy('id');

            foreach ($byProject as $proyekGroup) {
                $proyek = $proyekGroup->first();
                $tarifHarian = ((float) $proyek->tunjangan_proyek) / 30;
                $hariProyek = min(30, $proyekGroup->count());
                $subtotalProyek = round($hariProyek * $tarifHarian);

                if ($subtotalProyek > 0) {
                    $pendapatanDetails[] = [
                        'jenis' => 'pendapatan',
                        'komponen' => "Tunjangan Proyek {$proyek->nama} ({$hariProyek} hr)",
                        'nominal' => $subtotalProyek,
                    ];
                }
            }

            // Tunjangan Kinerja, Tunjangan Komunikasi, & Tunjangan Lain per crew
            // Cuti otomatis memotong setiap tunjangan per hari (÷ 30 × hari cuti)!
            $totalTunjanganTetapBulanan = 0.0;
            foreach ($crew->tunjanganTambahan->where('is_active', true) as $tunj) {
                $nom = (float) $tunj->nominal;
                if ($nom <= 0) {
                    continue;
                }

                if ($tunj->tipe === 'per_hari') {
                    // Sudah hanya menghitung hari hadir/rumah (hari cuti otomatis tidak dibayar)
                    $sub = round(($nom / 30) * $hariKerja);
                    $label = "{$tunj->nama} ({$hariKerja}/30 hr)";
                } else {
                    $sub = round($nom);
                    $label = $tunj->nama;
                    $totalTunjanganTetapBulanan += $nom;
                }

                $pendapatanDetails[] = [
                    'jenis' => 'pendapatan',
                    'komponen' => $label,
                    'nominal' => $sub,
                ];
            }

            $totalPendapatan = collect($pendapatanDetails)->sum('nominal');

            $bpjsTk = (float) ($crew->bpjs_tk ?? 0);
            $bpjsKes = (float) ($crew->bpjs_kes ?? 0);
            $pph = round($gajiPokok * 0.02);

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
                $potonganBln = $k->nominal_per_bulan !== null
                    ? (float) $k->nominal_per_bulan
                    : round(((float) $k->nominal) / $totalCicilan);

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
                $potonganBln = $cl->nominal_per_bulan !== null
                    ? (float) $cl->nominal_per_bulan
                    : round(((float) $cl->nominal) / $totalCicilan);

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

            // Potongan Cuti Tunjangan: setiap hari cuti memotong tunjangan tetap per hari (nominal ÷ 30 × hari cuti)
            $potonganTunjanganCuti = $hariCuti > 0 && $totalTunjanganTetapBulanan > 0
                ? round(($totalTunjanganTetapBulanan / 30) * $hariCuti)
                : 0.0;

            $cutiManual = (float) PotonganCuti::where('crew_id', $crew->id)
                ->where(fn ($q) => $q->where('periode_cutoff_id', $periode->id)->orWhere(fn ($dq) => $dq->whereDate('tanggal', '>=', $mulaiStr)->whereDate('tanggal', '<=', $selesaiStr)))
                ->sum('nominal');

            $pengurangDetails = [
                ['jenis' => 'pengurang', 'komponen' => 'BPJS TK', 'nominal' => $bpjsTk],
                ['jenis' => 'pengurang', 'komponen' => 'BPJS Kesehatan', 'nominal' => $bpjsKes],
                ['jenis' => 'pengurang', 'komponen' => 'Kasbon', 'nominal' => $kasbonLangsungTotal],
                ['jenis' => 'pengurang', 'komponen' => 'Klaim', 'nominal' => $claimLangsungTotal],
            ];

            // Baris Cicilan hanya muncul jika cicilan yang dipilih > 1 bulan dan masih dalam masa cicilan (ke <= jumlah_cicilan)
            foreach ($kasbonCicilanItems as $item) {
                $pengurangDetails[] = $item;
            }
            foreach ($claimCicilanItems as $item) {
                $pengurangDetails[] = $item;
            }

            if ($potonganTunjanganCuti > 0) {
                $pengurangDetails[] = [
                    'jenis' => 'pengurang',
                    'komponen' => "Potongan Cuti Tunjangan ({$hariCuti}/30 hr)",
                    'nominal' => $potonganTunjanganCuti,
                ];
            }
            if ($cutiManual > 0) {
                $pengurangDetails[] = [
                    'jenis' => 'pengurang',
                    'komponen' => 'Potongan Cuti (Manual)',
                    'nominal' => $cutiManual,
                ];
            }
            if ($potonganTunjanganCuti <= 0 && $cutiManual <= 0) {
                $pengurangDetails[] = [
                    'jenis' => 'pengurang',
                    'komponen' => 'Potongan Cuti',
                    'nominal' => 0,
                ];
            }

            $pengurangDetails[] = ['jenis' => 'pengurang', 'komponen' => 'PPh', 'nominal' => $pph];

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

        AuditLog::record('generate_slip_gaji', 'penggajian', 'PeriodeCutoff', (string) $periode->id, null, ['slips' => $generated]);

        return response()->json(['message' => "{$generated} slip gaji berhasil dihitung (upah harian = gaji pokok / 30 + tunjangan proyek per hari lokasi + tunjangan tambahan)."]);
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
