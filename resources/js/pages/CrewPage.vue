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
                v-if="authStore.can(pageKey, editingCrewId ? 'edit' : 'create')"
                @submit.prevent="saveCrew"
                class="bg-white border rounded-xl p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end"
                :class="editingCrewId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">NIK</label>
                    <input v-model="crewForm.nik" required placeholder="Nomor Induk Karyawan" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Karyawan</label>
                    <input v-model="crewForm.nama" required placeholder="Nama Karyawan" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan</label>
                    <select v-model="crewForm.jabatan_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        <option value="">-- Pilih Jabatan --</option>
                        <option v-for="j in masters.jabatan" :key="j.id" :value="j.id">{{ j.nama }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Bank</label>
                    <input v-model="crewForm.nama_bank" required placeholder="mis. BCA, Mandiri, BRI" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nomor Rekening</label>
                    <input v-model="crewForm.no_rekening" required placeholder="Nomor Rekening" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Join</label>
                    <input v-model="crewForm.tgl_hired" type="date" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Pemilik Rekening</label>
                    <input v-model="crewForm.nama_pemilik_rekening" required placeholder="Nama sesuai buku rekening" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold cursor-pointer h-[38px]">
                        {{ editingCrewId ? 'Simpan Perubahan' : '+ Tambah Crew' }}
                    </button>
                    <button
                        v-if="editingCrewId"
                        type="button"
                        @click="resetCrewForm"
                        class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer h-[38px]"
                    >
                        Batal
                    </button>
                </div>
            </form>

            <!-- Filter Master Crew -->
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[180px]">
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari NIK / Nama Karyawan</label>
                    <input
                        v-model="crewFilter.search"
                        type="text"
                        placeholder="Ketik NIK atau nama..."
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
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Armada</label>
                    <SearchableSelect
                        v-model="crewFilter.armada_id"
                        :options="armadaFilterOptions"
                        placeholder="Semua Armada"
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
                <div class="flex items-center gap-2 ml-auto">
                    <span class="text-xs text-slate-500 tabular-nums">{{ filteredCrews.length }} / {{ crews.length }} crew</span>
                    <button
                        v-if="hasCrewFilter"
                        type="button"
                        @click="resetCrewFilter"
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
                                <th class="px-4 py-2.5">NIK</th>
                                <th class="px-4 py-2.5">Nama Karyawan</th>
                                <th class="px-4 py-2.5">Jabatan</th>
                                <th class="px-4 py-2.5">Nama Bank</th>
                                <th class="px-4 py-2.5">Nomor Rekening</th>
                                <th class="px-4 py-2.5">Nama Pemilik Rekening</th>
                                <th class="px-4 py-2.5">Tgl Join &amp; Jatah Cuti (6 Bln)</th>
                                <th class="px-4 py-2.5 text-center">Status</th>
                                <th v-if="canEditOrDelete" class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="c in filteredCrews" :key="c.id" class="hover:bg-slate-50" :class="!c.is_active ? 'opacity-60 bg-slate-50/60' : ''">
                                <td class="px-4 py-2.5 font-mono text-xs font-semibold text-slate-700 whitespace-nowrap">{{ c.nik || '-' }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">{{ c.nama }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ c.jabatan }}</td>
                                <td class="px-4 py-2.5 text-xs font-semibold text-slate-700">{{ c.nama_bank || '-' }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-700 whitespace-nowrap">{{ c.no_rekening || '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700 whitespace-nowrap">{{ c.nama_pemilik_rekening || '-' }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="text-xs font-medium text-slate-700 tabular-nums">{{ c.tgl_hired || '-' }}</div>
                                    <div v-if="c.cuti_quota" class="flex items-center gap-1.5 mt-0.5">
                                        <span
                                            class="px-1.5 py-0.5 rounded text-[10px] font-semibold tabular-nums"
                                            :class="c.cuti_quota.sisa > 0 ? 'bg-sky-50 text-sky-700' : 'bg-rose-50 text-rose-700'"
                                        >
                                            Sisa {{ c.cuti_quota.sisa }}/{{ c.cuti_quota.jatah }} hr
                                        </span>
                                        <span class="text-[10px] text-slate-400 tabular-nums" :title="'Siklus 6 bulan aktif'">
                                            ({{ c.cuti_quota.cycle_start }} s/d {{ c.cuti_quota.cycle_end }})
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="c.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                                    >
                                        {{ c.is_active ? 'Aktif' : 'Not Recruited' }}
                                    </span>
                                </td>
                                <td v-if="canEditOrDelete" class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="authStore.can(pageKey, 'edit')"
                                            @click="toggleCrewActive(c)"
                                            :title="c.is_active ? 'Nonaktifkan (Not Recruited)' : 'Aktifkan kembali'"
                                            :aria-label="c.is_active ? 'Nonaktifkan crew' : 'Aktifkan crew'"
                                            class="p-1.5 rounded-lg transition-colors cursor-pointer"
                                            :class="c.is_active ? 'text-amber-600 hover:bg-amber-50' : 'text-emerald-600 hover:bg-emerald-50'"
                                        >
                                            <UserX v-if="c.is_active" class="w-4 h-4" />
                                            <UserCheck v-else class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can(pageKey, 'edit')"
                                            @click="editCrew(c)"
                                            title="Edit"
                                            aria-label="Edit crew"
                                            class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                                        >
                                            <Pencil class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-if="authStore.can(pageKey, 'delete')"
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
                                <td colspan="8" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Tidak ada data crew yang cocok dengan filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB MASTER ARMADA -->
        <div v-if="section === 'armada'" class="space-y-4">
            <form
                v-if="authStore.can(pageKey, editingArmadaId ? 'edit' : 'create')"
                @submit.prevent="saveArmada"
                class="bg-white border rounded-xl p-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end"
                :class="editingArmadaId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Kode Armada</label>
                    <input v-model="armadaForm.kode" required placeholder="Kode Armada" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Armada</label>
                    <input v-model="armadaForm.nama" required placeholder="Nama Armada" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Aset</label>
                    <select v-model="armadaForm.jenis_aset_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        <option value="">-- Jenis Aset --</option>
                        <option v-for="j in masters.jenis_aset" :key="j.id" :value="j.id">{{ j.kode }} — {{ j.nama }}</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold cursor-pointer h-[38px]">
                        {{ editingArmadaId ? 'Simpan Perubahan' : '+ Tambah Armada' }}
                    </button>
                    <button
                        v-if="editingArmadaId"
                        type="button"
                        @click="resetArmadaForm"
                        class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer h-[38px]"
                    >
                        Batal
                    </button>
                </div>

                <!-- Atribut Khusus Crane (hanya tampil jika Jenis Aset = Crane) -->
                <template v-if="isSelectedJenisCrane">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Merk Crane</label>
                        <input v-model="armadaForm.merk" placeholder="mis. Kato, Kobelco, Tadano" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Tipe / Model</label>
                        <input v-model="armadaForm.tipe_unit" placeholder="mis. KR25HV, RK250" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Serial Number</label>
                        <input v-model="armadaForm.serial_number" placeholder="mis. L1234AJ" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-mono" />
                    </div>
                </template>
            </form>

            <!-- Filter Master Armada -->
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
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
                <div class="flex items-center gap-2 ml-auto">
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
                                        {{ a.lokasi_mulai }} s/d {{ a.lokasi_selesai || 'Sekarang' }}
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

                <!-- Pagination Master Armada (10 unit per halaman) -->
                <div
                    v-if="filteredArmada.length > 0"
                    class="px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600"
                >
                    <div class="tabular-nums">
                        Menampilkan
                        <strong>{{ (armadaPage - 1) * armadaPerPage + 1 }}–{{ Math.min(armadaPage * armadaPerPage, filteredArmada.length) }}</strong>
                        dari <strong>{{ filteredArmada.length }}</strong> armada
                    </div>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            @click="armadaPage = Math.max(1, armadaPage - 1)"
                            :disabled="armadaPage <= 1"
                            class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed font-medium cursor-pointer"
                        >
                            Sebelumnya
                        </button>
                        <button
                            v-for="p in armadaTotalPages"
                            :key="p"
                            type="button"
                            @click="armadaPage = p"
                            class="w-7 h-7 rounded-lg text-xs font-semibold tabular-nums cursor-pointer transition-colors"
                            :class="p === armadaPage ? 'bg-sky-600 text-white' : 'border border-slate-300 bg-white hover:bg-slate-100 text-slate-700'"
                        >
                            {{ p }}
                        </button>
                        <button
                            type="button"
                            @click="armadaPage = Math.min(armadaTotalPages, armadaPage + 1)"
                            :disabled="armadaPage >= armadaTotalPages"
                            class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed font-medium cursor-pointer"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB MASTER PROYEK / LOKASI -->
        <div v-if="section === 'proyek'" class="space-y-4">
            <form
                v-if="authStore.can(pageKey, editingProyekId ? 'edit' : 'create')"
                @submit.prevent="saveProyek"
                class="bg-white border rounded-xl p-4 grid sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end"
                :class="editingProyekId ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200'"
            >
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Kode Matriks</label>
                    <input v-model="proyekForm.kode" required maxlength="10" placeholder="D / P / S" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm uppercase" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Proyek / Lokasi</label>
                    <input v-model="proyekForm.nama" required placeholder="mis. Dumai, Padang" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tunjangan Proyek / Bulan (Rp)</label>
                    <input v-model.number="proyekForm.tunjangan_proyek" type="number" min="0" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Uang Makan Darat (Rp)</label>
                    <input v-model.number="proyekForm.uang_makan_darat" type="number" min="0" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Uang Makan Laut (Rp)</label>
                    <input v-model.number="proyekForm.uang_makan_laut" type="number" min="0" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Keterangan (opsional)</label>
                    <input v-model="proyekForm.keterangan" placeholder="Area operasional..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold cursor-pointer h-[38px]">
                        {{ editingProyekId ? 'Simpan' : '+ Tambah' }}
                    </button>
                    <button
                        v-if="editingProyekId"
                        type="button"
                        @click="resetProyekForm"
                        class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer h-[38px]"
                    >
                        Batal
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
                                <th class="px-4 py-2.5 text-right">Tunjangan Proyek / Bulan</th>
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
                                <td class="px-4 py-2.5 text-right tabular-nums">
                                    <div>{{ formatRupiah(p.tunjangan_proyek) }}</div>
                                    <div class="text-[10px] text-slate-400">÷ 30 = {{ formatRupiah(Math.round((p.tunjangan_proyek || 0) / 30)) }}/hr</div>
                                </td>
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
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Pencil, Trash2, UserCheck, UserX } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest, formatRupiah } from '@/services/api';
import { authStore } from '@/stores/auth';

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
const masters = reactive({ jabatan: [], armada: [], jenis_aset: [], proyek_status: [], lokasi: [] });

const canEditOrDelete = computed(() => authStore.can(pageKey.value, 'edit') || authStore.can(pageKey.value, 'delete'));
const lokasiOptions = computed(() => masters.lokasi.map((l) => ({ value: l.nama, label: l.nama, badge: l.kode })));
const jabatanOptions = computed(() => masters.jabatan.map((j) => ({ value: j.id, label: j.nama })));
const armadaFilterOptions = computed(() =>
    masters.armada.map((a) => ({ value: a.id, label: `${a.kode} — ${a.nama}`, badge: a.lokasi || '' }))
);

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
            !(c.jabatan || '').toLowerCase().includes(q) &&
            !(c.nama_bank || '').toLowerCase().includes(q)
        ) {
            return false;
        }
        if (crewFilter.jabatan_id && c.jabatan_id !== crewFilter.jabatan_id) return false;
        if (crewFilter.armada_id && c.armada_id !== crewFilter.armada_id) return false;
        if (crewFilter.status === 'active' && !c.is_active) return false;
        if (crewFilter.status === 'inactive' && c.is_active) return false;
        return true;
    });
});

