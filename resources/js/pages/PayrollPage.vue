<template>
    <div class="space-y-6">
        <div v-if="notice" class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-lg">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 px-3 py-2 rounded-lg">
            {{ errorMsg }}
        </div>

        <!-- SECTION 1: CUT OFF PENGGAJIAN -->
        <div v-if="section === 'slip'" class="space-y-6">
            <form
                v-if="authStore.can('slip_gaji', editingPeriodeId ? 'edit' : 'create')"
                ref="periodeFormRef"
                @submit.prevent="savePeriode"
                class="bg-white border rounded-xl p-4 space-y-3.5 scroll-mt-20"
                :class="editingPeriodeId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                        <input v-model="periodeForm.tanggal_mulai" type="date" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Selesai</label>
                        <input v-model="periodeForm.tanggal_selesai" type="date" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Periode Cut Off (Otomatis)</label>
                        <input
                            v-model="periodeForm.nama"
                            readonly
                            required
                            class="w-full px-3 h-[38px] rounded-lg border border-slate-200 bg-slate-50 text-sm font-semibold text-slate-800 cursor-default"
                        />
                    </div>
                </div>
                <div
                    v-if="duplicatePeriode"
                    class="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 px-3 py-2 rounded-lg"
                >
                    Periode cut off untuk tanggal tersebut sudah pernah dibuat (<strong>{{ duplicatePeriode.nama }}</strong>). Pilih rentang tanggal lain.
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <button
                        v-if="editingPeriodeId"
                        type="button"
                        @click="cancelEditPeriode"
                        class="px-4 h-[38px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="Boolean(duplicatePeriode) || !periodeForm.tanggal_mulai || !periodeForm.tanggal_selesai"
                        class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-sm font-semibold cursor-pointer whitespace-nowrap"
                    >
                        {{ editingPeriodeId ? 'Simpan Perubahan' : 'Buat Periode' }}
                    </button>
                </div>
            </form>

            <!-- Periode Cut Off -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Periode Cut Off Penggajian</h3>
                        <span class="text-[11px] text-slate-500">Tunjangan &amp; seluruh Potongan (Kasbon, BPJS, Klaim, Cuti) otomatis ditarik saat klik Hitung Slip Gaji</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                        <router-link
                            v-if="authStore.can('rekap_gaji', 'view')"
                            to="/penggajian/rekap"
                            class="px-3 h-[34px] inline-flex items-center rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold whitespace-nowrap"
                        >
                            Lihat Rekap Detail Slip Gaji →
                        </router-link>
                        <input
                            v-model="periodeSearch"
                            type="text"
                            placeholder="Cari periode / tanggal / status..."
                            class="w-full sm:w-60 px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                        />
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="p in paginatedPeriodes" :key="p.id" class="px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-sm text-slate-900">{{ p.nama }}</div>
                            <div class="text-xs text-slate-500 tabular-nums">{{ formatTanggalId(p.tanggal_mulai) }} s/d {{ formatTanggalId(p.tanggal_selesai) }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase"
                                :class="p.status === 'closed' ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-700'"
                            >
                                {{ p.status }}
                            </span>
                            <button
                                v-if="p.status === 'open' && !periodeHasSlips(p.id) && authStore.can('slip_gaji', 'create')"
                                @click="generate(p.id)"
                                class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer"
                            >
                                Hitung Slip Gaji
                            </button>
                            <button
                                v-else-if="p.status === 'open' && periodeHasSlips(p.id) && authStore.can('slip_gaji', 'create')"
                                type="button"
                                @click="generate(p.id)"
                                title="Auto-hitung aktif (otomatis terbarui saat ada perubahan di aplikasi). Klik untuk hitung ulang / refresh manual."
                                class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-700 text-xs font-semibold cursor-pointer"
                            >
                                Hitung Ulang
                            </button>
                            <button
                                v-if="p.status === 'open' && authStore.can('slip_gaji', 'edit')"
                                @click="closePeriode(p.id)"
                                class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold cursor-pointer"
                            >
                                Close & Kunci
                            </button>
                            <button
                                v-else-if="p.status === 'closed' && authStore.can('slip_gaji', 'edit')"
                                @click="reopenPeriode(p)"
                                class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-xs font-semibold cursor-pointer"
                            >
                                Buka Kunci
                            </button>
                            <button
                                v-if="p.status === 'open' && authStore.can('slip_gaji', 'edit')"
                                @click="editPeriode(p)"
                                title="Edit Periode Cut Off"
                                class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                            >
                                <Pencil class="w-4 h-4" />
                            </button>
                            <button
                                v-if="p.status === 'open' && authStore.can('slip_gaji', 'delete')"
                                @click="deletePeriode(p)"
                                title="Hapus Periode Cut Off"
                                class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <div v-if="!filteredPeriodes.length" class="px-5 py-6 text-center text-xs text-slate-400">
                        Tidak ada periode cut off yang cocok dengan pencarian.
                    </div>
                </div>
                <PaginationBar
                    v-if="filteredPeriodes.length > periodePerPage"
                    v-model:page="periodePage"
                    :total="filteredPeriodes.length"
                    :per-page="periodePerPage"
                />
            </div>
        </div>

        <!-- SECTION 1B: REKAP DETAIL GAJI SEMUA CREW -->
        <div v-if="section === 'rekap'" class="space-y-5">
            <!-- Ringkasan Total -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-medium text-slate-500 uppercase">Jumlah Crew</div>
                    <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ filteredRekapSlips.length }} Crew</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-medium text-emerald-700 uppercase">Total Pendapatan</div>
                    <div class="text-xl font-bold text-emerald-700 mt-1 tabular-nums">{{ formatRupiah(rekapSummary.pendapatan) }}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-medium text-rose-700 uppercase">Total Pengurang</div>
                    <div class="text-xl font-bold text-rose-700 mt-1 tabular-nums">{{ formatRupiah(rekapSummary.pengurang) }}</div>
                </div>
                <div class="bg-slate-900 text-white rounded-xl p-4">
                    <div class="text-[11px] font-medium text-slate-300 uppercase">Total Gaji Bersih</div>
                    <div class="text-xl font-bold mt-1 tabular-nums">{{ formatRupiah(rekapSummary.bersih) }}</div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap xl:flex-nowrap items-end justify-between gap-2.5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 flex-1 min-w-0 w-full">
                    <div class="min-w-0">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1 truncate">Cari PIN / NIK / Nama / Jabatan</label>
                        <input
                            v-model="rekapSearch"
                            type="text"
                            placeholder="Ketik PIN, NIK, atau nama..."
                            class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs"
                        />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1 truncate">Periode Cut Off</label>
                        <SearchableSelect
                            v-model="slipPeriodeFilter"
                            :options="periodeOptionsFull"
                            placeholder="Semua Periode"
                            :empty-value="''"
                            compact
                        />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1 truncate">Armada / HO</label>
                        <SearchableSelect
                            v-model="rekapArmadaFilter"
                            :options="armadaFilterOptions"
                            placeholder="Semua Armada / HO"
                            :empty-value="0"
                            compact
                        />
                    </div>
                </div>
                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 shrink-0">
                    <router-link
                        v-if="authStore.can('slip_gaji', 'view')"
                        to="/penggajian"
                        class="px-2.5 h-[34px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold whitespace-nowrap"
                    >
                        ← Cut Off Penggajian
                    </router-link>
                    <button
                        type="button"
                        @click="exportRekapExcelSmart"
                        :disabled="filteredRekapSlips.length === 0"
                        class="inline-flex items-center gap-1.5 px-2.5 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors whitespace-nowrap"
                        :class="
                            selectedRekapSlips.length > 0
                                ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                                : 'border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700'
                        "
                    >
                        <Download class="w-3.5 h-3.5 shrink-0" />
                        <span>
                            {{
                                selectedRekapSlips.length > 0
                                    ? `Export Excel Terpilih (${selectedRekapSlips.length})`
                                    : `Export Semua Excel (${filteredRekapSlips.length})`
                            }}
                        </span>
                    </button>
                    <button
                        type="button"
                        @click="printSlips(selectedRekapSlips.length > 0 ? selectedRekapSlips : filteredRekapSlips)"
                        :disabled="filteredRekapSlips.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        <Printer class="w-3.5 h-3.5 shrink-0" />
                        <span>
                            {{
                                selectedRekapSlips.length > 0
                                    ? `Cetak Slip Terpilih (${selectedRekapSlips.length})`
                                    : `Cetak Semua Slip (${filteredRekapSlips.length})`
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Tabel Detail Semua Crew -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Rincian Pendapatan & Pengurang per Crew</h3>
                        <p class="text-xs text-slate-500">Centang crew tertentu untuk <strong>Export Excel Terpilih</strong>, atau export semua / per crew.</p>
                    </div>
                    <div v-if="selectedRekapSlipIds.length" class="flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold tabular-nums">
                            {{ selectedRekapSlipIds.length }} crew terpilih
                        </span>
                        <button
                            type="button"
                            @click="selectedRekapSlipIds = []"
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
                                        :checked="allFilteredRekapSelected"
                                        @change="toggleAllFilteredRekap"
                                        title="Pilih semua crew yang tampil"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                </th>
                                <th class="px-4 py-3 w-56">Crew & Periode</th>
                                <th class="px-4 py-3">Rincian Pendapatan (Yang Didapat)</th>
                                <th class="px-4 py-3">Rincian Pengurang (Potongan)</th>
                                <th class="px-4 py-3 text-right w-40">Gaji Bersih</th>
                                <th class="px-4 py-3 text-right w-40">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr
                                v-for="s in filteredRekapSlips"
                                :key="s.id"
                                class="transition-colors"
                                :class="selectedRekapSlipIds.includes(s.id) ? 'bg-emerald-50/40' : 'hover:bg-slate-50/70'"
                            >
                                <td class="px-3 py-3 text-center align-top">
                                    <input
                                        type="checkbox"
                                        :checked="selectedRekapSlipIds.includes(s.id)"
                                        @change="toggleRekapSlip(s.id)"
                                        class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="font-semibold text-sm text-slate-900">{{ s.crew?.nama || '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        <span class="font-mono">{{ s.crew?.nik || '-' }}</span> · {{ s.crew?.jabatan?.nama || '-' }}
                                    </div>
                                    <div class="inline-block mt-1.5 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                        {{ s.periode?.nama || '-' }}
                                    </div>
                                    <div v-if="s.crew?.nama_bank || s.crew?.no_rekening" class="text-[10px] text-slate-400 mt-1">
                                        {{ s.crew?.nama_bank }} · {{ s.crew?.no_rekening }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="space-y-1">
                                        <div
                                            v-for="d in (s.details || []).filter((x) => x.jenis === 'pendapatan')"
                                            :key="d.id"
                                            class="flex items-center justify-between gap-4 border-b border-slate-100 pb-1 last:border-b-0"
                                        >
                                            <span class="text-slate-700">{{ formatKomponenLabel(d.komponen) }}</span>
                                            <span class="tabular-nums font-medium text-slate-900 whitespace-nowrap">{{ formatRupiah(d.nominal) }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-4 pt-1.5 border-t border-emerald-200 font-bold text-emerald-700">
                                            <span>Total Pendapatan</span>
                                            <span class="tabular-nums whitespace-nowrap">{{ formatRupiah(s.total_pendapatan) }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="space-y-1">
                                        <div
                                            v-for="d in (s.details || []).filter((x) => x.jenis === 'pengurang' && Number(x.nominal) > 0)"
                                            :key="d.id"
                                            class="flex items-center justify-between gap-4 border-b border-slate-100 pb-1 last:border-b-0"
                                        >
                                            <span class="text-slate-700">{{ formatKomponenLabel(d.komponen) }}</span>
                                            <span class="tabular-nums font-medium text-rose-700 whitespace-nowrap">{{ formatRupiah(d.nominal) }}</span>
                                        </div>
                                        <div
                                            v-if="!(s.details || []).some((x) => x.jenis === 'pengurang' && Number(x.nominal) > 0)"
                                            class="text-slate-400 italic pb-1"
                                        >
                                            Tidak ada potongan
                                        </div>
                                        <div class="flex items-center justify-between gap-4 pt-1.5 border-t border-rose-200 font-bold text-rose-700">
                                            <span>Total Pengurang</span>
                                            <span class="tabular-nums whitespace-nowrap">{{ formatRupiah(s.total_pengurang) }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-right">
                                    <div class="text-sm font-bold text-slate-900 tabular-nums">{{ formatRupiah(s.gaji_bersih) }}</div>
                                    <span
                                        class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                                        :class="s.status === 'final' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ s.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="exportCrewExcel(s)"
                                            title="Export Excel (CSV) rincian gaji crew ini"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-semibold cursor-pointer"
                                        >
                                            <Download class="w-3 h-3" />
                                            Excel
                                        </button>
                                        <button
                                            type="button"
                                            @click="selectedSlip = s"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-semibold cursor-pointer"
                                        >
                                            <Printer class="w-3 h-3" />
                                            Cetak
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredRekapSlips.length">
                                <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-400">
                                    Belum ada data slip gaji untuk filter ini. Silakan klik <strong>Hitung Slip Gaji</strong> di menu Cut Off Penggajian.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-if="filteredRekapSlips.length" class="bg-slate-900 text-white font-bold text-xs">
                            <tr>
                                <td colspan="2" class="px-4 py-3">GRAND TOTAL ({{ filteredRekapSlips.length }} Crew)</td>
                                <td class="px-4 py-3 text-right tabular-nums text-emerald-300">{{ formatRupiah(rekapSummary.pendapatan) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-rose-300">{{ formatRupiah(rekapSummary.pengurang) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-base">{{ formatRupiah(rekapSummary.bersih) }}</td>
                                <td class="px-4 py-3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 1C: REKAP TUNJANGAN SEMUA CREW -->
        <div v-if="section === 'rekap_tunjangan'" class="space-y-5">
            <!-- Ringkasan Total Tunjangan -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-medium text-slate-500 uppercase">Jumlah Crew</div>
                    <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ filteredRekapSlips.length }} Crew</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-medium text-sky-700 uppercase">Total Tunjangan Proyek</div>
                    <div class="text-xl font-bold text-sky-700 mt-1 tabular-nums">{{ formatRupiah(rekapTunjanganSummary.proyek) }}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-medium text-emerald-700 uppercase">Total Tunjangan Tambahan</div>
                    <div class="text-xl font-bold text-emerald-700 mt-1 tabular-nums">{{ formatRupiah(rekapTunjanganSummary.tambahan) }}</div>
                </div>
                <div class="bg-slate-900 text-white rounded-xl p-4">
                    <div class="text-[11px] font-medium text-slate-300 uppercase">Total Semua Tunjangan</div>
                    <div class="text-xl font-bold mt-1 tabular-nums">{{ formatRupiah(rekapTunjanganSummary.total) }}</div>
                </div>
            </div>

            <!-- Filter Bar Rekap Tunjangan -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap xl:flex-nowrap items-end justify-between gap-2.5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 flex-1 min-w-0 w-full">
                    <div class="min-w-0">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1 truncate">Cari PIN / NIK / Nama / Jabatan</label>
                        <input
                            v-model="rekapSearch"
                            type="text"
                            placeholder="Ketik PIN, NIK, atau nama..."
                            class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs"
                        />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1 truncate">Periode Cut Off</label>
                        <SearchableSelect
                            v-model="slipPeriodeFilter"
                            :options="periodeOptionsFull"
                            placeholder="Semua Periode"
                            :empty-value="''"
                            compact
                        />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1 truncate">Armada / HO</label>
                        <SearchableSelect
                            v-model="rekapArmadaFilter"
                            :options="armadaFilterOptions"
                            placeholder="Semua Armada / HO"
                            :empty-value="0"
                            compact
                        />
                    </div>
                </div>
                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 shrink-0">
                    <router-link
                        v-if="authStore.can('slip_gaji', 'view')"
                        to="/penggajian"
                        class="px-2.5 h-[34px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold whitespace-nowrap"
                    >
                        ← Cut Off Penggajian
                    </router-link>
                    <button
                        type="button"
                        @click="exportRekapTunjanganExcelSmart"
                        :disabled="filteredRekapSlips.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors whitespace-nowrap"
                        :class="
                            selectedRekapSlips.length > 0
                                ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                                : 'border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700'
                        "
                    >
                        <Download class="w-3.5 h-3.5 shrink-0" />
                        <span>
                            {{
                                selectedRekapSlips.length > 0
                                    ? `Export Excel Terpilih (${selectedRekapSlips.length})`
                                    : `Export Semua Excel (${filteredRekapSlips.length})`
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Tabel Rincian Tunjangan Semua Crew -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Rincian Tunjangan per Crew</h3>
                        <p class="text-xs text-slate-500">Centang crew tertentu untuk <strong>Export Excel Terpilih</strong>, atau export semua / per crew.</p>
                    </div>
                    <div v-if="selectedRekapSlipIds.length" class="flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold tabular-nums">
                            {{ selectedRekapSlipIds.length }} crew terpilih
                        </span>
                        <button
                            type="button"
                            @click="selectedRekapSlipIds = []"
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
                                        :checked="allFilteredRekapSelected"
                                        @change="toggleAllFilteredRekap"
                                        title="Pilih semua crew yang tampil"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                </th>
                                <th class="px-4 py-3 w-64">Crew &amp; Periode</th>
                                <th class="px-4 py-3">Rincian Tunjangan yang Didapat</th>
                                <th class="px-4 py-3 text-right w-44">Total Tunjangan</th>
                                <th class="px-4 py-3 text-right w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr
                                v-for="s in filteredRekapSlips"
                                :key="s.id"
                                class="transition-colors"
                                :class="selectedRekapSlipIds.includes(s.id) ? 'bg-emerald-50/40' : 'hover:bg-slate-50/70'"
                            >
                                <td class="px-3 py-3 text-center align-top">
                                    <input
                                        type="checkbox"
                                        :checked="selectedRekapSlipIds.includes(s.id)"
                                        @change="toggleRekapSlip(s.id)"
                                        class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="font-semibold text-sm text-slate-900">{{ s.crew?.nama || '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        <span class="font-mono">{{ s.crew?.pin || s.crew?.nik || '-' }}</span> · {{ s.crew?.jabatan?.nama || '-' }}
                                    </div>
                                    <div class="inline-block mt-1.5 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                        {{ s.periode?.nama || '-' }}
                                    </div>
                                    <div v-if="s.crew?.nama_bank || s.crew?.no_rekening" class="text-[10px] text-slate-400 mt-1">
                                        {{ s.crew?.nama_bank }} · {{ s.crew?.no_rekening }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="space-y-1">
                                        <div
                                            v-for="d in slipTunjanganItems(s)"
                                            :key="d.id"
                                            class="flex items-center justify-between gap-4 border-b border-slate-100 pb-1 last:border-b-0"
                                        >
                                            <span class="text-slate-700">{{ formatKomponenLabel(d.komponen) }}</span>
                                            <span class="tabular-nums font-medium text-slate-900 whitespace-nowrap">{{ formatRupiah(d.nominal) }}</span>
                                        </div>
                                        <div v-if="!slipTunjanganItems(s).length" class="text-slate-400 italic">
                                            Tidak ada tunjangan pada periode ini
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right align-top">
                                    <div class="text-sm font-bold text-emerald-700 tabular-nums">
                                        {{ formatRupiah(slipTotalTunjangan(s)) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right align-top whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="exportCrewTunjanganExcel(s)"
                                        title="Export Excel tunjangan crew ini"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-semibold cursor-pointer"
                                    >
                                        <Download class="w-3 h-3" />
                                        Excel
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!filteredRekapSlips.length">
                                <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-400">
                                    Belum ada data tunjangan untuk filter ini. Silakan klik <strong>Hitung Slip Gaji</strong> di menu Cut Off Penggajian.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-if="filteredRekapSlips.length" class="bg-slate-900 text-white font-bold text-xs">
                            <tr>
                                <td colspan="2" class="px-4 py-3">GRAND TOTAL ({{ filteredRekapSlips.length }} Crew)</td>
                                <td class="px-4 py-3 text-right tabular-nums text-sky-300">
                                    Proyek: {{ formatRupiah(rekapTunjanganSummary.proyek) }} · Tambahan: {{ formatRupiah(rekapTunjanganSummary.tambahan) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-base text-emerald-300">{{ formatRupiah(rekapTunjanganSummary.total) }}</td>
                                <td class="px-4 py-3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 2: TUNJANGAN CREW (GAJI POKOK & UPAH HARIAN DISABLED) -->
        <div v-if="section === 'tunjangan'" class="space-y-5">
            <!-- Panel Pengajuan Tunjangan (Menunggu ACC / Perlu Revisi) -->
            <div v-if="pendingTunjanganCrews.length > 0" class="bg-white border border-amber-200 rounded-xl overflow-hidden">
                <div class="px-4 py-3 bg-amber-50/80 border-b border-amber-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-amber-900">
                            Pengajuan Perubahan Tunjangan ({{ pendingTunjanganCrews.length }} Crew)
                        </h3>
                        <p class="text-[11px] text-amber-800/80">
                            Sebelum di-ACC Admin, Rekap &amp; Slip Gaji tetap menggunakan tunjangan yang sudah di-ACC sebelumnya.
                        </p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-3 py-2 whitespace-nowrap">PIN / Crew</th>
                                <th class="px-3 py-2 whitespace-nowrap">Diinput Oleh</th>
                                <th class="px-3 py-2">Tunjangan Diajukan</th>
                                <th class="px-3 py-2 whitespace-nowrap">Status</th>
                                <th class="px-3 py-2 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="c in pendingTunjanganCrews" :key="c.id" class="hover:bg-slate-50">
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ c.nama }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ c.pin || '-' }} · {{ c.jabatan || '-' }}</div>
                                </td>
                                <td class="px-3 py-2 text-slate-600 whitespace-nowrap">{{ c.tunjangan_submitted_by_name || '-' }}</td>
                                <td class="px-3 py-2 text-[11px] text-slate-700 space-y-0.5">
                                    <div>
                                        Proyek: <strong>{{ formatRupiah(c.tunjangan_pending_payload?.tunjangan_proyek || 0) }}</strong>
                                        <span v-if="Number(c.tunjangan_pending_payload?.tunjangan_opr || 0) > 0">
                                            · OPR (T25): <strong>{{ formatRupiah(c.tunjangan_pending_payload?.tunjangan_opr || 0) }}</strong>
                                        </span>
                                    </div>
                                    <div v-if="(c.tunjangan_pending_payload?.tunjangan_tambahan || []).length" class="text-slate-500">
                                        {{ (c.tunjangan_pending_payload?.tunjangan_tambahan || []).filter((x) => x.is_active !== false).map((x) => `${x.nama}: ${formatRupiah(x.nominal)}`).join(' · ') }}
                                    </div>
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap">
                                    <span
                                        v-if="c.tunjangan_approval_status === 'revision'"
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700"
                                    >
                                        Perlu Revisi
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700"
                                    >
                                        Menunggu ACC
                                    </span>
                                    <div v-if="c.tunjangan_approval_note" class="text-[10px] text-rose-600 mt-0.5 max-w-[200px] whitespace-normal">
                                        {{ c.tunjangan_approval_note }}
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="selectCrewSetting(c)"
                                            class="px-2 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 text-[11px] font-semibold cursor-pointer"
                                        >
                                            Lihat
                                        </button>
                                        <template v-if="canApproveTunjangan">
                                            <button
                                                type="button"
                                                @click="approveCrewTunjangan(c)"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-semibold cursor-pointer"
                                            >
                                                ACC &amp; Simpan
                                            </button>
                                            <button
                                                type="button"
                                                @click="reviseCrewTunjangan(c)"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-[11px] font-semibold cursor-pointer"
                                            >
                                                Revisi
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid lg:grid-cols-3 gap-6">
            <!-- Daftar Crew -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col">
                <div class="p-3.5 border-b border-slate-200 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <div class="font-semibold text-sm text-slate-900">Pilih Crew</div>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="exportMasterTunjanganExcel"
                                :disabled="crewSettings.length === 0"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-sky-300 bg-sky-50 hover:bg-sky-100 disabled:opacity-50 text-sky-800 text-[11px] font-semibold cursor-pointer"
                            >
                                <Download class="w-3.5 h-3.5" />
                                Export Excel
                            </button>
                            <button
                                v-if="!authStore.user?.is_admin && (authStore.can('master_tunjangan', 'create') || authStore.can('master_tunjangan', 'edit') || authStore.can('slip_gaji', 'edit'))"
                                type="button"
                                @click="openImportTunjanganModal"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[11px] font-semibold cursor-pointer"
                            >
                                <FileSpreadsheet class="w-3.5 h-3.5" />
                                Import Excel
                            </button>
                        </div>
                    </div>
                    <input
                        v-model="crewSettingSearch"
                        type="text"
                        placeholder="Cari PIN / NIK / nama crew..."
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                    />
                </div>
                <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                    <div
                        v-for="c in filteredCrewSettings"
                        :key="c.id"
                        @click="selectCrewSetting(c)"
                        class="p-3.5 cursor-pointer transition-colors"
                        :class="selectedCrewSetting?.id === c.id ? 'bg-sky-50 border-l-4 border-sky-600' : 'hover:bg-slate-50'"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-medium text-sm text-slate-900 truncate">{{ c.nama }}</div>
                            <span
                                v-if="c.tunjangan_approval_status === 'pending'"
                                class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold bg-amber-100 text-amber-700 whitespace-nowrap"
                            >
                                Menunggu ACC
                            </span>
                            <span
                                v-else-if="c.tunjangan_approval_status === 'revision'"
                                class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold bg-rose-100 text-rose-700 whitespace-nowrap"
                            >
                                Revisi
                            </span>
                            <span v-else class="font-mono text-[10px] text-slate-500">{{ c.pin || c.nik || '-' }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5 flex items-center justify-between">
                            <span>{{ c.jabatan }}</span>
                            <span class="tabular-nums font-semibold text-slate-700">{{ formatRupiah(c.gaji_pokok) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Tunjangan Crew Terpilih -->
            <div v-if="selectedCrewSetting" class="lg:col-span-2 bg-white border border-slate-200 rounded-xl p-5 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ selectedCrewSetting.nama }}</h3>
                        <p class="text-xs text-slate-500">{{ selectedCrewSetting.pin || '-' }} · {{ selectedCrewSetting.jabatan }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-if="canApproveTunjangan && selectedCrewSetting.tunjangan_approval_status !== 'approved'">
                            <button
                                type="button"
                                @click="approveCrewTunjangan(selectedCrewSetting)"
                                class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer"
                            >
                                ACC &amp; Simpan Pengajuan
                            </button>
                            <button
                                type="button"
                                @click="reviseCrewTunjangan(selectedCrewSetting)"
                                class="px-3 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold cursor-pointer"
                            >
                                Revisi
                            </button>
                        </template>
                        <button
                            v-else-if="canApproveTunjangan && selectedCrewSetting.tunjangan_approval_status === 'approved'"
                            type="button"
                            @click="reviseCrewTunjangan(selectedCrewSetting)"
                            class="px-3.5 py-2 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-xs font-semibold cursor-pointer"
                        >
                            Minta Revisi
                        </button>
                        <button
                            v-if="!authStore.user?.is_admin && !isPendingTunjanganLock && (authStore.can('master_tunjangan', 'create') || authStore.can('master_tunjangan', 'edit') || authStore.can('slip_gaji', 'edit'))"
                            @click="saveCrewMaster"
                            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer"
                        >
                            Ajukan Tunjangan
                        </button>
                        <span
                            v-else-if="isPendingTunjanganLock"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold"
                        >
                            Menunggu ACC Admin
                        </span>
                    </div>
                </div>

                <div
                    v-if="authStore.user?.is_admin"
                    class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 text-xs"
                >
                    <strong>Mode Review Admin:</strong> Admin hanya dapat melakukan <strong>ACC &amp; Simpan</strong> atau <strong>Minta Revisi</strong>. Penambahan &amp; perubahan tunjangan dilakukan oleh Pegawai.
                </div>
                <div
                    v-else-if="!canApproveTunjangan && selectedCrewSetting.tunjangan_approval_status === 'approved' && (isProyekLocked || isOprLocked || hasLockedTambahan)"
                    class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 text-xs"
                >
                    <strong>Info Kunci Tunjangan:</strong> Tunjangan yang sudah terisi &amp; di-ACC terkunci (tidak dapat diubah kecuali diminta revisi oleh Admin). Kolom yang masih kosong atau <strong>Tambah Tunjangan Lain</strong> tetap dapat diisi lalu klik <strong>Ajukan Tunjangan</strong>.
                </div>
                <div
                    v-else-if="selectedCrewSetting.tunjangan_approval_status === 'pending'"
                    class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs"
                >
                    <strong>Menunggu ACC Admin:</strong> Perubahan tunjangan di bawah ini sedang diajukan oleh <strong>{{ selectedCrewSetting.tunjangan_submitted_by_name || 'Pegawai' }}</strong>. Selama belum di-ACC, Rekap Tunjangan &amp; Slip Gaji tetap memakai data yang sudah di-ACC sebelumnya.
                </div>
                <div
                    v-else-if="selectedCrewSetting.tunjangan_approval_status === 'revision'"
                    class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs"
                >
                    <strong>Perlu Revisi dari Admin:</strong> {{ selectedCrewSetting.tunjangan_approval_note || 'Silakan perbaiki lalu ajukan ulang.' }}
                </div>

                <!-- 1. Gaji Pokok & Upah Harian (Disabled / Read-Only) -->
                <div class="grid sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Gaji Pokok (Read-Only)</label>
                        <input
                            :value="formatRupiah(selectedCrewSetting.gaji_pokok)"
                            type="text"
                            disabled
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-100 text-slate-600 text-sm font-semibold tabular-nums cursor-not-allowed"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Upah Harian (Gaji Pokok ÷ 30)</label>
                        <input
                            :value="`${formatRupiah(Math.round((selectedCrewSetting.gaji_pokok || 0) / 30))} / hari`"
                            type="text"
                            disabled
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-100 text-slate-600 text-sm font-semibold tabular-nums cursor-not-allowed"
                        />
                    </div>
                </div>

                <!-- 2. Tunjangan Proyek / Bulan (Per Crew) -->
                <div class="border border-sky-200 bg-sky-50/50 rounded-xl p-4 space-y-3">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wide text-sky-900">Tunjangan Proyek / Bulan (Per Crew)</h4>
                        <p class="text-[11px] text-slate-600">
                            Berlaku tetap untuk semua periode — nominal 1 bulan dibagi <strong>30 × hari kerja</strong>.
                        </p>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tunjangan Proyek / Bulan (Rp)</label>
                            <input
                                v-model.number="masterForm.tunjangan_proyek"
                                :disabled="isProyekLocked"
                                type="number"
                                min="0"
                                step="1000"
                                placeholder="mis. 1500000"
                                class="w-full px-3 py-2 rounded-lg border border-sky-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed text-sm font-semibold text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tarif Harian (÷ 30)</label>
                            <div class="px-3 py-2 rounded-lg border border-sky-100 bg-white text-sm font-semibold text-slate-700 text-right tabular-nums">
                                {{ formatRupiah(Math.round((Number(masterForm.tunjangan_proyek) || 0) / 30)) }} / hr
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2b. Tunjangan OPR (T25) / Bulan (Khusus Per Crew: HO & Proyek, ÷ 25) -->
                <div class="border border-indigo-200 bg-indigo-50/40 rounded-xl p-4 space-y-3">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wide text-indigo-900">Tunjangan OPR (T25) — Khusus Per Crew</h4>
                        <p class="text-[11px] text-slate-600">
                            Khusus crew yang memiliki Tunjangan OPR (T25). Berlaku <strong>baik di HO maupun di Proyek</strong> — nominal 1 bulan dibagi <strong>25 × hari kerja</strong> (hadir Proyek + HO approved periode ini:
                            <strong class="tabular-nums">{{ selectedCrewSetting.absensi_summary?.total_hari_opr || 0 }} / 25 hari</strong>).
                        </p>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tunjangan OPR (T25) / Bulan (Rp)</label>
                            <input
                                v-model.number="masterForm.tunjangan_opr"
                                :disabled="isOprLocked"
                                type="number"
                                min="0"
                                step="1000"
                                placeholder="0 (kosongkan jika tidak dapat)"
                                class="w-full px-3 py-2 rounded-lg border border-indigo-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed text-sm font-semibold text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tarif Harian (÷ 25)</label>
                            <div class="px-3 py-2 rounded-lg border border-indigo-100 bg-white text-sm font-semibold text-slate-700 text-right tabular-nums">
                                {{ formatRupiah(Math.round((Number(masterForm.tunjangan_opr) || 0) / 25)) }} / hr
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">
                                Estimasi ({{ selectedCrewSetting.absensi_summary?.total_hari_opr || 0 }} hr HO + Proyek)
                            </label>
                            <div class="px-3 py-2 rounded-lg border border-emerald-200 bg-emerald-50/70 text-sm font-bold text-emerald-700 text-right tabular-nums">
                                {{ formatRupiah(Math.round(((Number(masterForm.tunjangan_opr) || 0) / 25) * (selectedCrewSetting.absensi_summary?.total_hari_opr || 0))) }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Tunjangan Kinerja, Tunjangan Komunikasi & Tunjangan Lain -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wide text-slate-700">Tunjangan Kinerja, Komunikasi & Tunjangan Lain</h4>
                            <p class="text-[11px] text-slate-500">Masukkan nominal 1 bulan — otomatis dihitung <strong>÷ 30 × hari kerja</strong> (hanya didapat saat bekerja; cuti/tidak hadir tidak mendapat tunjangan).</p>
                        </div>
                        <button
                            v-if="!authStore.user?.is_admin && !isPendingTunjanganLock"
                            type="button"
                            @click="addCustomTunjangan"
                            class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                        >
                            Tambah Tunjangan Lain
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="(tt, idx) in masterForm.tunjangan_tambahan"
                            :key="idx"
                            class="grid sm:grid-cols-12 gap-2 items-center p-2.5 rounded-lg border border-slate-200 bg-slate-50/60"
                        >
                            <div class="sm:col-span-1 flex justify-center">
                                <input v-model="tt.is_active" :disabled="isTambahanItemLocked(tt)" type="checkbox" title="Aktif" class="rounded cursor-pointer disabled:cursor-not-allowed" />
                            </div>
                            <div class="sm:col-span-4">
                                <input
                                    v-model="tt.nama"
                                    :disabled="isTambahanItemLocked(tt)"
                                    required
                                    placeholder="Nama Tunjangan"
                                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 text-xs font-medium"
                                />
                            </div>
                            <div class="sm:col-span-3">
                                <input
                                    v-model.number="tt.nominal"
                                    :disabled="isTambahanItemLocked(tt)"
                                    type="number"
                                    min="0"
                                    required
                                    placeholder="Nominal 1 Bulan (Rp)"
                                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white disabled:bg-slate-100 disabled:text-slate-500 text-xs text-right tabular-nums"
                                />
                            </div>
                            <div class="sm:col-span-3 flex items-center">
                                <span class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-sky-50 border border-sky-200 text-[11px] font-medium text-sky-700 w-full justify-center tabular-nums">
                                    ÷ 30 × Hari Kerja
                                </span>
                            </div>
                            <div class="sm:col-span-1 flex justify-end">
                                <button
                                    v-if="!isTambahanItemLocked(tt)"
                                    type="button"
                                    @click="masterForm.tunjangan_tambahan.splice(idx, 1)"
                                    title="Hapus tunjangan"
                                    class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                        <div v-if="!masterForm.tunjangan_tambahan.length" class="p-4 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-lg">
                            Belum ada tunjangan tambahan. Klik <strong>Tambah Tunjangan Lain</strong>.
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>

        <!-- SECTION 2B: UANG MAKAN (DARAT & LAUT PER LOKASI) -->
        <div v-if="section === 'uang_makan'" class="space-y-4">
            <form
                ref="uangMakanFormRef"
                v-if="authStore.can('uang_makan', editingUangMakanId ? 'edit' : 'create') || authStore.can('slip_gaji', editingUangMakanId ? 'edit' : 'create')"
                @submit.prevent="saveUangMakan"
                class="bg-white border rounded-xl p-4 space-y-4 scroll-mt-20"
                :class="editingUangMakanId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div v-if="editingUangMakanId" class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <span class="text-xs font-semibold text-sky-700">
                        Mode Edit Uang Makan — {{ editingUangMakanCrewName }}
                    </span>
                    <button
                        type="button"
                        @click="cancelEditUangMakan"
                        class="text-xs font-medium text-slate-500 hover:text-slate-700 cursor-pointer"
                    >
                        Batal Edit
                    </button>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Input Uang Makan Crew (Darat & Laut per Lokasi)</h3>
                        <p class="text-xs text-slate-500">Terpisah dari Cut Off Penggajian. Crew HO tidak mendapat uang makan (kecuali jabatan <strong>Site Engineer</strong> &amp; <strong>Site Engineer Manager</strong>).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="setUangMakanShortcut('1_15')" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">Tgl 1–15</button>
                        <button type="button" @click="setUangMakanShortcut('16_end')" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">Tgl 16–Akhir Bln</button>
                        <button type="button" @click="setUangMakanShortcut('full')" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium cursor-pointer">1 Bulan</button>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-start">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Dari Tanggal</label>
                        <input
                            v-model="uangMakanForm.tanggal_mulai"
                            @change="onUangMakanDateChange"
                            type="date"
                            required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white h-[38px]"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                        <input
                            v-model="uangMakanForm.tanggal_selesai"
                            @change="syncUangMakanDays"
                            type="date"
                            required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white h-[38px]"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Uang Makan</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button
                                type="button"
                                @click="uangMakanForm.jenis = 'darat'"
                                class="h-[38px] rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                                :class="
                                    uangMakanForm.jenis === 'darat'
                                        ? 'border-emerald-600 bg-emerald-50 text-emerald-800'
                                        : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'
                                "
                            >
                                Darat
                            </button>
                            <button
                                type="button"
                                @click="uangMakanForm.jenis = 'laut'"
                                class="h-[38px] rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                                :class="
                                    uangMakanForm.jenis === 'laut'
                                        ? 'border-sky-600 bg-sky-50 text-sky-800'
                                        : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'
                                "
                            >
                                Laut
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Lokasi ({{ uangMakanForm.jenis === 'laut' ? 'Tarif Laut' : 'Tarif Darat' }})</label>
                        <SearchableSelect
                            v-model="uangMakanForm.proyek_status_id"
                            :options="uangMakanLokasiOptions"
                            placeholder="-- Pilih Lokasi --"
                            :empty-value="null"
                        />
                        <div v-if="selectedUangMakanLokasi" class="text-[10px] mt-1 tabular-nums">
                            <span v-if="selectedUangMakanTarif > 0" class="text-sky-700 font-semibold">
                                Tarif: {{ formatRupiah(selectedUangMakanTarif) }}/hr
                            </span>
                            <span v-else class="text-amber-700 font-medium">
                                Tarif masih Rp 0. Atur di <router-link to="/proyek" class="underline font-semibold">Master Proyek</router-link>.
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Jumlah Hari</label>
                        <input
                            v-model.number="uangMakanForm.jumlah_hari"
                            type="number"
                            min="1"
                            max="62"
                            required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm h-[38px] tabular-nums"
                        />
                        <div class="text-[10px] text-emerald-700 font-semibold mt-1 tabular-nums">
                            {{ formatRupiah(uangMakanTotalPreview) }} / crew
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan (opsional)</label>
                        <input
                            v-model="uangMakanForm.keterangan"
                            placeholder="Catatan..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm h-[38px]"
                        />
                    </div>
                </div>

                <!-- Filter Armada & Tabel Checklist Pilih Crew (Siap 50–200+ Crew) -->
                <div class="border-t border-slate-100 pt-3 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-slate-700">Pilih Crew</span>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums"
                                :class="uangMakanForm.crew_ids.length ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-500'"
                            >
                                {{ uangMakanForm.crew_ids.length }} dipilih
                            </span>
                            <span class="text-[11px] text-slate-400 tabular-nums">
                                ({{ filteredUangMakanPickerCrews.length }} / {{ crewSettings.length }} crew)
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="min-w-[190px]">
                                <SearchableSelect
                                    v-model="uangMakanArmadaFilter"
                                    :options="armadaFilterOptions"
                                    placeholder="Semua Armada (Semua Crew)"
                                    :empty-value="0"
                                    compact
                                />
                            </div>
                            <input
                                v-model="uangMakanCrewSearch"
                                type="text"
                                placeholder="Cari PIN / NIK / nama / jabatan..."
                                class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs w-full sm:w-48"
                            />
                            <button
                                type="button"
                                @click="uangMakanOnlySelected = !uangMakanOnlySelected"
                                class="px-2.5 py-1.5 rounded-lg border text-xs font-medium cursor-pointer transition-colors"
                                :class="
                                    uangMakanOnlySelected
                                        ? 'border-sky-600 bg-sky-50 text-sky-700'
                                        : 'border-slate-300 text-slate-600 hover:bg-slate-50'
                                "
                            >
                                Hanya Terpilih
                            </button>
                            <button
                                v-if="uangMakanForm.crew_ids.length"
                                type="button"
                                @click="uangMakanForm.crew_ids = []"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                Kosongkan
                            </button>
                            <button
                                v-if="editingUangMakanId"
                                type="button"
                                @click="cancelEditUangMakan"
                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="!uangMakanForm.tanggal_mulai || !uangMakanForm.tanggal_selesai || uangMakanForm.crew_ids.length === 0 || !uangMakanForm.proyek_status_id || selectedUangMakanTarif <= 0"
                                class="px-4 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                            >
                                {{ editingUangMakanId ? 'Simpan Perubahan' : `Simpan Uang Makan (${uangMakanForm.crew_ids.length} Crew)` }}
                            </button>
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="max-h-72 overflow-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="px-3 py-2 w-10 text-center">
                                            <input
                                                type="checkbox"
                                                :checked="allFilteredUangMakanSelected"
                                                @change="toggleAllFilteredUangMakan"
                                                title="Pilih semua yang tampil"
                                                class="rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                            />
                                        </th>
                                        <th class="px-3 py-2">NIK</th>
                                        <th class="px-3 py-2">Nama Crew</th>
                                        <th class="px-3 py-2">Jabatan</th>
                                        <th class="px-3 py-2">Armada</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="c in filteredUangMakanPickerCrews"
                                        :key="c.id"
                                        @click="!uangMakanUsedCrewIdsForCurrentRange.has(c.id) && toggleUangMakanCrew(c.id)"
                                        class="transition-colors"
                                        :class="
                                            uangMakanUsedCrewIdsForCurrentRange.has(c.id)
                                                ? 'bg-slate-50/80 opacity-60 cursor-not-allowed'
                                                : uangMakanForm.crew_ids.includes(c.id)
                                                    ? 'bg-sky-50/80 cursor-pointer'
                                                    : 'hover:bg-slate-50 cursor-pointer'
                                        "
                                    >
                                        <td class="px-3 py-2 text-center" @click.stop>
                                            <input
                                                type="checkbox"
                                                :checked="uangMakanForm.crew_ids.includes(c.id)"
                                                :disabled="uangMakanUsedCrewIdsForCurrentRange.has(c.id)"
                                                @change="toggleUangMakanCrew(c.id)"
                                                class="rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer disabled:cursor-not-allowed"
                                            />
                                        </td>
                                        <td class="px-3 py-2 font-mono text-slate-600 whitespace-nowrap">{{ c.nik || '-' }}</td>
                                        <td class="px-3 py-2 font-medium text-slate-900 whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <span>{{ c.nama }}</span>
                                                <span
                                                    v-if="uangMakanUsedCrewIdsForCurrentRange.has(c.id)"
                                                    class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-semibold"
                                                >
                                                    Sudah Diajukan
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-slate-500 whitespace-nowrap">{{ c.jabatan || '-' }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span
                                                v-if="c.armada_kode"
                                                class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]"
                                            >
                                                {{ c.armada_kode }} — {{ c.armada_nama }}
                                            </span>
                                            <span v-else class="text-slate-400">Rumah / HO</span>
                                        </td>
                                    </tr>
                                    <tr v-if="!filteredUangMakanPickerCrews.length">
                                        <td colspan="5" class="px-3 py-6 text-center text-slate-400">
                                            Crew tidak ditemukan untuk filter ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 space-y-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Daftar Uang Makan Crew</h3>
                        <p class="text-xs text-slate-500">Pembayaran terpisah dari Cut Off Penggajian (2 mingguan atau 1 bulan penuh).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            v-model="uangMakanListSearch"
                            type="text"
                            placeholder="Cari PIN / nama / NIK..."
                            class="w-full sm:w-44 h-[34px] px-3 rounded-lg border border-slate-300 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                        <div class="w-full sm:w-44">
                            <SearchableSelect
                                v-model="uangMakanListArmadaFilter"
                                :options="armadaFilterOptions"
                                placeholder="Semua Armada / HO"
                                :empty-value="0"
                                compact
                            />
                        </div>
                        <div class="w-full sm:w-48">
                            <SearchableSelect
                                v-model="uangMakanTransferToCrewId"
                                :options="uangMakanTransferOptions"
                                placeholder="Ditransfer ke (Masing-masing)"
                                :empty-value="0"
                                compact
                            />
                        </div>
                        <div
                            v-if="uangMakanTransferToCrewId"
                            class="inline-flex items-center gap-1.5 shrink-0"
                        >
                            <div class="inline-flex items-center rounded-lg border border-slate-300 bg-slate-100 p-0.5 h-[34px] text-[11px] font-semibold">
                                <button
                                    type="button"
                                    @click="uangMakanTransferMode = 'full'"
                                    class="px-2.5 h-full rounded-md transition-colors cursor-pointer whitespace-nowrap"
                                    :class="uangMakanTransferMode === 'full' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                >
                                    Transfer Semua
                                </button>
                                <button
                                    type="button"
                                    @click="uangMakanTransferMode = 'split'"
                                    class="px-2.5 h-full rounded-md transition-colors cursor-pointer whitespace-nowrap"
                                    :class="uangMakanTransferMode === 'split' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                >
                                    Potong Titipan
                                </button>
                            </div>
                            <input
                                v-if="uangMakanTransferMode === 'split'"
                                v-model.number="uangMakanTransferPerHari"
                                type="number"
                                min="1000"
                                step="1000"
                                placeholder="Rp/hr"
                                title="Nominal per hari yang dipotong dari crew lain untuk dititipkan ke penerima terpilih"
                                class="w-28 h-[34px] px-2.5 rounded-lg border border-sky-300 bg-sky-50/40 text-xs tabular-nums focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                            />
                        </div>
                        <input
                            v-model="uangMakanBulanFilter"
                            type="month"
                            class="h-[34px] px-3 rounded-lg border border-slate-300 text-xs bg-white text-slate-700"
                        />
                        <button
                            v-if="uangMakanBulanFilter || uangMakanListArmadaFilter || uangMakanTransferToCrewId || uangMakanListSearch.trim()"
                            type="button"
                            @click="uangMakanBulanFilter = ''; uangMakanListArmadaFilter = 0; uangMakanTransferToCrewId = 0; uangMakanTransferMode = 'full'; uangMakanTransferPerHari = 20000; uangMakanListSearch = ''"
                            class="h-[34px] px-2.5 rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Reset Filter
                        </button>
                        <button
                            v-if="selectedUangMakanList.length > 0 && (authStore.can('uang_makan', 'delete') || authStore.can('slip_gaji', 'delete'))"
                            type="button"
                            @click="bulkDeleteSelectedUangMakan"
                            class="inline-flex items-center gap-1.5 h-[34px] px-3 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold cursor-pointer transition-colors"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                            Hapus Terpilih ({{ selectedUangMakanList.length }})
                        </button>
                        <button
                            v-if="selectedUangMakanList.length > 0"
                            type="button"
                            @click="selectedUangMakanIds = []"
                            class="h-[34px] px-2.5 rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Kosongkan ({{ selectedUangMakanList.length }})
                        </button>
                        <button
                            type="button"
                            @click="exportUangMakanExcel"
                            :disabled="filteredUangMakanList.length === 0"
                            class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors"
                            :class="
                                selectedUangMakanList.length > 0
                                    ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                                    : 'border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700'
                            "
                        >
                            <Download class="w-3.5 h-3.5" />
                            <span>
                                {{
                                    selectedUangMakanList.length > 0
                                        ? `Export Excel Terpilih (${selectedUangMakanList.length})`
                                        : `Export Excel Semua (${filteredUangMakanList.length})`
                                }}
                            </span>
                        </button>
                        <span class="text-xs text-slate-500 tabular-nums">
                            {{ filteredUangMakanList.length }}/{{ uangMakanList.length }} data
                        </span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-3 py-2.5 w-10 text-center">
                                    <input
                                        type="checkbox"
                                        :checked="allFilteredUangMakanListSelected"
                                        @change="toggleAllFilteredUangMakanList"
                                        title="Pilih semua baris yang tampil"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                </th>
                                <th class="px-4 py-2.5">Rentang Tanggal</th>
                                <th class="px-4 py-2.5">Crew</th>
                                <th class="px-4 py-2.5">Jenis</th>
                                <th class="px-4 py-2.5">Lokasi</th>
                                <th class="px-4 py-2.5 text-right">Tarif</th>
                                <th class="px-4 py-2.5 text-center">Hari</th>
                                <th class="px-4 py-2.5 text-right">Total</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                                <th v-if="authStore.can('uang_makan', 'edit') || authStore.can('uang_makan', 'delete') || authStore.can('slip_gaji', 'edit') || authStore.can('slip_gaji', 'delete')" class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="um in paginatedUangMakanList"
                                :key="um.id"
                                class="transition-colors"
                                :class="selectedUangMakanIds.includes(um.id) ? 'bg-emerald-50/40' : 'hover:bg-slate-50'"
                            >
                                <td class="px-3 py-2.5 text-center">
                                    <input
                                        type="checkbox"
                                        :checked="selectedUangMakanIds.includes(um.id)"
                                        @change="toggleUangMakanRow(um.id)"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-xs tabular-nums whitespace-nowrap">
                                    <div class="font-medium text-slate-800">{{ formatTanggalId(um.tanggal_mulai) }} s/d {{ formatTanggalId(um.tanggal_selesai) }}</div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900">{{ um.crew?.nama || '-' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        <span class="font-mono text-sky-700">{{ um.crew?.pin || '-' }}</span>
                                        · {{ um.crew?.armada ? (um.crew.armada.nama || um.crew.armada.kode) : 'Rumah / HO' }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="um.jenis === 'laut' ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700'"
                                    >
                                        {{ um.jenis === 'laut' ? 'Laut' : 'Darat' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-xs font-medium text-slate-700">{{ um.proyek_status?.nama || '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-xs text-slate-600">{{ formatRupiah(um.tarif) }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-xs font-semibold">{{ um.jumlah_hari }} hr</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-emerald-700">{{ formatRupiah(um.total) }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ um.keterangan || '-' }}</td>
                                <td v-if="authStore.can('uang_makan', 'edit') || authStore.can('uang_makan', 'delete') || authStore.can('slip_gaji', 'edit') || authStore.can('slip_gaji', 'delete')" class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can('uang_makan', 'edit') || authStore.can('slip_gaji', 'edit')"
                                            @click="editUangMakan(um)"
                                            title="Edit"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can('uang_makan', 'delete') || authStore.can('slip_gaji', 'delete')"
                                            @click="deleteUangMakan(um)"
                                            title="Hapus"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredUangMakanList.length">
                                <td colspan="10" class="px-4 py-6 text-center text-xs text-slate-400">Belum ada data uang makan crew.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="uangMakanPage" :total="filteredUangMakanList.length" :per-page="uangMakanPerPage" />
            </div>
        </div>

        <!-- SECTION 3: POTONGAN — KASBON -->
        <div v-if="section === 'kasbon'" class="space-y-4">
            <form
                v-if="authStore.can('potongan_kasbon', editingKasbonId ? 'edit' : 'create') || authStore.can('slip_gaji', editingKasbonId ? 'edit' : 'create')"
                ref="kasbonFormRef"
                @submit.prevent="saveKasbon"
                class="bg-white border rounded-xl p-4 space-y-3.5 scroll-mt-20"
                :class="editingKasbonId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 items-start">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Crew</label>
                        <SearchableSelect v-model="kasbonForm.crew_id" :options="crewOptions" placeholder="-- Pilih Crew --" :empty-value="null" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal</label>
                        <input v-model="kasbonForm.tanggal" type="date" required class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Total Kasbon (Rp)</label>
                        <input
                            v-model.number="kasbonForm.nominal"
                            @input="onKasbonNominalOrCountChange"
                            type="number"
                            min="1"
                            required
                            class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Cicilan (Bulan)</label>
                        <input
                            v-model.number="kasbonForm.jumlah_cicilan"
                            @input="onKasbonNominalOrCountChange"
                            type="number"
                            min="1"
                            max="60"
                            required
                            class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]"
                        />
                        <div class="text-[10px] text-sky-700 font-semibold mt-1 tabular-nums">
                            Rata-rata: {{ formatRupiah(Math.round((kasbonForm.nominal || 0) / Math.max(1, kasbonForm.jumlah_cicilan || 1))) }}/bln
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan</label>
                        <input v-model="kasbonForm.keterangan" placeholder="Keperluan kasbon" class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]" />
                    </div>
                </div>

                <!-- Rincian Per Cicilan (muncul otomatis saat cicilan > 1) -->
                <div v-if="(kasbonForm.jumlah_cicilan || 1) > 1" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-semibold text-slate-800">
                                Rincian Tagihan per Cicilan ({{ kasbonForm.jadwal_cicilan.length }}x)
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Anda bisa mengatur nominal masing-masing cicilan secara manual. Total seluruh cicilan harus sama persis dengan Total Kasbon.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="distributeKasbonRounded(100000)"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer"
                            >
                                Bagi Bulat 100rb
                            </button>
                            <button
                                type="button"
                                @click="distributeKasbonEvenly"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer"
                            >
                                Bagi Rata
                            </button>
                            <button
                                v-if="kasbonJadwalDiff !== 0"
                                type="button"
                                @click="adjustLastKasbonInstallment"
                                class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-[11px] font-semibold cursor-pointer"
                            >
                                Sesuaikan ke Cicilan {{ kasbonForm.jadwal_cicilan.length }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                        <div v-for="(_, idx) in kasbonForm.jadwal_cicilan" :key="idx">
                            <label class="block text-[10px] font-semibold text-slate-600 mb-1">Cicilan {{ idx + 1 }} (Rp)</label>
                            <input
                                v-model.number="kasbonForm.jadwal_cicilan[idx]"
                                type="number"
                                min="0"
                                required
                                class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 bg-white text-xs text-right tabular-nums"
                            />
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs border"
                        :class="
                            kasbonJadwalDiff === 0 && Number(kasbonForm.nominal || 0) > 0
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        "
                    >
                        <div class="flex flex-wrap items-center gap-3 tabular-nums">
                            <span>Total Rincian Cicilan: <strong>{{ formatRupiah(kasbonJadwalSum) }}</strong></span>
                            <span class="text-slate-400">|</span>
                            <span>Total Kasbon: <strong>{{ formatRupiah(kasbonForm.nominal || 0) }}</strong></span>
                        </div>
                        <div class="font-bold tabular-nums">
                            <span v-if="kasbonJadwalDiff === 0 && Number(kasbonForm.nominal || 0) > 0">
                                ✓ Cocok dengan Total Tagihan
                            </span>
                            <span v-else-if="kasbonJadwalDiff > 0">
                                Kurang {{ formatRupiah(kasbonJadwalDiff) }}
                            </span>
                            <span v-else-if="kasbonJadwalDiff < 0">
                                Lebih {{ formatRupiah(Math.abs(kasbonJadwalDiff)) }}
                            </span>
                            <span v-else>
                                Isi Total Kasbon terlebih dahulu
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <button
                        v-if="editingKasbonId"
                        type="button"
                        @click="cancelEditKasbon"
                        class="px-4 h-[38px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="!kasbonForm.crew_id || Number(kasbonForm.nominal || 0) <= 0 || ((kasbonForm.jumlah_cicilan || 1) > 1 && kasbonJadwalDiff !== 0)"
                        class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-sm font-semibold cursor-pointer whitespace-nowrap"
                    >
                        {{ editingKasbonId ? 'Simpan Perubahan' : 'Simpan Kasbon' }}
                    </button>
                </div>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5 whitespace-nowrap">Tanggal</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Crew</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                                <th class="px-4 py-2.5 text-right whitespace-nowrap">Total Kasbon</th>
                                <th class="px-4 py-2.5 text-center whitespace-nowrap">Cicilan</th>
                                <th class="px-4 py-2.5 text-right whitespace-nowrap">Potongan / Bln</th>
                                <th class="px-4 py-2.5 text-center whitespace-nowrap">Status</th>
                                <th
                                    v-if="authStore.can('potongan_kasbon', 'edit') || authStore.can('potongan_kasbon', 'delete') || authStore.can('slip_gaji', 'edit') || authStore.can('slip_gaji', 'delete')"
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="k in kasbonList" :key="k.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 tabular-nums text-xs whitespace-nowrap">{{ formatTanggalId(k.tanggal) }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">{{ k.crew?.nama }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600 max-w-[200px]">{{ k.keterangan || '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700 whitespace-nowrap">{{ formatRupiah(k.nominal) }}</td>
                                <td class="px-4 py-2.5 text-center text-xs tabular-nums whitespace-nowrap">
                                    <span class="font-semibold">{{ k.jumlah_cicilan || 1 }}x</span>
                                    <span class="text-slate-400 ml-1">({{ k.cicilan_terbayar || 0 }}/{{ k.jumlah_cicilan || 1 }})</span>
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-700">
                                    <div class="whitespace-nowrap">{{ formatKasbonPerBulan(k) }}</div>
                                    <div v-if="Array.isArray(k.jadwal_cicilan) && k.jadwal_cicilan.length > 1" class="text-[10px] font-normal text-slate-400 mt-0.5 max-w-[260px] ml-auto leading-relaxed">
                                        {{ k.jadwal_cicilan.map((v, i) => `C${i + 1}: ${formatAngka(v)}`).join(' · ') }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="(k.cicilan_terbayar || 0) >= (k.jumlah_cicilan || 1) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ (k.cicilan_terbayar || 0) >= (k.jumlah_cicilan || 1) ? 'Lunas' : 'Berjalan' }}
                                    </span>
                                </td>
                                <td
                                    v-if="authStore.can('potongan_kasbon', 'edit') || authStore.can('potongan_kasbon', 'delete') || authStore.can('slip_gaji', 'edit') || authStore.can('slip_gaji', 'delete')"
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can('potongan_kasbon', 'edit') || authStore.can('slip_gaji', 'edit')"
                                            @click="editKasbon(k)"
                                            title="Edit Kasbon"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can('potongan_kasbon', 'delete') || authStore.can('slip_gaji', 'delete')"
                                            @click="deleteKasbon(k)"
                                            title="Hapus"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!kasbonList.length">
                                <td colspan="8" class="px-4 py-6 text-center text-xs text-slate-400">Belum ada data kasbon.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 4: POTONGAN — BPJS TK & BPJS KES -->
        <div v-if="section === 'bpjs'" class="space-y-4">
            <form
                v-if="authStore.can('potongan_bpjs', 'edit') || authStore.can('slip_gaji', 'edit')"
                ref="bpjsFormRef"
                @submit.prevent="saveBpjsBulk"
                class="bg-white border border-slate-200 rounded-xl p-4 space-y-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Input / Ubah Potongan BPJS TK & BPJS Kesehatan</h3>
                        <p class="text-xs text-slate-500">Masukkan nominal sekali lalu pilih satu atau beberapa crew yang akan diubah.</p>
                    </div>
                    <div v-if="editingBpjsCrewName" class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                            Mode Edit: {{ editingBpjsCrewName }}
                        </span>
                        <button
                            type="button"
                            @click="cancelEditBpjs"
                            class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-3 items-start">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">BPJS TK (Rp)</label>
                        <input
                            v-model.number="bpjsForm.bpjs_tk"
                            type="number"
                            min="0"
                            required
                            placeholder="Contoh: 100000"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm h-[38px] tabular-nums"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">BPJS Kesehatan (Rp)</label>
                        <input
                            v-model.number="bpjsForm.bpjs_kes"
                            type="number"
                            min="0"
                            required
                            placeholder="Contoh: 50000"
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm h-[38px] tabular-nums"
                        />
                    </div>
                    <div>
                        <label class="hidden sm:block text-[11px] font-medium mb-1 select-none">&nbsp;</label>
                        <button
                            type="submit"
                            :disabled="bpjsForm.crew_ids.length === 0"
                            class="w-full px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-sm font-semibold cursor-pointer h-[38px]"
                        >
                            Simpan BPJS ({{ bpjsForm.crew_ids.length }} Crew)
                        </button>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-slate-700">Pilih Crew yang Diubah</span>
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums"
                                :class="bpjsForm.crew_ids.length ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-500'"
                            >
                                {{ bpjsForm.crew_ids.length }} dipilih
                            </span>
                            <span class="text-[11px] text-slate-400 tabular-nums">
                                ({{ filteredBpjsPickerCrews.length }} / {{ crewSettings.length }} crew)
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="min-w-[190px]">
                                <SearchableSelect
                                    v-model="bpjsArmadaFilter"
                                    :options="armadaFilterOptions"
                                    placeholder="Semua Armada (Semua Crew)"
                                    :empty-value="0"
                                    compact
                                />
                            </div>
                            <input
                                v-model="bpjsPickerSearch"
                                type="text"
                                placeholder="Cari PIN / NIK / nama / jabatan..."
                                class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs w-full sm:w-48"
                            />
                            <button
                                type="button"
                                @click="bpjsOnlySelected = !bpjsOnlySelected"
                                class="px-2.5 py-1.5 rounded-lg border text-xs font-medium cursor-pointer transition-colors"
                                :class="
                                    bpjsOnlySelected
                                        ? 'border-sky-600 bg-sky-50 text-sky-700'
                                        : 'border-slate-300 text-slate-600 hover:bg-slate-50'
                                "
                            >
                                Hanya Terpilih
                            </button>
                            <button
                                v-if="bpjsForm.crew_ids.length"
                                type="button"
                                @click="clearBpjsCrews"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <div class="max-h-72 overflow-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="px-3 py-2 w-10 text-center">
                                            <input
                                                type="checkbox"
                                                :checked="allFilteredBpjsSelected"
                                                @change="toggleAllFilteredBpjs"
                                                title="Pilih semua yang tampil"
                                                class="rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                            />
                                        </th>
                                        <th class="px-3 py-2">NIK</th>
                                        <th class="px-3 py-2">Nama Crew</th>
                                        <th class="px-3 py-2">Jabatan</th>
                                        <th class="px-3 py-2">Armada</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="c in filteredBpjsPickerCrews"
                                        :key="c.id"
                                        @click="toggleBpjsCrew(c.id)"
                                        class="cursor-pointer transition-colors"
                                        :class="bpjsForm.crew_ids.includes(c.id) ? 'bg-sky-50/80' : 'hover:bg-slate-50'"
                                    >
                                        <td class="px-3 py-2 text-center" @click.stop>
                                            <input
                                                type="checkbox"
                                                :checked="bpjsForm.crew_ids.includes(c.id)"
                                                @change="toggleBpjsCrew(c.id)"
                                                class="rounded border-slate-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                            />
                                        </td>
                                        <td class="px-3 py-2 font-mono text-slate-600 whitespace-nowrap">{{ c.nik || '-' }}</td>
                                        <td class="px-3 py-2 font-medium text-slate-900 whitespace-nowrap">{{ c.nama }}</td>
                                        <td class="px-3 py-2 text-slate-500 whitespace-nowrap">{{ c.jabatan || '-' }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span
                                                v-if="c.armada_kode"
                                                class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]"
                                            >
                                                {{ c.armada_kode }} — {{ c.armada_nama }}
                                            </span>
                                            <span v-else class="text-slate-400">Rumah / HO</span>
                                        </td>
                                    </tr>
                                    <tr v-if="!filteredBpjsPickerCrews.length">
                                        <td colspan="5" class="px-3 py-6 text-center text-slate-400">
                                            Crew tidak ditemukan untuk filter ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Daftar Potongan BPJS TK & BPJS Kesehatan</h3>
                        <p class="text-xs text-slate-500">Data berikut otomatis memotong slip gaji setiap periode.</p>
                    </div>
                    <input
                        v-model="crewSettingSearch"
                        type="text"
                        placeholder="Cari PIN / NIK / nama crew..."
                        class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs w-full sm:w-56"
                    />
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">NIK</th>
                                <th class="px-4 py-2.5">Nama Karyawan</th>
                                <th class="px-4 py-2.5">Jabatan</th>
                                <th class="px-4 py-2.5 text-right">BPJS TK</th>
                                <th class="px-4 py-2.5 text-right">BPJS Kesehatan</th>
                                <th class="px-4 py-2.5 text-right">Total BPJS</th>
                                <th
                                    v-if="authStore.can('potongan_bpjs', 'edit') || authStore.can('potongan_bpjs', 'delete') || authStore.can('slip_gaji', 'edit')"
                                    class="px-4 py-2.5 text-right"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="c in filteredBpjsTableCrews" :key="c.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ c.nik || '-' }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ c.nama }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ c.jabatan || '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ formatRupiah(c.bpjs_tk) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ formatRupiah(c.bpjs_kes) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-700">
                                    {{ formatRupiah(Number(c.bpjs_tk || 0) + Number(c.bpjs_kes || 0)) }}
                                </td>
                                <td
                                    v-if="authStore.can('potongan_bpjs', 'edit') || authStore.can('potongan_bpjs', 'delete') || authStore.can('slip_gaji', 'edit')"
                                    class="px-4 py-2.5 text-right"
                                >
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can('potongan_bpjs', 'edit') || authStore.can('slip_gaji', 'edit')"
                                            @click="editBpjsCrew(c)"
                                            title="Edit BPJS"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can('potongan_bpjs', 'delete') || authStore.can('slip_gaji', 'delete')"
                                            @click="deleteBpjsCrew(c)"
                                            title="Hapus BPJS"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredBpjsTableCrews.length">
                                <td colspan="7" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Belum ada data potongan BPJS yang diatur.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 5: POTONGAN — KLAIM -->
        <div v-if="section === 'klaim'" class="space-y-4">
            <form
                v-if="authStore.can('potongan_klaim', editingClaimId ? 'edit' : 'create') || authStore.can('slip_gaji', editingClaimId ? 'edit' : 'create')"
                ref="claimFormRef"
                @submit.prevent="saveClaim"
                class="bg-white border rounded-xl p-4 space-y-3.5 scroll-mt-20"
                :class="editingClaimId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 items-start">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Crew</label>
                        <SearchableSelect v-model="claimForm.crew_id" :options="crewOptions" placeholder="-- Pilih Crew --" :empty-value="null" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal</label>
                        <input v-model="claimForm.tanggal" type="date" required class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Total Klaim (Rp)</label>
                        <input
                            v-model.number="claimForm.nominal"
                            @input="onClaimNominalOrCountChange"
                            type="number"
                            min="1"
                            required
                            class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Cicilan (Bulan)</label>
                        <input
                            v-model.number="claimForm.jumlah_cicilan"
                            @input="onClaimNominalOrCountChange"
                            type="number"
                            min="1"
                            max="60"
                            required
                            class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]"
                        />
                        <div class="text-[10px] text-sky-700 font-semibold mt-1 tabular-nums">
                            Rata-rata: {{ formatRupiah(Math.round((claimForm.nominal || 0) / Math.max(1, claimForm.jumlah_cicilan || 1))) }}/bln
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan</label>
                        <input v-model="claimForm.keterangan" placeholder="Detail klaim potongan" class="w-full px-3 rounded-lg border border-slate-300 text-sm h-[38px]" />
                    </div>
                </div>

                <!-- Rincian Per Cicilan Klaim (muncul otomatis saat cicilan > 1) -->
                <div v-if="(claimForm.jumlah_cicilan || 1) > 1" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-semibold text-slate-800">
                                Rincian Tagihan per Cicilan ({{ claimForm.jadwal_cicilan.length }}x)
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Anda bisa mengatur nominal masing-masing cicilan secara manual. Total seluruh cicilan harus sama persis dengan Total Klaim.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="distributeClaimRounded(100000)"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer"
                            >
                                Bagi Bulat 100rb
                            </button>
                            <button
                                type="button"
                                @click="distributeClaimEvenly"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer"
                            >
                                Bagi Rata
                            </button>
                            <button
                                v-if="claimJadwalDiff !== 0"
                                type="button"
                                @click="adjustLastClaimInstallment"
                                class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-[11px] font-semibold cursor-pointer"
                            >
                                Sesuaikan ke Cicilan {{ claimForm.jadwal_cicilan.length }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                        <div v-for="(_, idx) in claimForm.jadwal_cicilan" :key="idx">
                            <label class="block text-[10px] font-semibold text-slate-600 mb-1">Cicilan {{ idx + 1 }} (Rp)</label>
                            <input
                                v-model.number="claimForm.jadwal_cicilan[idx]"
                                type="number"
                                min="0"
                                required
                                class="w-full px-2.5 h-[34px] rounded-lg border border-slate-300 bg-white text-xs text-right tabular-nums"
                            />
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs border"
                        :class="
                            claimJadwalDiff === 0 && Number(claimForm.nominal || 0) > 0
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        "
                    >
                        <div class="flex flex-wrap items-center gap-3 tabular-nums">
                            <span>Total Rincian Cicilan: <strong>{{ formatRupiah(claimJadwalSum) }}</strong></span>
                            <span class="text-slate-400">|</span>
                            <span>Total Klaim: <strong>{{ formatRupiah(claimForm.nominal || 0) }}</strong></span>
                        </div>
                        <div class="font-bold tabular-nums">
                            <span v-if="claimJadwalDiff === 0 && Number(claimForm.nominal || 0) > 0">
                                ✓ Cocok dengan Total Tagihan
                            </span>
                            <span v-else-if="claimJadwalDiff > 0">
                                Kurang {{ formatRupiah(claimJadwalDiff) }}
                            </span>
                            <span v-else-if="claimJadwalDiff < 0">
                                Lebih {{ formatRupiah(Math.abs(claimJadwalDiff)) }}
                            </span>
                            <span v-else>
                                Isi Total Klaim terlebih dahulu
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <button
                        v-if="editingClaimId"
                        type="button"
                        @click="cancelEditClaim"
                        class="px-4 h-[38px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="!claimForm.crew_id || Number(claimForm.nominal || 0) <= 0 || ((claimForm.jumlah_cicilan || 1) > 1 && claimJadwalDiff !== 0)"
                        class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-sm font-semibold cursor-pointer whitespace-nowrap"
                    >
                        {{ editingClaimId ? 'Simpan Perubahan' : 'Simpan Klaim' }}
                    </button>
                </div>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5 whitespace-nowrap">Tanggal</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Crew</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                                <th class="px-4 py-2.5 text-right whitespace-nowrap">Total Klaim</th>
                                <th class="px-4 py-2.5 text-center whitespace-nowrap">Cicilan</th>
                                <th class="px-4 py-2.5 text-right whitespace-nowrap">Potongan / Bln</th>
                                <th class="px-4 py-2.5 text-center whitespace-nowrap">Status</th>
                                <th
                                    v-if="authStore.can('potongan_klaim', 'edit') || authStore.can('potongan_klaim', 'delete') || authStore.can('slip_gaji', 'edit') || authStore.can('slip_gaji', 'delete')"
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="cl in claimList" :key="cl.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 tabular-nums text-xs whitespace-nowrap">{{ formatTanggalId(cl.tanggal) }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">{{ cl.crew?.nama }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600 max-w-[200px]">{{ cl.keterangan || '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700 whitespace-nowrap">{{ formatRupiah(cl.nominal) }}</td>
                                <td class="px-4 py-2.5 text-center text-xs tabular-nums whitespace-nowrap">
                                    <span class="font-semibold">{{ cl.jumlah_cicilan || 1 }}x</span>
                                    <span class="text-slate-400 ml-1">({{ cl.cicilan_terbayar || 0 }}/{{ cl.jumlah_cicilan || 1 }})</span>
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-700">
                                    <div class="whitespace-nowrap">{{ formatKasbonPerBulan(cl) }}</div>
                                    <div v-if="Array.isArray(cl.jadwal_cicilan) && cl.jadwal_cicilan.length > 1" class="text-[10px] font-normal text-slate-400 mt-0.5 max-w-[260px] ml-auto leading-relaxed">
                                        {{ cl.jadwal_cicilan.map((v, i) => `C${i + 1}: ${formatAngka(v)}`).join(' · ') }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="(cl.cicilan_terbayar || 0) >= (cl.jumlah_cicilan || 1) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ (cl.cicilan_terbayar || 0) >= (cl.jumlah_cicilan || 1) ? 'Lunas' : 'Berjalan' }}
                                    </span>
                                </td>
                                <td
                                    v-if="authStore.can('potongan_klaim', 'edit') || authStore.can('potongan_klaim', 'delete') || authStore.can('slip_gaji', 'edit') || authStore.can('slip_gaji', 'delete')"
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can('potongan_klaim', 'edit') || authStore.can('slip_gaji', 'edit')"
                                            @click="editClaim(cl)"
                                            title="Edit Klaim"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can('potongan_klaim', 'delete') || authStore.can('slip_gaji', 'delete')"
                                            @click="deleteClaim(cl)"
                                            title="Hapus"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!claimList.length">
                                <td colspan="8" class="px-4 py-6 text-center text-xs text-slate-400">Belum ada data klaim.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 6: POTONGAN — CUTI -->
        <div v-if="section === 'cuti'" class="space-y-4">
            <!-- Potongan Cuti Otomatis dari Absensi (Approved) -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Potongan Cuti Otomatis dari Absensi (Approved)</h3>
                        <p class="text-xs text-slate-500">Dihitung otomatis dari absensi berstatus <strong>Cuti</strong> (hari cuti × upah harian) dan langsung masuk ke Slip Gaji.</p>
                    </div>
                    <select
                        v-model="selectedPeriodeId"
                        @change="load"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs bg-white text-slate-700"
                    >
                        <option v-for="p in periodes" :key="p.id" :value="p.id">
                            {{ p.nama }}
                        </option>
                    </select>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">NIK</th>
                                <th class="px-4 py-2.5">Crew</th>
                                <th class="px-4 py-2.5">Tanggal Cuti</th>
                                <th class="px-4 py-2.5 text-center">Jumlah Hari</th>
                                <th class="px-4 py-2.5 text-right">Upah / Hari</th>
                                <th class="px-4 py-2.5 text-right">Total Potongan Cuti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="ca in cutiAbsensiList" :key="ca.crew_id">
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ ca.nik || '-' }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900">{{ ca.nama }}</div>
                                    <div class="text-[11px] text-slate-500">{{ ca.jabatan || '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-600 tabular-nums">{{ (ca.tanggal_list || []).map(formatTanggalId).join(', ') }}</td>
                                <td class="px-4 py-2.5 text-center text-xs font-semibold tabular-nums">{{ ca.hari_cuti }} hr</td>
                                <td class="px-4 py-2.5 text-right text-xs tabular-nums text-slate-600">{{ formatRupiah(ca.upah_harian) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-700">{{ formatRupiah(ca.total_potongan) }}</td>
                            </tr>
                            <tr v-if="!cutiAbsensiList.length">
                                <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Belum ada absensi cuti (approved) pada periode ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Potongan Cuti Manual (Tambahan) -->
            <form
                v-if="authStore.can('potongan_cuti', 'create') || authStore.can('slip_gaji', 'create')"
                @submit.prevent="savePotonganCuti"
                class="bg-white border border-slate-200 rounded-xl p-4 space-y-3.5"
            >
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Crew</label>
                        <SearchableSelect v-model="cutiForm.crew_id" :options="crewOptions" placeholder="-- Pilih Crew --" :empty-value="null" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal</label>
                        <input v-model="cutiForm.tanggal" type="date" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nominal Potongan Cuti (Rp)</label>
                        <input v-model.number="cutiForm.nominal" type="number" min="1" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan</label>
                        <input v-model="cutiForm.keterangan" placeholder="Detail potongan cuti" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end pt-1 border-t border-slate-100">
                    <button type="submit" :disabled="!cutiForm.crew_id" class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-sm font-semibold cursor-pointer whitespace-nowrap">
                        Simpan Potongan Cuti
                    </button>
                </div>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Crew</th>
                            <th class="px-4 py-2.5">Keterangan</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Nominal</th>
                            <th v-if="authStore.can('potongan_cuti', 'delete') || authStore.can('slip_gaji', 'delete')" class="px-4 py-2.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ct in potonganCutiList" :key="ct.id">
                            <td class="px-4 py-2.5 tabular-nums text-xs whitespace-nowrap">{{ formatTanggalId(ct.tanggal) }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">{{ ct.crew?.nama }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ ct.keterangan || '-' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-700 whitespace-nowrap">{{ formatRupiah(ct.nominal) }}</td>
                            <td v-if="authStore.can('potongan_cuti', 'delete') || authStore.can('slip_gaji', 'delete')" class="px-4 py-2.5 text-right whitespace-nowrap">
                                <button @click="deletePotonganCuti(ct)" title="Hapus" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!potonganCutiList.length">
                            <td colspan="5" class="px-4 py-6 text-center text-xs text-slate-400">Belum ada data potongan cuti.</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- Slip Modal -->
        <div v-if="selectedSlip" class="fixed inset-0 z-40 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                    <div>
                        <h4 class="font-bold text-slate-900">SLIP GAJI CREW — RIMASA</h4>
                        <p class="text-xs text-slate-500">{{ selectedSlip.crew?.nama }} · {{ selectedSlip.periode?.nama }}</p>
                    </div>
                    <button @click="selectedSlip = null" class="no-print text-xs text-slate-500 hover:text-slate-900 cursor-pointer">Tutup</button>
                </div>

                <div class="grid sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <div class="font-semibold text-emerald-700 uppercase mb-2">Pendapatan</div>
                        <div v-for="d in selectedSlip.details.filter((x) => x.jenis === 'pendapatan')" :key="d.id" class="flex justify-between py-1 border-b border-slate-100">
                            <span>{{ formatKomponenLabel(d.komponen) }}</span>
                            <span class="tabular-nums font-medium">{{ formatRupiah(d.nominal) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 font-bold">
                            <span>Total Pendapatan</span>
                            <span class="tabular-nums">{{ formatRupiah(selectedSlip.total_pendapatan) }}</span>
                        </div>
                    </div>
                    <div>
                        <div class="font-semibold text-rose-700 uppercase mb-2">Pengurang</div>
                        <div v-for="d in selectedSlip.details.filter((x) => x.jenis === 'pengurang' && Number(x.nominal) > 0)" :key="d.id" class="flex justify-between py-1 border-b border-slate-100">
                            <span>{{ formatKomponenLabel(d.komponen) }}</span>
                            <span class="tabular-nums font-medium">{{ formatRupiah(d.nominal) }}</span>
                        </div>
                        <div v-if="!selectedSlip.details.some((x) => x.jenis === 'pengurang' && Number(x.nominal) > 0)" class="py-1 text-slate-400 italic">
                            Tidak ada potongan
                        </div>
                        <div class="flex justify-between pt-2 font-bold">
                            <span>Total Pengurang</span>
                            <span class="tabular-nums">{{ formatRupiah(selectedSlip.total_pengurang) }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-900 text-white rounded-lg p-3 flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wide">Gaji Bersih Diterima</span>
                    <span class="text-lg font-bold tabular-nums">{{ formatRupiah(selectedSlip.gaji_bersih) }}</span>
                </div>

                <div class="no-print flex justify-end gap-2">
                    <button @click="printSlip" class="px-4 py-2 rounded-lg bg-sky-600 text-white text-xs font-semibold cursor-pointer">Cetak / Simpan PDF</button>
                </div>
            </div>
        </div>

        <!-- Modal Import Excel Tunjangan Crew -->
        <div
            v-if="importTunjOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @click.self="closeImportTunjanganModal"
        >
            <div class="bg-white rounded-2xl max-w-5xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-4 sm:px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <FileSpreadsheet class="w-4 h-4 text-emerald-600 shrink-0" />
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">Import Excel Tunjangan Crew</h3>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Masukkan Tunjangan Proyek, Tunjangan Kinerja, Komunikasi, dan kolom tunjangan lain per crew sekaligus. Slip gaji periode terbuka otomatis terhitung ulang.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="downloadTunjanganTemplate"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold cursor-pointer"
                    >
                        <Download class="w-3.5 h-3.5" />
                        Unduh Template Excel (.xlsx)
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl border border-dashed border-slate-300 bg-slate-50/70">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-800">
                                {{ importTunjFileName || 'Pilih file Excel (.xlsx) atau CSV (.csv)' }}
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Pencocokan crew otomatis lewat <strong>NIK / PIN / Nama Karyawan</strong>. Kolom <strong>Tunjangan Proyek</strong> masuk ke Tunjangan Proyek; kolom tunjangan lain (Tunjangan Kinerja, Komunikasi, Sertifikat, dll.) otomatis masuk ke daftar tunjangan crew.
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer shrink-0">
                            <Upload class="w-3.5 h-3.5" />
                            {{ importTunjParsing ? 'Membaca File...' : 'Pilih File Excel' }}
                            <input
                                ref="importTunjFileInput"
                                type="file"
                                accept=".xlsx,.csv"
                                class="hidden"
                                @change="onImportTunjFileChange"
                            />
                        </label>
                    </div>

                    <div v-if="importTunjError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ importTunjError }}
                    </div>

                    <div
                        v-if="importTunjResult"
                        class="p-3.5 rounded-xl border space-y-2 text-xs"
                        :class="importTunjResult.errors?.length ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-emerald-50 border-emerald-200 text-emerald-800'"
                    >
                        <div class="font-bold">{{ importTunjResult.message }}</div>
                        <ul v-if="importTunjResult.errors?.length" class="list-disc pl-5 space-y-0.5 text-[11px] text-rose-700 max-h-36 overflow-y-auto">
                            <li v-for="(err, i) in importTunjResult.errors" :key="i">{{ err }}</li>
                        </ul>
                    </div>

                    <div v-if="importTunjRows.length" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-semibold tabular-nums">
                                    Total baris: {{ importTunjRows.length }}
                                </span>
                                <span v-if="importTunjExtraCols.length" class="px-2.5 py-1 rounded-md bg-sky-50 text-sky-800 font-semibold">
                                    Tunjangan terdeteksi: {{ importTunjExtraCols.join(', ') }}
                                </span>
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input v-model="importTunjReplaceExisting" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                                Timpa daftar tunjangan tambahan crew yang sudah ada
                            </label>
                        </div>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="overflow-x-auto max-h-72 overflow-y-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0 z-10">
                                        <tr>
                                            <th class="px-3 py-2">Baris</th>
                                            <th class="px-3 py-2">NIK / PIN</th>
                                            <th class="px-3 py-2">Nama Karyawan</th>
                                            <th class="px-3 py-2 text-right">Tunj. Proyek</th>
                                            <th class="px-3 py-2">Tunjangan Lainnya</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="r in importTunjRows.slice(0, 100)" :key="r.row_number" class="hover:bg-slate-50">
                                            <td class="px-3 py-1.5 text-slate-400 tabular-nums">{{ r.row_number }}</td>
                                            <td class="px-3 py-1.5 font-mono text-slate-700 whitespace-nowrap">{{ r.nik || r.pin || '-' }}</td>
                                            <td class="px-3 py-1.5 font-medium text-slate-900 whitespace-nowrap">{{ r.nama || '-' }}</td>
                                            <td class="px-3 py-1.5 text-right font-semibold tabular-nums whitespace-nowrap text-sky-700">
                                                {{ r.has_tunjangan_proyek ? formatRupiah(r.tunjangan_proyek || 0) : '-' }}
                                            </td>
                                            <td class="px-3 py-1.5">
                                                <div v-if="r.tunjangan_tambahan.length" class="flex flex-wrap gap-1">
                                                    <span
                                                        v-for="(tt, idx) in r.tunjangan_tambahan"
                                                        :key="idx"
                                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] tabular-nums"
                                                    >
                                                        <span>{{ tt.nama }}:</span>
                                                        <strong>{{ formatRupiah(tt.nominal) }}</strong>
                                                    </span>
                                                </div>
                                                <span v-else class="text-slate-400">-</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-if="importTunjRows.length > 100" class="px-3 py-1.5 bg-slate-50 border-t border-slate-200 text-[11px] text-slate-500">
                                Menampilkan 100 baris pertama dari total {{ importTunjRows.length }} baris.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="closeImportTunjanganModal"
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        @click="submitTunjanganImport"
                        :disabled="!importTunjRows.length || importTunjSubmitting"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                    >
                        <Upload class="w-3.5 h-3.5" />
                        {{ importTunjSubmitting ? 'Mengimpor...' : `Import Tunjangan (${importTunjRows.length} Baris)` }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Download, FileSpreadsheet, Pencil, Printer, Trash2, Upload } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { authStore } from '@/stores/auth';
import { useAutoRefresh } from '@/composables/useAutoRefresh';

const props = defineProps({
    section: { type: String, default: 'slip' },
});

const todayStr = () => new Date().toISOString().slice(0, 10);

const periodes = ref([]);
const periodeSearch = ref('');
const periodePage = ref(1);
const periodePerPage = 5;
const selectedPeriodeId = ref(null);
const slipPeriodeFilter = ref('');
const rekapArmadaFilter = ref(0);
const rekapSearch = ref('');
const selectedRekapSlipIds = ref([]);
const slips = ref([]);

const filteredPeriodes = computed(() => {
    const q = periodeSearch.value.trim().toLowerCase();
    if (!q) return periodes.value;
    return periodes.value.filter((p) =>
        [p.nama, p.tanggal_mulai, p.tanggal_selesai, p.status].filter(Boolean).join(' ').toLowerCase().includes(q)
    );
});

const paginatedPeriodes = computed(() => {
    const start = (periodePage.value - 1) * periodePerPage;
    return filteredPeriodes.value.slice(start, start + periodePerPage);
});

watch(periodeSearch, () => {
    periodePage.value = 1;
});

watch(
    () => filteredPeriodes.value.length,
    (len) => {
        const maxPage = Math.max(1, Math.ceil(len / periodePerPage));
        if (periodePage.value > maxPage) periodePage.value = maxPage;
    }
);

const periodeOptions = computed(() =>
    periodes.value.map((p) => ({
        value: String(p.id),
        label: p.nama,
    }))
);

const periodeOptionsFull = computed(() =>
    periodes.value.map((p) => ({
        value: String(p.id),
        label: `${p.nama} (${p.tanggal_mulai} s/d ${p.tanggal_selesai})`,
    }))
);

const shortMonthsId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const fullMonthsId = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
function formatTanggalId(dateStr) {
    if (!dateStr) return '-';
    const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return String(dateStr);
    return `${m[3]}-${m[2]}-${m[1]}`;
}
function formatDateShortId(dateStr, includeYear = true) {
    if (!dateStr) return '';
    const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return String(dateStr);
    const day = Number(m[3]);
    const mon = shortMonthsId[Number(m[2]) - 1] || m[2];
    return includeYear ? `${day} ${mon} ${m[1]}` : `${day} ${mon}`;
}
function formatPeriodeRangeId(periode) {
    if (!periode) return '';
    const start = periode.tanggal_mulai || '';
    const end = periode.tanggal_selesai || '';
    if (!start && !end) return periode.nama || '';
    const sameYear = start.slice(0, 4) === end.slice(0, 4);
    const startFmt = formatDateShortId(start, !sameYear);
    const endFmt = formatDateShortId(end, true);
    return `${startFmt} s.d ${endFmt}`;
}
function selectedRekapArmadaTitle() {
    if (!rekapArmadaFilter.value) return '';
    if (Number(rekapArmadaFilter.value) === -1) return 'HO';
    const arm = armadaList.value.find((a) => Number(a.id) === Number(rekapArmadaFilter.value));
    return arm ? (arm.nama || arm.kode || '') : '';
}

async function exportCrewExcel(slip) {
    if (!slip) return;
    const slugCrew = String(slip.crew?.nama || 'crew').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const slugPeriode = String(slip.periode?.nama || 'periode').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const periodeLabel = slip.periode ? formatPeriodeRangeId(slip.periode) : '-';
    const armadaTitle = slip.crew?.armada ? (slip.crew.armada.nama || slip.crew.armada.kode) : 'Rumah / HO';
    const { exportRekapGajiXlsx } = await import('@/utils/payrollExcel');
    await exportRekapGajiXlsx([slip], `rekap-gaji-${slugCrew}-${slugPeriode}.xlsx`, periodeLabel, armadaTitle);
}

async function exportAllRekapExcel() {
    if (!filteredRekapSlips.value.length) return;
    const selectedP = periodes.value.find((p) => String(p.id) === slipPeriodeFilter.value);
    const slugPeriode = String(selectedP?.nama || 'semua-periode').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const periodeLabel = selectedP ? formatPeriodeRangeId(selectedP) : '';
    const { exportRekapGajiXlsx } = await import('@/utils/payrollExcel');
    await exportRekapGajiXlsx(
        filteredRekapSlips.value,
        `rekap-detail-gaji-${slugPeriode}.xlsx`,
        periodeLabel,
        selectedRekapArmadaTitle()
    );
}

const allFilteredRekapSelected = computed(
    () =>
        filteredRekapSlips.value.length > 0 &&
        filteredRekapSlips.value.every((s) => selectedRekapSlipIds.value.includes(s.id))
);

function toggleRekapSlip(id) {
    const idx = selectedRekapSlipIds.value.indexOf(id);
    if (idx === -1) selectedRekapSlipIds.value.push(id);
    else selectedRekapSlipIds.value.splice(idx, 1);
}

function toggleAllFilteredRekap() {
    if (allFilteredRekapSelected.value) {
        const visibleIds = new Set(filteredRekapSlips.value.map((s) => s.id));
        selectedRekapSlipIds.value = selectedRekapSlipIds.value.filter((id) => !visibleIds.has(id));
    } else {
        const merged = new Set([...selectedRekapSlipIds.value, ...filteredRekapSlips.value.map((s) => s.id)]);
        selectedRekapSlipIds.value = Array.from(merged);
    }
}

const selectedRekapSlips = computed(() =>
    filteredRekapSlips.value.filter((s) => selectedRekapSlipIds.value.includes(s.id))
);

watch([slipPeriodeFilter, rekapArmadaFilter], () => {
    selectedRekapSlipIds.value = [];
});

async function exportRekapExcelSmart() {
    if (selectedRekapSlips.value.length > 0) {
        await exportSelectedRekapExcel();
    } else {
        await exportAllRekapExcel();
    }
}

async function exportSelectedRekapExcel() {
    const chosen = selectedRekapSlips.value;
    if (!chosen.length) return;
    const selectedP = periodes.value.find((p) => String(p.id) === slipPeriodeFilter.value);
    const slugPeriode = String(selectedP?.nama || 'terpilih').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const periodeLabel = selectedP ? formatPeriodeRangeId(selectedP) : '';
    const { exportRekapGajiXlsx } = await import('@/utils/payrollExcel');
    await exportRekapGajiXlsx(
        chosen,
        `rekap-gaji-terpilih-${slugPeriode}.xlsx`,
        periodeLabel,
        selectedRekapArmadaTitle()
    );
}

function formatKomponenLabel(komponen) {
    const raw = String(komponen || '').trim();
    if (!raw) return '-';
    if (/^Potongan Terlambat HO/i.test(raw)) {
        return raw.replace(/^Potongan Terlambat HO/i, 'Potongan Terlambat');
    }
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

function slipTunjanganItems(slip) {
    return (slip?.details || []).filter(
        (d) => d.jenis === 'pendapatan' && !/^(Upah Harian|Basic$)/i.test(String(d.komponen || '').trim())
    );
}

function slipTotalTunjangan(slip) {
    return slipTunjanganItems(slip).reduce((sum, d) => sum + Number(d.nominal || 0), 0);
}

const rekapTunjanganSummary = computed(() => {
    return filteredRekapSlips.value.reduce(
        (acc, s) => {
            for (const d of slipTunjanganItems(s)) {
                const nom = Number(d.nominal || 0);
                if (/^Tunjangan Proyek/i.test(String(d.komponen || '').trim())) {
                    acc.proyek += nom;
                } else {
                    acc.tambahan += nom;
                }
                acc.total += nom;
            }
            return acc;
        },
        { proyek: 0, tambahan: 0, total: 0 }
    );
});

async function exportCrewTunjanganExcel(slip) {
    if (!slip) return;
    const slugCrew = String(slip.crew?.nama || 'crew').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const slugPeriode = String(slip.periode?.nama || 'periode').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const periodeLabel = slip.periode ? formatPeriodeRangeId(slip.periode) : '-';
    const armadaTitle = slip.crew?.armada ? (slip.crew.armada.nama || slip.crew.armada.kode) : 'Rumah / HO';
    const { exportRekapTunjanganXlsx } = await import('@/utils/payrollExcel');
    await exportRekapTunjanganXlsx([slip], `rekap-tunjangan-${slugCrew}-${slugPeriode}.xlsx`, periodeLabel, armadaTitle);
}

async function exportRekapTunjanganExcelSmart() {
    const target = selectedRekapSlips.value.length > 0 ? selectedRekapSlips.value : filteredRekapSlips.value;
    if (!target.length) return;
    const selectedP = periodes.value.find((p) => String(p.id) === slipPeriodeFilter.value);
    const slugPeriode = String(selectedP?.nama || 'semua-periode').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const suffix = selectedRekapSlips.value.length > 0 ? '-terpilih' : '';
    const periodeLabel = selectedP ? formatPeriodeRangeId(selectedP) : '';
    const { exportRekapTunjanganXlsx } = await import('@/utils/payrollExcel');
    await exportRekapTunjanganXlsx(
        target,
        `rekap-tunjangan${suffix}-${slugPeriode}.xlsx`,
        periodeLabel,
        selectedRekapArmadaTitle()
    );
}

const selectedUangMakanIds = ref([]);

const selectedUangMakanList = computed(() =>
    filteredUangMakanList.value.filter((um) => selectedUangMakanIds.value.includes(um.id))
);

const allFilteredUangMakanListSelected = computed(
    () =>
        filteredUangMakanList.value.length > 0 &&
        filteredUangMakanList.value.every((um) => selectedUangMakanIds.value.includes(um.id))
);

function toggleUangMakanRow(id) {
    const idx = selectedUangMakanIds.value.indexOf(id);
    if (idx === -1) selectedUangMakanIds.value.push(id);
    else selectedUangMakanIds.value.splice(idx, 1);
}

function toggleAllFilteredUangMakanList() {
    if (allFilteredUangMakanListSelected.value) {
        const visibleIds = new Set(filteredUangMakanList.value.map((um) => um.id));
        selectedUangMakanIds.value = selectedUangMakanIds.value.filter((id) => !visibleIds.has(id));
    } else {
        const merged = new Set([...selectedUangMakanIds.value, ...filteredUangMakanList.value.map((um) => um.id)]);
        selectedUangMakanIds.value = Array.from(merged);
    }
}

async function exportUangMakanExcel() {
    const targetList = selectedUangMakanList.value.length > 0 ? selectedUangMakanList.value : filteredUangMakanList.value;
    if (!targetList.length) return;
    const parts = [];
    parts.push(uangMakanBulanFilter.value ? `Bulan ${uangMakanBulanFilter.value}` : 'Semua Bulan');
    if (Number(uangMakanListArmadaFilter.value) === -1) {
        parts.push('Armada: HO');
    } else if (uangMakanListArmadaFilter.value) {
        const arm = armadaList.value.find((a) => Number(a.id) === Number(uangMakanListArmadaFilter.value));
        if (arm) parts.push(`Armada: ${arm.nama || arm.kode}`);
    }
    const transferRecipient = selectedUangMakanTransferCrew.value;
    const splitPerHari =
        transferRecipient && uangMakanTransferMode.value === 'split'
            ? Math.max(0, Math.round(Number(uangMakanTransferPerHari.value || 0)))
            : 0;
    if (transferRecipient) {
        const atasNama = transferRecipient.nama_pemilik_rekening || transferRecipient.nama || '-';
        if (splitPerHari > 0) {
            parts.push(`Titipan ${formatRupiah(splitPerHari)}/hr ke: ${atasNama} (${transferRecipient.nama_bank || '-'} ${transferRecipient.no_rekening || '-'})`);
        } else {
            parts.push(`Ditransfer ke: ${atasNama} (${transferRecipient.nama_bank || '-'} ${transferRecipient.no_rekening || '-'})`);
        }
    }
    if (uangMakanListSearch.value.trim()) {
        parts.push(`Cari: "${uangMakanListSearch.value.trim()}"`);
    }
    const baseLabel = parts.join(' | ');
    const filterLabel = selectedUangMakanList.value.length > 0 ? `${baseLabel} — ${targetList.length} Data Terpilih` : baseLabel;
    const slug = `${uangMakanBulanFilter.value || 'semua-bulan'}${selectedUangMakanList.value.length > 0 ? '-terpilih' : ''}`;
    const { exportUangMakanXlsx } = await import('@/utils/payrollExcel');
    await exportUangMakanXlsx(targetList, `rekap-uang-makan-${slug}.xlsx`, filterLabel, transferRecipient, splitPerHari);
}

const slipCrewSearch = ref('');

const slipsByPeriode = computed(() => {
    if (!slipPeriodeFilter.value) return slips.value;
    return slips.value.filter((s) => String(s.periode_cutoff_id ?? s.periode?.id ?? '') === slipPeriodeFilter.value);
});

const filteredSlips = computed(() => {
    const q = slipCrewSearch.value.trim().toLowerCase();
    if (!q) return slipsByPeriode.value;
    return slipsByPeriode.value.filter((s) => {
        return (
            (s.crew?.nama || '').toLowerCase().includes(q) ||
            (s.crew?.pin || '').toLowerCase().includes(q) ||
            (s.crew?.nik || '').toLowerCase().includes(q) ||
            (s.crew?.jabatan?.nama || '').toLowerCase().includes(q) ||
            (s.periode?.nama || '').toLowerCase().includes(q)
        );
    });
});

const filteredRekapSlips = computed(() => {
    const q = rekapSearch.value.trim().toLowerCase();
    return slipsByPeriode.value
        .filter((s) => {
            if (Number(rekapArmadaFilter.value) === -1) {
                const isHoSlip =
                    !s.crew?.armada_id ||
                    (s.details || []).some((d) => /^Upah Harian HO/i.test(String(d.komponen || '')));
                if (!isHoSlip) return false;
            } else if (rekapArmadaFilter.value && Number(s.crew?.armada_id || 0) !== Number(rekapArmadaFilter.value)) {
                return false;
            }
            if (!q) return true;
            return (
                (s.crew?.nama || '').toLowerCase().includes(q) ||
                (s.crew?.pin || '').toLowerCase().includes(q) ||
                (s.crew?.nik || '').toLowerCase().includes(q) ||
                (s.crew?.jabatan?.nama || '').toLowerCase().includes(q)
            );
        })
        .slice()
        .sort((a, b) => {
            const pa = String(a.crew?.pin || '').trim();
            const pb = String(b.crew?.pin || '').trim();
            if (pa && !pb) return -1;
            if (!pa && pb) return 1;
            if (pa !== pb) {
                return pa.localeCompare(pb, undefined, { numeric: true, sensitivity: 'base' });
            }
            return (a.crew?.nama || '').localeCompare(b.crew?.nama || '');
        });
});

const rekapSummary = computed(() => {
    return filteredRekapSlips.value.reduce(
        (acc, s) => {
            acc.pendapatan += Number(s.total_pendapatan || 0);
            acc.pengurang += Number(s.total_pengurang || 0);
            acc.bersih += Number(s.gaji_bersih || 0);
            return acc;
        },
        { pendapatan: 0, pengurang: 0, bersih: 0 }
    );
});
const kasbonList = ref([]);
const claimList = ref([]);
const potonganCutiList = ref([]);
const cutiAbsensiList = ref([]);
const uangMakanList = ref([]);
const proyekMaster = ref([]);
const armadaList = ref([]);
const uangMakanBulanFilter = ref('');
const uangMakanListArmadaFilter = ref(0);
const uangMakanTransferToCrewId = ref(0);
const uangMakanTransferMode = ref('full');
const uangMakanTransferPerHari = ref(20000);
const uangMakanListSearch = ref('');
const uangMakanPage = ref(1);
const uangMakanPerPage = 20;
const uangMakanArmadaFilter = ref(0);
const uangMakanCrewSearch = ref('');
const uangMakanOnlySelected = ref(false);
const crewList = ref([]);
const crewSettings = ref([]);
const crewSettingSearch = ref('');
const selectedCrewSetting = ref(null);
const selectedSlip = ref(null);
const notice = ref('');
const errorMsg = ref('');

const masterForm = reactive({
    tunjangan_proyek: 0,
    tunjangan_opr: 0,
    tunjangan_tambahan: [],
});

// State Import Excel Tunjangan Crew
const importTunjOpen = ref(false);
const importTunjFileInput = ref(null);
const importTunjFileName = ref('');
const importTunjParsing = ref(false);
const importTunjSubmitting = ref(false);
const importTunjReplaceExisting = ref(true);
const importTunjError = ref('');
const importTunjResult = ref(null);
const importTunjRows = ref([]);
const importTunjExtraCols = ref([]);

function openImportTunjanganModal() {
    importTunjOpen.value = true;
    importTunjError.value = '';
    importTunjResult.value = null;
}

function closeImportTunjanganModal() {
    importTunjOpen.value = false;
    importTunjFileName.value = '';
    importTunjRows.value = [];
    importTunjExtraCols.value = [];
    importTunjError.value = '';
    importTunjResult.value = null;
    if (importTunjFileInput.value) importTunjFileInput.value.value = '';
}

function tunjCellText(val) {
    if (val === null || val === undefined) return '';
    if (typeof val === 'string') return val.trim();
    if (typeof val === 'number') return String(val).trim();
    if (typeof val === 'object') {
        if (val.text !== undefined) return String(val.text).trim();
        if (Array.isArray(val.richText)) return val.richText.map((x) => x.text || '').join('').trim();
        if (val.result !== undefined) return tunjCellText(val.result);
    }
    return String(val).trim();
}

function tunjCellNumber(val) {
    if (val === null || val === undefined || val === '') return 0;
    if (typeof val === 'number') return Number.isFinite(val) && val >= 0 ? val : 0;
    const raw = tunjCellText(val).replace(/rp\.?/gi, '').replace(/\s+/g, '');
    if (!raw || raw === '-') return 0;
    const cleaned = raw.replace(/\.(?=\d{3}(\D|$))/g, '').replace(/,/g, '.').replace(/[^0-9.\-]/g, '');
    const num = Number(cleaned);
    return Number.isFinite(num) && num >= 0 ? num : 0;
}

function parseTunjCsv(text) {
    const lines = text.replace(/^\uFEFF/, '').split(/\r?\n/).filter((l) => l.trim() !== '');
    if (!lines.length) return [];
    const delim = (lines[0].match(/;/g) || []).length > (lines[0].match(/,/g) || []).length ? ';' : ',';
    return lines.map((line) => {
        const out = [];
        let cur = '';
        let inQuotes = false;
        for (let i = 0; i < line.length; i++) {
            const ch = line[i];
            if (ch === '"') {
                if (inQuotes && line[i + 1] === '"') {
                    cur += '"';
                    i++;
                } else {
                    inQuotes = !inQuotes;
                }
            } else if (ch === delim && !inQuotes) {
                out.push(cur.trim());
                cur = '';
            } else {
                cur += ch;
            }
        }
        out.push(cur.trim());
        return out;
    });
}

async function onImportTunjFileChange(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    importTunjFileName.value = file.name;
    importTunjError.value = '';
    importTunjResult.value = null;
    importTunjRows.value = [];
    importTunjExtraCols.value = [];
    importTunjParsing.value = true;

    try {
        let matrix = [];
        if (file.name.toLowerCase().endsWith('.csv')) {
            matrix = parseTunjCsv(await file.text());
        } else {
            const ExcelJS = (await import('exceljs')).default;
            const wb = new ExcelJS.Workbook();
            await wb.xlsx.load(await file.arrayBuffer());
            const ws = wb.worksheets[0];
            if (!ws) throw new Error('Worksheet tidak ditemukan di file Excel.');
            ws.eachRow({ includeEmpty: false }, (row) => {
                const vals = [];
                for (let c = 1; c <= row.cellCount; c++) {
                    vals.push(row.getCell(c).value);
                }
                matrix.push(vals);
            });
        }

        if (matrix.length < 2) {
            throw new Error('File tidak memiliki baris data (minimal 1 baris header + 1 baris data).');
        }

        const rawHeaders = matrix[0].map((h) => tunjCellText(h));
        const colRoles = rawHeaders.map((h) => {
            const n = h.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
            if (!n || ['no', 'nomor', 'jabatan', 'posisi', 'armada', 'kapal', 'gaji pokok', 'gaji', 'keterangan', 'catatan'].includes(n)) {
                return { role: 'ignore', label: h };
            }
            if (['pin', 'no pin', 'id pin'].includes(n)) return { role: 'pin', label: h };
            if (['nik', 'no nik', 'nomor induk', 'nomor induk karyawan'].includes(n)) return { role: 'nik', label: h };
            if (['nama', 'nama karyawan', 'nama crew', 'nama lengkap', 'karyawan'].includes(n)) return { role: 'nama', label: h };
            if (['tunjangan proyek', 'tunj proyek', 'tunjangan proyek bulan', 'tunjangan proyek rp'].includes(n) || n.startsWith('tunjangan proyek')) {
                return { role: 'tunjangan_proyek', label: h };
            }
            if (['tunjangan opr', 'tunjangan opr t25', 'tunj opr', 'tunj opr t25', 't25', 'opr t25'].includes(n) || n.startsWith('tunjangan opr')) {
                return { role: 'tunjangan_opr', label: h };
            }
            return { role: 'extra', label: h };
        });

        const hasIdentity = colRoles.some((c) => ['nik', 'pin', 'nama'].includes(c.role));
        if (!hasIdentity) {
            throw new Error('Header wajib tidak ditemukan. Pastikan baris pertama memiliki minimal kolom NIK, PIN, atau Nama Karyawan.');
        }

        const hasProyekCol = colRoles.some((c) => c.role === 'tunjangan_proyek');
        const hasOprCol = colRoles.some((c) => c.role === 'tunjangan_opr');
        const extraColNames = colRoles.filter((c) => c.role === 'extra').map((c) => c.label);
        if (!hasProyekCol && !hasOprCol && !extraColNames.length) {
            throw new Error('Tidak ada kolom tunjangan yang terdeteksi di header (mis. Tunjangan Proyek, Tunjangan OPR (T25), Tunjangan Kinerja, dll.).');
        }
        importTunjExtraCols.value = extraColNames;

        const parsed = [];
        for (let i = 1; i < matrix.length; i++) {
            const rawRow = matrix[i];
            const item = {
                row_number: i + 1,
                pin: '',
                nik: '',
                nama: '',
                has_tunjangan_proyek: hasProyekCol,
                tunjangan_proyek: 0,
                has_tunjangan_opr: hasOprCol,
                tunjangan_opr: 0,
                tunjangan_tambahan: [],
            };

            colRoles.forEach((col, colIdx) => {
                const val = rawRow[colIdx];
                if (col.role === 'pin') item.pin = tunjCellText(val);
                else if (col.role === 'nik') item.nik = tunjCellText(val);
                else if (col.role === 'nama') item.nama = tunjCellText(val);
                else if (col.role === 'tunjangan_proyek') item.tunjangan_proyek = tunjCellNumber(val);
                else if (col.role === 'tunjangan_opr') item.tunjangan_opr = tunjCellNumber(val);
                else if (col.role === 'extra') {
                    const nom = tunjCellNumber(val);
                    if (nom > 0) {
                        item.tunjangan_tambahan.push({ nama: col.label, nominal: nom });
                    }
                }
            });

            if (!item.pin && !item.nik && !item.nama) continue;
            parsed.push(item);
        }

        if (!parsed.length) {
            throw new Error('Tidak ada baris data crew yang ditemukan di dalam file.');
        }

        importTunjRows.value = parsed;
    } catch (err) {
        importTunjError.value = err?.message || 'Gagal membaca file Excel.';
    } finally {
        importTunjParsing.value = false;
    }
}

async function downloadTunjanganTemplate() {
    const ExcelJS = (await import('exceljs')).default;
    const wb = new ExcelJS.Workbook();
    const ws = wb.addWorksheet('Template Tunjangan Crew');

    // Collect existing unique custom allowance names, always include default core columns
    const defaultExtras = ['Tunjangan Kinerja', 'Tunjangan Komunikasi', 'Tunjangan Sertifikat'];
    const existingExtras = [];
    crewSettings.value.forEach((c) => {
        (c.tunjangan_tambahan || []).forEach((tt) => {
            const nm = String(tt.nama || '').trim();
            if (nm && !defaultExtras.some((d) => d.toLowerCase() === nm.toLowerCase()) && !existingExtras.some((e) => e.toLowerCase() === nm.toLowerCase())) {
                existingExtras.push(nm);
            }
        });
    });
    const extraCols = [...defaultExtras, ...existingExtras];

    const columns = [
        { header: 'NIK', key: 'nik', width: 18 },
        { header: 'Nama Karyawan', key: 'nama', width: 26 },
        { header: 'Jabatan', key: 'jabatan', width: 20 },
        { header: 'Tunjangan Proyek', key: 'tunjangan_proyek', width: 18 },
        { header: 'Tunjangan OPR (T25)', key: 'tunjangan_opr', width: 20 },
        ...extraCols.map((nm, i) => ({ header: nm, key: `extra_${i}`, width: 20 })),
    ];
    ws.columns = columns;

    const headerRow = ws.getRow(1);
    headerRow.font = { bold: true, color: { argb: 'FFFFFFFF' } };
    headerRow.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
    headerRow.alignment = { vertical: 'middle', horizontal: 'center' };
    headerRow.height = 24;

    if (crewSettings.value.length) {
        crewSettings.value.forEach((c) => {
            const rowObj = {
                nik: c.nik || '',
                nama: c.nama || '',
                jabatan: c.jabatan || '',
                tunjangan_proyek: Number(c.tunjangan_proyek || 0),
                tunjangan_opr: Number(c.tunjangan_opr || 0),
            };
            extraCols.forEach((nm, i) => {
                const found = (c.tunjangan_tambahan || []).find((tt) => String(tt.nama || '').trim().toLowerCase() === nm.toLowerCase());
                rowObj[`extra_${i}`] = found ? Number(found.nominal || 0) : 0;
            });
            ws.addRow(rowObj);
        });
    } else {
        ws.addRow({
            nik: 'RMS-001',
            nama: 'Budi Santoso',
            jabatan: 'Nakhoda',
            tunjangan_proyek: 1500000,
            extra_0: 500000,
            extra_1: 250000,
            extra_2: 0,
        });
    }

    ws.getColumn('nik').numFmt = '@';
    const buf = await wb.xlsx.writeBuffer();
    const blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'Template_Import_Tunjangan_Crew.xlsx';
    a.click();
    URL.revokeObjectURL(url);
}

async function submitTunjanganImport() {
    if (!importTunjRows.value.length || importTunjSubmitting.value) return;
    importTunjSubmitting.value = true;
    importTunjError.value = '';
    importTunjResult.value = null;
    try {
        const res = await apiRequest('/api/payroll/tunjangan/import', {
            method: 'POST',
            body: JSON.stringify({
                replace_existing: importTunjReplaceExisting.value,
                rows: importTunjRows.value,
            }),
        });
        importTunjResult.value = res;
        notice.value = res.message;
        await load();
        if (!res.errors?.length) {
            importTunjRows.value = [];
            importTunjExtraCols.value = [];
            importTunjFileName.value = '';
            if (importTunjFileInput.value) importTunjFileInput.value.value = '';
        }
    } catch (err) {
        importTunjError.value = err?.message || 'Gagal mengimpor tunjangan crew.';
    } finally {
        importTunjSubmitting.value = false;
    }
}

const crewOptions = computed(() =>
    crewList.value.map((c) => ({ value: c.id, label: c.nama, badge: c.pin || '' }))
);

const filteredCrewSettings = computed(() => {
    const q = crewSettingSearch.value.trim().toLowerCase();
    if (!q) return crewSettings.value;
    return crewSettings.value.filter(
        (c) =>
            (c.nama || '').toLowerCase().includes(q) ||
            (c.pin || '').toLowerCase().includes(q) ||
            (c.nik || '').toLowerCase().includes(q)
    );
});

watch(
    () => props.section,
    () => {
        notice.value = '';
        errorMsg.value = '';
    }
);

function selectCrewSetting(c) {
    selectedCrewSetting.value = c;
    const usePending = c.tunjangan_approval_status && c.tunjangan_approval_status !== 'approved' && c.tunjangan_pending_payload;
    if (usePending) {
        const p = c.tunjangan_pending_payload;
        masterForm.tunjangan_proyek = Number(p.tunjangan_proyek || 0);
        masterForm.tunjangan_opr = Number(p.tunjangan_opr || 0);
        masterForm.tunjangan_tambahan = (p.tunjangan_tambahan || []).map((tt) => ({ ...tt, _locked: false }));
    } else {
        masterForm.tunjangan_proyek = Number(c.tunjangan_proyek || 0);
        masterForm.tunjangan_opr = Number(c.tunjangan_opr || 0);
        masterForm.tunjangan_tambahan = (c.tunjangan_tambahan || []).map((tt) => ({ ...tt, _locked: true }));
    }
}

const canApproveTunjangan = ref(false);
const isPendingTunjanganLock = computed(
    () => !canApproveTunjangan.value && selectedCrewSetting.value?.tunjangan_approval_status === 'pending'
);
const isProyekLocked = computed(() => {
    if (authStore.user?.is_admin) return true;
    if (canApproveTunjangan.value || !selectedCrewSetting.value) return false;
    if (selectedCrewSetting.value.tunjangan_approval_status === 'pending') return true;
    if (selectedCrewSetting.value.tunjangan_approval_status === 'revision') return false;
    return Number(selectedCrewSetting.value.tunjangan_proyek || 0) > 0;
});
const isOprLocked = computed(() => {
    if (authStore.user?.is_admin) return true;
    if (canApproveTunjangan.value || !selectedCrewSetting.value) return false;
    if (selectedCrewSetting.value.tunjangan_approval_status === 'pending') return true;
    if (selectedCrewSetting.value.tunjangan_approval_status === 'revision') return false;
    return Number(selectedCrewSetting.value.tunjangan_opr || 0) > 0;
});
const hasLockedTambahan = computed(() =>
    !canApproveTunjangan.value &&
    selectedCrewSetting.value?.tunjangan_approval_status === 'approved' &&
    masterForm.tunjangan_tambahan.some((tt) => tt._locked)
);
function isTambahanItemLocked(tt) {
    if (authStore.user?.is_admin) return true;
    if (canApproveTunjangan.value || !selectedCrewSetting.value) return false;
    if (selectedCrewSetting.value.tunjangan_approval_status === 'pending') return true;
    if (selectedCrewSetting.value.tunjangan_approval_status === 'revision') return false;
    return Boolean(tt._locked);
}
const pendingTunjanganCrews = computed(() =>
    crewSettings.value.filter((c) => c.tunjangan_approval_status && c.tunjangan_approval_status !== 'approved')
);

async function exportMasterTunjanganExcel() {
    if (!crewSettings.value.length) return;
    const { exportMasterTunjanganXlsx } = await import('@/utils/payrollExcel');
    await exportMasterTunjanganXlsx(crewSettings.value, `daftar-master-tunjangan-crew.xlsx`);
}

function approveCrewTunjangan(c) {
    if (!window.confirm(`ACC & Simpan pengajuan tunjangan untuk ${c.nama}?`)) return;
    return runAction(() =>
        apiRequest(`/api/payroll/crew/${c.id}/tunjangan/approve`, { method: 'POST' })
    );
}

function reviseCrewTunjangan(c) {
    const note = window.prompt(`Masukkan catatan revisi tunjangan untuk ${c.nama}:`, c.tunjangan_approval_note || '');
    if (note === null || !note.trim()) return;
    return runAction(() =>
        apiRequest(`/api/payroll/crew/${c.id}/tunjangan/revise`, {
            method: 'POST',
            body: JSON.stringify({ note: note.trim() }),
        })
    );
}

function addCustomTunjangan() {
    masterForm.tunjangan_tambahan.push({
        nama: '',
        nominal: 0,
        tipe: 'per_hari',
        is_active: true,
    });
}

const periodeFormRef = ref(null);
const editingPeriodeId = ref(null);
const periodeForm = reactive({ nama: '', tanggal_mulai: todayStr(), tanggal_selesai: todayStr() });

function buildPeriodeCutoffName(startStr, endStr) {
    if (!startStr || !endStr) return '';
    const s = String(startStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    const e = String(endStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!s || !e) return '';
    const sDay = Number(s[3]);
    const eDay = Number(e[3]);
    const sMon = (shortMonthsId[Number(s[2]) - 1] || s[2]).toUpperCase();
    const eMon = (shortMonthsId[Number(e[2]) - 1] || e[2]).toUpperCase();
    if (s[1] === e[1]) {
        return `GAJI ${sDay} ${sMon} - ${eDay} ${eMon} ${e[1]}`;
    }
    return `GAJI ${sDay} ${sMon} ${s[1]} - ${eDay} ${eMon} ${e[1]}`;
}

watch(
    () => [periodeForm.tanggal_mulai, periodeForm.tanggal_selesai],
    ([start, end]) => {
        periodeForm.nama = buildPeriodeCutoffName(start, end);
    },
    { immediate: true }
);

const duplicatePeriode = computed(() => {
    if (!periodeForm.tanggal_mulai || !periodeForm.tanggal_selesai) return null;
    return (
        periodes.value.find(
            (p) =>
                p.id !== editingPeriodeId.value &&
                String(p.tanggal_mulai || '').slice(0, 10) === periodeForm.tanggal_mulai &&
                String(p.tanggal_selesai || '').slice(0, 10) === periodeForm.tanggal_selesai
        ) || null
    );
});
const kasbonFormRef = ref(null);
const editingKasbonId = ref(null);
const kasbonForm = reactive({ crew_id: null, tanggal: todayStr(), nominal: 0, jumlah_cicilan: 1, jadwal_cicilan: [], keterangan: '' });
const claimFormRef = ref(null);
const editingClaimId = ref(null);
const claimForm = reactive({ crew_id: null, tanggal: todayStr(), nominal: 0, jumlah_cicilan: 1, jadwal_cicilan: [], keterangan: '' });
const cutiForm = reactive({ crew_id: null, tanggal: todayStr(), nominal: 0, keterangan: '' });
const firstDayOfMonthStr = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`;
};
const fifteenthOfMonthStr = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-15`;
};

const uangMakanForm = reactive({
    tanggal_mulai: firstDayOfMonthStr(),
    tanggal_selesai: fifteenthOfMonthStr(),
    crew_ids: [],
    proyek_status_id: null,
    jenis: 'darat',
    jumlah_hari: 15,
    keterangan: '',
});

const armadaFilterOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...armadaList.value.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

function isCrewEligibleForUangMakan(c) {
    if (c.armada_id) return true;
    const jab = String(c.jabatan || '').trim().toLowerCase().replace(/\s+/g, ' ');
    return jab === 'site engineer' || jab === 'site engineer manager';
}

const filteredUangMakanPickerCrews = computed(() => {
    const q = uangMakanCrewSearch.value.trim().toLowerCase();
    return crewSettings.value.filter((c) => {
        if (!isCrewEligibleForUangMakan(c)) return false;
        if (uangMakanOnlySelected.value && !uangMakanForm.crew_ids.includes(c.id)) return false;
        if (Number(uangMakanArmadaFilter.value) === -1) {
            if (c.armada_id) return false;
        } else if (uangMakanArmadaFilter.value && c.armada_id !== uangMakanArmadaFilter.value) return false;
        if (
            q &&
            !(c.nama || '').toLowerCase().includes(q) &&
            !(c.pin || '').toLowerCase().includes(q) &&
            !(c.nik || '').toLowerCase().includes(q) &&
            !(c.jabatan || '').toLowerCase().includes(q)
        ) {
            return false;
        }
        return true;
    });
});

const uangMakanUsedCrewIdsForCurrentRange = computed(() => {
    const start = String(uangMakanForm.tanggal_mulai || '').slice(0, 10);
    const end = String(uangMakanForm.tanggal_selesai || '').slice(0, 10);
    const used = new Set();
    if (!start || !end) return used;
    for (const um of uangMakanList.value) {
        if (editingUangMakanId.value && um.id === editingUangMakanId.value) continue;
        const uStart = String(um.tanggal_mulai || '').slice(0, 10);
        const uEnd = String(um.tanggal_selesai || '').slice(0, 10);
        if (uStart && uEnd && uStart <= end && uEnd >= start && um.crew_id) {
            used.add(Number(um.crew_id));
        }
    }
    return used;
});

watch(uangMakanUsedCrewIdsForCurrentRange, (usedSet) => {
    if (!uangMakanForm.crew_ids.length) return;
    const filtered = uangMakanForm.crew_ids.filter((id) => !usedSet.has(Number(id)));
    if (filtered.length !== uangMakanForm.crew_ids.length) {
        uangMakanForm.crew_ids = filtered;
    }
});

const selectableUangMakanPickerCrews = computed(() =>
    filteredUangMakanPickerCrews.value.filter((c) => !uangMakanUsedCrewIdsForCurrentRange.value.has(Number(c.id)))
);

const allFilteredUangMakanSelected = computed(
    () =>
        selectableUangMakanPickerCrews.value.length > 0 &&
        selectableUangMakanPickerCrews.value.every((c) => uangMakanForm.crew_ids.includes(c.id))
);

function toggleAllFilteredUangMakan(e) {
    const visibleIds = selectableUangMakanPickerCrews.value.map((c) => c.id);
    if (e.target.checked) {
        uangMakanForm.crew_ids = Array.from(new Set([...uangMakanForm.crew_ids, ...visibleIds]));
    } else {
        uangMakanForm.crew_ids = uangMakanForm.crew_ids.filter((id) => !visibleIds.includes(id));
    }
}

function toggleUangMakanCrew(id) {
    if (uangMakanUsedCrewIdsForCurrentRange.value.has(Number(id))) return;
    const idx = uangMakanForm.crew_ids.indexOf(id);
    if (idx >= 0) {
        uangMakanForm.crew_ids.splice(idx, 1);
    } else {
        uangMakanForm.crew_ids.push(id);
    }
}

function onUangMakanDateChange() {
    if (uangMakanForm.tanggal_selesai < uangMakanForm.tanggal_mulai) {
        uangMakanForm.tanggal_selesai = uangMakanForm.tanggal_mulai;
    }
    syncUangMakanDays();
}

function syncUangMakanDays() {
    if (!uangMakanForm.tanggal_mulai || !uangMakanForm.tanggal_selesai) return;
    const d1 = new Date(uangMakanForm.tanggal_mulai + 'T00:00:00');
    const d2 = new Date(uangMakanForm.tanggal_selesai + 'T00:00:00');
    const diff = Math.round((d2 - d1) / 86400000) + 1;
    uangMakanForm.jumlah_hari = Math.max(1, diff);
}

function setUangMakanShortcut(type) {
    const base = uangMakanForm.tanggal_mulai
        ? new Date(uangMakanForm.tanggal_mulai + 'T00:00:00')
        : new Date();
    const y = base.getFullYear();
    const m = base.getMonth() + 1;
    const ym = `${y}-${String(m).padStart(2, '0')}`;
    const lastDay = new Date(y, m, 0).getDate();

    if (type === '1_15') {
        uangMakanForm.tanggal_mulai = `${ym}-01`;
        uangMakanForm.tanggal_selesai = `${ym}-15`;
    } else if (type === '16_end') {
        uangMakanForm.tanggal_mulai = `${ym}-16`;
        uangMakanForm.tanggal_selesai = `${ym}-${String(lastDay).padStart(2, '0')}`;
    } else {
        uangMakanForm.tanggal_mulai = `${ym}-01`;
        uangMakanForm.tanggal_selesai = `${ym}-${String(lastDay).padStart(2, '0')}`;
    }
    syncUangMakanDays();
}

const uangMakanLokasiOptions = computed(() =>
    proyekMaster.value.map((p) => {
        const rate = uangMakanForm.jenis === 'laut' ? Number(p.uang_makan_laut || 0) : Number(p.uang_makan_darat || 0);
        return {
            value: p.id,
            label: `${p.nama} — ${formatRupiah(rate)}`,
            badge: p.kode || '',
        };
    })
);

const selectedUangMakanLokasi = computed(() =>
    proyekMaster.value.find((p) => p.id === uangMakanForm.proyek_status_id) || null
);

const selectedUangMakanTarif = computed(() => {
    if (!selectedUangMakanLokasi.value) return 0;
    return uangMakanForm.jenis === 'laut'
        ? Number(selectedUangMakanLokasi.value.uang_makan_laut || 0)
        : Number(selectedUangMakanLokasi.value.uang_makan_darat || 0);
});

const uangMakanTotalPreview = computed(() =>
    Math.round(selectedUangMakanTarif.value * Math.max(1, Number(uangMakanForm.jumlah_hari || 1)))
);

const filteredUangMakanList = computed(() => {
    const q = uangMakanListSearch.value.trim().toLowerCase();
    const armId = Number(uangMakanListArmadaFilter.value || 0);
    return uangMakanList.value.filter((um) => {
        if (uangMakanBulanFilter.value) {
            if ((um.bulan || um.tanggal_mulai?.slice(0, 7) || '') !== uangMakanBulanFilter.value) return false;
        }
        if (armId === -1) {
            if (um.crew?.armada_id) return false;
        } else if (armId > 0) {
            if (Number(um.crew?.armada_id || 0) !== armId) return false;
        }
        if (q) {
            const match =
                String(um.crew?.nama || '').toLowerCase().includes(q) ||
                String(um.crew?.pin || '').toLowerCase().includes(q) ||
                String(um.crew?.nik || '').toLowerCase().includes(q) ||
                String(um.crew?.jabatan?.nama || '').toLowerCase().includes(q) ||
                String(um.crew?.armada?.nama || '').toLowerCase().includes(q) ||
                String(um.crew?.armada?.kode || '').toLowerCase().includes(q);
            if (!match) return false;
        }
        return true;
    });
});

const uangMakanTransferCrewPool = computed(() => {
    const source = selectedUangMakanList.value.length > 0 ? selectedUangMakanList.value : filteredUangMakanList.value;
    const map = new Map();
    for (const um of source) {
        if (um.crew?.id && !map.has(um.crew.id)) {
            map.set(um.crew.id, um.crew);
        }
    }
    return Array.from(map.values()).sort((a, b) =>
        String(a.nama || '').localeCompare(String(b.nama || ''), 'id', { sensitivity: 'base' })
    );
});

const uangMakanTransferOptions = computed(() =>
    uangMakanTransferCrewPool.value.map((c) => ({
        value: c.id,
        label: c.nama || '-',
        badge: c.nama_bank || c.jabatan?.nama || '',
    }))
);

const selectedUangMakanTransferCrew = computed(() => {
    const id = Number(uangMakanTransferToCrewId.value || 0);
    if (!id) return null;
    return uangMakanTransferCrewPool.value.find((c) => Number(c.id) === id) || null;
});

watch(uangMakanTransferCrewPool, (pool) => {
    const id = Number(uangMakanTransferToCrewId.value || 0);
    if (id && !pool.some((c) => Number(c.id) === id)) {
        uangMakanTransferToCrewId.value = 0;
        uangMakanTransferMode.value = 'full';
    }
});

watch(uangMakanTransferToCrewId, (val) => {
    if (!Number(val || 0)) {
        uangMakanTransferMode.value = 'full';
    }
});

const paginatedUangMakanList = computed(() => {
    const start = (uangMakanPage.value - 1) * uangMakanPerPage;
    return filteredUangMakanList.value.slice(start, start + uangMakanPerPage);
});

watch([uangMakanBulanFilter, uangMakanListArmadaFilter, uangMakanListSearch], () => {
    uangMakanPage.value = 1;
});

watch(
    () => filteredUangMakanList.value.length,
    (len) => {
        const maxPage = Math.max(1, Math.ceil(len / uangMakanPerPage));
        if (uangMakanPage.value > maxPage) uangMakanPage.value = maxPage;
    }
);

const bpjsFormRef = ref(null);
const bpjsPickerSearch = ref('');
const bpjsArmadaFilter = ref(0);
const bpjsOnlySelected = ref(false);
const editingBpjsCrewName = ref('');
const bpjsForm = reactive({
    bpjs_tk: 0,
    bpjs_kes: 0,
    crew_ids: [],
});

const filteredBpjsPickerCrews = computed(() => {
    const q = bpjsPickerSearch.value.trim().toLowerCase();
    return crewSettings.value.filter((c) => {
        if (bpjsOnlySelected.value && !bpjsForm.crew_ids.includes(c.id)) return false;
        if (Number(bpjsArmadaFilter.value) === -1) {
            if (c.armada_id) return false;
        } else if (bpjsArmadaFilter.value && c.armada_id !== bpjsArmadaFilter.value) return false;
        if (
            q &&
            !(c.nama || '').toLowerCase().includes(q) &&
            !(c.pin || '').toLowerCase().includes(q) &&
            !(c.nik || '').toLowerCase().includes(q) &&
            !(c.jabatan || '').toLowerCase().includes(q)
        ) {
            return false;
        }
        return true;
    });
});

const allFilteredBpjsSelected = computed(
    () =>
        filteredBpjsPickerCrews.value.length > 0 &&
        filteredBpjsPickerCrews.value.every((c) => bpjsForm.crew_ids.includes(c.id))
);

function toggleAllFilteredBpjs(e) {
    const visibleIds = filteredBpjsPickerCrews.value.map((c) => c.id);
    if (e.target.checked) {
        bpjsForm.crew_ids = Array.from(new Set([...bpjsForm.crew_ids, ...visibleIds]));
    } else {
        bpjsForm.crew_ids = bpjsForm.crew_ids.filter((id) => !visibleIds.includes(id));
    }
}

const filteredBpjsTableCrews = computed(() => {
    return filteredCrewSettings.value.filter(
        (c) => Number(c.bpjs_tk || 0) > 0 || Number(c.bpjs_kes || 0) > 0
    );
});

function toggleBpjsCrew(id) {
    const idx = bpjsForm.crew_ids.indexOf(id);
    if (idx >= 0) {
        bpjsForm.crew_ids.splice(idx, 1);
    } else {
        bpjsForm.crew_ids.push(id);
    }
}

function selectAllBpjsCrews() {
    const visibleIds = filteredBpjsPickerCrews.value.map((c) => c.id);
    bpjsForm.crew_ids = Array.from(new Set([...bpjsForm.crew_ids, ...visibleIds]));
}

function clearBpjsCrews() {
    bpjsForm.crew_ids = [];
    editingBpjsCrewName.value = '';
}

function editBpjsCrew(c) {
    bpjsForm.bpjs_tk = Number(c.bpjs_tk || 0);
    bpjsForm.bpjs_kes = Number(c.bpjs_kes || 0);
    bpjsForm.crew_ids = [c.id];
    editingBpjsCrewName.value = c.nama;
    bpjsFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cancelEditBpjs() {
    bpjsForm.bpjs_tk = 0;
    bpjsForm.bpjs_kes = 0;
    bpjsForm.crew_ids = [];
    editingBpjsCrewName.value = '';
}

async function load({ silent = false } = {}) {
    const q = selectedPeriodeId.value ? `?periode_id=${selectedPeriodeId.value}` : '';
    const res = await apiRequest(`/api/payroll${q}`, { silent });
    periodes.value = res.periodes || [];
    if (!selectedPeriodeId.value && res.active_periode_id) {
        selectedPeriodeId.value = res.active_periode_id;
    }
    if (!silent) syncUangMakanDays();
    slips.value = res.slips || [];
    kasbonList.value = res.kasbon || [];
    claimList.value = res.claim || [];
    potonganCutiList.value = res.potongan_cuti || [];
    cutiAbsensiList.value = res.cuti_absensi || [];
    uangMakanList.value = res.uang_makan || [];
    proyekMaster.value = res.proyek_master || [];
    armadaList.value = res.armada || [];
    crewList.value = res.crews || [];
    crewSettings.value = res.crew_settings || [];
    canApproveTunjangan.value = Boolean(res.can_approve_tunjangan);

    if (!selectedCrewSetting.value && crewSettings.value.length > 0) {
        selectCrewSetting(crewSettings.value[0]);
    } else if (selectedCrewSetting.value) {
        const prev = selectedCrewSetting.value;
        const refreshed = crewSettings.value.find((x) => x.id === prev.id);
        if (refreshed) {
            if (!silent) {
                selectCrewSetting(refreshed);
            } else {
                const statusChanged =
                    prev.tunjangan_approval_status !== refreshed.tunjangan_approval_status ||
                    prev.tunjangan_approval_note !== refreshed.tunjangan_approval_note ||
                    Number(prev.tunjangan_proyek || 0) !== Number(refreshed.tunjangan_proyek || 0) ||
                    Number(prev.tunjangan_opr || 0) !== Number(refreshed.tunjangan_opr || 0) ||
                    JSON.stringify(prev.tunjangan_tambahan || []) !== JSON.stringify(refreshed.tunjangan_tambahan || []);
                if (statusChanged) {
                    selectCrewSetting(refreshed);
                } else {
                    selectedCrewSetting.value = refreshed;
                }
            }
        }
    }
}

async function runAction(fn) {
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await fn();
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

const saveCrewMaster = () => {
    if (!selectedCrewSetting.value) return;
    return runAction(() =>
        apiRequest(`/api/payroll/crew/${selectedCrewSetting.value.id}/master`, {
            method: 'PUT',
            body: JSON.stringify({
                tunjangan_proyek: Number(masterForm.tunjangan_proyek || 0),
                tunjangan_opr: Number(masterForm.tunjangan_opr || 0),
                tunjangan_tambahan: masterForm.tunjangan_tambahan,
            }),
        })
    );
};

const saveBpjsBulk = () =>
    runAction(async () => {
        const res = await apiRequest('/api/payroll/bpjs/bulk', {
            method: 'POST',
            body: JSON.stringify({
                crew_ids: bpjsForm.crew_ids,
                bpjs_tk: Number(bpjsForm.bpjs_tk || 0),
                bpjs_kes: Number(bpjsForm.bpjs_kes || 0),
            }),
        });
        bpjsForm.crew_ids = [];
        editingBpjsCrewName.value = '';
        return res;
    });

const deleteBpjsCrew = (c) => {
    if (!window.confirm(`Hapus potongan BPJS untuk ${c.nama}?`)) return;
    runAction(() => apiRequest(`/api/payroll/crew/${c.id}/bpjs`, { method: 'DELETE' }));
};

function editPeriode(p) {
    editingPeriodeId.value = p.id;
    periodeForm.nama = p.nama;
    periodeForm.tanggal_mulai = p.tanggal_mulai;
    periodeForm.tanggal_selesai = p.tanggal_selesai;
    periodeFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cancelEditPeriode() {
    editingPeriodeId.value = null;
    periodeForm.nama = '';
    periodeForm.tanggal_mulai = todayStr();
    periodeForm.tanggal_selesai = todayStr();
}

const savePeriode = () =>
    runAction(async () => {
        const isEdit = Boolean(editingPeriodeId.value);
        const url = isEdit ? `/api/payroll/periode/${editingPeriodeId.value}` : '/api/payroll/periode';
        const method = isEdit ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(periodeForm) });
        cancelEditPeriode();
        return res;
    });

const deletePeriode = (p) => {
    if (!window.confirm(`Hapus periode "${p.nama}" beserta slip gaji draft di dalamnya?`)) return;
    if (editingPeriodeId.value === p.id) cancelEditPeriode();
    runAction(() => apiRequest(`/api/payroll/periode/${p.id}`, { method: 'DELETE' }));
};

const periodeHasSlips = (periodeId) =>
    slips.value.some((s) => Number(s.periode_cutoff_id ?? s.periode?.id ?? 0) === Number(periodeId));

const generate = (id) =>
    runAction(async () => {
        const res = await apiRequest(`/api/payroll/periode/${id}/generate`, { method: 'POST' });
        slipPeriodeFilter.value = String(id);
        return res;
    });
const closePeriode = (id) => runAction(() => apiRequest(`/api/payroll/periode/${id}/close`, { method: 'POST' }));
const reopenPeriode = (p) => {
    if (!window.confirm(`Buka kembali periode cut off "${p.nama}" agar slip gaji bisa dihitung ulang?`)) return;
    runAction(() => apiRequest(`/api/payroll/periode/${p.id}/reopen`, { method: 'POST' }));
};

const kasbonJadwalSum = computed(() =>
    (kasbonForm.jadwal_cicilan || []).reduce((sum, v) => sum + Math.round(Number(v || 0)), 0)
);

const kasbonJadwalDiff = computed(() => Math.round(Number(kasbonForm.nominal || 0)) - kasbonJadwalSum.value);

function buildEvenSchedule(total, count) {
    const n = Math.max(1, Math.min(60, Math.round(Number(count || 1))));
    const amt = Math.max(0, Math.round(Number(total || 0)));
    if (n <= 1) return [];
    const base = Math.floor(amt / n);
    const list = Array.from({ length: n }, () => base);
    list[n - 1] = amt - base * (n - 1);
    return list;
}

function distributeKasbonEvenly() {
    kasbonForm.jadwal_cicilan = buildEvenSchedule(kasbonForm.nominal, kasbonForm.jumlah_cicilan);
}

function distributeKasbonRounded(step = 100000) {
    const n = Math.max(1, Math.min(60, Math.round(Number(kasbonForm.jumlah_cicilan || 1))));
    const amt = Math.max(0, Math.round(Number(kasbonForm.nominal || 0)));
    if (n <= 1) {
        kasbonForm.jadwal_cicilan = [];
        return;
    }
    const base = Math.floor(amt / n / step) * step;
    if (base <= 0) {
        distributeKasbonEvenly();
        return;
    }
    const list = Array.from({ length: n }, () => base);
    list[n - 1] = amt - base * (n - 1);
    kasbonForm.jadwal_cicilan = list;
}

function adjustLastKasbonInstallment() {
    const n = kasbonForm.jadwal_cicilan.length;
    if (n < 1) return;
    const sumBeforeLast = kasbonForm.jadwal_cicilan
        .slice(0, n - 1)
        .reduce((s, v) => s + Math.round(Number(v || 0)), 0);
    const remainder = Math.round(Number(kasbonForm.nominal || 0)) - sumBeforeLast;
    kasbonForm.jadwal_cicilan[n - 1] = Math.max(0, remainder);
}

function onKasbonNominalOrCountChange() {
    const n = Math.max(1, Math.min(60, Math.round(Number(kasbonForm.jumlah_cicilan || 1))));
    if (n <= 1) {
        kasbonForm.jadwal_cicilan = [];
        return;
    }
    distributeKasbonRounded(100000);
}

function formatKasbonPerBulan(k) {
    const jadwal = Array.isArray(k.jadwal_cicilan) ? k.jadwal_cicilan.map((v) => Number(v || 0)) : [];
    if (jadwal.length > 1) {
        const minV = Math.min(...jadwal);
        const maxV = Math.max(...jadwal);
        if (minV !== maxV) {
            return `${formatRupiah(minV)} – ${formatRupiah(maxV)}`;
        }
        return formatRupiah(minV);
    }
    return formatRupiah(k.nominal_per_bulan ?? Math.round(k.nominal / Math.max(1, k.jumlah_cicilan || 1)));
}

function editKasbon(k) {
    editingKasbonId.value = k.id;
    kasbonForm.crew_id = k.crew_id;
    kasbonForm.tanggal = k.tanggal;
    kasbonForm.nominal = Number(k.nominal || 0);
    kasbonForm.jumlah_cicilan = Number(k.jumlah_cicilan || 1);
    if (Array.isArray(k.jadwal_cicilan) && k.jadwal_cicilan.length === kasbonForm.jumlah_cicilan) {
        kasbonForm.jadwal_cicilan = k.jadwal_cicilan.map((v) => Number(v || 0));
    } else if (kasbonForm.jumlah_cicilan > 1) {
        kasbonForm.jadwal_cicilan = buildEvenSchedule(kasbonForm.nominal, kasbonForm.jumlah_cicilan);
    } else {
        kasbonForm.jadwal_cicilan = [];
    }
    kasbonForm.keterangan = k.keterangan || '';
    kasbonFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cancelEditKasbon() {
    editingKasbonId.value = null;
    kasbonForm.crew_id = null;
    kasbonForm.tanggal = todayStr();
    kasbonForm.nominal = 0;
    kasbonForm.jumlah_cicilan = 1;
    kasbonForm.jadwal_cicilan = [];
    kasbonForm.keterangan = '';
}

const saveKasbon = () =>
    runAction(async () => {
        const isEdit = Boolean(editingKasbonId.value);
        const url = isEdit ? `/api/payroll/kasbon/${editingKasbonId.value}` : '/api/payroll/kasbon';
        const method = isEdit ? 'PUT' : 'POST';
        const payload = {
            ...kasbonForm,
            jadwal_cicilan:
                (kasbonForm.jumlah_cicilan || 1) > 1 && kasbonForm.jadwal_cicilan.length === kasbonForm.jumlah_cicilan
                    ? kasbonForm.jadwal_cicilan.map((v) => Math.round(Number(v || 0)))
                    : null,
        };
        const res = await apiRequest(url, { method, body: JSON.stringify(payload) });
        cancelEditKasbon();
        return res;
    });

const deleteKasbon = (k) => {
    if (!window.confirm(`Hapus kasbon ${k.crew?.nama}?`)) return;
    if (editingKasbonId.value === k.id) cancelEditKasbon();
    runAction(() => apiRequest(`/api/payroll/kasbon/${k.id}`, { method: 'DELETE' }));
};

const claimJadwalSum = computed(() =>
    (claimForm.jadwal_cicilan || []).reduce((sum, v) => sum + Math.round(Number(v || 0)), 0)
);

const claimJadwalDiff = computed(() => Math.round(Number(claimForm.nominal || 0)) - claimJadwalSum.value);

function distributeClaimEvenly() {
    claimForm.jadwal_cicilan = buildEvenSchedule(claimForm.nominal, claimForm.jumlah_cicilan);
}

function distributeClaimRounded(step = 100000) {
    const n = Math.max(1, Math.min(60, Math.round(Number(claimForm.jumlah_cicilan || 1))));
    const amt = Math.max(0, Math.round(Number(claimForm.nominal || 0)));
    if (n <= 1) {
        claimForm.jadwal_cicilan = [];
        return;
    }
    const base = Math.floor(amt / n / step) * step;
    if (base <= 0) {
        distributeClaimEvenly();
        return;
    }
    const list = Array.from({ length: n }, () => base);
    list[n - 1] = amt - base * (n - 1);
    claimForm.jadwal_cicilan = list;
}

function adjustLastClaimInstallment() {
    const n = claimForm.jadwal_cicilan.length;
    if (n < 1) return;
    const sumBeforeLast = claimForm.jadwal_cicilan
        .slice(0, n - 1)
        .reduce((s, v) => s + Math.round(Number(v || 0)), 0);
    const remainder = Math.round(Number(claimForm.nominal || 0)) - sumBeforeLast;
    claimForm.jadwal_cicilan[n - 1] = Math.max(0, remainder);
}

function onClaimNominalOrCountChange() {
    const n = Math.max(1, Math.min(60, Math.round(Number(claimForm.jumlah_cicilan || 1))));
    if (n <= 1) {
        claimForm.jadwal_cicilan = [];
        return;
    }
    distributeClaimRounded(100000);
}

function editClaim(cl) {
    editingClaimId.value = cl.id;
    claimForm.crew_id = cl.crew_id;
    claimForm.tanggal = cl.tanggal;
    claimForm.nominal = Number(cl.nominal || 0);
    claimForm.jumlah_cicilan = Number(cl.jumlah_cicilan || 1);
    if (Array.isArray(cl.jadwal_cicilan) && cl.jadwal_cicilan.length === claimForm.jumlah_cicilan) {
        claimForm.jadwal_cicilan = cl.jadwal_cicilan.map((v) => Number(v || 0));
    } else if (claimForm.jumlah_cicilan > 1) {
        claimForm.jadwal_cicilan = buildEvenSchedule(claimForm.nominal, claimForm.jumlah_cicilan);
    } else {
        claimForm.jadwal_cicilan = [];
    }
    claimForm.keterangan = cl.keterangan || '';
    claimFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cancelEditClaim() {
    editingClaimId.value = null;
    claimForm.crew_id = null;
    claimForm.tanggal = todayStr();
    claimForm.nominal = 0;
    claimForm.jumlah_cicilan = 1;
    claimForm.jadwal_cicilan = [];
    claimForm.keterangan = '';
}

const saveClaim = () =>
    runAction(async () => {
        const isEdit = Boolean(editingClaimId.value);
        const url = isEdit ? `/api/payroll/claim/${editingClaimId.value}` : '/api/payroll/claim';
        const method = isEdit ? 'PUT' : 'POST';
        const payload = {
            ...claimForm,
            jadwal_cicilan:
                (claimForm.jumlah_cicilan || 1) > 1 && claimForm.jadwal_cicilan.length === claimForm.jumlah_cicilan
                    ? claimForm.jadwal_cicilan.map((v) => Math.round(Number(v || 0)))
                    : null,
        };
        const res = await apiRequest(url, { method, body: JSON.stringify(payload) });
        cancelEditClaim();
        return res;
    });

const deleteClaim = (cl) => {
    if (!window.confirm(`Hapus klaim ${cl.crew?.nama}?`)) return;
    if (editingClaimId.value === cl.id) cancelEditClaim();
    runAction(() => apiRequest(`/api/payroll/claim/${cl.id}`, { method: 'DELETE' }));
};

const savePotonganCuti = () =>
    runAction(async () => {
        const res = await apiRequest('/api/payroll/cuti', { method: 'POST', body: JSON.stringify(cutiForm) });
        cutiForm.nominal = 0;
        cutiForm.keterangan = '';
        return res;
    });

const deletePotonganCuti = (ct) => {
    if (!window.confirm(`Hapus potongan cuti ${ct.crew?.nama}?`)) return;
    runAction(() => apiRequest(`/api/payroll/cuti/${ct.id}`, { method: 'DELETE' }));
};

const uangMakanFormRef = ref(null);
const editingUangMakanId = ref(null);
const editingUangMakanCrewName = ref('');

function editUangMakan(um) {
    editingUangMakanId.value = um.id;
    editingUangMakanCrewName.value = um.crew?.nama || '-';
    uangMakanForm.tanggal_mulai = um.tanggal_mulai || firstDayOfMonthStr();
    uangMakanForm.tanggal_selesai = um.tanggal_selesai || fifteenthOfMonthStr();
    uangMakanForm.crew_ids = um.crew_id ? [Number(um.crew_id)] : [];
    uangMakanForm.proyek_status_id = um.proyek_status_id ? Number(um.proyek_status_id) : null;
    uangMakanForm.jenis = um.jenis === 'laut' ? 'laut' : 'darat';
    uangMakanForm.jumlah_hari = Number(um.jumlah_hari || 1);
    uangMakanForm.keterangan = um.keterangan || '';
    uangMakanOnlySelected.value = true;
    uangMakanFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cancelEditUangMakan() {
    editingUangMakanId.value = null;
    editingUangMakanCrewName.value = '';
    uangMakanForm.crew_ids = [];
    uangMakanForm.keterangan = '';
    uangMakanOnlySelected.value = false;
    syncUangMakanDays();
}

const saveUangMakan = () =>
    runAction(async () => {
        if (editingUangMakanId.value) {
            const crewId = uangMakanForm.crew_ids[0];
            const res = await apiRequest(`/api/payroll/uang-makan/${editingUangMakanId.value}`, {
                method: 'PUT',
                body: JSON.stringify({
                    tanggal_mulai: uangMakanForm.tanggal_mulai,
                    tanggal_selesai: uangMakanForm.tanggal_selesai,
                    crew_id: crewId,
                    proyek_status_id: uangMakanForm.proyek_status_id,
                    jenis: uangMakanForm.jenis,
                    jumlah_hari: uangMakanForm.jumlah_hari,
                    keterangan: uangMakanForm.keterangan,
                }),
            });
            cancelEditUangMakan();
            return res;
        }
        const res = await apiRequest('/api/payroll/uang-makan', {
            method: 'POST',
            body: JSON.stringify(uangMakanForm),
        });
        uangMakanForm.crew_ids = [];
        uangMakanForm.keterangan = '';
        syncUangMakanDays();
        return res;
    });

const deleteUangMakan = (um) => {
    if (!window.confirm(`Hapus uang makan ${um.crew?.nama} (${um.proyek_status?.nama})?`)) return;
    if (editingUangMakanId.value === um.id) cancelEditUangMakan();
    runAction(() => apiRequest(`/api/payroll/uang-makan/${um.id}`, { method: 'DELETE' }));
};

const bulkDeleteSelectedUangMakan = () => {
    const ids = selectedUangMakanList.value.map((um) => um.id);
    if (!ids.length) return;
    if (!window.confirm(`Hapus ${ids.length} data uang makan terpilih sekaligus?`)) return;
    if (editingUangMakanId.value && ids.includes(editingUangMakanId.value)) cancelEditUangMakan();
    runAction(async () => {
        const res = await apiRequest('/api/payroll/uang-makan/bulk-delete', {
            method: 'POST',
            body: JSON.stringify({ ids }),
        });
        selectedUangMakanIds.value = [];
        return res;
    });
};

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatAngka(val) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(Number(val || 0)));
}

function formatPrintTimestamp() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

function buildSlipPrintHtml(slipList) {
    const printedAt = formatPrintTimestamp();
    const logoFullUrl = `${window.location.origin}/images/rimasa-logo.png`;
    const logoIconUrl = `${window.location.origin}/images/rimasa-icon.png`;

    const pages = slipList
        .map((s) => {
            const pendapatan = (s.details || []).filter((x) => x.jenis === 'pendapatan');
            const pengurang = (s.details || []).filter((x) => x.jenis === 'pengurang' && Number(x.nominal) > 0);

            const pendapatanRows = pendapatan.length
                ? pendapatan
                      .map(
                          (d) =>
                              `<tr><td>${escapeHtml(formatKomponenLabel(d.komponen))}</td><td class="num">${escapeHtml(formatAngka(d.nominal))}</td></tr>`
                      )
                      .join('')
                : `<tr><td colspan="2" class="muted">-</td></tr>`;

            const pengurangRows = pengurang.length
                ? pengurang
                      .map(
                          (d) =>
                              `<tr><td>${escapeHtml(formatKomponenLabel(d.komponen))}</td><td class="num">${escapeHtml(formatAngka(d.nominal))}</td></tr>`
                      )
                      .join('')
                : `<tr><td colspan="2" class="muted">-</td></tr>`;

            const armadaNama = s.crew?.armada?.nama || s.crew?.armada?.kode || '';
            const divisiNama = s.crew?.armada?.jenis_aset?.nama || '';
            const armadaLabel = armadaNama
                ? (divisiNama ? `${armadaNama} / ${divisiNama}` : armadaNama)
                : 'Crew';
            const noRekLabel = [s.crew?.nama_bank, s.crew?.no_rekening].filter(Boolean).join(' ') || '-';
            const atasNama = (s.crew?.nama_pemilik_rekening || s.crew?.nama || '-').toUpperCase();
            const crewNama = (s.crew?.nama || '-').toUpperCase();
            const jabatanNama = (s.crew?.jabatan?.nama || '-').toUpperCase();
            const periodeNama = s.periode?.nama || '-';
            const noTransaksi = `SG-${String(s.periode_cutoff_id ?? s.periode?.id ?? 0).padStart(2, '0')}-${String(s.id ?? 0).padStart(5, '0')}`;

            return `
                <section class="slip-page">
                    <div class="slip-box">
                        <!-- Header -->
                        <div class="slip-head">
                            <div class="brand">
                                <img src="${escapeHtml(logoFullUrl)}" alt="RIMASA" class="brand-logo-full" />
                            </div>
                            <div class="doc-title">SLIP GAJI</div>
                        </div>

                        <!-- Metadata 2 Kolom -->
                        <div class="meta-grid">
                            <table class="meta-tbl">
                                <tr><td class="lbl">Armada / Divisi</td><td class="sep">:</td><td>${escapeHtml(armadaLabel)}</td></tr>
                                <tr><td class="lbl">Periode</td><td class="sep">:</td><td>${escapeHtml(periodeNama)}</td></tr>
                                <tr><td class="lbl">Jabatan</td><td class="sep">:</td><td>${escapeHtml(jabatanNama)}</td></tr>
                                <tr><td class="lbl">No Rek</td><td class="sep">:</td><td>${escapeHtml(noRekLabel)}</td></tr>
                            </table>
                            <table class="meta-tbl">
                                <tr><td class="lbl">NIK</td><td class="sep">:</td><td>${escapeHtml(s.crew?.nik || '-')}</td></tr>
                                <tr><td class="lbl">Nama</td><td class="sep">:</td><td class="bold">${escapeHtml(crewNama)}</td></tr>
                                <tr><td class="lbl">No Transaksi</td><td class="sep">:</td><td>${escapeHtml(noTransaksi)}</td></tr>
                                <tr><td class="lbl">Atas Nama</td><td class="sep">:</td><td>${escapeHtml(atasNama)}</td></tr>
                            </table>
                        </div>

                        <!-- Rincian Penerimaan & Potongan -->
                        <div class="body-wrap">
                            <div class="watermark">
                                <img src="${escapeHtml(logoIconUrl)}" alt="" class="watermark-img" />
                            </div>
                            <div class="columns">
                                <div>
                                    <div class="sec-head">Penerimaan ( + )</div>
                                    <table class="item-tbl">
                                        <tbody>${pendapatanRows}</tbody>
                                        <tfoot>
                                            <tr>
                                                <td class="tot-lbl">Total Penerimaan</td>
                                                <td class="num bold">${escapeHtml(formatAngka(s.total_pendapatan))}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <div>
                                    <div class="sec-head">Potongan ( - )</div>
                                    <table class="item-tbl">
                                        <tbody>${pengurangRows}</tbody>
                                        <tfoot>
                                            <tr>
                                                <td class="tot-lbl">Total Potongan</td>
                                                <td class="num bold">${escapeHtml(formatAngka(s.total_pengurang))}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <!-- Gaji Diterima & Keterangan -->
                            <div class="net-row">
                                <div class="net-left">
                                    <span class="net-underline">Gaji yang diterima:</span>
                                    <span class="net-underline num">Rp ${escapeHtml(formatAngka(s.gaji_bersih))}</span>
                                </div>
                                <div class="net-right">
                                    <span>Ket: GAJI CREW ${escapeHtml(periodeNama.toUpperCase())}</span>
                                    <span>Tgl. Cetak : ${escapeHtml(printedAt)}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Garis Potong -->
                        <div class="cut-line">
                            <span class="scissors">&#9986;</span>
                        </div>

                        <!-- Bagian Bawah (Bukti Penyerahan / Tanda Tangan) -->
                        <div class="stub-grid">
                            <table class="meta-tbl stub-meta">
                                <tr><td class="lbl">Periode</td><td class="sep">:</td><td>${escapeHtml(periodeNama)}</td></tr>
                                <tr><td class="lbl">NIK</td><td class="sep">:</td><td>${escapeHtml(s.crew?.nik || '-')}</td></tr>
                                <tr><td class="lbl">Nama</td><td class="sep">:</td><td class="bold">${escapeHtml(crewNama)}</td></tr>
                                <tr><td class="lbl">Jabatan</td><td class="sep">:</td><td>${escapeHtml(jabatanNama)}</td></tr>
                                <tr><td class="lbl">Armada</td><td class="sep">:</td><td>${escapeHtml(armadaLabel)}</td></tr>
                            </table>

                            <div class="stub-right">
                                <div class="stub-net">
                                    <span class="net-underline">Gaji yang diterima:</span>
                                    <span class="net-underline num">Rp ${escapeHtml(formatAngka(s.gaji_bersih))}</span>
                                </div>
                                <div class="sign-grid">
                                    <div class="sign-col">
                                        <div>Diserahkan oleh,</div>
                                        <div class="sign-space"></div>
                                        <div>( .................................... )</div>
                                    </div>
                                    <div class="sign-col">
                                        <div>Diterima oleh,</div>
                                        <div class="sign-space"></div>
                                        <div class="bold">${escapeHtml(crewNama)}</div>
                                        <div class="stamp">Tgl. Cetak : ${escapeHtml(printedAt)}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            `;
        })
        .join('');

    return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title>Slip Gaji Crew — Rimasa</title>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111827; font-size: 11px; line-height: 1.35; }
    .slip-page { page-break-after: always; break-after: page; }
    .slip-page:last-child { page-break-after: auto; break-after: auto; }
    .slip-box { border: 1.5px solid #111827; background: #ffffff; }
    .slip-head { display: flex; justify-content: space-between; align-items: center; padding: 8px 14px; border-bottom: 1.5px solid #111827; }
    .brand { display: flex; align-items: center; }
    .brand-logo-full { height: 26px; width: auto; object-fit: contain; display: block; }
    .doc-title { font-size: 13px; font-weight: 700; letter-spacing: 0.6px; }
    .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; padding: 8px 14px; border-bottom: 1.5px solid #111827; }
    .meta-tbl { width: 100%; border-collapse: collapse; }
    .meta-tbl td { padding: 1.5px 0; vertical-align: top; }
    .meta-tbl .lbl { width: 92px; color: #374151; }
    .meta-tbl .sep { width: 10px; text-align: center; }
    .body-wrap { position: relative; padding: 10px 14px 28px; min-height: 210px; }
    .watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; user-select: none; }
    .watermark-img { width: 148px; height: 148px; object-fit: contain; opacity: 0.11; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .columns { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
    .sec-head { font-weight: 700; font-style: italic; margin-bottom: 5px; }
    .item-tbl { width: 100%; border-collapse: collapse; }
    .item-tbl td { padding: 2px 0; vertical-align: top; }
    .item-tbl tfoot td { border-top: 1px solid #111827; padding-top: 4px; }
    .tot-lbl { font-weight: 700; font-style: italic; }
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .bold { font-weight: 700; }
    .muted { color: #9ca3af; }
    .net-row { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 22px; align-items: baseline; }
    .net-left { display: flex; justify-content: space-between; align-items: baseline; }
    .net-underline { font-size: 12px; font-weight: 700; font-style: italic; text-decoration: underline; }
    .net-right { display: flex; justify-content: space-between; font-size: 9.5px; color: #374151; gap: 8px; }
    .cut-line { position: relative; border-top: 1px dashed #6b7280; margin: 4px 0 0; height: 1px; }
    .scissors { position: absolute; left: 8px; top: -9px; background: #ffffff; padding: 0 3px; font-size: 13px; color: #111827; line-height: 1; }
    .stub-grid { display: grid; grid-template-columns: 1fr 1.15fr; gap: 20px; padding: 12px 14px 10px; }
    .stub-meta .lbl { width: 64px; }
    .stub-right { display: flex; flex-direction: column; justify-content: space-between; }
    .stub-net { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; }
    .sign-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; text-align: center; font-size: 10.5px; }
    .sign-space { height: 42px; }
    .stamp { font-size: 9px; color: #4b5563; margin-top: 2px; }
</style>
</head>
<body>${pages}</body>
</html>`;
}

function printSlips(slipList) {
    if (!slipList || !slipList.length) return;

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(buildSlipPrintHtml(slipList));
    doc.close();

    const triggerPrint = () => {
        if (iframe.dataset.printed) return;
        iframe.dataset.printed = '1';
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        setTimeout(() => {
            if (iframe.parentNode) document.body.removeChild(iframe);
        }, 1200);
    };

    const imgs = Array.from(doc.images || []);
    if (imgs.length === 0) {
        setTimeout(triggerPrint, 150);
    } else {
        let loaded = 0;
        const done = () => {
            loaded++;
            if (loaded >= imgs.length) setTimeout(triggerPrint, 80);
        };
        imgs.forEach((img) => {
            if (img.complete) done();
            else {
                img.onload = done;
                img.onerror = done;
            }
        });
        setTimeout(triggerPrint, 1500);
    }
}

function printSlip() {
    if (!selectedSlip.value) return;
    printSlips([selectedSlip.value]);
}

function printAllSlips() {
    printSlips(filteredSlips.value);
}

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () =>
        Boolean(
            importTunjOpen.value ||
                selectedSlip.value ||
                editingPeriodeId.value ||
                editingKasbonId.value ||
                editingClaimId.value ||
                editingUangMakanId.value ||
                selectedRekapSlipIds.value.length > 0
        ),
});
</script>
