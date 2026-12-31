<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Pengajuan &amp; Acc Crew Baru</h2>
                <p class="text-xs text-slate-500">
                    Review pengajuan data crew baru dari pegawai. Klik <strong>ACC &amp; Simpan</strong> untuk mengaktifkan dan mengunci data crew, atau <strong>Revisi</strong> untuk mengembalikan dengan catatan perbaikan.
                </p>
            </div>
            <div v-if="authStore.can('acc_crew', 'approve') && selectedIds.length > 0" class="flex flex-wrap gap-2">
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
                        v-model="filters.jabatan_id"
                        :options="jabatanOptions"
                        placeholder="Semua Jabatan"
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
                            <th v-if="authStore.can('acc_crew', 'approve')" class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allSelectableChecked"
                                    :disabled="!selectableRows.length"
                                    @change="toggleSelectAll"
                                    class="rounded"
                                />
                            </th>
                            <th class="px-3 py-2.5 whitespace-nowrap">PIN</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Crew &amp; Jabatan</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">NIK</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Tgl Join</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Rekening</th>
                            <th v-if="canViewSensitive" class="px-3 py-2.5 text-right whitespace-nowrap">Gaji Pokok</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Diinput Oleh</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Status</th>
                            <th class="px-3 py-2.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in records" :key="r.id" class="hover:bg-slate-50">
                            <td v-if="authStore.can('acc_crew', 'approve')" class="px-3 py-2.5 text-center">
                                <input
                                    v-if="r.approval_status !== 'approved' && r.approval_status !== 'naik_gaji'"
                                    type="checkbox"
                                    :value="r.id"
                                    v-model="selectedIds"
                                    class="rounded"
                                />
                            </td>
                            <td class="px-3 py-2.5 font-mono font-bold text-xs text-sky-700 whitespace-nowrap">{{ r.pin || '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-semibold text-sm text-slate-900">{{ r.nama }}</div>
                                <div class="text-[11px] text-slate-400">{{ r.jabatan || '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 font-mono text-xs text-slate-700 whitespace-nowrap">{{ r.nik || '-' }}</td>
                            <td class="px-3 py-2.5 tabular-nums text-xs text-slate-700 whitespace-nowrap">{{ formatTanggalId(r.tgl_hired) }}</td>
                            <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                                <div class="font-medium text-slate-800">{{ (r.nama_bank || '-').toUpperCase() }} · {{ r.no_rekening || '-' }}</div>
                                <div class="text-[11px] text-slate-400">a.n. {{ r.nama_pemilik_rekening || '-' }}</div>
                            </td>
                            <td v-if="canViewSensitive" class="px-3 py-2.5 text-right tabular-nums text-xs font-semibold text-slate-800 whitespace-nowrap">
                                <template v-if="r.approval_status === 'naik_gaji_acc' && r.pending_gaji_pokok != null">
                                    <div class="text-[11px] text-slate-400 line-through font-normal">{{ formatRupiah(r.gaji_pokok) }}</div>
                                    <div class="text-emerald-700 font-bold">{{ formatRupiah(r.pending_gaji_pokok) }}</div>
                                    <div class="text-[10px]" :class="r.pending_gaji_pokok >= r.gaji_pokok ? 'text-emerald-600' : 'text-rose-600'">
                                        {{ r.pending_gaji_pokok >= r.gaji_pokok ? '+' : '' }}{{ formatRupiah(r.pending_gaji_pokok - r.gaji_pokok) }}
                                    </div>
                                </template>
                                <template v-else>
                                    {{ formatRupiah(r.gaji_pokok) }}
                                </template>
                            </td>
                            <td class="px-3 py-2.5 text-xs text-slate-600 whitespace-nowrap">{{ r.submitted_by_name || '-' }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div v-if="r.approval_status === 'approved'">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700 whitespace-nowrap">
                                        <Lock class="w-3 h-3 shrink-0" /> Approved
                                    </span>
                                    <div v-if="r.approved_by_name" class="text-[10px] text-slate-400 mt-0.5">{{ r.approved_by_name }}</div>
                                </div>
                                <div v-else-if="r.approval_status === 'naik_gaji'">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-100 text-indigo-700 whitespace-nowrap">
                                        <TrendingUp class="w-3 h-3 shrink-0" /> Izin Naik Gaji
                                    </span>
                                    <div class="text-[10px] text-indigo-600 mt-0.5">Menunggu input pegawai</div>
                                    <div v-if="r.approval_note" class="text-[11px] text-slate-500 mt-0.5 max-w-[200px] whitespace-normal">{{ r.approval_note }}</div>
                                </div>
                                <div v-else-if="r.approval_status === 'naik_gaji_acc'">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 whitespace-nowrap">
                                        <TrendingUp class="w-3 h-3 shrink-0" /> ACC Naik Gaji
                                    </span>
                                    <div v-if="r.approval_note" class="text-[11px] text-slate-600 mt-0.5 max-w-[200px] whitespace-normal">{{ r.approval_note }}</div>
                                </div>
                                <div v-else-if="r.approval_status === 'revision'">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700 whitespace-nowrap">
                                        Perlu Revisi
                                    </span>
                                    <div v-if="r.approval_note" class="text-[11px] text-rose-600 mt-0.5 max-w-[200px] whitespace-normal">{{ r.approval_note }}</div>
                                </div>
                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700 whitespace-nowrap">
                                    Menunggu ACC
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="detailCrew = r"
                                        title="Lihat Detail Biodata"
                                        class="px-2 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 text-[11px] font-semibold cursor-pointer"
                                    >
                                        Detail
                                    </button>
                                    <template v-if="authStore.can('acc_crew', 'approve') && r.approval_status === 'naik_gaji'">
                                        <button
                                            type="button"
                                            :disabled="processing"
                                            @click="cancelSalaryRaise(r)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 disabled:opacity-50 text-slate-700 text-[11px] font-semibold cursor-pointer"
                                        >
                                            Batal Izin
                                        </button>
                                    </template>
                                    <template v-else-if="authStore.can('acc_crew', 'approve') && r.approval_status !== 'approved'">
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
                                    <template v-else-if="authStore.can('acc_crew', 'approve') && r.approval_status === 'approved'">
                                        <button
                                            v-if="r.is_active && !r.tgl_resign"
                                            type="button"
                                            :disabled="processing"
                                            @click="openAllowRaiseModal(r)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 disabled:opacity-50 text-indigo-700 text-[11px] font-semibold cursor-pointer"
                                        >
                                            <TrendingUp class="w-3.5 h-3.5" />
                                            Naik Gaji
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="processing"
                                            @click="openReviseModal(r)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 disabled:opacity-50 text-amber-800 text-[11px] font-semibold cursor-pointer"
                                        >
                                            <RotateCcw class="w-3.5 h-3.5" />
                                            Minta Revisi
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!records.length">
                            <td :colspan="canViewSensitive ? 10 : 9" class="px-4 py-8 text-center text-xs text-slate-400">
                                Tidak ada data pengajuan crew pada filter ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Detail Biodata Crew -->
        <div
            v-if="detailCrew"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="detailCrew = null"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ detailCrew.nama }}</h3>
                        <p class="text-xs text-slate-500">PIN {{ detailCrew.pin || '-' }} · NIK {{ detailCrew.nik || '-' }} · {{ detailCrew.jabatan || '-' }}</p>
                    </div>
                    <button type="button" @click="detailCrew = null" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">
                        Tutup
                    </button>
                </div>
                <div class="p-5 overflow-y-auto grid sm:grid-cols-2 gap-3 text-xs">
                    <div><span class="text-slate-400">Tgl Join:</span> <strong class="text-slate-800">{{ formatTanggalId(detailCrew.tgl_hired) }}</strong></div>
                    <div v-if="canViewSensitive"><span class="text-slate-400">Gaji Pokok:</span> <strong class="text-slate-800">{{ formatRupiah(detailCrew.gaji_pokok) }}</strong></div>
                    <div><span class="text-slate-400">Bank / Rekening:</span> <strong class="text-slate-800">{{ detailCrew.nama_bank }} · {{ detailCrew.no_rekening }}</strong></div>
                    <div><span class="text-slate-400">Pemilik Rekening:</span> <strong class="text-slate-800">{{ detailCrew.nama_pemilik_rekening }}</strong></div>
                    <div><span class="text-slate-400">Tempat / Tgl Lahir:</span> <strong class="text-slate-800">{{ detailCrew.tempat_lahir || '-' }}, {{ formatTanggalId(detailCrew.tgl_lahir) }}</strong></div>
                    <div><span class="text-slate-400">Jenis Kelamin / Agama:</span> <strong class="text-slate-800">{{ detailCrew.jenis_kelamin || '-' }} / {{ detailCrew.agama || '-' }}</strong></div>
                    <div><span class="text-slate-400">No. HP:</span> <strong class="text-slate-800">{{ detailCrew.no_hp || '-' }}</strong></div>
                    <div><span class="text-slate-400">Pendidikan / Status:</span> <strong class="text-slate-800">{{ detailCrew.pendidikan_terakhir || '-' }} / {{ detailCrew.status_pernikahan || '-' }}</strong></div>
                    <div class="sm:col-span-2"><span class="text-slate-400">Alamat:</span> <strong class="text-slate-800">{{ detailCrew.alamat || '-' }}</strong></div>
                    <div><span class="text-slate-400">Istri / Suami:</span> <strong class="text-slate-800">{{ detailCrew.nama_pasangan || '-' }}</strong></div>
                    <div><span class="text-slate-400">Status Pajak:</span> <strong class="text-slate-800">{{ detailCrew.status_pajak || '-' }}</strong></div>
                    <div><span class="text-slate-400">Kontak Emergency:</span> <strong class="text-slate-800">{{ detailCrew.nama_kontak_emergency || '-' }} ({{ detailCrew.hubungan_emergency || '-' }}) · {{ detailCrew.kontak_emergency || '-' }}</strong></div>
                    <div><span class="text-slate-400">No. BPJS TK / Kes:</span> <strong class="text-slate-800">{{ detailCrew.no_bpjs_tk || '-' }} / {{ detailCrew.no_bpjs_kes || '-' }}</strong></div>
                </div>
                <div v-if="authStore.can('acc_crew', 'approve')" class="px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                    <button
                        type="button"
                        @click="const target = detailCrew; detailCrew = null; openReviseModal(target)"
                        class="px-4 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold cursor-pointer"
                    >
                        {{ detailCrew.approval_status === 'approved' ? 'Minta Revisi' : 'Kembalikan untuk Revisi' }}
                    </button>
                    <button
                        v-if="detailCrew.approval_status !== 'approved'"
                        type="button"
                        :disabled="processing"
                        @click="const target = detailCrew; detailCrew = null; approveOne(target)"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer"
                    >
                        ACC &amp; Simpan
                    </button>
                </div>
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
                    <h3 class="text-sm font-bold text-slate-900">Kembalikan untuk Revisi</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ reviseTarget.nama }} (PIN {{ reviseTarget.pin || '-' }})</p>
                </div>
                <form @submit.prevent="submitRevise" class="p-5 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Revisi <span class="text-rose-500">*</span></label>
                        <textarea
                            v-model="reviseNote"
                            rows="3"
                            required
                            placeholder="Tuliskan bagian yang perlu diperbaiki oleh pegawai input..."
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
        <!-- Modal Beri Izin Naik Gaji -->
        <div
            v-if="allowRaiseTarget"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="allowRaiseTarget = null"
        >
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-indigo-50">
                    <h3 class="text-sm font-bold text-indigo-900">Beri Izin Kenaikan Gaji</h3>
                    <p class="text-xs text-indigo-700 mt-0.5">{{ allowRaiseTarget.nama }} (PIN {{ allowRaiseTarget.pin || '-' }})</p>
                </div>
                <form @submit.prevent="submitAllowRaise" class="p-5 space-y-3">
                    <div v-if="canViewSensitive" class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Gaji Pokok Saat Ini</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ formatRupiah(allowRaiseTarget.gaji_pokok) }}</span>
                    </div>
                    <p class="text-xs text-slate-600">
                        Setelah izin diberikan, <strong>Pegawai</strong> dapat menginputkan nominal gaji pokok baru di halaman <strong>Master Crew</strong>, lalu pengajuan akan kembali ke sini untuk di-ACC.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
                        <input
                            v-model="allowRaiseNote"
                            type="text"
                            placeholder="mis. Kenaikan gaji berkala / promosi jabatan"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-indigo-500"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="allowRaiseTarget = null"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="processing"
                            class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ processing ? 'Menyimpan...' : 'Beri Izin Naik Gaji' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { CheckCircle2, Lock, RotateCcw, TrendingUp } from 'lucide-vue-next';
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

