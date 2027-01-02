<template>
    <div class="space-y-6">
        <div v-if="notice" class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-lg">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 px-3 py-2 rounded-lg">
            {{ errorMsg }}
        </div>

        <!-- TAB MASTER CREW -->
        <div v-if="section === 'crew'" class="space-y-4">
            <form
                ref="crewFormRef"
                v-if="!authStore.user?.is_admin && authStore.can(pageKey, editingCrewId ? 'edit' : 'create')"
                @submit.prevent="saveCrew"
                class="bg-white border rounded-xl p-4 space-y-3.5 scroll-mt-20"
                :class="editingCrewId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div v-if="editingCrewId" class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <span class="text-xs font-semibold text-sky-700">Mode Edit Data Crew</span>
                    <button
                        type="button"
                        @click="resetCrewForm"
                        class="text-xs font-medium text-slate-500 hover:text-slate-700 cursor-pointer"
                    >
                        Batal Edit
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 items-end">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">PIN</label>
                        <input
                            v-model="crewForm.pin"
                            required
                            placeholder="Masukkan PIN"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">NIK</label>
                        <input
                            v-model="crewForm.nik"
                            required
                            placeholder="Nomor Induk Karyawan"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Karyawan</label>
                        <input
                            v-model="crewForm.nama"
                            required
                            placeholder="Nama Karyawan"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan</label>
                        <SearchableSelect
                            v-model="crewForm.jabatan_id"
                            :options="jabatanOptions"
                            placeholder="-- Cari / Pilih Jabatan --"
                            :empty-value="''"
                            :clearable="false"
                            :creatable="authStore.can('master_crew', 'create')"
                            create-label="Tambah Jabatan"
                            @create="createJabatanInline"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Join</label>
                        <input
                            v-model="crewForm.tgl_hired"
                            type="date"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Bank</label>
                        <input
                            v-model="crewForm.nama_bank"
                            required
                            placeholder="mis. BCA, Mandiri, BRI"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nomor Rekening</label>
                        <input
                            v-model="crewForm.no_rekening"
                            required
                            placeholder="Nomor Rekening"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Pemilik Rekening</label>
                        <input
                            v-model="crewForm.nama_pemilik_rekening"
                            required
                            placeholder="Nama sesuai buku rekening"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>

                    <div v-if="canViewSensitive">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Gaji Pokok / Bulan (Rp)</label>
                        <input
                            v-model.number="crewForm.gaji_pokok"
                            type="number"
                            min="0"
                            step="1000"
                            placeholder="mis. 6000000"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                    <div v-if="canViewSensitive">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">PPh / Bulan (Rp)</label>
                        <input
                            v-model.number="crewForm.pph"
                            type="number"
                            min="0"
                            step="1000"
                            placeholder="mis. 100000"
                            class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                        />
                    </div>
                </div>

                <!-- Toggle Data Pribadi, Keluarga, Kontak Emergency & BPJS -->
                <div class="pt-1 border-t border-slate-100">
                    <button
                        type="button"
                        @click="showBiodataFields = !showBiodataFields"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 hover:text-sky-800 cursor-pointer"
                    >
                        <span>{{ showBiodataFields ? '▾ Sembunyikan' : '▸ Tampilkan' }} Data Pribadi, Keluarga, Kontak Emergency &amp; BPJS (Opsional)</span>
                    </button>

                    <div v-if="showBiodataFields" class="mt-3 space-y-3.5 bg-slate-50/70 border border-slate-200 rounded-xl p-3.5">
                        <!-- Biodata Pribadi -->
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">Data Pribadi</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tempat Lahir</label>
                                    <input v-model="crewForm.tempat_lahir" placeholder="Kota lahir" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tgl Lahir</label>
                                    <input v-model="crewForm.tgl_lahir" type="date" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Kelamin</label>
                                    <select v-model="crewForm.jenis_kelamin" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                                        <option value="">-- Pilih --</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Agama</label>
                                    <select v-model="crewForm.agama" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                                        <option value="">-- Pilih --</option>
                                        <option value="Islam">Islam</option>
                                        <option value="Kristen">Kristen</option>
                                        <option value="Katolik">Katolik</option>
                                        <option value="Hindu">Hindu</option>
                                        <option value="Buddha">Buddha</option>
                                        <option value="Konghucu">Konghucu</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">No HP</label>
                                    <input v-model="crewForm.no_hp" placeholder="08xxxxxxxxxx" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Pendidikan Terakhir</label>
                                    <input v-model="crewForm.pendidikan_terakhir" placeholder="SMA / SMK / D3 / S1 / ANT" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Status Pajak</label>
                                    <select v-model="crewForm.status_pajak" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                                        <option value="">-- Pilih --</option>
                                        <option value="TK/0">TK/0</option>
                                        <option value="TK/1">TK/1</option>
                                        <option value="TK/2">TK/2</option>
                                        <option value="TK/3">TK/3</option>
                                        <option value="K/0">K/0</option>
                                        <option value="K/1">K/1</option>
                                        <option value="K/2">K/2</option>
                                        <option value="K/3">K/3</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2 lg:col-span-4">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Alamat</label>
                                    <input v-model="crewForm.alamat" placeholder="Alamat lengkap sesuai KTP / domisili" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                            </div>
                        </div>

                        <!-- Data Keluarga -->
                        <div class="pt-2 border-t border-slate-200/80">
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">Status &amp; Keluarga</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Status</label>
                                    <select v-model="crewForm.status_pernikahan" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs">
                                        <option value="">-- Pilih --</option>
                                        <option value="Belum Menikah">Belum Menikah</option>
                                        <option value="Menikah">Menikah</option>
                                        <option value="Cerai Hidup">Cerai Hidup</option>
                                        <option value="Cerai Mati">Cerai Mati</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Istri / Suami</label>
                                    <input v-model="crewForm.nama_pasangan" placeholder="Nama istri / suami" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Anak 1</label>
                                    <input v-model="crewForm.anak_1" placeholder="Nama anak 1" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Anak 2</label>
                                    <input v-model="crewForm.anak_2" placeholder="Nama anak 2" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Anak 3</label>
                                    <input v-model="crewForm.anak_3" placeholder="Nama anak 3" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Anak 4</label>
                                    <input v-model="crewForm.anak_4" placeholder="Nama anak 4" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Anak 5</label>
                                    <input v-model="crewForm.anak_5" placeholder="Nama anak 5" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                            </div>
                        </div>

                        <!-- Kontak Emergency & BPJS -->
                        <div class="pt-2 border-t border-slate-200/80">
                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">Kontak Emergency &amp; BPJS</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Kontak Emergency</label>
                                    <input v-model="crewForm.kontak_emergency" placeholder="Nomor HP darurat" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Kontak Emergency</label>
                                    <input v-model="crewForm.nama_kontak_emergency" placeholder="Nama keluarga / kontak darurat" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Hubungan dgn Karyawan</label>
                                    <input v-model="crewForm.hubungan_emergency" placeholder="mis. Istri, Orang Tua, Saudara" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">No BPJS TK</label>
                                    <input v-model="crewForm.no_bpjs_tk" placeholder="Nomor kartu BPJS TK" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">No BPJS Kes</label>
                                    <input v-model="crewForm.no_bpjs_kes" placeholder="Nomor kartu BPJS Kesehatan" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Kode BPJS TK</label>
                                    <input v-model="crewForm.kode_bpjs_tk" placeholder="Kode kepesertaan BPJS TK" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-mono" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button
                        v-if="!editingCrewId && authStore.can(pageKey, 'create')"
                        type="button"
                        @click="openImportCrewModal"
                        class="inline-flex items-center gap-1.5 px-3.5 h-[38px] rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold transition-colors cursor-pointer"
                    >
                        <FileSpreadsheet class="w-4 h-4" />
                        Import Excel
                    </button>
                    <button
                        v-if="editingCrewId"
                        type="button"
                        @click="resetCrewForm"
                        class="px-4 h-[38px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        {{ editingCrewId ? 'Simpan Perubahan' : 'Tambah Crew' }}
                    </button>
                </div>
            </form>

            <!-- Filter Master Crew -->
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[180px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari PIN / NIK / Nama Karyawan</label>
                    <input
                        v-model="crewFilter.search"
                        type="text"
                        placeholder="Ketik PIN, NIK, atau nama..."
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                    />
                </div>
                <div class="min-w-[160px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Jabatan</label>
                    <SearchableSelect
                        v-model="crewFilter.jabatan_id"
                        :options="jabatanOptions"
                        placeholder="Semua Jabatan"
                        :empty-value="0"
                        compact
                    />
                </div>
                <div class="min-w-[170px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Armada / HO</label>
                    <SearchableSelect
                        v-model="crewFilter.armada_id"
                        :options="armadaFilterOptions"
                        placeholder="Semua Armada / HO"
                        :empty-value="0"
                        compact
                    />
                </div>
                <div class="min-w-[145px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Status</label>
                    <select v-model="crewFilter.status" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                        <option value="all">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif / Not Recruited</option>
                    </select>
                </div>
                <span class="text-xs text-slate-500 tabular-nums py-1.5">{{ filteredCrews.length }} / {{ crews.length }} crew</span>
                <div class="flex items-center gap-2 ml-auto">
                    <button
                        v-if="hasCrewFilter"
                        type="button"
                        @click="resetCrewFilter"
                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        Reset
                    </button>
                    <button
                        type="button"
                        @click="exportMasterCrewExcel"
                        :disabled="filteredCrews.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 disabled:opacity-50 text-emerald-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        <Download class="w-3.5 h-3.5" />
                        Export Excel ({{ filteredCrews.length }})
                    </button>
                    <button
                        v-if="authStore.can('master_crew', 'edit')"
                        type="button"
                        @click="openJabatanRulesModal"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                    >
                        <SlidersHorizontal class="w-3.5 h-3.5" />
                        Aturan Cuti
                    </button>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">PIN</th>
                                <th class="px-4 py-2.5">NIK</th>
                                <th class="px-4 py-2.5">Nama Karyawan</th>
                                <th class="px-4 py-2.5">Jabatan</th>
                                <th class="px-4 py-2.5">Nama Bank</th>
                                <th class="px-4 py-2.5">Nomor Rekening</th>
                                <th class="px-4 py-2.5">Nama Pemilik Rekening</th>
                                <th v-if="canViewSensitive" class="px-4 py-2.5 text-right">Gaji Pokok &amp; PPh</th>
                                <th class="px-4 py-2.5">Tgl Join</th>
                                <th class="px-4 py-2.5 text-center">Detail Cuti</th>
                                <th class="px-4 py-2.5 text-center">History Tagihan</th>
                                <th class="px-4 py-2.5 text-center">Status</th>
                                <th v-if="!authStore.user?.is_admin && canEditOrDelete" class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="c in paginatedCrews" :key="c.id" class="hover:bg-slate-50" :class="!c.is_active ? 'opacity-60 bg-slate-50/60' : ''">
                                <td class="px-4 py-2.5 font-mono text-xs font-bold text-sky-700 whitespace-nowrap">{{ c.pin || '-' }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">{{ c.nik || '-' }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">{{ c.nama }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ c.jabatan }}</td>
                                <td class="px-4 py-2.5 text-xs font-semibold text-slate-700">{{ c.nama_bank || '-' }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-700 whitespace-nowrap">{{ c.no_rekening || '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700 whitespace-nowrap">{{ c.nama_pemilik_rekening || '-' }}</td>
                                <td v-if="canViewSensitive" class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ formatRupiah(c.gaji_pokok || 0) }}</div>
                                    <div class="text-[11px] text-rose-600">PPh: {{ formatRupiah(c.pph || 0) }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs font-medium text-slate-700 tabular-nums whitespace-nowrap">
                                    {{ formatTanggalId(c.tgl_hired) }}
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openLeaveDetail(c)"
                                        title="Lihat Detail Cuti (Bulan Kemarin, Bulan Ini, Bulan Depan & Sisa)"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-semibold transition-colors cursor-pointer"
                                    >
                                        <CalendarDays class="w-3.5 h-3.5" />
                                        Detail Cuti
                                    </button>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="openCrewHistory(c)"
                                            title="Lihat History Crew (Gaji Terakhir, Mutasi, Cuti)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            History Crew
                                        </button>
                                        <button
                                            type="button"
                                            @click="openTagihanHistory(c)"
                                            title="Lihat History Tagihan Kasbon & Klaim"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            <ReceiptText class="w-3.5 h-3.5" />
                                            Tagihan
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <div v-if="c.approval_status === 'pending'" class="inline-flex flex-col items-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">
                                            Menunggu ACC
                                        </span>
                                    </div>
                                    <div v-else-if="c.approval_status === 'naik_gaji'" class="inline-flex flex-col items-center">
                                        <span
                                            :title="c.approval_note || 'Revisi perubahan gaji'"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700"
                                        >
                                            <TrendingUp class="w-3 h-3" /> Revisi Ubah Gaji
                                        </span>
                                        <span v-if="c.approval_note" class="text-[10px] text-rose-600 mt-0.5 max-w-[140px] truncate" :title="c.approval_note">
                                            {{ c.approval_note }}
                                        </span>
                                    </div>
                                    <div v-else-if="c.approval_status === 'naik_gaji_acc'" class="inline-flex flex-col items-center">
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                            :class="c.pending_gaji_pokok != null && c.pending_gaji_pokok < c.gaji_pokok ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'"
                                        >
                                            <TrendingDown v-if="c.pending_gaji_pokok != null && c.pending_gaji_pokok < c.gaji_pokok" class="w-3 h-3" />
                                            <TrendingUp v-else class="w-3 h-3" />
                                            {{ c.pending_gaji_pokok != null && c.pending_gaji_pokok < c.gaji_pokok ? 'ACC Turun Gaji' : 'ACC Naik Gaji' }}
                                        </span>
                                        <span
                                            v-if="canViewSensitive && c.pending_gaji_pokok != null"
                                            class="text-[10px] font-semibold tabular-nums mt-0.5"
                                            :class="c.pending_gaji_pokok < c.gaji_pokok ? 'text-rose-700' : 'text-emerald-700'"
                                        >
                                            → {{ formatRupiah(c.pending_gaji_pokok) }}
                                        </span>
                                    </div>
                                    <div v-else-if="c.approval_status === 'revision'" class="inline-flex flex-col items-center">
                                        <span
                                            :title="c.approval_note || 'Perlu revisi'"
                                            class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700"
                                        >
                                            Perlu Revisi
                                        </span>
                                        <span v-if="c.approval_note" class="text-[10px] text-rose-600 mt-0.5 max-w-[140px] truncate" :title="c.approval_note">
                                            {{ c.approval_note }}
                                        </span>
                                    </div>
                                    <span
                                        v-else-if="c.is_active"
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700"
                                    >
                                        Aktif
                                    </span>
                                    <div v-else-if="c.tgl_resign" class="inline-flex flex-col items-center">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700">
                                            Resign
                                        </span>
                                        <span class="text-[10px] text-slate-400 tabular-nums mt-0.5">{{ formatTanggalId(c.tgl_resign) }}</span>
                                    </div>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200 text-slate-600"
                                    >
                                        Not Recruited
                                    </span>
                                </td>
                                <td v-if="!authStore.user?.is_admin && canEditOrDelete" class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="c.is_active && !c.tgl_resign && (c.approval_status === 'approved' || c.approval_status === 'naik_gaji') && authStore.can(pageKey, 'edit')"
                                            type="button"
                                            @click="openSalaryRaiseModal(c)"
                                            title="Ajukan Kenaikan / Penurunan Gaji Pokok"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            <TrendingUp class="w-3.5 h-3.5" />
                                            Ubah Gaji
                                        </button>
                                        <button
                                            v-if="c.is_active && (c.approval_status === 'approved' || c.approval_status === 'revision') && authStore.can(pageKey, 'edit')"
                                            @click="openResignModal(c)"
                                            title="Proses Resign Crew"
                                            aria-label="Proses Resign crew"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                        >
                                            <UserMinus class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="(c.approval_status === 'approved' || c.approval_status === 'revision') && authStore.can(pageKey, 'edit') && (c.is_active || !c.tgl_resign)"
                                            @click="toggleCrewActive(c)"
                                            :title="c.is_active ? 'Nonaktifkan (Not Recruited)' : 'Aktifkan kembali (Recruit)'"
                                            :aria-label="c.is_active ? 'Nonaktifkan crew' : 'Aktifkan crew'"
                                            class="p-1.5 rounded-lg transition-colors cursor-pointer"
                                            :class="c.is_active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50'"
                                        >
                                            <UserX v-if="c.is_active" class="w-4 h-4" />
                                            <UserCheck v-else class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="c.approval_status === 'revision' && authStore.can(pageKey, 'edit')"
                                            @click="editCrew(c)"
                                            title="Edit & Ajukan Ulang"
                                            aria-label="Edit crew"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="c.approval_status === 'revision' && authStore.can(pageKey, 'delete')"
                                            @click="deleteCrew(c)"
                                            title="Hapus"
                                            aria-label="Hapus crew"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredCrews.length">
                                <td :colspan="canViewSensitive ? 13 : 12" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Tidak ada data crew yang cocok dengan filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar v-model:page="crewPage" :total="filteredCrews.length" :per-page="crewPerPage" />
            </div>
        </div>

        <!-- TAB MASTER ARMADA -->
        <div v-if="section === 'armada'" class="space-y-4">
            <form
                ref="armadaFormRef"
                v-if="authStore.can(pageKey, editingArmadaId ? 'edit' : 'create')"
                @submit.prevent="saveArmada"
                class="bg-white border rounded-xl p-4 space-y-3.5 scroll-mt-20"
                :class="editingArmadaId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div v-if="editingArmadaId" class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <span class="text-xs font-semibold text-sky-700">Mode Edit Data Armada</span>
                    <button
                        type="button"
                        @click="resetArmadaForm"
                        class="text-xs font-medium text-slate-500 hover:text-slate-700 cursor-pointer"
                    >
                        Batal Edit
                    </button>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Kode Armada</label>
                        <input v-model="armadaForm.kode" required placeholder="Kode Armada" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Armada</label>
                        <input v-model="armadaForm.nama" required placeholder="Nama Armada" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Aset</label>
                        <select v-model="armadaForm.jenis_aset_id" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm bg-white">
                            <option value="">-- Jenis Aset --</option>
                            <option v-for="j in masters.jenis_aset" :key="j.id" :value="j.id">{{ j.kode }} — {{ j.nama }}</option>
                        </select>
                    </div>
                </div>

                <!-- Atribut Khusus Crane (hanya tampil jika Jenis Aset = Crane) -->
                <div v-if="isSelectedJenisCrane" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Merk Crane</label>
                        <input v-model="armadaForm.merk" placeholder="mis. Kato, Kobelco, Tadano" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tipe / Model</label>
                        <input v-model="armadaForm.tipe_unit" placeholder="mis. KR25HV, RK250" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Serial Number</label>
                        <input v-model="armadaForm.serial_number" placeholder="mis. L1234AJ" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm font-mono" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <button
                        v-if="editingArmadaId"
                        type="button"
                        @click="resetArmadaForm"
                        class="px-4 h-[38px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold cursor-pointer whitespace-nowrap"
                    >
                        {{ editingArmadaId ? 'Simpan Perubahan' : 'Tambah Armada' }}
                    </button>
                </div>
            </form>

            <!-- Filter Master Armada -->
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-64">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari Kode / Nama Armada</label>
                    <input
                        v-model="armadaFilter.search"
                        type="text"
                        placeholder="Ketik kode atau nama armada..."
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                    />
                </div>
                <div class="min-w-[190px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Jenis Aset</label>
                    <select v-model.number="armadaFilter.jenis_aset_id" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs bg-white">
                        <option :value="0">Semua Jenis Aset</option>
                        <option v-for="j in masters.jenis_aset" :key="j.id" :value="j.id">{{ j.kode }} — {{ j.nama }}</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 py-1">
                    <span class="text-xs text-slate-500 tabular-nums">{{ filteredArmada.length }} / {{ masters.armada.length }} armada</span>
                    <button
                        v-if="armadaFilter.search.trim() || armadaFilter.jenis_aset_id"
                        type="button"
                        @click="armadaFilter.search = ''; armadaFilter.jenis_aset_id = 0"
                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Kode</th>
                                <th class="px-4 py-2.5">Nama Armada</th>
                                <th class="px-4 py-2.5">Jenis Aset</th>
                                <th class="px-4 py-2.5">Lokasi Saat Ini</th>
                                <th class="px-4 py-2.5">Periode Tanggal</th>
                                <th v-if="canEditOrDelete" class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="a in paginatedArmada" :key="a.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ a.kode }}</td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900">{{ a.nama }}</div>
                                    <div v-if="a.merk || a.tipe_unit || a.serial_number" class="text-[11px] text-slate-500 mt-0.5 space-x-2">
                                        <span v-if="a.merk || a.tipe_unit">{{ [a.merk, a.tipe_unit].filter(Boolean).join(' ') }}</span>
                                        <span v-if="a.serial_number" class="font-mono">SN: {{ a.serial_number }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-xs">{{ a.jenis_aset?.kode }} — {{ a.jenis_aset?.nama }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-700">{{ a.lokasi || '-' }}</td>
                                <td class="px-4 py-2.5 text-xs tabular-nums text-slate-600">
                                    <span v-if="a.lokasi_mulai">
                                        {{ formatTanggalId(a.lokasi_mulai) }} s/d {{ a.lokasi_selesai ? formatTanggalId(a.lokasi_selesai) : 'Sekarang' }}
                                    </span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td v-if="canEditOrDelete" class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can(pageKey, 'edit')"
                                            @click="editArmada(a)"
                                            title="Edit"
                                            aria-label="Edit armada"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can(pageKey, 'delete')"
                                            @click="deleteArmada(a)"
                                            title="Hapus"
                                            aria-label="Hapus armada"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredArmada.length">
                                <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Tidak ada armada yang cocok dengan filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationBar v-model:page="armadaPage" :total="filteredArmada.length" :per-page="armadaPerPage" />
            </div>
        </div>

        <!-- TAB MASTER PROYEK / LOKASI -->
        <div v-if="section === 'proyek'" class="space-y-4">
            <form
                ref="proyekFormRef"
                v-if="authStore.can(pageKey, editingProyekId ? 'edit' : 'create')"
                @submit.prevent="saveProyek"
                class="bg-white border rounded-xl p-4 space-y-3.5 scroll-mt-20"
                :class="editingProyekId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div v-if="editingProyekId" class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <span class="text-xs font-semibold text-sky-700">Mode Edit Proyek / Lokasi</span>
                    <button
                        type="button"
                        @click="resetProyekForm"
                        class="text-xs font-medium text-slate-500 hover:text-slate-700 cursor-pointer"
                    >
                        Batal Edit
                    </button>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Kode Matriks</label>
                        <input v-model="proyekForm.kode" required maxlength="10" placeholder="D / P / S" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm uppercase" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Proyek / Lokasi</label>
                        <input v-model="proyekForm.nama" required placeholder="mis. Dumai, Padang" class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Uang Makan Darat (Rp)</label>
                        <input v-model.number="proyekForm.uang_makan_darat" type="number" min="0" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Uang Makan Laut (Rp)</label>
                        <input v-model.number="proyekForm.uang_makan_laut" type="number" min="0" required class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan (opsional)</label>
                        <input v-model="proyekForm.keterangan" placeholder="Area operasional..." class="w-full px-3 h-[38px] rounded-lg border border-slate-300 text-sm" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-1 border-t border-slate-100">
                    <button
                        v-if="editingProyekId"
                        type="button"
                        @click="resetProyekForm"
                        class="px-4 h-[38px] rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer whitespace-nowrap"
                    >
                        Batal
                    </button>
                    <button type="submit" class="px-5 h-[38px] rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold cursor-pointer whitespace-nowrap">
                        {{ editingProyekId ? 'Simpan Perubahan' : 'Tambah Proyek' }}
                    </button>
                </div>
            </form>

            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5">Kode</th>
                                <th class="px-4 py-2.5">Nama Proyek / Lokasi</th>
                                <th class="px-4 py-2.5 text-right">UM Darat</th>
                                <th class="px-4 py-2.5 text-right">UM Laut</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                                <th v-if="canEditOrDelete" class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="p in masters.proyek_status" :key="p.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded bg-sky-100 text-sky-800 font-bold text-xs">{{ p.kode || '-' }}</span>
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ p.nama }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-emerald-700">{{ formatRupiah(p.uang_makan_darat || 0) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-sky-700">{{ formatRupiah(p.uang_makan_laut || 0) }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ p.keterangan || '-' }}</td>
                                <td v-if="canEditOrDelete" class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can(pageKey, 'edit')"
                                            @click="editProyek(p)"
                                            title="Edit"
                                            aria-label="Edit proyek"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can(pageKey, 'delete')"
                                            @click="deleteProyek(p)"
                                            title="Hapus"
                                            aria-label="Hapus proyek"
                                            class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- Modal Detail Cuti Crew (Bulan Kemarin, Bulan Ini, Bulan Depan & Sisa Jatah) -->
        <div
            v-if="leaveModalOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="closeLeaveDetail"
        >
            <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Detail Cuti Crew</h3>
                        <p v-if="leaveDetail" class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                            <span class="font-semibold text-slate-800">{{ leaveDetail.crew.nama }}</span>
                            <span>· NIK {{ leaveDetail.crew.nik || '-' }}</span>
                            <span>· {{ leaveDetail.crew.jabatan || '-' }}</span>
                            <span
                                class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                :class="leaveDetail.crew.kategori_cuti === 'B' ? 'bg-indigo-100 text-indigo-800' : 'bg-sky-100 text-sky-800'"
                            >
                                Kategori {{ leaveDetail.crew.kategori_cuti || 'A' }}
                            </span>
                            <span>· Tgl Join: <span class="font-medium text-slate-700 tabular-nums">{{ leaveDetail.crew.tgl_hired ? formatTanggalId(leaveDetail.crew.tgl_hired) : 'Belum diisi' }}</span></span>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="text-[11px] font-medium text-slate-500">Bulan Acuan:</label>
                        <input
                            v-model="leaveMonth"
                            type="month"
                            @change="fetchLeaveDetail"
                            class="h-[34px] px-2.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700"
                        />
                    </div>
                </div>

                <div class="p-6 overflow-y-auto space-y-5">
                    <div v-if="leaveLoading" class="py-10 text-center text-xs text-slate-400">
                        Memuat data cuti...
                    </div>
                    <div v-else-if="leaveError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ leaveError }}
                    </div>
                    <template v-else-if="leaveDetail">
                        <!-- 3 Kartu: Bulan Kemarin, Bulan Ini, Bulan Depan -->
                        <div class="grid sm:grid-cols-3 gap-3.5">
                            <div
                                v-for="m in leaveDetail.months"
                                :key="m.key"
                                class="rounded-xl border p-4 space-y-2.5"
                                :class="m.key === 'current' ? 'border-sky-400 bg-sky-50/40 ring-1 ring-sky-200' : 'border-slate-200 bg-white'"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide"
                                        :class="
                                            m.key === 'current'
                                                ? 'bg-sky-600 text-white'
                                                : m.key === 'prev'
                                                    ? 'bg-slate-100 text-slate-600'
                                                    : 'bg-indigo-50 text-indigo-700'
                                        "
                                    >
                                        {{ m.tag }}
                                    </span>
                                    <span
                                        v-if="m.is_cycle_reset"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700"
                                    >
                                        Reset 6 hr baru
                                    </span>
                                </div>

                                <div class="text-sm font-bold text-slate-900">{{ m.label }}</div>

                                <div class="grid grid-cols-2 gap-2 pt-1">
                                    <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
                                        <div class="text-[10px] text-slate-500">Cuti Dipakai</div>
                                        <div class="text-base font-bold text-slate-900 tabular-nums mt-0.5">
                                            {{ m.approved_days }} <span class="text-xs font-normal text-slate-500">hr</span>
                                        </div>
                                        <div v-if="m.pending_days > 0" class="text-[10px] text-amber-600 font-medium mt-0.5">
                                            +{{ m.pending_days }} pending
                                        </div>
                                    </div>
                                    <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
                                        <div class="text-[10px] text-slate-500">Sisa Jatah</div>
                                        <div
                                            class="text-base font-bold tabular-nums mt-0.5"
                                            :class="m.sisa_akhir_bulan > 0 ? 'text-emerald-700' : 'text-rose-600'"
                                        >
                                            {{ m.sisa_akhir_bulan }}/{{ m.jatah }} <span class="text-xs font-normal text-slate-500">hr</span>
                                        </div>
                                        <div v-if="m.lebih_akhir_bulan > 0" class="text-[10px] text-rose-600 font-semibold mt-0.5">
                                            {{ m.lebih_akhir_bulan }} hr → Alpha
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-1 border-t border-slate-100">
                                    <div v-if="m.dates.length" class="flex flex-wrap gap-1">
                                        <span
                                            v-for="d in m.dates"
                                            :key="d.tanggal"
                                            class="px-1.5 py-0.5 rounded text-[10px] font-mono tabular-nums"
                                            :class="d.is_approved ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800'"
                                            :title="d.is_approved ? 'Approved' : 'Menunggu Acc'"
                                        >
                                            {{ formatTanggalId(d.tanggal) }}
                                        </span>
                                    </div>
                                    <div v-else class="text-[11px] text-slate-400">Tidak ada cuti di bulan ini.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Ringkasan Siklus 6 Bulan Aktif -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Siklus Jatah Cuti 6 Bulan Aktif</div>
                                    <div class="text-[11px] text-slate-500 tabular-nums">
                                        Periode: <strong>{{ formatTanggalId(leaveDetail.active_cycle.cycle_start) }}</strong> s/d <strong>{{ formatTanggalId(leaveDetail.active_cycle.cycle_end) }}</strong>
                                        · Reset berikutnya: <strong class="text-sky-700">{{ formatTanggalId(leaveDetail.active_cycle.next_reset_date) }}</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold tabular-nums">
                                    <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                        Dasar: {{ leaveDetail.active_cycle.jatah_dasar }} hr
                                    </span>
                                    <span
                                        v-if="leaveDetail.active_cycle.extra_eligible"
                                        class="px-2.5 py-1 rounded-lg bg-sky-100 border border-sky-200 text-sky-800"
                                    >
                                        Extra: +{{ leaveDetail.active_cycle.extra_cuti }} hr
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                        Terpakai: {{ leaveDetail.active_cycle.terpakai }}/{{ leaveDetail.active_cycle.jatah }} hr
                                    </span>
                                    <span
                                        class="px-2.5 py-1 rounded-lg border"
                                        :class="leaveDetail.active_cycle.sisa > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700'"
                                    >
                                        Sisa: {{ leaveDetail.active_cycle.sisa }} hr
                                    </span>
                                    <span
                                        v-if="leaveDetail.active_cycle.lebih > 0"
                                        class="px-2.5 py-1 rounded-lg bg-rose-600 text-white"
                                        title="Kelebihan cuti dihitung Alpha (memotong gaji pokok & tunjangan)"
                                    >
                                        Alpha: {{ leaveDetail.active_cycle.lebih }} hr
                                    </span>
                                </div>
                            </div>

                            <!-- Status Syarat Cuti & Cuti Extra -->
                            <div class="rounded-lg bg-white border border-slate-200/80 px-3 py-2.5 space-y-1.5 text-xs">
                                <div v-if="leaveDetail.active_cycle.jatah_cuti_tipe === 12" class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-slate-600">
                                        <span class="font-semibold text-indigo-800">Skema Jatah Cuti Tahunan (12 Hari / 1 Januari):</span>
                                        <span v-if="leaveDetail.active_cycle.is_first_cycle" class="ml-1">
                                            Tahun pertama bergabung belum mendapat jatah cuti. Jatah prorata mulai aktif pada <strong class="tabular-nums">{{ formatTanggalId(leaveDetail.active_cycle.next_reset_date) }}</strong>.
                                        </span>
                                        <span v-else-if="leaveDetail.active_cycle.is_prorated" class="ml-1">
                                            Tahun pertama setelah join mendapat jatah prorata <strong>{{ leaveDetail.active_cycle.jatah }} hari</strong> (12 − bulan join). Jatah penuh <strong>12 hari</strong> aktif pada 1 Januari tahun berikutnya.
                                        </span>
                                        <span v-else class="ml-1">
                                            Mendapat jatah cuti penuh <strong>12 hari</strong> untuk tahun ini (reset setiap 1 Januari).
                                        </span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-100 text-indigo-700">
                                        Tahunan · 12 Hr
                                    </span>
                                </div>
                                <div v-else-if="leaveDetail.active_cycle.is_first_cycle" class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-slate-600">
                                        <span class="font-semibold text-amber-800">Masa 6 Bulan Pertama Sejak Join:</span>
                                        <span class="ml-1">Belum dapat jatah cuti. Jatah 6 hr mulai aktif pada <strong class="tabular-nums">{{ formatTanggalId(leaveDetail.active_cycle.next_reset_date) }}</strong>.</span>
                                    </div>
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums"
                                        :class="leaveDetail.active_cycle.next_cycle_extra_eligible ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                    >
                                        Proyek 6 bln ini: {{ leaveDetail.active_cycle.bulan_proyek_current }}/{{ leaveDetail.active_cycle.syarat_bulan_proyek }} bln
                                        {{ leaveDetail.active_cycle.next_cycle_extra_eligible ? `(Next periode +${leaveDetail.active_cycle.extra_aturan} hr extra)` : '' }}
                                    </span>
                                </div>
                                <div v-else class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-slate-600">
                                        <span class="font-semibold text-slate-800">Proyek Siklus Sebelumnya</span>
                                        <span v-if="leaveDetail.active_cycle.prev_cycle_start" class="text-[11px] text-slate-400 tabular-nums ml-1">
                                            ({{ formatTanggalId(leaveDetail.active_cycle.prev_cycle_start) }} s/d {{ formatTanggalId(leaveDetail.active_cycle.prev_cycle_end) }}):
                                        </span>
                                        <span class="ml-1.5 font-bold tabular-nums text-slate-900">
                                            {{ leaveDetail.active_cycle.bulan_proyek }} / {{ leaveDetail.active_cycle.syarat_bulan_proyek }} bulan
                                        </span>
                                        <span v-if="(leaveDetail.active_cycle.bulan_proyek_list || []).length" class="text-[11px] text-slate-400 ml-1 tabular-nums">
                                            ({{ leaveDetail.active_cycle.bulan_proyek_list.join(', ') }})
                                        </span>
                                    </div>
                                    <div>
                                        <span
                                            v-if="leaveDetail.active_cycle.extra_eligible"
                                            class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700"
                                        >
                                            Kategori {{ leaveDetail.active_cycle.kategori_cuti }} · Dapat Extra +{{ leaveDetail.active_cycle.extra_cuti }} hr (Total {{ leaveDetail.active_cycle.jatah }} hr)
                                        </span>
                                        <span
                                            v-else
                                            class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 tabular-nums"
                                        >
                                            Kategori {{ leaveDetail.active_cycle.kategori_cuti }} · Belum dapat extra (proyek siklus lalu &lt; 3 bln)
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="leaveDetail.active_cycle.history.length" class="pt-2 border-t border-slate-200/80">
                                <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Riwayat Tanggal Cuti Siklus Ini:</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="h in leaveDetail.active_cycle.history"
                                        :key="h.tanggal"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-mono tabular-nums"
                                        :class="h.is_approved ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ formatTanggalId(h.tanggal) }}
                                        <span class="text-[9px] font-sans font-semibold uppercase">{{ h.is_approved ? 'ACC' : 'Pending' }}</span>
                                    </span>
                                </div>
                            </div>
                            <div v-else class="text-xs text-slate-400 pt-1">
                                Belum ada cuti yang diambil pada siklus 6 bulan ini.
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end">
                    <button
                        type="button"
                        @click="closeLeaveDetail"
                        class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Aturan Cuti (2 Pilihan: Extra Cuti & Jatah Cuti 6/12) -->
        <div
            v-if="jabatanRulesModalOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="jabatanRulesModalOpen = false"
        >
            <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-slate-900">Aturan Cuti</h3>
                        <div class="relative inline-grid grid-cols-2 rounded-lg border border-slate-200 bg-slate-100/80 p-0.5 select-none">
                            <span
                                aria-hidden="true"
                                class="pointer-events-none absolute top-0.5 bottom-0.5 left-0.5 w-[calc(50%-2px)] rounded-md bg-slate-900 shadow-sm transition-transform duration-200 ease-out"
                                :class="cutiRuleTab === 'jatah' ? 'translate-x-full' : 'translate-x-0'"
                            />
                            <button
                                type="button"
                                @click="cutiRuleTab = 'extra'"
                                class="relative z-10 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors duration-200 cursor-pointer whitespace-nowrap"
                                :class="cutiRuleTab === 'extra' ? 'text-white' : 'text-slate-600 hover:text-slate-900'"
                            >
                                Extra Cuti
                            </button>
                            <button
                                type="button"
                                @click="cutiRuleTab = 'jatah'"
                                class="relative z-10 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors duration-200 cursor-pointer whitespace-nowrap"
                                :class="cutiRuleTab === 'jatah' ? 'text-white' : 'text-slate-600 hover:text-slate-900'"
                            >
                                Jatah Cuti (6 / 12)
                            </button>
                        </div>
                    </div>

                    <p v-if="cutiRuleTab === 'extra'" class="text-xs text-slate-500">
                        Untuk skema <strong>6 Hari (Per 6 Bulan)</strong>: jatah dasar 6 hari mulai aktif setelah 6 bulan dari Tanggal Join. Jika siklus 6 bulan sebelumnya bekerja di proyek minimal <strong>3 bulan</strong>, mendapat extra <strong>+1 hari</strong> (Kategori A) atau <strong>+2 hari</strong> (Kategori B).
                    </p>
                    <p v-else class="text-xs text-slate-500">
                        Pilih skema jatah cuti per crew: <strong>6 Hari</strong> (siklus per 6 bulan dari Tgl Join) atau <strong>12 Hari</strong> (tahunan setiap <strong>1 Januari</strong> — jika join mis. Okt 2026, maka 1 Jan 2027 dapat prorata <strong>2 hari</strong> dan 1 Jan 2028 baru full <strong>12 hari</strong>).
                    </p>
                </div>

                <div class="p-5 overflow-y-auto space-y-3">
                    <div v-if="jabatanRulesError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ jabatanRulesError }}
                    </div>

                    <!-- Tab 1: Extra Cuti per Jabatan -->
                    <div v-if="cutiRuleTab === 'extra'" class="space-y-3">
                        <div>
                            <input
                                v-model="jabatanRuleSearch"
                                type="text"
                                placeholder="Cari nama jabatan..."
                                class="w-full sm:w-72 px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                            />
                        </div>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="px-4 py-2.5">Jabatan</th>
                                        <th class="px-4 py-2.5 text-center">Kategori Cuti</th>
                                        <th class="px-4 py-2.5 text-center">Cuti Extra (Jika ≥ 3 Bln Proyek)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="r in filteredJabatanRules" :key="r.id" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-2.5 font-semibold text-slate-900">{{ r.nama }}</td>
                                        <td class="px-4 py-2.5">
                                            <div class="relative grid grid-cols-2 rounded-lg border border-slate-200 bg-slate-100/80 p-0.5 mx-auto w-full max-w-[196px] select-none">
                                                <span
                                                    aria-hidden="true"
                                                    class="pointer-events-none absolute top-0.5 bottom-0.5 left-0.5 w-[calc(50%-2px)] rounded-md shadow-sm transition-all duration-200 ease-out"
                                                    :class="r.kategori_cuti === 'B' ? 'translate-x-full bg-indigo-600' : 'translate-x-0 bg-sky-600'"
                                                />
                                                <button
                                                    type="button"
                                                    @click="setJabatanKategori(r, 'A')"
                                                    class="relative z-10 py-1.5 text-xs font-semibold transition-colors duration-200 cursor-pointer"
                                                    :class="r.kategori_cuti === 'A' ? 'text-white' : 'text-slate-600 hover:text-slate-900'"
                                                >
                                                    Kategori A
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="setJabatanKategori(r, 'B')"
                                                    class="relative z-10 py-1.5 text-xs font-semibold transition-colors duration-200 cursor-pointer"
                                                    :class="r.kategori_cuti === 'B' ? 'text-white' : 'text-slate-600 hover:text-slate-900'"
                                                >
                                                    Kategori B
                                                </button>
                                            </div>
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold tabular-nums"
                                                :class="r.kategori_cuti === 'B' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-sky-50 text-sky-700 border border-sky-200'"
                                            >
                                                +{{ r.kategori_cuti === 'B' ? 2 : 1 }} Hari
                                            </span>
                                        </td>
                                    </tr>
                                    <tr v-if="!filteredJabatanRules.length">
                                        <td colspan="3" class="px-4 py-6 text-center text-slate-400">Tidak ada data jabatan yang cocok.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 2: Jatah Cuti per Crew (6 vs 12) -->
                    <div v-else class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[260px]">
                                <input
                                    v-model="crewQuotaSearch"
                                    type="text"
                                    placeholder="Cari PIN, nama crew, atau jabatan..."
                                    class="w-full sm:w-56 px-3 py-1.5 rounded-lg border border-slate-300 text-xs"
                                />
                                <div class="w-full sm:w-52">
                                    <SearchableSelect
                                        v-model="crewQuotaArmadaId"
                                        :options="cutiRuleArmadaOptions"
                                        placeholder="Semua Armada / HO"
                                        :empty-value="0"
                                        compact
                                    />
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-[11px] font-semibold">
                                <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200 tabular-nums">
                                    Jatah 6: {{ filteredCrewLeaveQuotas.filter((c) => c.jatah_cuti_tipe === 6).length }} crew
                                </span>
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 tabular-nums">
                                    Jatah 12: {{ filteredCrewLeaveQuotas.filter((c) => c.jatah_cuti_tipe === 12).length }} crew
                                </span>
                            </div>
                        </div>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="px-4 py-2.5">PIN</th>
                                        <th class="px-4 py-2.5">Nama Crew</th>
                                        <th class="px-4 py-2.5">Armada / HO</th>
                                        <th class="px-4 py-2.5">Tgl Join</th>
                                        <th class="px-4 py-2.5 text-center">Pilihan Jatah Cuti</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="c in filteredCrewLeaveQuotas" :key="c.id" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-2.5 font-semibold text-sky-700 tabular-nums whitespace-nowrap">{{ c.pin || '-' }}</td>
                                        <td class="px-4 py-2.5">
                                            <div class="font-semibold text-slate-900">{{ c.nama }}</div>
                                            <div class="text-[11px] text-slate-400">{{ c.jabatan || '-' }}</div>
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-600 font-medium whitespace-nowrap">{{ c.armada_kode || 'HO' }}</td>
                                        <td class="px-4 py-2.5 tabular-nums text-slate-600 whitespace-nowrap">{{ formatTanggalId(c.tgl_hired) }}</td>
                                        <td class="px-4 py-2.5">
                                            <div class="relative grid grid-cols-2 rounded-lg border border-slate-200 bg-slate-100/80 p-0.5 mx-auto w-full max-w-[224px] select-none">
                                                <span
                                                    aria-hidden="true"
                                                    class="pointer-events-none absolute top-0.5 bottom-0.5 left-0.5 w-[calc(50%-2px)] rounded-md shadow-sm transition-all duration-200 ease-out"
                                                    :class="c.jatah_cuti_tipe === 12 ? 'translate-x-full bg-indigo-600' : 'translate-x-0 bg-sky-600'"
                                                />
                                                <button
                                                    type="button"
                                                    @click="c.jatah_cuti_tipe = 6"
                                                    class="relative z-10 py-1.5 text-xs font-semibold transition-colors duration-200 cursor-pointer"
                                                    :class="c.jatah_cuti_tipe === 6 ? 'text-white' : 'text-slate-600 hover:text-slate-900'"
                                                >
                                                    6 Hr / 6 Bln
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="c.jatah_cuti_tipe = 12"
                                                    class="relative z-10 py-1.5 text-xs font-semibold transition-colors duration-200 cursor-pointer"
                                                    :class="c.jatah_cuti_tipe === 12 ? 'text-white' : 'text-slate-600 hover:text-slate-900'"
                                                >
                                                    12 Hr / Thn
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="!filteredCrewLeaveQuotas.length">
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-400">Tidak ada crew yang cocok.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                    <button
                        type="button"
                        @click="jabatanRulesModalOpen = false"
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="jabatanRulesSaving"
                        @click="cutiRuleTab === 'extra' ? saveJabatanRules() : saveCrewLeaveQuotas()"
                        class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                    >
                        {{ jabatanRulesSaving ? 'Menyimpan...' : (cutiRuleTab === 'extra' ? 'Simpan Extra Cuti' : 'Simpan Jatah Cuti') }}
                    </button>
                </div>
            </div>
        </div>
        <!-- Modal History Crew (Gaji Terakhir, Riwayat Slip, Mutasi, Cuti) -->
        <div
            v-if="crewHistoryOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @mousedown.self="crewHistoryOpen = false"
        >
            <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">History Crew</h3>
                        <p v-if="crewHistoryData" class="text-xs text-slate-500 mt-0.5">
                            <span class="font-semibold text-slate-800">{{ crewHistoryData.crew.nama }}</span>
                            · PIN <span class="font-mono text-sky-700 font-semibold">{{ crewHistoryData.crew.pin || '-' }}</span>
                            · {{ crewHistoryData.crew.jabatan || '-' }}
                            · {{ crewHistoryData.crew.armada || 'Rumah / HO' }}
                        </p>
                    </div>
                    <button type="button" @click="crewHistoryOpen = false" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">
                        Tutup
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4">
                    <div v-if="crewHistoryLoading" class="py-10 text-center text-xs text-slate-400">Memuat history crew...</div>
                    <div v-else-if="crewHistoryError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ crewHistoryError }}
                    </div>
                    <template v-else-if="crewHistoryData">
                        <!-- Summary Cards -->
                        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                                <div class="text-[11px] font-medium text-slate-500">Gaji Pokok &amp; Tunjangan</div>
                                <div v-if="crewHistoryData.can_view_sensitive" class="mt-1 space-y-0.5">
                                    <div class="text-sm font-bold text-slate-900 tabular-nums">{{ formatRupiah(crewHistoryData.crew.gaji_pokok) }}</div>
                                    <div class="text-[11px] text-slate-500 tabular-nums">
                                        Proyek: {{ formatRupiah(crewHistoryData.crew.tunjangan_proyek) }}
                                        <span v-if="crewHistoryData.crew.tunjangan_opr > 0"> · OPR: {{ formatRupiah(crewHistoryData.crew.tunjangan_opr) }}</span>
                                    </div>
                                </div>
                                <div v-else class="mt-1 text-xs text-slate-400 italic">Terbatas (izin Slip Gaji)</div>
                            </div>

                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3">
                                <div class="text-[11px] font-medium text-emerald-700">Gaji Terakhir Diterima</div>
                                <template v-if="crewHistoryData.can_view_sensitive && crewHistoryData.latest_slip">
                                    <div class="text-sm font-bold text-emerald-800 tabular-nums mt-1">
                                        {{ formatRupiah(crewHistoryData.latest_slip.gaji_bersih) }}
                                    </div>
                                    <div class="text-[11px] text-emerald-700/80 truncate" :title="crewHistoryData.latest_slip.periode_nama">
                                        {{ crewHistoryData.latest_slip.periode_nama }}
                                    </div>
                                </template>
                                <div v-else class="mt-1 text-xs text-slate-400 italic">
                                    {{ crewHistoryData.can_view_sensitive ? 'Belum ada riwayat slip' : 'Terbatas' }}
                                </div>
                            </div>

                            <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-3">
                                <div class="text-[11px] font-medium text-amber-800">Sisa Tagihan (Kasbon + Klaim)</div>
                                <div class="text-sm font-bold text-amber-900 tabular-nums mt-1">
                                    {{ formatRupiah((crewHistoryData.crew.sisa_kasbon || 0) + (crewHistoryData.crew.sisa_klaim || 0)) }}
                                </div>
                                <div class="text-[11px] text-amber-800/80 tabular-nums">
                                    Kasbon: {{ formatRupiah(crewHistoryData.crew.sisa_kasbon) }} · Klaim: {{ formatRupiah(crewHistoryData.crew.sisa_klaim) }}
                                </div>
                            </div>

                            <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-3">
                                <div class="text-[11px] font-medium text-sky-800">Tgl Join &amp; Jatah Cuti</div>
                                <div class="text-sm font-bold text-sky-900 tabular-nums mt-1">
                                    {{ formatTanggalId(crewHistoryData.crew.tgl_hired) }}
                                </div>
                                <div class="text-[11px] text-sky-800/80 tabular-nums">
                                    Sisa Cuti: {{ crewHistoryData.crew.cuti_quota?.sisa ?? 0 }} / {{ crewHistoryData.crew.cuti_quota?.jatah ?? 0 }} hr
                                </div>
                            </div>
                        </div>

                        <!-- Tabs -->
                        <div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2.5">
                            <button
                                type="button"
                                @click="crewHistoryTab = 'gaji'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                                :class="crewHistoryTab === 'gaji' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            >
                                Riwayat Gaji ({{ (crewHistoryData.slips || []).length }})
                            </button>
                            <button
                                type="button"
                                @click="crewHistoryTab = 'mutasi'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                                :class="crewHistoryTab === 'mutasi' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            >
                                Riwayat Mutasi Armada ({{ (crewHistoryData.mutasi || []).length }})
                            </button>
                            <button
                                type="button"
                                @click="crewHistoryTab = 'cuti'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                                :class="crewHistoryTab === 'cuti' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            >
                                Cuti Diuangkan ({{ (crewHistoryData.cuti_diuangkan || []).length }})
                            </button>
                        </div>

                        <!-- Tab Riwayat Gaji -->
                        <div v-if="crewHistoryTab === 'gaji'">
                            <div v-if="!crewHistoryData.can_view_sensitive" class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500 text-center">
                                Anda tidak memiliki hak akses melihat data gaji (memerlukan izin halaman Cut Off Penggajian).
                            </div>
                            <div v-else class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="px-3.5 py-2.5">Periode</th>
                                            <th class="px-3.5 py-2.5 text-right">Pendapatan</th>
                                            <th class="px-3.5 py-2.5 text-right">Pengurang</th>
                                            <th class="px-3.5 py-2.5 text-right">Gaji Bersih</th>
                                            <th class="px-3.5 py-2.5 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="s in crewHistoryData.slips" :key="s.id" class="hover:bg-slate-50">
                                            <td class="px-3.5 py-2.5">
                                                <div class="font-semibold text-slate-900">{{ s.periode_nama }}</div>
                                                <div class="text-[10px] text-slate-400 tabular-nums">
                                                    {{ formatTanggalId(s.tanggal_mulai) }} s/d {{ formatTanggalId(s.tanggal_selesai) }}
                                                </div>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-right tabular-nums text-emerald-700 font-medium">{{ formatRupiah(s.total_pendapatan) }}</td>
                                            <td class="px-3.5 py-2.5 text-right tabular-nums text-rose-700 font-medium">{{ formatRupiah(s.total_pengurang) }}</td>
                                            <td class="px-3.5 py-2.5 text-right tabular-nums font-bold text-slate-900">{{ formatRupiah(s.gaji_bersih) }}</td>
                                            <td class="px-3.5 py-2.5 text-center">
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                                                    :class="s.status === 'final' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                                >
                                                    {{ s.status }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr v-if="!crewHistoryData.slips.length">
                                            <td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada riwayat slip gaji untuk crew ini.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Tab Riwayat Mutasi -->
                        <div v-else-if="crewHistoryTab === 'mutasi'" class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="px-3.5 py-2.5">Tgl Efektif</th>
                                        <th class="px-3.5 py-2.5">Dari Armada</th>
                                        <th class="px-3.5 py-2.5">Ke Armada</th>
                                        <th class="px-3.5 py-2.5">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="m in crewHistoryData.mutasi" :key="m.id" class="hover:bg-slate-50">
                                        <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">{{ formatTanggalId(m.tanggal_efektif) }}</td>
                                        <td class="px-3.5 py-2.5">{{ m.dari_armada }}</td>
                                        <td class="px-3.5 py-2.5 font-semibold text-sky-700">{{ m.ke_armada }}</td>
                                        <td class="px-3.5 py-2.5 text-slate-500">{{ m.keterangan || '-' }}</td>
                                    </tr>
                                    <tr v-if="!crewHistoryData.mutasi.length">
                                        <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada riwayat mutasi armada.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Tab Cuti Diuangkan -->
                        <div v-else class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="px-3.5 py-2.5">Tgl Pengajuan</th>
                                        <th class="px-3.5 py-2.5">Jatuh Tempo Cuti</th>
                                        <th class="px-3.5 py-2.5 text-center">Total Hari</th>
                                        <th v-if="crewHistoryData.can_view_sensitive" class="px-3.5 py-2.5 text-right">Nominal Diuangkan</th>
                                        <th class="px-3.5 py-2.5">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="cd in crewHistoryData.cuti_diuangkan" :key="cd.id" class="hover:bg-slate-50">
                                        <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">{{ formatTanggalId(cd.tanggal_pengajuan) }}</td>
                                        <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap">{{ formatTanggalId(cd.jatuh_tempo_cuti) }}</td>
                                        <td class="px-3.5 py-2.5 text-center font-semibold">{{ cd.total_cuti }} hr</td>
                                        <td v-if="crewHistoryData.can_view_sensitive" class="px-3.5 py-2.5 text-right tabular-nums font-bold text-emerald-700">{{ formatRupiah(cd.cuti_diuangkan) }}</td>
                                        <td class="px-3.5 py-2.5 text-slate-500">{{ cd.keterangan || '-' }}</td>
                                    </tr>
                                    <tr v-if="!crewHistoryData.cuti_diuangkan.length">
                                        <td :colspan="crewHistoryData.can_view_sensitive ? 5 : 4" class="px-4 py-6 text-center text-slate-400">Belum ada riwayat cuti diuangkan.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Modal History Tagihan (Kasbon & Klaim) Crew -->
        <div
            v-if="tagihanModalOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @mousedown.self="closeTagihanHistory"
        >
            <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-900">History Tagihan (Kasbon &amp; Klaim)</h3>
                        <p v-if="tagihanData" class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                            <span class="font-semibold text-slate-800">{{ tagihanData.crew.nama }}</span>
                            <span>· PIN <span class="font-mono font-semibold text-sky-700">{{ tagihanData.crew.pin || '-' }}</span></span>
                            <span>· NIK <span class="font-mono">{{ tagihanData.crew.nik || '-' }}</span></span>
                            <span>· {{ tagihanData.crew.jabatan || '-' }}</span>
                        </p>
                    </div>
                    <span
                        v-if="tagihanData"
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                        :class="tagihanData.crew.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                    >
                        {{ tagihanData.crew.is_active ? 'Aktif' : (tagihanData.crew.tgl_resign ? `Resign (${formatTanggalId(tagihanData.crew.tgl_resign)})` : 'Nonaktif') }}
                    </span>
                </div>

                <div class="p-4 sm:p-5 overflow-y-auto space-y-4">
                    <div v-if="tagihanLoading" class="py-10 text-center text-xs text-slate-400">
                        Memuat riwayat tagihan crew...
                    </div>
                    <div v-else-if="tagihanError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ tagihanError }}
                    </div>
                    <template v-else-if="tagihanData">
                        <!-- Summary Cards -->
                        <div class="grid sm:grid-cols-3 gap-3">
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                                <div class="text-[11px] font-semibold uppercase text-amber-800">Total Kasbon ({{ tagihanData.summary.jumlah_kasbon }})</div>
                                <div class="text-lg font-bold text-slate-900 tabular-nums mt-0.5">{{ formatRupiah(tagihanData.summary.total_kasbon) }}</div>
                                <div class="text-[11px] text-amber-800 mt-1 tabular-nums">
                                    Sisa: <strong>{{ formatRupiah(tagihanData.summary.sisa_kasbon) }}</strong>
                                </div>
                            </div>
                            <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3.5">
                                <div class="text-[11px] font-semibold uppercase text-rose-800">Total Klaim ({{ tagihanData.summary.jumlah_klaim }})</div>
                                <div class="text-lg font-bold text-slate-900 tabular-nums mt-0.5">{{ formatRupiah(tagihanData.summary.total_klaim) }}</div>
                                <div class="text-[11px] text-rose-800 mt-1 tabular-nums">
                                    Sisa: <strong>{{ formatRupiah(tagihanData.summary.sisa_klaim) }}</strong>
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-800 bg-slate-900 text-white p-3.5">
                                <div class="text-[11px] font-semibold uppercase text-slate-300">Total Sisa Tagihan</div>
                                <div class="text-lg font-bold tabular-nums mt-0.5">{{ formatRupiah(tagihanData.summary.total_sisa) }}</div>
                                <div class="text-[11px] text-slate-300 mt-1 tabular-nums">
                                    Dari total {{ formatRupiah(tagihanData.summary.total_tagihan) }}
                                </div>
                            </div>
                        </div>

                        <!-- Filter Tabs -->
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="tagihanTab = 'all'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                                :class="tagihanTab === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            >
                                Semua ({{ tagihanData.summary.jumlah_kasbon + tagihanData.summary.jumlah_klaim }})
                            </button>
                            <button
                                type="button"
                                @click="tagihanTab = 'kasbon'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                                :class="tagihanTab === 'kasbon' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100'"
                            >
                                Kasbon ({{ tagihanData.summary.jumlah_kasbon }})
                            </button>
                            <button
                                type="button"
                                @click="tagihanTab = 'klaim'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-colors"
                                :class="tagihanTab === 'klaim' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-800 hover:bg-rose-100'"
                            >
                                Klaim ({{ tagihanData.summary.jumlah_klaim }})
                            </button>
                        </div>

                        <!-- Table -->
                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="px-3.5 py-2.5 whitespace-nowrap">Tanggal</th>
                                            <th class="px-3.5 py-2.5 whitespace-nowrap">Jenis</th>
                                            <th class="px-3.5 py-2.5">Keterangan</th>
                                            <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Total Tagihan</th>
                                            <th class="px-3.5 py-2.5 text-center whitespace-nowrap">Cicilan</th>
                                            <th class="px-3.5 py-2.5 text-right whitespace-nowrap">Sisa Tagihan</th>
                                            <th class="px-3.5 py-2.5 text-center whitespace-nowrap">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="item in filteredTagihanRows" :key="`${item.jenis}-${item.id}`" class="hover:bg-slate-50/70">
                                            <td class="px-3.5 py-2.5 tabular-nums whitespace-nowrap text-slate-700">{{ formatTanggalId(item.tanggal) }}</td>
                                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                                    :class="item.jenis === 'kasbon' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700'"
                                                >
                                                    {{ item.jenis === 'kasbon' ? 'Kasbon' : 'Klaim' }}
                                                </span>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-slate-600 max-w-[200px]">{{ item.keterangan || '-' }}</td>
                                            <td class="px-3.5 py-2.5 text-right tabular-nums font-semibold text-slate-800 whitespace-nowrap">
                                                {{ formatRupiah(item.nominal) }}
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center tabular-nums">
                                                <div class="whitespace-nowrap">
                                                    <span class="font-semibold text-slate-800">{{ item.jumlah_cicilan }}x</span>
                                                    <span class="text-slate-400 ml-1">({{ item.cicilan_terbayar }}/{{ item.jumlah_cicilan }})</span>
                                                </div>
                                                <div
                                                    v-if="Array.isArray(item.jadwal_cicilan) && item.jadwal_cicilan.length > 1"
                                                    class="text-[10px] text-slate-400 mt-0.5 max-w-[220px] mx-auto leading-relaxed"
                                                >
                                                    {{ item.jadwal_cicilan.map((v, i) => `C${i + 1}: ${Number(v || 0).toLocaleString('id-ID')}`).join(' · ') }}
                                                </div>
                                            </td>
                                            <td
                                                class="px-3.5 py-2.5 text-right tabular-nums font-bold whitespace-nowrap"
                                                :class="item.sisa_nominal > 0 ? 'text-rose-700' : 'text-emerald-700'"
                                            >
                                                {{ formatRupiah(item.sisa_nominal) }}
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                                    :class="item.status === 'lunas' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                                >
                                                    {{ item.status === 'lunas' ? 'Lunas' : 'Berjalan' }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr v-if="!filteredTagihanRows.length">
                                            <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-400">
                                                Belum ada riwayat tagihan untuk kategori ini.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end">
                    <button
                        type="button"
                        @click="closeTagihanHistory"
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Beri Izin Naik Gaji (Admin) -->
        <div
            v-if="allowRaiseCrew"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="allowRaiseCrew = null"
        >
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-indigo-50">
                    <h3 class="text-base font-bold text-indigo-900">Beri Izin Kenaikan Gaji</h3>
                    <p class="text-xs text-indigo-700 mt-0.5">
                        {{ allowRaiseCrew.nama }} (PIN {{ allowRaiseCrew.pin || '-' }} · {{ allowRaiseCrew.jabatan || '-' }})
                    </p>
                </div>
                <form @submit.prevent="submitAllowRaiseAdmin" class="p-6 space-y-4">
                    <div v-if="canViewSensitive" class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Gaji Pokok Saat Ini</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ formatRupiah(allowRaiseCrew.gaji_pokok || 0) }}</span>
                    </div>
                    <p class="text-xs text-slate-600">
                        Pegawai akan mendapat tombol <strong>Naik Gaji</strong> untuk menginput gaji pokok baru, lalu pengajuan masuk ke <strong>Acc Crew</strong> untuk Anda ACC.
                    </p>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Catatan (opsional)</label>
                        <input
                            v-model="allowRaiseNote"
                            placeholder="mis. Kenaikan gaji berkala / promosi..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="allowRaiseCrew = null"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="salaryRaiseSaving"
                            class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ salaryRaiseSaving ? 'Memproses...' : 'Beri Izin Naik Gaji' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Input Naik / Turun Gaji (Pegawai) -->
        <div
            v-if="salaryRaiseCrew"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @mousedown.self="salaryRaiseCrew = null"
        >
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                <div
                    class="px-6 py-4 border-b border-slate-200"
                    :class="Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0) ? 'bg-rose-50' : 'bg-indigo-50'"
                >
                    <h3
                        class="text-base font-bold"
                        :class="Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0) ? 'text-rose-900' : 'text-indigo-900'"
                    >
                        {{ Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0) ? 'Ajukan Penurunan Gaji Pokok' : 'Ajukan Kenaikan / Penurunan Gaji Pokok' }}
                    </h3>
                    <p
                        class="text-xs mt-0.5"
                        :class="Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0) ? 'text-rose-700' : 'text-indigo-700'"
                    >
                        {{ salaryRaiseCrew.nama }} (PIN {{ salaryRaiseCrew.pin || '-' }} · {{ salaryRaiseCrew.jabatan || '-' }})
                    </p>
                </div>
                <form @submit.prevent="submitSalaryRaisePegawai" class="p-6 space-y-4">
                    <div v-if="salaryRaiseCrew.approval_note && salaryRaiseCrew.approval_status === 'naik_gaji'" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800">
                        <strong>Catatan Revisi Admin:</strong> {{ salaryRaiseCrew.approval_note }}
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Gaji Pokok Saat Ini</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ formatRupiah(salaryRaiseCrew.gaji_pokok || 0) }}</span>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Gaji Pokok Baru / Bulan (Rp) <span class="text-rose-500">*</span></label>
                        <input
                            v-model.number="salaryRaiseForm.gaji_pokok"
                            type="number"
                            min="0"
                            step="1000"
                            required
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm text-right font-semibold tabular-nums"
                        />
                        <div class="flex items-center justify-between text-[11px] mt-1.5">
                            <span
                                v-if="Number(salaryRaiseForm.gaji_pokok || 0) > Number(salaryRaiseCrew.gaji_pokok || 0)"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold"
                            >
                                <TrendingUp class="w-3 h-3" /> Naik Gaji
                            </span>
                            <span
                                v-else-if="Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0)"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-semibold"
                            >
                                <TrendingDown class="w-3 h-3" /> Turun Gaji
                            </span>
                            <span v-else class="text-slate-400">Belum ada perubahan</span>

                            <span
                                class="tabular-nums font-semibold"
                                :class="Number(salaryRaiseForm.gaji_pokok || 0) > Number(salaryRaiseCrew.gaji_pokok || 0) ? 'text-emerald-600' : (Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0) ? 'text-rose-600' : 'text-slate-400')"
                            >
                                Selisih: {{ (Number(salaryRaiseForm.gaji_pokok || 0) - Number(salaryRaiseCrew.gaji_pokok || 0)) > 0 ? '+' : '' }}{{ formatRupiah(Number(salaryRaiseForm.gaji_pokok || 0) - Number(salaryRaiseCrew.gaji_pokok || 0)) }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan (opsional)</label>
                        <input
                            v-model="salaryRaiseForm.note"
                            placeholder="mis. Kenaikan gaji berkala / penyesuaian jabatan..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="salaryRaiseCrew = null"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="salaryRaiseSaving || Number(salaryRaiseForm.gaji_pokok || 0) === Number(salaryRaiseCrew.gaji_pokok || 0)"
                            class="px-4 py-2 rounded-lg disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                            :class="Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0) ? 'bg-rose-600 hover:bg-rose-500' : 'bg-indigo-600 hover:bg-indigo-500'"
                        >
                            {{
                                salaryRaiseSaving
                                    ? 'Mengirim...'
                                    : Number(salaryRaiseForm.gaji_pokok || 0) < Number(salaryRaiseCrew.gaji_pokok || 0)
                                      ? 'Ajukan Turun Gaji'
                                      : 'Ajukan Naik Gaji'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Proses Resign Crew -->
        <div
            v-if="resignModalCrew"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
            @click.self="resignModalCrew = null"
        >
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-rose-50">
                    <h3 class="text-base font-bold text-rose-900">Proses Resign Crew</h3>
                    <p class="text-xs text-rose-700 mt-0.5">
                        {{ resignModalCrew.nama }} (NIK {{ resignModalCrew.nik || '-' }})
                    </p>
                </div>
                <form @submit.prevent="submitResignCrew" class="p-6 space-y-4">
                    <p class="text-xs text-slate-600">
                        Crew akan ditandai <strong>Resign</strong> dan tidak masuk lagi ke Slip Gaji crew aktif. Pelunasan sisa Kasbon/Klaim &amp; gaji terakhir diproses di menu <strong>Penggajian → Final Settlement (Resign)</strong>.
                    </p>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Resign</label>
                        <input v-model="resignForm.tgl_resign" type="date" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Catatan (opsional)</label>
                        <input v-model="resignForm.catatan_resign" placeholder="Alasan / keterangan resign..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="resignModalCrew = null"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="resignSaving"
                            class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ resignSaving ? 'Memproses...' : 'Konfirmasi Resign' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Import Excel Data Crew -->
        <div
            v-if="importModalOpen"
            class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4"
            @click.self="closeImportCrewModal"
        >
            <div class="bg-white rounded-2xl max-w-5xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-4 sm:px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <FileSpreadsheet class="w-4 h-4 text-emerald-600 shrink-0" />
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">Import Excel Data Crew</h3>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Unggah file <span class="font-mono">.xlsx</span> atau <span class="font-mono">.csv</span> untuk menambahkan banyak data crew sekaligus. Jabatan baru otomatis ditambahkan.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="downloadCrewTemplate"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold cursor-pointer"
                    >
                        <Download class="w-3.5 h-3.5" />
                        Unduh Template Excel (.xlsx)
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
                    <!-- Upload Area -->
                    <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl border border-dashed border-slate-300 bg-slate-50/70">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-800">
                                {{ importFileName || 'Pilih file Excel (.xlsx) atau CSV (.csv)' }}
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Kolom wajib: <strong>PIN</strong>, <strong>NIK</strong>, <strong>Nama Karyawan</strong>, <strong>Jabatan</strong>. Opsional: Tanggal Join, Nama Bank, Nomor Rekening, Nama Pemilik Rekening<span v-if="canViewSensitive">, Gaji Pokok, PPh</span>.
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer shrink-0">
                            <Upload class="w-3.5 h-3.5" />
                            {{ importParsing ? 'Membaca File...' : 'Pilih File Excel' }}
                            <input
                                ref="importFileInput"
                                type="file"
                                accept=".xlsx,.csv"
                                class="hidden"
                                @change="onImportFileChange"
                            />
                        </label>
                    </div>

                    <div v-if="importError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ importError }}
                    </div>

                    <div v-if="importResult" class="p-3.5 rounded-xl border space-y-2 text-xs" :class="importResult.errors?.length ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-emerald-50 border-emerald-200 text-emerald-800'">
                        <div class="font-bold">{{ importResult.message }}</div>
                        <ul v-if="importResult.errors?.length" class="list-disc pl-5 space-y-0.5 text-[11px] text-rose-700 max-h-36 overflow-y-auto">
                            <li v-for="(err, i) in importResult.errors" :key="i">{{ err }}</li>
                        </ul>
                    </div>

                    <!-- Opsi Update & Ringkasan Preview -->
                    <div v-if="importRows.length" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-semibold tabular-nums">
                                    Total terbaca: {{ importRows.length }} baris
                                </span>
                                <span class="px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-800 font-semibold tabular-nums">
                                    Siap import: {{ validImportRowsCount }}
                                </span>
                                <span v-if="invalidImportRowsCount > 0" class="px-2.5 py-1 rounded-md bg-rose-100 text-rose-700 font-semibold tabular-nums">
                                    Perlu dicek: {{ invalidImportRowsCount }}
                                </span>
                            </div>
                            <label v-if="authStore.can(pageKey, 'edit')" class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input v-model="importUpdateExisting" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                                Perbarui data jika NIK / PIN sudah terdaftar
                            </label>
                        </div>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="overflow-x-auto max-h-72 overflow-y-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200 sticky top-0 z-10">
                                        <tr>
                                            <th class="px-3 py-2">Baris</th>
                                            <th class="px-3 py-2">PIN</th>
                                            <th class="px-3 py-2">NIK</th>
                                            <th class="px-3 py-2">Nama Karyawan</th>
                                            <th class="px-3 py-2">Jabatan</th>
                                            <th class="px-3 py-2">Tgl Join</th>
                                            <th class="px-3 py-2">Bank &amp; Rekening</th>
                                            <th v-if="canViewSensitive" class="px-3 py-2 text-right">Gaji Pokok</th>
                                            <th v-if="canViewSensitive" class="px-3 py-2 text-right">PPh</th>
                                            <th class="px-3 py-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr
                                            v-for="r in importRows.slice(0, 100)"
                                            :key="r.row_number"
                                            :class="r._issue ? 'bg-rose-50/60' : 'hover:bg-slate-50'"
                                        >
                                            <td class="px-3 py-1.5 text-slate-400 tabular-nums">{{ r.row_number }}</td>
                                            <td class="px-3 py-1.5 font-mono font-semibold text-slate-800 whitespace-nowrap">{{ r.pin || '-' }}</td>
                                            <td class="px-3 py-1.5 font-mono text-slate-700 whitespace-nowrap">{{ r.nik || '-' }}</td>
                                            <td class="px-3 py-1.5 font-medium text-slate-900 whitespace-nowrap">{{ r.nama || '-' }}</td>
                                            <td class="px-3 py-1.5 text-slate-700 whitespace-nowrap">{{ r.jabatan || '-' }}</td>
                                            <td class="px-3 py-1.5 text-slate-600 tabular-nums whitespace-nowrap">{{ r.tgl_hired ? formatTanggalId(r.tgl_hired) : '(hari ini)' }}</td>
                                            <td class="px-3 py-1.5 text-slate-600 whitespace-nowrap">
                                                {{ r.nama_bank || '-' }} · {{ r.no_rekening || '-' }}
                                                <div v-if="r.nama_pemilik_rekening" class="text-[10px] text-slate-400">a.n. {{ r.nama_pemilik_rekening }}</div>
                                            </td>
                                            <td v-if="canViewSensitive" class="px-3 py-1.5 text-right tabular-nums whitespace-nowrap">
                                                {{ r.gaji_pokok ? formatRupiah(r.gaji_pokok) : '-' }}
                                            </td>
                                            <td v-if="canViewSensitive" class="px-3 py-1.5 text-right tabular-nums whitespace-nowrap">
                                                {{ r.pph ? formatRupiah(r.pph) : '-' }}
                                            </td>
                                            <td class="px-3 py-1.5 whitespace-nowrap">
                                                <span v-if="r._issue" class="text-[11px] font-semibold text-rose-600">{{ r._issue }}</span>
                                                <span v-else class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-semibold">Valid</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-if="importRows.length > 100" class="px-3 py-1.5 bg-slate-50 border-t border-slate-200 text-[11px] text-slate-500">
                                Menampilkan 100 baris pertama dari total {{ importRows.length }} baris (semua baris tetap akan di-import).
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="closeImportCrewModal"
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer"
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        @click="submitCrewImport"
                        :disabled="!importRows.length || importSubmitting"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                    >
                        <Upload class="w-3.5 h-3.5" />
                        {{ importSubmitting ? 'Mengimpor...' : `Import ${importRows.length} Data Crew` }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { CalendarDays, Download, FileSpreadsheet, Pencil, ReceiptText, SlidersHorizontal, Trash2, TrendingDown, TrendingUp, Upload, UserCheck, UserMinus, UserX } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { authStore } from '@/stores/auth';
import { useAutoRefresh } from '@/composables/useAutoRefresh';

const props = defineProps({
    section: { type: String, default: 'crew' },
});

const pageKeyMap = {
    crew: 'master_crew',
    armada: 'master_armada',
    proyek: 'master_proyek',
    lokasi: 'master_lokasi',
};
const pageKey = computed(() => pageKeyMap[props.section] || 'master_crew');

const notice = ref('');
const errorMsg = ref('');
const crews = ref([]);
const canViewSensitive = ref(false);
const canApproveCrew = ref(false);

// State Import Excel Crew
const importModalOpen = ref(false);
const importFileInput = ref(null);
const importFileName = ref('');
const importParsing = ref(false);
const importSubmitting = ref(false);
const importUpdateExisting = ref(false);
const importError = ref('');
const importResult = ref(null);
const importRows = ref([]);

const validImportRowsCount = computed(() => importRows.value.filter((r) => !r._issue).length);
const invalidImportRowsCount = computed(() => importRows.value.filter((r) => Boolean(r._issue)).length);

function openImportCrewModal() {
    importModalOpen.value = true;
    importError.value = '';
    importResult.value = null;
}

function closeImportCrewModal() {
    importModalOpen.value = false;
    importFileName.value = '';
    importRows.value = [];
    importError.value = '';
    importResult.value = null;
    if (importFileInput.value) importFileInput.value.value = '';
}

function normalizeHeader(h) {
    return String(h || '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();
}

function cellToText(val) {
    if (val === null || val === undefined) return '';
    if (typeof val === 'string') return val.trim();
    if (typeof val === 'number') return String(val).trim();
    if (val instanceof Date) {
        const y = val.getFullYear();
        const m = String(val.getMonth() + 1).padStart(2, '0');
        const d = String(val.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }
    if (typeof val === 'object') {
        if (val.text !== undefined) return String(val.text).trim();
        if (Array.isArray(val.richText)) return val.richText.map((x) => x.text || '').join('').trim();
        if (val.result !== undefined) return cellToText(val.result);
    }
    return String(val).trim();
}

function cellToDateString(val) {
    if (val === null || val === undefined || val === '') return '';
    if (val instanceof Date && !Number.isNaN(val.getTime())) {
        const y = val.getFullYear();
        const m = String(val.getMonth() + 1).padStart(2, '0');
        const d = String(val.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }
    const s = cellToText(val);
    if (!s) return '';
    // YYYY-MM-DD
    if (/^\d{4}-\d{1,2}-\d{1,2}$/.test(s)) {
        const [y, m, d] = s.split('-');
        return `${y}-${m.padStart(2, '0')}-${d.padStart(2, '0')}`;
    }
    // DD/MM/YYYY or DD-MM-YYYY
    const m1 = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/);
    if (m1) {
        const d = m1[1].padStart(2, '0');
        const m = m1[2].padStart(2, '0');
        const y = m1[3].length === 2 ? `20${m1[3]}` : m1[3];
        return `${y}-${m}-${d}`;
    }
    return s;
}

function cellToNumber(val) {
    if (val === null || val === undefined || val === '') return null;
    if (typeof val === 'number') return Number.isFinite(val) ? val : null;
    const raw = cellToText(val).replace(/rp\.?/gi, '').replace(/\s+/g, '');
    if (!raw) return null;
    // Handle Indonesian thousands dots (e.g. 6.000.000) vs decimals
    const cleaned = raw.replace(/\.(?=\d{3}(\D|$))/g, '').replace(/,/g, '.').replace(/[^0-9.\-]/g, '');
    const num = Number(cleaned);
    return Number.isFinite(num) && num >= 0 ? num : null;
}

function mapHeaderKey(h) {
    const n = normalizeHeader(h);
    if (['pin', 'no pin', 'nomor pin', 'id pin', 'kode pin'].includes(n)) return 'pin';
    if (['nik', 'no nik', 'nomor nik', 'nomor induk', 'nomor induk karyawan', 'id karyawan'].includes(n)) return 'nik';
    if (['nama', 'nama karyawan', 'nama crew', 'nama lengkap', 'karyawan'].includes(n)) return 'nama';
    if (['jabatan', 'posisi', 'position', 'role'].includes(n)) return 'jabatan';
    if (['tanggal join', 'tgl join', 'tgl masuk', 'tanggal masuk', 'tgl hired', 'tanggal hired', 'join date', 'hire date'].includes(n)) return 'tgl_hired';
    if (['nama bank', 'bank'].includes(n)) return 'nama_bank';
    if (['nomor rekening', 'no rekening', 'no rek', 'norek', 'rekening', 'account number'].includes(n)) return 'no_rekening';
    if (['nama pemilik rekening', 'pemilik rekening', 'atas nama', 'a n', 'an', 'nama rekening', 'account name'].includes(n)) return 'nama_pemilik_rekening';
    if (['gaji pokok', 'gaji', 'gaji pokok bulan', 'gaji pokok rp', 'basic salary'].includes(n) || n.startsWith('gaji pokok')) return 'gaji_pokok';
    if (['pph', 'pph 21', 'pph21', 'pajak', 'pph bulan', 'pph rp'].includes(n) || n.startsWith('pph')) return 'pph';
    if (['tempat lahir', 'tmp lahir', 'kota lahir'].includes(n)) return 'tempat_lahir';
    if (['tgl lahir', 'tanggal lahir', 'birth date', 'dob'].includes(n)) return 'tgl_lahir';
    if (['alamat', 'alamat ktp', 'alamat lengkap', 'address'].includes(n)) return 'alamat';
    if (['no hp', 'nomor hp', 'hp', 'no telp', 'telepon', 'no wa', 'whatsapp'].includes(n)) return 'no_hp';
    if (['agama', 'religion'].includes(n)) return 'agama';
    if (['pendidikan terakhir', 'pendidikan'].includes(n)) return 'pendidikan_terakhir';
    if (['status', 'status pernikahan', 'status nikah', 'status perkawinan'].includes(n)) return 'status_pernikahan';
    if (['istri suami', 'suami istri', 'nama pasangan', 'pasangan', 'istri', 'suami'].includes(n)) return 'nama_pasangan';
    if (['anak 1', 'anak1'].includes(n)) return 'anak_1';
    if (['anak 2', 'anak2'].includes(n)) return 'anak_2';
    if (['anak 3', 'anak3'].includes(n)) return 'anak_3';
    if (['anak 4', 'anak4'].includes(n)) return 'anak_4';
    if (['anak 5', 'anak5'].includes(n)) return 'anak_5';
    if (['jenis kelamin', 'kelamin', 'gender', 'jk'].includes(n)) return 'jenis_kelamin';
    if (['status pajak', 'ptkp'].includes(n)) return 'status_pajak';
    if (['kontak emergency', 'no emergency', 'no kontak emergency', 'kontak darurat'].includes(n)) return 'kontak_emergency';
    if (['nama kontak emergency', 'nama emergency', 'nama kontak darurat'].includes(n)) return 'nama_kontak_emergency';
    if (['hubungan dgn karyawan', 'hubungan dengan karyawan', 'hubungan emergency', 'hubungan'].includes(n)) return 'hubungan_emergency';
    if (['no bpjs tk', 'nomor bpjs tk', 'bpjs tk'].includes(n)) return 'no_bpjs_tk';
    if (['no bpjs kes', 'nomor bpjs kes', 'no bpjs kesehatan', 'bpjs kes', 'bpjs kesehatan'].includes(n)) return 'no_bpjs_kes';
    if (['kode bpjs tk', 'kode bpjs'].includes(n)) return 'kode_bpjs_tk';
    return null;
}

function parseCsvLines(text) {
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

async function onImportFileChange(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    importFileName.value = file.name;
    importError.value = '';
    importResult.value = null;
    importRows.value = [];
    importParsing.value = true;

    try {
        let matrix = [];
        if (file.name.toLowerCase().endsWith('.csv')) {
            const text = await file.text();
            matrix = parseCsvLines(text);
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

        const headers = matrix[0].map((h) => mapHeaderKey(cellToText(h)));
        if (!headers.includes('nik') || !headers.includes('nama') || !headers.includes('pin')) {
            throw new Error('Header wajib tidak lengkap. Pastikan baris pertama memiliki kolom: PIN, NIK, Nama Karyawan, dan Jabatan (gunakan Template Excel agar format pasti sesuai).');
        }

        const parsed = [];
        const seenPin = new Set();
        const seenNik = new Set();

        for (let i = 1; i < matrix.length; i++) {
            const rawRow = matrix[i];
            const obj = {
                row_number: i + 1,
                pin: '',
                nik: '',
                nama: '',
                jabatan: '',
                tgl_hired: '',
                nama_bank: '',
                no_rekening: '',
                nama_pemilik_rekening: '',
                gaji_pokok: null,
                pph: null,
                tempat_lahir: '',
                tgl_lahir: '',
                alamat: '',
                no_hp: '',
                agama: '',
                pendidikan_terakhir: '',
                status_pernikahan: '',
                nama_pasangan: '',
                anak_1: '',
                anak_2: '',
                anak_3: '',
                anak_4: '',
                anak_5: '',
                jenis_kelamin: '',
                status_pajak: '',
                kontak_emergency: '',
                nama_kontak_emergency: '',
                hubungan_emergency: '',
                no_bpjs_tk: '',
                no_bpjs_kes: '',
                kode_bpjs_tk: '',
                _issue: '',
            };
            headers.forEach((key, colIdx) => {
                if (!key) return;
                const val = rawRow[colIdx];
                if (key === 'tgl_hired' || key === 'tgl_lahir') obj[key] = cellToDateString(val);
                else if (key === 'gaji_pokok' || key === 'pph') obj[key] = cellToNumber(val);
                else obj[key] = cellToText(val);
            });

            if (!obj.pin && !obj.nik && !obj.nama && !obj.jabatan) continue;

            const issues = [];
            if (!obj.pin) issues.push('PIN kosong');
            if (!obj.nik) issues.push('NIK kosong');
            if (!obj.nama) issues.push('Nama kosong');
            if (!obj.jabatan) issues.push('Jabatan kosong');
            if (obj.pin && seenPin.has(obj.pin.toLowerCase())) issues.push('PIN duplikat di file');
            if (obj.nik && seenNik.has(obj.nik.toLowerCase())) issues.push('NIK duplikat di file');
            if (obj.pin) seenPin.add(obj.pin.toLowerCase());
            if (obj.nik) seenNik.add(obj.nik.toLowerCase());

            obj._issue = issues.join(', ');
            parsed.push(obj);
        }

        if (!parsed.length) {
            throw new Error('Tidak ada baris data crew yang ditemukan di dalam file.');
        }

        importRows.value = parsed;
    } catch (err) {
        importError.value = err?.message || 'Gagal membaca file Excel. Pastikan file berformat .xlsx atau .csv yang valid.';
    } finally {
        importParsing.value = false;
    }
}

async function downloadCrewTemplate() {
    const ExcelJS = (await import('exceljs')).default;
    const wb = new ExcelJS.Workbook();
    const ws = wb.addWorksheet('Template Master Crew');

    const columns = [
        { header: 'PIN', key: 'pin', width: 12 },
        { header: 'NIK', key: 'nik', width: 18 },
        { header: 'Nama Karyawan', key: 'nama', width: 26 },
        { header: 'Jabatan', key: 'jabatan', width: 22 },
        { header: 'Tanggal Join', key: 'tgl_hired', width: 15 },
        { header: 'Nama Bank', key: 'nama_bank', width: 16 },
        { header: 'Nomor Rekening', key: 'no_rekening', width: 22 },
        { header: 'Nama Pemilik Rekening', key: 'nama_pemilik_rekening', width: 26 },
    ];
    if (canViewSensitive.value) {
        columns.push(
            { header: 'Gaji Pokok', key: 'gaji_pokok', width: 16 },
            { header: 'PPh', key: 'pph', width: 14 }
        );
    }
    columns.push(
        { header: 'Tempat Lahir', key: 'tempat_lahir', width: 16 },
        { header: 'Tgl Lahir', key: 'tgl_lahir', width: 14 },
        { header: 'Alamat', key: 'alamat', width: 32 },
        { header: 'No HP', key: 'no_hp', width: 16 },
        { header: 'Agama', key: 'agama', width: 12 },
        { header: 'Pendidikan Terakhir', key: 'pendidikan_terakhir', width: 18 },
        { header: 'Status', key: 'status_pernikahan', width: 15 },
        { header: 'Istri/Suami', key: 'nama_pasangan', width: 22 },
        { header: 'Anak 1', key: 'anak_1', width: 20 },
        { header: 'Anak 2', key: 'anak_2', width: 20 },
        { header: 'Anak 3', key: 'anak_3', width: 20 },
        { header: 'Anak 4', key: 'anak_4', width: 20 },
        { header: 'Anak 5', key: 'anak_5', width: 20 },
        { header: 'Jenis Kelamin', key: 'jenis_kelamin', width: 14 },
        { header: 'Status Pajak', key: 'status_pajak', width: 14 },
        { header: 'Kontak Emergency', key: 'kontak_emergency', width: 18 },
        { header: 'Nama Kontak Emergency', key: 'nama_kontak_emergency', width: 22 },
        { header: 'Hubungan dgn Karyawan', key: 'hubungan_emergency', width: 20 },
        { header: 'No BPJS TK', key: 'no_bpjs_tk', width: 18 },
        { header: 'No BPJS Kes', key: 'no_bpjs_kes', width: 18 },
        { header: 'Kode BPJS TK', key: 'kode_bpjs_tk', width: 16 }
    );
    ws.columns = columns;

    const headerRow = ws.getRow(1);
    headerRow.font = { bold: true, color: { argb: 'FFFFFFFF' } };
    headerRow.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
    headerRow.alignment = { vertical: 'middle', horizontal: 'center' };
    headerRow.height = 24;

    ws.addRow({
        pin: '1001',
        nik: 'RMS-001',
        nama: 'Budi Santoso',
        jabatan: 'Nakhoda',
        tgl_hired: '2026-01-15',
        nama_bank: 'BCA',
        no_rekening: '1234567890',
        nama_pemilik_rekening: 'Budi Santoso',
        ...(canViewSensitive.value ? { gaji_pokok: 8500000, pph: 150000 } : {}),
    });
    ws.addRow({
        pin: '1002',
        nik: 'RMS-002',
        nama: 'Ahmad Fauzi',
        jabatan: 'Operator Crane',
        tgl_hired: '2026-02-01',
        nama_bank: 'Mandiri',
        no_rekening: '9876543210',
        nama_pemilik_rekening: 'Ahmad Fauzi',
        ...(canViewSensitive.value ? { gaji_pokok: 6500000, pph: 75000 } : {}),
    });

    // Format text columns so Excel doesn't turn long account numbers / PIN into scientific notation
    ['pin', 'nik', 'no_rekening', 'tgl_hired', 'tgl_lahir', 'no_hp', 'kontak_emergency', 'no_bpjs_tk', 'no_bpjs_kes', 'kode_bpjs_tk'].forEach((k) => {
        ws.getColumn(k).numFmt = '@';
    });

    const buf = await wb.xlsx.writeBuffer();
    const blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'Template_Import_Master_Crew.xlsx';
    a.click();
    URL.revokeObjectURL(url);
}

async function submitCrewImport() {
    if (!importRows.value.length || importSubmitting.value) return;
    importSubmitting.value = true;
    importError.value = '';
    importResult.value = null;
    try {
        const res = await apiRequest('/api/crews/import', {
            method: 'POST',
            body: JSON.stringify({
                update_existing: importUpdateExisting.value,
                rows: importRows.value.map(({ _issue, ...clean }) => clean),
            }),
        });
        importResult.value = res;
        notice.value = res.message;
        await load();
        if (!res.errors?.length) {
            importRows.value = [];
            importFileName.value = '';
            if (importFileInput.value) importFileInput.value.value = '';
        }
    } catch (err) {
        importError.value = err?.message || 'Gagal mengimpor data crew.';
    } finally {
        importSubmitting.value = false;
    }
}
const masters = reactive({ jabatan: [], armada: [], jenis_aset: [], proyek_status: [], lokasi: [] });

const canEditOrDelete = computed(() => authStore.can(pageKey.value, 'edit') || authStore.can(pageKey.value, 'delete'));
const lokasiOptions = computed(() => masters.lokasi.map((l) => ({ value: l.nama, label: l.nama, badge: l.kode })));
const jabatanOptions = computed(() => masters.jabatan.map((j) => ({ value: j.id, label: j.nama })));
const armadaFilterOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...masters.armada.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

const crewFilter = reactive({
    search: '',
    jabatan_id: 0,
    armada_id: 0,
    status: 'all',
});

const hasCrewFilter = computed(() =>
    Boolean(crewFilter.search.trim() || crewFilter.jabatan_id || crewFilter.armada_id || crewFilter.status !== 'all')
);

const filteredCrews = computed(() => {
    const q = crewFilter.search.trim().toLowerCase();
    return crews.value.filter((c) => {
        if (
            q &&
            !(c.nama || '').toLowerCase().includes(q) &&
            !(c.nik || '').toLowerCase().includes(q) &&
            !(c.pin || '').toLowerCase().includes(q) &&
            !(c.jabatan || '').toLowerCase().includes(q) &&
            !(c.nama_bank || '').toLowerCase().includes(q)
        ) {
            return false;
        }
        if (crewFilter.jabatan_id && c.jabatan_id !== crewFilter.jabatan_id) return false;
        if (crewFilter.armada_id === -1 && c.armada_id) return false;
        if (crewFilter.armada_id > 0 && c.armada_id !== crewFilter.armada_id) return false;
        if (crewFilter.status === 'active' && !c.is_active) return false;
        if (crewFilter.status === 'inactive' && c.is_active) return false;
        return true;
    });
});

function resetCrewFilter() {
    Object.assign(crewFilter, { search: '', jabatan_id: 0, armada_id: 0, status: 'all' });
}

const crewPage = ref(1);
const crewPerPage = 10;
const paginatedCrews = computed(() => {
    const start = (crewPage.value - 1) * crewPerPage;
    return filteredCrews.value.slice(start, start + crewPerPage);
});

watch(
    () => [crewFilter.search, crewFilter.jabatan_id, crewFilter.armada_id, crewFilter.status],
    () => {
        crewPage.value = 1;
    }
);

watch(
    () => filteredCrews.value.length,
    (len) => {
        const maxPage = Math.max(1, Math.ceil(len / crewPerPage));
        if (crewPage.value > maxPage) crewPage.value = maxPage;
    }
);

watch(
    () => props.section,
    () => {
        notice.value = '';
        errorMsg.value = '';
    }
);

const todayStr = () => new Date().toISOString().slice(0, 10);
const currentMonthStr = () => new Date().toISOString().slice(0, 7);

// Detail Cuti modal state
const leaveModalOpen = ref(false);
const leaveCrewId = ref(null);
const leaveMonth = ref(currentMonthStr());
const leaveLoading = ref(false);
const leaveError = ref('');
const leaveDetail = ref(null);

async function openLeaveDetail(crew) {
    leaveCrewId.value = crew.id;
    leaveMonth.value = currentMonthStr();
    leaveModalOpen.value = true;
    await fetchLeaveDetail();
}

async function fetchLeaveDetail() {
    if (!leaveCrewId.value) return;
    leaveLoading.value = true;
    leaveError.value = '';
    try {
        const q = leaveMonth.value ? `?month=${encodeURIComponent(leaveMonth.value)}` : '';
        leaveDetail.value = await apiRequest(`/api/crews/${leaveCrewId.value}/leave-detail${q}`);
    } catch (e) {
        leaveError.value = e.message || 'Gagal memuat detail cuti.';
    } finally {
        leaveLoading.value = false;
    }
}

function closeLeaveDetail() {
    leaveModalOpen.value = false;
    leaveDetail.value = null;
    leaveError.value = '';
}

// Aturan Cuti modal state (Extra Cuti per Jabatan + Jatah Cuti 6/12 per Crew)
const jabatanRulesModalOpen = ref(false);
const cutiRuleTab = ref('extra');
const jabatanRulesSaving = ref(false);
const jabatanRulesError = ref('');
const jabatanRulesForm = ref([]);
const jabatanRuleSearch = ref('');
const crewLeaveQuotasForm = ref([]);
const crewQuotaSearch = ref('');
const crewQuotaArmadaId = ref(0);

const cutiRuleArmadaOptions = computed(() => [
    { value: -1, label: 'HO (Head Office)', badge: 'HO' },
    ...(masters.armada || [])
        .filter((a) => a.jenis_aset?.kategori === 'kapal')
        .map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' })),
]);

const filteredJabatanRules = computed(() => {
    const q = jabatanRuleSearch.value.trim().toLowerCase();
    if (!q) return jabatanRulesForm.value;
    return jabatanRulesForm.value.filter((r) => String(r.nama || '').toLowerCase().includes(q));
});

const filteredCrewLeaveQuotas = computed(() => {
    const q = crewQuotaSearch.value.trim().toLowerCase();
    const armId = Number(crewQuotaArmadaId.value || 0);
    return crewLeaveQuotasForm.value.filter((c) => {
        if (armId === -1 && c.armada_id) return false;
        if (armId > 0 && Number(c.armada_id) !== armId) return false;
        if (!q) return true;
        return (
            String(c.pin || '').toLowerCase().includes(q) ||
            String(c.nama || '').toLowerCase().includes(q) ||
            String(c.jabatan || '').toLowerCase().includes(q)
        );
    });
});

function openJabatanRulesModal() {
    jabatanRulesError.value = '';
    cutiRuleTab.value = 'extra';
    jabatanRuleSearch.value = '';
    crewQuotaSearch.value = '';
    crewQuotaArmadaId.value = 0;
    jabatanRulesForm.value = (masters.jabatan || []).map((j) => {
        const kat = (j.kategori_cuti || 'A').toUpperCase() === 'B' ? 'B' : 'A';
        return {
            id: j.id,
            nama: j.nama,
            kategori_cuti: kat,
            extra_cuti_hari: kat === 'B' ? 2 : 1,
        };
    });
    crewLeaveQuotasForm.value = (crews.value || [])
        .filter((c) => c.is_active)
        .map((c) => ({
            id: c.id,
            pin: c.pin,
            nama: c.nama,
            jabatan: c.jabatan,
            armada_id: c.armada_id || null,
            armada_kode: c.armada_kode || null,
            tgl_hired: c.tgl_hired,
            jatah_cuti_tipe: Number(c.jatah_cuti_tipe) === 12 ? 12 : 6,
        }));
    jabatanRulesModalOpen.value = true;
}

function setJabatanKategori(rule, kat) {
    rule.kategori_cuti = kat;
    rule.extra_cuti_hari = kat === 'B' ? 2 : 1;
}

async function saveJabatanRules() {
    jabatanRulesError.value = '';
    jabatanRulesSaving.value = true;
    try {
        const res = await apiRequest('/api/jabatan/leave-rules', {
            method: 'PUT',
            body: JSON.stringify({
                rules: jabatanRulesForm.value.map((r) => ({
                    id: r.id,
                    kategori_cuti: r.kategori_cuti,
                })),
            }),
        });
        masters.jabatan = res.jabatan || masters.jabatan;
        notice.value = res.message;
        jabatanRulesModalOpen.value = false;
        await load();
    } catch (e) {
        jabatanRulesError.value = e.message || 'Gagal menyimpan aturan extra cuti.';
    } finally {
        jabatanRulesSaving.value = false;
    }
}

async function saveCrewLeaveQuotas() {
    jabatanRulesError.value = '';
    jabatanRulesSaving.value = true;
    try {
        const res = await apiRequest('/api/crews/leave-quotas', {
            method: 'PUT',
            body: JSON.stringify({
                items: crewLeaveQuotasForm.value.map((c) => ({
                    id: c.id,
                    jatah_cuti_tipe: Number(c.jatah_cuti_tipe) === 12 ? 12 : 6,
                })),
            }),
        });
        notice.value = res.message;
        jabatanRulesModalOpen.value = false;
        await load();
    } catch (e) {
        jabatanRulesError.value = e.message || 'Gagal menyimpan aturan jatah cuti crew.';
    } finally {
        jabatanRulesSaving.value = false;
    }
}

// State History Crew Modal
const crewHistoryOpen = ref(false);
const crewHistoryLoading = ref(false);
const crewHistoryError = ref('');
const crewHistoryData = ref(null);
const crewHistoryTab = ref('gaji');

async function openCrewHistory(crew) {
    crewHistoryOpen.value = true;
    crewHistoryLoading.value = true;
    crewHistoryError.value = '';
    crewHistoryData.value = null;
    crewHistoryTab.value = 'gaji';
    try {
        crewHistoryData.value = await apiRequest(`/api/crews/${crew.id}/history`);
    } catch (e) {
        crewHistoryError.value = e.message || 'Gagal memuat history crew.';
    } finally {
        crewHistoryLoading.value = false;
    }
}

// State History Tagihan (Kasbon & Klaim) Modal
const tagihanModalOpen = ref(false);
const tagihanLoading = ref(false);
const tagihanError = ref('');
const tagihanData = ref(null);
const tagihanTab = ref('all');

function formatTanggalId(dateStr) {
    if (!dateStr) return '-';
    const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return String(dateStr);
    return `${m[3]}-${m[2]}-${m[1]}`;
}

const filteredTagihanRows = computed(() => {
    if (!tagihanData.value) return [];
    const kasbon = tagihanData.value.kasbon || [];
    const claim = tagihanData.value.claim || [];
    if (tagihanTab.value === 'kasbon') return kasbon;
    if (tagihanTab.value === 'klaim') return claim;
    return [...kasbon, ...claim].sort((a, b) => String(b.tanggal || '').localeCompare(String(a.tanggal || '')));
});

async function openTagihanHistory(crew) {
    tagihanModalOpen.value = true;
    tagihanLoading.value = true;
    tagihanError.value = '';
    tagihanData.value = null;
    tagihanTab.value = 'all';
    try {
        tagihanData.value = await apiRequest(`/api/crews/${crew.id}/tagihan-history`);
    } catch (e) {
        tagihanError.value = e?.message || 'Gagal memuat history tagihan crew.';
    } finally {
        tagihanLoading.value = false;
    }
}

function closeTagihanHistory() {
    tagihanModalOpen.value = false;
    tagihanData.value = null;
    tagihanError.value = '';
}

async function exportMasterCrewExcel() {
    if (!filteredCrews.value.length) return;
    const { exportMasterCrewXlsx } = await import('@/utils/payrollExcel');
    await exportMasterCrewXlsx(
        filteredCrews.value,
        `master-crew-${todayStr()}.xlsx`,
        canViewSensitive.value
    );
}

// Crew state
const editingCrewId = ref(null);
const showBiodataFields = ref(false);
const defaultCrewForm = () => ({
    pin: '',
    nik: '',
    nama: '',
    jabatan_id: '',
    nama_bank: '',
    no_rekening: '',
    nama_pemilik_rekening: '',
    tgl_hired: todayStr(),
    gaji_pokok: 0,
    pph: 0,
    tempat_lahir: '',
    tgl_lahir: '',
    alamat: '',
    no_hp: '',
    agama: '',
    pendidikan_terakhir: '',
    status_pernikahan: '',
    nama_pasangan: '',
    anak_1: '',
    anak_2: '',
    anak_3: '',
    anak_4: '',
    anak_5: '',
    jenis_kelamin: '',
    status_pajak: '',
    kontak_emergency: '',
    nama_kontak_emergency: '',
    hubungan_emergency: '',
    no_bpjs_tk: '',
    no_bpjs_kes: '',
    kode_bpjs_tk: '',
});
const crewForm = reactive(defaultCrewForm());

// Armada state
const editingArmadaId = ref(null);
const armadaForm = reactive({
    kode: '',
    nama: '',
    jenis_aset_id: '',
    merk: '',
    tipe_unit: '',
    serial_number: '',
    no_lambung_sejenis: '',
    perlu_asuransi: true,
});
const isSelectedJenisCrane = computed(() => {
    const j = masters.jenis_aset.find((item) => String(item.id) === String(armadaForm.jenis_aset_id));
    return j ? (j.kode || '').toUpperCase() === 'CRN' || (j.kategori || '').toLowerCase() === 'crane' : false;
});
const armadaFilter = reactive({ search: '', jenis_aset_id: 0 });
const armadaPage = ref(1);
const armadaPerPage = 10;

const filteredArmada = computed(() => {
    const q = armadaFilter.search.trim().toLowerCase();
    return masters.armada.filter((a) => {
        if (armadaFilter.jenis_aset_id && a.jenis_aset_id !== armadaFilter.jenis_aset_id) return false;
        if (q) {
            const hay = [a.kode, a.nama, a.lokasi, a.merk, a.tipe_unit, a.serial_number, a.no_lambung_sejenis]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

const armadaTotalPages = computed(() => Math.max(1, Math.ceil(filteredArmada.value.length / armadaPerPage)));

const paginatedArmada = computed(() => {
    const safePage = Math.min(armadaPage.value, armadaTotalPages.value);
    const start = (safePage - 1) * armadaPerPage;
    return filteredArmada.value.slice(start, start + armadaPerPage);
});

watch(
    () => [armadaFilter.search, armadaFilter.jenis_aset_id],
    () => {
        armadaPage.value = 1;
    }
);

// Proyek / Lokasi state
const editingProyekId = ref(null);
const proyekForm = reactive({ kode: '', nama: '', tunjangan_proyek: 0, uang_makan_darat: 0, uang_makan_laut: 0, keterangan: '' });

function switchTab(k) {
    tab.value = k;
    notice.value = '';
    errorMsg.value = '';
}

async function load({ silent = false } = {}) {
    const res = await apiRequest('/api/crews', { silent });
    crews.value = res.crews;
    canViewSensitive.value = res.can_view_sensitive;
    canApproveCrew.value = Boolean(res.can_approve_crew);
    Object.assign(masters, res.masters);
}

// --- CREW CRUD ---
const crewFormRef = ref(null);
const armadaFormRef = ref(null);
const proyekFormRef = ref(null);

function scrollToForm(elRef) {
    nextTick(() => {
        if (elRef?.value) {
            elRef.value.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });
}

function editCrew(c) {
    editingCrewId.value = c.id;
    Object.assign(crewForm, {
        pin: c.pin || '',
        nik: c.nik || '',
        nama: c.nama || '',
        jabatan_id: c.jabatan_id || '',
        nama_bank: c.nama_bank || '',
        no_rekening: c.no_rekening || '',
        nama_pemilik_rekening: c.nama_pemilik_rekening || '',
        tgl_hired: c.tgl_hired || '',
        gaji_pokok: Number(c.gaji_pokok || 0),
        pph: Number(c.pph || 0),
        tempat_lahir: c.tempat_lahir || '',
        tgl_lahir: c.tgl_lahir || '',
        alamat: c.alamat || '',
        no_hp: c.no_hp || '',
        agama: c.agama || '',
        pendidikan_terakhir: c.pendidikan_terakhir || '',
        status_pernikahan: c.status_pernikahan || '',
        nama_pasangan: c.nama_pasangan || '',
        anak_1: c.anak_1 || '',
        anak_2: c.anak_2 || '',
        anak_3: c.anak_3 || '',
        anak_4: c.anak_4 || '',
        anak_5: c.anak_5 || '',
        jenis_kelamin: c.jenis_kelamin || '',
        status_pajak: c.status_pajak || '',
        kontak_emergency: c.kontak_emergency || '',
        nama_kontak_emergency: c.nama_kontak_emergency || '',
        hubungan_emergency: c.hubungan_emergency || '',
        no_bpjs_tk: c.no_bpjs_tk || '',
        no_bpjs_kes: c.no_bpjs_kes || '',
        kode_bpjs_tk: c.kode_bpjs_tk || '',
    });
    showBiodataFields.value = true;
    scrollToForm(crewFormRef);
}
function resetCrewForm() {
    editingCrewId.value = null;
    Object.assign(crewForm, defaultCrewForm());
    showBiodataFields.value = false;
}
async function createJabatanInline(nama) {
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest('/api/jabatan', {
            method: 'POST',
            body: JSON.stringify({ nama }),
        });
        if (Array.isArray(res.list)) {
            masters.jabatan = res.list;
        }
        if (res.jabatan?.id) {
            crewForm.jabatan_id = res.jabatan.id;
        }
        notice.value = res.message || `Jabatan "${nama}" berhasil ditambahkan.`;
    } catch (e) {
        errorMsg.value = e.message || 'Gagal menambahkan jabatan baru.';
    }
}

async function saveCrew() {
    notice.value = '';
    errorMsg.value = '';
    if (!crewForm.jabatan_id) {
        errorMsg.value = 'Silakan pilih atau tambahkan Jabatan terlebih dahulu.';
        return;
    }
    try {
        const url = editingCrewId.value ? `/api/crews/${editingCrewId.value}` : '/api/crews';
        const method = editingCrewId.value ? 'PUT' : 'POST';
        const payload = { ...crewForm };
        if (!canViewSensitive.value) {
            delete payload.gaji_pokok;
            delete payload.pph;
        }
        const res = await apiRequest(url, { method, body: JSON.stringify(payload) });
        notice.value = res.message;
        resetCrewForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}
async function toggleCrewActive(c) {
    const actionLabel = c.is_active ? `Nonaktifkan "${c.nama}" (Not Recruited)` : `Aktifkan kembali "${c.nama}"`;
    if (!window.confirm(`${actionLabel}?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/crews/${c.id}/toggle-active`, { method: 'PATCH' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

const resignModalCrew = ref(null);
const resignSaving = ref(false);
const resignForm = reactive({ tgl_resign: todayStr(), catatan_resign: '' });

function openResignModal(c) {
    resignModalCrew.value = c;
    resignForm.tgl_resign = todayStr();
    resignForm.catatan_resign = '';
}

async function submitResignCrew() {
    if (!resignModalCrew.value) return;
    notice.value = '';
    errorMsg.value = '';
    resignSaving.value = true;
    try {
        const res = await apiRequest(`/api/crews/${resignModalCrew.value.id}/resign`, {
            method: 'POST',
            body: JSON.stringify(resignForm),
        });
        notice.value = res.message;
        resignModalCrew.value = null;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal memproses resign crew.';
    } finally {
        resignSaving.value = false;
    }
}

async function deleteCrew(c) {
    if (!window.confirm(`Hapus crew "${c.nama}"?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/crews/${c.id}`, { method: 'DELETE' });
        notice.value = res.message;
        if (editingCrewId.value === c.id) resetCrewForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

// --- ARMADA CRUD ---
function editArmada(a) {
    editingArmadaId.value = a.id;
    Object.assign(armadaForm, {
        kode: a.kode,
        nama: a.nama,
        jenis_aset_id: a.jenis_aset_id,
        merk: a.merk || '',
        tipe_unit: a.tipe_unit || '',
        serial_number: a.serial_number || '',
        no_lambung_sejenis: a.no_lambung_sejenis || '',
        perlu_asuransi: a.perlu_asuransi !== false,
    });
    scrollToForm(armadaFormRef);
}
function resetArmadaForm() {
    editingArmadaId.value = null;
    Object.assign(armadaForm, {
        kode: '',
        nama: '',
        jenis_aset_id: '',
        merk: '',
        tipe_unit: '',
        serial_number: '',
        no_lambung_sejenis: '',
        perlu_asuransi: true,
    });
}
async function saveArmada() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingArmadaId.value ? `/api/armada/${editingArmadaId.value}` : '/api/armada';
        const method = editingArmadaId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(armadaForm) });
        notice.value = res.message;
        resetArmadaForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}
async function deleteArmada(a) {
    if (!window.confirm(`Hapus armada "${a.kode} — ${a.nama}"?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/armada/${a.id}`, { method: 'DELETE' });
        notice.value = res.message;
        if (editingArmadaId.value === a.id) resetArmadaForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

// --- PROYEK / LOKASI CRUD ---
function editProyek(p) {
    editingProyekId.value = p.id;
    Object.assign(proyekForm, {
        kode: p.kode || '',
        nama: p.nama,
        tunjangan_proyek: Number(p.tunjangan_proyek),
        uang_makan_darat: Number(p.uang_makan_darat || 0),
        uang_makan_laut: Number(p.uang_makan_laut || 0),
        keterangan: p.keterangan || '',
    });
    scrollToForm(proyekFormRef);
}
function resetProyekForm() {
    editingProyekId.value = null;
    Object.assign(proyekForm, { kode: '', nama: '', tunjangan_proyek: 0, uang_makan_darat: 0, uang_makan_laut: 0, keterangan: '' });
}
async function saveProyek() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingProyekId.value ? `/api/proyek-status/${editingProyekId.value}` : '/api/proyek-status';
        const method = editingProyekId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(proyekForm) });
        notice.value = res.message;
        resetProyekForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}
async function deleteProyek(p) {
    if (!window.confirm(`Hapus proyek "${p.nama}"?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/proyek-status/${p.id}`, { method: 'DELETE' });
        notice.value = res.message;
        if (editingProyekId.value === p.id) resetProyekForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

// --- LOKASI CRUD ---
function editLokasi(l) {
    editingLokasiId.value = l.id;
    Object.assign(lokasiForm, { kode: l.kode, nama: l.nama, keterangan: l.keterangan || '' });
    scrollToForm(null);
}
function resetLokasiForm() {
    editingLokasiId.value = null;
    Object.assign(lokasiForm, { kode: '', nama: '', keterangan: '' });
}
async function saveLokasi() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingLokasiId.value ? `/api/lokasi/${editingLokasiId.value}` : '/api/lokasi';
        const method = editingLokasiId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(lokasiForm) });
        notice.value = res.message;
        resetLokasiForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}
async function deleteLokasi(l) {
    if (!window.confirm(`Hapus lokasi "${l.nama} (${l.kode})"?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/lokasi/${l.id}`, { method: 'DELETE' });
        notice.value = res.message;
        if (editingLokasiId.value === l.id) resetLokasiForm();
        await load();
    } catch (e) {
        errorMsg.value = e.message;
    }
}

// --- NAIK GAJI (IZIN ADMIN & INPUT PEGAWAI) ---
const allowRaiseCrew = ref(null);
const allowRaiseNote = ref('');
const salaryRaiseCrew = ref(null);
const salaryRaiseSaving = ref(false);
const salaryRaiseForm = reactive({ gaji_pokok: 0, note: '' });

function openAllowRaiseModal(c) {
    allowRaiseCrew.value = c;
    allowRaiseNote.value = '';
}

async function submitAllowRaiseAdmin() {
    if (!allowRaiseCrew.value) return;
    notice.value = '';
    errorMsg.value = '';
    salaryRaiseSaving.value = true;
    try {
        const res = await apiRequest(`/api/crews/${allowRaiseCrew.value.id}/allow-salary-raise`, {
            method: 'POST',
            body: JSON.stringify({ note: allowRaiseNote.value.trim() }),
        });
        notice.value = res.message;
        allowRaiseCrew.value = null;
        allowRaiseNote.value = '';
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal memberikan izin kenaikan gaji.';
    } finally {
        salaryRaiseSaving.value = false;
    }
}

async function cancelSalaryRaiseAdmin(c) {
    if (!window.confirm(`Batalkan izin kenaikan gaji untuk ${c.nama}?`)) return;
    notice.value = '';
    errorMsg.value = '';
    try {
        const res = await apiRequest(`/api/crews/${c.id}/cancel-salary-raise`, { method: 'POST' });
        notice.value = res.message;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal membatalkan izin kenaikan gaji.';
    }
}

function openSalaryRaiseModal(c) {
    salaryRaiseCrew.value = c;
    salaryRaiseForm.gaji_pokok = Number(c.gaji_pokok || 0);
    salaryRaiseForm.note = '';
}

async function submitSalaryRaisePegawai() {
    if (!salaryRaiseCrew.value) return;
    notice.value = '';
    errorMsg.value = '';
    salaryRaiseSaving.value = true;
    try {
        const res = await apiRequest(`/api/crews/${salaryRaiseCrew.value.id}/submit-salary-raise`, {
            method: 'POST',
            body: JSON.stringify({
                gaji_pokok: Number(salaryRaiseForm.gaji_pokok || 0),
                note: salaryRaiseForm.note.trim(),
            }),
        });
        notice.value = res.message;
        salaryRaiseCrew.value = null;
        await load();
    } catch (e) {
        errorMsg.value = e.message || 'Gagal mengajukan kenaikan gaji.';
    } finally {
        salaryRaiseSaving.value = false;
    }
}

onMounted(load);
useAutoRefresh(load, {
    pauseWhen: () =>
        Boolean(
            editingCrewId.value ||
                editingArmadaId.value ||
                editingProyekId.value ||
                editingLokasiId.value ||
                importModalOpen.value ||
                leaveModalOpen.value ||
                jabatanRulesModalOpen.value ||
                resignModalCrew.value ||
                allowRaiseCrew.value ||
                salaryRaiseCrew.value
        ),
});
</script>
