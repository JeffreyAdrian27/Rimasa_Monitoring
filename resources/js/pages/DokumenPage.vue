<template>
    <div class="space-y-5">
        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ errorMsg }}
        </div>

        <!-- KPI TRAFFIC LIGHT SUMMARY -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <button
                type="button"
                @click="goToSection('list', 'valid')"
                class="bg-white border border-slate-200 hover:border-emerald-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-emerald-700">Valid / Permanen</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ summary.valid }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">&gt; 30 hari / seumur hidup</div>
            </button>
            <button
                type="button"
                @click="goToSection('alerts')"
                class="bg-white border border-slate-200 hover:border-amber-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-amber-700">Segera Expired</div>
                <div class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ summary.expiring_soon }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">≤ 30 hari (1 bulan) / endorse</div>
            </button>
            <button
                type="button"
                @click="goToSection('list', 'expired')"
                class="bg-white border border-slate-200 hover:border-rose-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-rose-700">Expired</div>
                <div class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ summary.expired }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Perlu perpanjangan</div>
            </button>
            <button
                type="button"
                @click="goToSection('checklist')"
                class="bg-white border border-slate-200 hover:border-slate-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-slate-600">Wajib Belum Ada</div>
                <div class="text-2xl font-bold text-slate-700 mt-1 tabular-nums">{{ summary.missing_wajib }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Checklist standar kapal</div>
            </button>
            <button
                type="button"
                @click="goToSection('alerts')"
                class="bg-white border border-slate-200 hover:border-sky-400 rounded-xl p-3.5 text-left cursor-pointer transition-colors"
            >
                <div class="text-[11px] font-semibold uppercase text-sky-700">Dalam Proses</div>
                <div class="text-2xl font-bold text-sky-700 mt-1 tabular-nums">{{ summary.in_progress_po }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">On Process / Survey</div>
            </button>
        </div>

        <!-- ACTION TOOLBAR -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ currentTabMeta.label }}</h2>
                <p class="text-xs text-slate-500">{{ currentTabMeta.desc }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="authStore.can('master_dokumen', 'edit')"
                    type="button"
                    :disabled="compressingFiles"
                    @click="compressAllUploadedFiles"
                    title="Kompres semua file PDF & gambar yang sudah tersimpan di database agar hemat penyimpanan"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 disabled:opacity-50 text-amber-800 text-xs font-semibold cursor-pointer"
                >
                    {{ compressingFiles ? 'Mengompres...' : 'Kompres File' }}
                </button>
                <a
                    :href="exportCsvUrl"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold"
                >
                    <Download class="w-3.5 h-3.5" />
                    Export Excel (CSV)
                </a>
                <button
                    v-if="authStore.can('master_dokumen', 'create')"
                    type="button"
                    @click="openCreateModal()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer"
                >
                    Tambah Dokumen
                </button>
            </div>
        </div>

        <!-- TAB 1: DAFTAR DOKUMEN & VERSIONING -->
        <div v-if="activeTab === 'list'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="min-w-[190px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Kapal / Armada</label>
                    <SearchableSelect v-model="filterArmadaId" :options="armadaOptions" placeholder="Semua Kapal" :empty-value="0" compact />
                </div>
                <div class="min-w-[155px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Status Berlaku</label>
                    <select v-model="filterStatus" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua Status</option>
                        <option value="valid">Hijau — Valid / Permanen</option>
                        <option value="expiring_30">Oranye — ≤ 30 Hari (1 Bulan)</option>
                        <option value="expired">Merah — Expired</option>
                        <option value="missing">Abu-abu — Belum Lengkap</option>
                        <option value="superseded">Arsip — Versi Lama</option>
                    </select>
                </div>
                <div class="min-w-[130px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Kategori</label>
                    <select v-model="filterWajib" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua</option>
                        <option value="wajib">Wajib</option>
                        <option value="tidak_wajib">Tidak Wajib</option>
                    </select>
                </div>
                <div class="min-w-[155px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Status</label>
                    <select v-model="filterProses" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="">Semua Status</option>
                        <option value="on_process">On Process</option>
                        <option value="survey">Survey</option>
                        <option value="issued">Issued</option>
                        <option value="expired">Expired</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari Sertifikat / No Dok / Penerbit / No PO</label>
                    <input v-model="filterSearch" type="text" placeholder="Ketik kata kunci..." class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs" />
                </div>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer h-[34px]">
                    <input v-model="showHistory" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                    Tampilkan Arsip Versi Lama
                </label>
            </div>

            <!-- ACCORDION DAFTAR DOKUMEN PER KAPAL (WAJIB & TIDAK WAJIB) -->
            <div class="space-y-3">
                <div
                    v-for="group in groupedDokumenByVessel"
                    :key="group.armada_id"
                    class="bg-white border border-slate-200 rounded-xl overflow-hidden"
                >
                    <div
                        @click="toggleListVesselExpand(group.armada_id)"
                        class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 hover:bg-slate-100/70 transition-colors cursor-pointer"
                        :class="isListVesselExpanded(group.armada_id) ? 'border-b border-slate-200' : ''"
                    >
                        <div class="flex items-center gap-3">
                            <span class="p-1 rounded-lg text-slate-600">
                                <ChevronDown class="w-4 h-4 transition-transform" :class="isListVesselExpanded(group.armada_id) ? 'rotate-180' : ''" />
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-slate-900">{{ group.nama }}</span>
                                    <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-semibold uppercase">
                                        {{ kategoriLabel(group.kategori_dokumen) }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-3">
                                    <span>Total Dokumen: <strong class="text-slate-800">{{ group.docs.length }}</strong></span>
                                    <span class="text-sky-700 font-medium">Wajib: {{ group.wajibCount }}</span>
                                    <span class="text-slate-600 font-medium">Tidak Wajib: {{ group.tidakWajibCount }}</span>
                                    <span class="text-emerald-700 font-medium">Valid: {{ group.validCount }}</span>
                                    <span class="text-amber-700 font-medium">Segera Exp: {{ group.expiringCount }}</span>
                                    <span class="text-rose-700 font-medium">Expired: {{ group.expiredCount }}</span>
                                </div>
                            </div>
                        </div>

                        <button
                            v-if="authStore.can('master_dokumen', 'create')"
                            type="button"
                            @click.stop="openCreateModal(group.armada_id)"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-[11px] font-semibold cursor-pointer"
                        >
                            Tambah Dokumen
                        </button>
                    </div>

                    <div v-if="isListVesselExpanded(group.armada_id)" class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50/80 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3.5 py-2.5">Status</th>
                                    <th class="px-3.5 py-2.5">Sertifikat & Penerbit</th>
                                    <th class="px-3.5 py-2.5">No Dokumen</th>
                                    <th class="px-3.5 py-2.5">Terbit / Expired / Endorse</th>
                                    <th class="px-3.5 py-2.5">No PO & Proses</th>
                                    <th class="px-3.5 py-2.5">Scan Privat</th>
                                    <th class="px-3.5 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="d in group.docs"
                                    :key="d.id"
                                    class="hover:bg-slate-50"
                                    :class="!d.is_active_version ? 'opacity-60 bg-slate-50/70' : ''"
                                >
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="statusBadgeClass(d.status_berlaku)">
                                            {{ d.status_label }}
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5 max-w-[280px]">
                                        <div class="font-medium text-slate-900 flex flex-wrap items-center gap-1">
                                            <span>{{ d.jenis_dokumen?.nama }}</span>
                                            <span
                                                class="px-1.5 py-0.5 text-[9px] font-semibold rounded"
                                                :class="d.is_wajib ? 'bg-sky-100 text-sky-700' : 'bg-slate-100 text-slate-600'"
                                            >
                                                {{ d.is_wajib ? 'Wajib' : 'Tidak Wajib' }}
                                            </span>
                                            <span v-if="d.ikut_dokumen_induk" class="px-1.5 py-0.5 text-[9px] font-semibold bg-indigo-100 text-indigo-700 rounded">Ikut Induk</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ d.penerbit || '-' }}</div>
                                    </td>
                                    <td class="px-3.5 py-2.5 font-mono text-[11px] text-slate-700 whitespace-nowrap">{{ d.no_dokumen || '-' }}</td>
                                    <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">
                                        <div class="text-slate-500">Terbit: <span class="text-slate-700">{{ d.berlaku_on || '-' }}</span></div>
                                        <div>
                                            Exp:
                                            <span v-if="d.is_permanen" class="font-semibold text-emerald-700">Permanen (-)</span>
                                            <span v-else class="font-semibold text-slate-900">{{ d.effective_berlaku_off || '-' }}</span>
                                        </div>
                                        <div v-if="d.tgl_endorse" class="text-[10px] text-sky-700 font-medium">
                                            Endorse: {{ formatTanggalId(d.tgl_endorse) }}
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <div v-if="d.no_po" class="font-mono font-semibold text-slate-800">{{ d.no_po }}</div>
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium" :class="prosesBadgeClass(d.status_proses)">
                                            {{ prosesLabel(d.status_proses) }}
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                v-if="d.has_file"
                                                type="button"
                                                @click="openPreviewModal(d)"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-semibold cursor-pointer transition-colors"
                                            >
                                                <Eye class="w-3 h-3" />
                                                Preview
                                            </button>
                                            <a
                                                v-if="d.has_file"
                                                :href="d.download_url"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-[11px] font-semibold transition-colors"
                                            >
                                                <Download class="w-3 h-3" />
                                                Unduh
                                            </a>
                                            <label
                                                v-if="authStore.can('master_dokumen', 'edit')"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-slate-100 hover:bg-sky-600 text-slate-700 hover:text-white border border-slate-300 hover:border-sky-600 text-[11px] font-semibold cursor-pointer transition-colors"
                                            >
                                                <Upload class="w-3 h-3" />
                                                Upload
                                                <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="hidden" @change="(e) => uploadFile(d.id, e)" />
                                            </label>
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                @click="openDocHistory(d)"
                                                title="Lihat Riwayat Perpanjangan"
                                                class="relative p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                            >
                                                <History class="w-4 h-4" />
                                                <span
                                                    v-if="docHistoryCount(d) > 1"
                                                    class="absolute -top-0.5 -right-0.5 min-w-[14px] h-[14px] px-0.5 rounded-full bg-indigo-600 text-white text-[9px] font-bold flex items-center justify-center leading-none"
                                                >
                                                    {{ docHistoryCount(d) }}
                                                </span>
                                            </button>
                                            <button
                                                v-if="d.is_active_version && authStore.can('master_dokumen', 'create')"
                                                @click="openRenewModal(d)"
                                                title="Perpanjang / Buat Versi Baru (arsipkan versi lama)"
                                                class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 cursor-pointer"
                                            >
                                                <GitBranchPlus class="w-4 h-4" />
                                            </button>
                                            <button
                                                v-if="authStore.can('master_dokumen', 'edit')"
                                                @click="openEditModal(d)"
                                                title="Edit Dokumen"
                                                class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                                            >
                                                <Pencil class="w-4 h-4" />
                                            </button>
                                            <button
                                                v-if="authStore.can('master_dokumen', 'delete')"
                                                @click="deleteDokumen(d)"
                                                title="Hapus Dokumen"
                                                class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                            >
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!group.docs.length">
                                    <td colspan="7" class="px-4 py-6 text-center text-xs text-slate-400">
                                        Belum ada dokumen tersimpan untuk kapal ini. Klik <strong>Tambah Dokumen</strong> di kanan atas.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div v-if="!groupedDokumenByVessel.length" class="bg-white border border-slate-200 rounded-xl px-4 py-8 text-center text-xs text-slate-400">
                    Tidak ada kapal atau dokumen yang sesuai dengan filter.
                </div>
            </div>
        </div>

        <!-- TAB 2: KELENGKAPAN WAJIB PER KAPAL & NEXT DOCKING -->
        <div v-if="activeTab === 'checklist'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3 flex-1">
                    <div class="w-full sm:w-auto sm:min-w-[210px]">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Kapal / Armada</label>
                        <SearchableSelect v-model="checklistArmadaFilter" :options="armadaOptions" placeholder="Semua Kapal" :empty-value="0" compact />
                    </div>
                    <div class="w-full sm:flex-1 sm:min-w-[180px] sm:max-w-xs">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari Sertifikat</label>
                        <input
                            v-model="checklistCertSearch"
                            type="text"
                            placeholder="Ketik nama sertifikat..."
                            class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                        />
                    </div>
                    <div class="w-full sm:w-auto sm:min-w-[165px]">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Next Docking</label>
                        <select v-model="checklistDockingFilter" class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white">
                            <option value="">Semua Jadwal</option>
                            <option value="this_month">Bulan Ini</option>
                            <option value="this_year">Tahun Ini</option>
                            <option value="custom_month">Pilih Bulan &amp; Tahun</option>
                            <option value="empty">Belum Diisi</option>
                        </select>
                    </div>
                    <div v-if="checklistDockingFilter === 'custom_month'" class="min-w-[155px]">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Bulan &amp; Tahun Docking</label>
                        <input
                            v-model="checklistDockingMonth"
                            type="month"
                            class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs bg-white"
                        />
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-xs text-slate-500 tabular-nums">
                        Menampilkan {{ filteredChecklistPerKapal.length }} / {{ checklistPerKapal.length }} kapal
                    </span>
                    <button
                        v-if="checklistArmadaFilter || checklistCertSearch.trim() || checklistDockingFilter"
                        type="button"
                        @click="checklistArmadaFilter = 0; checklistCertSearch = ''; checklistDockingFilter = ''"
                        class="px-2.5 h-[34px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        Reset
                    </button>
                    <button
                        v-if="authStore.can('master_dokumen', 'edit')"
                        type="button"
                        @click="openTemplateModal('tugboat')"
                        class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                    >
                        <SlidersHorizontal class="w-3.5 h-3.5" />
                        Atur Template Wajib
                    </button>
                </div>
            </div>

            <div v-if="!filteredChecklistPerKapal.length" class="bg-white border border-slate-200 rounded-xl px-4 py-8 text-center text-xs text-slate-400">
                Tidak ada kapal yang cocok dengan filter Next Docking / pencarian.
            </div>

            <div v-for="v in filteredChecklistPerKapal" :key="v.armada_id" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 border-b border-slate-200">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="toggleVesselExpand(v.armada_id)"
                            class="p-1 rounded-lg hover:bg-slate-200/70 text-slate-600 cursor-pointer"
                        >
                            <ChevronDown class="w-4 h-4 transition-transform" :class="expandedVessels[v.armada_id] ? 'rotate-180' : ''" />
                        </button>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-slate-900">{{ v.nama }}</span>
                                <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-semibold uppercase">{{ kategoriLabel(v.kategori_dokumen) }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-3">
                                <span>Kelengkapan Wajib: <strong class="text-slate-800">{{ v.terpenuhi }} / {{ v.total_wajib }}</strong></span>
                                <span class="text-emerald-700 font-medium">Valid: {{ v.valid }}</span>
                                <span class="text-amber-700 font-medium">Segera Exp: {{ v.expiring }}</span>
                                <span class="text-rose-700 font-medium">Expired: {{ v.expired }}</span>
                                <span class="text-slate-500 font-medium">Kosong: {{ v.missing }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Next Docking & Tipe Template Editor -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <select
                            v-if="authStore.can('master_dokumen', 'edit')"
                            :value="v.kategori_dokumen"
                            @change="(e) => updateVesselProfile(v.armada_id, e.target.value, v.next_docking)"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs"
                            title="Template Dokumen Wajib"
                        >
                            <option v-for="cat in templateCategories" :key="cat.key" :value="cat.key">
                                {{ cat.nama }} ({{ (templateMap[cat.key] || []).length }} wajib)
                            </option>
                        </select>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[11px] text-slate-500">Next Docking:</span>
                            <input
                                type="date"
                                :value="v.next_docking || ''"
                                :disabled="!authStore.can('master_dokumen', 'edit')"
                                @change="(e) => updateVesselProfile(v.armada_id, v.kategori_dokumen, e.target.value || null)"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs bg-white"
                            />
                        </div>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="h-1.5 bg-slate-100">
                    <div
                        class="h-full transition-all"
                        :class="v.expired > 0 ? 'bg-rose-500' : v.missing > 0 ? 'bg-amber-500' : 'bg-emerald-500'"
                        :style="{ width: v.total_wajib ? `${Math.round((v.terpenuhi / v.total_wajib) * 100)}%` : '0%' }"
                    />
                </div>

                <div v-if="expandedVessels[v.armada_id] || checklistCertSearch.trim()" class="divide-y divide-slate-100">
                    <div
                        v-for="(item, idx) in v.items"
                        :key="item.jenis_dokumen_id"
                        class="px-5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs hover:bg-slate-50"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-5 text-slate-400 tabular-nums">{{ idx + 1 }}.</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0" :class="statusBadgeClass(item.status_berlaku)">
                                {{ shortStatusLabel(item.status_berlaku) }}
                            </span>
                            <span class="font-medium text-slate-800 truncate">{{ item.jenis_dokumen_nama }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-[11px]">
                            <span v-if="item.no_dokumen" class="font-mono text-slate-500">{{ item.no_dokumen }}</span>
                            <span v-if="item.is_permanen" class="text-emerald-700 font-semibold">Permanen</span>
                            <span v-else-if="item.effective_berlaku_off" class="tabular-nums text-slate-700">Exp: {{ item.effective_berlaku_off }}</span>
                            <span v-if="item.no_po" class="font-mono px-1.5 py-0.5 rounded bg-sky-50 text-sky-700">{{ item.no_po }}</span>
                            <button
                                v-if="item.has_file"
                                type="button"
                                @click="openPreviewFromChecklist(v, item)"
                                class="text-emerald-700 font-semibold hover:underline cursor-pointer"
                            >
                                Preview
                            </button>
                            <button
                                v-if="!item.dokumen_id && authStore.can('master_dokumen', 'create')"
                                type="button"
                                @click="openCreateModal(v.armada_id, item.jenis_dokumen_id)"
                                class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-500 text-white font-semibold cursor-pointer"
                            >
                                Input
                            </button>
                            <button
                                v-else-if="item.dokumen_id && authStore.can('master_dokumen', 'edit')"
                                type="button"
                                @click="openEditById(item.dokumen_id)"
                                class="text-sky-600 font-semibold hover:underline cursor-pointer"
                            >
                                Edit
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: MATRIKS LINTAS KAPAL (AUTO DOK. LEGAL KAPAL) -->
        <div v-if="activeTab === 'matrix'" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Matriks Dokumen Legal Kapal (Auto-Generated)</h3>
                    <p class="text-xs text-slate-500">Rekap horizontal otomatis dari database seluruh kapal — klik sel untuk input atau edit sertifikat.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] w-full sm:w-auto">
                    <input
                        v-model="matrixCertSearch"
                        type="text"
                        placeholder="Cari nama sertifikat..."
                        class="w-full sm:w-52 px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                    />
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">Hijau: Valid / Permanen</span>
                    <span class="px-2 py-0.5 rounded bg-orange-100 text-orange-800 font-semibold">Oranye: ≤30 Hr (1 Bln)</span>
                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-semibold">Merah: Expired</span>
                    <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 font-semibold">Abu: Wajib Kosong</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-[11px] text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 sticky left-0 bg-slate-50 z-10 min-w-[160px] sm:min-w-[240px] border-r border-slate-200">Nama Sertifikat</th>
                            <th v-for="v in matrix.vessels" :key="v.id" class="px-2.5 py-2.5 text-center min-w-[115px] border-r border-slate-100">
                                <div class="font-bold text-slate-900">{{ v.nama }}</div>
                                <div v-if="v.next_docking" class="text-[9px] text-sky-700 font-medium">Dock: {{ v.next_docking }}</div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in filteredMatrixRows" :key="row.jenis_dokumen_id" class="hover:bg-slate-50/50">
                            <td class="px-3 py-2 font-medium text-slate-800 sticky left-0 bg-white z-10 border-r border-slate-200">
                                {{ row.nama }}
                            </td>
                            <td
                                v-for="v in matrix.vessels"
                                :key="v.id"
                                @click="onMatrixCellClick(v.id, row.jenis_dokumen_id, row.cells[v.id])"
                                class="px-2 py-1.5 text-center border-r border-slate-100 cursor-pointer transition-opacity hover:opacity-80"
                                :class="matrixCellClass(row.cells[v.id]?.status)"
                                :title="row.cells[v.id]?.no_dokumen || 'Klik untuk input'"
                            >
                                <template v-if="row.cells[v.id]?.status === 'na'">
                                    <span class="text-slate-300">—</span>
                                </template>
                                <template v-else-if="row.cells[v.id]?.status === 'missing'">
                                    <span class="font-semibold">Kosong</span>
                                </template>
                                <template v-else-if="row.cells[v.id]?.is_permanen">
                                    <span class="font-bold">PERMANEN</span>
                                </template>
                                <template v-else>
                                    <div class="font-semibold tabular-nums">{{ row.cells[v.id]?.berlaku_off || '-' }}</div>
                                    <div v-if="row.cells[v.id]?.no_po" class="text-[9px] font-mono opacity-80">{{ row.cells[v.id]?.no_po }}</div>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 4: PERINGATAN DINI & TRACKING PO -->
        <div v-if="activeTab === 'alerts'" class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Early Warning System (Expired, H-7, H-14, H-30)</h3>
                        <p class="text-xs text-slate-500">Notifikasi aktif 1 bulan (≤ 30 hari) sebelum expired atau jatuh tempo Endorse Tahunan. Versi lama (arsip) tidak memicu alarm palsu.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                        <input
                            v-model="alertsCertSearch"
                            type="text"
                            placeholder="Cari sertifikat / no dok..."
                            class="w-full sm:w-48 px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                        />
                        <div class="w-full sm:w-auto sm:min-w-[200px]">
                            <SearchableSelect v-model="alertsArmadaFilter" :options="armadaOptions" placeholder="Semua Kapal" :empty-value="0" compact />
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Level</th>
                                <th class="px-4 py-2.5">Kapal</th>
                                <th class="px-4 py-2.5">Sertifikat</th>
                                <th class="px-4 py-2.5">Jatuh Tempo</th>
                                <th class="px-4 py-2.5">No PO & Status Proses</th>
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
                                <td class="px-4 py-2.5 font-semibold text-slate-900 whitespace-nowrap">{{ a.armada?.nama }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-800">{{ a.jenis_dokumen?.nama }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ a.no_dokumen || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 tabular-nums whitespace-nowrap">
                                    <div>{{ a.alert_source === 'endorse' ? `Endorse: ${a.tgl_endorse}` : `Exp: ${a.effective_berlaku_off}` }}</div>
                                    <div class="text-[10px] font-semibold" :class="a.min_days_left < 0 ? 'text-rose-600' : 'text-amber-700'">
                                        {{ a.min_days_left < 0 ? `Lewat ${Math.abs(a.min_days_left)} hari` : `Sisa ${a.min_days_left} hari` }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div v-if="a.no_po" class="font-mono font-semibold text-slate-800">{{ a.no_po }}</div>
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium" :class="prosesBadgeClass(a.status_proses)">
                                        {{ prosesLabel(a.status_proses) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button
                                        v-if="a.has_file"
                                        type="button"
                                        @click="openPreviewModal(a)"
                                        class="text-sky-600 font-semibold hover:underline cursor-pointer mr-2"
                                    >
                                        Preview
                                    </button>
                                    <button
                                        v-if="authStore.can('master_dokumen', 'create')"
                                        @click="openRenewModal(a)"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-semibold cursor-pointer mr-1.5"
                                    >
                                        Perpanjang
                                    </button>
                                    <button
                                        v-if="authStore.can('master_dokumen', 'edit')"
                                        @click="openEditModal(a)"
                                        class="text-sky-600 font-semibold hover:underline cursor-pointer"
                                    >
                                        Update PO
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!filteredAlerts.length">
                                <td colspan="6" class="px-4 py-8 text-center text-xs text-emerald-700 font-medium">
                                    Semua sertifikat aktif dalam kondisi aman (&gt; 30 hari / permanen).
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT / PERPANJANG DOKUMEN -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-2.5 sm:p-4 overflow-y-auto">
            <div
                class="bg-white rounded-xl w-full max-h-[92vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4 my-3 sm:my-6 transition-all"
                :class="pendingScanPreviewUrl ? 'max-w-6xl' : 'max-w-2xl'"
            >
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">{{ modalTitle }}</h3>
                    <p v-if="modalMode === 'renew'" class="text-xs text-emerald-700 mt-0.5">
                        Versi lama akan otomatis diarsipkan (Historical/Superseded) sehingga tidak memicu alarm palsu.
                    </p>
                </div>

                <div :class="pendingScanPreviewUrl ? 'grid lg:grid-cols-2 gap-4 sm:gap-5 items-stretch' : ''">
                    <!-- SIDE-BY-SIDE LIVE PREVIEW PDF / FOTO -->
                    <div v-if="pendingScanPreviewUrl" class="border border-slate-200 rounded-xl overflow-hidden bg-slate-100 flex flex-col min-h-[45vh] lg:min-h-[75vh]">
                        <div class="px-3 py-2 bg-slate-900 text-white text-xs font-semibold flex items-center justify-between gap-2">
                            <span class="truncate">Preview: {{ pendingScanFile?.name }}</span>
                            <button type="button" @click="clearScanState" class="text-[11px] text-rose-300 hover:text-rose-200 cursor-pointer shrink-0">
                                Hapus File
                            </button>
                        </div>
                        <iframe
                            v-if="pendingScanIsPdf"
                            :src="pendingScanPreviewUrl + '#navpanes=0&view=FitH'"
                            class="flex-1 w-full bg-white"
                        />
                        <div v-else class="flex-1 overflow-auto flex items-center justify-center p-3">
                            <img :src="pendingScanPreviewUrl" alt="Preview dokumen" class="max-w-full max-h-full object-contain rounded" />
                        </div>
                    </div>

                    <div class="space-y-4">
                <!-- PANEL SCAN / UPLOAD OCR AUTO-ISI -->
                <div class="rounded-xl border border-dashed border-sky-300 bg-sky-50/60 p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <ScanText class="w-4 h-4 text-sky-600 shrink-0" />
                            <div>
                                <div class="text-xs font-semibold text-slate-900">Scan / Upload Dokumen (Auto-Isi)</div>
                                <div class="text-[11px] text-slate-500">Pilih file PDF atau Foto — Kapal, Jenis Sertifikat &amp; Pihak Penerbit terisi otomatis, file langsung tersimpan privat.</div>
                            </div>
                        </div>
                        <label
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer shrink-0"
                            :class="scanning ? 'opacity-60 pointer-events-none' : ''"
                        >
                            <ScanText class="w-3.5 h-3.5" />
                            <span>{{ scanning ? 'Memindai...' : (pendingScanFile ? 'Ganti File Scan' : 'Pilih PDF / Foto') }}</span>
                            <input
                                ref="scanInputRef"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                capture="environment"
                                class="hidden"
                                @change="onScanFileSelected"
                            />
                        </label>
                    </div>

                    <div v-if="scanning" class="space-y-1">
                        <div class="flex items-center justify-between text-[11px] text-sky-800 font-medium">
                            <span>{{ scanStatus }}</span>
                            <span class="tabular-nums">{{ scanProgress }}%</span>
                        </div>
                        <div class="h-1.5 bg-sky-200 rounded-full overflow-hidden">
                            <div class="h-full bg-sky-600 transition-all duration-200" :style="{ width: `${scanProgress}%` }" />
                        </div>
                    </div>

                    <div v-if="scanSummary" class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium">
                        {{ scanSummary }}
                    </div>
                    <div v-if="scanError" class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-medium">
                        {{ scanError }}
                    </div>
                    <div v-if="pendingScanFile" class="flex items-center justify-between text-[11px] text-slate-600 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200">
                        <span class="truncate">File terlampir: <strong>{{ pendingScanFile.name }}</strong> (otomatis terupload saat Simpan)</span>
                        <button type="button" @click="clearScanState" class="text-rose-600 hover:underline ml-2 shrink-0 cursor-pointer">Hapus</button>
                    </div>
                    <details v-if="scanRawText" class="text-[11px] text-slate-500">
                        <summary class="cursor-pointer hover:text-slate-800 font-medium">Lihat teks hasil scan (untuk cek manual)</summary>
                        <pre class="mt-1.5 max-h-28 overflow-y-auto whitespace-pre-wrap bg-white p-2 rounded border border-slate-200 text-[10px] text-slate-700 font-mono">{{ scanRawText }}</pre>
                    </details>
                </div>

                <form @submit.prevent="submitDokumen" class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Kapal / Armada</label>
                        <SearchableSelect
                            v-model="form.armada_id"
                            :options="armadaOptions"
                            placeholder="-- Pilih Kapal --"
                            :empty-value="''"
                            :disabled="modalMode !== 'create'"
                        />
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-medium text-slate-600">Jenis Sertifikat</label>
                            <button
                                v-if="modalMode !== 'renew'"
                                type="button"
                                @click="showNewJenisBox = !showNewJenisBox"
                                class="text-[11px] font-semibold text-sky-600 hover:underline cursor-pointer"
                            >
                                {{ showNewJenisBox ? 'Tutup' : '+ Jenis Baru (Tidak Wajib)' }}
                            </button>
                        </div>
                        <SearchableSelect
                            v-model="form.jenis_dokumen_id"
                            :options="jenisDokumenOptions"
                            placeholder="-- Pilih Sertifikat --"
                            :empty-value="''"
                            :disabled="modalMode === 'renew'"
                        />
                        <div v-if="showNewJenisBox" class="mt-2 flex gap-1.5">
                            <input
                                v-model="newJenisNama"
                                type="text"
                                placeholder="Nama sertifikat tambahan (mis. Oil Record Book)"
                                class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg border border-sky-300 text-xs bg-sky-50/40"
                                @keydown.enter.prevent="createJenisDokumen"
                            />
                            <button
                                type="button"
                                @click="createJenisDokumen"
                                :disabled="!newJenisNama.trim() || savingNewJenis"
                                class="px-2.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer shrink-0"
                            >
                                {{ savingNewJenis ? '...' : 'Tambah' }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">No Dokumen</label>
                        <input v-model="form.no_dokumen" placeholder="mis. AL.501/5/25/UPP.IRU/2026" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Pihak Penerbit</label>
                        <select v-model="form.penerbit" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            <option value="">-- Pilih Pihak Penerbit --</option>
                            <option v-for="p in penerbitOptions" :key="p" :value="p">{{ p }}</option>
                            <option v-if="form.penerbit && !penerbitOptions.includes(form.penerbit)" :value="form.penerbit">
                                {{ form.penerbit }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 flex flex-wrap gap-4 py-1">
                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                            <input v-model="form.is_permanen" type="checkbox" class="rounded text-emerald-600" />
                            Permanen / Seumur Hidup (tanda "-")
                        </label>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Terbit</label>
                        <input v-model="form.berlaku_on" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Expired</label>
                        <input
                            v-model="form.berlaku_off"
                            type="date"
                            :disabled="form.is_permanen"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 disabled:bg-slate-100"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Endorse Tahunan (opsional)</label>
                        <input v-model="form.tgl_endorse" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">No PO (opsional)</label>
                        <input v-model="form.no_po" placeholder="mis. COBN26110074" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono" />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Status</label>
                        <select v-model="form.status_proses" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                            <option value="on_process">On Process</option>
                            <option value="survey">Survey</option>
                            <option value="issued">Issued</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Agen Pengurus / Biaya (Rp)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="form.agen_pengurus" placeholder="Agen" class="px-2.5 py-2 rounded-lg border border-slate-300" />
                            <input v-model.number="form.biaya_terakhir" type="number" min="0" placeholder="Biaya" class="px-2.5 py-2 rounded-lg border border-slate-300 tabular-nums" />
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan</label>
                        <input v-model="form.keterangan" placeholder="Catatan tambahan..." class="w-full px-3 py-2 rounded-lg border border-slate-300" />
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="closeDokumenModal" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!form.armada_id || !form.jenis_dokumen_id"
                            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white font-semibold cursor-pointer"
                        >
                            Simpan Dokumen
                        </button>
                    </div>
                </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL ATUR TEMPLATE SERTIFIKAT WAJIB -->
        <div v-if="showTemplateModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4 my-4 sm:my-8">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Atur Template Sertifikat Wajib per Tipe Kapal</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Centang sertifikat yang wajib dimiliki. Perubahan otomatis memperbarui checklist semua kapal & Matriks Lintas Kapal.</p>
                </div>

                <!-- Tambah Template Kapal Baru -->
                <div class="flex flex-wrap items-center gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                    <input
                        v-model="newTemplateCatNama"
                        type="text"
                        placeholder="Tambah template kapal baru (mis. Crane Barge, LCT, Crew Boat)..."
                        class="flex-1 min-w-[200px] px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs"
                        @keydown.enter.prevent="createTemplateCategory"
                    />
                    <button
                        type="button"
                        @click="createTemplateCategory"
                        :disabled="!newTemplateCatNama.trim() || savingNewTemplateCat"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer shrink-0"
                    >
                        {{ savingNewTemplateCat ? '...' : 'Tambah Template' }}
                    </button>
                </div>

                <!-- Pilih Kategori Template -->
                <div class="flex flex-wrap gap-2">
                    <div
                        v-for="cat in templateCategories"
                        :key="cat.key"
                        class="inline-flex items-center rounded-lg border text-xs font-semibold transition-colors overflow-hidden"
                        :class="
                            editingTemplateCat === cat.key
                                ? 'border-sky-600 bg-sky-50 text-sky-800'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                        "
                    >
                        <button
                            type="button"
                            @click="switchTemplateCategory(cat.key)"
                            class="px-3 py-1.5 cursor-pointer"
                        >
                            {{ cat.nama }}
                            <span class="ml-1 text-[11px] opacity-75">({{ editingTemplateCat === cat.key ? editingTemplateIds.length : (templateMap[cat.key] || []).length }})</span>
                        </button>
                        <button
                            v-if="templateCategories.length > 1 && authStore.can('master_dokumen', 'delete')"
                            type="button"
                            @click.stop="deleteTemplateCategory(cat)"
                            :title="`Hapus template ${cat.nama}`"
                            class="pr-2 pl-1 py-1.5 text-slate-400 hover:text-rose-600 transition-colors cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="templateSearch"
                        type="text"
                        placeholder="Cari nama sertifikat..."
                        class="flex-1 min-w-[180px] px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                    />
                    <span class="text-xs font-semibold text-sky-700 tabular-nums">{{ editingTemplateIds.length }} sertifikat wajib dipilih</span>
                </div>

                <div class="border border-slate-200 rounded-lg max-h-72 overflow-y-auto divide-y divide-slate-100">
                    <label
                        v-for="j in filteredTemplateJenisList"
                        :key="j.id"
                        class="flex items-center gap-2.5 px-3.5 py-2 text-xs cursor-pointer transition-colors"
                        :class="editingTemplateIds.includes(j.id) ? 'bg-sky-50/70' : 'hover:bg-slate-50'"
                    >
                        <input
                            type="checkbox"
                            :checked="editingTemplateIds.includes(j.id)"
                            @change="toggleTemplateJenis(j.id)"
                            class="rounded border-slate-300 text-sky-600 cursor-pointer"
                        />
                        <span class="font-medium text-slate-800">{{ j.nama }}</span>
                    </label>
                    <div v-if="!filteredTemplateJenisList.length" class="px-4 py-6 text-center text-xs text-slate-400">
                        Sertifikat tidak ditemukan.
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showTemplateModal = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 cursor-pointer">
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="saveTemplate"
                        :disabled="savingTemplate"
                        class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                    >
                        {{ savingTemplate ? 'Menyimpan...' : 'Simpan Template' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL PREVIEW PDF / FOTO (VIEW-ONLY VIA BLOB) -->
        <div v-if="previewDoc" class="fixed inset-0 z-[60] bg-slate-950/75 flex items-center justify-center p-2 sm:p-4">
            <div class="bg-white rounded-xl max-w-4xl w-full h-[90vh] sm:h-[88vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-3.5 sm:px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900 truncate">{{ previewDoc.jenis_dokumen?.nama }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ previewDoc.armada?.nama }} · {{ previewDoc.no_dokumen || '-' }}</div>
                    </div>
                    <button type="button" @click="closePreviewModal" class="shrink-0 px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Tutup
                    </button>
                </div>
                <div v-if="previewLoading" class="flex-1 flex items-center justify-center text-xs text-slate-500 bg-slate-50">
                    Memuat preview dokumen...
                </div>
                <div v-else-if="previewError" class="flex-1 flex items-center justify-center text-xs text-rose-600 bg-slate-50">
                    {{ previewError }}
                </div>
                <iframe
                    v-else-if="previewBlobUrl && previewIsPdf"
                    :src="previewBlobUrl + '#toolbar=0&navpanes=0&view=FitH'"
                    class="flex-1 w-full bg-slate-100"
                />
                <div v-else-if="previewBlobUrl" class="flex-1 overflow-auto flex items-center justify-center p-4 bg-slate-100">
                    <img :src="previewBlobUrl" alt="Preview dokumen" class="max-w-full max-h-full object-contain rounded shadow" />
                </div>
            </div>
        </div>

        <!-- MODAL RIWAYAT PERPANJANGAN DOKUMEN -->
        <div
            v-if="historyDocTarget"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @click.self="historyDocTarget = null"
        >
            <div class="bg-white rounded-xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 bg-slate-50">
                    <div class="flex items-center gap-2">
                        <History class="w-4 h-4 text-indigo-600 shrink-0" />
                        <h3 class="text-sm font-bold text-slate-900 truncate">Riwayat Perpanjangan Dokumen</h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        <strong class="text-slate-800">{{ historyDocTarget.jenis_dokumen?.nama }}</strong>
                        · {{ historyDocTarget.armada?.nama || '-' }}
                        · <span class="font-semibold text-indigo-700">{{ historyDocItems.length }} versi tercatat</span>
                    </p>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3">
                    <div
                        v-for="(item, idx) in historyDocItems"
                        :key="item.id"
                        class="rounded-xl border p-3.5 sm:p-4 transition-colors"
                        :class="item.is_active_version ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200 bg-white'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-200/70">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white text-[10px] font-bold tabular-nums">
                                    v{{ historyDocItems.length - idx }}
                                </span>
                                <span
                                    v-if="item.is_active_version"
                                    class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase"
                                >
                                    Versi Aktif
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
                                    @click="openPreviewModal(item)"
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
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">No. Dokumen</div>
                                <div class="font-mono font-semibold text-slate-900 mt-0.5 break-all">{{ item.no_dokumen || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">Masa Berlaku</div>
                                <div class="font-semibold text-slate-800 tabular-nums mt-0.5">
                                    {{ item.berlaku_on || '-' }} s/d {{ item.is_permanen ? 'Permanen' : item.effective_berlaku_off || '-' }}
                                </div>
                                <div v-if="item.tgl_endorse" class="text-[11px] text-sky-700">Endorse: {{ formatTanggalId(item.tgl_endorse) }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">No. PO &amp; Proses</div>
                                <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ item.no_po || '-' }}</div>
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-medium" :class="prosesBadgeClass(item.status_proses)">
                                    {{ prosesLabel(item.status_proses) }}
                                </span>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase text-slate-400 font-semibold">Penerbit / Agen</div>
                                <div class="font-medium text-slate-800 mt-0.5">{{ item.penerbit || item.agen_pengurus || '-' }}</div>
                            </div>
                        </div>

                        <div v-if="item.keterangan" class="mt-2.5 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                            <span class="font-semibold text-slate-700">Keterangan:</span> {{ item.keterangan }}
                        </div>
                    </div>

                    <div v-if="historyDocItems.length <= 1" class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-500 text-center">
                        Belum ada arsip perpanjangan sebelumnya. Saat sertifikat ini diperpanjang, versi lama akan otomatis tersimpan di riwayat ini.
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500">Urutan dari versi terbaru ke terlama.</span>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="historyDocTarget.is_active_version && authStore.can('master_dokumen', 'create')"
                            type="button"
                            @click="renewDocFromHistory"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer"
                        >
                            <GitBranchPlus class="w-3.5 h-3.5" />
                            Perpanjang Dokumen Ini
                        </button>
                        <button
                            type="button"
                            @click="historyDocTarget = null"
                            class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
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
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { ChevronDown, Download, Eye, GitBranchPlus, History, Pencil, ScanText, SlidersHorizontal, Trash2, Upload } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest } from '@/services/api';
import { scanDocumentFile } from '@/services/documentScanner';
import { authStore } from '@/stores/auth';

const props = defineProps({
    section: { type: String, default: 'list' },
});

const router = useRouter();

const tabs = [
    { key: 'list', route: '/dokumen', label: 'Daftar Dokumen', desc: 'Kelola seluruh sertifikat kapal aktif, riwayat versi, dan arsip scan privat.' },
    { key: 'checklist', route: '/dokumen/kelengkapan', label: 'Sertifikat Wajib per Kapal', desc: 'Pantau kelengkapan sertifikat wajib per kapal, template wajib, dan jadwal Next Docking.' },
    { key: 'matrix', route: '/dokumen/matriks', label: 'Matriks Lintas Kapal', desc: 'Rekap horizontal status seluruh sertifikat legal lintas armada.' },
    { key: 'alerts', route: '/dokumen/peringatan', label: 'Peringatan Dini & PO', desc: 'Daftar sertifikat yang sudah expired atau akan expired dalam 1 bulan (≤ 30 hari).' },
];

const activeTab = ref(props.section || 'list');
watch(
    () => props.section,
    (val) => {
        activeTab.value = val || 'list';
    }
);

const currentTabMeta = computed(() => tabs.find((t) => t.key === activeTab.value) || tabs[0]);

function goToSection(key, statusFilter = null) {
    const target = tabs.find((t) => t.key === key);
    if (statusFilter !== null) {
        filterStatus.value = statusFilter;
    }
    if (target) {
        router.push(target.route);
    } else {
        activeTab.value = key;
    }
}
const dokumen = ref([]);
const armada = ref([]);
const jenisDokumen = ref([]);
const checklistPerKapal = ref([]);
const alerts = ref([]);
const matrix = reactive({ vessels: [], rows: [] });
const summary = reactive({ total_aktif: 0, valid: 0, expiring_soon: 0, expired: 0, missing_wajib: 0, in_progress_po: 0 });

const notice = ref('');
const errorMsg = ref('');
const compressingFiles = ref(false);

async function compressAllUploadedFiles() {
    if (!window.confirm('Kompres semua file PDF & gambar yang sudah tersimpan di database? Proses ini aman dan hanya mengganti file jika ukurannya berhasil diperkecil.')) return;
    notice.value = '';
    errorMsg.value = '';
    compressingFiles.value = true;
    try {
        const res = await apiRequest('/api/dokumen/compress-files', { method: 'POST' });
        notice.value = res.message;
    } catch (e) {
        errorMsg.value = e.message || 'Gagal mengompres file.';
    } finally {
        compressingFiles.value = false;
    }
}
const filterArmadaId = ref(0);
const checklistArmadaFilter = ref(0);
const checklistCertSearch = ref('');
const checklistDockingFilter = ref('');
const checklistDockingMonth = ref(new Date().toISOString().slice(0, 7));
const matrixCertSearch = ref('');
const alertsArmadaFilter = ref(0);
const alertsCertSearch = ref('');
const historyDocTarget = ref(null);

function docHistoryListFor(d) {
    if (!d) return [];
    return dokumen.value
        .filter((x) => Number(x.armada_id) === Number(d.armada_id) && Number(x.jenis_dokumen_id) === Number(d.jenis_dokumen_id))
        .sort((a, b) => {
            if (Boolean(b.is_active_version) !== Boolean(a.is_active_version)) {
                return b.is_active_version ? 1 : -1;
            }
            const offA = a.effective_berlaku_off || a.berlaku_off || '';
            const offB = b.effective_berlaku_off || b.berlaku_off || '';
            if (offB !== offA) return offB.localeCompare(offA);
            return Number(b.id) - Number(a.id);
        });
}

function docHistoryCount(d) {
    return docHistoryListFor(d).length;
}

const historyDocItems = computed(() => docHistoryListFor(historyDocTarget.value));

function openDocHistory(d) {
    historyDocTarget.value = d;
}

function renewDocFromHistory() {
    const target = historyDocTarget.value;
    historyDocTarget.value = null;
    if (target) openRenewModal(target);
}
const filterStatus = ref('');
const filterWajib = ref('');
const filterProses = ref('');
const filterSearch = ref('');
const showHistory = ref(false);
const expandedVessels = reactive({});
const expandedListVessels = reactive({});
const previewDoc = ref(null);
const previewBlobUrl = ref('');
const previewIsPdf = ref(true);
const previewLoading = ref(false);
const previewError = ref('');

async function openPreviewModal(doc) {
    if (previewBlobUrl.value) {
        URL.revokeObjectURL(previewBlobUrl.value);
        previewBlobUrl.value = '';
    }
    previewDoc.value = doc;
    previewError.value = '';
    previewLoading.value = true;
    try {
        const sep = doc.preview_url.includes('?') ? '&' : '?';
        const res = await fetch(`${doc.preview_url}${sep}inline_json=1`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) {
            const errBody = await res.json().catch(() => ({}));
            throw new Error(errBody.message || 'Gagal memuat file preview.');
        }
        const payload = await res.json();
        const binary = atob(payload.data || '');
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
        const mime = payload.mime || 'application/pdf';
        const blob = new Blob([bytes], { type: mime });
        previewIsPdf.value = mime.includes('pdf') || (payload.name || '').toLowerCase().endsWith('.pdf');
        previewBlobUrl.value = URL.createObjectURL(blob);
    } catch (e) {
        previewError.value = e.message || 'Gagal memuat file preview.';
    } finally {
        previewLoading.value = false;
    }
}

function closePreviewModal() {
    if (previewBlobUrl.value) {
        URL.revokeObjectURL(previewBlobUrl.value);
        previewBlobUrl.value = '';
    }
    previewDoc.value = null;
    previewError.value = '';
}

const showModal = ref(false);
const modalMode = ref('create'); // create, edit, renew
const editingId = ref(null);
const showNewJenisBox = ref(false);
const newJenisNama = ref('');
const savingNewJenis = ref(false);

const templateCategories = ref([]);
const templateMap = reactive({});
const showTemplateModal = ref(false);
const editingTemplateCat = ref('tugboat');
const editingTemplateIds = ref([]);
const templateSearch = ref('');
const savingTemplate = ref(false);
const newTemplateCatNama = ref('');
const savingNewTemplateCat = ref(false);

const filteredTemplateJenisList = computed(() => {
    const q = templateSearch.value.trim().toLowerCase();
    if (!q) return jenisDokumen.value;
    return jenisDokumen.value.filter((j) => (j.nama || '').toLowerCase().includes(q));
});

function openTemplateModal(cat = '') {
    const targetCat = cat || templateCategories.value[0]?.key || 'tugboat';
    editingTemplateCat.value = targetCat;
    editingTemplateIds.value = [...(templateMap[targetCat] || [])];
    templateSearch.value = '';
    newTemplateCatNama.value = '';
    showTemplateModal.value = true;
}

function switchTemplateCategory(cat) {
    editingTemplateCat.value = cat;
    editingTemplateIds.value = [...(templateMap[cat] || [])];
}

async function createTemplateCategory() {
    const nama = newTemplateCatNama.value.trim();
    if (!nama) return;
    savingNewTemplateCat.value = true;
    errorMsg.value = '';
    try {
        const res = await apiRequest('/api/dokumen/template-category', {
            method: 'POST',
            body: JSON.stringify({ nama }),
        });
        const created = res.category;
        newTemplateCatNama.value = '';
        await load();
        if (created?.key) {
            switchTemplateCategory(created.key);
        }
        notice.value = res.message;
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        savingNewTemplateCat.value = false;
    }
}

async function deleteTemplateCategory(cat) {
    if (!window.confirm(`Hapus template kapal "${cat.nama}"?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/dokumen/template-category/${encodeURIComponent(cat.key)}`, {
            method: 'DELETE',
        });
        notice.value = res.message;
        await load();
        if (editingTemplateCat.value === cat.key && templateCategories.value.length) {
            switchTemplateCategory(templateCategories.value[0].key);
        }
    } catch (e) {
        errorMsg.value = e.message;
    }
}

function toggleTemplateJenis(id) {
    const idx = editingTemplateIds.value.indexOf(id);
    if (idx >= 0) {
        editingTemplateIds.value.splice(idx, 1);
    } else {
        editingTemplateIds.value.push(id);
    }
}

async function saveTemplate() {
    savingTemplate.value = true;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest('/api/dokumen/template', {
            method: 'PUT',
            body: JSON.stringify({
                kategori_dokumen: editingTemplateCat.value,
                jenis_dokumen_ids: editingTemplateIds.value,
            }),
        });
        notice.value = res.message;
        showTemplateModal.value = false;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        savingTemplate.value = false;
    }
}
const scanInputRef = ref(null);
const scanning = ref(false);
const scanProgress = ref(0);
const scanStatus = ref('');
const scanSummary = ref('');
const scanError = ref('');
const scanRawText = ref('');
const pendingScanFile = ref(null);
const pendingScanPreviewUrl = ref('');
const pendingScanIsPdf = ref(false);
const penerbitOptions = [
    'Biro Klasifikasi Indonesia (BKI)',
    'Kementerian Perhubungan',
    'Karantina Kesehatan',
    'Vendor Swasta',
];

const form = reactive({
    armada_id: '',
    jenis_dokumen_id: '',
    parent_id: null,
    versi: '1',
    no_dokumen: '',
    penerbit: '',
    berlaku_on: '',
    berlaku_off: '',
    is_permanen: false,
    ikut_dokumen_induk: false,
    tgl_endorse: '',
    agen_pengurus: '',
    no_po: '',
    status_proses: 'issued',
    keterangan: '',
    biaya_terakhir: 0,
});

const armadaOptions = computed(() => armada.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}` })));
const jenisDokumenOptions = computed(() => jenisDokumen.value.map((j) => ({ value: j.id, label: j.nama })));

const filteredChecklistPerKapal = computed(() => {
    const q = checklistCertSearch.value.trim().toLowerCase();
    const today = new Date().toISOString().slice(0, 10);
    const currentMonth = today.slice(0, 7);
    const currentYear = today.slice(0, 4);

    return checklistPerKapal.value
        .filter((v) => {
            if (checklistArmadaFilter.value && v.armada_id !== checklistArmadaFilter.value) return false;
            const dock = v.next_docking || '';
            if (checklistDockingFilter.value === 'this_month') return dock.startsWith(currentMonth);
            if (checklistDockingFilter.value === 'this_year') return dock.startsWith(currentYear);
            if (checklistDockingFilter.value === 'custom_month') {
                return checklistDockingMonth.value ? dock.startsWith(checklistDockingMonth.value) : Boolean(dock);
            }
            if (checklistDockingFilter.value === 'empty') return !dock;
            return true;
        })
        .map((v) => {
            if (!q) return v;
            const matchedItems = (v.items || []).filter((item) =>
                [item.jenis_dokumen_nama, item.no_dokumen, item.no_po]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase()
                    .includes(q)
            );
            return { ...v, items: matchedItems };
        })
        .filter((v) => !q || v.items.length > 0);
});

const filteredMatrixRows = computed(() => {
    const q = matrixCertSearch.value.trim().toLowerCase();
    if (!q) return matrix.rows;
    return matrix.rows.filter((r) => (r.nama || '').toLowerCase().includes(q));
});

const filteredAlerts = computed(() => {
    const q = alertsCertSearch.value.trim().toLowerCase();
    return alerts.value.filter((a) => {
        if (alertsArmadaFilter.value && a.armada_id !== alertsArmadaFilter.value) return false;
        if (q) {
            const hay = [a.jenis_dokumen?.nama, a.no_dokumen, a.no_po, a.armada?.nama]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const modalTitle = computed(() => {
    if (modalMode.value === 'edit') return 'Edit Dokumen Armada';
    if (modalMode.value === 'renew') return 'Perpanjang / Buat Versi Baru Dokumen';
    return 'Tambah Dokumen Armada';
});

const parentOptionsForForm = computed(() =>
    dokumen.value.filter(
        (d) =>
            d.is_active_version &&
            String(d.armada_id) === String(form.armada_id) &&
            d.id !== editingId.value
    )
);

const parentSelectOptions = computed(() =>
    parentOptionsForForm.value.map((p) => ({
        value: p.id,
        label: `${p.jenis_dokumen?.nama} (${p.no_dokumen || '-'} · Exp: ${p.effective_berlaku_off || 'Permanen'})`,
    }))
);

const filteredDokumen = computed(() => {
    const q = filterSearch.value.trim().toLowerCase();
    return dokumen.value.filter((d) => {
        if (!showHistory.value && !d.is_active_version && filterStatus.value !== 'superseded') return false;
        if (filterArmadaId.value && d.armada_id !== filterArmadaId.value) return false;
        if (filterStatus.value && d.status_berlaku !== filterStatus.value) return false;
        if (filterWajib.value === 'wajib' && !d.is_wajib) return false;
        if (filterWajib.value === 'tidak_wajib' && d.is_wajib) return false;
        if (filterProses.value && normalizeProses(d.status_proses) !== filterProses.value) return false;
        if (q) {
            const hay = [d.armada?.nama, d.armada?.kode, d.jenis_dokumen?.nama, d.no_dokumen, d.penerbit, d.no_po]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const hasActiveListFilter = computed(() =>
    Boolean(filterArmadaId.value || filterStatus.value || filterWajib.value || filterProses.value || filterSearch.value.trim())
);

const groupedDokumenByVessel = computed(() => {
    const docsByVessel = {};
    for (const d of filteredDokumen.value) {
        if (!docsByVessel[d.armada_id]) docsByVessel[d.armada_id] = [];
        docsByVessel[d.armada_id].push(d);
    }

    const vessels = armada.value.filter((v) => !filterArmadaId.value || v.id === filterArmadaId.value);
    return vessels
        .map((v) => {
            const docs = docsByVessel[v.id] || [];
            const activeDocs = docs.filter((d) => d.is_active_version);
            const checklistMeta = checklistPerKapal.value.find((c) => c.armada_id === v.id);
            return {
                armada_id: v.id,
                kode: v.kode,
                nama: v.nama,
                kategori_dokumen: checklistMeta?.kategori_dokumen || v.kategori_dokumen || 'tugboat',
                docs,
                wajibCount: activeDocs.filter((d) => d.is_wajib).length,
                tidakWajibCount: activeDocs.filter((d) => !d.is_wajib).length,
                validCount: activeDocs.filter((d) => d.status_berlaku === 'valid').length,
                expiringCount: activeDocs.filter((d) => d.status_berlaku === 'expiring_30').length,
                expiredCount: activeDocs.filter((d) => d.status_berlaku === 'expired').length,
            };
        })
        .filter((g) => {
            if (!hasActiveListFilter.value) return true;
            if (filterArmadaId.value && !filterStatus.value && !filterWajib.value && !filterProses.value && !filterSearch.value.trim()) {
                return true;
            }
            return g.docs.length > 0;
        });
});

function toggleListVesselExpand(id) {
    expandedListVessels[id] = !expandedListVessels[id];
}

function isListVesselExpanded(id) {
    return Boolean(expandedListVessels[id] || hasActiveListFilter.value);
}

const exportCsvUrl = computed(() => {
    const params = new URLSearchParams();
    if (filterArmadaId.value) params.set('armada_id', String(filterArmadaId.value));
    if (filterStatus.value) params.set('status', filterStatus.value);
    if (filterSearch.value.trim()) params.set('search', filterSearch.value.trim());
    if (showHistory.value) params.set('include_history', '1');
    const q = params.toString();
    return `/api/dokumen/export-csv${q ? `?${q}` : ''}`;
});

function statusBadgeClass(st) {
    if (st === 'valid') return 'bg-emerald-100 text-emerald-700';
    if (st === 'expiring_30') return 'bg-orange-100 text-orange-700';
    if (st === 'expiring_90') return 'bg-amber-100 text-amber-700';
    if (st === 'expired') return 'bg-rose-100 text-rose-700';
    if (st === 'superseded') return 'bg-slate-200 text-slate-600';
    return 'bg-slate-100 text-slate-600';
}

function shortStatusLabel(st) {
    return { valid: 'Valid', expiring_30: '≤ 30 Hr', expiring_90: '≤ 90 Hr', expired: 'Expired', missing: 'Kosong' }[st] || st;
}

function matrixCellClass(st) {
    if (st === 'valid') return 'bg-emerald-50 text-emerald-800';
    if (st === 'expiring_30') return 'bg-orange-100 text-orange-800';
    if (st === 'expiring_90') return 'bg-amber-50 text-amber-800';
    if (st === 'expired') return 'bg-rose-100 text-rose-800';
    if (st === 'missing') return 'bg-slate-100 text-slate-500';
    return 'bg-white';
}

function normalizeProses(p) {
    if (p === 'on_process' || p === 'survey' || p === 'issued' || p === 'expired') return p;
    if (p === 'proses_survei') return 'survey';
    if (p === 'draft_po' || p === 'belum_diajukan' || p === 'sementara_terbit') return 'on_process';
    return 'issued';
}

function prosesLabel(p) {
    return (
        {
            on_process: 'On Process',
            survey: 'Survey',
            issued: 'Issued',
            expired: 'Expired',
        }[normalizeProses(p)] || '-'
    );
}

function prosesBadgeClass(p) {
    const norm = normalizeProses(p);
    if (norm === 'issued') return 'bg-emerald-50 text-emerald-700';
    if (norm === 'survey') return 'bg-indigo-50 text-indigo-700';
    if (norm === 'on_process') return 'bg-amber-50 text-amber-700';
    if (norm === 'expired') return 'bg-rose-50 text-rose-700';
    return 'bg-slate-100 text-slate-600';
}

function kategoriLabel(k) {
    const found = templateCategories.value.find((c) => c.key === k);
    return found ? found.nama : k;
}

function toggleVesselExpand(id) {
    expandedVessels[id] = !expandedVessels[id];
}

function resetForm() {
    Object.assign(form, {
        armada_id: '',
        jenis_dokumen_id: '',
        parent_id: null,
        versi: '1',
        no_dokumen: '',
        penerbit: '',
        berlaku_on: '',
        berlaku_off: '',
        is_permanen: false,
        ikut_dokumen_induk: false,
        tgl_endorse: '',
        agen_pengurus: '',
        no_po: '',
        status_proses: 'issued',
        keterangan: '',
        biaya_terakhir: 0,
    });
}

function clearScanState() {
    scanning.value = false;
    scanProgress.value = 0;
    scanStatus.value = '';
    scanSummary.value = '';
    scanError.value = '';
    scanRawText.value = '';
    pendingScanFile.value = null;
    if (pendingScanPreviewUrl.value) {
        URL.revokeObjectURL(pendingScanPreviewUrl.value);
        pendingScanPreviewUrl.value = '';
    }
    pendingScanIsPdf.value = false;
    showNewJenisBox.value = false;
    newJenisNama.value = '';
    if (scanInputRef.value) scanInputRef.value.value = '';
}

function closeDokumenModal() {
    clearScanState();
    showModal.value = false;
}

async function createJenisDokumen() {
    const nama = newJenisNama.value.trim();
    if (!nama) return;
    savingNewJenis.value = true;
    errorMsg.value = '';
    try {
        const res = await apiRequest('/api/dokumen/jenis', {
            method: 'POST',
            body: JSON.stringify({ nama }),
        });
        const created = res.jenis_dokumen;
        if (created && !jenisDokumen.value.some((j) => j.id === created.id)) {
            jenisDokumen.value = [...jenisDokumen.value, created].sort((a, b) => a.nama.localeCompare(b.nama));
        }
        if (created) {
            form.jenis_dokumen_id = created.id;
        }
        newJenisNama.value = '';
        showNewJenisBox.value = false;
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        savingNewJenis.value = false;
    }
}

function openCreateModal(armadaId = '', jenisId = '') {
    resetForm();
    clearScanState();
    modalMode.value = 'create';
    editingId.value = null;
    if (armadaId) form.armada_id = armadaId;
    if (jenisId) form.jenis_dokumen_id = jenisId;
    showModal.value = true;
}

async function onScanFileSelected(event) {
    const file = event.target.files?.[0];
    if (!file) return;

    if (pendingScanPreviewUrl.value) {
        URL.revokeObjectURL(pendingScanPreviewUrl.value);
    }
    pendingScanFile.value = file;
    pendingScanPreviewUrl.value = URL.createObjectURL(file);
    pendingScanIsPdf.value = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    scanning.value = true;
    scanProgress.value = 5;
    scanStatus.value = 'Memulai pemindaian dokumen...';
    scanSummary.value = '';
    scanError.value = '';
    scanRawText.value = '';

    try {
        const parsed = await scanDocumentFile(file, armada.value, jenisDokumen.value, (pct, statusText) => {
            scanProgress.value = pct;
            scanStatus.value = statusText;
        });

        scanRawText.value = parsed.raw_text || '';
        const filled = [];

        if (modalMode.value === 'create' && parsed.armada_id) {
            form.armada_id = parsed.armada_id;
            filled.push('Kapal');
        }
        if (modalMode.value !== 'renew' && parsed.jenis_dokumen_id) {
            form.jenis_dokumen_id = parsed.jenis_dokumen_id;
            filled.push('Jenis Sertifikat');
        }
        if (parsed.penerbit) {
            form.penerbit = parsed.penerbit;
            filled.push('Pihak Penerbit');
        }

        scanSummary.value = filled.length
            ? `Terbaca otomatis: ${filled.join(', ')}. Silakan lengkapi No Dokumen, Tanggal Terbit, dan Tanggal Expired sesuai dokumen.`
            : 'File berhasil dilampirkan. Silakan lengkapi data sertifikat pada form di bawah.';
    } catch (e) {
        scanError.value = `Gagal memindai dokumen: ${e.message || 'pastikan file PDF/JPG/PNG valid.'}`;
    } finally {
        scanning.value = false;
    }
}

function openEditModal(d) {
    resetForm();
    clearScanState();
    modalMode.value = 'edit';
    editingId.value = d.id;
    Object.assign(form, {
        armada_id: d.armada_id,
        jenis_dokumen_id: d.jenis_dokumen_id,
        parent_id: d.parent_id || null,
        versi: d.versi || '1',
        no_dokumen: d.no_dokumen || '',
        penerbit: d.penerbit || '',
        berlaku_on: d.berlaku_on || '',
        berlaku_off: d.berlaku_off || '',
        is_permanen: Boolean(d.is_permanen),
        ikut_dokumen_induk: Boolean(d.ikut_dokumen_induk),
        tgl_endorse: d.tgl_endorse || '',
        agen_pengurus: d.agen_pengurus || '',
        no_po: d.no_po || '',
        status_proses: normalizeProses(d.status_proses),
        keterangan: d.keterangan || '',
        biaya_terakhir: Number(d.biaya_terakhir || 0),
    });
    showModal.value = true;
}

function openEditById(id) {
    const found = dokumen.value.find((d) => d.id === id);
    if (found) openEditModal(found);
}

function openPreviewFromChecklist(vessel, item) {
    openPreviewModal({
        jenis_dokumen: { nama: item.jenis_dokumen_nama },
        armada: { nama: vessel.nama },
        no_dokumen: item.no_dokumen,
        preview_url: item.preview_url,
        download_url: item.download_url,
    });
}

function openRenewModal(d) {
    resetForm();
    clearScanState();
    modalMode.value = 'renew';
    editingId.value = null;
    const nextVer = String(d.versi || '1').includes('.')
        ? String(d.versi).replace(/\.(\d+)$/, (_, n) => `.${Number(n) + 1}`)
        : `${d.versi || '1'}.1`;

    Object.assign(form, {
        armada_id: d.armada_id,
        jenis_dokumen_id: d.jenis_dokumen_id,
        parent_id: d.id,
        versi: nextVer,
        penerbit: d.penerbit || '',
        agen_pengurus: d.agen_pengurus || '',
        status_proses: 'on_process',
    });
    showModal.value = true;
}

function onMatrixCellClick(armadaId, jenisId, cell) {
    if (cell?.dokumen_id) {
        if (authStore.can('master_dokumen', 'edit')) openEditById(cell.dokumen_id);
    } else if (authStore.can('master_dokumen', 'create')) {
        openCreateModal(armadaId, jenisId);
    }
}

async function load() {
    const res = await apiRequest('/api/dokumen');
    dokumen.value = res.dokumen || [];
    armada.value = res.armada || [];
    jenisDokumen.value = res.jenis_dokumen || [];
    checklistPerKapal.value = res.checklist_per_kapal || [];
    alerts.value = res.alerts || [];
    Object.assign(summary, res.summary || {});
    matrix.vessels = res.matrix?.vessels || [];
    matrix.rows = res.matrix?.rows || [];
    templateCategories.value = res.template_categories || [];
    Object.keys(templateMap).forEach((k) => delete templateMap[k]);
    Object.assign(templateMap, res.templates || {});
}

async function submitDokumen() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const isEdit = modalMode.value === 'edit' && editingId.value;
        const url = isEdit ? `/api/dokumen/${editingId.value}` : '/api/dokumen';
        const method = isEdit ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(form) });

        const savedId = isEdit ? editingId.value : res.dokumen?.id;
        if (pendingScanFile.value && savedId) {
            const fd = new FormData();
            fd.append('file', pendingScanFile.value);
            await apiRequest(`/api/dokumen/${savedId}/upload`, { method: 'POST', body: fd });
        }

        notice.value = pendingScanFile.value
            ? `${res.message} File scan otomatis tersimpan di arsip privat.`
            : res.message;
        clearScanState();
        showModal.value = false;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function deleteDokumen(d) {
    if (!window.confirm(`Hapus dokumen "${d.jenis_dokumen?.nama}" untuk ${d.armada?.nama}?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/dokumen/${d.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function updateVesselProfile(armadaId, kategoriDokumen, nextDocking) {
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/dokumen/armada/${armadaId}/profile`, {
            method: 'PATCH',
            body: JSON.stringify({ kategori_dokumen: kategoriDokumen, next_docking: nextDocking }),
        });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

async function uploadFile(dokumenId, event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('file', file);
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/dokumen/${dokumenId}/upload`, { method: 'POST', body: fd });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

onMounted(load);
</script>
