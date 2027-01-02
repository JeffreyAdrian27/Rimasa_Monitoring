<?php

use App\Http\Controllers\Api\AbsensiController;
use App\Http\Controllers\Api\AsuransiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CrewController;
use App\Http\Controllers\Api\CutiDiuangkanController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DokumenController;
use App\Http\Controllers\Api\PayrollController;
use App\Http\Controllers\Api\ResignSettlementController;
use App\Http\Controllers\Api\SecurityController;
use Illuminate\Support\Facades\Route;

// Public login page & auth endpoint ONLY (FR-SEC-05: Default-Deny)
Route::view('/login', 'app')->name('login');
Route::post('/api/auth/login', [AuthController::class, 'login'])->name('api.login');

// Protected API endpoints (server-side auth + active session + per-page permission)
Route::prefix('api')->middleware(['auth', 'session.active'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // Dashboard Monitoring
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard,view');

    // Modul Crew, Armada & Proyek/Lokasi
    Route::get('/crews', [CrewController::class, 'index'])
        ->middleware('permission:master_crew|acc_crew|surat_kontrak|master_armada|posisi_armada|master_proyek,view');
    Route::get('/crews/kontrak', [CrewController::class, 'kontrakIndex'])
        ->middleware('permission:surat_kontrak,view');
    Route::post('/crews/kontrak/log-bulk', [CrewController::class, 'logKontrakPrintBulk'])
        ->middleware('permission:surat_kontrak,view');
    Route::post('/crews/{crew}/kontrak/log', [CrewController::class, 'logKontrakPrint'])
        ->middleware('permission:surat_kontrak,view');
    Route::delete('/crews/kontrak/{auditLog}', [CrewController::class, 'destroyKontrakLog'])
        ->middleware('permission:surat_kontrak,delete');
    Route::get('/crews/acc-list', [CrewController::class, 'accList'])
        ->middleware('permission:acc_crew,view');
    Route::post('/crews/approve-bulk', [CrewController::class, 'approveBulk'])
        ->middleware('permission:acc_crew,approve');
    Route::post('/crews/{crew}/approve', [CrewController::class, 'approveCrew'])
        ->middleware('permission:acc_crew,approve');
    Route::post('/crews/{crew}/revise', [CrewController::class, 'reviseCrew'])
        ->middleware('permission:acc_crew,approve');
    Route::post('/crews/{crew}/allow-salary-raise', [CrewController::class, 'allowSalaryRaise'])
        ->middleware('permission:acc_crew,approve');
    Route::post('/crews/{crew}/cancel-salary-raise', [CrewController::class, 'cancelSalaryRaise'])
        ->middleware('permission:acc_crew,approve');
    Route::post('/crews/{crew}/submit-salary-raise', [CrewController::class, 'submitSalaryRaise'])
        ->middleware('permission:master_crew,edit');
    Route::get('/crews/{crew}/leave-detail', [CrewController::class, 'leaveDetail'])
        ->middleware('permission:master_crew,view');
    Route::get('/crews/{crew}/tagihan-history', [CrewController::class, 'tagihanHistory'])
        ->middleware('permission:master_crew,view');
    Route::get('/crews/{crew}/history', [CrewController::class, 'crewHistory'])
        ->middleware('permission:master_crew|acc_crew,view');
    Route::post('/jabatan', [CrewController::class, 'storeJabatan'])
        ->middleware('permission:master_crew,create');
    Route::put('/jabatan/leave-rules', [CrewController::class, 'updateJabatanLeaveRules'])
        ->middleware('permission:master_crew,edit');
    Route::put('/crews/leave-quotas', [CrewController::class, 'updateCrewLeaveQuotas'])
        ->middleware('permission:master_crew,edit');
    Route::post('/crews/import', [CrewController::class, 'import'])
        ->middleware('permission:master_crew,create');
    Route::post('/crews', [CrewController::class, 'store'])
        ->middleware('permission:master_crew,create');
    Route::put('/crews/{crew}', [CrewController::class, 'update'])
        ->middleware('permission:master_crew,edit');
    Route::patch('/crews/{crew}/toggle-active', [CrewController::class, 'toggleActive'])
        ->middleware('permission:master_crew,edit');
    Route::post('/crews/{crew}/resign', [CrewController::class, 'markResign'])
        ->middleware('permission:master_crew,edit');
    Route::delete('/crews/{crew}', [CrewController::class, 'destroy'])
        ->middleware('permission:master_crew,delete');

    Route::post('/armada', [CrewController::class, 'storeArmada'])
        ->middleware('permission:master_armada,create');
    Route::put('/armada/{armada}', [CrewController::class, 'updateArmada'])
        ->middleware('permission:master_armada,edit');
    Route::delete('/armada/{armada}', [CrewController::class, 'destroyArmada'])
        ->middleware('permission:master_armada,delete');
    Route::post('/armada/{armada}/history', [CrewController::class, 'storeArmadaHistory'])
        ->middleware('permission:posisi_armada,create');
    Route::delete('/armada/history/{history}', [CrewController::class, 'destroyArmadaHistory'])
        ->middleware('permission:posisi_armada|master_armada,delete');

    Route::post('/proyek-status', [CrewController::class, 'storeProyekStatus'])
        ->middleware('permission:master_proyek,create');
    Route::put('/proyek-status/{proyekStatus}', [CrewController::class, 'updateProyekStatus'])
        ->middleware('permission:master_proyek,edit');
    Route::delete('/proyek-status/{proyekStatus}', [CrewController::class, 'destroyProyekStatus'])
        ->middleware('permission:master_proyek,delete');

    // Absensi Harian, Dashboard Matriks Crew, Acc Absensi, Delete Absensi & Mutasi
    Route::get('/absensi/matrix', [AbsensiController::class, 'matrix'])
        ->middleware('permission:dashboard_crew,view');
    Route::get('/absensi/acc-list', [AbsensiController::class, 'accList'])
        ->middleware('permission:acc_absensi,view');
    Route::get('/absensi/delete-list', [AbsensiController::class, 'deleteList'])
        ->middleware('permission:delete_absensi,view');
    Route::post('/absensi/bulk-delete', [AbsensiController::class, 'bulkDelete'])
        ->middleware('permission:delete_absensi,delete');
    Route::get('/absensi', [AbsensiController::class, 'index'])
        ->middleware('permission:absensi_harian,view');
    Route::post('/absensi/batch', [AbsensiController::class, 'storeBatch'])
        ->middleware('permission:absensi_harian,create');
    Route::post('/absensi/range', [AbsensiController::class, 'storeRange'])
        ->middleware('permission:absensi_harian,create');
    Route::post('/absensi/approve', [AbsensiController::class, 'approveArmada'])
        ->middleware('permission:acc_absensi|absensi_harian,approve');
    Route::post('/absensi/{absensi}/reject', [AbsensiController::class, 'rejectAbsensi'])
        ->middleware('permission:acc_absensi,approve');
    Route::post('/mutasi', [AbsensiController::class, 'storeMutasi'])
        ->middleware('permission:absensi_harian,create');

    // Penggajian & Master Tunjangan / Potongan (Kasbon, BPJS, Klaim, Cuti, Uang Makan, Slip Gaji, Rekap Detail)
    Route::get('/payroll', [PayrollController::class, 'index'])
        ->middleware('permission:slip_gaji|rekap_gaji|rekap_tunjangan|master_tunjangan|uang_makan|potongan_kasbon|potongan_bpjs|potongan_klaim|potongan_cuti,view');
    Route::get('/payroll/cuti-diuangkan', [CutiDiuangkanController::class, 'index'])
        ->middleware('permission:cuti_diuangkan|slip_gaji,view');
    Route::post('/payroll/cuti-diuangkan', [CutiDiuangkanController::class, 'store'])
        ->middleware('permission:cuti_diuangkan|slip_gaji,create');
    Route::delete('/payroll/cuti-diuangkan/{cutiDiuangkan}', [CutiDiuangkanController::class, 'destroy'])
        ->middleware('permission:cuti_diuangkan|slip_gaji,delete');
    Route::put('/payroll/cuti-diuangkan/rules', [CutiDiuangkanController::class, 'updateRules'])
        ->middleware('permission:cuti_diuangkan|slip_gaji,edit');
    Route::get('/payroll/tunjangan/acc-list', [PayrollController::class, 'tunjanganAccList'])
        ->middleware('permission:acc_tunjangan|master_tunjangan,view');
    Route::put('/payroll/crew/{crew}/master', [PayrollController::class, 'saveCrewMaster'])
        ->middleware('permission:master_tunjangan|slip_gaji,edit|create');
    Route::post('/payroll/crew/{crew}/tunjangan/approve', [PayrollController::class, 'approveCrewTunjangan'])
        ->middleware('permission:acc_tunjangan,approve');
    Route::post('/payroll/crew/{crew}/tunjangan/revise', [PayrollController::class, 'reviseCrewTunjangan'])
        ->middleware('permission:acc_tunjangan,approve');
    Route::post('/payroll/tunjangan/approve-bulk', [PayrollController::class, 'approveCrewTunjanganBulk'])
        ->middleware('permission:acc_tunjangan,approve');
    Route::post('/payroll/tunjangan/import', [PayrollController::class, 'importTunjangan'])
        ->middleware('permission:master_tunjangan|slip_gaji,edit|create');
    Route::put('/payroll/crew/{crew}/bpjs', [PayrollController::class, 'saveCrewBpjs'])
        ->middleware('permission:potongan_bpjs|slip_gaji,edit');
    Route::post('/payroll/bpjs/bulk', [PayrollController::class, 'saveCrewBpjsBulk'])
        ->middleware('permission:potongan_bpjs|slip_gaji,edit');
    Route::delete('/payroll/crew/{crew}/bpjs', [PayrollController::class, 'destroyCrewBpjs'])
        ->middleware('permission:potongan_bpjs|slip_gaji,delete');
    Route::post('/payroll/periode', [PayrollController::class, 'storePeriode'])
        ->middleware('permission:slip_gaji,create');
    Route::put('/payroll/periode/{periode}', [PayrollController::class, 'updatePeriode'])
        ->middleware('permission:slip_gaji,edit');
    Route::delete('/payroll/periode/{periode}', [PayrollController::class, 'destroyPeriode'])
        ->middleware('permission:slip_gaji,delete');
    Route::post('/payroll/kasbon', [PayrollController::class, 'storeKasbon'])
        ->middleware('permission:potongan_kasbon|slip_gaji,create');
    Route::put('/payroll/kasbon/{kasbon}', [PayrollController::class, 'updateKasbon'])
        ->middleware('permission:potongan_kasbon|slip_gaji,edit');
    Route::delete('/payroll/kasbon/{kasbon}', [PayrollController::class, 'destroyKasbon'])
        ->middleware('permission:potongan_kasbon|slip_gaji,delete');
    Route::post('/payroll/cicilan', [PayrollController::class, 'storeCicilan'])
        ->middleware('permission:potongan_kasbon|slip_gaji,create');
    Route::delete('/payroll/cicilan/{cicilan}', [PayrollController::class, 'destroyCicilan'])
        ->middleware('permission:potongan_kasbon|slip_gaji,delete');
    Route::post('/payroll/claim', [PayrollController::class, 'storeClaim'])
        ->middleware('permission:potongan_klaim|slip_gaji,create');
    Route::put('/payroll/claim/{claim}', [PayrollController::class, 'updateClaim'])
        ->middleware('permission:potongan_klaim|slip_gaji,edit');
    Route::delete('/payroll/claim/{claim}', [PayrollController::class, 'destroyClaim'])
        ->middleware('permission:potongan_klaim|slip_gaji,delete');
    Route::post('/payroll/cuti', [PayrollController::class, 'storePotonganCuti'])
        ->middleware('permission:potongan_cuti|slip_gaji,create');
    Route::delete('/payroll/cuti/{potonganCuti}', [PayrollController::class, 'destroyPotonganCuti'])
        ->middleware('permission:potongan_cuti|slip_gaji,delete');
    Route::post('/payroll/uang-makan', [PayrollController::class, 'storeUangMakan'])
        ->middleware('permission:uang_makan|slip_gaji,create');
    Route::put('/payroll/uang-makan/{uangMakan}', [PayrollController::class, 'updateUangMakan'])
        ->middleware('permission:uang_makan|slip_gaji,edit');
    Route::delete('/payroll/uang-makan/{uangMakan}', [PayrollController::class, 'destroyUangMakan'])
        ->middleware('permission:uang_makan|slip_gaji,delete');
    Route::post('/payroll/uang-makan/bulk-delete', [PayrollController::class, 'bulkDeleteUangMakan'])
        ->middleware('permission:uang_makan|slip_gaji,delete');
    Route::post('/payroll/periode/{periode}/generate', [PayrollController::class, 'generateSlips'])
        ->middleware('permission:slip_gaji,create');
    Route::post('/payroll/periode/{periode}/close', [PayrollController::class, 'closePeriode'])
        ->middleware('permission:slip_gaji,edit');
    Route::post('/payroll/periode/{periode}/reopen', [PayrollController::class, 'reopenPeriode'])
        ->middleware('permission:slip_gaji,edit');

    // Final Settlement & Rekap Tunjangan Resign (Crew Resign — terpisah dari Slip Gaji crew aktif)
    Route::get('/payroll/resign', [ResignSettlementController::class, 'index'])
        ->middleware('permission:resign_settlement|rekap_tunjangan_resign|slip_gaji,view');
    Route::post('/payroll/resign/preview', [ResignSettlementController::class, 'preview'])
        ->middleware('permission:resign_settlement|slip_gaji,view');
    Route::post('/payroll/resign', [ResignSettlementController::class, 'store'])
        ->middleware('permission:resign_settlement|slip_gaji,create');
    Route::post('/payroll/resign/{settlement}/settle', [ResignSettlementController::class, 'settle'])
        ->middleware('permission:resign_settlement|slip_gaji,edit');
    Route::post('/payroll/resign/{settlement}/pay', [ResignSettlementController::class, 'recordDirectPayment'])
        ->middleware('permission:resign_settlement|slip_gaji,edit');
    Route::post('/payroll/resign/{settlement}/cancel', [ResignSettlementController::class, 'cancel'])
        ->middleware('permission:resign_settlement|slip_gaji,edit');
    Route::post('/payroll/resign/crew/{crew}/cancel-resign', [ResignSettlementController::class, 'cancelCrewResign'])
        ->middleware('permission:resign_settlement|slip_gaji,edit');
    Route::delete('/payroll/resign/{settlement}', [ResignSettlementController::class, 'destroy'])
        ->middleware('permission:resign_settlement|slip_gaji,delete');

    // Monitoring Dokumen Armada
    Route::get('/dokumen', [DokumenController::class, 'index'])
        ->middleware('permission:master_dokumen,view');
    Route::get('/dokumen/export-csv', [DokumenController::class, 'exportCsv'])
        ->middleware('permission:master_dokumen,view');
    Route::post('/dokumen/compress-files', [DokumenController::class, 'compressStoredFiles'])
        ->middleware('permission:master_dokumen,edit');
    Route::post('/dokumen', [DokumenController::class, 'store'])
        ->middleware('permission:master_dokumen,create');
    Route::post('/dokumen/jenis', [DokumenController::class, 'storeJenisDokumen'])
        ->middleware('permission:master_dokumen,create');
    Route::post('/dokumen/template-category', [DokumenController::class, 'storeTemplateCategory'])
        ->middleware('permission:master_dokumen,create');
    Route::delete('/dokumen/template-category/{key}', [DokumenController::class, 'destroyTemplateCategory'])
        ->middleware('permission:master_dokumen,delete');
    Route::put('/dokumen/template', [DokumenController::class, 'updateTemplate'])
        ->middleware('permission:master_dokumen,edit');
    Route::put('/dokumen/{dokumen}', [DokumenController::class, 'update'])
        ->middleware('permission:master_dokumen,edit');
    Route::delete('/dokumen/{dokumen}', [DokumenController::class, 'destroy'])
        ->middleware('permission:master_dokumen,delete');
    Route::post('/dokumen/{dokumen}/upload', [DokumenController::class, 'uploadFile'])
        ->middleware('permission:master_dokumen,edit');
    Route::patch('/dokumen/armada/{armada}/profile', [DokumenController::class, 'updateVesselProfile'])
        ->middleware('permission:master_dokumen,edit');

    // Monitoring Asuransi (Unified Armada: Kapal & Crane)
    Route::get('/asuransi', [AsuransiController::class, 'index'])
        ->middleware('permission:master_asuransi,view');
    Route::get('/asuransi/export-csv', [AsuransiController::class, 'exportCsv'])
        ->middleware('permission:master_asuransi,view');
    Route::post('/asuransi/polis', [AsuransiController::class, 'storePolis'])
        ->middleware('permission:master_asuransi,create');
    Route::put('/asuransi/polis/{polis}', [AsuransiController::class, 'updatePolis'])
        ->middleware('permission:master_asuransi,edit');
    Route::post('/asuransi/polis/{polis}/cancel', [AsuransiController::class, 'cancelPolis'])
        ->middleware('permission:master_asuransi,edit');
    Route::delete('/asuransi/polis/{polis}', [AsuransiController::class, 'destroyPolis'])
        ->middleware('permission:master_asuransi,delete');
    Route::post('/asuransi/polis/{polis}/upload', [AsuransiController::class, 'uploadPolisFile'])
        ->middleware('permission:master_asuransi,edit');
    Route::patch('/asuransi/armada/{armada}/perlu-asuransi', [AsuransiController::class, 'togglePerluAsuransi'])
        ->middleware('permission:master_asuransi|master_armada,edit');
    Route::post('/asuransi/armada/perlu-asuransi-bulk', [AsuransiController::class, 'syncExcludedArmada'])
        ->middleware('permission:master_asuransi|master_armada,edit');

    Route::post('/asuransi/klaim', [AsuransiController::class, 'storeKlaim'])
        ->middleware('permission:master_asuransi,create');
    Route::patch('/asuransi/klaim/{klaim}/status', [AsuransiController::class, 'updateKlaimStatus'])
        ->middleware('permission:master_asuransi,edit');
    Route::put('/asuransi/klaim/{klaim}', [AsuransiController::class, 'updateKlaim'])
        ->middleware('permission:master_asuransi,edit');
    Route::delete('/asuransi/klaim/{klaim}', [AsuransiController::class, 'destroyKlaim'])
        ->middleware('permission:master_asuransi,delete');

    Route::post('/asuransi/perusahaan', [AsuransiController::class, 'storePerusahaan'])
        ->middleware('permission:master_asuransi,create');
    Route::put('/asuransi/perusahaan/{perusahaan}', [AsuransiController::class, 'updatePerusahaan'])
        ->middleware('permission:master_asuransi,edit');
    Route::delete('/asuransi/perusahaan/{perusahaan}', [AsuransiController::class, 'destroyPerusahaan'])
        ->middleware('permission:master_asuransi,delete');

    Route::post('/asuransi/agen', [AsuransiController::class, 'storeAgen'])
        ->middleware('permission:master_asuransi,create');
    Route::put('/asuransi/agen/{agen}', [AsuransiController::class, 'updateAgen'])
        ->middleware('permission:master_asuransi,edit');
    Route::delete('/asuransi/agen/{agen}', [AsuransiController::class, 'destroyAgen'])
        ->middleware('permission:master_asuransi,delete');

    // Pengaturan: User & Hak Akses Halaman
    Route::get('/security/users', [SecurityController::class, 'users'])
        ->middleware('permission:hak_akses,view');
    Route::post('/security/users', [SecurityController::class, 'storeUser'])
        ->middleware('permission:hak_akses,create');
    Route::put('/security/users/{user}', [SecurityController::class, 'updateUser'])
        ->middleware('permission:hak_akses,edit');
    Route::put('/security/users/{user}/permissions', [SecurityController::class, 'updatePermissions'])
        ->middleware('permission:hak_akses,edit');

    // Pengaturan: Sesi Aktif & Audit Log
    Route::get('/security/sessions', [SecurityController::class, 'sessions'])
        ->middleware('permission:sesi_audit,view');
    Route::post('/security/sessions/{userSession}/revoke', [SecurityController::class, 'revokeSession'])
        ->middleware('permission:sesi_audit,delete');
    Route::get('/security/audit-logs', [SecurityController::class, 'auditLogs'])
        ->middleware('permission:sesi_audit,view');
});

// Private file downloads & inline preview (FR-SEC-06: Anti Direct File Access)
Route::middleware(['auth', 'session.active'])->group(function () {
    Route::get('/files/dokumen/{dokumen}', [DokumenController::class, 'downloadFile'])
        ->middleware('permission:master_dokumen,view');
    Route::get('/files/dokumen/{dokumen}/preview', [DokumenController::class, 'previewFile'])
        ->middleware('permission:master_dokumen,view');
    Route::get('/files/asuransi/{polis}', [AsuransiController::class, 'downloadPolisFile'])
        ->middleware('permission:master_asuransi,view');
    Route::get('/files/asuransi/{polis}/preview', [AsuransiController::class, 'previewPolisFile'])
        ->middleware('permission:master_asuransi,view');
});

// Protected SPA Web Routes (FR-SEC-05: Unauthenticated direct URL hits immediately 302 -> /login!)
Route::middleware(['auth', 'session.active'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::view('/{any}', 'app')->where('any', '^(?!api|files|login).*$');
});
