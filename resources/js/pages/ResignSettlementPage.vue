<template>
    <div class="space-y-6">
        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ errorMsg }}
        </div>

        <!-- Form Hitung Final Settlement Crew Resign -->
        <div
            v-if="authStore.can('resign_settlement', 'create') || authStore.can('slip_gaji', 'create')"
            class="bg-white border border-slate-200 rounded-xl p-5 space-y-4"
        >
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900">Hitung Final Settlement (Crew Resign)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Terpisah dari Slip Gaji crew aktif. Menghitung gaji &amp; tunjangan prorata selama bekerja, memotong BPJS &amp; PPh, serta melunasi <strong>seluruh sisa Kasbon &amp; Klaim sekaligus</strong> saat resign.
                </p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Pilih Crew Resign</label>
                    <SearchableSelect
                        v-model="form.crew_id"
                        :options="crewOptions"
                        placeholder="-- Pilih Crew yang Resign --"
                        :empty-value="null"
                        @change="onCrewSelect"
                    />
                    <p v-if="!crews.length" class="text-[11px] text-amber-700 mt-1">
                        Belum ada crew berstatus Resign. Tandai crew Resign terlebih dahulu di menu <router-link to="/crew" class="underline font-semibold">Master Crew</router-link>.
                    </p>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Resign</label>
                    <input
                        v-model="form.tanggal_resign"
                        @change="syncPeriodeSelesai"
                        type="date"
                        required
                        class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Kerja Terakhir Dari</label>
                    <input
                        v-model="form.periode_mulai"
                        type="date"
                        required
                        class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input
                        v-model="form.periode_selesai"
                        type="date"
                        required
                        class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm"
                    />
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:flex-1 sm:min-w-[240px]">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Catatan Resign (opsional)</label>
                    <input
                        v-model="form.catatan"
                        type="text"
                        placeholder="mis. Resign baik-baik, serah terima selesai..."
                        class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm"
                    />
                </div>
                <button
                    v-if="form.crew_id && (authStore.can('resign_settlement', 'edit') || authStore.can('slip_gaji', 'edit'))"
                    type="button"
                    @click="cancelSelectedCrewResign"
                    class="inline-flex items-center gap-1.5 px-3.5 h-[38px] rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold cursor-pointer"
                >
                    <RotateCcw class="w-3.5 h-3.5" />
                    Batal Resign
                </button>
                <button
                    type="button"
                    @click="runPreview"
                    :disabled="!form.crew_id || previewLoading"
                    class="px-4 h-[38px] rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                >
                    {{ previewLoading ? 'Menghitung...' : 'Hitung / Preview Settlement' }}
                </button>
            </div>

            <!-- Panel Preview Rincian Final Settlement -->
            <div v-if="previewData" class="mt-4 border border-sky-200 bg-sky-50/30 rounded-xl p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sky-200/80 pb-3">
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ previewData.crew.nama }}</div>
                        <div class="text-xs text-slate-500">
                            NIK {{ previewData.crew.nik || '-' }} · {{ previewData.crew.jabatan || '-' }} · {{ previewData.crew.armada }}
                            · Kerja {{ formatTanggalId(form.periode_mulai) }} s/d {{ formatTanggalId(form.periode_selesai) }} ({{ previewData.calculation.hari_kerja }} hr kerja)
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="previewData = null"
                            class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="saveSettlement(false)"
                            :disabled="saving"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                        >
                            Simpan Draft
                        </button>
                        <button
                            type="button"
                            @click="saveSettlement(true)"
                            :disabled="saving"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{
                                saving
                                    ? 'Menyimpan...'
                                    : previewData.calculation.kurang_bayar_crew > 0
                                        ? 'Simpan & Sahkan Settlement'
                                        : 'Simpan & Sahkan (Lunasi Kasbon/Klaim)'
                            }}
                        </button>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4 text-xs">
                    <div class="bg-white rounded-lg border border-slate-200 p-3.5 space-y-1.5">
                        <div class="font-bold text-emerald-700 uppercase tracking-wide mb-2">Pendapatan Terakhir ( + )</div>
                        <div
                            v-for="(item, i) in previewData.calculation.details.pendapatan"
                            :key="i"
                            class="flex justify-between py-1 border-b border-slate-100 last:border-b-0"
                        >
                            <span class="text-slate-700">{{ item.komponen }}</span>
                            <span class="font-medium tabular-nums text-slate-900">{{ formatRupiah(item.nominal) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-emerald-200 font-bold text-emerald-700">
                            <span>Total Pendapatan</span>
                            <span class="tabular-nums">{{ formatRupiah(previewData.calculation.total_pendapatan) }}</span>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg border border-slate-200 p-3.5 space-y-1.5">
                        <div class="font-bold text-rose-700 uppercase tracking-wide mb-2">Pengurang &amp; Pelunasan Sekaligus ( - )</div>
                        <div
                            v-for="(item, i) in previewData.calculation.details.pengurang.filter((x) => Number(x.nominal) > 0)"
                            :key="i"
                            class="flex justify-between py-1 border-b border-slate-100 last:border-b-0"
                        >
                            <span class="text-slate-700">{{ item.komponen }}</span>
                            <span class="font-medium tabular-nums text-rose-700">{{ formatRupiah(item.nominal) }}</span>
                        </div>
                        <div
                            v-if="!previewData.calculation.details.pengurang.some((x) => Number(x.nominal) > 0)"
                            class="text-slate-400 italic py-1"
                        >
                            Tidak ada potongan / sisa kasbon / klaim.
                        </div>
                        <div class="flex justify-between pt-2 border-t border-rose-200 font-bold text-rose-700">
                            <span>Total Pengurang</span>
                            <span class="tabular-nums">{{ formatRupiah(previewData.calculation.total_pengurang) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Hasil Akhir: Dibayarkan ke Crew vs Kurang Bayar Crew -->
                <div
                    v-if="previewData.calculation.kurang_bayar_crew > 0"
                    class="rounded-xl bg-rose-700 text-white p-4 flex flex-wrap items-center justify-between gap-2"
                >
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wide">Kurang Bayar (Kewajiban Crew ke Perusahaan)</div>
                        <div class="text-[11px] text-rose-100">Total sisa Kasbon/Klaim + BPJS/PPh melebihi gaji terakhir crew. Harus disetor crew saat resign.</div>
                    </div>
                    <div class="text-xl font-bold tabular-nums">{{ formatRupiah(previewData.calculation.kurang_bayar_crew) }}</div>
                </div>
                <div
                    v-else
                    class="rounded-xl bg-slate-900 text-white p-4 flex flex-wrap items-center justify-between gap-2"
                >
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wide">Gaji Akhir Dibayarkan ke Crew</div>
                        <div class="text-[11px] text-slate-300">
                            Transfer ke {{ previewData.crew.nama_bank || '-' }} {{ previewData.crew.no_rekening || '' }} a.n. {{ previewData.crew.nama_pemilik_rekening || previewData.crew.nama }}
                        </div>
                    </div>
                    <div class="text-xl font-bold tabular-nums">{{ formatRupiah(previewData.calculation.gaji_bersih) }}</div>
                </div>
            </div>
        </div>

        <!-- Daftar Riwayat Final Settlement (Resign) -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 space-y-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Daftar Final Settlement (Crew Resign)</h3>
                    <p class="text-xs text-slate-500">Daftar pembayaran akhir &amp; pelunasan Kasbon/Klaim crew yang resign — terpisah dari Slip Gaji crew aktif.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari PIN / nama / NIK crew..."
                        class="px-3 h-[34px] rounded-lg border border-slate-300 text-xs w-full sm:w-60"
                    />
                    <button
                        v-if="selectedSettlements.length > 0"
                        type="button"
                        @click="selectedIds = []"
                        class="px-2.5 h-[34px] rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer whitespace-nowrap"
                    >
                        Kosongkan ({{ selectedSettlements.length }})
                    </button>
                    <button
                        type="button"
                        @click="printSelectedOrAll"
                        :disabled="filteredSettlements.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors whitespace-nowrap"
                        :class="
                            selectedSettlements.length > 0
                                ? 'bg-sky-600 hover:bg-sky-500 text-white'
                                : 'border border-sky-300 bg-sky-50 hover:bg-sky-100 text-sky-700'
                        "
                    >
                        <Printer class="w-3.5 h-3.5 shrink-0" />
                        <span>
                            {{
                                selectedSettlements.length > 0
                                    ? `Cetak Slip Terpilih (${selectedSettlements.length})`
                                    : `Cetak Slip Semua (${filteredSettlements.length})`
                            }}
                        </span>
                    </button>
                    <button
                        type="button"
                        @click="exportSettlementExcel"
                        :disabled="filteredSettlements.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 h-[34px] rounded-lg disabled:opacity-50 text-xs font-semibold cursor-pointer transition-colors whitespace-nowrap"
                        :class="
                            selectedSettlements.length > 0
                                ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                                : 'border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700'
                        "
                    >
                        <Download class="w-3.5 h-3.5 shrink-0" />
                        <span>
                            {{
                                selectedSettlements.length > 0
                                    ? `Export Excel Terpilih (${selectedSettlements.length})`
                                    : `Export Excel Semua (${filteredSettlements.length})`
                            }}
                        </span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5 w-10 text-center">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSelected"
                                    @change="toggleAllFiltered"
                                    title="Pilih semua yang tampil"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </th>
                            <th class="px-4 py-2.5">Crew &amp; Tgl Resign</th>
                            <th class="px-4 py-2.5">Periode Kerja Terakhir</th>
                            <th class="px-4 py-2.5 text-right">Pendapatan</th>
                            <th class="px-4 py-2.5 text-right">Pengurang &amp; Pelunasan</th>
                            <th class="px-4 py-2.5 text-right">Hasil Akhir</th>
                            <th class="px-4 py-2.5 text-center">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="s in filteredSettlements"
                            :key="s.id"
                            class="transition-colors"
                            :class="selectedIds.includes(s.id) ? 'bg-emerald-50/40' : 'hover:bg-slate-50/70'"
                        >
                            <td class="px-3 py-3 text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedIds.includes(s.id)"
                                    @change="toggleRow(s.id)"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-sm text-slate-900">{{ s.crew?.nama || '-' }}</div>
                                <div class="text-[11px] text-slate-500">
                                    <span class="font-mono">{{ s.crew?.nik || '-' }}</span> · {{ s.crew?.jabatan?.nama || '-' }}
                                </div>
                                <div class="text-[10px] text-rose-600 font-semibold mt-0.5 tabular-nums">Resign: {{ formatTanggalId(s.tanggal_resign) }}</div>
                            </td>
                            <td class="px-4 py-3 tabular-nums whitespace-nowrap">
                                <div class="font-medium text-slate-800">{{ formatTanggalId(s.periode_mulai) }} s/d {{ formatTanggalId(s.periode_selesai) }}</div>
                                <div class="text-[11px] text-slate-400">{{ s.hari_kerja }} hari kerja</div>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium text-emerald-700 whitespace-nowrap">
                                {{ formatRupiah(s.total_pendapatan) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium text-rose-700 whitespace-nowrap">
                                {{ formatRupiah(s.total_pengurang) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">
                                <template v-if="Number(s.kurang_bayar_crew) > 0">
                                    <div class="font-bold text-rose-700">-{{ formatRupiah(s.kurang_bayar_crew) }}</div>
                                    <div v-if="Number(s.kurang_bayar_terbayar) > 0" class="text-[10px] text-emerald-700 font-medium">
                                        Terbayar: {{ formatRupiah(s.kurang_bayar_terbayar) }}
                                    </div>
                                    <div v-if="sisaTagihan(s) > 0" class="text-[10px] font-semibold text-rose-600">
                                        Sisa Belum Lunas: {{ formatRupiah(sisaTagihan(s)) }}
                                    </div>
                                    <div v-else class="text-[10px] font-semibold text-emerald-700">
                                        Lunas Setor
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="font-bold text-slate-900">{{ formatRupiah(s.gaji_bersih) }}</div>
                                    <div class="text-[10px] text-slate-400">Dibayarkan ke Crew</div>
                                </template>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    v-if="Number(s.kurang_bayar_crew) > 0 && sisaTagihan(s) > 0"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-rose-100 text-rose-700"
                                >
                                    Belum Lunas
                                </span>
                                <span
                                    v-else
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                                    :class="s.status === 'settled' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                >
                                    {{ s.status === 'settled' ? 'Lunas / Selesai' : 'Draft' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        v-if="sisaTagihan(s) > 0 && (authStore.can('resign_settlement', 'edit') || authStore.can('slip_gaji', 'edit'))"
                                        type="button"
                                        @click="openPayModal(s)"
                                        title="Catat pembayaran langsung sisa tagihan crew"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-600 hover:bg-rose-500 text-white text-[11px] font-semibold cursor-pointer"
                                    >
                                        <Banknote class="w-3.5 h-3.5" />
                                        Bayar Langsung
                                    </button>
                                    <button
                                        v-if="s.status === 'draft' && (authStore.can('resign_settlement', 'edit') || authStore.can('slip_gaji', 'edit'))"
                                        type="button"
                                        @click="settleRow(s)"
                                        title="Sahkan & Lunasi semua sisa Kasbon/Klaim"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-semibold cursor-pointer"
                                    >
                                        <CheckCircle2 class="w-3.5 h-3.5" />
                                        Sahkan
                                    </button>
                                    <button
                                        v-if="authStore.can('resign_settlement', 'edit') || authStore.can('slip_gaji', 'edit')"
                                        type="button"
                                        @click="cancelRow(s)"
                                        title="Batalkan Resign — hapus settlement, kembalikan Kasbon/Klaim, & aktifkan crew kembali"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-[11px] font-semibold cursor-pointer"
                                    >
                                        <RotateCcw class="w-3.5 h-3.5" />
                                        Batal Resign
                                    </button>
                                    <button
                                        type="button"
                                        @click="exportSingleSettlement(s)"
                                        title="Export Excel crew ini"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-semibold cursor-pointer"
                                    >
                                        <Download class="w-3.5 h-3.5" />
                                        Excel
                                    </button>
                                    <button
                                        type="button"
                                        @click="printSettlement(s)"
                                        title="Cetak Slip Final Settlement"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[11px] font-semibold cursor-pointer"
                                    >
                                        <Printer class="w-3.5 h-3.5" />
                                        Cetak
                                    </button>
                                    <button
                                        v-if="s.status === 'draft' && (authStore.can('resign_settlement', 'delete') || authStore.can('slip_gaji', 'delete'))"
                                        type="button"
                                        @click="deleteRow(s)"
                                        title="Hapus Draft"
                                        class="p-1.5 rounded-md text-rose-600 hover:bg-rose-50 cursor-pointer"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!filteredSettlements.length">
                            <td colspan="8" class="px-4 py-8 text-center text-xs text-slate-400">
                                Belum ada data Final Settlement crew resign.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Modal Pembayaran Langsung Sisa Tagihan Resign -->
        <div
            v-if="payModalRow"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @click.self="payModalRow = null"
        >
            <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="px-4 sm:px-6 py-4 border-b border-slate-200 bg-rose-50">
                    <h3 class="text-base font-bold text-rose-900">Pembayaran Langsung Sisa Tagihan Resign</h3>
                    <p class="text-xs text-rose-700 mt-0.5">
                        {{ payModalRow.crew?.nama }} (NIK {{ payModalRow.crew?.nik || '-' }}) · Sisa Tagihan:
                        <strong class="tabular-nums">{{ formatRupiah(sisaTagihan(payModalRow)) }}</strong>
                    </p>
                </div>

                <form @submit.prevent="submitDirectPayment" class="p-6 space-y-4">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Bayar</label>
                            <input v-model="payForm.tanggal" type="date" required class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Nominal Bayar (Rp)</label>
                            <input
                                v-model.number="payForm.nominal"
                                type="number"
                                min="1"
                                :max="sisaTagihan(payModalRow)"
                                required
                                class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm text-right tabular-nums"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Metode Pembayaran</label>
                        <select v-model="payForm.metode" required class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm bg-white">
                            <option value="Tunai">Tunai (Bayar Langsung)</option>
                            <option value="Transfer">Transfer Bank</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan (opsional)</label>
                        <input
                            v-model="payForm.keterangan"
                            placeholder="mis. Dibayar tunai ke Finance..."
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm"
                        />
                    </div>

                    <div v-if="(payModalRow.pembayaran_langsung || []).length" class="border-t border-slate-100 pt-3 space-y-1.5">
                        <div class="text-[11px] font-semibold text-slate-600">Riwayat Pembayaran Sebelumnya:</div>
                        <div
                            v-for="(p, idx) in payModalRow.pembayaran_langsung"
                            :key="idx"
                            class="flex items-center justify-between text-xs bg-slate-50 px-3 py-1.5 rounded-lg"
                        >
                            <div>
                                <span class="font-mono text-slate-600">{{ formatTanggalId(p.tanggal) }}</span>
                                <span class="ml-1.5 font-medium text-slate-800">{{ p.metode }}</span>
                                <span v-if="p.keterangan" class="text-slate-400 ml-1">· {{ p.keterangan }}</span>
                            </div>
                            <span class="font-semibold text-emerald-700 tabular-nums">{{ formatRupiah(p.nominal) }}</span>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="payModalRow = null"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="paySaving"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ paySaving ? 'Menyimpan...' : 'Simpan Pembayaran' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Banknote, CheckCircle2, Download, Printer, RotateCcw, Trash2 } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { authStore } from '@/stores/auth';

const todayStr = () => new Date().toISOString().slice(0, 10);

const notice = ref('');
const errorMsg = ref('');
const settlements = ref([]);
const crews = ref([]);
const search = ref('');
const selectedIds = ref([]);
const previewLoading = ref(false);
const saving = ref(false);
const previewData = ref(null);

const form = reactive({
    crew_id: null,
    tanggal_resign: todayStr(),
    periode_mulai: todayStr(),
    periode_selesai: todayStr(),
    catatan: '',
});

const crewOptions = computed(() =>
    crews.value.map((c) => ({
        value: c.id,
        label: `${c.nama} (${c.pin || c.nik || '-'}) — ${c.jabatan || '-'}`,
        badge: `Resign ${c.tgl_resign}`,
    }))
);

const filteredSettlements = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return settlements.value;
    return settlements.value.filter(
        (s) =>
            (s.crew?.nama || '').toLowerCase().includes(q) ||
            (s.crew?.pin || '').toLowerCase().includes(q) ||
            (s.crew?.nik || '').toLowerCase().includes(q)
    );
});

const selectedSettlements = computed(() =>
    filteredSettlements.value.filter((s) => selectedIds.value.includes(s.id))
);

const allFilteredSelected = computed(
    () =>
        filteredSettlements.value.length > 0 &&
        filteredSettlements.value.every((s) => selectedIds.value.includes(s.id))
);

function toggleRow(id) {
    const idx = selectedIds.value.indexOf(id);
    if (idx === -1) selectedIds.value.push(id);
    else selectedIds.value.splice(idx, 1);
}

function toggleAllFiltered() {
    if (allFilteredSelected.value) {
        const visibleIds = new Set(filteredSettlements.value.map((s) => s.id));
        selectedIds.value = selectedIds.value.filter((id) => !visibleIds.has(id));
    } else {
        const merged = new Set([...selectedIds.value, ...filteredSettlements.value.map((s) => s.id)]);
        selectedIds.value = Array.from(merged);
    }
}

async function exportSettlementExcel() {
    const target = selectedSettlements.value.length > 0 ? selectedSettlements.value : filteredSettlements.value;
    if (!target.length) return;
    const isSelected = selectedSettlements.value.length > 0;
    const { exportResignSettlementXlsx } = await import('@/utils/payrollExcel');
    await exportResignSettlementXlsx(
        target,
        `final-settlement-resign${isSelected ? '-terpilih' : ''}.xlsx`,
        isSelected ? `${target.length} Crew Terpilih` : 'Semua Crew Resign'
    );
}

async function exportSingleSettlement(s) {
    if (!s) return;
    const slug = String(s.crew?.nama || 'crew').toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const { exportResignSettlementXlsx } = await import('@/utils/payrollExcel');
    await exportResignSettlementXlsx([s], `final-settlement-${slug}.xlsx`, `Resign ${s.tanggal_resign || ''}`);
}

async function load() {
    const res = await apiRequest('/api/payroll/resign');
    settlements.value = res.settlements || [];
    crews.value = res.crews || [];
    if (res.default_periode_mulai && !form.crew_id) {
        form.periode_mulai = res.default_periode_mulai;
    }
}

function onCrewSelect() {
    previewData.value = null;
    const c = crews.value.find((x) => x.id === form.crew_id);
    if (c?.tgl_resign) {
        form.tanggal_resign = c.tgl_resign;
        form.periode_selesai = c.tgl_resign;
    }
    if (c?.catatan_resign) {
        form.catatan = c.catatan_resign;
    }
}

function syncPeriodeSelesai() {
    if (form.tanggal_resign) {
        form.periode_selesai = form.tanggal_resign;
    }
}

async function runPreview() {
    notice.value = '';
    errorMsg.value = '';
    previewLoading.value = true;
    try {
        previewData.value = await apiRequest('/api/payroll/resign/preview', {
            method: 'POST',
            body: JSON.stringify({
                crew_id: form.crew_id,
                tanggal_resign: form.tanggal_resign,
                periode_mulai: form.periode_mulai,
                periode_selesai: form.periode_selesai,
            }),
        });
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menghitung preview settlement.';
    } finally {
        previewLoading.value = false;
    }
}

async function saveSettlement(settleNow) {
    if (settleNow && !window.confirm('Sahkan Final Settlement ini? Seluruh sisa Kasbon & Klaim crew akan langsung ditandai LUNAS dan crew dinonaktifkan (Resign).')) {
        return;
    }
    notice.value = '';
    errorMsg.value = '';
    saving.value = true;
    try {
        const res = await apiRequest('/api/payroll/resign', {
            method: 'POST',
            body: JSON.stringify({
                ...form,
                settle_now: settleNow,
            }),
        });
        notice.value = res.message;
        previewData.value = null;
        form.crew_id = null;
        form.catatan = '';
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menyimpan Final Settlement.';
    } finally {
        saving.value = false;
    }
}

async function settleRow(s) {
    if (!window.confirm(`Sahkan Final Settlement "${s.crew?.nama}"? Seluruh sisa Kasbon & Klaim crew ini akan langsung ditandai LUNAS.`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/resign/${s.id}/settle`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

const payModalRow = ref(null);
const paySaving = ref(false);
const payForm = reactive({
    tanggal: todayStr(),
    nominal: 0,
    metode: 'Tunai',
    keterangan: '',
});

function sisaTagihan(s) {
    return Math.max(0, Number(s?.kurang_bayar_crew || 0) - Number(s?.kurang_bayar_terbayar || 0));
}

function openPayModal(s) {
    payModalRow.value = s;
    payForm.tanggal = todayStr();
    payForm.nominal = sisaTagihan(s);
    payForm.metode = 'Tunai';
    payForm.keterangan = '';
}

async function submitDirectPayment() {
    if (!payModalRow.value) return;
    notice.value = '';
    errorMsg.value = '';
    paySaving.value = true;
    try {
        const res = await apiRequest(`/api/payroll/resign/${payModalRow.value.id}/pay`, {
            method: 'POST',
            body: JSON.stringify(payForm),
        });
        notice.value = res.message;
        payModalRow.value = null;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal mencatat pembayaran langsung.';
    } finally {
        paySaving.value = false;
    }
}

async function cancelSelectedCrewResign() {
    if (!form.crew_id) return;
    const c = crews.value.find((x) => x.id === form.crew_id);
    if (!window.confirm(`Batalkan status Resign untuk "${c?.nama || 'crew ini'}" dan aktifkan kembali?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/resign/crew/${form.crew_id}/cancel-resign`, { method: 'POST' });
        notice.value = res.message;
        form.crew_id = null;
        previewData.value = null;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal membatalkan resign.';
    }
}

async function cancelRow(s) {
    if (!window.confirm(`Batalkan resign untuk "${s.crew?.nama}"? Final Settlement akan dihapus, status Kasbon/Klaim dikembalikan, dan crew diaktifkan kembali.`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/resign/${s.id}/cancel`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal membatalkan Final Settlement.';
    }
}

async function deleteRow(s) {
    if (!window.confirm(`Hapus draft Final Settlement "${s.crew?.nama}"?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/payroll/resign/${s.id}`, { method: 'DELETE' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

function escapeHtml(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatTanggalId(val) {
    if (!val) return '-';
    const s = String(val).slice(0, 10);
    const p = s.split('-');
    return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : s;
}

function formatAngka(val) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(Number(val || 0)));
}

function buildSettlementCardHtml(s, logoUrl, logoIconUrl) {
    const details = s.details || {};
    const pend = details.pendapatan || [];
    const peng = (details.pengurang || []).filter((x) => Number(x.nominal) > 0);
    const isKurang = Number(s.kurang_bayar_crew || 0) > 0;
    const terbayar = Number(s.kurang_bayar_terbayar || 0);
    const sisa = Math.max(0, Number(s.kurang_bayar_crew || 0) - terbayar);

    const pendRows = pend.length
        ? pend.map((d) => `<tr><td>${escapeHtml(d.komponen)}</td><td class="num">${formatAngka(d.nominal)}</td></tr>`).join('')
        : `<tr><td colspan="2" class="muted">-</td></tr>`;
    const pengRows = peng.length
        ? peng.map((d) => `<tr><td>${escapeHtml(d.komponen)}</td><td class="num">${formatAngka(d.nominal)}</td></tr>`).join('')
        : `<tr><td colspan="2" class="muted">-</td></tr>`;

    return `<div class="page">
<div class="box">
  <div class="head"><img src="${escapeHtml(logoUrl)}" alt="RIMASA" /><div class="title">SLIP FINAL SETTLEMENT (RESIGN)</div></div>
  <div class="meta">
    <table>
      <tr><td style="width:95px">Nama Crew</td><td>: <strong>${escapeHtml((s.crew?.nama || '-').toUpperCase())}</strong></td></tr>
      <tr><td>NIK</td><td>: ${escapeHtml(s.crew?.nik || '-')}</td></tr>
      <tr><td>Jabatan</td><td>: ${escapeHtml(s.crew?.jabatan?.nama || '-')}</td></tr>
    </table>
    <table>
      <tr><td style="width:110px">Tanggal Resign</td><td>: <strong>${escapeHtml(formatTanggalId(s.tanggal_resign))}</strong></td></tr>
      <tr><td>Kerja Terakhir</td><td>: ${escapeHtml(formatTanggalId(s.periode_mulai))} s/d ${escapeHtml(formatTanggalId(s.periode_selesai))}</td></tr>
      <tr><td>No. Rekening</td><td>: ${escapeHtml([s.crew?.nama_bank, s.crew?.no_rekening].filter(Boolean).join(' ') || '-')}</td></tr>
    </table>
  </div>
  <div class="body-wrap">
    <div class="watermark"><img src="${escapeHtml(logoIconUrl)}" alt="" class="watermark-img" /></div>
    <div class="cols">
      <div><div class="sec">Pendapatan Terakhir ( + )</div><table>${pendRows}<tr class="tot"><td>Total Pendapatan</td><td class="num">Rp ${formatAngka(s.total_pendapatan)}</td></tr></table></div>
      <div><div class="sec">Pengurang &amp; Pelunasan ( - )</div><table>${pengRows}<tr class="tot"><td>Total Pengurang</td><td class="num">Rp ${formatAngka(s.total_pengurang)}</td></tr></table></div>
    </div>
    <div class="summary ${isKurang ? 'summary-kurang' : ''}">
      <span>${isKurang ? 'KURANG BAYAR (KEWAJIBAN CREW KE PERUSAHAAN)' : 'TOTAL FINAL SETTLEMENT DIBAYARKAN KE CREW'}</span>
      <span>Rp ${formatAngka(isKurang ? s.kurang_bayar_crew : s.gaji_bersih)}</span>
    </div>
    ${isKurang ? `<div style="position:relative;z-index:1;display:flex;justify-content:space-between;font-size:11px;margin:-10px 0 14px;padding:6px 12px;border:1px solid #fecdd3;background:#fff;"><span>Terbayar Langsung: <strong>Rp ${formatAngka(terbayar)}</strong></span><span style="color:${sisa > 0 ? '#be123c' : '#047857'}"><strong>${sisa > 0 ? `Sisa Belum Lunas: Rp ${formatAngka(sisa)}` : 'STATUS: LUNAS SETOR'}</strong></span></div>` : ''}
    ${s.catatan ? `<div style="position:relative;z-index:1;font-size:10px;color:#475569;margin-bottom:10px">Catatan: ${escapeHtml(s.catatan)}</div>` : ''}
  </div>
  <div class="signs">
    <div>Diserahkan / Disahkan oleh,<div class="space"></div>( .................................... )</div>
    <div>Diterima &amp; Disetujui oleh,<div class="space"></div><strong>${escapeHtml((s.crew?.nama || '-').toUpperCase())}</strong></div>
  </div>
</div>
</div>`;
}

function printSettlements(list) {
    if (!list || !list.length) return;
    const logoUrl = `${window.location.origin}/images/rimasa-logo.png`;
    const logoIconUrl = `${window.location.origin}/images/rimasa-icon.png`;
    const pagesHtml = list.map((s) => buildSettlementCardHtml(s, logoUrl, logoIconUrl)).join('');
    const title = list.length === 1
        ? `Slip Final Settlement — ${escapeHtml(list[0].crew?.nama)}`
        : `Slip Final Settlement (${list.length} Crew)`;

    const html = `<!DOCTYPE html><html lang="id"><head><meta charset="utf-8" /><title>${title}</title>
<style>
@page { size: A4 portrait; margin: 14mm; }
body { font-family: Arial, Helvetica, sans-serif; color: #111827; font-size: 11px; margin: 0; }
.page { page-break-after: always; break-after: page; }
.page:last-child { page-break-after: auto; break-after: auto; }
.box { border: 1.5px solid #111827; padding: 14px; background: #ffffff; }
.head { display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
.head img { height: 26px; }
.title { font-size: 13px; font-weight: 700; text-transform: uppercase; }
.meta { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 10px; }
.body-wrap { position: relative; min-height: 170px; }
.watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; user-select: none; }
.watermark-img { width: 148px; height: 148px; object-fit: contain; opacity: 0.11; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
table { width: 100%; border-collapse: collapse; }
td { padding: 2.5px 0; vertical-align: top; }
.cols { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 22px; margin-bottom: 14px; }
.sec { font-weight: 700; border-bottom: 1px solid #111827; padding-bottom: 3px; margin-bottom: 5px; }
.num { text-align: right; white-space: nowrap; }
.tot td { border-top: 1px solid #111827; padding-top: 5px; font-weight: 700; }
.summary { position: relative; z-index: 1; padding: 10px 12px; border: 1.5px solid #111827; display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; margin-bottom: 18px; background: rgba(248, 250, 252, 0.85); }
.summary-kurang { background: rgba(255, 241, 242, 0.88); }
.signs { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; text-align: center; margin-top: 24px; }
.space { height: 50px; }
.muted { color: #94a3b8; }
</style></head><body>${pagesHtml}</body></html>`;

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(html);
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

function printSettlement(s) {
    printSettlements([s]);
}

function printSelectedOrAll() {
    const target = selectedSettlements.value.length > 0 ? selectedSettlements.value : filteredSettlements.value;
    printSettlements(target);
}

onMounted(load);
</script>
