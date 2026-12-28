<template>
    <div class="space-y-5">
        <!-- Header (Read-Only Monitoring) -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Dashboard Crew — Matriks Kehadiran & Lokasi</h2>
                <p class="text-xs text-slate-500">
                    Tampilan monitoring semua crew per rentang tanggal. Untuk menginput absensi harian atau rentang tanggal/bulanan, gunakan menu <strong>Absensi Harian & Range</strong>.
                </p>
            </div>
            <router-link
                v-if="authStore.can('absensi_harian', 'view')"
                to="/absensi"
                class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold"
            >
                Buka Absensi Harian & Range →
            </router-link>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Dari Tanggal</label>
                <input v-model="filters.start_date" @change="load" type="date" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs" />
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Sampai Tanggal</label>
                <input v-model="filters.end_date" @change="load" type="date" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs" />
            </div>
            <div class="flex gap-1">
                <button @click="applyPreset(7)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">7 Hari</button>
                <button @click="applyPreset(14)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">14 Hari</button>
                <button @click="applyPresetMonth()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">Bulan Ini</button>
            </div>
            <div class="min-w-[170px]">
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Armada / HO</label>
                <SearchableSelect
                    v-model="filters.armada_id"
                    :options="armadaFilterOptions"
                    placeholder="Semua Armada / HO"
                    :empty-value="0"
                    compact
                    @change="load"
                />
            </div>
            <div class="min-w-[170px]">
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Lokasi</label>
                <SearchableSelect
                    v-model="filters.lokasi"
                    :options="lokasiFilterOptions"
                    placeholder="Semua Lokasi"
                    empty-value=""
                    compact
                    @change="load"
                />
            </div>
            <div class="flex-1 min-w-[160px]">
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari PIN / Nama Crew</label>
                <input
                    v-model="filters.search"
                    @input="debouncedLoad"
                    type="text"
                    placeholder="Ketik PIN atau nama crew..."
                    class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                />
            </div>
        </div>

        <!-- Legend (Dynamic from Master Lokasi + Status Kehadiran) -->
        <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
            <span class="font-semibold text-slate-700 mr-1">Keterangan Kode:</span>
            <span
                v-for="lok in masters.lokasi_master"
                :key="lok.id"
                class="px-2 py-0.5 rounded font-semibold"
                :class="locationColorByCode(lok.kode)"
            >
                {{ lok.kode }} = {{ lok.nama }}
            </span>
            <span class="px-2 py-0.5 rounded font-semibold bg-amber-100 text-amber-800">STB = Standby</span>
            <span class="px-2 py-0.5 rounded font-semibold bg-rose-100 text-rose-800">A = Alfa</span>
            <span class="px-2 py-0.5 rounded font-semibold bg-orange-100 text-orange-800">SKT = Sakit</span>
            <span class="px-2 py-0.5 rounded font-semibold bg-cyan-100 text-cyan-800">IZN = Izin</span>
            <span class="px-2 py-0.5 rounded font-semibold bg-purple-100 text-purple-800">C = Cuti</span>
            <span class="px-2 py-0.5 rounded font-semibold bg-indigo-100 text-indigo-800">HO = Head Office</span>
            <span class="ml-auto text-slate-400">Titik hijau = Approved</span>
        </div>

        <!-- Matrix Table -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-xs">
            <div class="overflow-auto max-h-[calc(100vh-240px)] min-h-[320px]">
                <table class="w-full text-xs text-left border-separate border-spacing-0">
                    <thead class="sticky top-0 z-20">
                        <tr class="bg-slate-900 text-slate-200">
                            <th class="sticky top-0 left-0 z-30 bg-slate-900 px-3 py-2.5 min-w-[180px] border-r border-b border-slate-700">Nama Crew</th>
                            <th class="sticky top-0 z-20 bg-slate-900 px-3 py-2.5 min-w-[90px] border-r border-b border-slate-700">Armada</th>
                            <th
                                v-for="d in dates"
                                :key="d.date"
                                class="sticky top-0 z-20 px-1.5 py-2 text-center min-w-[38px] border-r border-b border-slate-800 tabular-nums"
                                :class="d.is_weekend ? 'bg-slate-800 text-amber-300' : 'bg-slate-900'"
                                :title="d.date"
                            >
                                <div class="text-[10px] opacity-70">{{ d.month }}</div>
                                <div class="font-bold">{{ d.day }}</div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.crew_id" class="group hover:bg-slate-50">
                            <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 px-3 py-2 border-r border-b border-slate-200">
                                <div class="font-semibold text-slate-900">{{ row.nama }}</div>
                                <div class="text-[10px] text-slate-500">{{ row.jabatan }}</div>
                            </td>
                            <td class="px-3 py-2 border-r border-b border-slate-200 font-medium text-slate-700 whitespace-nowrap">
                                {{ row.armada_kode }}
                            </td>
                            <td
                                v-for="d in dates"
                                :key="d.date"
                                class="p-1 text-center border-r border-b border-slate-100"
                                :class="d.is_weekend ? 'bg-slate-50/70' : ''"
                            >
                                <div
                                    v-if="row.cells[d.date]"
                                    class="relative inline-flex items-center justify-center w-7 h-7 rounded-md font-bold text-[11px] select-none"
                                    :class="cellStyle(row.cells[d.date])"
                                    :title="cellTooltip(row.nama, d.date, row.cells[d.date])"
                                >
                                    {{ row.cells[d.date].code }}
                                    <span
                                        v-if="row.cells[d.date].is_approved"
                                        class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-emerald-500 ring-1 ring-white"
                                    />
                                </div>
                                <span v-else class="text-slate-300">·</span>
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td :colspan="2 + dates.length" class="px-4 py-8 text-center text-slate-400">
                                Tidak ada data crew yang cocok dengan filter.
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