function resetCrewFilter() {
    Object.assign(crewFilter, { search: '', jabatan_id: 0, armada_id: 0, status: 'all' });
}

watch(
    () => props.section,
    () => {
        notice.value = '';
        errorMsg.value = '';
    }
);

const todayStr = () => new Date().toISOString().slice(0, 10);

// Crew state
const editingCrewId = ref(null);
const crewForm = reactive({ nik: '', nama: '', jabatan_id: '', nama_bank: '', no_rekening: '', nama_pemilik_rekening: '', tgl_hired: todayStr() });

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
const proyekForm = reactive({ kode: '', nama: '', tunjangan_proyek: 100000, uang_makan_darat: 0, uang_makan_laut: 0, keterangan: '' });

function switchTab(k) {
    tab.value = k;
    notice.value = '';
    errorMsg.value = '';
}

async function load() {
    const res = await apiRequest('/api/crews');
    crews.value = res.crews;
    canViewSensitive.value = res.can_view_sensitive;
    Object.assign(masters, res.masters);
}

// --- CREW CRUD ---
function editCrew(c) {
    editingCrewId.value = c.id;
    Object.assign(crewForm, {
        nik: c.nik || '',
        nama: c.nama || '',
        jabatan_id: c.jabatan_id || '',
        nama_bank: c.nama_bank || '',
        no_rekening: c.no_rekening || '',
        nama_pemilik_rekening: c.nama_pemilik_rekening || '',
        tgl_hired: c.tgl_hired || '',
    });
}
function resetCrewForm() {
    editingCrewId.value = null;
    Object.assign(crewForm, { nik: '', nama: '', jabatan_id: '', nama_bank: '', no_rekening: '', nama_pemilik_rekening: '', tgl_hired: todayStr() });
}
async function saveCrew() {
    notice.value = '';
    errorMsg.value = '';
    try {
        const url = editingCrewId.value ? `/api/crews/${editingCrewId.value}` : '/api/crews';
        const method = editingCrewId.value ? 'PUT' : 'POST';
        const res = await apiRequest(url, { method, body: JSON.stringify(crewForm) });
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
    });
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
}
function resetProyekForm() {
    editingProyekId.value = null;
    Object.assign(proyekForm, { kode: '', nama: '', tunjangan_proyek: 100000, uang_makan_darat: 0, uang_makan_laut: 0, keterangan: '' });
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

onMounted(load);
</script>
