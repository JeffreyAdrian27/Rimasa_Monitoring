<template>
    <div class="space-y-6">
        <div v-if="notice" class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-lg">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 px-3 py-2 rounded-lg">
            {{ errorMsg }}
        </div>

        <!-- Form Ubah / Pindah Posisi Armada -->
        <form
            v-if="authStore.can('posisi_armada', 'create')"
            @submit.prevent="submitMove"
            class="bg-white border border-slate-200 rounded-xl p-5 space-y-4 shadow-xs"
        >
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Ubah / Pindah Posisi Armada</h2>
                <p class="text-xs text-slate-500">
                    Riwayat posisi sebelumnya otomatis ditutup pada tanggal perpindahan posisi baru, dan posisi baru tercatat sebagai lokasi aktif.
                </p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Armada</label>
                    <SearchableSelect
                        v-model="form.armada_id"
                        :options="armadaOptions"
                        placeholder="-- Pilih Armada --"
                        :empty-value="null"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Lokasi Baru</label>
                    <SearchableSelect
                        v-model="form.lokasi"
                        :options="lokasiOptions"
                        placeholder="-- Pilih Lokasi --"
                        empty-value=""
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input v-model="form.tanggal_mulai" type="date" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Sampai Tanggal (kosong = sekarang)</label>
                    <input v-model="form.tanggal_selesai" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan Perpindahan</label>
                    <input v-model="form.keterangan" placeholder="mis. Pindah proyek / Docking" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="saving || !form.armada_id || !form.lokasi"
                    class="px-5 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                >
                    {{ saving ? 'Menyimpan...' : 'Simpan Perpindahan Posisi' }}
                </button>
            </div>
        </form>

        <!-- Posisi Saat Ini Semua Armada -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h3 class="text-sm font-semibold text-slate-900">Posisi Armada Saat Ini</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Kode</th>
                            <th class="px-4 py-2.5">Nama Armada</th>
                            <th class="px-4 py-2.5">Lokasi Aktif</th>
                            <th class="px-4 py-2.5">Periode Tanggal</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="a in armadaList" :key="a.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-semibold text-slate-900">{{ a.kode }}</td>
                            <td class="px-4 py-2.5">{{ a.nama }}</td>
                            <td class="px-4 py-2.5 font-medium text-sky-700">{{ a.lokasi || '-' }}</td>
                            <td class="px-4 py-2.5 text-xs tabular-nums text-slate-600">
                                <span v-if="a.lokasi_mulai">
                                    {{ formatTanggalId(a.lokasi_mulai) }} s/d
                                    <span v-if="a.lokasi_selesai">{{ formatTanggalId(a.lokasi_selesai) }}</span>
                                    <span v-else class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">Sekarang</span>
                                </span>
                                <span v-else class="text-slate-400">-</span>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button
                                        v-if="authStore.can('posisi_armada', 'create')"
                                        @click="selectForMove(a)"
                                        title="Pindah Posisi Armada Ini"
                                        class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                                    >
                                        <Navigation class="w-4 h-4" />
                                    </button>
                                    <button
                                        @click="filterArmadaId = a.id"
                                        title="Filter Riwayat Armada Ini"
                                        class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 transition-colors cursor-pointer"
                                    >
                                        <History class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Riwayat Perpindahan Lokasi -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Perpindahan Posisi Armada</h3>
                <div class="w-full sm:w-56">
                    <SearchableSelect
                        v-model="filterArmadaId"
                        :options="armadaOptions"
                        placeholder="Semua Armada"
                        :empty-value="0"
                        compact
                    />
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Armada</th>
                            <th class="px-4 py-2.5">Dari Tanggal</th>
                            <th class="px-4 py-2.5">Sampai Tanggal</th>
                            <th class="px-4 py-2.5">Lokasi</th>
                            <th class="px-4 py-2.5">Keterangan</th>
                            <th v-if="authStore.can('posisi_armada', 'delete')" class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="h in filteredHistories" :key="h.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-semibold text-slate-900">{{ h.armada_kode }} — {{ h.armada_nama }}</td>
                            <td class="px-4 py-2.5 tabular-nums font-medium">{{ formatTanggalId(h.tanggal_mulai) }}</td>
                            <td class="px-4 py-2.5 tabular-nums">
                                <span v-if="h.tanggal_selesai">{{ formatTanggalId(h.tanggal_selesai) }}</span>
                                <span v-else class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">Sekarang</span>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-slate-800">{{ h.lokasi }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ h.keterangan || '-' }}</td>
                            <td v-if="authStore.can('posisi_armada', 'delete')" class="px-4 py-2.5 text-right">
                                <button @click="deleteHistory(h)" title="Hapus riwayat" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!filteredHistories.length">
                            <td colspan="6" class="px-4 py-6 text-center text-slate-400">Belum ada riwayat perpindahan posisi.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
function formatTanggalId(val) {
    if (!val) return '-';
    const s = String(val).slice(0, 10);
    const p = s.split('-');
    return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : s;
}
import { computed, onMounted, reactive, ref } from 'vue';
import { History, Navigation, Trash2 } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';

const todayStr = () => new Date().toISOString().slice(0, 10);

const armadaList = ref([]);
const lokasiList = ref([]);
const filterArmadaId = ref(0);
const saving = ref(false);
const notice = ref('');
const errorMsg = ref('');

const form = reactive({
    armada_id: null,
    lokasi: '',
    tanggal_mulai: todayStr(),
    tanggal_selesai: '',
    keterangan: '',
});

const armadaOptions = computed(() =>
    armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' }))
);

const lokasiOptions = computed(() =>
    lokasiList.value.map((l) => ({ value: l.nama, label: l.nama, badge: l.kode }))
);

const filteredHistories = computed(() => {
    const all = [];
    for (const a of armadaList.value) {
        if (filterArmadaId.value && a.id !== filterArmadaId.value) continue;
        for (const h of a.lokasi_history || []) {
            all.push({
                ...h,
                armada_kode: a.kode,
                armada_nama: a.nama,
            });
        }
    }
    return all.sort((a, b) => (b.tanggal_mulai || '').localeCompare(a.tanggal_mulai || '') || b.id - a.id);
});

function selectForMove(a) {
    form.armada_id = a.id;
    form.lokasi = '';
    form.tanggal_mulai = todayStr();
    form.tanggal_selesai = '';
    form.keterangan = '';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function load() {
    const res = await apiRequest('/api/crews');
    armadaList.value = (res.masters.armada || []).filter((a) => a.jenis_aset?.kategori === 'kapal');
    lokasiList.value = res.masters.lokasi || [];
}

async function submitMove() {
    if (!form.armada_id || !form.lokasi) return;
    notice.value = '';
    errorMsg.value = '';
    saving.value = true;
    try {
        const res = await apiRequest(`/api/armada/${form.armada_id}/history`, {
            method: 'POST',
            body: JSON.stringify({
                lokasi: form.lokasi,
                tanggal_mulai: form.tanggal_mulai,
                tanggal_selesai: form.tanggal_selesai || null,
                keterangan: form.keterangan || null,
            }),
        });
        notice.value = res.message;
        form.lokasi = '';
        form.tanggal_selesai = '';
        form.keterangan = '';
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        saving.value = false;
    }
}

async function deleteHistory(h) {
    if (!window.confirm(`Hapus riwayat "${h.armada_kode} — ${h.lokasi}" (${h.tanggal_mulai})?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/armada/history/${h.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

onMounted(load);
</script>
