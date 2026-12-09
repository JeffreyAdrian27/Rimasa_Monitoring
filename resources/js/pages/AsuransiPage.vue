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
                <div class="min-w-[190px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Aset (Kapal / Crane)</label>
                    <SearchableSelect v-model="filterArmadaId" :options="armadaOptions" placeholder="Semua Aset" :empty-value="0" compact />
                </div>
                <div class="min-w-[120px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Kategori</label>
                    <select v-model="filterKategori" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua</option>
                        <option value="crane">Crane</option>
                        <option value="kapal">Kapal</option>
                    </select>
                </div>
                <div class="min-w-[130px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Coverage</label>
                    <select v-model="filterJenisId" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option :value="0">Semua</option>
                        <option v-for="j in masters.jenis_asuransi" :key="j.id" :value="j.id">{{ j.kode }} — {{ j.nama }}</option>
                    </select>
                </div>
                <div class="min-w-[140px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Status</label>
                    <select v-model="filterStatus" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="segera_expired">Segera Expired</option>
                        <option value="expired">Expired</option>
                        <option value="superseded">Arsip Perpanjangan</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari Unit / No. Sejenis (mis. K21) / No Polis / Agen</label>
                    <input v-model="filterSearch" type="text" placeholder="Ketik kode unit, K21, no polis, atau broker..." class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs" />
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
                                v-for="p in filteredPolis"
                                :key="p.id"
                                class="hover:bg-slate-50"
                                :class="!p.is_active_version ? 'opacity-60 bg-slate-50/70' : ''"
                            >
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="statusBadgeClass(p.status_berlaku)">
                                        {{ p.status_label }}
                                    </span>
                                    <div v-if="p.is_short_term && p.is_active_version" class="mt-1">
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
                                            v-if="p.is_active_version && authStore.can('master_asuransi', 'create')"
                                            @click="openRenewPolis(p)"
                                            title="Perpanjang Polis (arsipkan versi lama)"
                                            class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 cursor-pointer"
                                        >
                                            <GitBranchPlus class="w-4 h-4" />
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
            </div>
        </div>

        <!-- SECTION 2: PERINGATAN & GAP ASURANSI -->
        <div v-if="activeSection === 'peringatan'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="min-w-[230px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Aset (Kapal / Crane)</label>
                    <SearchableSelect v-model="peringatanArmadaId" :options="armadaOptions" placeholder="Semua Aset" :empty-value="0" compact />
                </div>
                <div class="min-w-[140px]">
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
                    <span class="text-xs font-semibold text-amber-700 tabular-nums">{{ filteredAlerts.length }} polis</span>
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
                            <tr v-for="a in filteredAlerts" :key="a.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase" :class="statusBadgeClass(a.status_berlaku)">
                                        {{ a.warning_bucket || a.status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900 whitespace-nowrap">{{ a.aset_label }}</td>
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
            </div>

            <!-- Uninsured Gap Detection -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Uninsured Gap Detection — Armada Belum Lengkap Asuransi</h3>
                        <p class="text-xs text-slate-500">Membandingkan seluruh aset aktif di Master Armada dengan polis aktif hari ini (termasuk unit sejenis yang dinaungi).</p>
                    </div>
                    <span class="text-xs font-semibold text-rose-700 tabular-nums">{{ filteredUninsuredGaps.length }} unit perlu perhatian</span>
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
                            <tr v-for="g in filteredUninsuredGaps" :key="g.armada_id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold" :class="g.is_crane ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800'">
                                        {{ g.tipe_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-semibold text-slate-900">{{ g.kode }} — {{ g.nama }}</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ g.is_crane ? `SN: ${g.serial_number}` : `Lokasi: ${g.lokasi}` }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div v-if="g.active_coverages.length" class="flex flex-wrap gap-1">
                                        <span v-for="c in g.active_coverages" :key="c" class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold">{{ c }}</span>
                                    </div>
                                    <span v-else class="text-rose-600 font-semibold">Belum Ada Sama Sekali</span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-for="m in g.missing_coverages" :key="m" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">{{ m }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button
                                        v-if="authStore.can('master_asuransi', 'create')"
                                        @click="openCreatePolis(g.armada_id)"
                                        class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-[11px] font-semibold cursor-pointer"
                                    >
                                        + Input Polis
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!filteredUninsuredGaps.length">
                                <td colspan="5" class="px-4 py-8 text-center text-xs text-emerald-700 font-medium">
                                    Seluruh unit sesuai filter sudah terproteksi asuransi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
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
                            <tr v-for="k in klaimList" :key="k.id" class="hover:bg-slate-50">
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
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="klaimBadgeClass(k.status_klaim)">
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
            </div>
        </div>

        <!-- SECTION 4: MASTER PERUSAHAAN ASURANSI & AGEN / BROKER (TERPADU) -->
        <div v-if="activeSection === 'master'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Master Perusahaan Asuransi & Agen / Broker</h3>
                <form v-if="authStore.can('master_asuransi', 'create')" @submit.prevent="savePerusahaan" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-end text-xs">
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">Perusahaan Asuransi</label>
                        <input v-model="perusahaanForm.nama" required placeholder="mis. Aswata, MSIG" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">Agen / Broker</label>
                        <input v-model="perusahaanForm.agen" placeholder="mis. KBRU" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">PIC</label>
                        <input v-model="perusahaanForm.pic_nama" placeholder="Nama PIC" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">Kontak (HP / Email)</label>
                        <input v-model="perusahaanForm.kontak" placeholder="08xx / email" class="w-full px-2.5 h-[36px] rounded-lg border border-slate-300" />
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 px-3.5 h-[36px] rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-semibold cursor-pointer">
                            {{ editingPerusahaanId ? 'Simpan' : '+ Tambah' }}
                        </button>
                        <button v-if="editingPerusahaanId" type="button" @click="resetPerusahaanForm" class="px-3 h-[36px] rounded-lg border border-slate-300 text-slate-600 font-semibold cursor-pointer">
                            Batal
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
                            <tr v-for="p in filteredPerusahaan" :key="p.id" class="hover:bg-slate-50">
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
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT / PERPANJANG POLIS -->
        <div v-if="showPolisModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-xl max-w-2xl w-full p-6 shadow-2xl space-y-4 my-8">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">
                        {{ polisModalMode === 'edit' ? 'Edit Polis Asuransi' : polisModalMode === 'renew' ? 'Perpanjang Polis Asuransi' : 'Tambah Polis Asuransi' }}
                    </h3>
                    <p v-if="polisModalMode === 'renew'" class="text-xs text-emerald-700 mt-0.5">
                        Polis lama otomatis tersimpan sebagai Arsip Perpanjangan untuk perbandingan premi & pertanggungan tahunan.
                    </p>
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
                                <input
                                    v-model="sharedCraneSearch"
                                    type="text"
                                    @focus="sharedCraneOpen = true"
                                    placeholder="Klik atau ketik kode / merk crane untuk menambahkan..."
                                    class="w-full px-3 h-[34px] rounded-lg border border-slate-300 bg-white text-xs"
                                />
                                <div
                                    v-if="sharedCraneOpen"
                                    class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-lg max-h-48 overflow-y-auto divide-y divide-slate-100"
                                >
                                    <div v-if="filteredOtherCraneUnits.length" class="px-2.5 py-1.5 bg-slate-50 flex items-center justify-between text-[11px]">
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
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Softcopy Polis (PDF / JPG / PNG, opsional)</label>
                            <div class="flex flex-wrap items-center gap-2.5 p-2.5 rounded-lg border border-dashed border-slate-300 bg-slate-50/70">
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer shrink-0">
                                    <Upload class="w-3.5 h-3.5" />
                                    <span>{{ pendingPolisFile ? 'Ganti File' : 'Pilih File PDF / Foto' }}</span>
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="hidden"
                                        @change="(e) => (pendingPolisFile = e.target.files?.[0] || null)"
                                    />
                                </label>
                                <span v-if="pendingPolisFile" class="text-xs text-slate-700 font-medium truncate flex-1">
                                    {{ pendingPolisFile.name }}
                                </span>
                                <span v-else class="text-xs text-slate-400">Belum ada file dipilih (maks. 5 MB)</span>
                                <button
                                    v-if="pendingPolisFile"
                                    type="button"
                                    @click="pendingPolisFile = null"
                                    class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer shrink-0"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan</label>
                        <input v-model="polisForm.keterangan" placeholder="Catatan tambahan..." class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="showPolisModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="!polisForm.armada_id || !polisForm.jenis_asuransi_id" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white font-semibold cursor-pointer">
                            Simpan Polis
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL CATAT / EDIT KLAIM -->
        <div v-if="showKlaimModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-xl max-w-xl w-full p-6 shadow-2xl space-y-4 my-8">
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
                            <option value="survei_adjuster">Survei Adjuster</option>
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

        <!-- MODAL PREVIEW SOFTCOPY POLIS (VIEW-ONLY VIA BLOB) -->
        <div v-if="previewPolis" class="fixed inset-0 z-50 bg-slate-950/75 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-4xl w-full h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ previewPolis.aset_label }} · {{ previewPolis.jenis_asuransi?.kode }}</div>
                        <div class="text-xs text-slate-500">{{ previewPolis.no_polis || '-' }}</div>
                    </div>
                    <button type="button" @click="closePreviewPolis" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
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
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Download, Eye, GitBranchPlus, Pencil, Plus, Trash2, Upload } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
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

const filteredAlerts = computed(() =>
    alerts.value.filter((a) => {
        if (peringatanArmadaId.value && a.armada_id !== peringatanArmadaId.value) return false;
        if (peringatanKategori.value === 'crane' && !a.is_crane) return false;
        if (peringatanKategori.value === 'kapal' && a.is_crane) return false;
        return true;
    })
);

const filteredUninsuredGaps = computed(() =>
    uninsuredGaps.value.filter((g) => {
        if (peringatanArmadaId.value && g.armada_id !== peringatanArmadaId.value) return false;
        if (peringatanKategori.value === 'crane' && !g.is_crane) return false;
        if (peringatanKategori.value === 'kapal' && g.is_crane) return false;
        return true;
    })
);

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
    pendingPolisFile.value = null;
    sharedCraneSearch.value = '';
    sharedCraneOpen.value = false;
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
const editingPerusahaanId = ref(null);
const perusahaanForm = reactive({ nama: '', agen: '', pic_nama: '', kontak: '' });
function editPerusahaan(p) {
    editingPerusahaanId.value = p.id;
    Object.assign(perusahaanForm, { nama: p.nama, agen: p.agen || '', pic_nama: p.pic_nama || '', kontak: p.kontak || '' });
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

function statusBadgeClass(st) {
    if (st === 'aktif') return 'bg-emerald-100 text-emerald-700';
    if (st === 'segera_expired') return 'bg-amber-100 text-amber-700';
    if (st === 'expired') return 'bg-rose-100 text-rose-700';
    if (st === 'not_covered') return 'bg-slate-200 text-slate-700';
    return 'bg-slate-100 text-slate-600';
}

function klaimLabel(st) {
    return {
        dilaporkan: 'Dilaporkan',
        survei_adjuster: 'Survei Adjuster',
        proses_pencairan: 'Proses Pencairan',
        cair: 'Cair / Selesai',
        ditolak: 'Ditolak',
    }[st] || st;
}

function klaimBadgeClass(st) {
    if (st === 'cair') return 'bg-emerald-100 text-emerald-700';
    if (st === 'ditolak') return 'bg-rose-100 text-rose-700';
    if (st === 'proses_pencairan') return 'bg-sky-100 text-sky-700';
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
    klaimList.value = res.klaim || [];
    armada.value = res.armada || [];
    Object.assign(summary, res.summary || {});
    Object.assign(masters, res.masters || {});
}

onMounted(() => {
    load();
    document.addEventListener('click', onDocumentClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
});
</script>
