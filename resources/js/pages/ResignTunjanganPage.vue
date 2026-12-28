<template>
    <div class="space-y-5">
        <!-- Filter Bar -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Rekap Tunjangan Crew Resign</h2>
                    <p class="text-xs text-slate-500">
                        Rincian tunjangan prorata (Tunjangan Proyek, OPR T25 &amp; Tunjangan Tambahan) untuk crew yang sudah masuk Final Settlement (Resign).
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="w-full sm:w-56">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari PIN / NIK / nama / jabatan..."
                        class="w-full h-[34px] px-3 rounded-lg border border-slate-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                    />
                </div>
                <div class="w-full sm:w-52">
                    <SearchableSelect
                        v-model="armadaFilter"
                        :options="armadaOptions"
                        placeholder="Semua Armada / HO"
                        :empty-value="0"
                        compact
                    />
                </div>
                <button
                    type="button"
                    @click="exportExcelSmart"
                    :disabled="filteredRows.length === 0"
                    class="inline-flex items-center gap-1.5 px-3.5 h-[34px] rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold transition-colors cursor-pointer"
                >
                    <Download class="w-3.5 h-3.5" />
                    <span v-if="selectedIds.length > 0">Export Excel Terpilih ({{ selectedIds.length }})</span>
                    <span v-else>Export Excel ({{ filteredRows.length }})</span>
                </button>
                <span class="text-xs text-slate-500 font-medium tabular-nums">
                    {{ filteredRows.length }}/{{ settlements.length }} data
                </span>
            </div>
        </div>

        <!-- Tabel Rincian Tunjangan Crew Resign -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Rincian Tunjangan per Crew Resign</h3>
                    <p class="text-xs text-slate-500">
                        Centang crew tertentu untuk <strong>Export Excel Terpilih</strong>, atau export semua / per crew.
                    </p>
                </div>
                <div v-if="selectedIds.length" class="flex items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold tabular-nums">
                        {{ selectedIds.length }} crew terpilih
                    </span>
                    <button
                        type="button"
                        @click="selectedIds = []"
                        class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 font-medium cursor-pointer"
                    >
                        Kosongkan
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left align-top">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-3 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSelected"
                                    :disabled="filteredRows.length === 0"
                                    @change="toggleAllFiltered"
                                    title="Pilih semua crew yang tampil"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </th>
                            <th class="px-4 py-3 w-64">Crew &amp; Periode Resign</th>
                            <th class="px-4 py-3">Rincian Tunjangan yang Didapat</th>
                            <th class="px-4 py-3 text-right w-44">Total Tunjangan</th>
                            <th class="px-4 py-3 text-right w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr
                            v-for="s in filteredRows"
                            :key="s.id"
                            class="transition-colors"
                            :class="selectedIds.includes(s.id) ? 'bg-emerald-50/40' : 'hover:bg-slate-50/70'"
                        >
                            <td class="px-3 py-3 text-center align-top">
                                <input
                                    type="checkbox"
                                    :checked="selectedIds.includes(s.id)"
                                    @change="toggleRow(s.id)"
                                    class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="font-semibold text-sm text-slate-900">{{ s.crew?.nama || '-' }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    <span class="font-mono">{{ s.crew?.pin || s.crew?.nik || '-' }}</span>
                                    · {{ s.crew?.jabatan?.nama || '-' }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ s.crew?.armada ? (s.crew.armada.nama || s.crew.armada.kode) : 'Rumah / HO' }}
                                </div>
                                <div class="flex flex-wrap items-center gap-1 mt-1.5">
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-semibold tabular-nums">
                                        Resign: {{ formatTanggalId(s.tanggal_resign) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold tabular-nums">
                                        {{ formatTanggalId(s.periode_mulai) }} s/d {{ formatTanggalId(s.periode_selesai) }}
                                    </span>
                                </div>
                                <div v-if="s.crew?.nama_bank || s.crew?.no_rekening" class="text-[10px] text-slate-400 mt-1">
                                    {{ s.crew?.nama_bank }} · {{ s.crew?.no_rekening }}
                                </div>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="space-y-1">
                                    <div
                                        v-for="(d, idx) in settlementTunjanganItems(s)"
                                        :key="idx"
                                        class="flex items-center justify-between gap-4 border-b border-slate-100 pb-1 last:border-b-0"
                                    >
                                        <span class="text-slate-700">{{ formatKomponenLabel(d.komponen) }}</span>
                                        <span class="tabular-nums font-medium text-slate-900 whitespace-nowrap">{{ formatRupiah(d.nominal) }}</span>
                                    </div>
                                    <div v-if="!settlementTunjanganItems(s).length" class="text-slate-400 italic">
                                        Tidak ada tunjangan pada periode resign ini
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right align-top">
                                <div class="text-sm font-bold text-emerald-700 tabular-nums">
                                    {{ formatRupiah(settlementTotalTunjangan(s)) }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right align-top whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="exportSingleExcel(s)"
                                    title="Export Excel tunjangan crew resign ini"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-semibold cursor-pointer"
                                >
                                    <Download class="w-3 h-3" />
                                    Excel
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!filteredRows.length">
                            <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-400">
                                Belum ada data Final Settlement (Resign) yang cocok dengan filter ini.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot v-if="filteredRows.length" class="bg-slate-900 text-white font-bold text-xs">
                        <tr>
                            <td colspan="2" class="px-4 py-3">GRAND TOTAL ({{ filteredRows.length }} Crew)</td>
                            <td class="px-4 py-3 text-right tabular-nums text-sky-300">
                                Proyek: {{ formatRupiah(summary.proyek) }} · Tambahan: {{ formatRupiah(summary.tambahan) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-base text-emerald-300">{{ formatRupiah(summary.total) }}</td>
                            <td class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Download } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { useAutoRefresh } from '@/composables/useAutoRefresh';

const settlements = ref([]);
const armadaList = ref([]);
const search = ref('');
const armadaFilter = ref(0);
const selectedIds = ref([]);

const armadaOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

function formatTanggalId(val) {
    if (!val) return '-';
    const s = String(val).slice(0, 10);
    const p = s.split('-');
    return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : s;
}

function formatKomponenLabel(komponen) {
    const raw = String(komponen || '').trim();
    if (!raw) return '-';
    if (/^tunjangan\b/i.test(raw)) {
        const acronyms = new Set(['OPR', 'T25', 'HO', 'BPJS', 'TK', 'PPH', 'HSE', 'KKM', 'BM', 'IT', 'HR', 'SPV']);
        return raw
            .split(/\s+/)
            .map((w) => {
                if (/^\(\d+\/(?:25|30)$/.test(w) || /^hr\)$/i.test(w)) return w.toLowerCase();
                const stripped = w.replace(/^[(\[]+|[)\],./-]+$/g, '').toUpperCase();
                if (acronyms.has(stripped)) return w.toUpperCase();
                return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
            })
            .join(' ');
    }
    return raw;
}

function settlementTunjanganItems(s) {
    const pend = Array.isArray(s.details?.pendapatan) ? s.details.pendapatan : [];
    return pend.filter((d) => {
        const k = String(d.komponen || '').toLowerCase();
        return !k.startsWith('upah harian') && !k.startsWith('basic');
    });
}

function settlementTotalTunjangan(s) {
    return settlementTunjanganItems(s).reduce((sum, d) => sum + Number(d.nominal || 0), 0);
}

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    const armId = Number(armadaFilter.value || 0);
    return settlements.value.filter((s) => {
        if (armId === -1 && s.crew?.armada_id) return false;
        if (armId > 0 && Number(s.crew?.armada_id) !== armId) return false;
        if (!q) return true;
        return (
            String(s.crew?.nama || '').toLowerCase().includes(q) ||
            String(s.crew?.pin || '').toLowerCase().includes(q) ||
            String(s.crew?.nik || '').toLowerCase().includes(q) ||
            String(s.crew?.jabatan?.nama || '').toLowerCase().includes(q)
        );
    });
});

const summary = computed(() => {
    let proyek = 0;
    let tambahan = 0;
    for (const s of filteredRows.value) {
        for (const d of settlementTunjanganItems(s)) {
            const nom = Number(d.nominal || 0);
            if (String(d.komponen || '').toLowerCase().startsWith('tunjangan proyek')) {
                proyek += nom;
            } else {
                tambahan += nom;
            }
        }
    }
    return { proyek, tambahan, total: proyek + tambahan };
});

const allFilteredSelected = computed(
    () => filteredRows.value.length > 0 && filteredRows.value.every((s) => selectedIds.value.includes(s.id))
);

function toggleAllFiltered(e) {
    const visibleIds = filteredRows.value.map((s) => s.id);
    if (e.target.checked) {
        selectedIds.value = Array.from(new Set([...selectedIds.value, ...visibleIds]));
    } else {
        selectedIds.value = selectedIds.value.filter((id) => !visibleIds.includes(id));
    }
}

function toggleRow(id) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

watch(armadaFilter, () => {
    selectedIds.value = [];
});

function toSlipLike(s) {
    const pend = Array.isArray(s.details?.pendapatan) ? s.details.pendapatan : [];
    const peng = Array.isArray(s.details?.pengurang) ? s.details.pengurang : [];
    return {
        id: s.id,
        crew: s.crew,
        periode: {
            id: s.id,
            nama: `${formatTanggalId(s.periode_mulai)} s/d ${formatTanggalId(s.periode_selesai)}`,
            tanggal_mulai: s.periode_mulai,
            tanggal_selesai: s.periode_selesai,
        },
        details: [
            ...pend.map((d) => ({ jenis: 'pendapatan', komponen: d.komponen, nominal: Number(d.nominal || 0) })),
            ...peng.map((d) => ({ jenis: 'pengurang', komponen: d.komponen, nominal: Number(d.nominal || 0) })),
        ],
    };
}

function selectedArmadaTitle() {
    const armId = Number(armadaFilter.value || 0);
    if (armId === -1) return 'HO (Head Office)';
    if (armId > 0) {
        const found = armadaList.value.find((a) => Number(a.id) === armId);
        return found ? found.nama || found.kode : 'Semua Armada';
    }
    return 'Semua Armada';
}

async function exportExcelSmart() {
    const target = selectedIds.value.length > 0
        ? filteredRows.value.filter((s) => selectedIds.value.includes(s.id))
        : filteredRows.value;
    if (!target.length) return;
    const { exportRekapTunjanganXlsx } = await import('@/utils/payrollExcel');
    await exportRekapTunjanganXlsx(
        target.map(toSlipLike),
        selectedIds.value.length > 0 ? 'rekap-tunjangan-resign-terpilih.xlsx' : 'rekap-tunjangan-resign.xlsx',
        'Crew Resign (Final Settlement)',
        selectedArmadaTitle(),
        'REKAP TUNJANGAN CREW RESIGN'
    );
}

async function exportSingleExcel(s) {
    const { exportRekapTunjanganXlsx } = await import('@/utils/payrollExcel');
    const slug = String(s.crew?.nama || 'crew').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const periodeLabel = `${formatTanggalId(s.periode_mulai)} s/d ${formatTanggalId(s.periode_selesai)}`;
    await exportRekapTunjanganXlsx(
        [toSlipLike(s)],
        `rekap-tunjangan-resign-${slug}.xlsx`,
        periodeLabel,
        s.crew?.armada ? s.crew.armada.nama || s.crew.armada.kode : 'HO',
        'REKAP TUNJANGAN CREW RESIGN'
    );
}

async function load({ silent = false } = {}) {
    const res = await apiRequest('/api/payroll/resign', { silent });
    settlements.value = res.settlements || [];
    armadaList.value = res.armada || [];
}

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () => selectedIds.value.length > 0,
});
</script>
