import ExcelJS from 'exceljs';

function formatTunjanganTitleCase(name) {
    const clean = String(name || '').replace(/\s+/g, ' ').trim();
    if (!clean) return '';
    const acronyms = new Set(['OPR', 'T25', 'HO', 'BPJS', 'TK', 'PPH', 'HSE', 'KKM', 'BM', 'IT', 'HR', 'SPV']);
    return clean
        .split(' ')
        .map((w) => {
            const stripped = w.replace(/^[(\[]+|[)\],./-]+$/g, '').toUpperCase();
            if (acronyms.has(stripped)) return w.toUpperCase();
            return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
        })
        .join(' ');
}

function normalizeExtraPendapatanName(komponen) {
    const base = String(komponen || '')
        .replace(/\s*\(\d+\/(?:30|25)\s*hr\)\s*$/i, '')
        .trim();
    return formatTunjanganTitleCase(base);
}

function parseSlipRow(slip) {
    const details = slip.details || [];
    const pendapatan = details.filter((d) => d.jenis === 'pendapatan');
    const pengurang = details.filter((d) => d.jenis === 'pengurang');

    let hariKerja = '-';
    let hariKerjaProyek = '';
    let hariKerjaHo = '';
    let hariKerjaTunjangan = '';
    let hariKerjaOpr = '';
    let basicPendapatan = 0;
    let upahHarian = 0;
    let upahHarianHo = 0;
    let tunjanganProyek = 0;
    let tunjanganOpr = 0;
    const extraPendapatan = {};
    const notes = [];

    for (const d of pendapatan) {
        const label = String(d.komponen || '').trim();
        const nom = Number(d.nominal || 0);

        if (/^Basic$/i.test(label)) {
            basicPendapatan += nom;
        } else if (/^Upah Harian HO/i.test(label)) {
            upahHarianHo += nom;
            const match = label.match(/\(([^)]+)\)/);
            if (match) hariKerjaHo = match[1];
        } else if (/^Upah Harian/i.test(label)) {
            upahHarian += nom;
            const match = label.match(/\(([^)]+)\)/);
            if (match) hariKerjaProyek = match[1];
        } else if (/^Tunjangan Proyek/i.test(label)) {
            tunjanganProyek += nom;
            const match = label.match(/\(([^)]+)\)/);
            if (match && !hariKerjaTunjangan) hariKerjaTunjangan = match[1];
            if (nom > 0) {
                notes.push(label.replace(/^Tunjangan Proyek\s*/i, 'Proyek '));
            }
        } else if (/^Tunjangan OPR/i.test(label)) {
            tunjanganOpr += nom;
            const match = label.match(/\((\d+\/25\s*hr)\)/i);
            if (match) hariKerjaOpr = match[1];
            if (nom > 0) {
                notes.push(label);
            }
        } else {
            const match = label.match(/\(([^)]+)\)/);
            if (match && !hariKerjaTunjangan) hariKerjaTunjangan = match[1];
            const key = normalizeExtraPendapatanName(label) || 'Tunjangan Lain';
            extraPendapatan[key] = (extraPendapatan[key] || 0) + nom;
        }
    }

    if (hariKerjaHo && hariKerjaProyek) {
        hariKerja = `${hariKerjaProyek} + ${hariKerjaHo}`;
    } else if (hariKerjaHo) {
        hariKerja = hariKerjaHo;
    } else if (hariKerjaProyek) {
        hariKerja = hariKerjaProyek;
    }

    const totalExtraTunj = Object.values(extraPendapatan).reduce((s, v) => s + Number(v || 0), 0);
    if (!hariKerjaTunjangan) {
        hariKerjaTunjangan = tunjanganProyek + totalExtraTunj > 0 ? '30/30 hr' : '0/30 hr';
    }

    let bpjsTk = 0;
    let bpjsKes = 0;
    let kasbon = 0;
    let klaim = 0;
    let potonganCuti = 0;
    let potonganAbsensi = 0;
    let potonganTerlambat = 0;
    let pph = 0;
    let pengurangLain = 0;

    for (const d of pengurang) {
        const label = String(d.komponen || '').trim();
        const nom = Number(d.nominal || 0);

        if (/^BPJS TK$/i.test(label)) {
            bpjsTk += nom;
        } else if (/^BPJS Kesehatan$/i.test(label)) {
            bpjsKes += nom;
        } else if (/Kasbon/i.test(label)) {
            kasbon += nom;
            if (nom > 0 && /Cicilan/i.test(label)) {
                notes.push(label);
            }
        } else if (/Klaim/i.test(label)) {
            klaim += nom;
            if (nom > 0 && /Cicilan/i.test(label)) {
                notes.push(label);
            }
        } else if (/Potongan Absensi/i.test(label)) {
            potonganAbsensi += nom;
            if (nom > 0) notes.push(label);
        } else if (/Terlambat/i.test(label)) {
            potonganTerlambat += nom;
            if (nom > 0) notes.push(label.replace(/^Potongan Terlambat HO/i, 'Potongan Terlambat'));
        } else if (/Potongan Cuti/i.test(label)) {
            // Potongan cuti dihapus dari slip; abaikan jika ada data lama bernilai 0
            if (nom > 0) {
                pengurangLain += nom;
                notes.push(label);
            }
        } else if (/^PPh/i.test(label)) {
            pph += nom;
        } else {
            pengurangLain += nom;
            if (nom > 0) {
                notes.push(`${label}`);
            }
        }
    }

    return {
        slip,
        hariKerja,
        hariKerjaProyek,
        hariKerjaHo,
        hariKerjaTunjangan,
        hariKerjaOpr,
        basicPendapatan,
        upahHarian,
        upahHarianHo,
        tunjanganProyek,
        tunjanganOpr,
        extraPendapatan,
        bpjsTk,
        bpjsKes,
        kasbon,
        klaim,
        potonganCuti,
        potonganAbsensi,
        potonganTerlambat,
        pph,
        pengurangLain,
        notes: notes.join(' · '),
    };
}

function colLetter(colNumber) {
    let n = colNumber;
    let s = '';
    while (n > 0) {
        const rem = (n - 1) % 26;
        s = String.fromCharCode(65 + rem) + s;
        n = Math.floor((n - 1) / 26);
    }
    return s;
}

function formatNow() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const THIN_BORDER = {
    top: { style: 'thin', color: { argb: 'FF000000' } },
    left: { style: 'thin', color: { argb: 'FF000000' } },
    bottom: { style: 'thin', color: { argb: 'FF000000' } },
    right: { style: 'thin', color: { argb: 'FF000000' } },
};

const HEADER_BORDER = {
    top: { style: 'thin', color: { argb: 'FF000000' } },
    left: { style: 'thin', color: { argb: 'FF000000' } },
    bottom: { style: 'medium', color: { argb: 'FF000000' } },
    right: { style: 'thin', color: { argb: 'FF000000' } },
};

const TOTAL_BORDER = {
    top: { style: 'medium', color: { argb: 'FF000000' } },
    left: { style: 'thin', color: { argb: 'FF000000' } },
    bottom: { style: 'double', color: { argb: 'FF000000' } },
    right: { style: 'thin', color: { argb: 'FF000000' } },
};

const CURRENCY_FMT = '#,##0;-#,##0;"-"';
const BLACK = 'FF000000';
const FONT_NAME = 'Arial';
const TABLE_FONT_SIZE = 12;

function appendSignatureBlock(ws, totalColCount, totalRowNum) {
    // 2 blank rows after Grand Total
    const labelRowNum = totalRowNum + 3;
    const signSpaceRows = 4;
    const lineRowNum = labelRowNum + signSpaceRows + 1;

    ws.getRow(totalRowNum + 1).height = 14;
    ws.getRow(totalRowNum + 2).height = 14;

    // Split columns into 3 balanced horizontal regions (Left, Center, Right)
    const span = Math.max(1, Math.floor(totalColCount / 3));
    const leftStart = 1;
    const leftEnd = span;
    const rightStart = totalColCount - span + 1;
    const rightEnd = totalColCount;
    const midStart = leftEnd + 1;
    const midEnd = Math.max(midStart, rightStart - 1);

    const blocks = [
        { start: leftStart, end: leftEnd, label: 'Dibuat Oleh' },
        { start: midStart, end: midEnd, label: 'Mengetahui' },
        { start: rightStart, end: rightEnd, label: 'Disetujui' },
    ];

    ws.getRow(labelRowNum).height = 24;
    for (let r = labelRowNum + 1; r <= labelRowNum + signSpaceRows; r++) {
        ws.getRow(r).height = 20;
    }
    ws.getRow(lineRowNum).height = 24;

    for (const b of blocks) {
        if (b.end > b.start) {
            ws.mergeCells(labelRowNum, b.start, labelRowNum, b.end);
            ws.mergeCells(lineRowNum, b.start, lineRowNum, b.end);
        }
        const lblCell = ws.getCell(labelRowNum, b.start);
        lblCell.value = b.label;
        lblCell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        lblCell.alignment = { vertical: 'middle', horizontal: 'center' };

        const lineCell = ws.getCell(lineRowNum, b.start);
        lineCell.value = '( ________________________ )';
        lineCell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: false, color: { argb: BLACK } };
        lineCell.alignment = { vertical: 'middle', horizontal: 'center' };
    }
}

function autoFitColumns(ws, allCols, headerRowNum, dataStartRow, totalRowNum) {
    const formatNumStr = (v) => {
        const n = Number(v);
        if (!Number.isFinite(n) || n === 0) return '-';
        return Math.round(n).toLocaleString('en-US');
    };

    const dataEndRow = totalRowNum - 1;
    // Arial 12pt is ~1.25x wider than Calibri 10pt
    const scale = 1.25;

    allCols.forEach((col, idx) => {
        const cNum = idx + 1;

        if (col.key === 'no') {
            ws.getColumn(cNum).width = 6;
            return;
        }

        // Measure data rows only (never merged "TOTAL KESELURUHAN" label in col 1)
        let dataMax = 0;
        for (let r = dataStartRow; r <= dataEndRow; r++) {
            const rawVal = ws.getCell(r, cNum).value;
            let text = '';
            if (rawVal && typeof rawVal === 'object' && 'result' in rawVal) {
                text = col.type === 'currency' ? formatNumStr(rawVal.result) : String(rawVal.result ?? '');
            } else if (rawVal && typeof rawVal === 'object' && 'formula' in rawVal) {
                text = col.type === 'currency' ? '99,999,999' : '';
            } else if (rawVal !== null && rawVal !== undefined) {
                text = col.type === 'currency' ? formatNumStr(rawVal) : String(rawVal);
            }
            const lines = text.split('\n');
            const longest = Math.max(...lines.map((l) => l.length), 0);
            if (longest > dataMax) dataMax = longest;
        }

        // For currency columns, also account for grand total row width (slightly wider than single row)
        if (col.type === 'currency') {
            const minCurr = Math.ceil((col.minWidth || 12) * scale);
            const totalW = dataMax > 0 ? Math.ceil((dataMax + 3) * scale) : minCurr;
            ws.getColumn(cNum).width = Math.min(25, Math.max(minCurr, totalW));
            return;
        }

        // For short fixed columns (NIK/PIN, Hari Kerja, Bank, Jenis, etc.)
        const headerWords = String(col.header || '').split(/[\s\n]+/);
        const longestHeaderWord = Math.max(...headerWords.map((w) => w.length), 0);
        const target = Math.ceil(Math.max(dataMax + 2, longestHeaderWord + 2) * scale);
        const maxCap = col.key === 'nama' || col.key === 'atas_nama' ? 34 : col.key === 'jabatan' ? 25 : 26;
        ws.getColumn(cNum).width = Math.min(maxCap, Math.max(10, target));
    });
}

