<template>
    <div class="space-y-6">
        <div v-if="notice" class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-lg">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 px-3 py-2 rounded-lg">
            {{ errorMsg }}
        </div>

        <!-- Ringkasan KPI -->
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-medium text-emerald-700 uppercase">Siap Diajukan</div>
                <div class="text-xl font-bold text-emerald-700 mt-1 tabular-nums">{{ eligibleRows.length }} Crew</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Masa kerja ≥ 6 bln &amp; belum ambil cuti</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-medium text-sky-700 uppercase">Sudah Diajukan</div>
                <div class="text-xl font-bold text-sky-700 mt-1 tabular-nums">{{ filteredSubmissions.length }} Data</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Siap untuk di-export ke Excel</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-medium text-amber-700 uppercase">Total Extra Cuti (Diajukan)</div>
                <div class="text-xl font-bold text-amber-700 mt-1 tabular-nums">{{ formatRupiah(submissionTotals.extra) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Dari {{ activeSubmissionRows.length }} pengajuan</div>
            </div>
            <div class="bg-slate-900 text-white rounded-xl p-4">
                <div class="text-[11px] font-medium text-slate-300 uppercase">Total Cuti Diuangkan</div>
                <div class="text-xl font-bold mt-1 tabular-nums">{{ formatRupiah(submissionTotals.diuangkan) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Rumus: Total Hari × (Basic ÷ 30) + Extra</div>
            </div>
        </div>

        <!-- BAGIAN 1: FORM PENGAJUAN CUTI DIUANGKAN -->
        <div
            v-if="authStore.can('cuti_diuangkan', 'create') || authStore.can('slip_gaji', 'create')"
            class="bg-white border border-slate-200 rounded-xl p-4 space-y-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">1. Pilih Crew untuk Pengajuan Cuti Diuangkan</h3>
                    <p class="text-xs text-slate-500">
                        Tentukan tanggal pengajuan, centang crew yang memenuhi syarat, lalu klik <strong>Ajukan Cuti Diuangkan</strong>.
                    </p>
                </div>
                <button
                    type="button"
                    @click="openRulesModal"
                    class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                >
                    <SlidersHorizontal class="w-3.5 h-3.5 text-sky-600" />
                    Atur Extra Cuti Diuangkan
                </button>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Pengajuan</label>
                    <input
                        v-model="tanggalRef"
                        @change="load"
                        type="date"
                        required
                        class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm bg-white text-slate-800"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Armada</label>
                    <SearchableSelect
                        v-model="pickerArmadaFilter"
                        :options="armadaOptions"
                        placeholder="Semua Armada"
                        :empty-value="0"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan (Opsional)</label>
                    <input
                        v-model="keterangan"
                        type="text"
                        placeholder="mis. Pengajuan Cuti Des 2026"
                        class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm"
                    />
                </div>
                <div>
                    <button
                        type="button"
                        @click="submitPengajuan"
                        :disabled="submitting || selectedPickerIds.length === 0 || !tanggalRef"
                        class="w-full px-4 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        {{ submitting ? 'Menyimpan...' : `+ Ajukan Cuti Diuangkan (${selectedPickerIds.length} Crew)` }}
                    </button>
                </div>
            </div>

            <!-- Sub-filter picker -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="pickerSearch"
                        type="text"
                        placeholder="Cari PIN / nama / jabatan..."
                        class="px-3 h-[34px] rounded-lg border border-slate-300 text-xs w-full sm:w-56"
                    />
                    <button
                        v-if="selectedPickerIds.length > 0"
                        type="button"
                        @click="selectedPickerIds = []"
                        class="px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer"
                    >
                        Kosongkan ({{ selectedPickerIds.length }})
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="pickerTab = 'eligible'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                        :class="pickerTab === 'eligible' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                    >
                        Siap Diajukan ({{ eligibleRows.length }})
                    </button>
                    <button
                        type="button"
                        @click="pickerTab = 'not_eligible'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                        :class="pickerTab === 'not_eligible' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'"
                    >
                        Tidak Berlaku / Sudah Diajukan ({{ notEligibleRows.length }})
                    </button>
                    <button
                        type="button"
                        @click="pickerTab = 'all'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                        :class="pickerTab === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    >
                        Semua Crew ({{ basePickerRows.length }})
                    </button>
                </div>
            </div>

            <!-- Tabel Picker Crew -->
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="max-h-80 overflow-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0 z-10">
                            <tr>
                                <th class="px-3 py-2 w-10 text-center">
                                    <input
                                        type="checkbox"
                                        :checked="allVisiblePickerSelected"
                                        :disabled="visiblePickerEligibleRows.length === 0"
                                        @change="toggleAllVisiblePicker"
                                        title="Pilih semua crew yang siap diajukan"
                                        class="rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                    />
                                </th>
                                <th class="px-3 py-2 whitespace-nowrap">PIN</th>
                                <th class="px-3 py-2 whitespace-nowrap">Nama Crew</th>
                                <th class="px-3 py-2 whitespace-nowrap">Jabatan</th>
                                <th class="px-3 py-2 whitespace-nowrap">Nama Kapal</th>
                                <th class="px-3 py-2 text-center whitespace-nowrap">Tgl Join</th>
                                <th class="px-3 py-2 text-center whitespace-nowrap">Jatuh Tempo</th>
                                <th class="px-3 py-2 text-center whitespace-nowrap">Lama Layar</th>
                                <th class="px-3 py-2 text-center whitespace-nowrap">Total Cuti</th>
                                <th class="px-3 py-2 text-right whitespace-nowrap">Estimasi Diuangkan</th>
                                <th class="px-3 py-2 text-center whitespace-nowrap">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="r in displayPickerRows"
                                :key="r.crew_id"
                                @click="r.eligible && togglePickerCrew(r.crew_id)"
                                class="transition-colors"
                                :class="
                                    !r.eligible
                                        ? 'bg-slate-50/70 text-slate-500'
                                        : selectedPickerIds.includes(r.crew_id)
                                            ? 'bg-sky-50/80 cursor-pointer'
                                            : 'hover:bg-slate-50 cursor-pointer'
                                "
                            >
                                <td class="px-3 py-2 text-center" @click.stop>
                                    <input
                                        v-if="r.eligible"
                                        type="checkbox"
                                        :checked="selectedPickerIds.includes(r.crew_id)"
                                        @change="togglePickerCrew(r.crew_id)"
                                        class="rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                    />
                                    <span v-else class="text-slate-300">—</span>
                                </td>
                                <td class="px-3 py-2 font-mono font-bold text-sky-700 whitespace-nowrap">{{ r.pin || '-' }}</td>
                                <td class="px-3 py-2 font-semibold text-slate-900 whitespace-nowrap">{{ r.nama }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ r.jabatan }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ r.nama_kapal }}</td>
                                <td class="px-3 py-2 text-center tabular-nums whitespace-nowrap">{{ formatTanggalId(r.tgl_join) }}</td>
                                <td class="px-3 py-2 text-center tabular-nums whitespace-nowrap">
                                    {{ formatTanggalId(r.jatuh_tempo_cuti) }}<span v-if="r.jatuh_tempo_cuti_terakhir"> s/d {{ formatTanggalId(r.jatuh_tempo_cuti_terakhir) }}</span>
                                </td>
                                <td class="px-3 py-2 text-center tabular-nums whitespace-nowrap font-semibold">{{ r.lama_layar_bulan }} Bln</td>
                                <td
                                    class="px-3 py-2 text-center tabular-nums whitespace-nowrap"
                                    :title="r.extra_cuti_aturan > 0 ? `Absensi hadir proyek ACC siklus sebelumnya: ${r.bulan_proyek}/3 bulan` : ''"
                                >
                                    <span class="font-semibold text-slate-800">{{ r.total_cuti }} hr</span>
                                    <span v-if="r.jatah_cuti_tipe === 12" class="text-[10px] font-semibold text-indigo-600 ml-1">(12/thn)</span>
                                    <span v-else class="text-[10px] text-slate-400 ml-1">({{ r.hak_cuti }}+{{ r.extra_cuti_hari }})</span>
                                    <div v-if="r.jatah_cuti_tipe !== 12 && r.extra_cuti_aturan > 0 && !r.extra_eligible" class="text-[10px] text-amber-700">
                                        Proyek {{ r.bulan_proyek }}/3 bln ACC
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap font-bold text-emerald-700">
                                    {{ r.eligible ? formatRupiah(r.cuti_diuangkan) : '-' }}
                                </td>
                                <td class="px-3 py-2 text-center whitespace-nowrap">
                                    <span
                                        v-if="r.status_kelayakan === 'memenuhi_syarat'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700"
                                    >
                                        Siap Diajukan
                                    </span>
                                    <span
                                        v-else-if="r.status_kelayakan === 'sudah_diajukan'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-100 text-sky-700"
                                    >
                                        Sudah Diajukan
                                    </span>
                                    <span
                                        v-else-if="r.status_kelayakan === 'sudah_cuti'"
                                        :title="r.alasan_tidak_berlaku"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700"
                                    >
                                        Sudah Cuti ({{ r.cuti_terpakai }} hr)
                                    </span>
                                    <span
                                        v-else-if="r.status_kelayakan === 'belum_1_jan'"
                                        :title="r.alasan_tidak_berlaku"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-100 text-indigo-700"
                                    >
                                        Belum 1 Jan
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
                            <tr v-if="!displayPickerRows.length">
                                <td colspan="11" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Tidak ada crew pada kategori/filter ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BAGIAN 2: TABEL DAFTAR PENGAJUAN CUTI DIUANGKAN (SUMBER EXPORT EXCEL) -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">2. Daftar Cuti Diuangkan yang Sudah Diajukan</h3>
                        <p class="text-xs text-slate-500">
                            Data di tabel ini yang akan diekspor ke Excel pengajuan cuti diuangkan.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-end justify-between gap-2.5">
                    <div class="flex flex-wrap items-end gap-2.5">
                        <div class="w-full sm:w-56">
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Cari PIN / Nama / Jabatan</label>
                            <input
                                v-model="subSearch"
                                type="text"
                                placeholder="Ketik PIN, nama, atau jabatan..."
                                class="w-full px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Pengajuan</label>
                            <select
                                v-model="subTanggalFilter"
                                class="px-3 h-[34px] rounded-lg border border-slate-300 text-xs bg-white text-slate-700 min-w-[160px]"
                            >
                                <option value="">Semua Tanggal</option>
                                <option v-for="tgl in submissionDateOptions" :key="tgl" :value="tgl">
                                    {{ formatTanggalId(tgl) }}
                                </option>
                            </select>
                        </div>
                        <div class="w-full sm:w-auto sm:min-w-[190px]">
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Armada</label>
                            <SearchableSelect
                                v-model="subArmadaFilter"
                                :options="armadaOptions"
                                placeholder="Semua Armada"
                                :empty-value="0"
                                compact
                            />
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            v-if="selectedSubmissionRows.length > 0"
                            type="button"
                            @click="selectedSubmissionIds = []"
                            class="px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer whitespace-nowrap"
                        >
                            Kosongkan ({{ selectedSubmissionRows.length }})
                        </button>
                        <button
                            type="button"
                            @click="exportExcelSmart"
                            :disabled="filteredSubmissions.length === 0"
                            class="inline-flex items-center gap-1.5 px-3.5 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors whitespace-nowrap"
                            :class="
                                selectedSubmissionRows.length > 0
                                    ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                                    : 'border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700'
                            "
                        >
                            <Download class="w-3.5 h-3.5 shrink-0" />
                            <span>
                                {{
                                    selectedSubmissionRows.length > 0
                                        ? `Export Excel Terpilih (${selectedSubmissionRows.length})`
                                        : `Export Semua Excel (${filteredSubmissions.length})`
                                }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSubmissionsSelected"
                                    :disabled="filteredSubmissions.length === 0"
                                    @change="toggleAllFilteredSubmissions"
                                    title="Pilih semua baris pengajuan"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Tgl Pengajuan</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">PIN</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Nama Lengkap</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Jabatan</th>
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
                            <th
                                v-if="authStore.can('cuti_diuangkan', 'delete') || authStore.can('slip_gaji', 'delete')"
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="s in filteredSubmissions"
                            :key="s.id"
                            class="transition-colors"
                            :class="selectedSubmissionIds.includes(s.id) ? 'bg-emerald-50/50' : 'hover:bg-slate-50'"
                        >
                            <td class="px-3 py-2.5 text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedSubmissionIds.includes(s.id)"
                                    @change="toggleSubmission(s.id)"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </td>
                            <td class="px-3 py-2.5 tabular-nums whitespace-nowrap font-semibold text-slate-800">
                                {{ formatTanggalId(s.tanggal_pengajuan) }}
                            </td>
                            <td class="px-3 py-2.5 font-mono font-bold text-sky-700 whitespace-nowrap">{{ s.pin || '-' }}</td>
                            <td class="px-3 py-2.5 font-semibold text-slate-900 whitespace-nowrap">{{ s.nama }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ s.jabatan }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ s.nama_kapal }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap">{{ formatTanggalId(s.tgl_join) }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap">{{ formatTanggalId(s.jatuh_tempo_cuti) }}</td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap">
                                {{
                                    s.jatuh_tempo_cuti_terakhir && (!s.tanggal_pengajuan || s.jatuh_tempo_cuti_terakhir <= s.tanggal_pengajuan)
                                        ? formatTanggalId(s.jatuh_tempo_cuti_terakhir)
                                        : '-'
                                }}
                            </td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap font-semibold">{{ s.lama_layar_bulan }} Bln</td>
                            <td class="px-3 py-2.5 text-center tabular-nums whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ s.total_cuti }} hr</span>
                                <span class="text-[10px] text-slate-400 ml-1">({{ s.hak_cuti }}+{{ s.extra_cuti_hari }})</span>
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatRupiah(s.upah_basic) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-600">
                                {{ formatRupiah(Math.round(s.upah_harian)) }}
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap text-amber-800 font-medium">
                                {{ formatRupiah(s.extra_cuti_nominal) }}
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap font-bold text-emerald-700">
                                {{ formatRupiah(s.cuti_diuangkan) }}
                            </td>
                            <td
                                v-if="authStore.can('cuti_diuangkan', 'delete') || authStore.can('slip_gaji', 'delete')"
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                <button
                                    type="button"
                                    @click="deleteSubmission(s)"
                                    title="Kembalikan ke daftar Siap Diajukan"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[11px] font-semibold cursor-pointer"
                                >
                                    <RotateCcw class="w-3.5 h-3.5" />
                                    Kembalikan
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!filteredSubmissions.length">
                            <td colspan="16" class="px-4 py-8 text-center text-xs text-slate-400">
                                Belum ada pengajuan cuti diuangkan. Pilih crew pada form di atas lalu klik <strong>Ajukan Cuti Diuangkan</strong>.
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

                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-end gap-2">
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
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Download, RotateCcw, SlidersHorizontal } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { authStore } from '@/stores/auth';

const todayStr = () => new Date().toISOString().slice(0, 10);

const tanggalRef = ref(todayStr());
const keterangan = ref('');
const submitting = ref(false);

const rows = ref([]);
const submissions = ref([]);
const armadaList = ref([]);
const jabatanRules = ref([]);

const pickerArmadaFilter = ref(0);
const pickerSearch = ref('');
const pickerTab = ref('eligible');
const selectedPickerIds = ref([]);

const subTanggalFilter = ref('');
const subArmadaFilter = ref(0);
const subSearch = ref('');
const selectedSubmissionIds = ref([]);

const showRulesModal = ref(false);
const rulesForm = ref([]);
const rulesSearch = ref('');
const rulesSaving = ref(false);
const rulesError = ref('');

const notice = ref('');
const errorMsg = ref('');

function formatTanggalId(dateStr) {
    if (!dateStr) return '-';
    const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return String(dateStr);
    return `${m[3]}-${m[2]}-${m[1]}`;
}

const armadaOptions = computed(() =>
    armadaList.value.map((a) => ({ value: a.id, label: a.nama || a.kode }))
);

// --- Bagian 1: Picker Crew Calon Pengajuan ---
const basePickerRows = computed(() => {
    const q = pickerSearch.value.trim().toLowerCase();
    return rows.value.filter((r) => {
        if (Number(pickerArmadaFilter.value) === -1) {
            if (r.armada_id) return false;
        } else if (pickerArmadaFilter.value && Number(r.armada_id || 0) !== Number(pickerArmadaFilter.value)) {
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

const eligibleRows = computed(() => basePickerRows.value.filter((r) => r.eligible));
const notEligibleRows = computed(() => basePickerRows.value.filter((r) => !r.eligible));

const displayPickerRows = computed(() => {
    if (pickerTab.value === 'eligible') return eligibleRows.value;
    if (pickerTab.value === 'not_eligible') return notEligibleRows.value;
    return basePickerRows.value;
});

const visiblePickerEligibleRows = computed(() => displayPickerRows.value.filter((r) => r.eligible));

const allVisiblePickerSelected = computed(
    () =>
        visiblePickerEligibleRows.value.length > 0 &&
        visiblePickerEligibleRows.value.every((r) => selectedPickerIds.value.includes(r.crew_id))
);

function togglePickerCrew(crewId) {
    const idx = selectedPickerIds.value.indexOf(crewId);
    if (idx >= 0) selectedPickerIds.value.splice(idx, 1);
    else selectedPickerIds.value.push(crewId);
}

function toggleAllVisiblePicker() {
    if (allVisiblePickerSelected.value) {
        const visibleSet = new Set(visiblePickerEligibleRows.value.map((r) => r.crew_id));
        selectedPickerIds.value = selectedPickerIds.value.filter((id) => !visibleSet.has(id));
    } else {
        selectedPickerIds.value = Array.from(
            new Set([...selectedPickerIds.value, ...visiblePickerEligibleRows.value.map((r) => r.crew_id)])
        );
    }
}

watch([pickerArmadaFilter, tanggalRef], () => {
    selectedPickerIds.value = [];
});

async function submitPengajuan() {
    if (!selectedPickerIds.value.length || !tanggalRef.value || submitting.value) return;
    submitting.value = true;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest('/api/payroll/cuti-diuangkan', {
            method: 'POST',
            body: JSON.stringify({
                tanggal_pengajuan: tanggalRef.value,
                crew_ids: selectedPickerIds.value,
                keterangan: keterangan.value || null,
            }),
        });
        notice.value = res.message || 'Pengajuan cuti diuangkan berhasil disimpan.';
        selectedPickerIds.value = [];
        keterangan.value = '';
        subTanggalFilter.value = tanggalRef.value;
        await load();
    } catch (e) {
        errorMsg.value = e?.message || 'Gagal menyimpan pengajuan cuti diuangkan.';
    } finally {
        submitting.value = false;
    }
}

// --- Bagian 2: Daftar Pengajuan yang Sudah Disimpan ---
const submissionDateOptions = computed(() => {
    const set = new Set(submissions.value.map((s) => s.tanggal_pengajuan).filter(Boolean));
    return Array.from(set).sort((a, b) => String(b).localeCompare(String(a)));
});

const filteredSubmissions = computed(() => {
    const q = subSearch.value.trim().toLowerCase();
    return submissions.value
        .filter((s) => {
            if (subTanggalFilter.value && s.tanggal_pengajuan !== subTanggalFilter.value) {
                return false;
            }
            if (Number(subArmadaFilter.value) === -1) {
                if (s.armada_id) return false;
            } else if (subArmadaFilter.value && Number(s.armada_id || 0) !== Number(subArmadaFilter.value)) {
                return false;
            }
            if (!q) return true;
            return (
                (s.nama || '').toLowerCase().includes(q) ||
                (s.pin || '').toLowerCase().includes(q) ||
                (s.nik || '').toLowerCase().includes(q) ||
                (s.jabatan || '').toLowerCase().includes(q) ||
                (s.nama_kapal || '').toLowerCase().includes(q)
            );
        })
        .slice()
        .sort((a, b) => {
            const pa = String(a.pin || '').trim();
            const pb = String(b.pin || '').trim();
            if (pa && !pb) return -1;
            if (!pa && pb) return 1;
            if (pa !== pb) return pa.localeCompare(pb, undefined, { numeric: true, sensitivity: 'base' });
            return (a.nama || '').localeCompare(b.nama || '');
        });
});

const selectedSubmissionRows = computed(() =>
    filteredSubmissions.value.filter((s) => selectedSubmissionIds.value.includes(s.id))
);

const allFilteredSubmissionsSelected = computed(
    () =>
        filteredSubmissions.value.length > 0 &&
        filteredSubmissions.value.every((s) => selectedSubmissionIds.value.includes(s.id))
);

function toggleSubmission(id) {
    const idx = selectedSubmissionIds.value.indexOf(id);
    if (idx >= 0) selectedSubmissionIds.value.splice(idx, 1);
    else selectedSubmissionIds.value.push(id);
}

function toggleAllFilteredSubmissions() {
    if (allFilteredSubmissionsSelected.value) {
        const visibleSet = new Set(filteredSubmissions.value.map((s) => s.id));
        selectedSubmissionIds.value = selectedSubmissionIds.value.filter((id) => !visibleSet.has(id));
    } else {
        selectedSubmissionIds.value = Array.from(
            new Set([...selectedSubmissionIds.value, ...filteredSubmissions.value.map((s) => s.id)])
        );
    }
}

watch([subTanggalFilter, subArmadaFilter], () => {
    selectedSubmissionIds.value = [];
});

const activeSubmissionRows = computed(() =>
    selectedSubmissionRows.value.length > 0 ? selectedSubmissionRows.value : filteredSubmissions.value
);

const submissionTotals = computed(() =>
    activeSubmissionRows.value.reduce(
        (acc, r) => {
            acc.extra += Number(r.extra_cuti_nominal || 0);
            acc.diuangkan += Number(r.cuti_diuangkan || 0);
            return acc;
        },
        { extra: 0, diuangkan: 0 }
    )
);

async function deleteSubmission(s) {
    if (!window.confirm(`Kembalikan pengajuan cuti diuangkan untuk ${s.nama} (${formatTanggalId(s.tanggal_pengajuan)}) ke daftar Siap Diajukan?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/cuti-diuangkan/${s.id}`, { method: 'DELETE' });
        notice.value = res.message || 'Pengajuan dikembalikan ke daftar Siap Diajukan.';
        selectedSubmissionIds.value = selectedSubmissionIds.value.filter((id) => id !== s.id);
        await load();
    } catch (e) {
        errorMsg.value = e?.message || 'Gagal mengembalikan data pengajuan.';
    }
}

async function exportExcelSmart() {
    const target = selectedSubmissionRows.value.length > 0 ? selectedSubmissionRows.value : filteredSubmissions.value;
    if (!target.length) return;
    const arm = armadaList.value.find((a) => Number(a.id) === Number(subArmadaFilter.value));
    const armadaLabel = Number(subArmadaFilter.value) === -1 ? 'HO' : arm ? (arm.nama || arm.kode).toUpperCase() : 'SEMUA ARMADA';
    const tglLabel = subTanggalFilter.value || (target.length === 1 ? target[0].tanggal_pengajuan : '');
    const suffix = selectedSubmissionRows.value.length > 0 ? '-terpilih' : '';
    const { exportCutiDiuangkanXlsx } = await import('@/utils/payrollExcel');
    await exportCutiDiuangkanXlsx(
        target,
        `pengajuan-cuti-diuangkan${suffix}-${tglLabel || todayStr()}.xlsx`,
        armadaLabel,
        tglLabel
    );
}

// --- Modal Pengaturan Extra Cuti per Jabatan ---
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
    }));
    showRulesModal.value = true;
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

async function load() {
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/cuti-diuangkan?tanggal=${encodeURIComponent(tanggalRef.value)}`);
        rows.value = res.rows || [];
        submissions.value = res.submissions || [];
        armadaList.value = res.armada || [];
        jabatanRules.value = res.jabatan_rules || [];
    } catch (e) {
        errorMsg.value = e?.message || 'Gagal memuat data cuti diuangkan.';
    }
}

onMounted(load);
</script>
