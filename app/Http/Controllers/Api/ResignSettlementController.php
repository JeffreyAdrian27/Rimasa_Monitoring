<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarian;
use App\Models\Armada;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\Crew;
use App\Models\Kasbon;
use App\Models\PeriodeCutoff;
use App\Models\ResignSettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ResignSettlementController extends Controller
{
    public function index(): JsonResponse
    {
        $lastClosed = PeriodeCutoff::where('status', 'closed')->orderByDesc('tanggal_selesai')->first();
        $defaultMulai = $lastClosed
            ? $lastClosed->tanggal_selesai->copy()->addDay()->toDateString()
            : Carbon::today()->startOfMonth()->toDateString();

        $settlements = ResignSettlement::with(['crew.jabatan', 'crew.armada.jenisAset', 'crew.tunjanganTambahan'])
            ->orderByDesc('id')
            ->get()
            ->each(fn (ResignSettlement $s) => $s->crew?->append('gaji_pokok'));

        $crews = Crew::with(['jabatan:id,nama', 'armada:id,kode,nama'])
            ->where('is_active', false)
            ->whereNotNull('tgl_resign')
            ->orderByDesc('tgl_resign')
            ->orderBy('nama')
            ->get()
            ->map(fn (Crew $c) => [
                'id' => $c->id,
                'pin' => $c->pin,
                'nik' => $c->nik,
                'nama' => $c->nama,
                'jabatan' => $c->jabatan?->nama,
                'armada' => $c->armada ? "{$c->armada->kode} - {$c->armada->nama}" : 'Rumah / HO',
                'is_active' => (bool) $c->is_active,
                'tgl_resign' => $c->tgl_resign?->toDateString(),
                'catatan_resign' => $c->catatan_resign,
            ]);

        return response()->json([
            'settlements' => $settlements,
            'crews' => $crews,
            'armada' => Armada::whereHas('jenisAset', fn ($q) => $q->where('kategori', 'kapal'))
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama', 'lokasi']),
            'default_periode_mulai' => $defaultMulai,
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'integer', 'exists:crews,id'],
            'tanggal_resign' => ['required', 'date'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
        ]);

        $crew = Crew::with(['jabatan', 'armada', 'proyekStatus', 'tunjanganTambahan'])->findOrFail($data['crew_id']);
        if ($crew->is_active || ! $crew->tgl_resign) {
            return response()->json([
                'message' => "Crew {$crew->nama} belum berstatus Resign. Tandai Resign terlebih dahulu di menu Master Crew.",
            ], 422);
        }
        $calc = $this->calculateSettlement($crew, $data['periode_mulai'], $data['periode_selesai']);

        return response()->json([
            'crew' => [
                'id' => $crew->id,
                'nik' => $crew->nik,
                'nama' => $crew->nama,
                'jabatan' => $crew->jabatan?->nama,
                'armada' => $crew->armada ? "{$crew->armada->kode} - {$crew->armada->nama}" : 'Rumah / HO',
                'nama_bank' => $crew->nama_bank,
                'no_rekening' => $crew->no_rekening,
                'nama_pemilik_rekening' => $crew->nama_pemilik_rekening,
            ],
            'calculation' => $calc,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crew_id' => ['required', 'integer', 'exists:crews,id'],
            'tanggal_resign' => ['required', 'date'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'settle_now' => ['sometimes', 'boolean'],
        ]);

        $crew = Crew::with(['jabatan', 'armada', 'proyekStatus', 'tunjanganTambahan'])->findOrFail($data['crew_id']);
        if ($crew->is_active || ! $crew->tgl_resign) {
            return response()->json([
                'message' => "Crew {$crew->nama} belum berstatus Resign. Tandai Resign terlebih dahulu di menu Master Crew.",
            ], 422);
        }
        $calc = $this->calculateSettlement($crew, $data['periode_mulai'], $data['periode_selesai']);

        // Pastikan crew berstatus resign & nonaktif agar tidak ikut slip gaji crew aktif
        $crew->update([
            'is_active' => false,
            'tgl_resign' => $data['tanggal_resign'],
            'catatan_resign' => $data['catatan'] ?? $crew->catatan_resign,
        ]);
        PayrollController::removeDraftSlipsForCrew($crew->id);

        $settlement = ResignSettlement::create([
            'crew_id' => $crew->id,
            'tanggal_resign' => $data['tanggal_resign'],
            'periode_mulai' => $data['periode_mulai'],
            'periode_selesai' => $data['periode_selesai'],
            'hari_kerja' => $calc['hari_kerja'],
            'total_pendapatan' => $calc['total_pendapatan'],
            'total_pengurang' => $calc['total_pengurang'],
            'gaji_bersih' => $calc['gaji_bersih'],
            'kurang_bayar_crew' => $calc['kurang_bayar_crew'],
            'status' => 'draft',
            'catatan' => $data['catatan'] ?? null,
            'details' => $calc['details'],
            'created_by' => $request->user()->id,
        ]);

        if (! empty($data['settle_now'])) {
            $this->finalizeSettlement($settlement);
        }

        AuditLog::record('create_resign_settlement', 'penggajian', 'ResignSettlement', (string) $settlement->id, null, [
            'crew' => $crew->nama,
            'tanggal_resign' => $data['tanggal_resign'],
            'status' => $settlement->status,
            'gaji_bersih' => $settlement->gaji_bersih,
        ]);

        return response()->json([
            'message' => $settlement->status === 'settled'
                ? "Final Settlement untuk {$crew->nama} disahkan & seluruh sisa Kasbon/Klaim ditandai Lunas."
                : "Draft Final Settlement untuk {$crew->nama} berhasil dibuat.",
            'data' => $settlement->load(['crew.jabatan', 'crew.armada']),
        ], 201);
    }

    public function settle(ResignSettlement $settlement): JsonResponse
    {
        if ($settlement->status === 'settled') {
            return response()->json(['message' => 'Final Settlement ini sudah disahkan sebelumnya.'], 422);
        }

        $this->finalizeSettlement($settlement);

        AuditLog::record('settle_resign_settlement', 'penggajian', 'ResignSettlement', (string) $settlement->id, ['status' => 'draft'], ['status' => 'settled']);

        return response()->json([
            'message' => 'Final Settlement disahkan. Seluruh sisa Kasbon & Klaim crew ini telah ditandai Lunas.',
            'data' => $settlement->fresh(['crew.jabatan', 'crew.armada']),
        ]);
    }

    public function recordDirectPayment(Request $request, ResignSettlement $settlement): JsonResponse
    {
        $kurangBayar = (float) ($settlement->kurang_bayar_crew ?? 0);
        $sudahBayar = (float) ($settlement->kurang_bayar_terbayar ?? 0);
        $sisaTagihan = max(0.0, $kurangBayar - $sudahBayar);

        if ($kurangBayar <= 0 || $sisaTagihan <= 0) {
            return response()->json(['message' => 'Tidak ada sisa tagihan kurang bayar untuk settlement ini.'], 422);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'min:1', 'max:' . $sisaTagihan],
            'metode' => ['required', 'in:Tunai,Transfer'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        // Jika settlement masih draft, sahkan sekalian saat pembayaran langsung dicatat
        if ($settlement->status === 'draft') {
            $this->finalizeSettlement($settlement);
            $settlement->refresh();
        }

        $riwayat = is_array($settlement->pembayaran_langsung) ? $settlement->pembayaran_langsung : [];
        $riwayat[] = [
            'tanggal' => $data['tanggal'],
            'nominal' => (float) $data['nominal'],
            'metode' => $data['metode'],
            'keterangan' => isset($data['keterangan']) ? trim((string) $data['keterangan']) : '',
            'dicatat_oleh' => $request->user()->name ?? $request->user()->username,
            'dicatat_pada' => now()->toDateTimeString(),
        ];

        $totalTerbayarBaru = min($kurangBayar, round($sudahBayar + (float) $data['nominal'], 2));
        $settlement->update([
            'kurang_bayar_terbayar' => $totalTerbayarBaru,
            'pembayaran_langsung' => $riwayat,
        ]);

        AuditLog::record('pay_resign_settlement', 'penggajian', 'ResignSettlement', (string) $settlement->id, [
            'kurang_bayar_terbayar' => $sudahBayar,
        ], [
            'kurang_bayar_terbayar' => $totalTerbayarBaru,
            'nominal' => (float) $data['nominal'],
            'metode' => $data['metode'],
        ]);

        $sisaBaru = max(0.0, $kurangBayar - $totalTerbayarBaru);

        return response()->json([
            'message' => $sisaBaru <= 0
                ? 'Pembayaran langsung dicatat. Sisa tagihan crew resign ini telah LUNAS.'
                : 'Pembayaran langsung dicatat. Sisa tagihan tinggal Rp ' . number_format($sisaBaru, 0, ',', '.') . '.',
            'data' => $settlement->fresh(['crew.jabatan', 'crew.armada']),
        ]);
    }

    public function cancel(ResignSettlement $settlement): JsonResponse
    {
        $crew = $settlement->crew;

        if ($settlement->status === 'settled') {
            $details = $settlement->details ?? [];
            $prevKasbon = $details['prev_kasbon_terbayar'] ?? [];
            $prevClaim = $details['prev_claim_terbayar'] ?? [];

            foreach ($details['settled_kasbon_ids'] ?? [] as $kid) {
                $k = Kasbon::find($kid);
                if ($k) {
                    $k->update(['cicilan_terbayar' => (int) ($prevKasbon[$kid] ?? 0)]);
                }
            }

            foreach ($details['settled_claim_ids'] ?? [] as $cid) {
                $cl = Claim::find($cid);
                if ($cl) {
                    $cl->update(['cicilan_terbayar' => (int) ($prevClaim[$cid] ?? 0)]);
                }
            }
        }

        $settlementId = (string) $settlement->id;
        $settlement->delete();

        if ($crew) {
            $crew->update([
                'is_active' => true,
                'tgl_resign' => null,
                'catatan_resign' => null,
            ]);
            PayrollController::recalculateOpenGeneratedPeriodes([$crew->id]);
        }

        AuditLog::record('cancel_resign_settlement', 'penggajian', 'ResignSettlement', $settlementId, null, [
            'crew' => $crew?->nama,
            'action' => 'cancelled_and_reactivated',
        ]);

        return response()->json([
            'message' => 'Resign dibatalkan. Final Settlement dihapus, status Kasbon/Klaim dikembalikan, dan crew aktif kembali.',
        ]);
    }

    public function cancelCrewResign(Crew $crew): JsonResponse
    {
        if ($crew->is_active || ! $crew->tgl_resign) {
            return response()->json(['message' => 'Crew ini tidak berstatus Resign.'], 422);
        }

        $hasSettled = ResignSettlement::where('crew_id', $crew->id)->exists();
        if ($hasSettled) {
            return response()->json([
                'message' => 'Crew ini sudah memiliki data Final Settlement. Gunakan tombol Batal Resign pada baris tabel di bawah.',
            ], 422);
        }

        $crew->update([
            'is_active' => true,
            'tgl_resign' => null,
            'catatan_resign' => null,
        ]);

        AuditLog::record('cancel_resign_crew', 'penggajian', 'Crew', (string) $crew->id, ['is_active' => false], ['is_active' => true]);
        PayrollController::recalculateOpenGeneratedPeriodes([$crew->id]);

        return response()->json([
            'message' => "Resign untuk {$crew->nama} dibatalkan dan crew aktif kembali.",
        ]);
    }

    public function destroy(ResignSettlement $settlement): JsonResponse
    {
        if ($settlement->status === 'settled') {
            return response()->json(['message' => 'Final Settlement yang sudah disahkan tidak dapat dihapus.'], 422);
        }

        $id = (string) $settlement->id;
        $settlement->delete();
        AuditLog::record('delete_resign_settlement', 'penggajian', 'ResignSettlement', $id);

        return response()->json(['message' => 'Draft Final Settlement dihapus.']);
    }

    private function finalizeSettlement(ResignSettlement $settlement): void
    {
        $details = $settlement->details ?? [];
        $kasbonIds = $details['settled_kasbon_ids'] ?? [];
        $claimIds = $details['settled_claim_ids'] ?? [];

        $prevKasbon = [];
        if (! empty($kasbonIds)) {
            $kasbons = Kasbon::whereIn('id', $kasbonIds)->get();
            foreach ($kasbons as $k) {
                $prevKasbon[$k->id] = (int) ($k->cicilan_terbayar ?? 0);
                $k->update(['cicilan_terbayar' => max(1, (int) ($k->jumlah_cicilan ?? 1))]);
            }
        }

        $prevClaim = [];
        if (! empty($claimIds)) {
            $claims = Claim::whereIn('id', $claimIds)->get();
            foreach ($claims as $cl) {
                $prevClaim[$cl->id] = (int) ($cl->cicilan_terbayar ?? 0);
                $cl->update(['cicilan_terbayar' => max(1, (int) ($cl->jumlah_cicilan ?? 1))]);
            }
        }

        $details['prev_kasbon_terbayar'] = $prevKasbon;
        $details['prev_claim_terbayar'] = $prevClaim;

        $settlement->crew()->update([
            'is_active' => false,
            'tgl_resign' => $settlement->tanggal_resign->toDateString(),
        ]);

        $settlement->update([
            'status' => 'settled',
            'settled_at' => now(),
            'details' => $details,
        ]);
    }

    private function calculateSettlement(Crew $crew, string $mulaiStr, string $selesaiStr): array
    {
        $gajiPokok = $crew->gaji_pokok;
        $upahHarian = $gajiPokok / 30;

        $absensiApproved = AbsensiHarian::with('proyekStatus')
            ->where('crew_id', $crew->id)
            ->whereDate('tanggal', '>=', $mulaiStr)
            ->whereDate('tanggal', '<=', $selesaiStr)
            ->where('is_approved', true)
            ->whereIn('status_kehadiran', ['hadir', 'rumah'])
            ->get();

        $hariStandby = AbsensiHarian::where('crew_id', $crew->id)
            ->whereDate('tanggal', '>=', $mulaiStr)
            ->whereDate('tanggal', '<=', $selesaiStr)
            ->where('is_approved', true)
            ->where('status_kehadiran', 'standby')
            ->count();

        $absensiHoApproved = AbsensiHarian::where('crew_id', $crew->id)
            ->whereDate('tanggal', '>=', $mulaiStr)
            ->whereDate('tanggal', '<=', $selesaiStr)
            ->where('is_approved', true)
            ->where('status_kehadiran', 'ho')
            ->get(['id', 'menit_terlambat']);
        $hariHoRaw = $absensiHoApproved->count();
        $totalMenitTerlambatHo = (int) $absensiHoApproved->sum('menit_terlambat');

        $hariCuti = AbsensiHarian::where('crew_id', $crew->id)
            ->whereDate('tanggal', '>=', $mulaiStr)
            ->whereDate('tanggal', '<=', $selesaiStr)
            ->where('is_approved', true)
            ->where('status_kehadiran', 'cuti')
            ->count();

        $hariAlfaEksplisit = AbsensiHarian::where('crew_id', $crew->id)
            ->whereDate('tanggal', '>=', $mulaiStr)
            ->whereDate('tanggal', '<=', $selesaiStr)
            ->where('is_approved', true)
            ->whereIn('status_kehadiran', ['alfa', 'sakit', 'izin'])
            ->count();

        $quota = $crew->leaveQuotaForDate(Carbon::parse($selesaiStr));
        $usedBefore = AbsensiHarian::where('crew_id', $crew->id)
            ->where('status_kehadiran', 'cuti')
            ->where('is_approved', true)
            ->whereDate('tanggal', '>=', $quota['cycle_start'])
            ->whereDate('tanggal', '<', $mulaiStr)
            ->count();
        $remainingBefore = max(0, $quota['jatah'] - $usedBefore);
        $hariCutiDalamJatah = min($hariCuti, $remainingBefore);
        $hariCutiLebih = max(0, $hariCuti - $hariCutiDalamJatah);

        $totalHariAlfa = $hariAlfaEksplisit + $hariCutiLebih;
        $maxHariUpah = max(0, 30 - $totalHariAlfa);
        $maxHariTunjangan = max(0, 30 - ($hariCuti + $hariAlfaEksplisit));

        $hariKerja = min($maxHariTunjangan, $absensiApproved->count());
        $maxHariHo = max(0, 25 - $totalHariAlfa);
        $isHoPeriod = ($absensiApproved->count() === 0 && $hariStandby === 0) && ($hariHoRaw > 0 || $crew->armada_id === null);
        if ($isHoPeriod) {
            $hariKerjaProyek = 0;
            $hariKerjaHo = min($maxHariHo, $hariHoRaw + $hariCutiDalamJatah);
        } else {
            $hariKerjaProyek = min($maxHariUpah, $absensiApproved->count() + $hariStandby + $hariCutiDalamJatah);
            $hariKerjaHo = min($maxHariHo, $hariHoRaw);
        }
        $hariKerjaUpah = $hariKerjaProyek + $hariKerjaHo;

        $upahDibayarProyek = round($upahHarian * $hariKerjaProyek);
        $upahDibayarHo = round(($gajiPokok / 25) * $hariKerjaHo);

        $pendapatanItems = [];
        if ($hariKerjaHo > 0 && $hariKerjaProyek === 0) {
            $pendapatanItems[] = [
                'jenis' => 'pendapatan',
                'komponen' => "Upah Harian HO ({$hariKerjaHo}/25 hr)",
                'nominal' => $upahDibayarHo,
            ];
        } else {
            $pendapatanItems[] = [
                'jenis' => 'pendapatan',
                'komponen' => "Upah Harian ({$hariKerjaProyek}/30 hr)",
                'nominal' => $upahDibayarProyek,
            ];
            if ($hariKerjaHo > 0) {
                $pendapatanItems[] = [
                    'jenis' => 'pendapatan',
                    'komponen' => "Upah Harian HO ({$hariKerjaHo}/25 hr)",
                    'nominal' => $upahDibayarHo,
                ];
            }
        }

        // Tunjangan Proyek per crew (nominal 1 bulan ÷ 30 × hari kerja sebelum resign)
        $tunjProyekBulanan = (float) ($crew->tunjangan_proyek ?? 0);
        if ($hariKerja > 0 && $tunjProyekBulanan > 0) {
            $subtotalProyek = round(($tunjProyekBulanan / 30) * $hariKerja);
            if ($subtotalProyek > 0) {
                $pendapatanItems[] = [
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
                $pendapatanItems[] = [
                    'jenis' => 'pendapatan',
                    'komponen' => "Tunjangan OPR (T25) ({$hariKerjaOpr}/25 hr)",
                    'nominal' => $subtotalOpr,
                ];
            }
        }

        // Tunjangan Tambahan selama bekerja (nominal 1 bulan ÷ 30 × hari kerja)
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
                $tunjNamaFormatted = PayrollController::formatTunjanganName((string) $tunj->nama);
                $label = $hariKerja < 30 ? "{$tunjNamaFormatted} ({$hariKerja}/30 hr)" : $tunjNamaFormatted;
                $pendapatanItems[] = [
                    'jenis' => 'pendapatan',
                    'komponen' => $label,
                    'nominal' => $sub,
                ];
            }
        }

        // Pengurang: BPJS TK, BPJS Kes, PPh tetap terpotong + SELURUH sisa Kasbon & Klaim dilunasi sekaligus
        $bpjsTk = (float) ($crew->bpjs_tk ?? 0);
        $bpjsKes = (float) ($crew->bpjs_kes ?? 0);
        $pph = (float) ($crew->pph ?? 0);

        $pengurangItems = [
            ['jenis' => 'pengurang', 'komponen' => 'BPJS TK', 'nominal' => $bpjsTk],
            ['jenis' => 'pengurang', 'komponen' => 'BPJS Kesehatan', 'nominal' => $bpjsKes],
            ['jenis' => 'pengurang', 'komponen' => 'PPh', 'nominal' => $pph],
        ];

        if ($totalMenitTerlambatHo > 0 && $gajiPokok > 0) {
            $potonganTerlambatHo = round($totalMenitTerlambatHo * ($gajiPokok / 25 / 480));
            if ($potonganTerlambatHo > 0) {
                $pengurangItems[] = [
                    'jenis' => 'pengurang',
                    'komponen' => "Potongan Terlambat ({$totalMenitTerlambatHo} mnt)",
                    'nominal' => $potonganTerlambatHo,
                ];
            }
        }

        $settledKasbonIds = [];
        $unpaidKasbons = Kasbon::where('crew_id', $crew->id)->get();
        foreach ($unpaidKasbons as $k) {
            $totalCicilan = max(1, (int) ($k->jumlah_cicilan ?? 1));
            $terbayar = (int) ($k->cicilan_terbayar ?? 0);
            if ($terbayar >= $totalCicilan) {
                continue;
            }
            $sisaCicilan = $totalCicilan - $terbayar;
            $sisaNominal = $k->remainingNominal();

            if ($sisaNominal > 0) {
                $settledKasbonIds[] = $k->id;
                $ket = $k->keterangan ? " — {$k->keterangan}" : '';
                $pengurangItems[] = [
                    'jenis' => 'pengurang',
                    'komponen' => "Pelunasan Kasbon ({$sisaCicilan}/{$totalCicilan} sisa){$ket}",
                    'nominal' => $sisaNominal,
                ];
            }
        }

        $settledClaimIds = [];
        $unpaidClaims = Claim::where('crew_id', $crew->id)->get();
        foreach ($unpaidClaims as $cl) {
            $totalCicilan = max(1, (int) ($cl->jumlah_cicilan ?? 1));
            $terbayar = (int) ($cl->cicilan_terbayar ?? 0);
            if ($terbayar >= $totalCicilan) {
                continue;
            }
            $sisaCicilan = $totalCicilan - $terbayar;
            $sisaNominal = $cl->remainingNominal();

            if ($sisaNominal > 0) {
                $settledClaimIds[] = $cl->id;
                $ket = $cl->keterangan ? " — {$cl->keterangan}" : '';
                $pengurangItems[] = [
                    'jenis' => 'pengurang',
                    'komponen' => "Pelunasan Klaim ({$sisaCicilan}/{$totalCicilan} sisa){$ket}",
                    'nominal' => $sisaNominal,
                ];
            }
        }

        $totalPendapatan = (float) collect($pendapatanItems)->sum('nominal');
        $totalPengurang = (float) collect($pengurangItems)->sum('nominal');
        $gajiBersih = $totalPendapatan - $totalPengurang;
        $kurangBayarCrew = max(0.0, $totalPengurang - $totalPendapatan);

        return [
            'hari_kerja' => $hariKerja,
            'hari_kerja_upah' => $hariKerjaUpah,
            'total_pendapatan' => $totalPendapatan,
            'total_pengurang' => $totalPengurang,
            'gaji_bersih' => $gajiBersih,
            'kurang_bayar_crew' => $kurangBayarCrew,
            'details' => [
                'pendapatan' => $pendapatanItems,
                'pengurang' => $pengurangItems,
                'settled_kasbon_ids' => $settledKasbonIds,
                'settled_claim_ids' => $settledClaimIds,
            ],
        ];
    }
}
