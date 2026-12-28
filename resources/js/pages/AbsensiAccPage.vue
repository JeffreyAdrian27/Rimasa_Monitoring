<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Acc Absensi Crew</h2>
                <p class="text-xs text-slate-500">
                    Review dan setujui data hasil input absensi harian/range dari pegawai. Data yang sudah di-approve otomatis terkunci dan masuk perhitungan slip gaji.
                </p>
            </div>
            <div v-if="authStore.can('acc_absensi', 'approve')" class="flex flex-wrap gap-2">
                <button
                    v-if="selectedIds.length > 0"
                    @click="approveSelected"
                    class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer"
                >
                    Approve Terpilih ({{ selectedIds.length }})
                </button>
                <button
                    v-if="counts.pending > 0"
                    @click="approveAllFiltered"
                    class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                >
                    Approve Semua Menunggu Acc ({{ counts.pending }})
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
                <button
                    v-if="filters.start_date || filters.end_date"
                    type="button"
                    @click="clearDates"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer"
                >
                    Reset Tanggal
                </button>
            </div>

            <div class="flex gap-1.5">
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
                <button
                    @click="setStatus('all')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Semua ({{ counts.all }})
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th v-if="authStore.can('acc_absensi', 'approve')" class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allPendingSelected"
                                    :disabled="!pendingRows.length"
                                    @change="toggleSelectAll"
                                    class="rounded"
                                />
                            </th>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5">Crew</th>
                            <th class="px-4 py-2.5">Armada</th>
                            <th class="px-4 py-2.5">Proyek / Lokasi</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Diinput Oleh</th>
                            <th class="px-4 py-2.5">Approval</th>
                            <th v-if="authStore.can('acc_absensi', 'approve')" class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in records" :key="r.id" class="hover:bg-slate-50">
                            <td v-if="authStore.can('acc_absensi', 'approve')" class="px-3 py-2.5 text-center">
                                <input
                                    v-if="!r.is_approved"
                                    type="checkbox"
                                    :value="r.id"
                                    v-model="selectedIds"
                                    class="rounded"
                                />
                            </td>
                            <td class="px-4 py-2.5 tabular-nums text-xs font-medium text-slate-700 whitespace-nowrap">{{ formatTanggalId(r.tanggal) }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-900">{{ r.crew?.nama }}</div>
                                <div class="text-[11px] text-slate-400">{{ r.crew?.jabatan?.nama }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs font-semibold text-slate-700">{{ r.armada?.kode || 'Rumah/HO' }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-700 font-medium">{{ r.proyek_status?.nama || r.lokasi || '-' }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-slate-100 text-slate-700">
                                    {{ r.status_kehadiran.replace('_', ' ') }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ r.input_user?.name || '-' }}</td>
                            <td class="px-4 py-2.5">
                                <div v-if="r.is_approved">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Approved</span>
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ r.approved_user?.name || '' }}</div>
                                </div>
                                <span v-else class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">Menunggu Acc</span>
                            </td>
                            <td v-if="authStore.can('acc_absensi', 'approve')" class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button
                                        v-if="!r.is_approved"
                                        @click="approveOne(r.id)"
                                        title="Approve"
                                        aria-label="Approve absensi"
                                        class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 transition-colors cursor-pointer"
                                    >
                                        <CheckCircle2 class="w-4 h-4" />
                                    </button>
                                    <button
                                        v-if="!r.is_approved"
                                        @click="rejectOrUnlock(r)"
                                        title="Tolak / Kembalikan untuk input ulang"
                                        aria-label="Tolak absensi"
                                        class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    >
                                        <XCircle class="w-4 h-4" />
                                    </button>
                                    <button
                                        v-if="r.is_approved && authStore.user?.is_admin"
                                        @click="rejectOrUnlock(r)"
                                        title="Buka Kunci Approval (Admin)"
                                        aria-label="Buka kunci"
                                        class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 transition-colors cursor-pointer"
                                    >
                                        <Unlock class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!records.length">
                            <td :colspan="authStore.can('acc_absensi', 'approve') ? 10 : 8" class="px-4 py-8 text-center text-xs text-slate-400">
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
import { computed, onMounted, reactive, ref } from 'vue';
import { CheckCircle2, Unlock, XCircle } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';
import { useAutoRefresh } from '@/composables/useAutoRefresh';

function formatTanggalId(val) {
    if (!val) return '-';
    const s = String(val).slice(0, 10);
    const p = s.split('-');
    return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : s;
}

const filters = reactive({
    start_date: '',
    end_date: '',
    armada_id: 0,
    status: 'pending',
});

const records = ref([]);
const armadaList = ref([]);
const counts = reactive({ pending: 0, approved: 0, all: 0 });
const selectedIds = ref([]);
const notice = ref('');
const errorMsg = ref('');

const armadaOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

const pendingRows = computed(() => records.value.filter((r) => !r.is_approved));
const allPendingSelected = computed(
    () => pendingRows.value.length > 0 && pendingRows.value.every((r) => selectedIds.value.includes(r.id))
);

function toggleSelectAll(e) {
    selectedIds.value = e.target.checked ? pendingRows.value.map((r) => r.id) : [];
}

function setStatus(s) {
    filters.status = s;
    load();
}

function clearDates() {
    filters.start_date = '';
    filters.end_date = '';
    load();
}

async function load({ silent = false } = {}) {
    if (!silent) selectedIds.value = [];
    const params = new URLSearchParams({
        armada_id: String(filters.armada_id || 0),
        status: filters.status,
    });
    if (filters.start_date) params.set('start_date', filters.start_date);
    if (filters.end_date) params.set('end_date', filters.end_date);
    const res = await apiRequest(`/api/absensi/acc-list?${params.toString()}`, { silent });
    records.value = res.records || [];
    armadaList.value = res.armada || [];
    Object.assign(counts, res.counts || { pending: 0, approved: 0, all: 0 });
}

async function approveOne(id) {
    await runApprove({ ids: [id] });
}

async function approveSelected() {
    if (!selectedIds.value.length) return;
    await runApprove({ ids: selectedIds.value });
}

async function approveAllFiltered() {
    if (!window.confirm(`Approve seluruh ${counts.pending} data absensi yang menunggu Acc pada filter ini?`)) return;
    await runApprove({
        approve_all: true,
        start_date: filters.start_date || null,
        end_date: filters.end_date || null,
        armada_id: filters.armada_id || null,
    });
}

async function runApprove(payload) {
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest('/api/absensi/approve', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function rejectOrUnlock(r) {
    const msg = r.is_approved
        ? `Buka kunci approval absensi ${r.crew?.nama} (${r.tanggal})?`
        : `Tolak dan hapus absensi ${r.crew?.nama} (${r.tanggal}) agar diinput ulang?`;
    if (!window.confirm(msg)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/absensi/${r.id}/reject`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () => selectedIds.value.length > 0,
});
</script>
