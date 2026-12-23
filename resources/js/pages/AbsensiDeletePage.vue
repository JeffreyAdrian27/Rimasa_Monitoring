<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Delete Absensi Crew</h2>
                <p class="text-xs text-slate-500">
                    Hapus data absensi crew (baik yang masih menunggu Acc maupun yang sudah di-approve). Periode Cut Off yang masih terbuka otomatis dihitung ulang setelah penghapusan.
                </p>
            </div>
            <div v-if="authStore.can('delete_absensi', 'delete')" class="flex flex-wrap gap-2">
                <button
                    v-if="selectedIds.length > 0"
                    :disabled="deleting"
                    @click="deleteSelected"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                >
                    <Trash2 class="w-3.5 h-3.5" />
                    Hapus Terpilih ({{ selectedIds.length }})
                </button>
                <button
                    v-if="records.length > 0"
                    :disabled="deleting"
                    @click="deleteAllFiltered"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-900 hover:bg-rose-700 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                >
                    <Trash2 class="w-3.5 h-3.5" />
                    Hapus Semua Sesuai Filter ({{ records.length }})
                </button>
            </div>
        </div>

        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ errorMsg }}
        </div>

        <!-- Filter Bar -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Dari Tanggal</label>
                    <input v-model="filters.start_date" @change="load" type="date" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Sampai Tanggal</label>
                    <input v-model="filters.end_date" @change="load" type="date" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs" />
                </div>
                <div class="min-w-[180px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Armada / HO</label>
                    <SearchableSelect
                        v-model="filters.armada_id"
                        :options="armadaOptions"
                        placeholder="Semua Armada / HO"
                        :empty-value="0"
                        compact
                        @change="load"
                    />
                </div>
                <div class="min-w-[200px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari PIN / Nama Crew</label>
                    <input
                        v-model="filters.search"
                        @input="debouncedLoad"
                        type="text"
                        placeholder="Ketik PIN, NIK, atau nama..."
                        class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs"
                    />
                </div>
            </div>

            <div class="flex gap-1.5">
                <button
                    @click="setStatus('all')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Semua ({{ counts.all }})
                </button>
                <button
                    @click="setStatus('pending')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'pending' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Menunggu Acc ({{ counts.pending }})
                </button>
                <button
                    @click="setStatus('approved')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'approved' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Approved ({{ counts.approved }})
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th v-if="authStore.can('delete_absensi', 'delete')" class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allSelected"
                                    :disabled="!records.length"
                                    @change="toggleSelectAll"
                                    class="rounded"
                                />
                            </th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">PIN</th>
                            <th class="px-4 py-2.5">Crew</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Armada</th>
                            <th class="px-4 py-2.5">Proyek / Lokasi</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Diinput Oleh</th>
                            <th class="px-4 py-2.5">Approval</th>
                            <th v-if="authStore.can('delete_absensi', 'delete')" class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in records" :key="r.id" class="hover:bg-slate-50">
                            <td v-if="authStore.can('delete_absensi', 'delete')" class="px-3 py-2.5 text-center">
                                <input
                                    type="checkbox"
                                    :value="r.id"
                                    v-model="selectedIds"
                                    class="rounded"
                                />
                            </td>
                            <td class="px-4 py-2.5 tabular-nums text-xs font-medium text-slate-700 whitespace-nowrap">{{ formatDateId(r.tanggal) }}</td>
                            <td class="px-4 py-2.5 tabular-nums text-xs font-semibold text-sky-700 whitespace-nowrap">{{ r.crew?.pin || '-' }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-900">{{ r.crew?.nama }}</div>
                                <div class="text-[11px] text-slate-400">{{ r.crew?.jabatan?.nama }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs font-semibold text-slate-700 whitespace-nowrap">{{ r.armada?.kode || 'Rumah/HO' }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-700 font-medium">{{ r.proyek_status?.nama || r.lokasi || '-' }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-slate-100 text-slate-700">
                                    {{ r.status_kehadiran.replace('_', ' ') }}
                                </span>
                                <span v-if="r.menit_terlambat > 0" class="ml-1 text-[10px] font-medium text-rose-600">
                                    ({{ r.menit_terlambat }} mnt)
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ r.input_user?.name || '-' }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <div v-if="r.is_approved">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Approved</span>
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ r.approved_user?.name || '' }}</div>
                                </div>
                                <span v-else class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">Menunggu Acc</span>
                            </td>
                            <td v-if="authStore.can('delete_absensi', 'delete')" class="px-4 py-2.5 text-right whitespace-nowrap">
                                <button
                                    :disabled="deleting"
                                    @click="deleteOne(r)"
                                    title="Hapus absensi ini"
                                    aria-label="Hapus absensi"
                                    class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 disabled:opacity-50 transition-colors cursor-pointer"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!records.length">
                            <td :colspan="authStore.can('delete_absensi', 'delete') ? 10 : 8" class="px-4 py-8 text-center text-xs text-slate-400">
                                Tidak ada data absensi pada filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { Trash2 } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';

