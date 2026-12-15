<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Ringkasan Operasional & Alert Expired</h2>
                <p class="text-xs text-slate-500">Pantau dokumen armada, polis asuransi, dan aset yang belum terproteksi asuransi.</p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-xs font-medium text-slate-600">Rentang Akan Expired:</label>
                <select
                    v-model="days"
                    @change="load"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700"
                >
                    <option :value="30">30 Hari (Bulan Depan)</option>
                    <option :value="60">60 Hari</option>
                    <option :value="90">90 Hari</option>
                </select>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-xs text-slate-500">Dokumen Expired</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-rose-600">{{ data.summary.dokumen_expired_count }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-xs text-slate-500">Dokumen Segera Exp ({{ days }}h)</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-amber-600">{{ data.summary.dokumen_expiring_count }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-xs text-slate-500">Polis Asuransi Expired</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-rose-600">{{ data.summary.asuransi_expired_count }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-xs text-slate-500">Polis Segera Exp ({{ days }}h)</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-amber-600">{{ data.summary.asuransi_expiring_count }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 col-span-2 lg:col-span-1">
                <div class="text-xs text-slate-500">Armada Belum Asuransi</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ data.summary.belum_asuransi_count }}</div>
            </div>
        </div>

        <!-- 1. Dokumen Expired & Segera Expired -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-900">Dashboard Dokumen Armada (Expired & Akan Expired {{ days }} Hari)</h3>
                <router-link v-if="authStore.can('master_dokumen', 'view')" to="/dokumen" class="text-xs font-medium text-sky-600 hover:underline shrink-0">
                    Kelola Dokumen →
                </router-link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Armada</th>
                            <th class="px-4 py-2.5">Jenis Dokumen</th>
                            <th class="px-4 py-2.5">No Dokumen</th>
                            <th class="px-4 py-2.5">Berlaku Off</th>
                            <th class="px-4 py-2.5">Agen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="d in pagedDokumen" :key="d.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                    :class="d._expired ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'"
                                >
                                    {{ d._expired ? 'EXPIRED' : 'SEGERA EXP' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">{{ d.armada?.kode }}</td>
                            <td class="px-4 py-2.5">{{ d.jenis_dokumen?.nama }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-600 whitespace-nowrap">{{ d.no_dokumen || '-' }}</td>
                            <td class="px-4 py-2.5 tabular-nums font-medium whitespace-nowrap">{{ d.berlaku_off }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ d.agen_pengurus || '-' }}</td>
                        </tr>
                        <tr v-if="!combinedDokumen.length">
                            <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-400">Tidak ada dokumen expired atau segera expired.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="combinedDokumen.length > PAGE_SIZE"
                class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600"
            >
                <span class="tabular-nums">
                    Menampilkan {{ (dokPage - 1) * PAGE_SIZE + 1 }}–{{ Math.min(dokPage * PAGE_SIZE, combinedDokumen.length) }} dari {{ combinedDokumen.length }}
                </span>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        :disabled="dokPage <= 1"
                        @click="dokPage--"
                        class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                    >
                        Prev
                    </button>
                    <template v-for="(item, idx) in getVisiblePages(dokPage, dokTotalPages)" :key="'dok-' + idx">
                        <span v-if="item === '...'" class="px-1.5 text-slate-400 select-none">…</span>
                        <button
                            v-else
                            type="button"
                            @click="dokPage = item"
                            class="w-7 h-7 rounded-md text-xs font-semibold tabular-nums cursor-pointer"
                            :class="dokPage === item ? 'bg-sky-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                        >
                            {{ item }}
                        </button>
                    </template>
                    <button
                        type="button"
                        :disabled="dokPage >= dokTotalPages"
                        @click="dokPage++"
                        class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Asuransi Expired & Belum Ada Asuransi -->
        <div class="grid lg:grid-cols-2 gap-6 items-start">
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col">
                <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">Polis Asuransi Expired & Akan Expired</h3>
                    <router-link v-if="authStore.can('master_asuransi', 'view')" to="/asuransi" class="text-xs font-medium text-sky-600 hover:underline shrink-0">
                        Kelola Asuransi →
                    </router-link>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Aset</th>
                                <th class="px-4 py-2.5">Jenis</th>
                                <th class="px-4 py-2.5">Off</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="p in pagedAsuransi" :key="p.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="p._expired ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ p._expired ? 'EXPIRED' : 'SEGERA EXP' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ p.aset_label }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ p.jenis_asuransi?.kode }}</td>
                                <td class="px-4 py-2.5 tabular-nums whitespace-nowrap">{{ p.berlaku_off }}</td>
                            </tr>
                            <tr v-if="!combinedAsuransi.length">
                                <td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Semua polis aktif.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div
                    v-if="combinedAsuransi.length > PAGE_SIZE"
                    class="mt-auto px-4 py-2.5 border-t border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600"
                >
                    <span class="tabular-nums">
                        {{ (asuransiPage - 1) * PAGE_SIZE + 1 }}–{{ Math.min(asuransiPage * PAGE_SIZE, combinedAsuransi.length) }} dari {{ combinedAsuransi.length }}
                    </span>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            :disabled="asuransiPage <= 1"
                            @click="asuransiPage--"
                            class="px-2 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                        >
                            Prev
                        </button>
                        <template v-for="(item, idx) in getVisiblePages(asuransiPage, asuransiTotalPages)" :key="'asr-' + idx">
                            <span v-if="item === '...'" class="px-1.5 text-slate-400 select-none">…</span>
                            <button
                                v-else
                                type="button"
                                @click="asuransiPage = item"
                                class="w-7 h-7 rounded-md text-xs font-semibold tabular-nums cursor-pointer"
                                :class="asuransiPage === item ? 'bg-sky-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                            >
                                {{ item }}
                            </button>
                        </template>
                        <button
                            type="button"
                            :disabled="asuransiPage >= asuransiTotalPages"
                            @click="asuransiPage++"
                            class="px-2 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col">
                <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">Armada / Aset Belum Ada Insurance Aktif</h3>
                    <span class="text-xs text-slate-500 tabular-nums shrink-0">{{ data.belum_asuransi.length }} unit</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Tipe</th>
                                <th class="px-4 py-2.5">Kode / No Lambung</th>
                                <th class="px-4 py-2.5">Nama / Model</th>
                                <th class="px-4 py-2.5">Lokasi / Serial</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="a in pagedBelumAsuransi" :key="a.tipe + a.kode" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 text-xs text-slate-600 whitespace-nowrap">{{ a.tipe }}</td>
                                <td class="px-4 py-2.5 font-semibold text-rose-700 whitespace-nowrap">{{ a.kode }}</td>
                                <td class="px-4 py-2.5">{{ a.nama }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500 whitespace-nowrap">{{ a.lokasi || '-' }}</td>
                            </tr>
                            <tr v-if="!data.belum_asuransi.length">
                                <td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Seluruh armada sudah memiliki asuransi aktif.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div
                    v-if="data.belum_asuransi.length > PAGE_SIZE"
                    class="mt-auto px-4 py-2.5 border-t border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600"
                >
                    <span class="tabular-nums">
                        {{ (belumPage - 1) * PAGE_SIZE + 1 }}–{{ Math.min(belumPage * PAGE_SIZE, data.belum_asuransi.length) }} dari {{ data.belum_asuransi.length }}
                    </span>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            :disabled="belumPage <= 1"
                            @click="belumPage--"
                            class="px-2 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                        >
                            Prev
                        </button>
                        <template v-for="(item, idx) in getVisiblePages(belumPage, belumTotalPages)" :key="'blm-' + idx">
                            <span v-if="item === '...'" class="px-1.5 text-slate-400 select-none">…</span>
                            <button
                                v-else
                                type="button"
                                @click="belumPage = item"
                                class="w-7 h-7 rounded-md text-xs font-semibold tabular-nums cursor-pointer"
                                :class="belumPage === item ? 'bg-sky-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100'"
                            >
                                {{ item }}
                            </button>
                        </template>
                        <button
                            type="button"
                            :disabled="belumPage >= belumTotalPages"
                            @click="belumPage++"
                            class="px-2 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';

const PAGE_SIZE = 10;

const days = ref(30);
const dokPage = ref(1);
const asuransiPage = ref(1);
const belumPage = ref(1);

const data = reactive({
    summary: {
        total_crew: 0,
        total_armada: 0,
        dokumen_expired_count: 0,
        dokumen_expiring_count: 0,
        asuransi_expired_count: 0,
        asuransi_expiring_count: 0,
        belum_asuransi_count: 0,
    },
    dokumen_expired: [],
    dokumen_expiring: [],
    asuransi_expired: [],
    asuransi_expiring: [],
    belum_asuransi: [],
});

const combinedDokumen = computed(() => [
    ...data.dokumen_expired.map((d) => ({ ...d, _expired: true })),
    ...data.dokumen_expiring.map((d) => ({ ...d, _expired: false })),
]);

const combinedAsuransi = computed(() => [
    ...data.asuransi_expired.map((p) => ({ ...p, _expired: true })),
    ...data.asuransi_expiring.map((p) => ({ ...p, _expired: false })),
]);

const dokTotalPages = computed(() => Math.max(1, Math.ceil(combinedDokumen.value.length / PAGE_SIZE)));
const pagedDokumen = computed(() => combinedDokumen.value.slice((dokPage.value - 1) * PAGE_SIZE, dokPage.value * PAGE_SIZE));

const asuransiTotalPages = computed(() => Math.max(1, Math.ceil(combinedAsuransi.value.length / PAGE_SIZE)));
const pagedAsuransi = computed(() => combinedAsuransi.value.slice((asuransiPage.value - 1) * PAGE_SIZE, asuransiPage.value * PAGE_SIZE));

const belumTotalPages = computed(() => Math.max(1, Math.ceil(data.belum_asuransi.length / PAGE_SIZE)));
const pagedBelumAsuransi = computed(() => data.belum_asuransi.slice((belumPage.value - 1) * PAGE_SIZE, belumPage.value * PAGE_SIZE));

function getVisiblePages(current, total) {
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
    if (current <= 3) {
        return [1, 2, 3, '...', total];
    }
    if (current >= total - 2) {
        return [1, '...', total - 2, total - 1, total];
    }
    return [1, '...', current - 1, current, current + 1, '...', total];
}

async function load() {
    const res = await apiRequest(`/api/dashboard?days=${days.value}`);
    Object.assign(data, res);
    dokPage.value = 1;
    asuransiPage.value = 1;
    belumPage.value = 1;
}

onMounted(load);
</script>
