<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Surat Kontrak Kerja (PKWT)</h2>
                <p class="text-xs text-slate-500">
                    Pilih crew dari Master Crew untuk mengisi otomatis data kontrak PKWT (4 halaman) lalu cetak ke printer atau simpan sebagai PDF.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="selectedCrew"
                    type="button"
                    @click="showPreview = !showPreview"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer"
                >
                    <Eye class="w-3.5 h-3.5" />
                    {{ showPreview ? 'Sembunyikan Preview' : 'Preview 4 Halaman' }}
                </button>
                <button
                    type="button"
                    :disabled="!selectedCrew || printing"
                    @click="printKontrak"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                >
                    <Printer class="w-3.5 h-3.5" />
                    {{ printing ? 'Menyiapkan...' : 'Cetak / Print PDF' }}
                </button>
            </div>
        </div>

        <div v-if="notice" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
            {{ notice }}
        </div>
        <div v-if="errorMsg" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
            {{ errorMsg }}
        </div>

        <!-- Form Pengisian Surat Kontrak -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-5">
            <!-- Pilih Crew & Nomor Surat -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-5">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Pilih Crew (Pihak Kedua) <span class="text-rose-500">*</span></label>
                    <SearchableSelect
                        v-model="selectedCrewId"
                        :options="crewOptions"
                        placeholder="-- Cari PIN / Nama Crew --"
                        :empty-value="0"
                        @change="onSelectCrew"
                    />
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kontrak Ke-</label>
                    <input
                        v-model.number="form.kontrak_ke"
                        type="number"
                        min="1"
                        max="999"
                        class="w-full h-[38px] px-3 rounded-lg border border-slate-300 text-sm font-semibold tabular-nums"
                    />
                </div>
                <div class="lg:col-span-5">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nomor Surat (Otomatis Bulan Romawi &amp; Tahun Print)</label>
                    <div class="h-[38px] px-3 rounded-lg border border-sky-200 bg-sky-50/70 flex items-center justify-between gap-2">
                        <span class="font-mono text-xs sm:text-sm font-bold text-sky-900 truncate">{{ nomorSurat }}</span>
                        <span class="text-[10px] font-semibold text-sky-600 shrink-0">Print: {{ printRomanMonth }}/{{ printYear }}</span>
                    </div>
                </div>
            </div>

            <div v-if="selectedCrew" class="grid grid-cols-1 lg:grid-cols-2 gap-5 pt-2 border-t border-slate-100">
                <!-- Pihak Kedua (Crew) -->
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Data Pihak Kedua (Otomatis dari Master Crew)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Lengkap</label>
                            <input v-model="form.nama_lengkap" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">No. KTP / NIK</label>
                            <input v-model="form.no_ktp" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs font-mono" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Tempat Lahir</label>
                            <input v-model="form.tempat_lahir" placeholder="mis. Surabaya" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Lahir</label>
                            <input v-model="form.tgl_lahir" type="date" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jenis Kelamin</label>
                            <select v-model="form.jenis_kelamin" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs bg-white">
                                <option value="Laki - laki">Laki - laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan (Pasal 1)</label>
                            <input v-model="form.jabatan" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Penempatan (Pasal 1)</label>
                            <input v-model="form.penempatan" placeholder="mis. TK. Kitty" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Upah Pokok / Bulan (Pasal 4)</label>
                            <input v-model.number="form.upah_pokok" type="number" min="0" step="1000" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs text-right font-semibold tabular-nums" />
                        </div>
                    </div>
                </div>

                <!-- Pihak Pertama & Ketentuan Kontrak -->
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Data Pihak Pertama &amp; Ketentuan Kontrak</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Pihak Pertama</label>
                            <input v-model="form.pihak_pertama_nama" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan Pihak Pertama</label>
                            <input v-model="form.pihak_pertama_jabatan" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Tanggal Surat / Tanda Tangan</label>
                            <input v-model="form.tanggal_surat" type="date" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Mulai Kerja (Pasal 1)</label>
                            <input v-model="form.mulai_kerja" type="date" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Jangka Waktu (Pasal 1)</label>
                            <input v-model="form.jangka_waktu" placeholder="mis. 6 Bulan" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Tempat Penerimaan (Pasal 1)</label>
                            <input v-model="form.tempat_penerimaan" placeholder="Surabaya" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Hari &amp; Jam Kerja (Pasal 6)</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <input v-model="form.hari_kerja" placeholder="Senin s/d Minggu" class="w-full h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs" />
                                <input v-model="form.jam_kerja" placeholder="10 Jam efektif/hari" class="w-full h-[36px] px-2.5 rounded-lg border border-slate-300 text-xs" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Hak Cuti per 6 Bulan (Pasal 10)</label>
                            <input v-model.number="form.cuti_hari" type="number" min="0" max="60" class="w-full h-[36px] px-3 rounded-lg border border-slate-300 text-xs tabular-nums" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Preview 4 Halaman -->
        <div v-if="showPreview && selectedCrew" class="bg-slate-200/70 border border-slate-300 rounded-xl p-4 sm:p-6 overflow-x-auto">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-700">Preview Dokumen PKWT (4 Halaman A4)</span>
                <button
                    type="button"
                    @click="printKontrak"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold cursor-pointer"
                >
                    <Printer class="w-3.5 h-3.5" />
                    Cetak Sekarang
                </button>
            </div>
            <div class="space-y-6 flex flex-col items-center" v-html="previewPagesHtml" />
        </div>

        <!-- Riwayat Cetak Surat Kontrak -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat Cetak Surat Kontrak</h3>
                    <p class="text-[11px] text-slate-500">Nomor urut kontrak per crew otomatis bertambah berdasarkan riwayat cetak terakhir.</p>
                </div>
                <input
                    v-model="historySearch"
                    type="text"
                    placeholder="Cari nomor surat / PIN / nama..."
                    class="w-full sm:w-64 px-3 h-[34px] rounded-lg border border-slate-300 text-xs"
                />
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2.5">Nomor Surat</th>
                            <th class="px-3 py-2.5">PIN &amp; Nama Crew</th>
                            <th class="px-3 py-2.5">Jabatan &amp; Penempatan</th>
                            <th class="px-3 py-2.5">Mulai Kerja / Durasi</th>
                            <th class="px-3 py-2.5 text-right">Upah Pokok</th>
                            <th class="px-3 py-2.5">Dicetak Oleh</th>
                            <th class="px-3 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="h in filteredHistory" :key="h.id" class="hover:bg-slate-50">
                            <td class="px-3 py-2.5 font-mono font-semibold text-sky-800 whitespace-nowrap">{{ h.nomor_surat }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ h.crew_nama }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">PIN {{ h.pin }} · Kontrak ke-{{ h.kontrak_ke }}</div>
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="text-slate-800">{{ h.jabatan }}</div>
                                <div class="text-[11px] text-slate-400">{{ h.penempatan }}</div>
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap tabular-nums">
                                <div>{{ formatTanggalPanjang(h.mulai_kerja) }}</div>
                                <div class="text-[11px] text-slate-400">{{ h.jangka_waktu }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">{{ formatRupiah(h.upah_pokok) }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="text-slate-700">{{ h.printed_by }}</div>
                                <div class="text-[10px] text-slate-400">{{ h.printed_at || '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="loadHistoryToForm(h)"
                                    class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-[11px] font-semibold cursor-pointer"
                                >
                                    Muat ke Form
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!filteredHistory.length">
                            <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-400">
                                Belum ada riwayat cetak surat kontrak.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Eye, Printer } from 'lucide-vue-next';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { apiRequest, formatRupiah } from '@/services/api';

const ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
const BULAN_ID = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

function todayIso() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function formatTanggalPanjang(iso) {
    if (!iso) return '-';
    const parts = String(iso).slice(0, 10).split('-');
    if (parts.length !== 3) return iso;
    const day = parts[2].padStart(2, '0');
    const monthIdx = Number(parts[1]) - 1;
    const monthName = BULAN_ID[monthIdx] || parts[1];
    return `${day} ${monthName} ${parts[0]}`;
}

function formatAngkaId(val) {
    return Math.round(Number(val || 0)).toLocaleString('id-ID');
}

function esc(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function normalizeGender(val) {
    const s = String(val || '').toLowerCase();
    if (s.includes('p') || s.includes('wanita') || s.includes('perempuan')) return 'Perempuan';
    return 'Laki - laki';
}

const crews = ref([]);
const history = ref([]);
const selectedCrewId = ref(0);
const historySearch = ref('');
const showPreview = ref(false);
const printing = ref(false);
const notice = ref('');
const errorMsg = ref('');

const nowPrint = ref(new Date());
const printRomanMonth = computed(() => ROMAN_MONTHS[nowPrint.value.getMonth()] || 'I');
const printYear = computed(() => nowPrint.value.getFullYear());

const form = reactive({
    kontrak_ke: 1,
    pihak_pertama_nama: 'Hendra',
    pihak_pertama_jabatan: 'HRGA Manager',
    pihak_pertama_perusahaan: 'PT. Sumiraya Sinergi Ananta',
    pihak_pertama_alamat: 'Jl. Dumar Industri Blok.F No.01 Kec. Asemrowo - Surabaya',
    nama_lengkap: '',
    tempat_lahir: '',
    tgl_lahir: '',
    jenis_kelamin: 'Laki - laki',
    no_ktp: '',
    tanggal_surat: todayIso(),
    jabatan: '',
    penempatan: '',
    mulai_kerja: todayIso(),
    jangka_waktu: '6 Bulan',
    tempat_penerimaan: 'Surabaya',
    upah_pokok: 0,
    hari_kerja: 'Senin s/d Minggu',
    jam_kerja: '10 Jam efektif/hari',
    cuti_hari: 6,
});

const crewOptions = computed(() =>
    crews.value.map((c) => ({
        value: c.id,
        label: `${c.pin || '-'} · ${c.nama}${c.jabatan ? ' (' + c.jabatan + ')' : ''}${!c.is_active ? ' [Nonaktif]' : ''}`,
    }))
);

const selectedCrew = computed(() => crews.value.find((c) => c.id === Number(selectedCrewId.value)) || null);

const nomorSurat = computed(() => {
    const pin = selectedCrew.value?.pin || '00000';
    const ke = Math.max(1, Number(form.kontrak_ke || 1));
    return `${pin}-${ke}/HRD/MINERA/PKWT/${printRomanMonth.value}/${printYear.value}`;
});

const filteredHistory = computed(() => {
    const q = historySearch.value.trim().toLowerCase();
    if (!q) return history.value;
    return history.value.filter(
        (h) =>
            String(h.nomor_surat || '').toLowerCase().includes(q) ||
            String(h.crew_nama || '').toLowerCase().includes(q) ||
            String(h.pin || '').toLowerCase().includes(q) ||
            String(h.penempatan || '').toLowerCase().includes(q)
    );
});

function onSelectCrew() {
    const c = selectedCrew.value;
    if (!c) return;
    nowPrint.value = new Date();
    form.kontrak_ke = c.next_kontrak_ke || 1;
    form.nama_lengkap = c.nama || '';
    form.tempat_lahir = c.tempat_lahir || '';
    form.tgl_lahir = c.tgl_lahir || '';
    form.jenis_kelamin = normalizeGender(c.jenis_kelamin);
    form.no_ktp = c.nik || '';
    form.tanggal_surat = todayIso();
    form.jabatan = c.jabatan || '';
    form.penempatan = c.armada_label || 'HO / Surabaya';
    form.mulai_kerja = c.tgl_hired || todayIso();
    form.upah_pokok = Number(c.gaji_pokok || 0);
    form.cuti_hari = Number(c.jatah_cuti_tipe || 6);
}

function loadHistoryToForm(h) {
    selectedCrewId.value = h.crew_id;
    onSelectCrew();
    form.kontrak_ke = h.kontrak_ke || 1;
    if (h.tanggal_surat) form.tanggal_surat = h.tanggal_surat;
    if (h.mulai_kerja) form.mulai_kerja = h.mulai_kerja;
    if (h.jangka_waktu) form.jangka_waktu = h.jangka_waktu;
    if (h.penempatan) form.penempatan = h.penempatan;
    if (h.jabatan) form.jabatan = h.jabatan;
    if (h.upah_pokok) form.upah_pokok = Number(h.upah_pokok);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function buildHeaderHtml() {
    return `
        <div class="pkwt-header">
            <div class="pkwt-brand">
                <svg class="pkwt-logo" viewBox="0 0 110 100" xmlns="http://www.w3.org/2000/svg" aria-label="MINERA">
                    <rect x="6" y="4" width="98" height="24" fill="#f5c731" />
                    <polygon points="6,28 55,62 104,28 104,12 55,46 6,12" fill="#f5c731" />
                    <rect x="6" y="34" width="22" height="40" fill="#1b3a73" />
                    <rect x="82" y="34" width="22" height="40" fill="#1b3a73" />
                    <rect x="44" y="49" width="22" height="25" fill="#1b3a73" />
                    <text x="55" y="95" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="900" font-size="24" letter-spacing="1" fill="#1b3a73">MINERA</text>
                </svg>
                <div class="pkwt-company-title">PT. SUMIRAYA SINERGI ANANTA</div>
            </div>
            <div class="pkwt-header-rule"></div>
        </div>
    `;
}

function buildFooterHtml() {
    return `
        <div class="pkwt-footer">
            <div class="pkwt-footer-title">PT. SUMIRAYA SINERGI ANANTA</div>
            <div class="pkwt-footer-line">Kantor Pusat : Komplek Ruko Harbour 9 Blok E-35 Jl Gresik Nomor 10-16 RT. 000 RW.000, Perak Barat, Krembangan, Kota Surabaya, Jawa Timur</div>
            <div class="pkwt-footer-line">Representatif Office : Komplek D Banyan V no. 101 Cakung Jakarta Timur 13910</div>
        </div>
    `;
}

function buildDocumentPagesHtml() {
    const ttl = [form.tempat_lahir?.trim(), form.tgl_lahir ? formatTanggalPanjang(form.tgl_lahir) : '']
        .filter(Boolean)
        .join(', ') || '-';
    const tglSuratPanjang = formatTanggalPanjang(form.tanggal_surat);
    const mulaiKerjaPanjang = formatTanggalPanjang(form.mulai_kerja);
    const upahFormatted = formatAngkaId(form.upah_pokok);
    const cutiHari = Number(form.cuti_hari || 6);

    const page1 = `
        <section class="pkwt-page">
            ${buildHeaderHtml()}
            <div class="pkwt-body">
                <div class="pkwt-doc-title">PERJANJIAN KERJA WAKTU TERTENTU (PKWT)</div>
                <div class="pkwt-doc-no">Nomor : ${esc(nomorSurat.value)}</div>

                <p class="pkwt-p">Yang bertanda tangan dibawah ini :</p>

                <div class="pkwt-party">
                    <div class="pkwt-party-num">1.</div>
                    <div class="pkwt-party-content">
                        <table class="pkwt-kv">
                            <tr><td class="k">Nama</td><td class="c">:</td><td>${esc(form.pihak_pertama_nama)}</td></tr>
                            <tr><td class="k">Jabatan</td><td class="c">:</td><td>${esc(form.pihak_pertama_jabatan)}</td></tr>
                        </table>
                        <div class="pkwt-line">Bertindak untuk dan atas nama</div>
                        <table class="pkwt-kv">
                            <tr><td class="k">Perusahaan</td><td class="c">:</td><td>${esc(form.pihak_pertama_perusahaan)}</td></tr>
                            <tr><td class="k">Alamat</td><td class="c">:</td><td>${esc(form.pihak_pertama_alamat)}</td></tr>
                        </table>
                        <div class="pkwt-line">Disebut dengan <strong><u>Pihak Pertama</u></strong></div>
                    </div>
                </div>

                <div class="pkwt-party">
                    <div class="pkwt-party-num">2.</div>
                    <div class="pkwt-party-content">
                        <table class="pkwt-kv">
                            <tr><td class="k">Nama Lengkap</td><td class="c">:</td><td>${esc(form.nama_lengkap)}</td></tr>
                            <tr><td class="k">Tempat/Tgl/Lahir</td><td class="c">:</td><td>${esc(ttl)}</td></tr>
                            <tr><td class="k">Jenis Kelamin</td><td class="c">:</td><td>${esc(form.jenis_kelamin)}</td></tr>
                            <tr><td class="k">No. KTP</td><td class="c">:</td><td>${esc(form.no_ktp)}</td></tr>
                        </table>
                        <div class="pkwt-line">Bertindak untuk dan atas namanya sendiri</div>
                        <div class="pkwt-line">selanjutnya disebut dengan <strong><u>Pihak Kedua</u></strong></div>
                    </div>
                </div>

                <p class="pkwt-p" style="margin-top: 14px;">
                    Hari ini pada tanggal <strong><u>${esc(tglSuratPanjang)}</u></strong>, Pihak pertama dan Pihak kedua sepakat untuk membuat perjanjian kerja waktu tertentu (PKWT) dengan ketentuan sebagai berikut :
                </p>

                <div class="pkwt-pasal">Pasal 1 &ndash; Dasar</div>
                <p class="pkwt-p">
                    <strong>Pihak pertama</strong> bersedia menerima dan mempekerjakan <strong>Pihak kedua</strong> sebagai pekerja di ${esc(form.pihak_pertama_perusahaan)} dengan rincian sebagai berikut :
                </p>
                <table class="pkwt-kv pkwt-kv-wide">
                    <tr><td class="k">Jabatan</td><td class="c">:</td><td>${esc(form.jabatan)}</td></tr>
                    <tr><td class="k">Penempatan</td><td class="c">:</td><td>${esc(form.penempatan)}</td></tr>
                    <tr><td class="k">Mulai kerja</td><td class="c">:</td><td>${esc(mulaiKerjaPanjang)}</td></tr>
                    <tr><td class="k">Jangka Waktu</td><td class="c">:</td><td>${esc(form.jangka_waktu)}</td></tr>
                    <tr><td class="k">Tempat penerimaan</td><td class="c">:</td><td>${esc(form.tempat_penerimaan)}</td></tr>
                </table>

                <div class="pkwt-pasal">Pasal 2 - Kesediaan Pihak Kedua</div>
                <ol class="pkwt-ol">
                    <li>Pihak kedua bersedia ditempatkan dibagian yang disebutkan pada <strong>Pasal 1 diatas</strong> dan bersedia melaksanakan tugas dan pekerjaan yang akan diberikan kepadanya dengan sebaik-baiknya.</li>
                    <li>Pihak kedua bersedia ditempatkan/dipindahkan kebagian/tempat kerja lain yang dipandang sesuai dengan kebutuhan perusahaan.</li>
                </ol>
            </div>
            ${buildFooterHtml()}
        </section>
    `;

    const page2 = `
        <section class="pkwt-page">
            ${buildHeaderHtml()}
            <div class="pkwt-body">
                <div class="pkwt-pasal">Pasal 3 &ndash; Hak Pihak Pertama untuk Pemindahan</div>
                <p class="pkwt-p">
                    Pihak pertama berhak untuk memindahkan pihak kedua ketempat atau bagian lain, dan merubah syarat syarat kerja sebagaimana yang dimaksud pada pasal 1 sepanjang diperlukan oleh pihak pertama dan tidak mengurangi upah yang diterima oleh pihak kedua selama pemindahan tersebut tidak merubah jabatan pihak kedua
                </p>

                <div class="pkwt-pasal">Pasal 4 &ndash; Imbalan Upah</div>
                <p class="pkwt-p">
                    Untuk pekerjaan yang dilakukan oleh pihak kedua, pihak pertama memberikan upah kepada pihak kedua sebesar <strong>Upah Pokok : &nbsp;&nbsp;Rp. ${esc(upahFormatted)},-/Bulan</strong>
                </p>

                <div class="pkwt-pasal">Pasal 5 &ndash; Tunjangan Tidak Tetap</div>
                <p class="pkwt-p">
                    Disamping upah sebagaimana disebutkan pada <strong>pasal 4</strong>, pihak kedua akan mendapatkan tunjangan tidak tetap. Tunjangan tersebut didapatkan saat Pihak kedua sudah berada di Project, yaitu berupa:
                </p>
                <ol class="pkwt-ol-alpha">
                    <li>Tunjangan Proyek</li>
                    <li>Tunjangan Lembur</li>
                </ol>

                <div class="pkwt-pasal">Pasal 6 &ndash; Hari Kerja, Jam Kerja dan Libur</div>
                <p class="pkwt-p">
                    Hari kerja pihak kedua adalah <strong><u>${esc(form.hari_kerja)}</u></strong><br />
                    Jam kerja pihak kedua adalah <strong><u>${esc(form.jam_kerja)}</u></strong><br />
                    Hari minggu dan Tanggal Merah tidak dihitung Lembur.<br />
                    Libur kerja pihak kedua dalam 1 bulan menyesuaikan liburnya Proyek.
                </p>

                <div class="pkwt-pasal">Pasal 6 &ndash; Pajak Penghasilan</div>
                <p class="pkwt-p">
                    Pajak penghasilan (PPh. Psl.21) ditanggung oleh <strong>Pihak Kedua</strong>
                </p>

                <div class="pkwt-pasal">Pasal 7- Tanggal Pembayaran Upah</div>
                <p class="pkwt-p">
                    Dalam pembayaran upah sebagaimana yg disebutkan pada <strong>pasal 4 dan pasal 5</strong>, akan dihitung berdasarkan periode penggajian yang telah ditetapkan oleh <strong>Pihak pertama</strong>
                </p>

                <div class="pkwt-pasal">Pasal 8 &ndash; Tunjangan Hari Raya</div>
                <p class="pkwt-p">
                    Pihak kedua berhak mendapatkan Tunjangan Hari Raya (THR) Keagamaan sesuai dengan ketentuan perusahaan
                </p>

                <div class="pkwt-pasal">Pasal 9 &ndash; Jamsostek</div>
                <p class="pkwt-p">
                    Pihak kedua akan diikutsertakan dalam program Jamsostek sesuai dengan peraturan perundang undangan yang berlaku.
                </p>
            </div>
            ${buildFooterHtml()}
        </section>
    `;

    const page3 = `
        <section class="pkwt-page">
            ${buildHeaderHtml()}
            <div class="pkwt-body">
                <div class="pkwt-pasal">Pasal 10 &ndash; Hak istirahat/Cuti</div>
                <ol class="pkwt-ol">
                    <li>Pihak kedua mendapatkan Cuti selama <strong>${cutiHari} Hari kalender</strong> per 6 bulan serta mendapatkan extra cuti yang disesuaikan dengan jabatan dan ketentuan yang telah ditetapkan oleh perusahaan.</li>
                    <li>Pihak kedua mendapatkan akomodasi transport PP saat cuti, sesuai dengan yang telah ditetapkan perusahaan.</li>
                    <li>Tidak ada pemotongan Upah (basic) pihak kedua, selama menjalankan cuti.</li>
                    <li>Saat menjalankan cuti, pihak kedua tidak mendapatkan Tunjangan.</li>
                    <li>Pihak kedua bisa melakukan konversi hak cuti yang dimiliki, menjadi uang sesuai dengan ketentuan yang telah ditetapkan oleh perusahaan.</li>
                    <li>Ketentuan panduan teknis tentang cuti, dapat di baca di peraturan perusahaan tentang Cuti Crew.</li>
                </ol>

                <div class="pkwt-pasal">Pasal 11 &ndash; Menjaga Kerahasiaan Perusahaan</div>
                <p class="pkwt-p">
                    Pihak kedua dilarang menyebarkan informasi yang sifatnya adalah rahasia perusahaan, kepada pihak lain selama terikat perjanjian kerja ini serta setelah hubungan kerja ini berakhir.
                </p>

                <div class="pkwt-pasal">Pasal 12 &ndash; Alasan Berakhirnya Perjanjian Kerja Sepihak</div>
                <p class="pkwt-p" style="margin-bottom: 4px;">Pihak pertama dapat mengakhiri perjanjian kerja ini secara sepihak, apabila :</p>
                <ol class="pkwt-ol">
                    <li>Pihak kedua melakukan kesalahan berat</li>
                    <li>Pihak kedua dinilai tidak mampu melakukan tugas yang diberikan oleh Pihak Pertama</li>
                    <li>Dan lain lain (Melakukan pelanggaran hukum dan pelanggaran ketentuan yang berlaku di perusahaan)</li>
                </ol>
                <p class="pkwt-p" style="padding-left: 20px;">
                    dalam hal berakhirnya hubungan kerja karena alasan diatas, pihak kedua tidak berhak atas uang pesangon.
                </p>

                <div class="pkwt-pasal">Pasal 13 &ndash; Waktu Berakhirnya Hubungan Kerja</div>
                <p class="pkwt-p">
                    Perjanjian kerja ini berakhir sesuai <strong>Pasal 1 diatas</strong>. Perusahaan tidak berkewajiban membayar uang pesangon. Jika proyek masih belum selesai, maka dapat diperpanjang sesuai kesepakatan antara <strong>Pihak Pertama</strong> dengan <strong>Pihak Kedua</strong>.
                </p>

                <div class="pkwt-pasal">Pasal 14 &ndash; Kewajiban pihak Pertama saat<br />berakhirnya hubungan kerja</div>
                <p class="pkwt-p">
                    Setelah berakhirnya hubungan kerja antara pihak pertama dan pihak kedua, pihak pertama wajib membayarkan sisa upah kepada pihak kedua baik utuh maupun secara proporsional, sesuai pasal 4 dan 5 diatas.
                </p>
            </div>
            ${buildFooterHtml()}
        </section>
    `;

    const page4 = `
        <section class="pkwt-page">
            ${buildHeaderHtml()}
            <div class="pkwt-body">
                <div class="pkwt-pasal">Pasal 15 &ndash; Kewajiban pihak Kedua saat<br />berakhirnya hubungan kerja</div>
                <p class="pkwt-p" style="margin-bottom: 4px;">
                    Jika perjanjian kerja ini berakhir atau pihak kedua bermaksud mengundurkan diri/memutuskan hubungan kerja, pihak kedua berkewajiban untuk :
                </p>
                <ol class="pkwt-ol-alpha">
                    <li>Mengembalikan semua barang dan hutang yang telah dipinjamkan perusahaan</li>
                    <li>Tetap masuk kerja mulai dari tanggal pengajuan pengunduran diri, sampai dengan tanggal berakhirnya hubungan kerja.</li>
                </ol>

                <div class="pkwt-pasal">Pasal 16 &ndash; Penyelesaian Perselisihan</div>
                <p class="pkwt-p">
                    Bilamana terjadi perselisihan atau salah satu pihak tidak puas tentang perjanjian kerja yang dibuat, maka kedua belah pihak setuju menyelesaikan secara musyawarah untuk mufakat.
                </p>

                <div class="pkwt-pasal">Pasal 17 &ndash; Penutup</div>
                <p class="pkwt-p">
                    Perjanjian kerja ini dibuat rangkap 2, masing masing 1 untuk pihak pertama dan 1 untuk pihak kedua, dan setelah dibaca dan dimengerti isinya, maka kedua belah pihak menandatangani perjanjian kerja ini.
                </p>

                <p class="pkwt-p" style="text-indent: 28px; margin-top: 16px;">
                    Demikian Perjanjian ini dibuat, dan telah dibaca dengan teliti serta dimengerti oleh kedua belah pihak, dan sanggup untuk melaksanakan ketentuan &ndash; ketentuan sesuai yang tercantum di dalam Perjanjian Kerja ini, tanpa paksaan dari pihak manapun. Perjanjian ini mempunyai kekuatan hukum yang mengikat bagi kedua belah pihak.
                </p>

                <div class="pkwt-sign-date">${esc(form.tempat_penerimaan)}, ${esc(tglSuratPanjang)}</div>
                <table class="pkwt-sign-table">
                    <tr>
                        <td class="pkwt-sign-col">
                            <div class="pkwt-sign-role">PIHAK PERUSAHAAN</div>
                            <div class="pkwt-sign-space"></div>
                            <div class="pkwt-sign-name">${esc(form.pihak_pertama_nama)}</div>
                        </td>
                        <td class="pkwt-sign-col">
                            <div class="pkwt-sign-role">PIHAK PEKERJA</div>
                            <div class="pkwt-sign-space"></div>
                            <div class="pkwt-sign-name">${esc(form.nama_lengkap)}</div>
                        </td>
                    </tr>
                </table>
            </div>
            ${buildFooterHtml()}
        </section>
    `;

    return page1 + page2 + page3 + page4;
}

const previewPagesHtml = computed(() => (selectedCrew.value ? buildDocumentPagesHtml() : ''));

const PRINT_STYLES = `
    @page { size: A4 portrait; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #fff; color: #000; font-family: Calibri, "Segoe UI", Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .pkwt-page {
        width: 210mm;
        height: 297mm;
        padding: 12mm 16mm 12mm 16mm;
        background: #fff;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        page-break-after: always;
        break-after: page;
        position: relative;
        overflow: hidden;
    }
    .pkwt-page:last-child { page-break-after: auto; break-after: auto; }
    .pkwt-header { width: 100%; }
    .pkwt-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
    .pkwt-logo { width: 72px; height: 66px; flex-shrink: 0; }
    .pkwt-company-title { font-family: Georgia, "Times New Roman", serif; font-size: 22pt; font-weight: 700; letter-spacing: 0.3px; color: #111; }
    .pkwt-header-rule { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 5px; width: 100%; margin-bottom: 12px; }
    .pkwt-body { flex: 1; padding: 0 6mm; font-size: 11pt; line-height: 1.42; color: #111; }
    .pkwt-doc-title { text-align: center; font-size: 14pt; font-weight: 700; text-decoration: underline; margin-top: 4px; }
    .pkwt-doc-no { text-align: center; font-size: 11pt; font-weight: 700; margin-top: 2px; margin-bottom: 14px; }
    .pkwt-p { margin: 0 0 9px 0; text-align: justify; }
    .pkwt-party { display: flex; gap: 8px; margin-left: 16px; margin-bottom: 12px; }
    .pkwt-party-num { width: 18px; flex-shrink: 0; }
    .pkwt-party-content { flex: 1; }
    .pkwt-line { margin: 2px 0; }
    .pkwt-kv { border-collapse: collapse; width: 100%; margin: 2px 0; }
    .pkwt-kv td { padding: 1.5px 0; vertical-align: top; }
    .pkwt-kv td.k { width: 115px; }
    .pkwt-kv td.c { width: 14px; text-align: center; }
    .pkwt-kv-wide td.k { width: 145px; }
    .pkwt-pasal { text-align: center; font-size: 12pt; font-weight: 700; margin: 14px 0 6px 0; line-height: 1.25; }
    .pkwt-ol { margin: 4px 0 8px 0; padding-left: 22px; text-align: justify; }
    .pkwt-ol li { margin-bottom: 4px; padding-left: 4px; }
    .pkwt-ol-alpha { margin: 4px 0 8px 0; padding-left: 34px; list-style-type: lower-alpha; }
    .pkwt-ol-alpha li { margin-bottom: 3px; padding-left: 4px; }
    .pkwt-sign-date { margin-top: 22px; font-size: 10.5pt; }
    .pkwt-sign-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
    .pkwt-sign-col { width: 50%; vertical-align: top; }
    .pkwt-sign-role { font-weight: 700; font-size: 10.5pt; }
    .pkwt-sign-space { height: 74px; }
    .pkwt-sign-name { font-weight: 700; font-size: 10.5pt; }
    .pkwt-footer { text-align: center; color: #0077c8; padding-top: 8px; }
    .pkwt-footer-title { font-size: 13pt; font-weight: 800; letter-spacing: 0.3px; margin-bottom: 2px; }
    .pkwt-footer-line { font-size: 8.5pt; line-height: 1.3; }
`;

async function printKontrak() {
    if (!selectedCrew.value) return;
    nowPrint.value = new Date();
    notice.value = '';
    errorMsg.value = '';
    printing.value = true;

    const htmlDoc = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<title>PKWT - ${esc(nomorSurat.value)} - ${esc(form.nama_lengkap)}</title>
<style>${PRINT_STYLES}</style>
</head>
<body>${buildDocumentPagesHtml()}</body>
</html>`;

    try {
        await apiRequest(`/api/crews/${selectedCrew.value.id}/kontrak/log`, {
            method: 'POST',
            body: JSON.stringify({
                kontrak_ke: Math.max(1, Number(form.kontrak_ke || 1)),
                nomor_surat: nomorSurat.value,
                tanggal_surat: form.tanggal_surat || todayIso(),
                mulai_kerja: form.mulai_kerja || null,
                jangka_waktu: form.jangka_waktu || '6 Bulan',
                penempatan: form.penempatan || '-',
                jabatan: form.jabatan || '-',
                upah_pokok: Number(form.upah_pokok || 0),
                tempat_penerimaan: form.tempat_penerimaan || 'Surabaya',
                pihak_pertama_nama: form.pihak_pertama_nama || 'Hendra',
                pihak_pertama_jabatan: form.pihak_pertama_jabatan || 'HRGA Manager',
            }),
        });

        const win = window.open('', '_blank', 'width=900,height=1100');
        if (win) {
            win.document.open();
            win.document.write(htmlDoc);
            win.document.close();
            setTimeout(() => {
                win.focus();
                win.print();
            }, 350);
        } else {
            errorMsg.value = 'Popup browser diblokir. Izinkan popup untuk mencetak surat kontrak.';
        }

        await load();
        notice.value = `Surat kontrak ${nomorSurat.value} siap dicetak dan dicatat ke riwayat.`;
    } catch (e) {
        errorMsg.value = e.message || 'Gagal mencatat / mencetak surat kontrak.';
    } finally {
        printing.value = false;
    }
}

async function load() {
    const res = await apiRequest('/api/crews/kontrak');
    crews.value = res.crews || [];
    history.value = res.history || [];
}

onMounted(load);
</script>

<style scoped>
:deep(.pkwt-page) {
    width: 210mm;
    min-height: 297mm;
    padding: 12mm 16mm;
    background: #fff;
    color: #000;
    font-family: Calibri, 'Segoe UI', Arial, sans-serif;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.14);
}
:deep(.pkwt-brand) { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
:deep(.pkwt-logo) { width: 72px; height: 66px; flex-shrink: 0; }
:deep(.pkwt-company-title) { font-family: Georgia, 'Times New Roman', serif; font-size: 22pt; font-weight: 700; color: #111; }
:deep(.pkwt-header-rule) { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 5px; width: 100%; margin-bottom: 12px; }
:deep(.pkwt-body) { flex: 1; padding: 0 6mm; font-size: 11pt; line-height: 1.42; color: #111; }
:deep(.pkwt-doc-title) { text-align: center; font-size: 14pt; font-weight: 700; text-decoration: underline; margin-top: 4px; }
:deep(.pkwt-doc-no) { text-align: center; font-size: 11pt; font-weight: 700; margin-top: 2px; margin-bottom: 14px; }
:deep(.pkwt-p) { margin: 0 0 9px 0; text-align: justify; }
:deep(.pkwt-party) { display: flex; gap: 8px; margin-left: 16px; margin-bottom: 12px; }
:deep(.pkwt-party-num) { width: 18px; flex-shrink: 0; }
:deep(.pkwt-party-content) { flex: 1; }
:deep(.pkwt-line) { margin: 2px 0; }
:deep(.pkwt-kv) { border-collapse: collapse; width: 100%; margin: 2px 0; }
:deep(.pkwt-kv td) { padding: 1.5px 0; vertical-align: top; }
:deep(.pkwt-kv td.k) { width: 115px; }
:deep(.pkwt-kv td.c) { width: 14px; text-align: center; }
:deep(.pkwt-kv-wide td.k) { width: 145px; }
:deep(.pkwt-pasal) { text-align: center; font-size: 12pt; font-weight: 700; margin: 14px 0 6px 0; line-height: 1.25; }
:deep(.pkwt-ol) { margin: 4px 0 8px 0; padding-left: 22px; text-align: justify; list-style-type: decimal; }
:deep(.pkwt-ol li) { margin-bottom: 4px; padding-left: 4px; }
:deep(.pkwt-ol-alpha) { margin: 4px 0 8px 0; padding-left: 34px; list-style-type: lower-alpha; }
:deep(.pkwt-ol-alpha li) { margin-bottom: 3px; padding-left: 4px; }
:deep(.pkwt-sign-date) { margin-top: 22px; font-size: 10.5pt; }
:deep(.pkwt-sign-table) { width: 100%; border-collapse: collapse; margin-top: 4px; }
:deep(.pkwt-sign-col) { width: 50%; vertical-align: top; }
:deep(.pkwt-sign-role) { font-weight: 700; font-size: 10.5pt; }
:deep(.pkwt-sign-space) { height: 74px; }
:deep(.pkwt-sign-name) { font-weight: 700; font-size: 10.5pt; }
:deep(.pkwt-footer) { text-align: center; color: #0077c8; padding-top: 8px; }
:deep(.pkwt-footer-title) { font-size: 13pt; font-weight: 800; letter-spacing: 0.3px; margin-bottom: 2px; }
:deep(.pkwt-footer-line) { font-size: 8.5pt; line-height: 1.3; }
</style>
