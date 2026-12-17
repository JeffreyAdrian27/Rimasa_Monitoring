<template>
    <div class="space-y-5">
        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ errorMsg }}
        </div>

        <!-- KPI SUMMARY -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <button
                type="button"
                @click="goToSection('polis', 'aktif')"
                class="bg-white border border-slate-200 hover:border-emerald-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-emerald-700">Polis Aktif</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ summary.total_polis_aktif }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5 truncate">Nilai: {{ formatRupiahShort(summary.total_sum_insured) }}</div>
            </button>
            <button
                type="button"
                @click="goToSection('peringatan')"
                class="bg-white border border-slate-200 hover:border-amber-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-amber-700">Segera Expired ({{ daysWindow }}h)</div>
                <div class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ summary.expiring_count }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Perlu follow-up agen</div>
            </button>
            <button
                type="button"
                @click="goToSection('polis', 'expired')"
                class="bg-white border border-slate-200 hover:border-rose-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-rose-700">Polis Expired</div>
                <div class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ summary.expired_count }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Segera perpanjang</div>
            </button>
            <button
                type="button"
                @click="goToSection('peringatan')"
                class="bg-white border border-slate-200 hover:border-slate-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-slate-600">Gap / Belum Asuransi</div>
                <div class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ summary.gap_units }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">{{ summary.uninsured_units }} unit tanpa polis sama sekali</div>
            </button>
            <button
                type="button"
                @click="goToSection('klaim')"
                class="bg-white border border-slate-200 hover:border-sky-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors col-span-2 sm:col-span-1"
            >
                <div class="text-[11px] font-semibold uppercase text-sky-700">Klaim Berjalan</div>
                <div class="text-2xl font-bold text-sky-700 mt-1 tabular-nums">{{ summary.klaim_aktif }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Klaim sedang diproses</div>
            </button>
        </div>

        <!-- ACTION TOOLBAR -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ currentSectionMeta.label }}</h2>
                <p class="text-xs text-slate-500">{{ currentSectionMeta.desc }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    :href="exportCsvUrl"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold"
                >
                    <Download class="w-3.5 h-3.5" />
                    Export Excel (CSV)
                </a>
                <button
                    v-if="authStore.can('master_asuransi', 'edit') && activeSection === 'polis'"
                    type="button"
                    @click="openExcludedModal"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                >
                    Unit Tidak Perlu Asuransi ({{ excludedArmada.length }})
                </button>
                <button
                    v-if="authStore.can('master_asuransi', 'create') && activeSection !== 'klaim' && activeSection !== 'master'"
                    type="button"
                    @click="openCreatePolis()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer"
                >
                    <Plus class="w-3.5 h-3.5" />
                    Tambah Polis
                </button>
                <button
                    v-if="authStore.can('master_asuransi', 'create') && activeSection === 'klaim'"
                    type="button"
                    @click="openCreateKlaim()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer"
                >
                    <Plus class="w-3.5 h-3.5" />
                    Catat Klaim
                </button>
            </div>
        </div>

        <!-- SECTION 1: DAFTAR POLIS & COVERAGE -->
        <div v-if="activeSection === 'polis'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="w-full sm:flex-1 sm:min-w-[240px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari Unit / No. Sejenis (mis. K21) / No Polis / Agen</label>
                    <input v-model="filterSearch" type="text" placeholder="Ketik kode unit, K21, no polis, atau broker..." class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs" />
                </div>
                <div class="w-full sm:w-auto sm:min-w-[120px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Kategori</label>
                    <select v-model="filterKategori" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua</option>
                        <option value="crane">Crane</option>
                        <option value="kapal">Kapal</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto sm:min-w-[130px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Coverage</label>
                    <select v-model="filterJenisId" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option :value="0">Semua</option>
                        <option v-for="j in masters.jenis_asuransi" :key="j.id" :value="j.id">{{ j.kode }} — {{ j.nama }}</option>
                    </select>
                </div>
                <div class="w-full sm:w-auto sm:min-w-[140px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Status</label>
                    <select v-model="filterStatus" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="segera_expired">Segera Expired</option>
                        <option value="belum_lengkap">Belum Lengkap (Tgl Kosong)</option>
                        <option value="expired">Expired</option>
                        <option value="dibatalkan">Dibatalkan</option>
                        <option value="superseded">Arsip Perpanjangan</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer h-[34px]">
                    <input v-model="showHistory" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                    Riwayat Perpanjangan
                </label>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-3.5 py-2.5">Status</th>
                                <th class="px-3.5 py-2.5">Aset & Unit Sejenis</th>
                                <th class="px-3.5 py-2.5">Coverage</th>
                                <th class="px-3.5 py-2.5">No Polis · Asuransi / Agen</th>
                                <th class="px-3.5 py-2.5 text-right">Nilai</th>
                                <th class="px-3.5 py-2.5">Masa Berlaku</th>
                                <th class="px-3.5 py-2.5">Softcopy</th>
                                <th class="px-3.5 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="p in paginatedPolis"
                                :key="p.id"
                                class="hover:bg-slate-50"
                                :class="!p.is_active_version ? 'opacity-60 bg-slate-50/70' : p.status_polis === 'dibatalkan' ? 'opacity-75 bg-rose-50/30' : ''"
                            >
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="statusBadgeClass(p.status_berlaku)">
                                        {{ p.status_label }}
                                    </span>
                                    <div v-if="p.status_polis === 'dibatalkan' && p.cancelled_at" class="text-[10px] text-rose-700 mt-1 tabular-nums">
                                        Batal: {{ p.cancelled_at }}
                                    </div>
                                    <div v-if="p.is_short_term && p.is_active_version && p.status_polis !== 'dibatalkan'" class="mt-1">
                                        <span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 text-[9px] font-bold">
                                            Jangka Pendek ({{ p.duration_days }} hr)
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3.5 py-2.5">
                                    <div class="font-semibold text-slate-900">{{ p.aset_label }}</div>
                                    <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase" :class="p.is_crane ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800'">
                                            {{ p.is_crane ? 'Crane' : 'Kapal' }}
                                        </span>
                                        <span v-if="p.shared_sejenis?.length" class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-medium">
                                            Menaungi: {{ p.shared_sejenis.join(', ') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-800">{{ p.jenis_asuransi?.kode }}</div>
                                    <div class="text-[10px] text-slate-500">{{ p.jenis_asuransi?.nama }}</div>
                                </td>
                                <td class="px-3.5 py-2.5">
                                    <div class="font-mono text-[11px] font-semibold text-slate-800">{{ p.no_polis || '-' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ p.perusahaan_asuransi?.nama || '-' }}
                                        <span v-if="p.perusahaan_asuransi?.agen || p.agen_asuransi?.nama">
                                            · Agen: <strong>{{ p.perusahaan_asuransi?.agen || p.agen_asuransi?.nama }}</strong>
                                        </span>
                                    </div>
                                    <div v-if="p.status_polis === 'dibatalkan' && p.alasan_batal" class="text-[10px] text-rose-700 mt-0.5">
                                        Alasan batal: {{ p.alasan_batal }}
                                    </div>
                                </td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums whitespace-nowrap">
                                    <template v-if="p.status_polis === 'not_covered'">
                                        <span class="text-slate-400 italic">Tidak Diambil</span>
                                    </template>
                                    <template v-else>
                                        <div class="font-semibold text-slate-900">{{ formatRupiah(p.nilai_pertanggungan) }}</div>
                                        <div v-if="p.prev_sum_insured !== null && p.prev_sum_insured > 0" class="text-[10px] text-sky-700">
                                            Sebelumnya: {{ formatRupiah(p.prev_sum_insured) }}
                                        </div>
                                    </template>
                                </td>
                                <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">
                                    <template v-if="p.status_polis === 'not_covered'">
                                        <span class="text-slate-400">-</span>
                                    </template>
                                    <template v-else>
                                        <div class="text-slate-500">On: <span class="text-slate-700">{{ p.berlaku_on || '-' }}</span></div>
                                        <div class="font-semibold text-slate-900">Off: {{ p.berlaku_off || '-' }}</div>
                                        <div v-if="p.days_left !== null && p.is_active_version" class="text-[10px]" :class="p.days_left < 0 ? 'text-rose-600 font-semibold' : p.days_left <= daysWindow ? 'text-amber-700 font-semibold' : 'text-slate-400'">
                                            {{ p.days_left < 0 ? `Lewat ${Math.abs(p.days_left)} hari` : `Sisa ${p.days_left} hari` }}
                                        </div>
                                    </template>
                                </td>
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            v-if="p.has_file"
                                            type="button"
                                            @click="openPreviewPolis(p)"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-semibold cursor-pointer transition-colors"
                                        >
                                            <Eye class="w-3 h-3" />
                                            Preview
                                        </button>
                                        <a
                                            v-if="p.has_file"
                                            :href="p.download_url"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-[11px] font-semibold transition-colors"
                                        >
                                            <Download class="w-3 h-3" />
                                            Unduh
                                        </a>
                                        <label
                                            v-if="authStore.can('master_asuransi', 'edit')"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-slate-100 hover:bg-sky-600 text-slate-700 hover:text-white border border-slate-300 hover:border-sky-600 text-[11px] font-semibold cursor-pointer transition-colors"
                                        >
                                            <Upload class="w-3 h-3" />
                                            Upload
                                            <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="hidden" @change="(e) => uploadPolisFile(p.id, e)" />
                                        </label>
                                    </div>
                                </td>
                                <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click="openPolisHistory(p)"
                                            title="Lihat Riwayat Perpanjangan"
                                            class="relative p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                        >
                                            <History class="w-4 h-4" />
                                            <span
                                                v-if="polisHistoryCount(p) > 1"
                                                class="absolute -top-0.5 -right-0.5 min-w-[14px] h-[14px] px-0.5 rounded-full bg-indigo-600 text-white text-[9px] font-bold flex items-center justify-center leading-none"
                                            >
                                                {{ polisHistoryCount(p) }}
                                            </span>
                                        </button>
                                        <button
                                            v-if="p.is_active_version && p.status_polis !== 'dibatalkan' && authStore.can('master_asuransi', 'create')"
                                            @click="openRenewPolis(p)"
                                            title="Perpanjang Polis (arsipkan versi lama)"
                                            class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 cursor-pointer"
                                        >
                                            <GitBranchPlus class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="p.is_active_version && p.status_polis === 'aktif' && authStore.can('master_asuransi', 'edit')"
                                            @click="openCancelPolis(p)"
                                            title="Batalkan Polis Asuransi"
                                            class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 cursor-pointer"
                                        >
                                            <Ban class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can('master_asuransi', 'edit')"
                                            @click="openEditPolis(p)"
                                            title="Edit Polis"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can('master_asuransi', 'delete')"
                                            @click="deletePolis(p)"
                                            title="Hapus Polis"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredPolis.length">
                                <td colspan="8" class="px-4 py-8 text-center text-xs text-slate-400">
                                    Belum ada polis sesuai filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="polisPage" :total="filteredPolis.length" :per-page="asuransiPerPage" />
            </div>
        </div>

        <!-- SECTION 2: PERINGATAN & GAP ASURANSI -->
        <div v-if="activeSection === 'peringatan'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-auto sm:min-w-[230px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Aset (Kapal / Crane)</label>
                    <SearchableSelect v-model="peringatanArmadaId" :options="armadaOptions" placeholder="Semua Aset" :empty-value="0" compact />
                </div>
                <div class="w-full sm:w-auto sm:min-w-[140px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Kategori</label>
                    <select v-model="peringatanKategori" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua Aset</option>
                        <option value="crane">Crane</option>
                        <option value="kapal">Kapal</option>
                    </select>
                </div>
                <button
                    v-if="peringatanArmadaId || peringatanKategori"
                    type="button"
                    @click="peringatanArmadaId = 0; peringatanKategori = ''"
                    class="px-3 h-[34px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
                >
                    Reset
                </button>
            </div>

            <!-- Early Warning Alerts -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Peringatan Dini Polis (Expired & ≤ 30 Hari)</h3>
                        <p class="text-xs text-slate-500">Notifikasi aktif 1 bulan (≤ 30 hari) sebelum expired, termasuk polis jangka pendek seperti WOB.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                        <input
                            v-model="peringatanPolisSearch"
                            type="text"
                            placeholder="Cari aset / menaungi / no polis / coverage..."
                            class="w-full sm:w-60 px-3 h-[32px] rounded-lg border border-slate-300 bg-white text-xs"
                        />
                        <span class="text-xs font-semibold text-amber-700 tabular-nums">{{ filteredAlerts.length }} polis</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Level</th>
                                <th class="px-4 py-2.5">Aset</th>
                                <th class="px-4 py-2.5">Coverage & No Polis</th>
                                <th class="px-4 py-2.5">Perusahaan & Agen / PIC</th>
                                <th class="px-4 py-2.5">Jatuh Tempo</th>
                                <th class="px-4 py-2.5 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="a in paginatedAlerts" :key="a.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase" :class="statusBadgeClass(a.status_berlaku)">
                                        {{ a.warning_bucket || a.status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-slate-900 whitespace-nowrap">{{ a.aset_label }}</div>
                                    <div v-if="a.shared_sejenis?.length" class="mt-0.5">
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-medium">
                                            Menaungi: {{ a.shared_sejenis.join(', ') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="font-bold text-slate-800">{{ a.jenis_asuransi?.kode }}</span>
                                    <span class="ml-1.5 font-mono text-[11px] text-slate-500">{{ a.no_polis || '-' }}</span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-800">{{ a.perusahaan_asuransi?.nama || '-' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        Agen: {{ a.perusahaan_asuransi?.agen || a.agen_asuransi?.nama || '-' }}
                                        <span v-if="a.perusahaan_asuransi?.kontak || a.agen_asuransi?.kontak">
                                            ({{ a.perusahaan_asuransi?.kontak || a.agen_asuransi?.kontak }})
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 tabular-nums whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ a.berlaku_off }}</div>
                                    <div class="text-[10px] font-semibold" :class="a.days_left < 0 ? 'text-rose-600' : 'text-amber-700'">
                                        {{ a.days_left < 0 ? `Lewat ${Math.abs(a.days_left)} hari` : `Sisa ${a.days_left} hari` }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button
                                        v-if="authStore.can('master_asuransi', 'create')"
                                        @click="openRenewPolis(a)"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-semibold cursor-pointer"
                                    >
                                        Perpanjang
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!filteredAlerts.length">
                                <td colspan="6" class="px-4 py-8 text-center text-xs text-emerald-700 font-medium">
                                    Semua polis aktif dalam kondisi aman (&gt; 30 hari).
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="alertsPage" :total="filteredAlerts.length" :per-page="asuransiPerPage" />
            </div>

            <!-- Aset Belum Ada / Belum Lengkap Asuransi -->
            <div class="bg-white border border-rose-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3 bg-rose-50/70 border-b border-rose-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-rose-900">
                            Aset Belum Ada / Belum Lengkap Asuransi
                        </h3>
                        <p class="text-xs text-rose-700">
                            Daftar kapal / crane dari Master Armada yang belum memiliki polis aktif atau belum lengkap coverage-nya.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 w-full sm:w-auto">
                        <input
                            v-model="gapSearch"
                            type="text"
                            placeholder="Cari aset / SN / lokasi / coverage..."
                            class="w-full sm:w-52 px-3 h-[30px] rounded-lg border border-rose-200 bg-white text-xs"
                        />
                        <button
                            type="button"
                            @click="polisGapMode = 'all'"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer transition-colors"
                            :class="polisGapMode === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                        >
                            Semua Gap ({{ filteredUninsuredGaps.length }})
                        </button>
                        <button
                            type="button"
                            @click="polisGapMode = 'uninsured'"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer transition-colors"
                            :class="polisGapMode === 'uninsured' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-rose-700 border-rose-200 hover:bg-rose-100'"
                        >
                            Belum Ada Asuransi ({{ filteredUninsuredGaps.filter((x) => x.fully_uninsured).length }})
                        </button>
                        <button
                            type="button"
                            @click="polisGapMode = 'partial'"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer transition-colors"
                            :class="polisGapMode === 'partial' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-amber-700 border-amber-200 hover:bg-amber-100'"
                        >
                            Belum Lengkap ({{ filteredUninsuredGaps.filter((x) => !x.fully_uninsured).length }})
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Tipe</th>
                                <th class="px-4 py-2.5">Kode / Nama Aset</th>
                                <th class="px-4 py-2.5">Polis Aktif</th>
                                <th class="px-4 py-2.5">Belum Ada / Gap Coverage</th>
                                <th class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="u in paginatedGaps" :key="u.armada_id" class="hover:bg-rose-50/30">
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold" :class="u.is_crane ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800'">
                                        {{ u.tipe_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-slate-900">{{ u.kode }} — {{ u.nama }}</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ u.is_crane ? `SN: ${u.serial_number}` : `Lokasi: ${u.lokasi}` }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div v-if="u.active_coverages.length" class="flex flex-wrap gap-1">
                                        <span v-for="c in u.active_coverages" :key="c" class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold">{{ c }}</span>
                                    </div>
                                    <span v-else class="text-rose-600 font-semibold">Belum Ada Sama Sekali</span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-for="m in u.missing_coverages" :key="m" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">{{ m }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button
                                        v-if="authStore.can('master_asuransi', 'create')"
                                        @click="openCreatePolis(u.armada_id)"
                                        class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-[11px] font-semibold cursor-pointer"
                                    >
                                        + Input Polis
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!displayedUninsuredGaps.length">
                                <td colspan="5" class="px-4 py-6 text-center text-xs text-emerald-700 font-medium">
                                    Seluruh unit sesuai filter sudah terproteksi asuransi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="gapsPage" :total="displayedUninsuredGaps.length" :per-page="asuransiPerPage" />
            </div>
        </div>

        <!-- SECTION 3: KLAIM ASURANSI -->
        <div v-if="activeSection === 'klaim'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5">Aset & Polis</th>
                                <th class="px-4 py-2.5">No Laporan & Agen</th>
                                <th class="px-4 py-2.5">Deskripsi Kejadian</th>
                                <th class="px-4 py-2.5 text-right">Estimasi / Disetujui</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="k in paginatedKlaim" :key="k.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 tabular-nums whitespace-nowrap">{{ k.tanggal_kejadian }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ k.armada?.kode }} — {{ k.armada?.nama }}</div>
                                    <div v-if="k.polis" class="text-[10px] text-slate-500">{{ k.polis.jenis_asuransi?.kode }} · {{ k.polis.no_polis || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="font-mono font-semibold text-slate-800">{{ k.no_laporan || '-' }}</div>
                                    <div class="text-[10px] text-slate-500">{{ k.agen?.nama || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 max-w-xs text-slate-700">{{ k.deskripsi_kejadian }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ formatRupiah(k.estimasi_klaim) }}</div>
                                    <div v-if="Number(k.nilai_disetujui) > 0" class="text-[10px] text-emerald-700 font-semibold">
                                        Cair: {{ formatRupiah(k.nilai_disetujui) }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <select
                                        v-if="authStore.can('master_asuransi', 'edit')"
                                        :value="k.status_klaim"
                                        @change="quickUpdateKlaimStatus(k, $event.target.value)"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold border border-transparent cursor-pointer focus:outline-none focus:ring-2 focus:ring-sky-500"
                                        :class="klaimBadgeClass(k.status_klaim)"
                                    >
                                        <option value="dilaporkan" class="bg-white text-slate-800">Dilaporkan</option>
                                        <option value="survei_adjuster" class="bg-white text-slate-800">Reduksi</option>
                                        <option value="menunggu_kelengkapan" class="bg-white text-slate-800">Menunggu Kelengkapan Data</option>
                                        <option value="proses_pencairan" class="bg-white text-slate-800">Proses Pencairan</option>
                                        <option value="cair" class="bg-white text-slate-800">Cair</option>
                                        <option value="ditolak" class="bg-white text-slate-800">Ditolak</option>
                                    </select>
                                    <span v-else class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="klaimBadgeClass(k.status_klaim)">
                                        {{ klaimLabel(k.status_klaim) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button v-if="authStore.can('master_asuransi', 'edit')" @click="openEditKlaim(k)" title="Edit Klaim" class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer">
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button v-if="authStore.can('master_asuransi', 'delete')" @click="deleteKlaim(k)" title="Hapus Klaim" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!klaimList.length">
                                <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-400">Belum ada catatan kejadian / klaim asuransi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="klaimPage" :total="klaimList.length" :per-page="asuransiPerPage" />
            </div>
        </div>

        <!-- SECTION 4: MASTER PERUSAHAAN ASURANSI & AGEN / BROKER (TERPADU) -->
        <div v-if="activeSection === 'master'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Master Perusahaan Asuransi & Agen / Broker</h3>
                <form
                    ref="perusahaanFormRef"
                    v-if="authStore.can('master_asuransi', editingPerusahaanId ? 'edit' : 'create')"
                    @submit.prevent="savePerusahaan"
                    class="space-y-3 text-xs scroll-mt-20 rounded-lg"
                    :class="editingPerusahaanId ? 'p-3 border border-sky-400 ring-1 ring-sky-200 bg-sky-50/30' : ''"
                >
                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Perusahaan Asuransi</label>
                            <input v-model="perusahaanForm.nama" required placeholder="mis. Aswata, MSIG" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300 bg-white" />
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Agen / Broker</label>
                            <input v-model="perusahaanForm.agen" placeholder="mis. KBRU" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300 bg-white" />
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">PIC</label>
                            <input v-model="perusahaanForm.pic_nama" placeholder="Nama PIC" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300 bg-white" />
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">Kontak (HP / Email)</label>
                            <input v-model="perusahaanForm.kontak" placeholder="08xx / email" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300 bg-white" />
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <button
                            v-if="editingPerusahaanId"
                            type="button"
                            @click="resetPerusahaanForm"
                            class="px-3.5 h-[36px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 font-semibold cursor-pointer whitespace-nowrap"
                        >
                            Batal
                        </button>
                        <button type="submit" class="px-4 h-[36px] rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-semibold cursor-pointer whitespace-nowrap">
                            {{ editingPerusahaanId ? 'Simpan Perubahan' : '+ Tambah Perusahaan' }}
                        </button>
                    </div>
                </form>

                <input
                    v-model="perusahaanSearch"
                    type="text"
                    placeholder="Cari perusahaan asuransi / agen / PIC / kontak..."
                    class="w-full max-w-md px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                />

                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Perusahaan Asuransi</th>
                                <th class="px-4 py-2.5">Agen / Broker</th>
                                <th class="px-4 py-2.5">PIC</th>
                                <th class="px-4 py-2.5">Kontak</th>
                                <th class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="p in paginatedPerusahaan" :key="p.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ p.nama }}</td>
                                <td class="px-4 py-2.5">
                                    <span v-if="p.agen" class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold">{{ p.agen }}</span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-4 py-2.5 text-slate-700">{{ p.pic_nama || '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-600 font-mono">{{ p.kontak || '-' }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button v-if="authStore.can('master_asuransi', 'edit')" @click="editPerusahaan(p)" title="Edit" class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer">
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button v-if="authStore.can('master_asuransi', 'delete')" @click="deletePerusahaan(p)" title="Hapus" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredPerusahaan.length">
                                <td colspan="5" class="px-4 py-6 text-center text-xs text-slate-400">Belum ada data perusahaan asuransi & agen.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="perusahaanPage" :total="filteredPerusahaan.length" :per-page="asuransiPerPage" />
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT / PERPANJANG POLIS (DENGAN SCAN OCR + SIDE-BY-SIDE PREVIEW) -->
        <div v-if="showPolisModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
            <div
                class="bg-white rounded-xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[92vh] transition-all"
                :class="pendingPolisPreviewUrl ? 'max-w-6xl' : 'max-w-2xl'"
            >
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ polisModalMode === 'edit' ? 'Edit Polis Asuransi' : polisModalMode === 'renew' ? 'Perpanjang Polis Asuransi' : 'Tambah Polis Asuransi' }}
                        </h3>
                        <p v-if="polisModalMode === 'renew'" class="text-xs text-emerald-700 mt-0.5">
                            Polis lama otomatis tersimpan sebagai Arsip Perpanjangan untuk perbandingan premi &amp; pertanggungan tahunan.
                        </p>
                    </div>
                </div>

                <div
                    class="flex-1 min-h-0 overflow-hidden grid"
                    :class="pendingPolisPreviewUrl ? 'lg:grid-cols-12' : 'grid-cols-1'"
                >
                    <!-- Panel Kiri: Live Preview PDF / Foto Polis -->
                    <div
                        v-if="pendingPolisPreviewUrl"
                        class="lg:col-span-6 bg-slate-900 flex flex-col border-b lg:border-b-0 lg:border-r border-slate-200 min-h-[380px] lg:min-h-0"
                    >
                        <div class="px-3.5 py-2 bg-slate-950 text-slate-200 text-[11px] flex items-center justify-between gap-2 shrink-0">
                            <span class="truncate font-medium">Preview: {{ pendingPolisFile?.name }}</span>
                            <button
                                type="button"
                                @click="clearPendingPolisFile"
                                class="text-rose-400 hover:text-rose-300 font-semibold cursor-pointer shrink-0"
                            >
                                Hapus File
                            </button>
                        </div>
                        <iframe
                            v-if="pendingPolisIsPdf"
                            :src="`${pendingPolisPreviewUrl}#navpanes=0&view=FitH`"
                            class="w-full flex-1 bg-white"
                            title="Preview Polis PDF"
                        />
                        <div v-else class="flex-1 overflow-auto flex items-center justify-center p-3 bg-slate-950">
                            <img :src="pendingPolisPreviewUrl" alt="Preview Polis" class="max-w-full max-h-full object-contain rounded" />
                        </div>
                    </div>

                    <!-- Panel Kanan: Form + Auto-Scan OCR -->
                    <div
                        class="overflow-y-auto p-6 space-y-4"
                        :class="pendingPolisPreviewUrl ? 'lg:col-span-6' : ''"
                    >
                        <!-- Box Scan / Upload Polis (Auto-Isi) -->
                        <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-3.5 space-y-2.5">
                            <div class="flex items-start gap-2.5">
                                <ScanLine class="w-4 h-4 text-sky-600 mt-0.5 shrink-0" />
                                <div>
                                    <div class="text-xs font-bold text-slate-900">Scan / Upload Polis Asuransi (Auto-Isi)</div>
                                    <div class="text-[11px] text-slate-600">
                                        Pilih PDF / Foto polis — No Polis, Perusahaan Asuransi, Coverage, Masa Berlaku &amp; Nilai otomatis terbaca, file langsung terlampir.
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer">
                                    <ScanLine class="w-3.5 h-3.5" />
                                    <span>{{ pendingPolisFile ? 'Ganti File Scan' : 'Scan / Pilih File PDF atau Foto' }}</span>
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="hidden"
                                        @change="onScanPolisFile"
                                    />
                                </label>
                                <span v-if="pendingPolisFile" class="text-[11px] text-slate-600 truncate max-w-[220px]">
                                    {{ pendingPolisFile.name }}
                                </span>
                                <button
                                    v-if="pendingPolisFile"
                                    type="button"
                                    @click="clearPendingPolisFile"
                                    class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </div>

                            <div v-if="polisScanLoading" class="space-y-1">
                                <div class="flex justify-between text-[11px] text-sky-800 font-medium">
                                    <span>{{ polisScanStatus }}</span>
                                    <span class="tabular-nums">{{ polisScanProgress }}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-sky-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-sky-600 transition-all duration-200" :style="{ width: `${polisScanProgress}%` }" />
                                </div>
                            </div>

                            <div v-if="polisScanMessage" class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium">
                                {{ polisScanMessage }}
                            </div>
                            <div v-if="polisScanError" class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-medium">
                                {{ polisScanError }}
                            </div>
                            <details v-if="polisScanRawText" class="text-[11px] text-slate-500">
                                <summary class="cursor-pointer hover:text-slate-800 font-medium">Lihat teks hasil scan (untuk cek manual)</summary>
                                <pre class="mt-1.5 p-2 rounded bg-white border border-slate-200 text-[10px] whitespace-pre-wrap max-h-32 overflow-y-auto font-mono text-slate-700">{{ polisScanRawText }}</pre>
                            </details>
                        </div>

                <form @submit.prevent="submitPolis" class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Aset (Master Armada)</label>
                        <SearchableSelect
                            v-model="polisForm.armada_id"
                            :options="armadaOptions"
                            placeholder="-- Pilih Kapal / Crane --"
                            :empty-value="''"
                            :disabled="polisModalMode === 'renew'"
                            compact
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Pertanggungan (Coverage)</label>
                        <select v-model="polisForm.jenis_asuransi_id" required :disabled="polisModalMode === 'renew'" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 bg-white disabled:bg-slate-100">
                            <option value="">-- Pilih Coverage --</option>
                            <option v-for="j in coverageOptionsForSelectedArmada" :key="j.id" :value="j.id">{{ j.kode }} — {{ j.nama }}</option>
                        </select>
                        <p v-if="primaryCoverageConflict" class="mt-1 text-[11px] text-rose-600 font-medium">
                            Aset ini sudah aktif di polis {{ primaryCoverageConflict }}.
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Perusahaan Asuransi & Agen / Broker</label>
                        <SearchableSelect
                            v-model="polisForm.perusahaan_asuransi_id"
                            :options="perusahaanOptions"
                            placeholder="-- Pilih Perusahaan & Agen --"
                            :empty-value="''"
                            compact
                        />
                    </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Nomor Polis</label>
                            <input v-model="polisForm.no_polis" placeholder="mis. POL-CPM-K19-2026" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 font-mono" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Nilai (Rp)</label>
                            <input v-model.number="polisForm.nilai_pertanggungan" type="number" min="0" placeholder="0" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 tabular-nums" />
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Masa Berlaku On</label>
                            <input v-model="polisForm.berlaku_on" type="date" required class="w-full px-3 h-[34px] rounded-lg border border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Masa Berlaku Off</label>
                            <input v-model="polisForm.berlaku_off" type="date" required class="w-full px-3 h-[34px] rounded-lg border border-slate-300" />
                        </div>

                        <div v-if="selectedArmadaObj?.is_crane" class="sm:col-span-2 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-[11px] font-medium text-slate-600">
                                    Polis Bareng — Unit Crane Sejenis (opsional)
                                    <span v-if="polisForm.shared_armada_ids.length" class="ml-1 text-indigo-600 font-semibold">
                                        ({{ polisForm.shared_armada_ids.length }} dipilih)
                                    </span>
                                </label>
                                <button
                                    v-if="polisForm.shared_armada_ids.length"
                                    type="button"
                                    @click="polisForm.shared_armada_ids = []"
                                    class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer"
                                >
                                    Hapus Semua
                                </button>
                            </div>

                            <!-- Selected Chips -->
                            <div v-if="selectedSharedCranes.length" class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="cr in selectedSharedCranes"
                                    :key="cr.id"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-800 text-[11px] font-semibold"
                                >
                                    {{ cr.kode }} — {{ cr.nama }}
                                    <button type="button" @click="toggleSharedCrane(cr.id)" class="text-indigo-500 hover:text-rose-600 cursor-pointer ml-0.5">✕</button>
                                </span>
                            </div>

                            <!-- Compact Multi-Select Live Search Dropdown -->
                            <div ref="sharedCraneBoxRef" class="relative">
                                <div class="relative">
                                    <input
                                        v-model="sharedCraneSearch"
                                        type="text"
                                        @focus="sharedCraneOpen = true"
                                        @keydown.esc="sharedCraneOpen = false"
                                        placeholder="Klik atau ketik kode / merk crane untuk menambahkan..."
                                        class="w-full pl-3 pr-14 h-[34px] rounded-lg border border-slate-300 bg-white text-xs"
                                    />
                                    <button
                                        type="button"
                                        @click="sharedCraneOpen = !sharedCraneOpen"
                                        class="absolute inset-y-0 right-0 px-2.5 text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer"
                                    >
                                        {{ sharedCraneOpen ? 'Tutup' : 'Pilih' }}
                                    </button>
                                </div>
                                <div
                                    v-if="sharedCraneOpen"
                                    class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-lg max-h-48 overflow-y-auto divide-y divide-slate-100"
                                >
                                    <div v-if="filteredOtherCraneUnits.length" class="px-2.5 py-1.5 bg-slate-50 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="text-slate-500">{{ filteredOtherCraneUnits.length }} unit tersedia</span>
                                        <button type="button" @click="selectAllFilteredCranes" class="font-semibold text-sky-600 hover:underline cursor-pointer">
                                            Pilih Semua Hasil
                                        </button>
                                    </div>
                                    <label
                                        v-for="cr in filteredOtherCraneUnits"
                                        :key="cr.id"
                                        class="flex items-center justify-between gap-2 px-3 py-2 text-xs"
                                        :class="
                                            takenCoverageMap[cr.id]
                                                ? 'bg-slate-50 text-slate-400 cursor-not-allowed'
                                                : polisForm.shared_armada_ids.includes(cr.id)
                                                    ? 'bg-indigo-50/60 font-semibold text-indigo-900 cursor-pointer hover:bg-indigo-50'
                                                    : 'text-slate-700 cursor-pointer hover:bg-slate-50'
                                        "
                                    >
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input
                                                type="checkbox"
                                                :checked="polisForm.shared_armada_ids.includes(cr.id)"
                                                :disabled="Boolean(takenCoverageMap[cr.id])"
                                                @change="toggleSharedCrane(cr.id)"
                                                class="rounded border-slate-300 text-indigo-600 disabled:opacity-40 cursor-pointer"
                                            />
                                            <span class="truncate">{{ cr.kode }} — {{ cr.nama }}</span>
                                        </span>
                                        <span v-if="takenCoverageMap[cr.id]" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold shrink-0">
                                            Sudah aktif di {{ takenCoverageMap[cr.id] }}
                                        </span>
                                    </label>
                                    <div v-if="!filteredOtherCraneUnits.length" class="px-3 py-3 text-center text-xs text-slate-400">
                                        {{ otherCraneUnits.length ? 'Unit crane tidak ditemukan.' : 'Belum ada unit crane lain di Master Armada.' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan</label>
                        <input v-model="polisForm.keterangan" placeholder="Catatan tambahan..." class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="closePolisModal" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="!polisForm.armada_id || !polisForm.jenis_asuransi_id" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white font-semibold cursor-pointer">
                            Simpan Polis
                        </button>
                    </div>
                </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL CATAT / EDIT KLAIM -->
        <div v-if="showKlaimModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4 my-4 sm:my-8">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">{{ editingKlaimId ? 'Edit Log Klaim Asuransi' : 'Catat Kejadian & Klaim Asuransi' }}</h3>
                </div>
                <form @submit.prevent="submitKlaim" class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Aset</label>
                        <SearchableSelect v-model="klaimForm.armada_id" :options="armadaOptions" placeholder="-- Pilih Aset --" :empty-value="''" compact />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Kejadian</label>
                        <input v-model="klaimForm.tanggal_kejadian" type="date" required class="w-full px-3 h-[34px] rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Polis Terkait (opsional)</label>
                        <select v-model="klaimForm.polis_asuransi_id" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 bg-white">
                            <option :value="null">-- Pilih Polis --</option>
                            <option v-for="p in polisForKlaimArmada" :key="p.id" :value="p.id">{{ p.jenis_asuransi?.kode }} · {{ p.no_polis || '-' }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Agen / Broker</label>
                        <SearchableSelect
                            v-model="klaimForm.agen_asuransi_id"
                            :options="agenOptions"
                            placeholder="-- Pilih Agen --"
                            :empty-value="null"
                            compact
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">No Laporan Klaim</label>
                        <input v-model="klaimForm.no_laporan" placeholder="mis. CLM-2026-001" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 font-mono" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Status Klaim</label>
                        <select v-model="klaimForm.status_klaim" required class="w-full px-3 h-[34px] rounded-lg border border-slate-300 bg-white">
                            <option value="dilaporkan">Dilaporkan</option>
                            <option value="survei_adjuster">Reduksi</option>
                            <option value="menunggu_kelengkapan">Menunggu Kelengkapan Data</option>
                            <option value="proses_pencairan">Proses Pencairan</option>
                            <option value="cair">Cair / Selesai</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Estimasi Nilai Klaim (Rp)</label>
                        <input v-model.number="klaimForm.estimasi_klaim" type="number" min="0" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 tabular-nums" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nilai Disetujui / Cair (Rp)</label>
                        <input v-model.number="klaimForm.nilai_disetujui" type="number" min="0" class="w-full px-3 h-[34px] rounded-lg border border-slate-300 tabular-nums" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Deskripsi Kejadian</label>
                        <textarea v-model="klaimForm.deskripsi_kejadian" required rows="2" placeholder="Kronologi singkat insiden..." class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="showKlaimModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="!klaimForm.armada_id" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white font-semibold cursor-pointer">
                            Simpan Klaim
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL PEMBATALAN POLIS ASURANSI -->
        <div v-if="cancelPolisTarget" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-md w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-rose-700">Pembatalan Polis Asuransi</h3>
                    <p class="text-xs text-slate-600 mt-0.5">
                        {{ cancelPolisTarget.aset_label }} · <strong>{{ cancelPolisTarget.jenis_asuransi?.kode }}</strong>
                        <span v-if="cancelPolisTarget.no_polis" class="font-mono"> ({{ cancelPolisTarget.no_polis }})</span>
                    </p>
                </div>

                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                    Polis yang dibatalkan tidak lagi dihitung sebagai polis aktif, tidak memicu peringatan expired, dan aset otomatis muncul kembali di <strong>Gap Asuransi</strong> agar bisa dibuatkan polis baru.
                </div>

                <form @submit.prevent="submitCancelPolis" class="space-y-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Pembatalan</label>
                        <input
                            v-model="cancelPolisForm.cancelled_at"
                            type="date"
                            required
                            class="w-full px-3 h-[36px] rounded-lg border border-slate-300"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Alasan Pembatalan</label>
                        <textarea
                            v-model="cancelPolisForm.alasan_batal"
                            required
                            rows="3"
                            maxlength="255"
                            placeholder="mis. Pindah perusahaan asuransi / aset dijual / polis dibatalkan sebelum aktif..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="cancelPolisTarget = null"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 font-semibold cursor-pointer"
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            :disabled="cancelPolisSaving"
                            class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white font-semibold cursor-pointer"
                        >
                            {{ cancelPolisSaving ? 'Memproses...' : 'Konfirmasi Batalkan Polis' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL PREVIEW SOFTCOPY POLIS (VIEW-ONLY VIA BLOB) -->
        <div v-if="previewPolis" class="fixed inset-0 z-[60] bg-slate-950/75 flex items-center justify-center p-2 sm:p-4">
            <div class="bg-white rounded-xl max-w-4xl w-full h-[90vh] sm:h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-3.5 sm:px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900 truncate">{{ previewPolis.aset_label }} · {{ previewPolis.jenis_asuransi?.kode }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ previewPolis.no_polis || '-' }}</div>
                    </div>
                    <button type="button" @click="closePreviewPolis" class="shrink-0 px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Tutup
                    </button>
                </div>
                <div v-if="previewPolisLoading" class="flex-1 flex items-center justify-center text-xs text-slate-500 bg-slate-50">
                    Memuat preview polis...
                </div>
                <div v-else-if="previewPolisError" class="flex-1 flex items-center justify-center text-xs text-rose-600 bg-slate-50">
                    {{ previewPolisError }}
                </div>
                <iframe
                    v-else-if="previewPolisBlobUrl && previewPolisIsPdf"
                    :src="previewPolisBlobUrl + '#toolbar=0&navpanes=0&view=FitH'"
                    class="flex-1 w-full bg-slate-100"
                />
                <div v-else-if="previewPolisBlobUrl" class="flex-1 overflow-auto flex items-center justify-center p-4 bg-slate-100">
                    <img :src="previewPolisBlobUrl" alt="Preview polis" class="max-w-full max-h-full object-contain rounded shadow" />
                </div>
            </div>
        </div>

        <!-- MODAL RIWAYAT PERPANJANGAN POLIS -->
        <div
            v-if="historyPolisTarget"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @click.self="historyPolisTarget = null"
        >
            <div class="bg-white rounded-xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 bg-slate-50">
                    <div class="flex items-center gap-2">
                        <History class="w-4 h-4 text-indigo-600 shrink-0" />
                        <h3 class="text-sm font-bold text-slate-900 truncate">Riwayat Perpanjangan Polis</h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        <strong class="text-slate-800">{{ historyPolisTarget.aset_label }}</strong>
                        · {{ historyPolisTarget.jenis_asuransi?.kode }} ({{ historyPolisTarget.jenis_asuransi?.nama }})
                        · <span class="font-semibold text-indigo-700">{{ historyPolisItems.length }} versi tercatat</span>
                    </p>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3">
                    <div
                        v-for="(item, idx) in historyPolisItems"
                        :key="item.id"
                        class="rounded-xl border p-3.5 sm:p-4 transition-colors"
                        :class="
                            item.is_active_version && item.status_polis !== 'dibatalkan'
                                ? 'border-emerald-300 bg-emerald-50/30'
                                : item.status_polis === 'dibatalkan'
                                  ? 'border-rose-200 bg-rose-50/30'
                                  : 'border-slate-200 bg-white'
                        "
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-200/70">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white text-[10px] font-bold tabular-nums">
                                    v{{ historyPolisItems.length - idx }}
                                </span>
                                <span
                                    v-if="item.is_active_version && item.status_polis !== 'dibatalkan'"
                                    class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase"
                                >
                                    Versi Aktif
                                </span>
                                <span
                                    v-else-if="item.status_polis === 'dibatalkan'"
                                    class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold uppercase"
                                >
                                    Dibatalkan
                                </span>
                                <span
                                    v-else
                                    class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold uppercase"
                                >
                                    Arsip Perpanjangan
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase" :class="statusBadgeClass(item.status_berlaku)">
                                    {{ item.status_label }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button
                                    v-if="item.has_file"
                                    type="button"
                                    @click="openPreviewPolis(item)"
                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-semibold cursor-pointer"
                                >
                                    <Eye class="w-3 h-3" />
                                    Preview
                                </button>
                                <a
                                    v-if="item.has_file"
                                    :href="item.download_url"
                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-[11px] font-semibold"
                                >
                                    <Download class="w-3 h-3" />
                                    Unduh
                                </a>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2.5 text-xs">
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">No. Polis</div>
                                <div class="font-mono font-semibold text-slate-900 mt-0.5 break-all">{{ item.no_polis || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">Masa Berlaku</div>
                                <div class="font-semibold text-slate-800 tabular-nums mt-0.5">
                                    {{ item.berlaku_on || '-' }} s/d {{ item.berlaku_off || '-' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">Nilai Pertanggungan</div>
                                <div class="font-semibold text-slate-900 tabular-nums mt-0.5">{{ formatRupiah(item.nilai_pertanggungan) }}</div>
                                <div v-if="Number(item.nilai_premi) > 0" class="text-[11px] text-slate-500 tabular-nums">
                                    Premi: {{ formatRupiah(item.nilai_premi) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">Perusahaan / Agen</div>
                                <div class="font-medium text-slate-800 mt-0.5">{{ item.perusahaan_asuransi?.nama || '-' }}</div>
                                <div v-if="item.perusahaan_asuransi?.agen || item.agen_asuransi?.nama" class="text-[11px] text-slate-500">
                                    Agen: {{ item.perusahaan_asuransi?.agen || item.agen_asuransi?.nama }}
                                </div>
                            </div>
                        </div>

                        <div v-if="item.keterangan || item.alasan_batal" class="mt-2.5 pt-2 border-t border-slate-100 text-[11px] space-y-1">
                            <div v-if="item.keterangan" class="text-slate-600">
                                <span class="font-semibold text-slate-700">Keterangan:</span> {{ item.keterangan }}
                            </div>
                            <div v-if="item.alasan_batal" class="text-rose-700">
                                <span class="font-semibold">Alasan Batal ({{ item.cancelled_at || '-' }}):</span> {{ item.alasan_batal }}
                            </div>
                        </div>
                    </div>

                    <div v-if="historyPolisItems.length <= 1" class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-500 text-center">
                        Belum ada arsip perpanjangan sebelumnya. Saat polis ini diperpanjang, versi lama akan otomatis tersimpan di riwayat ini.
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500">Urutan dari versi terbaru ke terlama.</span>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="historyPolisTarget.is_active_version && historyPolisTarget.status_polis !== 'dibatalkan' && authStore.can('master_asuransi', 'create')"
                            type="button"
                            @click="renewFromHistoryModal"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer"
                        >
                            <GitBranchPlus class="w-3.5 h-3.5" />
                            Perpanjang Polis Ini
                        </button>
                        <button
                            type="button"
                            @click="historyPolisTarget = null"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL PILIH UNIT TIDAK PERLU ASURANSI -->
        <div
            v-if="showExcludedModal"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @click.self="showExcludedModal = false"
        >
            <div class="bg-white rounded-xl max-w-3xl w-full max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Pilih Unit yang Tidak Perlu Asuransi</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Centang unit (mis. usia sudah lama) agar disembunyikan dari daftar Peringatan &amp; Gap Asuransi.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-900 text-white text-xs font-semibold tabular-nums whitespace-nowrap">
                        {{ excludedDraftIds.length }} Dipilih
                    </span>
                </div>

                <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center gap-2">
                    <input
                        v-model="excludedModalSearch"
                        type="text"
                        placeholder="Cari kode, nama unit, merk/tipe, SN, atau lokasi..."
                        class="flex-1 min-w-[200px] px-3 h-[34px] rounded-lg border border-slate-300 bg-white text-xs"
                    />
                    <select
                        v-model="excludedModalKategori"
                        class="px-2.5 h-[34px] rounded-lg border border-slate-300 bg-white text-xs"
                    >
                        <option value="">Semua Kategori</option>
                        <option value="crane">Crane</option>
                        <option value="kapal">Kapal</option>
                    </select>
                    <select
                        v-model="excludedModalFilter"
                        class="px-2.5 h-[34px] rounded-lg border border-slate-300 bg-white text-xs"
                    >
                        <option value="all">Semua Unit ({{ armada.length }})</option>
                        <option value="selected">Hanya yang Dipilih ({{ excludedDraftIds.length }})</option>
                        <option value="unselected">Yang Perlu Asuransi</option>
                    </select>
                </div>

                <!-- Daftar chip unit yang sudah dipilih agar selalu terlihat -->
                <div
                    v-if="selectedExcludedUnits.length"
                    class="px-5 py-2.5 bg-sky-50/70 border-b border-sky-200 flex flex-wrap items-center gap-1.5 max-h-24 overflow-y-auto"
                >
                    <span class="text-[11px] font-semibold text-sky-900 mr-1">Dipilih:</span>
                    <span
                        v-for="sel in selectedExcludedUnits"
                        :key="sel.id"
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white border border-sky-300 text-sky-800 text-[11px] font-medium"
                    >
                        <span>{{ sel.kode }} — {{ sel.nama }}</span>
                        <button
                            type="button"
                            @click="toggleExcludedDraft(sel.id)"
                            title="Hapus dari pilihan"
                            class="text-sky-500 hover:text-rose-600 font-bold cursor-pointer leading-none ml-0.5"
                        >
                            ×
                        </button>
                    </span>
                </div>

                <div class="px-5 py-2 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span>Menampilkan <strong class="text-slate-700 tabular-nums">{{ filteredModalArmada.length }}</strong> unit</span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="selectAllFilteredExcluded"
                            class="font-semibold text-sky-700 hover:underline cursor-pointer"
                        >
                            Centang Semua Tampil
                        </button>
                        <span class="text-slate-300">|</span>
                        <button
                            type="button"
                            @click="unselectAllFilteredExcluded"
                            class="font-semibold text-slate-600 hover:underline cursor-pointer"
                        >
                            Hapus Centang Tampil
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 w-10 text-center">Pilih</th>
                                <th class="px-3 py-2.5">Tipe</th>
                                <th class="px-3 py-2.5">Kode &amp; Nama Unit</th>
                                <th class="px-3 py-2.5">Detail / Lokasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="u in filteredModalArmada"
                                :key="u.id"
                                @click="toggleExcludedDraft(u.id)"
                                class="cursor-pointer transition-colors"
                                :class="isExcludedSelected(u.id) ? 'bg-sky-50/80' : 'hover:bg-slate-50'"
                            >
                                <td class="px-4 py-2 text-center" @click.stop>
                                    <input
                                        type="checkbox"
                                        :checked="isExcludedSelected(u.id)"
                                        @change="toggleExcludedDraft(u.id)"
                                        class="w-4 h-4 rounded border-slate-300 accent-sky-600 cursor-pointer"
                                    />
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold"
                                        :class="u.is_crane ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800'"
                                    >
                                        {{ u.is_crane ? 'Crane' : (u.jenis_aset?.kode || 'Kapal') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="font-semibold text-slate-900">{{ u.kode }} — {{ u.nama }}</div>
                                </td>
                                <td class="px-3 py-2 text-[11px] text-slate-500">
                                    {{ u.is_crane ? (u.serial_number ? `SN: ${u.serial_number}` : '-') : (u.lokasi || '-') }}
                                </td>
                            </tr>
                            <tr v-if="!filteredModalArmada.length">
                                <td colspan="4" class="px-4 py-8 text-center text-xs text-slate-400">
                                    Tidak ada unit yang cocok dengan pencarian/filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="showExcludedModal = false"
                        class="px-4 h-[36px] rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="saveExcludedArmada"
                        :disabled="savingExcluded"
                        class="px-4 h-[36px] rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                    >
                        {{ savingExcluded ? 'Menyimpan...' : `Simpan (${excludedDraftIds.length} Tidak Perlu Asuransi)` }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Ban, Download, Eye, GitBranchPlus, History, Pencil, Plus, ScanLine, Trash2, Upload } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import { scanInsuranceFile } from '@/services/documentScanner';
import { apiRequest } from '@/services/api';
import { authStore } from '@/stores/auth';

const props = defineProps({
    section: { type: String, default: 'polis' },
});

const router = useRouter();

const sections = [
    { key: 'polis', route: '/asuransi', label: 'Daftar Polis & Coverage', desc: 'Kelola polis CPM/Marine/WOB (Crane) dan MHL/P&I (Kapal), sharing unit sejenis, serta softcopy polis.' },
    { key: 'peringatan', route: '/asuransi/peringatan', label: 'Peringatan & Gap Asuransi', desc: 'Pantau polis akan expired (≤ 30 hari / 1 bulan) dan deteksi armada yang belum memiliki proteksi asuransi.' },
    { key: 'klaim', route: '/asuransi/klaim', label: 'Klaim Asuransi', desc: 'Catat insiden, nomor laporan ke agen/broker, estimasi klaim, hingga status pencairan.' },
    { key: 'master', route: '/asuransi/master', label: 'Perusahaan Asuransi & Agen / Broker', desc: 'Daftar perusahaan asuransi (Aswata, MSIG, dll.) dan agen/broker (KBRU, dll.) beserta kontak PIC.' },
];

const activeSection = ref(props.section || 'polis');
watch(() => props.section, (val) => {
    activeSection.value = val || 'polis';
});
const currentSectionMeta = computed(() => sections.find((s) => s.key === activeSection.value) || sections[0]);

function goToSection(key, statusFilter = null) {
    const target = sections.find((s) => s.key === key);
    if (statusFilter !== null) filterStatus.value = statusFilter;
    if (target) router.push(target.route);
}

const daysWindow = ref(30);
const polis = ref([]);
const alerts = ref([]);
const uninsuredGaps = ref([]);
const excludedArmada = ref([]);
const klaimList = ref([]);
const armada = ref([]);
const masters = reactive({ jenis_asuransi: [], perusahaan_asuransi: [], agen_asuransi: [] });
const summary = reactive({
    total_polis_aktif: 0,
    expired_count: 0,
    expiring_count: 0,
    uninsured_units: 0,
    gap_units: 0,
    total_sum_insured: 0,
    total_premi: 0,
    klaim_aktif: 0,
});

const notice = ref('');
const errorMsg = ref('');
const filterArmadaId = ref(0);
const filterKategori = ref('');
const filterJenisId = ref(0);
const filterStatus = ref('');
const filterSearch = ref('');
const showHistory = ref(false);
const historyPolisTarget = ref(null);

function polisHistoryListFor(p) {
    if (!p) return [];
    return polis.value
        .filter((x) => Number(x.armada_id) === Number(p.armada_id) && Number(x.jenis_asuransi_id) === Number(p.jenis_asuransi_id))
        .sort((a, b) => {
            if (Boolean(b.is_active_version) !== Boolean(a.is_active_version)) {
                return b.is_active_version ? 1 : -1;
            }
            const offA = a.berlaku_off || '';
            const offB = b.berlaku_off || '';
            if (offB !== offA) return offB.localeCompare(offA);
            return Number(b.id) - Number(a.id);
        });
}

function polisHistoryCount(p) {
    return polisHistoryListFor(p).length;
}

const historyPolisItems = computed(() => polisHistoryListFor(historyPolisTarget.value));

function openPolisHistory(p) {
    historyPolisTarget.value = p;
}

function renewFromHistoryModal() {
    const target = historyPolisTarget.value;
    historyPolisTarget.value = null;
    if (target) openRenewPolis(target);
}
const peringatanArmadaId = ref(0);
const peringatanKategori = ref('');
const previewPolis = ref(null);
const previewPolisBlobUrl = ref('');
const previewPolisIsPdf = ref(true);
const previewPolisLoading = ref(false);
const previewPolisError = ref('');

async function openPreviewPolis(p) {
    if (previewPolisBlobUrl.value) {
        URL.revokeObjectURL(previewPolisBlobUrl.value);
        previewPolisBlobUrl.value = '';
    }
    previewPolis.value = p;
    previewPolisError.value = '';
    previewPolisLoading.value = true;
    try {
        const sep = p.preview_url.includes('?') ? '&' : '?';
        const res = await fetch(`${p.preview_url}${sep}inline_json=1`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) throw new Error('Gagal memuat file preview.');
        const payload = await res.json();
        const binary = atob(payload.data || '');
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
        const mime = payload.mime || 'application/pdf';
        const blob = new Blob([bytes], { type: mime });
        previewPolisIsPdf.value = mime.includes('pdf') || (payload.name || '').toLowerCase().endsWith('.pdf');
        previewPolisBlobUrl.value = URL.createObjectURL(blob);
    } catch (e) {
        previewPolisError.value = e.message || 'Gagal memuat file preview.';
    } finally {
        previewPolisLoading.value = false;
    }
}

function closePreviewPolis() {
    if (previewPolisBlobUrl.value) {
        URL.revokeObjectURL(previewPolisBlobUrl.value);
        previewPolisBlobUrl.value = '';
    }
    previewPolis.value = null;
    previewPolisError.value = '';
}

const peringatanPolisSearch = ref('');
const gapSearch = ref('');

const filteredAlerts = computed(() => {
    const q = peringatanPolisSearch.value.trim().toLowerCase();
    return alerts.value.filter((a) => {
        if (peringatanArmadaId.value && a.armada_id !== peringatanArmadaId.value) return false;
        if (peringatanKategori.value === 'crane' && !a.is_crane) return false;
        if (peringatanKategori.value === 'kapal' && a.is_crane) return false;
        if (q) {
            const hay = [
                a.aset_label,
                ...(a.shared_sejenis || []),
                a.no_polis,
                a.jenis_asuransi?.kode,
                a.jenis_asuransi?.nama,
                a.perusahaan_asuransi?.nama,
                a.perusahaan_asuransi?.agen,
                a.agen_asuransi?.nama,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const polisGapMode = ref('all');

const filteredUninsuredGaps = computed(() => {
    const q = gapSearch.value.trim().toLowerCase();
    return uninsuredGaps.value.filter((g) => {
        if (peringatanArmadaId.value && g.armada_id !== peringatanArmadaId.value) return false;
        if (peringatanKategori.value === 'crane' && !g.is_crane) return false;
        if (peringatanKategori.value === 'kapal' && g.is_crane) return false;
        if (q) {
            const hay = [
                g.kode,
                g.nama,
                g.tipe_label,
                g.serial_number,
                g.lokasi,
                ...(g.active_coverages || []),
                ...(g.missing_coverages || []),
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const displayedUninsuredGaps = computed(() =>
    filteredUninsuredGaps.value.filter((g) => {
        if (polisGapMode.value === 'uninsured') return g.fully_uninsured;
        if (polisGapMode.value === 'partial') return !g.fully_uninsured;
        return true;
    })
);

const filteredExcludedArmada = computed(() => {
    const q = gapSearch.value.trim().toLowerCase();
    return excludedArmada.value.filter((u) => {
        if (peringatanArmadaId.value && u.armada_id !== peringatanArmadaId.value) return false;
        if (peringatanKategori.value === 'crane' && !u.is_crane) return false;
        if (peringatanKategori.value === 'kapal' && u.is_crane) return false;
        if (q) {
            const hay = [u.kode, u.nama, u.tipe_label, u.serial_number, u.lokasi]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const armadaOptions = computed(() =>
    armada.value.map((a) => ({
        value: a.id,
        label: `${a.kode} — ${a.nama}${a.is_crane ? ' (Crane)' : ''}`,
    }))
);

const perusahaanOptions = computed(() =>
    masters.perusahaan_asuransi.map((p) => ({
        value: p.id,
        label: [p.nama, p.agen ? `Agen: ${p.agen}` : null, p.pic_nama ? `PIC: ${p.pic_nama}` : null]
            .filter(Boolean)
            .join(' — '),
    }))
);

const agenOptions = computed(() =>
    masters.agen_asuransi.map((ag) => ({
        value: ag.id,
        label: ag.pic_nama ? `${ag.nama} (PIC: ${ag.pic_nama})` : ag.nama,
    }))
);

const perusahaanSearch = ref('');

const filteredPerusahaan = computed(() => {
    const q = perusahaanSearch.value.trim().toLowerCase();
    if (!q) return masters.perusahaan_asuransi;
    return masters.perusahaan_asuransi.filter((p) =>
        [p.nama, p.agen, p.pic_nama, p.kontak].filter(Boolean).join(' ').toLowerCase().includes(q)
    );
});

const filteredPolis = computed(() => {
    const q = filterSearch.value.trim().toLowerCase();
    return polis.value.filter((p) => {
        if (!showHistory.value && !p.is_active_version && filterStatus.value !== 'superseded') return false;
        if (
            filterArmadaId.value &&
            p.armada_id !== filterArmadaId.value &&
            !(p.shared_armada_ids || []).includes(filterArmadaId.value)
        ) return false;
        if (filterKategori.value === 'crane' && !p.is_crane) return false;
        if (filterKategori.value === 'kapal' && p.is_crane) return false;
        if (filterJenisId.value && p.jenis_asuransi_id !== filterJenisId.value) return false;
        if (filterStatus.value && p.status_berlaku !== filterStatus.value) return false;
        if (q) {
            const hay = [
                p.aset_label,
                ...(p.covered_units || []),
                p.no_polis,
                p.jenis_asuransi?.kode,
                p.jenis_asuransi?.nama,
                p.perusahaan_asuransi?.nama,
                p.agen_asuransi?.nama,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const asuransiPerPage = 10;
const polisPage = ref(1);
const alertsPage = ref(1);
const gapsPage = ref(1);
const klaimPage = ref(1);
const perusahaanPage = ref(1);

function slicePage(list, pageRef) {
    const tp = Math.max(1, Math.ceil(list.length / asuransiPerPage));
    const safe = Math.min(pageRef.value, tp);
    const start = (safe - 1) * asuransiPerPage;
    return list.slice(start, start + asuransiPerPage);
}

const paginatedPolis = computed(() => slicePage(filteredPolis.value, polisPage));
const paginatedAlerts = computed(() => slicePage(filteredAlerts.value, alertsPage));
const paginatedGaps = computed(() => slicePage(displayedUninsuredGaps.value, gapsPage));
const paginatedExcluded = computed(() => slicePage(filteredExcludedArmada.value, gapsPage));
const paginatedKlaim = computed(() => slicePage(klaimList.value, klaimPage));
const paginatedPerusahaan = computed(() => slicePage(filteredPerusahaan.value, perusahaanPage));

watch([filterArmadaId, filterKategori, filterJenisId, filterStatus, filterSearch, showHistory], () => {
    polisPage.value = 1;
});
watch([peringatanArmadaId, peringatanKategori, peringatanPolisSearch], () => {
    alertsPage.value = 1;
});
watch([peringatanArmadaId, peringatanKategori, gapSearch, polisGapMode], () => {
    gapsPage.value = 1;
});
watch(perusahaanSearch, () => {
    perusahaanPage.value = 1;
});

const exportCsvUrl = computed(() => `/api/asuransi/export-csv${showHistory.value ? '?include_history=1' : ''}`);

// Polis modal state
const showPolisModal = ref(false);
const polisModalMode = ref('create');
const editingPolisId = ref(null);
const pendingPolisFile = ref(null);
const polisForm = reactive({
    armada_id: '',
    parent_id: null,
    status_polis: 'aktif',
    jenis_asuransi_id: '',
    perusahaan_asuransi_id: '',
    agen_asuransi_id: '',
    no_polis: '',
    nilai_pertanggungan: 0,
    nilai_premi: 0,
    berlaku_on: '',
    berlaku_off: '',
    share_sejenis: false,
    shared_armada_ids: [],
    keterangan: '',
});

const selectedArmadaObj = computed(() => armada.value.find((a) => String(a.id) === String(polisForm.armada_id)) || null);
const sharedCraneBoxRef = ref(null);
const sharedCraneOpen = ref(false);
const sharedCraneSearch = ref('');
const otherCraneUnits = computed(() =>
    armada.value.filter((a) => a.is_crane && String(a.id) !== String(polisForm.armada_id))
);
const selectedSharedCranes = computed(() =>
    otherCraneUnits.value.filter((c) => polisForm.shared_armada_ids.includes(c.id))
);
const filteredOtherCraneUnits = computed(() => {
    const q = sharedCraneSearch.value.trim().toLowerCase();
    return otherCraneUnits.value.filter((c) => {
        if (q) {
            const hay = [c.kode, c.nama, c.merk, c.tipe_unit, c.serial_number].filter(Boolean).join(' ').toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});
function onDocumentClick(e) {
    if (sharedCraneBoxRef.value && !sharedCraneBoxRef.value.contains(e.target)) {
        sharedCraneOpen.value = false;
    }
}
const takenCoverageMap = computed(() => {
    const map = {};
    if (!polisForm.jenis_asuransi_id) return map;
    for (const p of polis.value) {
        if (!p.is_active_version || p.status_polis !== 'aktif') continue;
        if (p.status_berlaku === 'expired') continue;
        if (String(p.jenis_asuransi_id) !== String(polisForm.jenis_asuransi_id)) continue;
        if (editingPolisId.value && p.id === editingPolisId.value) continue;
        if (polisForm.parent_id && p.id === polisForm.parent_id) continue;

        const label = p.aset_kode || '-';
        if (p.armada_id) map[p.armada_id] = label;
        for (const sid of p.shared_armada_ids || []) {
            map[sid] = label;
        }
    }
    return map;
});

const primaryCoverageConflict = computed(() => {
    if (!polisForm.armada_id || !polisForm.jenis_asuransi_id) return '';
    return takenCoverageMap.value[Number(polisForm.armada_id)] || '';
});

watch(
    () => polisForm.jenis_asuransi_id,
    () => {
        polisForm.shared_armada_ids = polisForm.shared_armada_ids.filter((id) => !takenCoverageMap.value[id]);
    }
);

function toggleSharedCrane(id) {
    if (takenCoverageMap.value[id]) return;
    const idx = polisForm.shared_armada_ids.indexOf(id);
    if (idx >= 0) {
        polisForm.shared_armada_ids.splice(idx, 1);
    } else {
        polisForm.shared_armada_ids.push(id);
    }
}
function selectAllFilteredCranes() {
    const set = new Set(polisForm.shared_armada_ids);
    filteredOtherCraneUnits.value.forEach((c) => {
        if (!takenCoverageMap.value[c.id]) set.add(c.id);
    });
    polisForm.shared_armada_ids = Array.from(set);
}
const coverageOptionsForSelectedArmada = computed(() => {
    if (!selectedArmadaObj.value) return masters.jenis_asuransi;
    const targetCat = selectedArmadaObj.value.is_crane ? 'crane' : 'kapal';
    return masters.jenis_asuransi.filter((j) => j.kategori_aset === targetCat);
});

function resetPolisForm() {
    Object.assign(polisForm, {
        armada_id: '',
        parent_id: null,
        status_polis: 'aktif',
        jenis_asuransi_id: '',
        perusahaan_asuransi_id: '',
        agen_asuransi_id: '',
        no_polis: '',
        nilai_pertanggungan: 0,
        nilai_premi: 0,
        berlaku_on: '',
        berlaku_off: '',
        share_sejenis: false,
        shared_armada_ids: [],
        keterangan: '',
    });
    clearPendingPolisFile();
    sharedCraneSearch.value = '';
    sharedCraneOpen.value = false;
}

const pendingPolisPreviewUrl = ref('');
const pendingPolisIsPdf = ref(false);
const polisScanLoading = ref(false);
const polisScanProgress = ref(0);
const polisScanStatus = ref('');
const polisScanMessage = ref('');
const polisScanError = ref('');
const polisScanRawText = ref('');

function clearPendingPolisFile() {
    if (pendingPolisPreviewUrl.value) {
        URL.revokeObjectURL(pendingPolisPreviewUrl.value);
        pendingPolisPreviewUrl.value = '';
    }
    pendingPolisFile.value = null;
    pendingPolisIsPdf.value = false;
    polisScanLoading.value = false;
    polisScanProgress.value = 0;
    polisScanStatus.value = '';
    polisScanMessage.value = '';
    polisScanError.value = '';
    polisScanRawText.value = '';
}

function closePolisModal() {
    clearPendingPolisFile();
    showPolisModal.value = false;
}

async function onScanPolisFile(event) {
    const file = event.target?.files?.[0];
    if (!file) return;
    if (event.target) event.target.value = '';

    clearPendingPolisFile();
    pendingPolisFile.value = file;
    pendingPolisIsPdf.value = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    pendingPolisPreviewUrl.value = URL.createObjectURL(file);

    polisScanLoading.value = true;
    polisScanProgress.value = 5;
    polisScanStatus.value = 'Menyiapkan pemindaian polis...';
    polisScanError.value = '';
    polisScanMessage.value = '';

    try {
        const res = await scanInsuranceFile(
            file,
            {
                armadaList: armada.value,
                jenisAsuransiList: masters.jenis_asuransi,
                perusahaanList: masters.perusahaan_asuransi,
            },
            (pct, status) => {
                polisScanProgress.value = pct;
                if (status) polisScanStatus.value = status;
            }
        );

        polisScanRawText.value = res.raw_text || '';
        const filled = [];

        if (res.no_polis) {
            polisForm.no_polis = res.no_polis;
            filled.push('No Polis');
        }
        if (res.perusahaan_asuransi_id) {
            polisForm.perusahaan_asuransi_id = res.perusahaan_asuransi_id;
            filled.push('Perusahaan Asuransi');
        }
        if (res.armada_id && polisModalMode.value !== 'renew') {
            polisForm.armada_id = res.armada_id;
            filled.push('Aset');
        }
        if (res.jenis_asuransi_id && polisModalMode.value !== 'renew') {
            polisForm.jenis_asuransi_id = res.jenis_asuransi_id;
            filled.push('Coverage');
        }
        if (Array.isArray(res.shared_armada_ids) && res.shared_armada_ids.length && polisModalMode.value !== 'renew') {
            polisForm.shared_armada_ids = res.shared_armada_ids.filter((id) => id !== polisForm.armada_id && !takenCoverageMap.value[id]);
            if (polisForm.shared_armada_ids.length) {
                filled.push(`Polis Bareng (${polisForm.shared_armada_ids.length} unit)`);
            }
        }
        if (res.berlaku_on) {
            polisForm.berlaku_on = res.berlaku_on;
            filled.push('Masa Berlaku On');
        }
        if (res.berlaku_off) {
            polisForm.berlaku_off = res.berlaku_off;
            filled.push('Masa Berlaku Off');
        }
        if (res.nilai_pertanggungan > 0) {
            polisForm.nilai_pertanggungan = res.nilai_pertanggungan;
            filled.push('Nilai (Rp)');
        }

        polisScanMessage.value = filled.length
            ? `Terbaca otomatis: ${filled.join(', ')}. Silakan periksa & lengkapi sisa field sambil melihat preview.`
            : 'File terlampir di preview. Silakan isi data polis secara manual sambil melihat preview di sebelah kiri.';
    } catch (e) {
        polisScanError.value = e.message || 'Gagal memindai file polis.';
    } finally {
        polisScanLoading.value = false;
    }
}

function openCreatePolis(armadaId = '') {
    resetPolisForm();
    polisModalMode.value = 'create';
    editingPolisId.value = null;
    if (armadaId) {
        polisForm.armada_id = armadaId;
        const unit = armada.value.find((a) => a.id === armadaId);
        if (unit?.is_crane && unit?.no_lambung_sejenis) polisForm.share_sejenis = true;
    }
    showPolisModal.value = true;
}

function openEditPolis(p) {
    resetPolisForm();
    polisModalMode.value = 'edit';
    editingPolisId.value = p.id;
    Object.assign(polisForm, {
        armada_id: p.armada_id,
        parent_id: p.parent_id || null,
        status_polis: p.status_polis || 'aktif',
        jenis_asuransi_id: p.jenis_asuransi_id,
        perusahaan_asuransi_id: p.perusahaan_asuransi_id || '',
        agen_asuransi_id: p.agen_asuransi_id || '',
        no_polis: p.no_polis || '',
        nilai_pertanggungan: Number(p.nilai_pertanggungan || 0),
        nilai_premi: Number(p.nilai_premi || 0),
        berlaku_on: p.berlaku_on || '',
        berlaku_off: p.berlaku_off || '',
        share_sejenis: Boolean(p.share_sejenis),
        shared_armada_ids: Array.isArray(p.shared_armada_ids) ? [...p.shared_armada_ids] : [],
        keterangan: p.keterangan || '',
    });
    showPolisModal.value = true;
}

function openRenewPolis(p) {
    resetPolisForm();
    polisModalMode.value = 'renew';
    editingPolisId.value = null;
    Object.assign(polisForm, {
        armada_id: p.armada_id,
        parent_id: p.id,
        status_polis: 'aktif',
        jenis_asuransi_id: p.jenis_asuransi_id,
        perusahaan_asuransi_id: p.perusahaan_asuransi_id || '',
        agen_asuransi_id: p.agen_asuransi_id || '',
        nilai_pertanggungan: Number(p.nilai_pertanggungan || 0),
        nilai_premi: Number(p.nilai_premi || 0),
        share_sejenis: Boolean(p.share_sejenis),
        shared_armada_ids: Array.isArray(p.shared_armada_ids) ? [...p.shared_armada_ids] : [],
    });
    showPolisModal.value = true;
}

async function submitPolis() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const isEdit = polisModalMode.value === 'edit' && editingPolisId.value;
        const url = isEdit ? `/api/asuransi/polis/${editingPolisId.value}` : '/api/asuransi/polis';
        const method = isEdit ? 'PUT' : 'POST';
        const payload = {
            ...polisForm,
            perusahaan_asuransi_id: polisForm.perusahaan_asuransi_id || null,
            agen_asuransi_id: polisForm.agen_asuransi_id || null,
        };
        const res = await apiRequest(url, { method, body: JSON.stringify(payload) });
        const savedId = isEdit ? editingPolisId.value : res.polis?.id;
        if (pendingPolisFile.value && savedId) {
            const fd = new FormData();
            fd.append('file', pendingPolisFile.value);
            await apiRequest(`/api/asuransi/polis/${savedId}/upload`, { method: 'POST', body: fd });
        }
        notice.value = res.message;
        showPolisModal.value = false;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function deletePolis(p) {
    if (!window.confirm(`Hapus polis ${p.jenis_asuransi?.kode} untuk ${p.aset_label}?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/asuransi/polis/${p.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function uploadPolisFile(polisId, event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('file', file);
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/asuransi/polis/${polisId}/upload`, { method: 'POST', body: fd });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

// Klaim modal state
const showKlaimModal = ref(false);
const editingKlaimId = ref(null);
const klaimForm = reactive({
    armada_id: '',
    polis_asuransi_id: null,
    agen_asuransi_id: null,
    tanggal_kejadian: new Date().toISOString().slice(0, 10),
    no_laporan: '',
    deskripsi_kejadian: '',
    estimasi_klaim: 0,
    nilai_disetujui: 0,
    status_klaim: 'dilaporkan',
    keterangan: '',
});
const polisForKlaimArmada = computed(() =>
    polis.value.filter((p) => p.is_active_version && String(p.armada_id) === String(klaimForm.armada_id))
);

function openCreateKlaim() {
    editingKlaimId.value = null;
    Object.assign(klaimForm, {
        armada_id: '',
        polis_asuransi_id: null,
        agen_asuransi_id: null,
        tanggal_kejadian: new Date().toISOString().slice(0, 10),
        no_laporan: '',
        deskripsi_kejadian: '',
        estimasi_klaim: 0,
        nilai_disetujui: 0,
        status_klaim: 'dilaporkan',
        keterangan: '',
    });
    showKlaimModal.value = true;
}

function openEditKlaim(k) {
    editingKlaimId.value = k.id;
    Object.assign(klaimForm, {
        armada_id: k.armada_id,
        polis_asuransi_id: k.polis_asuransi_id || null,
        agen_asuransi_id: k.agen_asuransi_id || null,
        tanggal_kejadian: k.tanggal_kejadian,
        no_laporan: k.no_laporan || '',
        deskripsi_kejadian: k.deskripsi_kejadian,
        estimasi_klaim: Number(k.estimasi_klaim || 0),
        nilai_disetujui: Number(k.nilai_disetujui || 0),
        status_klaim: k.status_klaim,
        keterangan: k.keterangan || '',
    });
    showKlaimModal.value = true;
}

async function submitKlaim() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingKlaimId.value ? `/api/asuransi/klaim/${editingKlaimId.value}` : '/api/asuransi/klaim';
        const method = editingKlaimId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(klaimForm) });
        notice.value = res.message;
        showKlaimModal.value = false;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function quickUpdateKlaimStatus(k, nextStatus) {
    if (!k || k.status_klaim === nextStatus) return;
    const prev = k.status_klaim;
    k.status_klaim = nextStatus;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/asuransi/klaim/${k.id}/status`, {
            method: 'PATCH',
            body: JSON.stringify({ status_klaim: nextStatus }),
        });
        notice.value = res.message;
        await load();
    } catch (e) {
        k.status_klaim = prev;
        errorMsg.value = e.message || 'Gagal memperbarui status klaim.';
    }
}

async function deleteKlaim(k) {
    if (!window.confirm('Hapus catatan klaim asuransi ini?')) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/asuransi/klaim/${k.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

// Master Perusahaan & Agen CRUD (Terpadu)
const perusahaanFormRef = ref(null);
const editingPerusahaanId = ref(null);
const perusahaanForm = reactive({ nama: '', agen: '', pic_nama: '', kontak: '' });
function editPerusahaan(p) {
    editingPerusahaanId.value = p.id;
    Object.assign(perusahaanForm, { nama: p.nama, agen: p.agen || '', pic_nama: p.pic_nama || '', kontak: p.kontak || '' });
    nextTick(() => {
        perusahaanFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
}
function resetPerusahaanForm() {
    editingPerusahaanId.value = null;
    Object.assign(perusahaanForm, { nama: '', agen: '', pic_nama: '', kontak: '' });
}
async function savePerusahaan() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingPerusahaanId.value ? `/api/asuransi/perusahaan/${editingPerusahaanId.value}` : '/api/asuransi/perusahaan';
        const method = editingPerusahaanId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(perusahaanForm) });
        notice.value = res.message;
        resetPerusahaanForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}
async function deletePerusahaan(p) {
    if (!window.confirm(`Hapus perusahaan "${p.nama}"?`)) return;
    try {
        const res = await apiRequest(`/api/asuransi/perusahaan/${p.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

const editingAgenId = ref(null);
const agenForm = reactive({ nama: '', pic_nama: '', kontak: '' });
function editAgen(ag) {
    editingAgenId.value = ag.id;
    Object.assign(agenForm, { nama: ag.nama, pic_nama: ag.pic_nama || '', kontak: ag.kontak || '' });
    nextTick(() => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}
function resetAgenForm() {
    editingAgenId.value = null;
    Object.assign(agenForm, { nama: '', pic_nama: '', kontak: '' });
}
async function saveAgen() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingAgenId.value ? `/api/asuransi/agen/${editingAgenId.value}` : '/api/asuransi/agen';
        const method = editingAgenId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(agenForm) });
        notice.value = res.message;
        resetAgenForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}
async function deleteAgen(ag) {
    if (!window.confirm(`Hapus agen "${ag.nama}"?`)) return;
    try {
        const res = await apiRequest(`/api/asuransi/agen/${ag.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

const cancelPolisTarget = ref(null);
const cancelPolisSaving = ref(false);
const cancelPolisForm = reactive({ cancelled_at: '', alasan_batal: '' });

function localTodayStr() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

function openCancelPolis(p) {
    cancelPolisTarget.value = p;
    cancelPolisForm.cancelled_at = localTodayStr();
    cancelPolisForm.alasan_batal = '';
}

async function submitCancelPolis() {
    if (!cancelPolisTarget.value) return;
    cancelPolisSaving.value = true;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/asuransi/polis/${cancelPolisTarget.value.id}/cancel`, {
            method: 'POST',
            body: JSON.stringify(cancelPolisForm),
        });
        notice.value = res.message;
        cancelPolisTarget.value = null;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal membatalkan polis.';
    } finally {
        cancelPolisSaving.value = false;
    }
}

function statusBadgeClass(st) {
    if (st === 'aktif') return 'bg-emerald-100 text-emerald-700';
    if (st === 'segera_expired') return 'bg-amber-100 text-amber-700';
    if (st === 'belum_lengkap') return 'bg-sky-100 text-sky-700';
    if (st === 'expired') return 'bg-rose-100 text-rose-700';
    if (st === 'dibatalkan') return 'bg-rose-100 text-rose-800 border border-rose-200';
    if (st === 'not_covered') return 'bg-slate-200 text-slate-700';
    return 'bg-slate-100 text-slate-600';
}

function klaimLabel(st) {
    return {
        dilaporkan: 'Dilaporkan',
        survei_adjuster: 'Reduksi',
        menunggu_kelengkapan: 'Menunggu Kelengkapan Data',
        proses_pencairan: 'Proses Pencairan',
        cair: 'Cair / Selesai',
        ditolak: 'Ditolak',
    }[st] || st;
}

function klaimBadgeClass(st) {
    if (st === 'cair') return 'bg-emerald-100 text-emerald-700';
    if (st === 'ditolak') return 'bg-rose-100 text-rose-700';
    if (st === 'proses_pencairan') return 'bg-sky-100 text-sky-700';
    if (st === 'menunggu_kelengkapan') return 'bg-orange-100 text-orange-800';
    if (st === 'survei_adjuster') return 'bg-indigo-100 text-indigo-700';
    return 'bg-amber-100 text-amber-700';
}

function formatRupiah(val) {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
}

function formatRupiahShort(val) {
    const n = Number(val || 0);
    if (n >= 1_000_000_000) return `Rp ${(n / 1_000_000_000).toFixed(2)} M`;
    if (n >= 1_000_000) return `Rp ${(n / 1_000_000).toFixed(1)} Jt`;
    return formatRupiah(n);
}

async function load() {
    const res = await apiRequest(`/api/asuransi?days=${daysWindow.value}`);
    polis.value = res.polis || [];
    alerts.value = res.alerts || [];
    uninsuredGaps.value = res.uninsured_gaps || [];
    excludedArmada.value = res.excluded_armada || [];
    klaimList.value = res.klaim || [];
    armada.value = res.armada || [];
    Object.assign(summary, res.summary || {});
    Object.assign(masters, res.masters || {});
}

const showExcludedModal = ref(false);
const excludedDraftIds = ref([]);
const excludedModalSearch = ref('');
const excludedModalKategori = ref('');
const excludedModalFilter = ref('all');
const savingExcluded = ref(false);

const isExcludedSelected = (id) => excludedDraftIds.value.includes(Number(id));

const selectedExcludedUnits = computed(() =>
    armada.value.filter((u) => excludedDraftIds.value.includes(Number(u.id)))
);

const filteredModalArmada = computed(() => {
    const q = excludedModalSearch.value.trim().toLowerCase();
    return armada.value.filter((u) => {
        if (excludedModalKategori.value === 'crane' && !u.is_crane) return false;
        if (excludedModalKategori.value === 'kapal' && u.is_crane) return false;
        const isSelected = isExcludedSelected(u.id);
        if (excludedModalFilter.value === 'selected' && !isSelected) return false;
        if (excludedModalFilter.value === 'unselected' && isSelected) return false;
        if (q) {
            const hay = [u.kode, u.nama, u.merk, u.tipe_unit, u.serial_number, u.lokasi]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

function openExcludedModal() {
    excludedDraftIds.value = excludedArmada.value.map((u) => Number(u.armada_id));
    excludedModalSearch.value = '';
    excludedModalKategori.value = '';
    excludedModalFilter.value = 'all';
    showExcludedModal.value = true;
}

function toggleExcludedDraft(id) {
    const numId = Number(id);
    const idx = excludedDraftIds.value.indexOf(numId);
    if (idx === -1) excludedDraftIds.value.push(numId);
    else excludedDraftIds.value.splice(idx, 1);
}

function selectAllFilteredExcluded() {
    const merged = new Set([...excludedDraftIds.value, ...filteredModalArmada.value.map((u) => Number(u.id))]);
    excludedDraftIds.value = Array.from(merged);
}

function unselectAllFilteredExcluded() {
    const visibleIds = new Set(filteredModalArmada.value.map((u) => Number(u.id)));
    excludedDraftIds.value = excludedDraftIds.value.filter((id) => !visibleIds.has(id));
}

async function saveExcludedArmada() {
    notice.value = '';
    errorMsg.value = '';
    savingExcluded.value = true;
    try {
        const res = await apiRequest('/api/asuransi/armada/perlu-asuransi-bulk', {
            method: 'POST',
            body: JSON.stringify({ excluded_armada_ids: excludedDraftIds.value }),
        });
        notice.value = res.message;
        showExcludedModal.value = false;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menyimpan pengaturan unit tidak perlu asuransi.';
    } finally {
        savingExcluded.value = false;
    }
}

onMounted(() => {
    load();
    document.addEventListener('click', onDocumentClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
});
</script>
