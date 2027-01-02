import { createRouter, createWebHistory } from 'vue-router';
import { authStore } from '@/stores/auth';

import LoginPage from '@/pages/LoginPage.vue';
import DashboardPage from '@/pages/DashboardPage.vue';
import CrewDashboardPage from '@/pages/CrewDashboardPage.vue';
import CrewPage from '@/pages/CrewPage.vue';
import CrewAccPage from '@/pages/CrewAccPage.vue';
import SuratKontrakPage from '@/pages/SuratKontrakPage.vue';
import ArmadaPosisiPage from '@/pages/ArmadaPosisiPage.vue';
import AbsensiPage from '@/pages/AbsensiPage.vue';
import AbsensiAccPage from '@/pages/AbsensiAccPage.vue';
import AbsensiDeletePage from '@/pages/AbsensiDeletePage.vue';
import PayrollPage from '@/pages/PayrollPage.vue';
import TunjanganAccPage from '@/pages/TunjanganAccPage.vue';
import CutiDiuangkanPage from '@/pages/CutiDiuangkanPage.vue';
import ResignSettlementPage from '@/pages/ResignSettlementPage.vue';
import ResignTunjanganPage from '@/pages/ResignTunjanganPage.vue';
import DokumenPage from '@/pages/DokumenPage.vue';
import AsuransiPage from '@/pages/AsuransiPage.vue';
import AccessControlPage from '@/pages/AccessControlPage.vue';
import SecurityAuditPage from '@/pages/SecurityAuditPage.vue';
import ForbiddenPage from '@/pages/ForbiddenPage.vue';