function formatRupiah(val) {
    return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
}

const filters = reactive({
    status: 'pending',
    search: '',
    jabatan_id: 0,
});

const records = ref([]);
const jabatanList = ref([]);
const counts = reactive({ pending: 0, revision: 0, approved: 0, all: 0 });

const jabatanOptions = computed(() =>
    jabatanList.value.map((j) => ({ value: j.id, label: j.nama }))
);
const canViewSensitive = ref(false);
const selectedIds = ref([]);
const notice = ref('');
const errorMsg = ref('');
const processing = ref(false);
const detailCrew = ref(null);
const reviseTarget = ref(null);
const reviseNote = ref('');
const allowRaiseTarget = ref(null);
const allowRaiseNote = ref('');
let searchTimer = null;

const selectableRows = computed(() =>
    records.value.filter((r) => r.approval_status !== 'approved' && r.approval_status !== 'naik_gaji')
);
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
    if (filters.jabatan_id) params.set('jabatan_id', String(filters.jabatan_id));
    const res = await apiRequest(`/api/crews/acc-list?${params.toString()}`, { silent });
    records.value = res.records || [];
    jabatanList.value = res.jabatan || [];
    Object.assign(counts, res.counts || { pending: 0, revision: 0, approved: 0, all: 0 });
    canViewSensitive.value = Boolean(res.can_view_sensitive);
}