const SHORT_MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const FULL_MONTHS_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

function formatDateShortId(dateStr, includeYear = true) {
    if (!dateStr) return '';
    const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return String(dateStr);
    const day = Number(m[3]);
    const mon = SHORT_MONTHS_ID[Number(m[2]) - 1] || m[2];
    return includeYear ? `${day} ${mon} ${m[1]}` : `${day} ${mon}`;
}

function formatPeriodeRangeLabel(periode) {
    if (!periode) return '';
    const start = periode.tanggal_mulai || '';
    const end = periode.tanggal_selesai || '';
    if (!start && !end) return periode.nama || '';
    const sameYear = start.slice(0, 4) === end.slice(0, 4);
    const startFmt = formatDateShortId(start, !sameYear);
    const endFmt = formatDateShortId(end, true);
    return `${startFmt} s.d ${endFmt}`;
}

export async function exportRekapGajiXlsx(slipList, filename, subtitlePeriode = '', armadaTitle = '') {
    if (!slipList || !slipList.length) return;

    const parsed = slipList.map(parseSlipRow).sort((a, b) => {
        const armA = a.slip.crew?.armada ? a.slip.crew.armada.nama || a.slip.crew.armada.kode : 'ZZZ_HO';
        const armB = b.slip.crew?.armada ? b.slip.crew.armada.nama || b.slip.crew.armada.kode : 'ZZZ_HO';
        const cmpArm = String(armA).localeCompare(String(armB), 'id', { numeric: true, sensitivity: 'base' });
        if (cmpArm !== 0) return cmpArm;
        const pinA = String(a.slip.crew?.pin || '');
        const pinB = String(b.slip.crew?.pin || '');
        return pinA.localeCompare(pinB, undefined, { numeric: true, sensitivity: 'base' });
    });

    let hasPengurangLain = false;
    let hasAbsensi = false;
    let hasTerlambat = false;
    for (const row of parsed) {
        if (row.pengurangLain > 0) hasPengurangLain = true;
        if (row.potonganAbsensi > 0) hasAbsensi = true;
        if (row.potonganTerlambat > 0) hasTerlambat = true;
    }

    // Build column definitions grouped by section (tanpa Armada & tanpa Tunjangan; Tunjangan di export Rekap Tunjangan)
    const infoCols = [
        { header: 'No', key: 'no', width: 5, align: 'center', type: 'int' },
        { header: 'NIK', key: 'nik', width: 20, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 26, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 18, align: 'left', type: 'text' },
    ];

    const pendapatanCols = [
        { header: 'Hari Kerja', key: 'hari_kerja', width: 12, align: 'center', type: 'text' },
        { header: 'Basic (Rp)', key: 'basic', width: 17, align: 'right', type: 'currency' },
        { header: 'Rate Upah Harian', key: 'rate_upah_harian', width: 18, align: 'right', type: 'currency', skipGrandTotal: true },
        { header: 'Total Pendapatan (Rp)', key: 'total_pendapatan', width: 20, align: 'right', type: 'currency', isSubtotal: 'pendapatan' },
    ];

    const pengurangCols = [
        { header: 'BPJS TK (Rp)', key: 'bpjs_tk', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'BPJS Kes (Rp)', key: 'bpjs_kes', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'Kasbon (Rp)', key: 'kasbon', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'Klaim (Rp)', key: 'klaim', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        ...(hasAbsensi
            ? [{ header: 'Pot. Absensi (Rp)', key: 'pot_absensi', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' }]
            : []),
        ...(hasTerlambat
            ? [{ header: 'Pot. Terlambat (Rp)', key: 'pot_terlambat', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' }]
            : []),
        { header: 'PPh (Rp)', key: 'pph', width: 14, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        ...(hasPengurangLain
            ? [{ header: 'Pot. Lain (Rp)', key: 'pot_lain', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' }]
            : []),
        { header: 'Total Pengurang (Rp)', key: 'total_pengurang', width: 19, align: 'right', type: 'currency', isSubtotal: 'pengurang' },
    ];

    const summaryCols = [
        { header: 'Gaji Bersih (Rp)\n(TRANSFER)', key: 'gaji_bersih', width: 20, align: 'right', type: 'currency', isNet: true },
    ];

    const bankCols = [
        { header: 'Bank', key: 'bank', width: 13, align: 'left', type: 'text', isBank: true },
        { header: 'No. Rekening', key: 'norek', width: 19, align: 'left', type: 'text', isBank: true },
        { header: 'Nama Pemilik Rekening', key: 'atas_nama', width: 24, align: 'left', type: 'text', isBank: true },
    ];

    const allCols = [...infoCols, ...pendapatanCols, ...pengurangCols, ...summaryCols, ...bankCols];
    const totalColCount = allCols.length;

    const infoStart = 1;
    const infoEnd = infoCols.length;
    const pendStart = infoEnd + 1;
    const pendEnd = infoEnd + pendapatanCols.length;
    const pengStart = pendEnd + 1;
    const pengEnd = pendEnd + pengurangCols.length;
    const netStart = pengEnd + 1;
    const netEnd = pengEnd + summaryCols.length;
    const bankStart = netEnd + 1;
    const bankEnd = totalColCount;

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Rekap Detail Gaji', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9, // A4
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Title (center & font besar)
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'REKAP GAJI CREW PROYEK';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 34;

    // Row 2: ARMADA (center & font lebih besar)
    const uniqueArmadas = Array.from(
        new Set(slipList.map((s) => (s.crew?.armada ? s.crew.armada.nama || s.crew.armada.kode : 'Rumah / HO')).filter(Boolean))
    );
    const resolvedArmada =
        armadaTitle ||
        (uniqueArmadas.length === 1 ? uniqueArmadas[0] : uniqueArmadas.length > 1 ? 'Semua Armada' : '-');
    ws.mergeCells(2, 1, 2, totalColCount);
    const armadaValCell = ws.getCell(2, 1);
    armadaValCell.value = `ARMADA : ${resolvedArmada}`;
    armadaValCell.font = { name: FONT_NAME, size: 13, bold: true, color: { argb: BLACK } };
    armadaValCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 24;

    // Row 3: Periode Gaji (center & font lebih besar)
    const uniquePeriodeObjs = [];
    const seenPid = new Set();
    for (const s of slipList) {
        if (s.periode && !seenPid.has(s.periode.id)) {
            seenPid.add(s.periode.id);
            uniquePeriodeObjs.push(s.periode);
        }
    }
    const periodeText =
        subtitlePeriode ||
        (uniquePeriodeObjs.length === 1
            ? formatPeriodeRangeLabel(uniquePeriodeObjs[0])
            : uniquePeriodeObjs.length > 1
                ? 'Semua Periode'
                : '-');
    ws.mergeCells(3, 1, 3, totalColCount);
    const periodeValCell = ws.getCell(3, 1);
    periodeValCell.value = `Periode Gaji : ${periodeText}`;
    periodeValCell.font = { name: FONT_NAME, size: 13, bold: true, color: { argb: BLACK } };
    periodeValCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(3).height = 24;

    // Row 4: Metadata (Jumlah Crew & Waktu Cetak)
    ws.mergeCells(4, 1, 4, totalColCount);
    const metaCell = ws.getCell(4, 1);
    metaCell.value = `Jumlah Crew: ${slipList.length}   |   Dicetak: ${formatNow()}`;
    metaCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    metaCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(4).height = 22;

    // Row 5: Spacer
    ws.getRow(5).height = 8;

    // Row 6: Section Group Header (tanpa warna latar agar hemat tinta)
    const groupHeaderRow = ws.getRow(6);
    groupHeaderRow.height = 28;

    const sectionGroups = [
        { start: infoStart, end: infoEnd, label: 'DATA CREW' },
        { start: pendStart, end: pendEnd, label: 'PENDAPATAN ( + )' },
        { start: pengStart, end: pengEnd, label: 'PENGURANG ( - )' },
        { start: netStart, end: netEnd, label: 'GAJI BERSIH' },
        { start: bankStart, end: bankEnd, label: 'DATA REKENING TRANSFER' },
    ];

    for (const grp of sectionGroups) {
        if (grp.end > grp.start) {
            ws.mergeCells(6, grp.start, 6, grp.end);
        }
        const cell = ws.getCell(6, grp.start);
        cell.value = grp.label;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(6, c).border = HEADER_BORDER;
        }
    }

    // Row 7: Column Headers (tanpa warna latar)
    const colHeaderRow = ws.getRow(7);
    colHeaderRow.height = 50;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = colHeaderRow.getCell(cNum);
        cell.value = col.header;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    // Helper column indices for Excel formulas
    const basicColNum = allCols.findIndex((c) => c.key === 'basic') + 1;
    const rateUpahColNum = allCols.findIndex((c) => c.key === 'rate_upah_harian') + 1;
    const pengNumericCols = allCols
        .map((c, i) => ({ c, colNum: i + 1 }))
        .filter((x) => x.c.sumInRow === 'pengurang');
    const totalPendColNum = allCols.findIndex((c) => c.key === 'total_pendapatan') + 1;
    const totalPengColNum = allCols.findIndex((c) => c.key === 'total_pengurang') + 1;

    const parseDaysNumGaji = (str) => {
        const m = String(str || '').match(/(\d+)\s*\/\s*(25|30)/);
        return m ? { days: Number(m[1]), divisor: Number(m[2]) } : { days: 0, divisor: 30 };
    };

    const dataStartRow = 8;

    // Data Rows (1 crew = 1 row)
    parsed.forEach((item, idx) => {
        const rowNum = dataStartRow + idx;
        const s = item.slip;
        const basicVal = Number(s.crew?.gaji_pokok || 0);
        const isBasicFullSlip = item.basicPendapatan > 0 && !item.upahHarian && !item.upahHarianHo;
        const isPureHo = isBasicFullSlip ? !s.crew?.armada_id : Boolean(item.hariKerjaHo && !item.hariKerjaProyek);
        const isMixed = Boolean(item.hariKerjaHo && item.hariKerjaProyek);
        const parsedDays = parseDaysNumGaji(isPureHo ? item.hariKerjaHo : item.hariKerja);
        const divisor = isPureHo ? 25 : 30;
        const daysNum = parsedDays.days;
        const rateHarianVal = basicVal / divisor;

        const basicL = colLetter(basicColNum);
        const rateUpahL = colLetter(rateUpahColNum);
        const firstPengL = colLetter(pengNumericCols[0].colNum);
        const lastPengL = colLetter(pengNumericCols[pengNumericCols.length - 1].colNum);
        const totPendL = colLetter(totalPendColNum);
        const totPengL = colLetter(totalPengColNum);

        const totalPendBasicOnly = isBasicFullSlip
            ? item.basicPendapatan
            : (item.upahHarian || 0) + (item.upahHarianHo || 0) || Math.round(rateHarianVal * daysNum);
        const totalPengVal = Number(s.total_pengurang || 0);

        const rowValues = {
            no: idx + 1,
            nik: String(s.crew?.pin || '-'),
            nama: s.crew?.nama || '-',
            jabatan: String(s.crew?.jabatan?.nama || '-').toUpperCase(),
            bank: s.crew?.nama_bank || '-',
            norek: String(s.crew?.no_rekening || '-'),
            atas_nama: s.crew?.nama_pemilik_rekening || s.crew?.nama || '-',
            hari_kerja: isBasicFullSlip ? (isPureHo ? '25/25 hr' : '30/30 hr') : item.hariKerja,
            basic: basicVal,
            rate_upah_harian: {
                formula: `${basicL}${rowNum}/${divisor}`,
                result: rateHarianVal,
            },
            bpjs_tk: item.bpjsTk,
            bpjs_kes: item.bpjsKes,
            kasbon: item.kasbon,
            klaim: item.klaim,
            pot_absensi: item.potonganAbsensi,
            pot_terlambat: item.potonganTerlambat,
            pot_cuti: item.potonganCuti,
            pph: item.pph,
            pot_lain: item.pengurangLain,
            keterangan: item.notes || '-',
        };

        rowValues.total_pendapatan = isBasicFullSlip
            ? {
                  formula: `${basicL}${rowNum}`,
                  result: totalPendBasicOnly,
              }
            : isMixed
                ? totalPendBasicOnly
                : {
                      formula: `ROUND(${rateUpahL}${rowNum}*${daysNum},0)`,
                      result: totalPendBasicOnly,
                  };
        rowValues.total_pengurang = {
            formula: `SUM(${firstPengL}${rowNum}:${lastPengL}${rowNum})`,
            result: totalPengVal,
        };
        rowValues.gaji_bersih = {
            formula: `MAX(0,${totPendL}${rowNum}-${totPengL}${rowNum})`,
            result: Math.max(0, totalPendBasicOnly - totalPengVal),
        };

        const excelRow = ws.addRow(rowValues);
        excelRow.height = 26;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;

            const bold = Boolean(col.key === 'nama' || col.isSubtotal || col.isNet);
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold, color: { argb: BLACK } };
            cell.alignment = {
                vertical: 'middle',
                horizontal: col.align || 'left',
                wrapText: col.type === 'text',
            };

            if (col.type === 'currency') {
                cell.numFmt = CURRENCY_FMT;
            } else if (col.key === 'nik' || col.key === 'norek') {
                cell.numFmt = '@';
            }
        });
    });

    const dataEndRow = dataStartRow + parsed.length - 1;

    // Grand Total Row
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 30;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    const totalLabelCell = ws.getCell(totalRowNum, 1);
    totalLabelCell.value = `TOTAL KESELURUHAN (${parsed.length} CREW)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);
        const letter = colLetter(colNum);

        if (col.type === 'currency' && !col.skipGrandTotal) {
            cell.value = { formula: `SUM(${letter}${dataStartRow}:${letter}${dataEndRow})` };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > infoEnd) {
            cell.value = '';
        }

        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    autoFitColumns(ws, allCols, 7, dataStartRow, totalRowNum);
    appendSignatureBlock(ws, totalColCount, totalRowNum);

    // Generate & download .xlsx
    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

export async function exportRekapTunjanganXlsx(slipList, filename, subtitlePeriode = '', armadaTitle = '', customTitle = 'REKAP TUNJANGAN CREW PROYEK') {
    if (!slipList || !slipList.length) return;

    const parsed = slipList.map(parseSlipRow);

    // Helper: ambil nilai full 30 hari / 25 hari per crew (prioritas master crew, fallback hitung balik dari detail slip)
    const parseDaysNum = (str) => {
        const m = String(str || '').match(/(\d+)\s*\/\s*30/);
        return m ? Number(m[1]) : 0;
    };
    const parseDaysOprNum = (str) => {
        const m = String(str || '').match(/(\d+)\s*\/\s*25/);
        return m ? Number(m[1]) : 0;
    };

    const enriched = parsed.map((item) => {
        const s = item.slip;
        const daysNum = parseDaysNum(item.hariKerjaTunjangan);
        const daysOprNum = parseDaysOprNum(item.hariKerjaOpr);
        const masterTunjProyek = Number(s.crew?.tunjangan_proyek || 0);
        const fullTunjProyek =
            masterTunjProyek > 0
                ? masterTunjProyek
                : daysNum > 0 && item.tunjanganProyek > 0
                    ? Math.round((item.tunjanganProyek * 30) / daysNum)
                    : 0;

        const masterTunjOpr = Number(s.crew?.tunjangan_opr || 0);
        const fullTunjOpr =
            masterTunjOpr > 0
                ? masterTunjOpr
                : daysOprNum > 0 && item.tunjanganOpr > 0
                    ? Math.round((item.tunjanganOpr * 25) / daysOprNum)
                    : 0;

        const fullExtra = {};
        // 1) Dari master tunjangan tambahan aktif crew
        const masterExtras = (s.crew?.tunjangan_tambahan || []).filter((t) => t.is_active !== false);
        for (const t of masterExtras) {
            const name = normalizeExtraPendapatanName(t.nama) || 'Tunjangan Lain';
            const nom = Number(t.nominal || 0);
            if (nom > 0) {
                fullExtra[name] = (fullExtra[name] || 0) + nom;
            }
        }
        // 2) Fallback jika ada tunjangan di detail slip historis yang belum ada di master sekarang
        for (const [name, proratedVal] of Object.entries(item.extraPendapatan)) {
            if (!fullExtra[name] && Number(proratedVal || 0) > 0 && daysNum > 0) {
                fullExtra[name] = Math.round((Number(proratedVal) * 30) / daysNum);
            }
        }

        return {
            ...item,
            daysNum,
            daysOprNum,
            fullTunjProyek,
            fullTunjOpr,
            fullExtra,
        };
    });

    const hasAnyOpr = enriched.some((r) => r.fullTunjOpr > 0 || r.tunjanganOpr > 0);

    const extraColsSet = new Set();
    for (const row of enriched) {
        for (const k of Object.keys(row.fullExtra)) {
            extraColsSet.add(k);
        }
    }
    const extraPendapatanCols = Array.from(extraColsSet);

    const uniqueArmadas = Array.from(
        new Set(slipList.map((s) => (s.crew?.armada ? s.crew.armada.nama || s.crew.armada.kode : 'HO')).filter(Boolean))
    );
    const resolvedArmada =
        armadaTitle ||
        (uniqueArmadas.length === 1 ? uniqueArmadas[0] : uniqueArmadas.length > 1 ? 'Semua Armada' : '-');
    const showArmadaCol = resolvedArmada === 'Semua Armada' || uniqueArmadas.length > 1;

    if (showArmadaCol) {
        enriched.sort((a, b) => {
            const armA = a.slip.crew?.armada ? a.slip.crew.armada.nama || a.slip.crew.armada.kode : 'ZZZ_HO';
            const armB = b.slip.crew?.armada ? b.slip.crew.armada.nama || b.slip.crew.armada.kode : 'ZZZ_HO';
            const cmpArm = String(armA).localeCompare(String(armB), 'id', { numeric: true, sensitivity: 'base' });
            if (cmpArm !== 0) return cmpArm;
            const pinA = String(a.slip.crew?.pin || '');
            const pinB = String(b.slip.crew?.pin || '');
            return pinA.localeCompare(pinB, undefined, { numeric: true, sensitivity: 'base' });
        });
    }

    const infoCols = [
        { header: 'No', key: 'no', width: 5, align: 'center', type: 'int' },
        { header: 'NIK', key: 'nik', width: 20, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 26, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 18, align: 'left', type: 'text' },
        ...(showArmadaCol
            ? [{ header: 'Armada', key: 'armada', width: 18, align: 'left', type: 'text' }]
            : []),
    ];

    const tunjCols = [
        { header: 'Hari Kerja', key: 'hari_kerja', width: 12, align: 'center', type: 'text' },
        { header: 'Tunj. Proyek (Rp)', key: 'tunj_proyek', width: 18, align: 'right', type: 'currency', sumInRow: 'tunjangan' },
        ...(hasAnyOpr
            ? [{ header: 'Tunj. OPR (T25) (Rp)', key: 'tunj_opr', width: 18, align: 'right', type: 'currency', sumInRow: 'tunjangan_opr' }]
            : []),
        ...extraPendapatanCols.map((name, idx) => ({
            header: `${name} (Rp)`,
            key: `extra_tunj_${idx}`,
            extraName: name,
            width: Math.max(17, Math.min(25, name.length + 6)),
            align: 'right',
            type: 'currency',
            sumInRow: 'tunjangan',
        })),
        { header: 'Total Tunjangan (Rp)', key: 'total_tunjangan', width: 15, align: 'right', type: 'currency', isTotal: true },
        { header: 'Rate Harian Total Tunjangan', key: 'rate_harian', width: 15, align: 'right', type: 'currency', isTotal: true, skipGrandTotal: true },
        { header: 'Total Tunjangan\nyg Diterima\n(TRANSFER)', key: 'total_diterima', width: 17, minWidth: 17, align: 'right', type: 'currency', isTotal: true },
    ];

    const bankCols = [
        { header: 'Bank', key: 'bank', width: 13, align: 'left', type: 'text' },
        { header: 'No. Rekening', key: 'norek', width: 19, align: 'left', type: 'text' },
        { header: 'Nama Pemilik Rekening', key: 'atas_nama', width: 24, align: 'left', type: 'text' },
    ];

    const allCols = [...infoCols, ...tunjCols, ...bankCols];
    const totalColCount = allCols.length;
    const infoEnd = infoCols.length;
    const tunjStart = infoEnd + 1;
    const tunjEnd = infoEnd + tunjCols.length;
    const bankStart = tunjEnd + 1;

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Rekap Tunjangan', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9,
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Title (center & font besar)
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = customTitle || 'REKAP TUNJANGAN CREW PROYEK';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 34;

    // Row 2: ARMADA (center & font lebih besar)
    ws.mergeCells(2, 1, 2, totalColCount);
    const armadaValCell = ws.getCell(2, 1);
    armadaValCell.value = `ARMADA : ${resolvedArmada}`;
    armadaValCell.font = { name: FONT_NAME, size: 13, bold: true, color: { argb: BLACK } };
    armadaValCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 24;

    // Row 3: Periode Gaji (center & font lebih besar)
    const uniquePeriodeObjs = [];
    const seenPid = new Set();
    for (const s of slipList) {
        if (s.periode && !seenPid.has(s.periode.id)) {
            seenPid.add(s.periode.id);
            uniquePeriodeObjs.push(s.periode);
        }
    }
    const periodeText =
        subtitlePeriode ||
        (uniquePeriodeObjs.length === 1
            ? formatPeriodeRangeLabel(uniquePeriodeObjs[0])
            : uniquePeriodeObjs.length > 1
                ? 'Semua Periode'
                : '-');
    ws.mergeCells(3, 1, 3, totalColCount);
    const periodeValCell = ws.getCell(3, 1);
    periodeValCell.value = `Periode Gaji : ${periodeText}`;
    periodeValCell.font = { name: FONT_NAME, size: 13, bold: true, color: { argb: BLACK } };
    periodeValCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(3).height = 24;

    // Row 4: Metadata
    ws.mergeCells(4, 1, 4, totalColCount);
    const metaCell = ws.getCell(4, 1);
    metaCell.value = `Jumlah Crew: ${slipList.length}   |   Dicetak: ${formatNow()}`;
    metaCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    metaCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(4).height = 22;

    // Row 5: Spacer
    ws.getRow(5).height = 8;

    // Row 6: Section Group Header
    ws.getRow(6).height = 28;
    const sectionGroups = [
        { start: 1, end: infoEnd, label: 'DATA CREW' },
        { start: tunjStart, end: tunjEnd, label: 'RINCIAN TUNJANGAN' },
        { start: bankStart, end: totalColCount, label: 'DATA REKENING TRANSFER' },
    ];
    for (const grp of sectionGroups) {
        if (grp.end > grp.start) {
            ws.mergeCells(6, grp.start, 6, grp.end);
        }
        const cell = ws.getCell(6, grp.start);
        cell.value = grp.label;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(6, c).border = HEADER_BORDER;
        }
    }

    // Row 7: Column Headers
    const colHeaderRow = ws.getRow(7);
    colHeaderRow.height = 66;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = colHeaderRow.getCell(cNum);
        cell.value = col.header;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const tunjNumericCols = allCols
        .map((c, i) => ({ c, colNum: i + 1 }))
        .filter((x) => x.c.sumInRow === 'tunjangan' || x.c.sumInRow === 'tunjangan_opr');
    const tunjOprColNum = allCols.findIndex((c) => c.key === 'tunj_opr') + 1;
    const tunjOprL = tunjOprColNum > 0 ? colLetter(tunjOprColNum) : '';
    const totalTunjColNum = allCols.findIndex((c) => c.key === 'total_tunjangan') + 1;
    const rateHarianColNum = allCols.findIndex((c) => c.key === 'rate_harian') + 1;
    const totalTunjL = colLetter(totalTunjColNum);
    const rateHarianL = colLetter(rateHarianColNum);

    const dataStartRow = 8;

    enriched.forEach((item, idx) => {
        const rowNum = dataStartRow + idx;
        const s = item.slip;
        const hariKerjaDisplay =
            item.fullTunjOpr > 0 && item.fullTunjProyek === 0 && Object.keys(item.fullExtra).length === 0
                ? item.hariKerjaOpr || `${item.daysOprNum}/25 hr`
                : item.hariKerjaOpr && item.daysNum > 0
                    ? `${item.hariKerjaTunjangan} | ${item.hariKerjaOpr}`
                    : item.hariKerjaTunjangan;

        const rowValues = {
            no: idx + 1,
            nik: String(s.crew?.pin || '-'),
            nama: s.crew?.nama || '-',
            jabatan: String(s.crew?.jabatan?.nama || '-').toUpperCase(),
            hari_kerja: hariKerjaDisplay,
            tunj_proyek: item.fullTunjProyek,
            bank: s.crew?.nama_bank || '-',
            norek: String(s.crew?.no_rekening || '-'),
            atas_nama: s.crew?.nama_pemilik_rekening || s.crew?.nama || '-',
        };
        if (showArmadaCol) {
            rowValues.armada = s.crew?.armada ? s.crew.armada.nama || s.crew.armada.kode : 'HO';
        }
        if (hasAnyOpr) {
            rowValues.tunj_opr = item.fullTunjOpr;
        }

        let extraFullSum = 0;
        extraPendapatanCols.forEach((name, eIdx) => {
            const v = item.fullExtra[name] || 0;
            rowValues[`extra_tunj_${eIdx}`] = v;
            extraFullSum += v;
        });

        const fullT30 = item.fullTunjProyek + extraFullSum;
        const fullTotal = fullT30 + item.fullTunjOpr;
        const rateT30 = fullT30 / 30;
        const rateOpr = item.fullTunjOpr / 25;
        const rateHarianVal = rateT30 + rateOpr;
        const diterimaVal = Math.round(rateT30 * item.daysNum) + Math.round(rateOpr * item.daysOprNum);

        const firstTunjL = colLetter(tunjNumericCols[0].colNum);
        const lastTunjL = colLetter(tunjNumericCols[tunjNumericCols.length - 1].colNum);

        rowValues.total_tunjangan = {
            formula: `SUM(${firstTunjL}${rowNum}:${lastTunjL}${rowNum})`,
            result: fullTotal,
        };
        if (hasAnyOpr && item.fullTunjOpr > 0) {
            rowValues.rate_harian = {
                formula: `(${totalTunjL}${rowNum}-${tunjOprL}${rowNum})/30+${tunjOprL}${rowNum}/25`,
                result: rateHarianVal,
            };
            rowValues.total_diterima = {
                formula: `ROUND(((${totalTunjL}${rowNum}-${tunjOprL}${rowNum})/30)*${item.daysNum},0)+ROUND((${tunjOprL}${rowNum}/25)*${item.daysOprNum},0)`,
                result: diterimaVal,
            };
        } else {
            rowValues.rate_harian = {
                formula: `${totalTunjL}${rowNum}/30`,
                result: rateT30,
            };
            rowValues.total_diterima = {
                formula: `ROUND(${rateHarianL}${rowNum}*${item.daysNum},0)`,
                result: Math.round(rateT30 * item.daysNum),
            };
        }

        const excelRow = ws.addRow(rowValues);
        excelRow.height = 26;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;
            const bold = Boolean(col.key === 'nama' || col.isTotal);
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold, color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left', wrapText: col.type === 'text' };
            if (col.type === 'currency') cell.numFmt = CURRENCY_FMT;
            else if (col.key === 'nik' || col.key === 'norek') cell.numFmt = '@';
        });
    });

    const dataEndRow = dataStartRow + enriched.length - 1;
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 30;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${enriched.length} CREW)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);
        const letter = colLetter(colNum);
        if (col.type === 'currency' && !col.skipGrandTotal) {
            cell.value = { formula: `SUM(${letter}${dataStartRow}:${letter}${dataEndRow})` };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > infoEnd) {
            cell.value = '';
        }
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    autoFitColumns(ws, allCols, 7, dataStartRow, totalRowNum);
    appendSignatureBlock(ws, totalColCount, totalRowNum);

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

export async function exportUangMakanXlsx(
    items,
    filename,
    subtitleFilter = 'Semua Bulan',
    transferRecipient = null,
    transferSplitPerHari = 0
) {
    if (!items || !items.length) return;

    const fmtDmy = (v) => {
        if (!v) return '-';
        const p = String(v).slice(0, 10).split('-');
        return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : String(v);
    };

    const nextDayIso = (iso) => {
        const d = new Date(`${String(iso).slice(0, 10)}T00:00:00Z`);
        if (Number.isNaN(d.getTime())) return '';
        d.setUTCDate(d.getUTCDate() + 1);
        return d.toISOString().slice(0, 10);
    };

    // Gabungkan baris jika crew_id sama & jenis (darat/laut) sama; bedakan jika jenis berbeda
    const groupMap = new Map();
    for (const um of items) {
        const crewKey = String(um.crew_id || um.crew?.id || um.id);
        const jenisKey = um.jenis === 'laut' ? 'laut' : 'darat';
        const key = `${crewKey}__${jenisKey}`;
        if (!groupMap.has(key)) {
            groupMap.set(key, {
                crew_id: Number(um.crew_id || um.crew?.id || 0),
                crew: um.crew,
                jenis: jenisKey,
                ranges: [],
                lokasiSet: new Set(),
                tarifSet: new Set(),
                jumlah_hari: 0,
                total: 0,
                keteranganSet: new Set(),
                fallbackPeriode: um.periode?.nama || '-',
            });
        }
        const g = groupMap.get(key);
        const sIso = String(um.tanggal_mulai || '').slice(0, 10);
        const eIso = String(um.tanggal_selesai || '').slice(0, 10);
        if (sIso || eIso) {
            g.ranges.push({ start: sIso || eIso, end: eIso || sIso });
        }
        if (um.proyek_status?.nama) g.lokasiSet.add(um.proyek_status.nama);
        g.tarifSet.add(Number(um.tarif || 0));
        g.jumlah_hari += Number(um.jumlah_hari || 0);
        g.total += Number(um.total || 0);
        if (um.keterangan) g.keteranganSet.add(um.keterangan);
    }

    const mergedItems = Array.from(groupMap.values()).map((g) => {
        // Gabungkan rentang tanggal yang berurutan / tumpang tindih
        const sortedRanges = g.ranges.slice().sort((a, b) => a.start.localeCompare(b.start));
        const coalesced = [];
        for (const r of sortedRanges) {
            const last = coalesced[coalesced.length - 1];
            if (last && (r.start <= last.end || r.start === nextDayIso(last.end))) {
                if (r.end > last.end) last.end = r.end;
            } else {
                coalesced.push({ ...r });
            }
        }
        const rentangLabel = coalesced.length
            ? coalesced.map((r) => `${fmtDmy(r.start)} s/d ${fmtDmy(r.end)}`).join(', ')
            : g.fallbackPeriode;

        const tarifList = Array.from(g.tarifSet);
        const sameTarif = tarifList.length === 1;
        const resolvedTarif = sameTarif
            ? tarifList[0]
            : g.jumlah_hari > 0
                ? Math.round(g.total / g.jumlah_hari)
                : 0;

        return {
            crew_id: g.crew_id,
            crew: g.crew,
            jenis: g.jenis,
            rentang: rentangLabel,
            lokasi: Array.from(g.lokasiSet).join(', ') || '-',
            tarif: resolvedTarif,
            sameTarif,
            jumlah_hari: g.jumlah_hari,
            total: g.total,
            keterangan: Array.from(g.keteranganSet).join('; ') || '-',
        };
    });

    const sortedItems = mergedItems.sort((a, b) => {
        const armA = a.crew?.armada ? a.crew.armada.nama || a.crew.armada.kode : 'ZZZ_HO';
        const armB = b.crew?.armada ? b.crew.armada.nama || b.crew.armada.kode : 'ZZZ_HO';
        const cmpArm = String(armA).localeCompare(String(armB), 'id', { numeric: true, sensitivity: 'base' });
        if (cmpArm !== 0) return cmpArm;
        const pinA = String(a.crew?.pin || '');
        const pinB = String(b.crew?.pin || '');
        const cmpPin = pinA.localeCompare(pinB, undefined, { numeric: true, sensitivity: 'base' });
        if (cmpPin !== 0) return cmpPin;
        return a.jenis.localeCompare(b.jenis);
    });

    const splitPerHari = transferRecipient ? Math.max(0, Math.round(Number(transferSplitPerHari || 0))) : 0;
    const isSplitTransfer = Boolean(transferRecipient && splitPerHari > 0);
    const recipientCrewId = Number(transferRecipient?.id || 0);
    const recipientPrimaryIdx = isSplitTransfer
        ? sortedItems.findIndex((x) => Number(x.crew_id) === recipientCrewId)
        : -1;

    const infoCols = [
        { header: 'No', key: 'no', width: 6, align: 'center', type: 'int' },
        { header: 'Periode', key: 'rentang', width: 34, minWidth: 34, align: 'center', type: 'text' },
        { header: 'NIK', key: 'nik', width: 12, minWidth: 12, align: 'center', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 28, minWidth: 26, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 24, minWidth: 22, align: 'left', type: 'text' },
        { header: 'Armada', key: 'armada', width: 18, minWidth: 15, align: 'left', type: 'text' },
    ];

    const detailCols = [
        { header: 'Jenis', key: 'jenis', width: 11, minWidth: 10, align: 'center', type: 'text' },
        { header: 'Lokasi', key: 'lokasi', width: 18, minWidth: 16, align: 'left', type: 'text' },
        { header: 'Tarif / Hari (Rp)', key: 'tarif', width: 18, minWidth: 16, align: 'right', type: 'currency' },
        { header: 'Jumlah Hari', key: 'hari', width: 14, minWidth: 13, align: 'center', type: 'int' },
        { header: 'Total Uang Makan (Rp)', key: 'total', width: 22, minWidth: 20, align: 'right', type: 'currency', isTotal: !isSplitTransfer },
        ...(isSplitTransfer
            ? [
                  {
                      header: `Titipan ke\n${transferRecipient.nama || 'Penerima'} (Rp)`,
                      key: 'titipan',
                      width: 26,
                      minWidth: 24,
                      align: 'right',
                      type: 'currency',
                  },
                  {
                      header: 'Total Transfer (Rp)',
                      key: 'total_transfer',
                      width: 22,
                      minWidth: 20,
                      align: 'right',
                      type: 'currency',
                      isTotal: true,
                  },
              ]
            : []),
    ];

    const bankCols = [
        { header: 'Bank', key: 'bank', width: 14, minWidth: 12, align: 'left', type: 'text', isBank: true },
        { header: 'No. Rekening', key: 'norek', width: 24, minWidth: 22, align: 'left', type: 'text', isBank: true },
        { header: 'Nama Pemilik Rekening', key: 'atas_nama', width: 30, minWidth: 28, align: 'left', type: 'text', isBank: true },
    ];

    const allCols = [...infoCols, ...detailCols, ...bankCols];
    const totalColCount = allCols.length;
    const infoEnd = infoCols.length;
    const detailStart = infoEnd + 1;
    const detailEnd = infoEnd + detailCols.length;
    const bankStart = detailEnd + 1;

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Rekap Uang Makan', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9,
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Title (tanpa warna latar agar hemat tinta)
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'REKAP UANG MAKAN CREW';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 34;

    // Row 2: Subtitle
    ws.mergeCells(2, 1, 2, totalColCount);
    const subCell = ws.getCell(2, 1);
    subCell.value = `Filter: ${subtitleFilter}   |   Jumlah Data: ${sortedItems.length}   |   Dicetak: ${formatNow()}`;
    subCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    subCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 22;

    ws.getRow(3).height = 8;

    // Row 4: Section Group Header
    ws.getRow(4).height = 28;
    const groups = [
        { start: 1, end: infoEnd, label: 'DATA CREW' },
        { start: detailStart, end: detailEnd, label: 'RINCIAN UANG MAKAN' },
        { start: bankStart, end: totalColCount, label: 'DATA REKENING TRANSFER' },
    ];
    for (const grp of groups) {
        ws.mergeCells(4, grp.start, 4, grp.end);
        const cell = ws.getCell(4, grp.start);
        cell.value = grp.label;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(4, c).border = HEADER_BORDER;
        }
    }

    // Row 5: Column Headers
    const headerRow = ws.getRow(5);
    headerRow.height = isSplitTransfer ? 56 : 44;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = headerRow.getCell(cNum);
        cell.value = col.header;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const tarifColL = colLetter(allCols.findIndex((c) => c.key === 'tarif') + 1);
    const hariColL = colLetter(allCols.findIndex((c) => c.key === 'hari') + 1);
    const totalColL = colLetter(allCols.findIndex((c) => c.key === 'total') + 1);
    const titipanColIdx = allCols.findIndex((c) => c.key === 'titipan') + 1;
    const titipanColL = titipanColIdx > 0 ? colLetter(titipanColIdx) : '';
    const totalTransferColIdx = allCols.findIndex((c) => c.key === 'total_transfer') + 1;
    const totalTransferColL = totalTransferColIdx > 0 ? colLetter(totalTransferColIdx) : '';

    const dataStartRow = 6;
    const dataEndRow = dataStartRow + sortedItems.length - 1;

    // Precompute total pooled uang makan (tarif - splitPerHari) * hari from all non-recipient crews
    let totalTitipanPool = 0;
    const nonRecipientRowNums = [];
    if (isSplitTransfer) {
        sortedItems.forEach((um, idx) => {
            if (Number(um.crew_id) !== recipientCrewId) {
                const sisaTarif = Math.max(0, Number(um.tarif || 0) - splitPerHari);
                totalTitipanPool += Math.round(sisaTarif * Number(um.jumlah_hari || 0));
                nonRecipientRowNums.push(dataStartRow + idx);
            }
        });
    }

    let grandHari = 0;
    let grandTotalUangMakan = 0;
    let grandTitipan = 0;
    let grandTotalTransfer = 0;

    sortedItems.forEach((um, idx) => {
        const rowNum = dataStartRow + idx;
        const armadaLabel = um.crew?.armada ? (um.crew.armada.nama || um.crew.armada.kode) : 'Rumah / HO';
        const useSingleRecipientBank = Boolean(transferRecipient && !isSplitTransfer);

        const bankVal = useSingleRecipientBank ? (transferRecipient.nama_bank || '-') : (um.crew?.nama_bank || '-');
        const norekVal = useSingleRecipientBank ? String(transferRecipient.no_rekening || '-') : String(um.crew?.no_rekening || '-');
        const atasNamaVal = useSingleRecipientBank
            ? (transferRecipient.nama_pemilik_rekening || transferRecipient.nama || '-')
            : (um.crew?.nama_pemilik_rekening || um.crew?.nama || '-');

        const isNonRecipientSplit = isSplitTransfer && Number(um.crew_id) !== recipientCrewId;
        const displayTarif = isNonRecipientSplit
            ? Math.max(0, Number(um.tarif || 0) - splitPerHari)
            : Number(um.tarif || 0);
        const displayTotal = isNonRecipientSplit
            ? Math.round(displayTarif * Number(um.jumlah_hari || 0))
            : Number(um.total || 0);

        grandHari += Number(um.jumlah_hari || 0);
        grandTotalUangMakan += displayTotal;

        const rowObj = {
            no: idx + 1,
            rentang: um.rentang,
            nik: String(um.crew?.pin || '-'),
            nama: um.crew?.nama || '-',
            jabatan: String(um.crew?.jabatan?.nama || '-').toUpperCase(),
            armada: armadaLabel,
            bank: bankVal,
            norek: norekVal,
            atas_nama: atasNamaVal,
            jenis: um.jenis === 'laut' ? 'Laut' : 'Darat',
            lokasi: um.lokasi,
            tarif: displayTarif,
            hari: Number(um.jumlah_hari || 0),
            total: um.sameTarif || isNonRecipientSplit
                ? {
                      formula: `${tarifColL}${rowNum}*${hariColL}${rowNum}`,
                      result: displayTotal,
                  }
                : displayTotal,
            keterangan: um.keterangan || '-',
        };

        if (isSplitTransfer) {
            if (isNonRecipientSplit) {
                const effCashPerHari = Math.min(Number(um.tarif || 0), splitPerHari);
                const crewTransferAmt = Math.round(effCashPerHari * Number(um.jumlah_hari || 0));
                rowObj.titipan = '';
                rowObj.total_transfer = {
                    formula: `${effCashPerHari}*${hariColL}${rowNum}`,
                    result: crewTransferAmt,
                };
                grandTotalTransfer += crewTransferAmt;
            } else if (idx === recipientPrimaryIdx) {
                const sumRefs = nonRecipientRowNums.map((r) => `${totalColL}${r}`).join('+');
                rowObj.titipan = sumRefs
                    ? {
                          formula: sumRefs,
                          result: totalTitipanPool,
                      }
                    : 0;
                rowObj.total_transfer = {
                    formula: `${totalColL}${rowNum}+${titipanColL}${rowNum}`,
                    result: displayTotal + totalTitipanPool,
                };
                grandTitipan += totalTitipanPool;
                grandTotalTransfer += displayTotal + totalTitipanPool;
            } else {
                rowObj.titipan = '';
                rowObj.total_transfer = {
                    formula: `${totalColL}${rowNum}`,
                    result: displayTotal,
                };
                grandTotalTransfer += displayTotal;
            }
        }

        const excelRow = ws.addRow(rowObj);
        excelRow.height = 34;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;

            const bold = Boolean(col.key === 'nama' || col.isTotal);
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold, color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left', wrapText: col.type === 'text' };

            if (col.type === 'currency') {
                cell.numFmt = CURRENCY_FMT;
            } else if (col.key === 'nik' || col.key === 'norek') {
                cell.numFmt = '@';
            }
        });
    });

    if (transferRecipient && !isSplitTransfer && sortedItems.length > 1) {
        const bankColIdx = allCols.findIndex((c) => c.key === 'bank') + 1;
        const norekColIdx = allCols.findIndex((c) => c.key === 'norek') + 1;
        const atasNamaColIdx = allCols.findIndex((c) => c.key === 'atas_nama') + 1;
        [bankColIdx, norekColIdx, atasNamaColIdx].forEach((colNum) => {
            if (colNum > 0) {
                ws.mergeCells(dataStartRow, colNum, dataEndRow, colNum);
                const topCell = ws.getCell(dataStartRow, colNum);
                topCell.alignment = { vertical: 'middle', horizontal: colNum === bankColIdx ? 'center' : 'left', wrapText: true };
            }
        });
    }
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 30;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${sortedItems.length} DATA)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);

        if (col.key === 'hari') {
            cell.value = { formula: `SUM(${hariColL}${dataStartRow}:${hariColL}${dataEndRow})`, result: grandHari };
        } else if (col.key === 'total') {
            cell.value = { formula: `SUM(${totalColL}${dataStartRow}:${totalColL}${dataEndRow})`, result: grandTotalUangMakan };
            cell.numFmt = CURRENCY_FMT;
        } else if (col.key === 'titipan') {
            cell.value = { formula: `SUM(${titipanColL}${dataStartRow}:${titipanColL}${dataEndRow})`, result: grandTitipan };
            cell.numFmt = CURRENCY_FMT;
        } else if (col.key === 'total_transfer') {
            cell.value = { formula: `SUM(${totalTransferColL}${dataStartRow}:${totalTransferColL}${dataEndRow})`, result: grandTotalTransfer };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > infoEnd) {
            cell.value = '';
        }

        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    autoFitColumns(ws, allCols, 5, dataStartRow, totalRowNum);
    appendSignatureBlock(ws, totalColCount, totalRowNum);

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

export async function exportResignSettlementXlsx(items, filename, subtitleInfo = '') {
    if (!items || !items.length) return;

    const formatTanggalId = (dateStr) => {
        if (!dateStr) return '-';
        const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return String(dateStr);
        return `${m[3]}-${m[2]}-${m[1]}`;
    };

    // Parse each settlement row identically to Rekap Gaji Crew
    let hasPengurangLain = false;
    const parsedRows = items.map((s) => {
        const pend = s.details?.pendapatan || [];
        const peng = s.details?.pengurang || [];

        let hariKerjaLabel = `${Number(s.hari_kerja || 0)}/30 hr`;
        let daysNum = Number(s.hari_kerja || 0);
        let upahHarian = 0;

        for (const d of pend) {
            const label = String(d.komponen || '').trim();
            const nom = Number(d.nominal || 0);
            if (/^Upah Harian/i.test(label)) {
                upahHarian += nom;
                const match = label.match(/\(([^)]+)\)/);
                if (match) {
                    hariKerjaLabel = match[1];
                    const dm = match[1].match(/(\d+)\s*\/\s*30/);
                    if (dm) daysNum = Number(dm[1]);
                }
            }
        }

        let bpjsTk = 0;
        let bpjsKes = 0;
        let kasbon = 0;
        let klaim = 0;
        let pph = 0;
        let potLain = 0;

        for (const d of peng) {
            const label = String(d.komponen || '').trim();
            const nom = Number(d.nominal || 0);
            if (/^BPJS TK$/i.test(label)) bpjsTk += nom;
            else if (/^BPJS Kesehatan$/i.test(label)) bpjsKes += nom;
            else if (/Kasbon/i.test(label)) kasbon += nom;
            else if (/Klaim/i.test(label)) klaim += nom;
            else if (/^PPh/i.test(label)) pph += nom;
            else if (nom > 0) {
                potLain += nom;
                hasPengurangLain = true;
            }
        }

        return {
            s,
            hariKerjaLabel,
            daysNum,
            upahHarian,
            bpjsTk,
            bpjsKes,
            kasbon,
            klaim,
            pph,
            potLain,
        };
    });

    // Kolom sama dengan Rekap Gaji Crew (NIK isi PIN, tanpa Periode Kerja Terakhir, Tgl Resign di posisi Armada)
    const infoCols = [
        { header: 'No', key: 'no', width: 6, align: 'center', type: 'int' },
        { header: 'NIK', key: 'nik', width: 20, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 26, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 20, align: 'left', type: 'text' },
        { header: 'Tgl Resign', key: 'tgl_resign', width: 15, align: 'center', type: 'text' },
    ];

    const pendapatanCols = [
        { header: 'Hari Kerja', key: 'hari_kerja', width: 14, align: 'center', type: 'text' },
        { header: 'Basic (Rp)', key: 'basic', width: 18, align: 'right', type: 'currency' },
        { header: 'Rate Upah Harian', key: 'rate_upah_harian', width: 18, align: 'right', type: 'currency', skipGrandTotal: true },
        { header: 'Total Pendapatan (Rp)', key: 'total_pendapatan', width: 22, align: 'right', type: 'currency', isSubtotal: 'pendapatan' },
    ];

    const pengurangCols = [
        { header: 'BPJS TK (Rp)', key: 'bpjs_tk', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'BPJS Kes (Rp)', key: 'bpjs_kes', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'Kasbon (Rp)', key: 'kasbon', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'Klaim (Rp)', key: 'klaim', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'PPh (Rp)', key: 'pph', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        ...(hasPengurangLain
            ? [{ header: 'Pot. Lain (Rp)', key: 'pot_lain', width: 16, align: 'right', type: 'currency', sumInRow: 'pengurang' }]
            : []),
        { header: 'Total Pengurang (Rp)', key: 'total_pengurang', width: 20, align: 'right', type: 'currency', isSubtotal: 'pengurang' },
    ];

    const summaryCols = [
        { header: 'Gaji Bersih (Rp)\n(TRANSFER)', key: 'gaji_bersih', width: 22, align: 'right', type: 'currency', isNet: true },
    ];

    const bankCols = [
        { header: 'Bank', key: 'bank', width: 14, align: 'left', type: 'text', isBank: true },
        { header: 'No. Rekening', key: 'norek', width: 20, align: 'left', type: 'text', isBank: true },
        { header: 'Nama Pemilik Rekening', key: 'atas_nama', width: 26, align: 'left', type: 'text', isBank: true },
    ];

    const allCols = [...infoCols, ...pendapatanCols, ...pengurangCols, ...summaryCols, ...bankCols];
    const totalColCount = allCols.length;
    const infoEnd = infoCols.length;
    const pendStart = infoEnd + 1;
    const pendEnd = infoEnd + pendapatanCols.length;
    const pengStart = pendEnd + 1;
    const pengEnd = pendEnd + pengurangCols.length;
    const netStart = pengEnd + 1;
    const netEnd = pengEnd + summaryCols.length;
    const bankStart = netEnd + 1;

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Rekap Gaji Karyawan Resign', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9,
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Rekap Gaji
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'REKAP GAJI';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 30;

    // Row 2: Karyawan Resign
    ws.mergeCells(2, 1, 2, totalColCount);
    const subTitleCell = ws.getCell(2, 1);
    subTitleCell.value = 'KARYAWAN RESIGN';
    subTitleCell.font = { name: FONT_NAME, size: 14, bold: true, color: { argb: BLACK } };
    subTitleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 26;

    // Row 3: Metadata
    ws.mergeCells(3, 1, 3, totalColCount);
    const metaCell = ws.getCell(3, 1);
    metaCell.value = `Jumlah Crew: ${items.length}   |   Dicetak: ${formatNow()}`;
    metaCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    metaCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(3).height = 22;

    // Row 4: Spacer
    ws.getRow(4).height = 8;

    // Row 5: Section Group Header
    ws.getRow(5).height = 28;
    const groups = [
        { start: 1, end: infoEnd, label: 'DATA CREW' },
        { start: pendStart, end: pendEnd, label: 'PENDAPATAN ( + )' },
        { start: pengStart, end: pengEnd, label: 'PENGURANG ( - )' },
        { start: netStart, end: netEnd, label: 'GAJI BERSIH' },
        { start: bankStart, end: totalColCount, label: 'DATA REKENING TRANSFER' },
    ];
    for (const grp of groups) {
        if (grp.end > grp.start) {
            ws.mergeCells(5, grp.start, 5, grp.end);
        }
        const cell = ws.getCell(5, grp.start);
        cell.value = grp.label;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(5, c).border = HEADER_BORDER;
        }
    }

    // Row 6: Column Headers
    const headerRow = ws.getRow(6);
    headerRow.height = 50;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = headerRow.getCell(cNum);
        cell.value = col.header;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const basicColNum = allCols.findIndex((c) => c.key === 'basic') + 1;
    const rateUpahColNum = allCols.findIndex((c) => c.key === 'rate_upah_harian') + 1;
    const pengNumericCols = allCols
        .map((c, i) => ({ c, colNum: i + 1 }))
        .filter((x) => x.c.sumInRow === 'pengurang');
    const totalPendColNum = allCols.findIndex((c) => c.key === 'total_pendapatan') + 1;
    const totalPengColNum = allCols.findIndex((c) => c.key === 'total_pengurang') + 1;

    const dataStartRow = 7;

    parsedRows.forEach((item, idx) => {
        const rowNum = dataStartRow + idx;
        const { s, hariKerjaLabel, daysNum, upahHarian, bpjsTk, bpjsKes, kasbon, klaim, pph, potLain } = item;

        const basicVal = Number(s.crew?.gaji_pokok || 0);
        const rateHarianVal = basicVal / 30;
        const totalPendBasicOnly = upahHarian || Math.round(rateHarianVal * daysNum);
        const totalPengVal = bpjsTk + bpjsKes + kasbon + klaim + pph + potLain;

        const basicL = colLetter(basicColNum);
        const rateUpahL = colLetter(rateUpahColNum);
        const firstPengL = colLetter(pengNumericCols[0].colNum);
        const lastPengL = colLetter(pengNumericCols[pengNumericCols.length - 1].colNum);
        const totPendL = colLetter(totalPendColNum);
        const totPengL = colLetter(totalPengColNum);

        const rowValues = {
            no: idx + 1,
            nik: String(s.crew?.pin || '-'),
            nama: s.crew?.nama || '-',
            jabatan: String(s.crew?.jabatan?.nama || '-').toUpperCase(),
            tgl_resign: formatTanggalId(s.tanggal_resign),
            hari_kerja: hariKerjaLabel,
            basic: basicVal,
            rate_upah_harian: {
                formula: `${basicL}${rowNum}/30`,
                result: rateHarianVal,
            },
            total_pendapatan: {
                formula: `ROUND(${rateUpahL}${rowNum}*${daysNum},0)`,
                result: totalPendBasicOnly,
            },
            bpjs_tk: bpjsTk,
            bpjs_kes: bpjsKes,
            kasbon,
            klaim,
            pph,
            pot_lain: potLain,
            total_pengurang: {
                formula: `SUM(${firstPengL}${rowNum}:${lastPengL}${rowNum})`,
                result: totalPengVal,
            },
            gaji_bersih: {
                formula: `MAX(0,${totPendL}${rowNum}-${totPengL}${rowNum})`,
                result: Math.max(0, totalPendBasicOnly - totalPengVal),
            },
            bank: s.crew?.nama_bank || '-',
            norek: String(s.crew?.no_rekening || '-'),
            atas_nama: s.crew?.nama_pemilik_rekening || s.crew?.nama || '-',
        };

        const excelRow = ws.addRow(rowValues);
        excelRow.height = 26;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;

            const bold = Boolean(col.key === 'nama' || col.isSubtotal || col.isNet);
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold, color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left', wrapText: col.type === 'text' };

            if (col.type === 'currency') cell.numFmt = CURRENCY_FMT;
            else if (col.key === 'nik' || col.key === 'norek') cell.numFmt = '@';
        });
    });

    const dataEndRow = dataStartRow + parsedRows.length - 1;
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 30;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${parsedRows.length} CREW)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);
        const letter = colLetter(colNum);

        if (col.type === 'currency' && !col.skipGrandTotal) {
            cell.value = { formula: `SUM(${letter}${dataStartRow}:${letter}${dataEndRow})` };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > infoEnd) {
            cell.value = '';
        }

        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    autoFitColumns(ws, allCols, 6, dataStartRow, totalRowNum);
    appendSignatureBlock(ws, totalColCount, totalRowNum);

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}


export async function exportCutiDiuangkanXlsx(items, filename, lokasiLabel = 'ALL SITE PROJECT', tanggalRef = '') {
    if (!items || !items.length) return;

    const sortedItems = items.slice().sort((a, b) => {
        const kapalA = a.nama_kapal && a.nama_kapal !== '-' ? a.nama_kapal : 'ZZZ';
        const kapalB = b.nama_kapal && b.nama_kapal !== '-' ? b.nama_kapal : 'ZZZ';
        const cmpKapal = String(kapalA).localeCompare(String(kapalB), 'id', { numeric: true, sensitivity: 'base' });
        if (cmpKapal !== 0) return cmpKapal;
        return String(a.pin || '').localeCompare(String(b.pin || ''), undefined, { numeric: true, sensitivity: 'base' });
    });

    const formatTanggalId = (dateStr) => {
        if (!dateStr) return '-';
        const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return String(dateStr);
        return `${m[3]}-${m[2]}-${m[1]}`;
    };

    const allCols = [
        { header: 'NO', key: 'no', width: 6, align: 'center', type: 'int' },
        { header: 'PIN', key: 'pin', width: 12, align: 'center', type: 'text' },
        { header: 'Nama Lengkap', key: 'nama', width: 30, minWidth: 28, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 22, align: 'left', type: 'text' },
        { header: 'Nama Kapal', key: 'nama_kapal', width: 18, align: 'left', type: 'text' },
        { header: 'Tgl Join', key: 'tgl_join', width: 15, align: 'center', type: 'text' },
        { header: 'Jatuh Tempo Cuti', key: 'jatuh_tempo_cuti', width: 16, align: 'center', type: 'text' },
        { header: 'Jatuh Tempo Cuti Terakhir', key: 'jatuh_tempo_cuti_terakhir', width: 17, align: 'center', type: 'text' },
        { header: 'Lama Layar\n(Bulan)', key: 'lama_layar', width: 14, align: 'center', type: 'text' },
        { header: 'Lama Standby', key: 'lama_standby', width: 18, minWidth: 16, align: 'center', type: 'text' },
        { header: 'Hak Cuti', key: 'hak_cuti', width: 11, align: 'center', type: 'int', inGroup: true },
        { header: 'Extra Cuti', key: 'extra_cuti_hari', width: 11, align: 'center', type: 'int', inGroup: true },
        { header: 'Total\n(A)', key: 'total_cuti', width: 11, align: 'center', type: 'int' },
        { header: 'Upah Basic', key: 'upah_basic', width: 18, align: 'right', type: 'currency', sumGrandTotal: true },
        { header: 'Upah Harian\n(B)', key: 'upah_harian', width: 16, align: 'right', type: 'currency', skipGrandTotal: true },
        { header: 'Cuti yang\nDiuangkan\n(BxA)', key: 'cuti_diuangkan_bxa', width: 19, align: 'right', type: 'currency', isBold: true, sumGrandTotal: true },
        { header: 'Extra Cuti\n(C)', key: 'extra_cuti_nominal', width: 17, align: 'right', type: 'currency', sumGrandTotal: true },
        { header: 'Total\nTransfer\n(BxA)+(C)', key: 'total_transfer', width: 20, align: 'right', type: 'currency', isTotal: true, sumGrandTotal: true },
        { header: 'No Rekening', key: 'no_rekening', width: 22, align: 'left', type: 'text' },
        { header: 'Bank', key: 'bank', width: 13, align: 'center', type: 'text' },
        { header: 'Nama Rekening', key: 'nama_rekening', width: 30, minWidth: 28, align: 'left', type: 'text' },
    ];

    const totalColCount = allCols.length;
    const hakCutiColNum = allCols.findIndex((c) => c.key === 'hak_cuti') + 1;
    const extraHariColNum = allCols.findIndex((c) => c.key === 'extra_cuti_hari') + 1;
    const totalCutiColNum = allCols.findIndex((c) => c.key === 'total_cuti') + 1;
    const basicColNum = allCols.findIndex((c) => c.key === 'upah_basic') + 1;
    const harianColNum = allCols.findIndex((c) => c.key === 'upah_harian') + 1;
    const cutiBxaColNum = allCols.findIndex((c) => c.key === 'cuti_diuangkan_bxa') + 1;
    const extraNomColNum = allCols.findIndex((c) => c.key === 'extra_cuti_nominal') + 1;

    const hakL = colLetter(hakCutiColNum);
    const extraHariL = colLetter(extraHariColNum);
    const totalCutiL = colLetter(totalCutiColNum);
    const basicL = colLetter(basicColNum);
    const harianL = colLetter(harianColNum);
    const cutiBxaL = colLetter(cutiBxaColNum);
    const extraNomL = colLetter(extraNomColNum);

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Cuti Diuangkan', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9,
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Title
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'PENGAJUAN CUTI PROJECT YANG DIUANGKAN';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 34;

    // Row 2: Armada
    ws.mergeCells(2, 1, 2, totalColCount);
    const locCell = ws.getCell(2, 1);
    locCell.value = `ARMADA : ${lokasiLabel || 'SEMUA ARMADA'}`;
    locCell.font = { name: FONT_NAME, size: 13, bold: true, color: { argb: BLACK } };
    locCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 24;

    // Row 3: Metadata
    ws.mergeCells(3, 1, 3, totalColCount);
    const metaCell = ws.getCell(3, 1);
    const tglPart = tanggalRef ? `Tanggal Pengajuan: ${formatTanggalId(tanggalRef)}   |   ` : '';
    metaCell.value = `${tglPart}Jumlah Crew: ${items.length}   |   Dicetak: ${formatNow()}`;
    metaCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    metaCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(3).height = 22;

    // Row 4: Spacer
    ws.getRow(4).height = 8;

    // Row 5 & Row 6: Two-row header (Hak Cuti per 6 bulan merged horizontally; all others merged vertically)
    ws.getRow(5).height = 38;
    ws.getRow(6).height = 28;

    ws.mergeCells(5, hakCutiColNum, 5, extraHariColNum);
    const grpCell = ws.getCell(5, hakCutiColNum);
    grpCell.value = 'Hak Cuti (per 6 bulan)';
    grpCell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
    grpCell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
    ws.getCell(5, hakCutiColNum).border = HEADER_BORDER;
    ws.getCell(5, extraHariColNum).border = HEADER_BORDER;

    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        if (col.inGroup) {
            const subCell = ws.getCell(6, cNum);
            subCell.value = col.header;
            subCell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
            subCell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
            subCell.border = HEADER_BORDER;
        } else {
            ws.mergeCells(5, cNum, 6, cNum);
            const cell = ws.getCell(5, cNum);
            cell.value = col.header;
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
            ws.getCell(5, cNum).border = HEADER_BORDER;
            ws.getCell(6, cNum).border = HEADER_BORDER;
        }
    });

    const formatLamaStandby = (totalHari) => {
        const h = Math.max(0, Math.round(Number(totalHari || 0)));
        if (h < 30) return `${h} Hari`;
        const bulan = Math.floor(h / 30);
        const sisaHari = h % 30;
        return sisaHari > 0 ? `${bulan} Bulan ${sisaHari} Hari` : `${bulan} Bulan`;
    };

    const dataStartRow = 7;

    sortedItems.forEach((item, idx) => {
        const rowNum = dataStartRow + idx;
        const hak = Number(item.hak_cuti ?? 6);
        const extraHari = Number(item.extra_cuti_hari ?? 0);
        const totalHari = hak + extraHari;
        const basicVal = Number(item.upah_basic || 0);
        const harianVal = basicVal / 30;
        const cutiBxaVal = Math.round(harianVal * totalHari);
        const extraNom = Number(item.extra_cuti_nominal || 0);
        const totalTransferVal = cutiBxaVal + extraNom;
        const standbyHari = Number(item.lama_standby_hari || 0);

        const excelRow = ws.addRow({
            no: idx + 1,
            pin: String(item.pin || '-'),
            nama: item.nama || '-',
            jabatan: String(item.jabatan || '-').toUpperCase(),
            nama_kapal: item.nama_kapal || '-',
            tgl_join: formatTanggalId(item.tgl_join),
            jatuh_tempo_cuti: formatTanggalId(item.jatuh_tempo_cuti),
            jatuh_tempo_cuti_terakhir:
                item.jatuh_tempo_cuti_terakhir &&
                (!(item.tanggal_pengajuan || tanggalRef) || item.jatuh_tempo_cuti_terakhir <= (item.tanggal_pengajuan || tanggalRef))
                    ? formatTanggalId(item.jatuh_tempo_cuti_terakhir)
                    : '-',
            lama_layar: `${Number(item.lama_layar_bulan || 0)} Bulan`,
            lama_standby: formatLamaStandby(standbyHari),
            hak_cuti: hak,
            extra_cuti_hari: extraHari,
            total_cuti: {
                formula: `${hakL}${rowNum}+${extraHariL}${rowNum}`,
                result: totalHari,
            },
            upah_basic: basicVal,
            upah_harian: {
                formula: `${basicL}${rowNum}/30`,
                result: harianVal,
            },
            cuti_diuangkan_bxa: {
                formula: `ROUND(${harianL}${rowNum}*${totalCutiL}${rowNum},0)`,
                result: cutiBxaVal,
            },
            extra_cuti_nominal: extraNom,
            total_transfer: {
                formula: `${cutiBxaL}${rowNum}+${extraNomL}${rowNum}`,
                result: totalTransferVal,
            },
            no_rekening: String(item.no_rekening || '-'),
            bank: item.nama_bank || '-',
            nama_rekening: item.nama_pemilik_rekening || item.nama || '-',
        });
        excelRow.height = 32;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;
            const bold = Boolean(col.key === 'nama' || col.key === 'total_cuti' || col.isBold || col.isTotal);
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold, color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left', wrapText: col.type === 'text' };
            if (col.type === 'currency') cell.numFmt = CURRENCY_FMT;
            else if (col.key === 'pin' || col.key === 'no_rekening') cell.numFmt = '@';
        });
    });

    const dataEndRow = dataStartRow + sortedItems.length - 1;
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 30;

    ws.mergeCells(totalRowNum, 1, totalRowNum, 5);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${items.length} CREW)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);
        const letter = colLetter(colNum);

        if (col.sumGrandTotal) {
            cell.value = { formula: `SUM(${letter}${dataStartRow}:${letter}${dataEndRow})` };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > 5) {
            cell.value = '';
        }

        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= 5 ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    autoFitColumns(ws, allCols, 6, dataStartRow, totalRowNum);
    appendSignatureBlock(ws, totalColCount, totalRowNum);

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}


export async function exportMasterCrewXlsx(crewList, filename = 'master-data-crew.xlsx', includeSensitive = false) {
    if (!crewList || !crewList.length) return;

    const sortedCrews = crewList.slice().sort((a, b) => {
        const armA = a.armada_nama || a.armada_kode || 'ZZZ_HO';
        const armB = b.armada_nama || b.armada_kode || 'ZZZ_HO';
        const cmpArm = String(armA).localeCompare(String(armB), 'id', { numeric: true, sensitivity: 'base' });
        if (cmpArm !== 0) return cmpArm;
        return String(a.pin || '').localeCompare(String(b.pin || ''), undefined, { numeric: true, sensitivity: 'base' });
    });

    const formatTanggalId = (dateStr) => {
        if (!dateStr) return '-';
        const m = String(dateStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return String(dateStr);
        return `${m[3]}-${m[2]}-${m[1]}`;
    };

    const allCols = [
        { header: 'No', key: 'no', width: 6, align: 'center', type: 'int' },
        { header: 'PIN', key: 'pin', width: 12, align: 'center', type: 'text' },
        { header: 'NIK', key: 'nik', width: 22, align: 'left', type: 'text' },
        { header: 'Nama Karyawan', key: 'nama', width: 28, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 22, align: 'left', type: 'text' },
        { header: 'Armada', key: 'armada', width: 20, align: 'left', type: 'text' },
        { header: 'Tgl Join', key: 'tgl_join', width: 15, align: 'center', type: 'text' },
        { header: 'Tempat Lahir', key: 'tempat_lahir', width: 16, align: 'left', type: 'text' },
        { header: 'Tgl Lahir', key: 'tgl_lahir', width: 15, align: 'center', type: 'text' },
        { header: 'Jenis Kelamin', key: 'jenis_kelamin', width: 14, align: 'center', type: 'text' },
        { header: 'Agama', key: 'agama', width: 13, align: 'center', type: 'text' },
        { header: 'Pendidikan Terakhir', key: 'pendidikan_terakhir', width: 18, align: 'left', type: 'text' },
        { header: 'No HP', key: 'no_hp', width: 17, align: 'left', type: 'text' },
        { header: 'Alamat', key: 'alamat', width: 32, align: 'left', type: 'text' },
        { header: 'Status Pernikahan', key: 'status_pernikahan', width: 16, align: 'center', type: 'text' },
        { header: 'Istri/Suami', key: 'nama_pasangan', width: 22, align: 'left', type: 'text' },
        { header: 'Anak 1', key: 'anak_1', width: 20, align: 'left', type: 'text' },
        { header: 'Anak 2', key: 'anak_2', width: 20, align: 'left', type: 'text' },
        { header: 'Anak 3', key: 'anak_3', width: 20, align: 'left', type: 'text' },
        { header: 'Anak 4', key: 'anak_4', width: 20, align: 'left', type: 'text' },
        { header: 'Anak 5', key: 'anak_5', width: 20, align: 'left', type: 'text' },
        { header: 'Status Pajak', key: 'status_pajak', width: 13, align: 'center', type: 'text' },
        { header: 'Kontak Emergency', key: 'kontak_emergency', width: 17, align: 'left', type: 'text' },
        { header: 'Nama Kontak Emergency', key: 'nama_kontak_emergency', width: 22, align: 'left', type: 'text' },
        { header: 'Hubungan dgn Karyawan', key: 'hubungan_emergency', width: 18, align: 'left', type: 'text' },
        { header: 'No BPJS TK', key: 'no_bpjs_tk', width: 18, align: 'left', type: 'text' },
        { header: 'No BPJS Kes', key: 'no_bpjs_kes', width: 18, align: 'left', type: 'text' },
        { header: 'Kode BPJS TK', key: 'kode_bpjs_tk', width: 16, align: 'left', type: 'text' },
        { header: 'Nama Bank', key: 'nama_bank', width: 14, align: 'center', type: 'text' },
        { header: 'Nomor Rekening', key: 'no_rekening', width: 22, align: 'left', type: 'text' },
        { header: 'Nama Pemilik Rekening', key: 'nama_pemilik_rekening', width: 28, align: 'left', type: 'text' },
        ...(includeSensitive
            ? [
                  { header: 'Gaji Pokok (Rp)', key: 'gaji_pokok', width: 18, align: 'right', type: 'currency' },
                  { header: 'PPh (Rp)', key: 'pph', width: 15, align: 'right', type: 'currency' },
              ]
            : []),
        { header: 'Status Kerja', key: 'status', width: 18, align: 'center', type: 'text' },
    ];

    const totalColCount = allCols.length;
    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Master Crew', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9,
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Title
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'MASTER DATA CREW';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 34;

    // Row 2: Metadata
    ws.mergeCells(2, 1, 2, totalColCount);
    const metaCell = ws.getCell(2, 1);
    metaCell.value = `Jumlah Crew: ${crewList.length}   |   Dicetak: ${formatNow()}`;
    metaCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    metaCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 22;

    // Row 3: Spacer
    ws.getRow(3).height = 8;

    // Row 4: Header
    const headerRow = ws.getRow(4);
    headerRow.height = 40;
    allCols.forEach((col, idx) => {
        const cell = headerRow.getCell(idx + 1);
        cell.value = col.header;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const dataStartRow = 5;

    sortedCrews.forEach((c, idx) => {
        const statusText = c.is_active
            ? 'Aktif'
            : c.tgl_resign
                ? `Resign (${formatTanggalId(c.tgl_resign)})`
                : 'Not Recruited';

        const rowValues = {
            no: idx + 1,
            pin: String(c.pin || '-'),
            nik: String(c.nik || '-'),
            nama: c.nama || '-',
            jabatan: String(c.jabatan || '-').toUpperCase(),
            armada: c.armada_nama || c.armada_kode || 'Rumah / HO',
            tgl_join: formatTanggalId(c.tgl_hired),
            tempat_lahir: c.tempat_lahir || '-',
            tgl_lahir: formatTanggalId(c.tgl_lahir),
            jenis_kelamin: c.jenis_kelamin || '-',
            agama: c.agama || '-',
            pendidikan_terakhir: c.pendidikan_terakhir || '-',
            no_hp: String(c.no_hp || '-'),
            alamat: c.alamat || '-',
            status_pernikahan: c.status_pernikahan || '-',
            nama_pasangan: c.nama_pasangan || '-',
            anak_1: c.anak_1 || '-',
            anak_2: c.anak_2 || '-',
            anak_3: c.anak_3 || '-',
            anak_4: c.anak_4 || '-',
            anak_5: c.anak_5 || '-',
            status_pajak: c.status_pajak || '-',
            kontak_emergency: String(c.kontak_emergency || '-'),
            nama_kontak_emergency: c.nama_kontak_emergency || '-',
            hubungan_emergency: c.hubungan_emergency || '-',
            no_bpjs_tk: String(c.no_bpjs_tk || '-'),
            no_bpjs_kes: String(c.no_bpjs_kes || '-'),
            kode_bpjs_tk: String(c.kode_bpjs_tk || '-'),
            nama_bank: c.nama_bank || '-',
            no_rekening: String(c.no_rekening || '-'),
            nama_pemilik_rekening: c.nama_pemilik_rekening || '-',
            status: statusText,
        };
        if (includeSensitive) {
            rowValues.gaji_pokok = Number(c.gaji_pokok || 0);
            rowValues.pph = Number(c.pph || 0);
        }

        const excelRow = ws.addRow(rowValues);
        excelRow.height = 26;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: col.key === 'nama', color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left', wrapText: col.type === 'text' };
            if (col.type === 'currency') cell.numFmt = CURRENCY_FMT;
            else if (['pin', 'nik', 'no_rekening', 'no_hp', 'kontak_emergency', 'no_bpjs_tk', 'no_bpjs_kes', 'kode_bpjs_tk'].includes(col.key)) {
                cell.numFmt = '@';
            }
        });
    });

    const dataEndRow = dataStartRow + crewList.length - 1;
    autoFitColumns(ws, allCols, 4, dataStartRow, dataEndRow + 1);

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}


export async function exportMasterTunjanganXlsx(crewSettingsList, filename = 'Daftar_Tunjangan_Crew.xlsx') {
    if (!crewSettingsList || !crewSettingsList.length) return;

    const sorted = crewSettingsList.slice().sort((a, b) => {
        const armA = a.armada_nama || a.armada_kode || 'ZZZ_HO';
        const armB = b.armada_nama || b.armada_kode || 'ZZZ_HO';
        const cmpArm = String(armA).localeCompare(String(armB), 'id', { numeric: true, sensitivity: 'base' });
        if (cmpArm !== 0) return cmpArm;
        return String(a.pin || '').localeCompare(String(b.pin || ''), undefined, { numeric: true, sensitivity: 'base' });
    });

    const hasAnyOpr = sorted.some((c) => Number(c.tunjangan_opr || 0) > 0);
    const extraNamesSet = new Set();
    for (const c of sorted) {
        for (const t of (c.tunjangan_tambahan || []).filter((x) => x.is_active !== false && Number(x.nominal || 0) > 0)) {
            const nm = formatTunjanganTitleCase(t.nama);
            if (nm) extraNamesSet.add(nm);
        }
    }
    const extraCols = Array.from(extraNamesSet);

    const infoCols = [
        { header: 'No', key: 'no', width: 5, align: 'center', type: 'int' },
        { header: 'PIN', key: 'pin', width: 12, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 26, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 18, align: 'left', type: 'text' },
        { header: 'Armada', key: 'armada', width: 18, align: 'left', type: 'text' },
    ];

    const tunjCols = [
        { header: 'Tunj. Proyek (Rp)', key: 'tunj_proyek', width: 18, align: 'right', type: 'currency', sumInRow: 'tunj' },
        ...(hasAnyOpr
            ? [{ header: 'Tunj. OPR (T25) (Rp)', key: 'tunj_opr', width: 18, align: 'right', type: 'currency', sumInRow: 'tunj' }]
            : []),
        ...extraCols.map((nm, idx) => ({
            header: `${nm} (Rp)`,
            key: `extra_${idx}`,
            extraName: nm,
            width: Math.max(17, Math.min(25, nm.length + 6)),
            align: 'right',
            type: 'currency',
            sumInRow: 'tunj',
        })),
        { header: 'Total Tunjangan (Rp)', key: 'total_tunjangan', width: 19, align: 'right', type: 'currency', isTotal: true },
    ];

    const allCols = [...infoCols, ...tunjCols];
    const totalColCount = allCols.length;
    const infoEnd = infoCols.length;

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Daftar Tunjangan Crew', {
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9,
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'DAFTAR MASTER TUNJANGAN CREW';
    titleCell.font = { name: FONT_NAME, size: 18, bold: true, color: { argb: BLACK } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(1).height = 34;

    ws.mergeCells(2, 1, 2, totalColCount);
    const metaCell = ws.getCell(2, 1);
    metaCell.value = `Jumlah Crew: ${sorted.length}   |   Dicetak: ${formatNow()}`;
    metaCell.font = { name: FONT_NAME, size: 11, italic: true, color: { argb: BLACK } };
    metaCell.alignment = { vertical: 'middle', horizontal: 'center' };
    ws.getRow(2).height = 22;

    ws.getRow(3).height = 8;

    const headerRow = ws.getRow(4);
    headerRow.height = 40;
    allCols.forEach((col, idx) => {
        const cell = headerRow.getCell(idx + 1);
        cell.value = col.header;
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const tunjNumericCols = allCols
        .map((c, i) => ({ c, colNum: i + 1 }))
        .filter((x) => x.c.sumInRow === 'tunj');
    const firstTunjL = colLetter(tunjNumericCols[0].colNum);
    const lastTunjL = colLetter(tunjNumericCols[tunjNumericCols.length - 1].colNum);

    const dataStartRow = 5;
    sorted.forEach((c, idx) => {
        const rowNum = dataStartRow + idx;
        const tp = Number(c.tunjangan_proyek || 0);
        const topr = Number(c.tunjangan_opr || 0);
        const extraMap = {};
        for (const t of (c.tunjangan_tambahan || []).filter((x) => x.is_active !== false)) {
            const nm = formatTunjanganTitleCase(t.nama);
            const nom = Number(t.nominal || 0);
            if (nm && nom > 0) extraMap[nm] = (extraMap[nm] || 0) + nom;
        }

        const rowValues = {
            no: idx + 1,
            pin: String(c.pin || '-'),
            nama: c.nama || '-',
            jabatan: String(c.jabatan || '-').toUpperCase(),
            armada: c.armada_nama || c.armada_kode || 'HO',
            tunj_proyek: tp,
        };
        if (hasAnyOpr) rowValues.tunj_opr = topr;

        let extraSum = 0;
        extraCols.forEach((nm, eIdx) => {
            const v = extraMap[nm] || 0;
            rowValues[`extra_${eIdx}`] = v;
            extraSum += v;
        });

        rowValues.total_tunjangan = {
            formula: `SUM(${firstTunjL}${rowNum}:${lastTunjL}${rowNum})`,
            result: tp + topr + extraSum,
        };

        const excelRow = ws.addRow(rowValues);
        excelRow.height = 24;
        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;
            const bold = Boolean(col.key === 'nama' || col.isTotal);
            cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold, color: { argb: BLACK } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left', wrapText: col.type === 'text' };
            if (col.type === 'currency') cell.numFmt = CURRENCY_FMT;
            else if (col.key === 'pin') cell.numFmt = '@';
        });
    });

    const dataEndRow = dataStartRow + sorted.length - 1;
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 28;
    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${sorted.length} CREW)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);
        const letter = colLetter(colNum);
        if (col.type === 'currency') {
            cell.value = { formula: `SUM(${letter}${dataStartRow}:${letter}${dataEndRow})` };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > infoEnd) {
            cell.value = '';
        }
        cell.font = { name: FONT_NAME, size: TABLE_FONT_SIZE, bold: true, color: { argb: BLACK } };
        cell.alignment = { vertical: 'middle', horizontal: colNum <= infoEnd ? 'center' : col.align || 'right' };
        cell.border = TOTAL_BORDER;
    });

    autoFitColumns(ws, allCols, 4, dataStartRow, totalRowNum);
    appendSignatureBlock(ws, totalColCount, totalRowNum);

    const buffer = await wb.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename.endsWith('.xlsx') ? filename : `${filename}.xlsx`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