const routes = [
    { path: '/login', name: 'login', component: LoginPage, meta: { public: true } },
    { path: '/dashboard', name: 'dashboard', component: DashboardPage, meta: { pageKey: 'dashboard' } },
    { path: '/crew-dashboard', name: 'crew-dashboard', component: CrewDashboardPage, meta: { pageKey: 'dashboard_crew' } },
    { path: '/crew', name: 'crew', component: CrewPage, props: { section: 'crew' }, meta: { pageKey: 'master_crew' } },
    { path: '/crew/acc', name: 'crew-acc', component: CrewAccPage, meta: { pageKey: 'acc_crew', title: 'Acc Crew' } },
    { path: '/crew/kontrak', name: 'crew-kontrak', component: SuratKontrakPage, meta: { pageKey: 'surat_kontrak', title: 'Surat Kontrak' } },
    { path: '/absensi', name: 'absensi', component: AbsensiPage, meta: { pageKey: 'absensi_harian' } },
    { path: '/absensi/acc', name: 'absensi-acc', component: AbsensiAccPage, meta: { pageKey: 'acc_absensi' } },
    { path: '/absensi/delete', name: 'absensi-delete', component: AbsensiDeletePage, meta: { pageKey: 'delete_absensi', title: 'Delete Absensi' } },
    { path: '/armada', name: 'armada', component: CrewPage, props: { section: 'armada' }, meta: { pageKey: 'master_armada' } },
    { path: '/armada/posisi', name: 'armada-posisi', component: ArmadaPosisiPage, meta: { pageKey: 'posisi_armada' } },
    { path: '/proyek', name: 'proyek', component: CrewPage, props: { section: 'proyek' }, meta: { pageKey: 'master_proyek' } },
    { path: '/tunjangan', name: 'tunjangan', component: PayrollPage, props: { section: 'tunjangan' }, meta: { pageKey: 'master_tunjangan' } },
    { path: '/tunjangan/acc', name: 'tunjangan-acc', component: TunjanganAccPage, meta: { pageKey: 'acc_tunjangan', title: 'Acc Tunjangan' } },
    { path: '/uang-makan', name: 'uang-makan', component: PayrollPage, props: { section: 'uang_makan' }, meta: { pageKey: 'uang_makan' } },
    { path: '/potongan/kasbon', name: 'potongan-kasbon', component: PayrollPage, props: { section: 'kasbon' }, meta: { pageKey: 'potongan_kasbon' } },
    { path: '/potongan/bpjs', name: 'potongan-bpjs', component: PayrollPage, props: { section: 'bpjs' }, meta: { pageKey: 'potongan_bpjs' } },
    { path: '/potongan/klaim', name: 'potongan-klaim', component: PayrollPage, props: { section: 'klaim' }, meta: { pageKey: 'potongan_klaim' } },
    { path: '/penggajian', name: 'penggajian', component: PayrollPage, props: { section: 'slip' }, meta: { pageKey: 'slip_gaji' } },
    { path: '/penggajian/rekap', name: 'penggajian-rekap', component: PayrollPage, props: { section: 'rekap' }, meta: { pageKey: 'rekap_gaji' } },
    { path: '/penggajian/tunjangan-rekap', name: 'penggajian-rekap-tunjangan', component: PayrollPage, props: { section: 'rekap_tunjangan' }, meta: { pageKey: 'rekap_tunjangan' } },
    { path: '/penggajian/cuti-diuangkan', name: 'penggajian-cuti-diuangkan', component: CutiDiuangkanPage, meta: { pageKey: 'cuti_diuangkan', title: 'Cuti Diuangkan' } },
    { path: '/penggajian/resign', name: 'penggajian-resign', component: ResignSettlementPage, meta: { pageKey: 'resign_settlement', title: 'Final Settlement' } },
    { path: '/penggajian/resign-tunjangan', name: 'penggajian-resign-tunjangan', component: ResignTunjanganPage, meta: { pageKey: 'rekap_tunjangan_resign', title: 'Rekap Tunjangan Resign' } },
    { path: '/dokumen', name: 'dokumen', component: DokumenPage, props: { section: 'list' }, meta: { pageKey: 'master_dokumen', title: 'Daftar Dokumen' } },
    { path: '/dokumen/kelengkapan', name: 'dokumen-kelengkapan', component: DokumenPage, props: { section: 'checklist' }, meta: { pageKey: 'master_dokumen', title: 'Sertifikat Wajib per Kapal' } },
    { path: '/dokumen/matriks', name: 'dokumen-matriks', component: DokumenPage, props: { section: 'matrix' }, meta: { pageKey: 'master_dokumen', title: 'Matriks Lintas Kapal' } },
    { path: '/dokumen/peringatan', name: 'dokumen-peringatan', component: DokumenPage, props: { section: 'alerts' }, meta: { pageKey: 'master_dokumen', title: 'Peringatan Dini & PO' } },
    { path: '/asuransi', name: 'asuransi', component: AsuransiPage, props: { section: 'polis' }, meta: { pageKey: 'master_asuransi', title: 'Daftar Polis & Coverage' } },
    { path: '/asuransi/peringatan', name: 'asuransi-peringatan', component: AsuransiPage, props: { section: 'peringatan' }, meta: { pageKey: 'master_asuransi', title: 'Peringatan & Gap Asuransi' } },
    { path: '/asuransi/klaim', name: 'asuransi-klaim', component: AsuransiPage, props: { section: 'klaim' }, meta: { pageKey: 'master_asuransi', title: 'Klaim Asuransi' } },
    { path: '/asuransi/master', name: 'asuransi-master', component: AsuransiPage, props: { section: 'master' }, meta: { pageKey: 'master_asuransi', title: 'Perusahaan & Agen Asuransi' } },
    { path: '/pengaturan/akses', name: 'akses', component: AccessControlPage, meta: { pageKey: 'hak_akses' } },
    { path: '/pengaturan/keamanan', name: 'keamanan', component: SecurityAuditPage, meta: { pageKey: 'sesi_audit' } },
    { path: '/403', name: 'forbidden', component: ForbiddenPage },
    { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    if (!authStore.initialized) {
        await authStore.fetchMe();
    }

    if (to.meta.public) {
        if (authStore.user && to.name === 'login') {
            return authStore.firstAllowedPath();
        }
        return true;
    }

    if (!authStore.user) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.pageKey && !authStore.can(to.meta.pageKey, 'view')) {
        return { name: 'forbidden' };
    }

    return true;
});

export default router;