const today = new Date();
const fmt = (d) => d.toISOString().slice(0, 10);
const addDays = (d, n) => {
    const c = new Date(d);
    c.setDate(c.getDate() + n);
    return c;
};

function formatDateId(val) {
    if (!val) return '-';
    const s = String(val).slice(0, 10);
    const parts = s.split('-');
    if (parts.length !== 3) return s;
    return `${parts[2]}-${parts[1]}-${parts[0]}`;
}

const filters = reactive({
    start_date: fmt(addDays(today, -7)),
    end_date: fmt(addDays(today, 7)),
    armada_id: 0,
    status: 'all',
    search: '',
});

const records = ref([]);
const armadaList = ref([]);
const counts = reactive({ pending: 0, approved: 0, all: 0 });
const selectedIds = ref([]);
const notice = ref('');
const errorMsg = ref('');
const deleting = ref(false);
let searchTimer = null;

const armadaOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

const allSelected = computed(
    () => records.value.length > 0 && records.value.every((r) => selectedIds.value.includes(r.id))
);

function toggleSelectAll(e) {
    selectedIds.value = e.target.checked ? records.value.map((r) => r.id) : [];
}

function setStatus(s) {
    filters.status = s;
    load();
}

function debouncedLoad() {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        load();
    }, 300);
}

async function load() {
    selectedIds.value = [];
    const params = new URLSearchParams({
        start_date: filters.start_date,
        end_date: filters.end_date,
        armada_id: String(filters.armada_id || 0),
        status: filters.status,
    });
    if (filters.search.trim()) {
        params.set('search', filters.search.trim());
    }
    const res = await apiRequest(`/api/absensi/delete-list?${params.toString()}`);
    records.value = res.records || [];
    armadaList.value = res.armada || [];
    Object.assign(counts, res.counts || { pending: 0, approved: 0, all: 0 });
}

async function deleteOne(r) {
    const label = `${r.crew?.nama || 'Crew'} (${formatDateId(r.tanggal)})`;
    if (!window.confirm(`Hapus permanen data absensi ${label}?`)) return;
    await runDelete({ ids: [r.id] });
}

async function deleteSelected() {
    if (!selectedIds.value.length) return;
    if (!window.confirm(`Hapus permanen ${selectedIds.value.length} data absensi yang dipilih?`)) return;
    await runDelete({ ids: selectedIds.value });
}

async function deleteAllFiltered() {
    if (!records.value.length) return;
    if (!window.confirm(`Hapus permanen seluruh ${records.value.length} data absensi sesuai filter aktif (${formatDateId(filters.start_date)} s/d ${formatDateId(filters.end_date)})?`)) return;
    await runDelete({
        delete_all_filtered: true,
        start_date: filters.start_date,
        end_date: filters.end_date,
        armada_id: filters.armada_id || 0,
        status: filters.status,
        search: filters.search.trim() || null,
    });
}

async function runDelete(payload) {
    notice.value = '';
    errorMsg.value = '';
    deleting.value = true;
    try {
        const res = await apiRequest('/api/absensi/bulk-delete', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menghapus data absensi.';
    } finally {
        deleting.value = false;
    }
}

onBeforeUnmount(() => {
    if (searchTimer) clearTimeout(searchTimer);
});

onMounted(load);
</script>