async function approveOne(r) {
    if (!window.confirm(`ACC & Simpan crew ${r.nama} (PIN ${r.pin || '-'})? Setelah di-ACC, data akan aktif dan terkunci.`)) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest(`/api/crews/${r.id}/approve`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menyetujui crew.';
    } finally {
        processing.value = false;
    }
}

async function approveSelected() {
    if (!selectedIds.value.length) return;
    if (!window.confirm(`ACC & Simpan ${selectedIds.value.length} crew terpilih sekaligus?`)) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest('/api/crews/approve-bulk', {
            method: 'POST',
            body: JSON.stringify({ ids: selectedIds.value }),
        });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menyetujui crew terpilih.';
    } finally {
        processing.value = false;
    }
}

function openReviseModal(r) {
    reviseTarget.value = r;
    reviseNote.value = r.approval_note || '';
}

async function submitRevise() {
    if (!reviseTarget.value || !reviseNote.value.trim()) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest(`/api/crews/${reviseTarget.value.id}/revise`, {
            method: 'POST',
            body: JSON.stringify({ note: reviseNote.value.trim() }),
        });
        notice.value = res.message;
        reviseTarget.value = null;
        reviseNote.value = '';
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal mengembalikan data untuk revisi.';
    } finally {
        processing.value = false;
    }
}

function openAllowRaiseModal(r) {
    allowRaiseTarget.value = r;
    allowRaiseNote.value = '';
}

async function submitAllowRaise() {
    if (!allowRaiseTarget.value) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest(`/api/crews/${allowRaiseTarget.value.id}/allow-salary-raise`, {
            method: 'POST',
            body: JSON.stringify({ note: allowRaiseNote.value.trim() }),
        });
        notice.value = res.message;
        allowRaiseTarget.value = null;
        allowRaiseNote.value = '';
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal memberikan izin kenaikan gaji.';
    } finally {
        processing.value = false;
    }
}

async function cancelSalaryRaise(r) {
    if (!window.confirm(`Batalkan izin kenaikan gaji untuk ${r.nama}?`)) return;
    notice.value = '';
    errorMsg.value = '';
    processing.value = true;
    try {
        const res = await apiRequest(`/api/crews/${r.id}/cancel-salary-raise`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal membatalkan izin kenaikan gaji.';
    } finally {
        processing.value = false;
    }
}

onBeforeUnmount(() => {
    if (searchTimer) clearTimeout(searchTimer);
});

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () => Boolean(processing.value || detailCrew.value || reviseTarget.value || allowRaiseTarget.value || selectedIds.value.length > 0),
});
</script>