const today = new Date();
const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const addDays = (d, n) => {
    const copy = new Date(d);
    copy.setDate(copy.getDate() + n);
    return copy;
};
const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
const lastDayOfMonth = new Date(today.getFullYear(), today.getMonth() + 1, 0);

const filters = reactive({
    start_date: fmt(firstDayOfMonth),
    end_date: fmt(lastDayOfMonth),
    armada_id: 0,
    lokasi: '',
    search: '',
});

const dates = ref([]);
const rows = ref([]);
const masters = reactive({ armada: [], lokasi_list: [], lokasi_master: [] });

const armadaFilterOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...masters.armada.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

const lokasiFilterOptions = computed(() =>
    masters.lokasi_master.map((l) => ({ value: l.nama, label: l.nama, badge: l.kode }))
);

const locationPalette = [
    'bg-sky-100 text-sky-800',
    'bg-emerald-100 text-emerald-800',
    'bg-amber-100 text-amber-800',
    'bg-cyan-100 text-cyan-800',
    'bg-teal-100 text-teal-800',
    'bg-blue-100 text-blue-800',
    'bg-lime-100 text-lime-800',
    'bg-fuchsia-100 text-fuchsia-800',
];

function locationColorByCode(code) {
    const idx = masters.lokasi_master.findIndex((l) => l.kode === code);
    if (idx >= 0) {
        return locationPalette[idx % locationPalette.length];
    }
    return 'bg-cyan-100 text-cyan-800';
}

let timer = null;
function debouncedLoad() {
    clearTimeout(timer);
    timer = setTimeout(load, 250);
}

function applyPreset(totalDays) {
    filters.start_date = fmt(addDays(today, -Math.floor(totalDays / 2)));
    filters.end_date = fmt(addDays(today, Math.ceil(totalDays / 2) - 1));
    load();
}

function applyPresetMonth() {
    const first = new Date(today.getFullYear(), today.getMonth(), 1);
    const last = new Date(today.getFullYear(), today.getMonth() + 1, 0);
    filters.start_date = fmt(first);
    filters.end_date = fmt(last);
    load();
}

function cellStyle(cell) {
    if (cell.status === 'standby') return 'bg-amber-100 text-amber-800';
    if (cell.status === 'alfa') return 'bg-rose-100 text-rose-800';
    if (cell.status === 'sakit') return 'bg-orange-100 text-orange-800';
    if (cell.status === 'izin') return 'bg-cyan-100 text-cyan-800';
    if (cell.status === 'cuti') return 'bg-purple-100 text-purple-800';
    if (cell.status === 'rumah') return 'bg-slate-200 text-slate-700';
    if (cell.status === 'ho') return 'bg-indigo-100 text-indigo-800';
    return locationColorByCode(cell.code);
}

function cellTooltip(nama, date, cell) {
    const lok = cell.lokasi || '-';
    const arm = cell.armada_kode ? ` · ${cell.armada_kode}` : '';
    const telat = cell.status === 'ho' && Number(cell.menit_terlambat || 0) > 0 ? ` · Telat ${cell.menit_terlambat} mnt` : '';
    const app = cell.is_approved ? ' (Approved)' : ' (Belum Acc)';
    return `${nama} | ${date} | ${cell.status.toUpperCase()} — ${lok}${arm}${telat}${app}`;
}

async function load() {
    const params = new URLSearchParams({
        start_date: filters.start_date,
        end_date: filters.end_date,
        armada_id: String(filters.armada_id || 0),
        lokasi: filters.lokasi || '',
        search: filters.search || '',
    });
    const res = await apiRequest(`/api/absensi/matrix?${params.toString()}`);
    dates.value = res.dates;
    rows.value = res.rows;
    masters.armada = res.masters.armada;
    masters.lokasi_list = res.masters.lokasi_list;
    masters.lokasi_master = res.masters.lokasi_master || [];
}

onMounted(load);
</script>
