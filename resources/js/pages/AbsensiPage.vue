<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Absensi Crew</h2>
                <p class="text-xs text-slate-500">
                    Centang 1 atau beberapa crew pada checklist di bawah, isi data absensi pada form, lalu klik Simpan.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <router-link
                    v-if="authStore.can('dashboard_crew', 'view')"
                    to="/crew-dashboard"
                    class="px-3.5 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold"
                >
                    Dashboard Crew →
                </router-link>
                <router-link
                    v-if="authStore.can('acc_absensi', 'view')"
                    to="/absensi/acc"
                    class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold"
                >
                    Menu Acc Absensi →
                </router-link>
            </div>
        </div>

        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ errorMsg }}
        </div>

        <!-- 1 FORM PENGISIAN ABSENSI (UNTUK 1 ATAU BEBERAPA CREW YANG DICENTANG) -->
        <form
            v-if="authStore.can('absensi_harian', 'create')"
            @submit.prevent="submitAbsensi"
            class="bg-white border border-slate-200 rounded-xl p-5 space-y-4 shadow-xs"
        >
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-sm font-semibold text-slate-900">Form Input Absensi</h3>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold tabular-nums"
                        :class="selectedCrewIds.length ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-500'"
                    >
                        {{ selectedCrewIds.length }} Crew Terpilih
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="setRangeDays(1)" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">1 Hari</button>
                    <button type="button" @click="setRangeDays(7)" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">7 Hari</button>
                    <button type="button" @click="setRangeDays(14)" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">14 Hari</button>
                    <button type="button" @click="setRangeFullMonth()" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">1 Bulan</button>
                    <button
                        v-if="selectedCrewIds.length"
                        type="button"
                        @click="selectedCrewIds = []; formTouched = false"
                        class="px-2 py-1 text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer"
                    >
                        Reset Pilihan
                    </button>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input v-model="form.start_date" @change="onStartDateChange" type="date" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input v-model="form.end_date" type="date" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Status Kehadiran</label>
                    <select v-model="form.status_kehadiran" @change="formTouched = true" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm bg-white">
                        <option value="hadir">Hadir di Proyek</option>
                        <option value="standby">Standby (STB)</option>
                        <option value="alfa">Alfa (A)</option>
                        <option value="sakit">Sakit (SKT)</option>
                        <option value="izin">Izin (IZN)</option>
                        <option value="cuti">Cuti (C)</option>
                        <option value="ho">HO</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Armada</label>
                    <SearchableSelect
                        v-model="form.armada_id"
                        :options="armadaOptions"
                        placeholder="Rumah / HO"
                        :empty-value="null"
                        @change="syncFormLokasiFromArmada"
                    />
                </div>
                <div v-if="form.status_kehadiran === 'ho'">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Total Menit Terlambat (HO)</label>
                    <input
                        v-model.number="form.menit_terlambat"
                        @input="formTouched = true"
                        type="number"
                        min="0"
                        max="50000"
                        placeholder="Total menit (tidak dikali hari)"
                        class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm text-right tabular-nums bg-white"
                    />
                </div>
                <div v-else>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Proyek / Lokasi</label>
                    <SearchableSelect
                        v-model="form.proyek_status_id"
                        :options="proyekOptions"
                        placeholder="-- Pilih Proyek / Lokasi --"
                        :empty-value="null"
                        :disabled="!['hadir', 'standby'].includes(form.status_kehadiran)"
                        @change="syncFormArmadaFromLokasi"
                    />
                </div>
                <div class="flex items-end">
                    <button
                        type="submit"
                        :disabled="saving || !selectedCrewIds.length"
                        class="w-full px-4 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        {{ saving ? 'Menyimpan...' : `Simpan (${selectedCrewIds.length})` }}
                    </button>
                </div>
            </div>
        </form>

        <!-- FILTER BAR DAFTAR CREW -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-64">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">Cari PIN / Nama / Jabatan Crew</label>
                <input
                    v-model="filterSearch"
                    type="text"
                    placeholder="Ketik PIN, nama, atau jabatan..."
                    class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                />
            </div>
            <div class="min-w-[180px]">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">Armada</label>
                <SearchableSelect
                    v-model="filterArmadaId"
                    :options="armadaOptions"
                    placeholder="Semua Armada"
                    :empty-value="0"
                    compact
                />
            </div>
            <div class="min-w-[170px]">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">Lokasi</label>
                <SearchableSelect
                    v-model="filterLokasi"
                    :options="lokasiOptions"
                    placeholder="Semua Lokasi"
                    empty-value=""
                    compact
                />
            </div>
            <div class="text-xs text-slate-500 tabular-nums py-1.5">
                {{ filteredRows.length }} / {{ rows.length }} crew
            </div>
        </div>

        <!-- TABEL CHECKLIST CREW (BERSIH, READ-ONLY, SIAP 100+ CREW) -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th v-if="authStore.can('absensi_harian', 'create')" class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSelected"
                                    :disabled="!filteredRows.length"
                                    @change="toggleSelectAllFiltered"
                                    title="Centang semua crew yang tampil"
                                    class="rounded cursor-pointer"
                                />
                            </th>
                            <th class="px-4 py-2.5">Crew</th>
                            <th class="px-4 py-2.5">Armada</th>
                            <th class="px-4 py-2.5">Proyek / Lokasi</th>
                            <th class="px-4 py-2.5">Status Kehadiran</th>
                            <th class="px-4 py-2.5">Approval</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="row in filteredRows"
                            :key="row.crew_id"
                            @click="toggleRow(row)"
                            class="transition-colors"
                            :class="[
                                authStore.can('absensi_harian', 'create') ? 'cursor-pointer' : '',
                                selectedCrewIds.includes(row.crew_id) ? 'bg-sky-50' : 'hover:bg-slate-50',
                            ]"
                        >
                            <td v-if="authStore.can('absensi_harian', 'create')" class="px-3 py-2.5 text-center" @click.stop>
                                <input
                                    type="checkbox"
                                    :value="row.crew_id"
                                    v-model="selectedCrewIds"
                                    @change="onCrewChecked(row)"
                                    class="rounded cursor-pointer"
                                />
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <div class="font-medium text-slate-900">{{ row.crew_nama }}</div>
                                <div v-if="row.jabatan" class="text-[11px] text-slate-400">{{ row.jabatan }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs font-semibold text-slate-700">{{ row.armada_label }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-700 font-medium">{{ row.proyek_nama || row.lokasi || '-' }}</td>
                            <td class="px-4 py-2.5">
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-slate-100 text-slate-700">
                                        {{ statusLabel(row.status_kehadiran) }}
                                    </span>
                                    <span
                                        v-if="row.status_kehadiran === 'ho' && Number(row.menit_terlambat || 0) > 0"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700 tabular-nums"
                                    >
                                        Telat {{ row.menit_terlambat }} mnt
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span
                                    v-if="row.is_saved"
                                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                    :class="row.is_approved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                >
                                    {{ row.is_approved ? 'Approved (Terkunci)' : 'Menunggu Acc' }}
                                </span>
                                <span v-else class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">
                                    Belum Diisi
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!filteredRows.length">
                            <td :colspan="authStore.can('absensi_harian', 'create') ? 7 : 6" class="px-4 py-8 text-center text-xs text-slate-400">
                                Tidak ada crew yang cocok dengan filter Armada / Lokasi / Pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';
import { useAutoRefresh } from '@/composables/useAutoRefresh';

const today = new Date();
const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const addDays = (d, n) => {
    const copy = new Date(d);
    copy.setDate(copy.getDate() + n);
    return copy;
};
const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
const lastDayOfMonth = new Date(today.getFullYear(), today.getMonth() + 1, 0);

const tanggal = ref(fmt(today));
const filterArmadaId = ref(0);
const filterLokasi = ref('');
const filterSearch = ref('');

const armadaList = ref([]);
const proyekList = ref([]);
const lokasiMaster = ref([]);
const rows = ref([]);
const selectedCrewIds = ref([]);
const notice = ref('');
const errorMsg = ref('');
const saving = ref(false);

const form = reactive({
    start_date: fmt(firstDayOfMonth),
    end_date: fmt(lastDayOfMonth),
    armada_id: null,
    proyek_status_id: null,
    lokasi: '',
    status_kehadiran: 'hadir',
    menit_terlambat: 0,
});

const armadaOptions = computed(() =>
    armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' }))
);

const lokasiOptions = computed(() => [
    { value: '__HO__', label: 'HO (Head Office)', badge: 'HO' },
    ...lokasiMaster.value.map((l) => ({ value: l.nama, label: l.nama, badge: l.kode })),
]);

const proyekOptions = computed(() => [
    { value: '__HO__', label: 'HO', badge: 'HO' },
    ...proyekList.value.map((p) => ({ value: p.id, label: p.nama, badge: p.kode || '' })),
]);

const filteredRows = computed(() => {
    const q = filterSearch.value.trim().toLowerCase();
    return rows.value.filter((r) => {
        if (filterArmadaId.value && r.armada_id !== filterArmadaId.value) return false;
        if (filterLokasi.value === '__HO__') {
            const isHo =
                r.status_kehadiran === 'ho' ||
                !r.armada_id ||
                ['ho', 'head office', 'rumah/ho', 'rumah / ho'].includes((r.lokasi || '').toLowerCase());
            if (!isHo) return false;
        } else if (filterLokasi.value && (r.lokasi || '').toLowerCase() !== filterLokasi.value.toLowerCase()) {
            return false;
        }
        if (
            q &&
            !(r.crew_nama || '').toLowerCase().includes(q) &&
            !(r.pin || '').toLowerCase().includes(q) &&
            !(r.nik || '').toLowerCase().includes(q) &&
            !(r.jabatan || '').toLowerCase().includes(q)
        ) return false;
        return true;
    });
});

const allFilteredSelected = computed(
    () => filteredRows.value.length > 0 && filteredRows.value.every((r) => selectedCrewIds.value.includes(r.crew_id))
);

function statusLabel(s) {
    const map = {
        hadir: 'Hadir di Proyek',
        standby: 'Standby (STB)',
        alfa: 'Alfa',
        sakit: 'Sakit (SKT)',
        izin: 'Izin (IZN)',
        cuti: 'Cuti',
        rumah: 'Rumah',
        ho: 'HO',
    };
    return map[s] || s;
}

const formTouched = ref(false);

function prefillFromRow(row) {
    form.armada_id = row.armada_id;
    form.lokasi = row.lokasi || '';
    form.proyek_status_id = row.proyek_status_id;
    form.status_kehadiran = row.status_kehadiran || 'hadir';
    form.menit_terlambat = Number(row.menit_terlambat || 0);
}

function onCrewChecked(row) {
    if (!formTouched.value && selectedCrewIds.value.length === 1 && selectedCrewIds.value[0] === row.crew_id) {
        prefillFromRow(row);
    }
}

function toggleRow(row) {
    if (!authStore.can('absensi_harian', 'create')) return;
    if (selectedCrewIds.value.includes(row.crew_id)) {
        selectedCrewIds.value = selectedCrewIds.value.filter((id) => id !== row.crew_id);
    } else {
        selectedCrewIds.value = [...selectedCrewIds.value, row.crew_id];
        if (!formTouched.value && selectedCrewIds.value.length === 1) {
            prefillFromRow(row);
        }
    }
}

function toggleSelectAllFiltered(e) {
    const visibleIds = filteredRows.value.map((r) => r.crew_id);
    if (e.target.checked) {
        selectedCrewIds.value = Array.from(new Set([...selectedCrewIds.value, ...visibleIds]));
        if (!formTouched.value && filteredRows.value.length > 0 && !form.armada_id && !form.lokasi) {
            prefillFromRow(filteredRows.value[0]);
        }
    } else {
        selectedCrewIds.value = selectedCrewIds.value.filter((id) => !visibleIds.includes(id));
    }
}

function onStartDateChange() {
    if (form.end_date < form.start_date) {
        form.end_date = form.start_date;
    }
    tanggal.value = form.start_date;
    load();
}

function setRangeDays(n) {
    const base = new Date((form.start_date || tanggal.value) + 'T00:00:00');
    form.start_date = fmt(base);
    form.end_date = fmt(addDays(base, n - 1));
    tanggal.value = form.start_date;
}

function setRangeFullMonth() {
    const base = new Date((form.start_date || tanggal.value) + 'T00:00:00');
    form.start_date = fmt(new Date(base.getFullYear(), base.getMonth(), 1));
    form.end_date = fmt(new Date(base.getFullYear(), base.getMonth() + 1, 0));
    tanggal.value = form.start_date;
}

function syncFormLokasiFromArmada() {
    formTouched.value = true;
    if (!form.armada_id) {
        form.proyek_status_id = '__HO__';
        form.lokasi = 'HO';
        return;
    }
    const found = armadaList.value.find((a) => a.id === form.armada_id);
    if (found?.lokasi) {
        const matchedProyek = proyekList.value.find((p) => p.nama.toLowerCase() === found.lokasi.toLowerCase());
        if (matchedProyek) {
            form.proyek_status_id = matchedProyek.id;
            form.lokasi = matchedProyek.nama;
            return;
        }
    }
    form.proyek_status_id = null;
    form.lokasi = '';
}

function syncFormArmadaFromLokasi() {
    formTouched.value = true;
    if (form.proyek_status_id === '__HO__') {
        form.armada_id = null;
        form.lokasi = 'HO';
        return;
    }
    const proyek = proyekList.value.find((p) => p.id === form.proyek_status_id);
    if (!proyek?.nama) {
        form.armada_id = null;
        form.lokasi = '';
        return;
    }
    form.lokasi = proyek.nama;
    const targetLokasi = proyek.nama.toLowerCase();
    const currentArmada = armadaList.value.find((a) => a.id === form.armada_id);
    if (currentArmada?.lokasi && currentArmada.lokasi.toLowerCase() === targetLokasi) {
        return;
    }
    const matchedArmada = armadaList.value.find((a) => (a.lokasi || '').toLowerCase() === targetLokasi);
    form.armada_id = matchedArmada ? matchedArmada.id : null;
}

async function load({ silent = false } = {}) {
    const res = await apiRequest(`/api/absensi?tanggal=${tanggal.value}`, { silent });
    armadaList.value = res.armada || [];
    proyekList.value = res.proyek_status || [];
    lokasiMaster.value = res.lokasi_master || [];

    const armadaMap = Object.fromEntries(armadaList.value.map((a) => [a.id, a]));
    const proyekMap = Object.fromEntries(proyekList.value.map((p) => [p.id, p]));

    const savedRows = (res.records || []).map((r) => ({
        crew_id: r.crew_id,
        pin: r.crew?.pin || '',
        nik: r.crew?.nik || '',
        crew_nama: r.crew?.nama,
        jabatan: r.crew?.jabatan?.nama || '',
        armada_id: r.armada_id,
        armada_label: r.armada ? `${r.armada.kode} — ${r.armada.nama}` : 'Rumah / HO',
        proyek_status_id: r.proyek_status_id,
        proyek_nama: r.proyek_status?.nama || '',
        lokasi: r.lokasi || r.armada?.lokasi || '',
        status_kehadiran: r.status_kehadiran,
        menit_terlambat: Number(r.menit_terlambat || 0),
        is_approved: r.is_approved,
        is_saved: true,
    }));

    const defaultRows = (res.defaults || []).map((d) => {
        const arm = armadaMap[d.armada_id];
        const pry = proyekMap[d.proyek_status_id];
        return {
            crew_id: d.crew_id,
            pin: d.pin || '',
            nik: d.nik || '',
            crew_nama: d.crew_nama,
            jabatan: d.jabatan || '',
            armada_id: d.armada_id,
            armada_label: arm ? `${arm.kode} — ${arm.nama}` : 'Rumah / HO',
            proyek_status_id: d.proyek_status_id,
            proyek_nama: pry?.nama || '',
            lokasi: d.lokasi === 'Rumah/HO' ? '' : d.lokasi,
            status_kehadiran: d.status_kehadiran,
            menit_terlambat: 0,
            is_approved: false,
            is_saved: false,
        };
    });

    rows.value = [...savedRows, ...defaultRows].sort((a, b) => {
        const pa = String(a.pin || '').trim();
        const pb = String(b.pin || '').trim();
        if (pa && !pb) return -1;
        if (!pa && pb) return 1;
        if (pa !== pb) {
            return pa.localeCompare(pb, undefined, { numeric: true, sensitivity: 'base' });
        }
        return (a.crew_nama || '').localeCompare(b.crew_nama || '');
    });
}

async function submitAbsensi() {
    if (!selectedCrewIds.value.length) return;
    notice.value = '';
    errorMsg.value = '';
    saving.value = true;
    try {
        const allowLokasi = ['hadir', 'standby'].includes(form.status_kehadiran);
        const isHoLokasi = form.proyek_status_id === '__HO__';
        const res = await apiRequest('/api/absensi/range', {
            method: 'POST',
            body: JSON.stringify({
                crew_ids: selectedCrewIds.value,
                ...form,
                proyek_status_id: allowLokasi && !isHoLokasi ? form.proyek_status_id : null,
                lokasi: form.status_kehadiran === 'ho' ? 'HO' : (allowLokasi ? (isHoLokasi ? 'HO' : form.lokasi) : ''),
                menit_terlambat: form.status_kehadiran === 'ho' ? Math.max(0, Math.round(Number(form.menit_terlambat || 0))) : 0,
            }),
        });
        notice.value = res.message;
        selectedCrewIds.value = [];
        formTouched.value = false;
        tanggal.value = form.start_date;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        saving.value = false;
    }
}

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () => Boolean(saving.value || formTouched.value || selectedCrewIds.value.length > 0),
});
</script>
