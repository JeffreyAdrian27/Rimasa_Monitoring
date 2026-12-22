<template>
    <div class="space-y-5">
        <div v-if="notice" class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-lg">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 px-3 py-2 rounded-lg">
            {{ errorMsg }}
        </div>

        <!-- Ringkasan KPI -->
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-medium text-emerald-700 uppercase">Crew Memenuhi Syarat</div>
                <div class="text-xl font-bold text-emerald-700 mt-1 tabular-nums">{{ eligibleRows.length }} Crew</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Masa kerja ≥ 6 bln &amp; belum ambil cuti</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-medium text-rose-700 uppercase">Sudah Pakai Cuti</div>
                <div class="text-xl font-bold text-rose-700 mt-1 tabular-nums">{{ usedLeaveCount }} Crew</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Tidak berlaku untuk diuangkan</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-medium text-amber-700 uppercase">Total Extra Cuti</div>
                <div class="text-xl font-bold text-amber-700 mt-1 tabular-nums">{{ formatRupiah(summaryTotals.extra) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Dari {{ activeSummaryRows.length }} crew tampil</div>
            </div>
            <div class="bg-slate-900 text-white rounded-xl p-4">
                <div class="text-[11px] font-medium text-slate-300 uppercase">Total Cuti Diuangkan</div>
                <div class="text-xl font-bold mt-1 tabular-nums">{{ formatRupiah(summaryTotals.diuangkan) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Rumus: Total Hari × (Basic ÷ 30) + Extra</div>
            </div>
        </div>

        <!-- Filter & Aksi -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3 w-full lg:w-auto">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Pengajuan</label>
                        <input
                            v-model="tanggalRef"
                            @change="load"
                            type="date"
                            class="px-3 h-[34px] rounded-lg border border-slate-300 text-xs bg-white text-slate-700"
                        />
                    </div>
                    <div class="w-full sm:w-auto sm:min-w-[200px]">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Armada / Kapal</label>
                        <SearchableSelect
                            v-model="armadaFilter"
                            :options="armadaOptions"
                            placeholder="Semua Armada"
                            :empty-value="0"
                            compact
                        />
                    </div>
                    <div class="w-full sm:w-auto sm:min-w-[220px]">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Cari PIN / Nama / Jabatan</label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Ketik PIN, nama, atau jabatan..."
                            class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="openRulesModal"
                        class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        <SlidersHorizontal class="w-3.5 h-3.5 text-sky-600" />
                        Atur Extra Cuti Diuangkan
                    </button>
                    <button
                        type="button"
                        @click="exportExcelSmart"
                        :disabled="exportableRows.length === 0"
                        class="inline-flex items-center gap-1.5 px-3.5 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors"
                        :class="
                            selectedEligibleRows.length > 0
                                ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                                : 'border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700'
                        "
                    >
                        <Download class="w-3.5 h-3.5" />
                        <span>
                            {{
                                selectedEligibleRows.length > 0
                                    ? `Export Excel Terpilih (${selectedEligibleRows.length})`
                                    : `Export Semua Excel (${exportableRows.length})`
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Status Filter Tabs -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="statusTab = 'eligible'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                        :class="statusTab === 'eligible' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                    >
                        Memenuhi Syarat ({{ eligibleRows.length }})
                    </button>
                    <button
                        type="button"
                        @click="statusTab = 'not_eligible'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                        :class="statusTab === 'not_eligible' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'"
                    >
                        Tidak Berlaku / Belum 6 Bln ({{ notEligibleRows.length }})
                    </button>
                    <button
                        type="button"
                        @click="statusTab = 'all'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                        :class="statusTab === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    >
                        Semua Crew ({{ baseFilteredRows.length }})
                    </button>
                </div>

                <div v-if="selectedEligibleRows.length > 0" class="flex items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold tabular-nums">
                        {{ selectedEligibleRows.length }} crew dipilih
                    </span>
                    <button
                        type="button"
                        @click="selectedCrewIds = []"
                        class="px-2.5 py-1 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer"
                    >
                        Kosongkan
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel Pengajuan Cuti Diuangkan -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allVisibleEligibleSelected"
                                    :disabled="visibleEligibleRows.length === 0"
                                    @change="toggleAllVisibleEligible"
                                    title="Pilih semua crew yang memenuhi syarat"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </th>
                            <th class="px-3 py-2.5 whitespace-nowrap">PIN</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Nama Lengkap</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Jabatan / Rank</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Nama Kapal</th>
                            <th class="px-3 py-2.5 text-center whitespace-nowrap">Tgl Join</th>
                            <th class="px-3 py-2.5 text-center whitespace-nowrap">Jatuh Tempo Cuti</th>
                            <th class="px-3 py-2.5 text-center whitespace-nowrap">Jatuh Tempo Terakhir</th>
                            <th class="px-3 py-2.5 text-center whitespace-nowrap">Lama Layar</th>
                            <th class="px-3 py-2.5 text-center whitespace-nowrap">Hak + Extra</th>
                            <th class="px-3 py-2.5 text-right whitespace-nowrap">Upah Basic</th>
                            <th class="px-3 py-2.5 text-right whitespace-nowrap">Upah Harian</th>
                            <th class="px-3 py-2.5 text-right whitespace-nowrap">Extra Cuti</th>
                            <th class="px-3 py-2.5 text-right whitespace-nowrap">Cuti Diuangkan</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Rekening</th>
                            <th class="px-3 py-2.5 text-center whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="r in displayRows"
                            :key="r.crew_id"
                            class="transition-colors"
                            :class="
                                !r.eligible
                                    ? 'bg-slate-50/70 text-slate-500'
                                    : selectedCrewIds.includes(r.crew_id)
                                        ? 'bg-emerald-50/50'
                                        : 'hover:bg-slate-50'
                            "
                        >
                            <td class="px-3 py-2.5 text-center">
                                <input
                                    v-if="r.eligible"
                                    type="checkbox"
                                    :checked="selectedCrewIds.includes(r.crew_id)"
                                    @change="toggleCrew(r.crew_id)"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                                <span v-else class="text-slate-300">—</span>
                            </td>
                            <td class="px-3 py-2.5 font-mono font-bold text-sky-700 whitespace-nowrap">{{ r.pin || '-' }}</td>
                            <td class="px-3 py-2.5 font-semibold text-slate-900 whitespace-nowrap">{{ r.nama }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ r.jabatan }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ r.nama_kapal }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap">{{ formatTanggalId(r.tgl_join) }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap font-medium text-slate-700">
                                {{ formatTanggalId(r.jatuh_tempo_cuti) }}
                            </td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap text-slate-600">
                                {{ formatTanggalId(r.jatuh_tempo_cuti_terakhir) }}
                            </td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap font-semibold">
                                {{ r.lama_layar_bulan }} Bln
                            </td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ r.total_cuti }} hr</span>
                                <span class="text-[10px] text-slate-400 ml-1">({{ r.hak_cuti }}+{{ r.extra_cuti_hari }})</span>
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatRupiah(r.upah_basic) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-600">
                                {{ formatRupiah(Math.round(r.upah_harian)) }}
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap text-amber-800 font-medium">
                                {{ formatRupiah(r.extra_cuti_nominal) }}
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap font-bold text-emerald-700">
                                {{ r.eligible ? formatRupiah(r.cuti_diuangkan) : '-' }}
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-mono text-[11px] text-slate-700">{{ r.no_rekening || '-' }}</div>
                                <div class="text-[10px] text-slate-400">{{ r.nama_bank || '-' }} · {{ r.nama_pemilik_rekening || '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                <span
                                    v-if="r.status_kelayakan === 'memenuhi_syarat'"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700"
                                >
                                    Memenuhi Syarat
                                </span>
                                <span
                                    v-else-if="r.status_kelayakan === 'sudah_cuti'"
                                    :title="r.alasan_tidak_berlaku"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700"
                                >
                                    Sudah Cuti ({{ r.cuti_terpakai }} hr)
                                </span>
                                <span
                                    v-else-if="r.status_kelayakan === 'belum_6_bulan'"
                                    :title="r.alasan_tidak_berlaku"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200 text-slate-600"
                                >
                                    Belum 6 Bln
                                </span>
                                <span
                                    v-else
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800"
                                >
                                    Tgl Join Kosong
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!displayRows.length">
                            <td colspan="16" class="px-4 py-8 text-center text-xs text-slate-400">
                                Tidak ada data crew pada kategori/filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Pengaturan Nominal Extra Cuti Diuangkan per Jabatan -->
        <div
            v-if="showRulesModal"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @mousedown.self="showRulesModal = false"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Atur Extra Cuti Diuangkan per Jabatan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Rumus: <strong>Total Hari Cuti × (Upah Basic ÷ 30) + Extra Cuti Diuangkan</strong>.
                        </p>
                    </div>
                    <input
                        v-model="rulesSearch"
                        type="text"
                        placeholder="Cari jabatan..."
                        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs w-full sm:w-48"
                    />
                </div>

                <div class="p-4 sm:p-5 overflow-y-auto space-y-3 text-xs">
                    <div v-if="rulesError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ rulesError }}
                    </div>

                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0">
                                <tr>
                                    <th class="px-3.5 py-2.5">Jabatan</th>
                                    <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Extra Cuti Diuangkan (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="r in filteredRulesForm" :key="r.id" class="hover:bg-slate-50/70">
                                    <td class="px-3.5 py-2 font-semibold text-slate-800">{{ r.nama }}</td>
                                    <td class="px-3.5 py-2 text-right">
                                        <input
                                            v-model.number="r.extra_cuti_nominal"
                                            type="number"
                                            min="0"
                                            step="50000"
                                            class="w-44 px-2.5 h-[34px] rounded-lg border border-slate-300 bg-white text-xs text-right font-semibold tabular-nums"
                                        />
                                    </td>
                                </tr>
                                <tr v-if="!filteredRulesForm.length">
                                    <td colspan="2" class="px-4 py-6 text-center text-slate-400">
                                        Jabatan tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <button
                        type="button"
                        @click="resetRulesToDefault"
                        class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 text-xs font-semibold cursor-pointer"
                    >
                        Reset ke Default Standar
                    </button>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="showRulesModal = false"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            v-if="authStore.can('cuti_diuangkan', 'edit') || authStore.can('slip_gaji', 'edit')"
                            type="button"
                            :disabled="rulesSaving"
                            @click="saveRules"
                            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ rulesSaving ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Download, SlidersHorizontal } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { authStore } from '@/stores/auth';

const todayStr = () => new Date().toISOString().slice(0, 10);

const tanggalRef = ref(todayStr());
const rows = ref([]);
const armadaList = ref([]);
const jabatanRules = ref([]);
const armadaFilter = ref(0);
const search = ref('');
const statusTab = ref('eligible');
const selectedCrewIds = ref([]);
const showRulesModal = ref(false);
const rulesForm = ref([]);
const rulesSearch = ref('');
const rulesSaving = ref(false);
const rulesError = ref('');
const notice = ref('');
const errorMsg = ref('');

const filteredRulesForm = computed(() => {
    const q = rulesSearch.value.trim().toLowerCase();
    if (!q) return rulesForm.value;
    return rulesForm.value.filter((r) => (r.nama || '').toLowerCase().includes(q));
});

function openRulesModal() {
    rulesError.value = '';
    rulesSearch.value = '';
    rulesForm.value = jabatanRules.value.map((j) => ({
        id: j.id,
        nama: j.nama,
        extra_cuti_nominal: Number(j.extra_cuti_nominal || 0),
        default_extra_cuti_nominal: Number(j.default_extra_cuti_nominal || 800000),
    }));
    showRulesModal.value = true;
}

function resetRulesToDefault() {
    rulesForm.value.forEach((r) => {
        r.extra_cuti_nominal = r.default_extra_cuti_nominal;
    });
}

async function saveRules() {
    rulesSaving.value = true;
    rulesError.value = '';
    notice.value = '';
    try {
        const res = await apiRequest('/api/payroll/cuti-diuangkan/rules', {
            method: 'PUT',
            body: JSON.stringify({
                rules: rulesForm.value.map((r) => ({
                    id: r.id,
                    extra_cuti_nominal: Math.max(0, Math.round(Number(r.extra_cuti_nominal || 0))),
                })),
            }),
        });
        notice.value = res.message || 'Pengaturan extra cuti berhasil disimpan.';
        showRulesModal.value = false;
        await load();
    } catch (e) {
        rulesError.value = e?.message || 'Gagal menyimpan pengaturan extra cuti.';
    } finally {
        rulesSaving.value = false;
    }
}

function formatTanggalId(dateStr) {
    if (!dateStr) return '-';
    const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return String(dateStr);
    return `${m[3]}-${m[2]}-${m[1]}`;
}

const armadaOptions = computed(() =>
    armadaList.value.map((a) => ({ value: a.id, label: a.nama || a.kode }))
);

const baseFilteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    return rows.value.filter((r) => {
        if (armadaFilter.value && Number(r.armada_id || 0) !== Number(armadaFilter.value)) {
            return false;
        }
        if (!q) return true;
        return (
            (r.nama || '').toLowerCase().includes(q) ||
            (r.pin || '').toLowerCase().includes(q) ||
            (r.nik || '').toLowerCase().includes(q) ||
            (r.jabatan || '').toLowerCase().includes(q) ||
            (r.nama_kapal || '').toLowerCase().includes(q)
        );
    });
});

const eligibleRows = computed(() => baseFilteredRows.value.filter((r) => r.eligible));
const notEligibleRows = computed(() => baseFilteredRows.value.filter((r) => !r.eligible));
const usedLeaveCount = computed(() => baseFilteredRows.value.filter((r) => r.status_kelayakan === 'sudah_cuti').length);

const displayRows = computed(() => {
    if (statusTab.value === 'eligible') return eligibleRows.value;
    if (statusTab.value === 'not_eligible') return notEligibleRows.value;
    return baseFilteredRows.value;
});

const visibleEligibleRows = computed(() => displayRows.value.filter((r) => r.eligible));

const selectedEligibleRows = computed(() =>
    eligibleRows.value.filter((r) => selectedCrewIds.value.includes(r.crew_id))
);

const exportableRows = computed(() => eligibleRows.value);

const allVisibleEligibleSelected = computed(
    () =>
        visibleEligibleRows.value.length > 0 &&
        visibleEligibleRows.value.every((r) => selectedCrewIds.value.includes(r.crew_id))
);

function toggleCrew(crewId) {
    const idx = selectedCrewIds.value.indexOf(crewId);
    if (idx >= 0) selectedCrewIds.value.splice(idx, 1);
    else selectedCrewIds.value.push(crewId);
}

function toggleAllVisibleEligible() {
    if (allVisibleEligibleSelected.value) {
        const visibleSet = new Set(visibleEligibleRows.value.map((r) => r.crew_id));
        selectedCrewIds.value = selectedCrewIds.value.filter((id) => !visibleSet.has(id));
    } else {
        selectedCrewIds.value = Array.from(
            new Set([...selectedCrewIds.value, ...visibleEligibleRows.value.map((r) => r.crew_id)])
        );
    }
}

watch([armadaFilter, tanggalRef], () => {
    selectedCrewIds.value = [];
});

const activeSummaryRows = computed(() =>
    selectedEligibleRows.value.length > 0 ? selectedEligibleRows.value : eligibleRows.value
);

const summaryTotals = computed(() =>
    activeSummaryRows.value.reduce(
        (acc, r) => {
            acc.extra += Number(r.extra_cuti_nominal || 0);
            acc.diuangkan += Number(r.cuti_diuangkan || 0);
            return acc;
        },
        { extra: 0, diuangkan: 0 }
    )
);

async function exportExcelSmart() {
    const target = selectedEligibleRows.value.length > 0 ? selectedEligibleRows.value : exportableRows.value;
    if (!target.length) return;
    const arm = armadaList.value.find((a) => Number(a.id) === Number(armadaFilter.value));
    const lokasiLabel = arm ? (arm.nama || arm.kode).toUpperCase() : 'ALL SITE PROJECT';
    const suffix = selectedEligibleRows.value.length > 0 ? '-terpilih' : '';
    const { exportCutiDiuangkanXlsx } = await import('@/utils/payrollExcel');
    await exportCutiDiuangkanXlsx(
        target,
        `pengajuan-cuti-diuangkan${suffix}-${tanggalRef.value}.xlsx`,
        lokasiLabel,
        tanggalRef.value
    );
}

async function load() {
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/cuti-diuangkan?tanggal=${encodeURIComponent(tanggalRef.value)}`);
        rows.value = res.rows || [];
        armadaList.value = res.armada || [];
        jabatanRules.value = res.jabatan_rules || [];
    } catch (e) {
        errorMsg.value = e?.message || 'Gagal memuat data cuti diuangkan.';
    }
}

onMounted(load);
</script>
