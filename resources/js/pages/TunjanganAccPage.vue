<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Acc Tunjangan Crew</h2>
                <p class="text-xs text-slate-500">
                    Review pengajuan tunjangan crew dari pegawai. Sebelum di-ACC, Rekap Tunjangan &amp; Slip Gaji tetap memakai data yang sudah di-ACC. Klik <strong>Minta Revisi</strong> bila pegawai perlu memperbaiki tunjangan yang sudah terkunci.
                </p>
            </div>
            <div v-if="canApprove && selectedIds.length > 0" class="flex flex-wrap gap-2">
                <button
                    :disabled="processing"
                    @click="approveSelected"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                >
                    <CheckCircle2 class="w-3.5 h-3.5" />
                    ACC &amp; Simpan Terpilih ({{ selectedIds.length }})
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
        <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                <div class="w-full sm:w-56">
                    <input
                        v-model="filters.search"
                        @input="debouncedLoad"
                        type="text"
                        placeholder="Cari PIN, NIK, atau nama..."
                        class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                    />
                </div>
                <div class="w-full sm:w-52">
                    <SearchableSelect
                        v-model="filters.armada_id"
                        :options="armadaOptions"
                        placeholder="Semua Armada / HO"
                        :empty-value="0"
                        compact
                        @change="load"
                    />
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button
                    @click="setStatus('pending')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'pending' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Menunggu ACC ({{ counts.pending }})
                </button>
                <button
                    @click="setStatus('revision')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'revision' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Perlu Revisi ({{ counts.revision }})
                </button>
                <button
                    @click="setStatus('approved')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                    :class="filters.status === 'approved' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    Approved / Terkunci ({{ counts.approved }})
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
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th v-if="canApprove" class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allSelectableChecked"
                                    :disabled="!selectableRows.length"
                                    @change="toggleSelectAll"
                                    class="rounded"
                                />
                            </th>
                            <th class="px-3 py-2.5 whitespace-nowrap">PIN</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Crew &amp; Armada</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Tunjangan Aktif (Approved)</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Tunjangan Diajukan</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Diinput Oleh</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Status</th>
                            <th v-if="canApprove" class="px-3 py-2.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in records" :key="r.id" class="hover:bg-slate-50">
                            <td v-if="canApprove" class="px-3 py-2.5 text-center">
                                <input
                                    v-if="r.tunjangan_approval_status !== 'approved'"
                                    type="checkbox"
                                    :value="r.id"
                                    v-model="selectedIds"
                                    class="rounded"
                                />
                            </td>
                            <td class="px-3 py-2.5 font-mono font-bold text-xs text-sky-700 whitespace-nowrap">{{ r.pin || '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-semibold text-sm text-slate-900">{{ r.nama }}</div>
                                <div class="text-[11px] text-slate-400">{{ r.jabatan || '-' }} · {{ r.armada_nama || 'HO' }}</div>
                            </td>
                            <td class="px-3 py-2.5 space-y-0.5">
                                <div v-if="r.tunjangan_proyek > 0 || r.tunjangan_opr > 0 || (r.tunjangan_tambahan || []).length">
                                    <div v-if="r.tunjangan_proyek > 0">Proyek: <strong class="tabular-nums">{{ formatRupiah(r.tunjangan_proyek) }}</strong></div>
                                    <div v-if="r.tunjangan_opr > 0">OPR (T25): <strong class="tabular-nums">{{ formatRupiah(r.tunjangan_opr) }}</strong></div>
                                    <div v-for="(t, i) in (r.tunjangan_tambahan || []).filter((x) => x.is_active !== false && x.nominal > 0)" :key="i" class="text-slate-600">
                                        {{ t.nama }}: <strong class="tabular-nums">{{ formatRupiah(t.nominal) }}</strong>
                                    </div>
                                </div>
                                <span v-else class="text-slate-400 italic">Belum ada</span>
                            </td>
                            <td class="px-3 py-2.5 space-y-0.5">
                                <template v-if="r.tunjangan_pending_payload">
                                    <div v-if="Number(r.tunjangan_pending_payload.tunjangan_proyek || 0) > 0" class="text-sky-800">
                                        Proyek: <strong class="tabular-nums">{{ formatRupiah(r.tunjangan_pending_payload.tunjangan_proyek) }}</strong>
                                    </div>
                                    <div v-if="Number(r.tunjangan_pending_payload.tunjangan_opr || 0) > 0" class="text-indigo-800">
                                        OPR (T25): <strong class="tabular-nums">{{ formatRupiah(r.tunjangan_pending_payload.tunjangan_opr) }}</strong>
                                    </div>
                                    <div
                                        v-for="(t, i) in (r.tunjangan_pending_payload.tunjangan_tambahan || []).filter((x) => x.is_active !== false && Number(x.nominal || 0) > 0)"
                                        :key="i"
                                        class="text-slate-700"
                                    >
                                        {{ t.nama }}: <strong class="tabular-nums">{{ formatRupiah(t.nominal) }}</strong>
                                    </div>
                                    <div
                                        v-if="Number(r.tunjangan_pending_payload.tunjangan_proyek || 0) === 0 && Number(r.tunjangan_pending_payload.tunjangan_opr || 0) === 0 && !(r.tunjangan_pending_payload.tunjangan_tambahan || []).some((x) => x.is_active !== false && Number(x.nominal || 0) > 0)"
                                        class="text-slate-400 italic"
                                    >
                                        Rp 0 (kosong)
                                    </div>
                                </template>
                                <span v-else class="text-slate-400">-</span>
                            </td>
                            <td class="px-3 py-2.5 text-slate-600 whitespace-nowrap">{{ r.tunjangan_submitted_by_name || '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span
                                    v-if="r.tunjangan_approval_status === 'approved'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700 whitespace-nowrap"
                                >
                                    <Lock class="w-3 h-3 shrink-0" /> Approved
                                </span>
                                <div v-else-if="r.tunjangan_approval_status === 'revision'">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700 whitespace-nowrap">
                                        Perlu Revisi
                                    </span>
                                    <div v-if="r.tunjangan_approval_note" class="text-[11px] text-rose-600 mt-0.5 max-w-[200px] whitespace-normal">
                                        {{ r.tunjangan_approval_note }}
                                    </div>
                                </div>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700 whitespace-nowrap"
                                >
                                    Menunggu ACC
                                </span>
                            </td>
                            <td v-if="canApprove" class="px-3 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <template v-if="r.tunjangan_approval_status !== 'approved'">
                                        <button
                                            type="button"
                                            :disabled="processing"
                                            @click="approveOne(r)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-[11px] font-semibold cursor-pointer"
                                        >
                                            <CheckCircle2 class="w-3.5 h-3.5" />
                                            ACC &amp; Simpan
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="processing"
                                            @click="openReviseModal(r)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 text-rose-700 text-[11px] font-semibold cursor-pointer"
                                        >
                                            <RotateCcw class="w-3.5 h-3.5" />
                                            Revisi
                                        </button>
                                    </template>
                                    <button
                                        v-else
                                        type="button"
                                        :disabled="processing"
                                        @click="openReviseModal(r)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 disabled:opacity-50 text-amber-800 text-[11px] font-semibold cursor-pointer"
                                    >
                                        <RotateCcw class="w-3.5 h-3.5" />
                                        Minta Revisi
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!records.length">
                            <td :colspan="canApprove ? 8 : 6" class="px-4 py-8 text-center text-xs text-slate-400">
                                Tidak ada data tunjangan pada filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Catatan Revisi -->
        <div
            v-if="reviseTarget"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="reviseTarget = null"
        >
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-sm font-bold text-slate-900">Minta Revisi Tunjangan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ reviseTarget.nama }} (PIN {{ reviseTarget.pin || '-' }})</p>
                </div>
                <form @submit.prevent="submitRevise" class="p-5 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Revisi <span class="text-rose-500">*</span></label>
                        <textarea
                            v-model="reviseNote"
                            rows="3"
                            required
                            placeholder="Tuliskan bagian tunjangan yang perlu diperbaiki oleh pegawai..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-rose-500"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="reviseTarget = null"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="processing || !reviseNote.trim()"
                            class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ processing ? 'Menyimpan...' : 'Kirim Revisi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { CheckCircle2, Lock, RotateCcw } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';
import { useAutoRefresh } from '@/composables/useAutoRefresh';

function formatRupiah(val) {
    return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
}

const canApprove = computed(() => authStore.can('acc_tunjangan', 'approve'));

const filters = reactive({
    status: 'pending',
    search: '',
    armada_id: 0,
});

const records = ref([]);
const armadaList = ref([]);
const counts = reactive({ pending: 0, revision: 0, approved: 0, all: 0 });
const selectedIds = ref([]);
const notice = ref('');
const errorMsg = ref('');
const processing = ref(false);
const reviseTarget = ref(null);
const reviseNote = ref('');
let searchTimer = null;

const armadaOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

const selectableRows = computed(() => records.value.filter((r) => r.tunjangan_approval_status !== 'approved'));
const allSelectableChecked = computed(
    () => selectableRows.value.length > 0 && selectableRows.value.every((r) => selectedIds.value.includes(r.id))
);

function toggleSelectAll(e) {
    selectedIds.value = e.target.checked ? selectableRows.value.map((r) => r.id) : [];
}

function setStatus(s) {
    filters.status = s;
    load();
}

function debouncedLoad() {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => load(), 300);
}

async function load({ silent = false } = {}) {
    if (!silent) selectedIds.value = [];
    const params = new URLSearchParams({ status: filters.status });
    if (filters.search.trim()) params.set('search', filters.search.trim());
    if (filters.armada_id) params.set('armada_id', String(filters.armada_id));
    const res = await apiRequest(`/api/payroll/tunjangan/acc-list?${params.toString()}`, { silent });
    records.value = res.records || [];
    armadaList.value = res.armada || [];
    Object.assign(counts, res.counts || { pending: 0, revision: 0, approved: 0, all: 0 });
}

async function approveOne(r) {
    if (!window.confirm(`ACC & Simpan pengajuan tunjangan untuk ${r.nama}?`)) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest(`/api/payroll/crew/${r.id}/tunjangan/approve`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menyetujui tunjangan.';
    } finally {
        processing.value = false;
    }
}

async function approveSelected() {
    if (!selectedIds.value.length) return;
    if (!window.confirm(`ACC & Simpan ${selectedIds.value.length} pengajuan tunjangan terpilih?`)) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest('/api/payroll/tunjangan/approve-bulk', {
            method: 'POST',
            body: JSON.stringify({ ids: selectedIds.value }),
        });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menyetujui tunjangan terpilih.';
    } finally {
        processing.value = false;
    }
}

function openReviseModal(r) {
    reviseTarget.value = r;
    reviseNote.value = r.tunjangan_approval_note || '';
}

async function submitRevise() {
    if (!reviseTarget.value || !reviseNote.value.trim()) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest(`/api/payroll/crew/${reviseTarget.value.id}/tunjangan/revise`, {
            method: 'POST',
            body: JSON.stringify({ note: reviseNote.value.trim() }),
        });
        notice.value = res.message;
        reviseTarget.value = null;
        reviseNote.value = '';
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal mengirim permintaan revisi.';
    } finally {
        processing.value = false;
    }
}

onBeforeUnmount(() => {
    if (searchTimer) clearTimeout(searchTimer);
});

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () => Boolean(processing.value || reviseTarget.value || selectedIds.value.length > 0),
});
</script>
