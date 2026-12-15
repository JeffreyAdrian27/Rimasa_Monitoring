import ExcelJS from 'exceljs';

function normalizeExtraPendapatanName(komponen) {
    return String(komponen || '')
        .replace(/\s*\(\d+\/30\s*hr\)\s*$/i, '')
        .trim();
}

function parseSlipRow(slip) {
    const details = slip.details || [];
    const pendapatan = details.filter((d) => d.jenis === 'pendapatan');
    const pengurang = details.filter((d) => d.jenis === 'pengurang');

    let hariKerja = '-';
    let upahHarian = 0;
    let tunjanganProyek = 0;
    const extraPendapatan = {};
    const notes = [];

    for (const d of pendapatan) {
        const label = String(d.komponen || '').trim();
        const nom = Number(d.nominal || 0);

        if (/^Upah Harian/i.test(label)) {
            upahHarian += nom;
            const match = label.match(/\(([^)]+)\)/);
            if (match) hariKerja = match[1];
        } else if (/^Tunjangan Proyek/i.test(label)) {
            tunjanganProyek += nom;
            if (nom > 0) {
                notes.push(label.replace(/^Tunjangan Proyek\s*/i, 'Proyek '));
            }
        } else {
            const key = normalizeExtraPendapatanName(label) || 'Tunjangan Lain';
            extraPendapatan[key] = (extraPendapatan[key] || 0) + nom;
        }
    }

    let bpjsTk = 0;
    let bpjsKes = 0;
    let kasbon = 0;
    let klaim = 0;
    let potonganCuti = 0;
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
        upahHarian,
        tunjanganProyek,
        extraPendapatan,
        bpjsTk,
        bpjsKes,
        kasbon,
        klaim,
        potonganCuti,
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
    top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    right: { style: 'thin', color: { argb: 'FFCBD5E1' } },
};

const HEADER_BORDER = {
    top: { style: 'thin', color: { argb: 'FF475569' } },
    left: { style: 'thin', color: { argb: 'FF475569' } },
    bottom: { style: 'medium', color: { argb: 'FF0F172A' } },
    right: { style: 'thin', color: { argb: 'FF475569' } },
};

const TOTAL_BORDER = {
    top: { style: 'medium', color: { argb: 'FF0F172A' } },
    left: { style: 'thin', color: { argb: 'FF94A3B8' } },
    bottom: { style: 'double', color: { argb: 'FF0F172A' } },
    right: { style: 'thin', color: { argb: 'FF94A3B8' } },
};

const CURRENCY_FMT = '#,##0;-#,##0;"-"';

export async function exportRekapGajiXlsx(slipList, filename, subtitlePeriode = '') {
    if (!slipList || !slipList.length) return;

    const parsed = slipList.map(parseSlipRow);

    // Collect dynamic extra allowance column names across all exported slips
    const extraColsSet = new Set();
    let hasPengurangLain = false;
    for (const row of parsed) {
        for (const k of Object.keys(row.extraPendapatan)) {
            extraColsSet.add(k);
        }
        if (row.pengurangLain > 0) hasPengurangLain = true;
    }
    const extraPendapatanCols = Array.from(extraColsSet);

    // Build column definitions grouped by section
    const infoCols = [
        { header: 'No', key: 'no', width: 5, align: 'center', type: 'int' },
        { header: 'Periode', key: 'periode', width: 20, align: 'left', type: 'text' },
        { header: 'NIK', key: 'nik', width: 15, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 24, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 18, align: 'left', type: 'text' },
        { header: 'Armada', key: 'armada', width: 20, align: 'left', type: 'text' },
    ];

    const pendapatanCols = [
        { header: 'Hari Kerja', key: 'hari_kerja', width: 12, align: 'center', type: 'text' },
        { header: 'Upah Harian (Rp)', key: 'upah_harian', width: 17, align: 'right', type: 'currency', sumInRow: 'pendapatan' },
        { header: 'Tunj. Proyek (Rp)', key: 'tunj_proyek', width: 17, align: 'right', type: 'currency', sumInRow: 'pendapatan' },
        ...extraPendapatanCols.map((name, idx) => ({
            header: `${name} (Rp)`,
            key: `extra_pend_${idx}`,
            extraName: name,
            width: Math.max(16, Math.min(24, name.length + 6)),
            align: 'right',
            type: 'currency',
            sumInRow: 'pendapatan',
        })),
        { header: 'Total Pendapatan (Rp)', key: 'total_pendapatan', width: 19, align: 'right', type: 'currency', isSubtotal: 'pendapatan' },
    ];

    const pengurangCols = [
        { header: 'BPJS TK (Rp)', key: 'bpjs_tk', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'BPJS Kes (Rp)', key: 'bpjs_kes', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'Kasbon (Rp)', key: 'kasbon', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'Klaim (Rp)', key: 'klaim', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        { header: 'PPh (Rp)', key: 'pph', width: 14, align: 'right', type: 'currency', sumInRow: 'pengurang' },
        ...(hasPengurangLain
            ? [{ header: 'Pot. Lain (Rp)', key: 'pot_lain', width: 15, align: 'right', type: 'currency', sumInRow: 'pengurang' }]
            : []),
        { header: 'Total Pengurang (Rp)', key: 'total_pengurang', width: 19, align: 'right', type: 'currency', isSubtotal: 'pengurang' },
    ];

    const summaryCols = [
        { header: 'Gaji Bersih (Rp)', key: 'gaji_bersih', width: 20, align: 'right', type: 'currency', isNet: true },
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
        views: [{ state: 'frozen', xSplit: 4, ySplit: 5 }],
        pageSetup: {
            orientation: 'landscape',
            paperSize: 9, // A4
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0,
        },
    });

    ws.columns = allCols.map((c) => ({ key: c.key, width: c.width }));

    // Row 1: Title Banner
    ws.mergeCells(1, 1, 1, totalColCount);
    const titleCell = ws.getCell(1, 1);
    titleCell.value = 'PT RIMASA — REKAP DETAIL GAJI CREW';
    titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
    titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    ws.getRow(1).height = 30;

    // Row 2: Subtitle metadata
    const uniquePeriodes = Array.from(new Set(slipList.map((s) => s.periode?.nama).filter(Boolean)));
    const periodeText =
        subtitlePeriode ||
        (uniquePeriodes.length === 1 ? uniquePeriodes[0] : uniquePeriodes.length > 1 ? 'Beberapa Periode' : '-');
    ws.mergeCells(2, 1, 2, totalColCount);
    const subCell = ws.getCell(2, 1);
    subCell.value = `Periode: ${periodeText}   |   Jumlah Crew: ${slipList.length}   |   Dicetak: ${formatNow()}`;
    subCell.font = { name: 'Calibri', size: 10, italic: true, color: { argb: 'FF334155' } };
    subCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
    subCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    ws.getRow(2).height = 20;

    // Row 3: Spacer
    ws.getRow(3).height = 8;

    // Row 4: Section Group Header
    const groupHeaderRow = ws.getRow(4);
    groupHeaderRow.height = 24;

    const sectionGroups = [
        { start: infoStart, end: infoEnd, label: 'DATA CREW', bg: 'FF1E293B' },
        { start: pendStart, end: pendEnd, label: 'PENDAPATAN ( + )', bg: 'FF065F46' },
        { start: pengStart, end: pengEnd, label: 'PENGURANG ( - )', bg: 'FF9F1239' },
        { start: netStart, end: netEnd, label: 'GAJI BERSIH', bg: 'FF0369A1' },
        { start: bankStart, end: bankEnd, label: 'DATA REKENING TRANSFER', bg: 'FF1E293B' },
    ];

    for (const grp of sectionGroups) {
        if (grp.end > grp.start) {
            ws.mergeCells(4, grp.start, 4, grp.end);
        }
        const cell = ws.getCell(4, grp.start);
        cell.value = grp.label;
        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: grp.bg } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(4, c).border = HEADER_BORDER;
        }
    }

    // Row 5: Column Headers
    const colHeaderRow = ws.getRow(5);
    colHeaderRow.height = 28;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = colHeaderRow.getCell(cNum);
        cell.value = col.header;

        let bg = 'FF334155';
        if (cNum >= pendStart && cNum <= pendEnd) bg = col.isSubtotal ? 'FF064E3B' : 'FF047857';
        else if (cNum >= pengStart && cNum <= pengEnd) bg = col.isSubtotal ? 'FF881337' : 'FFBE123C';
        else if (cNum >= netStart && cNum <= netEnd) bg = 'FF0C4A6E';
        else if (cNum >= bankStart && cNum <= bankEnd) bg = 'FF334155';

        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    // Helper column indices for Excel formulas
    const pendNumericCols = allCols
        .map((c, i) => ({ c, colNum: i + 1 }))
        .filter((x) => x.c.sumInRow === 'pendapatan');
    const pengNumericCols = allCols
        .map((c, i) => ({ c, colNum: i + 1 }))
        .filter((x) => x.c.sumInRow === 'pengurang');
    const totalPendColNum = allCols.findIndex((c) => c.key === 'total_pendapatan') + 1;
    const totalPengColNum = allCols.findIndex((c) => c.key === 'total_pengurang') + 1;

    const dataStartRow = 6;

    // Data Rows (1 crew = 1 row)
    parsed.forEach((item, idx) => {
        const rowNum = dataStartRow + idx;
        const s = item.slip;
        const armadaLabel = s.crew?.armada ? `${s.crew.armada.kode} - ${s.crew.armada.nama}` : 'Rumah / HO';

        const rowValues = {
            no: idx + 1,
            periode: s.periode?.nama || '-',
            nik: String(s.crew?.nik || '-'),
            nama: s.crew?.nama || '-',
            jabatan: s.crew?.jabatan?.nama || '-',
            armada: armadaLabel,
            bank: s.crew?.nama_bank || '-',
            norek: String(s.crew?.no_rekening || '-'),
            atas_nama: s.crew?.nama_pemilik_rekening || s.crew?.nama || '-',
            hari_kerja: item.hariKerja,
            upah_harian: item.upahHarian,
            tunj_proyek: item.tunjanganProyek,
            bpjs_tk: item.bpjsTk,
            bpjs_kes: item.bpjsKes,
            kasbon: item.kasbon,
            klaim: item.klaim,
            pot_cuti: item.potonganCuti,
            pph: item.pph,
            pot_lain: item.pengurangLain,
            keterangan: item.notes || '-',
        };

        extraPendapatanCols.forEach((name, eIdx) => {
            rowValues[`extra_pend_${eIdx}`] = item.extraPendapatan[name] || 0;
        });

        const firstPendL = colLetter(pendNumericCols[0].colNum);
        const lastPendL = colLetter(pendNumericCols[pendNumericCols.length - 1].colNum);
        const firstPengL = colLetter(pengNumericCols[0].colNum);
        const lastPengL = colLetter(pengNumericCols[pengNumericCols.length - 1].colNum);
        const totPendL = colLetter(totalPendColNum);
        const totPengL = colLetter(totalPengColNum);

        rowValues.total_pendapatan = {
            formula: `SUM(${firstPendL}${rowNum}:${lastPendL}${rowNum})`,
            result: Number(s.total_pendapatan || 0),
        };
        rowValues.total_pengurang = {
            formula: `SUM(${firstPengL}${rowNum}:${lastPengL}${rowNum})`,
            result: Number(s.total_pengurang || 0),
        };
        rowValues.gaji_bersih = {
            formula: `MAX(0,${totPendL}${rowNum}-${totPengL}${rowNum})`,
            result: Number(s.gaji_bersih || 0),
        };

        const excelRow = ws.addRow(rowValues);
        excelRow.height = 22;

        const isZebra = idx % 2 === 1;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;

            let bg = isZebra ? 'FFF8FAFC' : 'FFFFFFFF';
            let fontColor = 'FF0F172A';
            let bold = false;

            if (col.key === 'nama') {
                bold = true;
            } else if (col.isSubtotal === 'pendapatan') {
                bg = 'FFECFDF5';
                fontColor = 'FF065F46';
                bold = true;
            } else if (col.isSubtotal === 'pengurang') {
                bg = 'FFFFF1F2';
                fontColor = 'FF9F1239';
                bold = true;
            } else if (col.isNet) {
                bg = 'FFE0F2FE';
                fontColor = 'FF0C4A6E';
                bold = true;
            } else if (col.key === 'keterangan') {
                fontColor = 'FF475569';
            }

            cell.font = { name: 'Calibri', size: 10, bold, color: { argb: fontColor } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
            cell.alignment = {
                vertical: 'middle',
                horizontal: col.align || 'left',
                wrapText: col.key === 'keterangan',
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
    totalRow.height = 26;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    const totalLabelCell = ws.getCell(totalRowNum, 1);
    totalLabelCell.value = `TOTAL KESELURUHAN (${parsed.length} CREW)`;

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

        let bg = 'FF0F172A';
        let fontColor = 'FFFFFFFF';
        if (col.isSubtotal === 'pendapatan') {
            bg = 'FF065F46';
        } else if (col.isSubtotal === 'pengurang') {
            bg = 'FF9F1239';
        } else if (col.isNet) {
            bg = 'FF0369A1';
        }

        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: fontColor } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    // AutoFilter on Column Header Row (Row 5)
    ws.autoFilter = {
        from: { row: 5, column: 1 },
        to: { row: 5, column: totalColCount },
    };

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

export async function exportUangMakanXlsx(items, filename, subtitleFilter = 'Semua Bulan') {
    if (!items || !items.length) return;

    const infoCols = [
        { header: 'No', key: 'no', width: 5, align: 'center', type: 'int' },
        { header: 'Rentang Tanggal', key: 'rentang', width: 24, align: 'center', type: 'text' },
        { header: 'NIK', key: 'nik', width: 15, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 24, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 18, align: 'left', type: 'text' },
        { header: 'Armada', key: 'armada', width: 20, align: 'left', type: 'text' },
    ];

    const detailCols = [
        { header: 'Jenis', key: 'jenis', width: 11, align: 'center', type: 'text' },
        { header: 'Lokasi', key: 'lokasi', width: 18, align: 'left', type: 'text' },
        { header: 'Tarif / Hari (Rp)', key: 'tarif', width: 16, align: 'right', type: 'currency' },
        { header: 'Jumlah Hari', key: 'hari', width: 13, align: 'center', type: 'int' },
        { header: 'Total Uang Makan (Rp)', key: 'total', width: 20, align: 'right', type: 'currency', isTotal: true },
    ];

    const bankCols = [
        { header: 'Bank', key: 'bank', width: 13, align: 'left', type: 'text', isBank: true },
        { header: 'No. Rekening', key: 'norek', width: 19, align: 'left', type: 'text', isBank: true },
        { header: 'Nama Pemilik Rekening', key: 'atas_nama', width: 24, align: 'left', type: 'text', isBank: true },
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
        views: [{ state: 'frozen', xSplit: 4, ySplit: 5 }],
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
    titleCell.value = 'PT RIMASA — REKAP UANG MAKAN CREW';
    titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
    titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    ws.getRow(1).height = 30;

    // Row 2: Subtitle
    ws.mergeCells(2, 1, 2, totalColCount);
    const subCell = ws.getCell(2, 1);
    subCell.value = `Filter: ${subtitleFilter}   |   Jumlah Data: ${items.length}   |   Dicetak: ${formatNow()}`;
    subCell.font = { name: 'Calibri', size: 10, italic: true, color: { argb: 'FF334155' } };
    subCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
    subCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    ws.getRow(2).height = 20;

    ws.getRow(3).height = 8;

    // Row 4: Section Group Header
    ws.getRow(4).height = 24;
    const groups = [
        { start: 1, end: infoEnd, label: 'DATA CREW', bg: 'FF1E293B' },
        { start: detailStart, end: detailEnd, label: 'RINCIAN UANG MAKAN', bg: 'FF065F46' },
        { start: bankStart, end: totalColCount, label: 'DATA REKENING TRANSFER', bg: 'FF1E293B' },
    ];
    for (const grp of groups) {
        ws.mergeCells(4, grp.start, 4, grp.end);
        const cell = ws.getCell(4, grp.start);
        cell.value = grp.label;
        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: grp.bg } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(4, c).border = HEADER_BORDER;
        }
    }

    // Row 5: Column Headers
    const headerRow = ws.getRow(5);
    headerRow.height = 28;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = headerRow.getCell(cNum);
        cell.value = col.header;
        const bg = cNum <= infoEnd || cNum >= bankStart ? 'FF334155' : col.isTotal ? 'FF064E3B' : 'FF047857';
        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const tarifColL = colLetter(allCols.findIndex((c) => c.key === 'tarif') + 1);
    const hariColL = colLetter(allCols.findIndex((c) => c.key === 'hari') + 1);
    const totalColL = colLetter(allCols.findIndex((c) => c.key === 'total') + 1);

    const dataStartRow = 6;

    items.forEach((um, idx) => {
        const rowNum = dataStartRow + idx;
        const armadaLabel = um.crew?.armada ? `${um.crew.armada.kode} - ${um.crew.armada.nama}` : 'Rumah / HO';
        const rentang = `${um.tanggal_mulai || '-'} s/d ${um.tanggal_selesai || '-'}`;

        const excelRow = ws.addRow({
            no: idx + 1,
            rentang,
            nik: String(um.crew?.nik || '-'),
            nama: um.crew?.nama || '-',
            jabatan: um.crew?.jabatan?.nama || '-',
            armada: armadaLabel,
            bank: um.crew?.nama_bank || '-',
            norek: String(um.crew?.no_rekening || '-'),
            atas_nama: um.crew?.nama_pemilik_rekening || um.crew?.nama || '-',
            jenis: um.jenis === 'laut' ? 'Laut' : 'Darat',
            lokasi: um.proyek_status?.nama || '-',
            tarif: Number(um.tarif || 0),
            hari: Number(um.jumlah_hari || 0),
            total: {
                formula: `${tarifColL}${rowNum}*${hariColL}${rowNum}`,
                result: Number(um.total || 0),
            },
            keterangan: um.keterangan || '-',
        });
        excelRow.height = 22;

        const isZebra = idx % 2 === 1;

        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;

            let bg = isZebra ? 'FFF8FAFC' : 'FFFFFFFF';
            let fontColor = 'FF0F172A';
            let bold = col.key === 'nama';

            if (col.isTotal) {
                bg = 'FFECFDF5';
                fontColor = 'FF065F46';
                bold = true;
            } else if (col.key === 'keterangan') {
                fontColor = 'FF475569';
            }

            cell.font = { name: 'Calibri', size: 10, bold, color: { argb: fontColor } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left' };

            if (col.type === 'currency') {
                cell.numFmt = CURRENCY_FMT;
            } else if (col.key === 'nik' || col.key === 'norek') {
                cell.numFmt = '@';
            }
        });
    });

    const dataEndRow = dataStartRow + items.length - 1;
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 26;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${items.length} DATA)`;

    allCols.forEach((col, cIdx) => {
        const colNum = cIdx + 1;
        const cell = totalRow.getCell(colNum);

        if (col.key === 'hari') {
            cell.value = { formula: `SUM(${hariColL}${dataStartRow}:${hariColL}${dataEndRow})` };
        } else if (col.key === 'total') {
            cell.value = { formula: `SUM(${totalColL}${dataStartRow}:${totalColL}${dataEndRow})` };
            cell.numFmt = CURRENCY_FMT;
        } else if (colNum > infoEnd) {
            cell.value = '';
        }

        const bg = col.isTotal ? 'FF065F46' : 'FF0F172A';
        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    ws.autoFilter = {
        from: { row: 5, column: 1 },
        to: { row: 5, column: totalColCount },
    };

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

    const infoCols = [
        { header: 'No', key: 'no', width: 5, align: 'center', type: 'int' },
        { header: 'Tgl Resign', key: 'tgl_resign', width: 13, align: 'center', type: 'text' },
        { header: 'Periode Kerja Terakhir', key: 'periode', width: 24, align: 'center', type: 'text' },
        { header: 'NIK', key: 'nik', width: 15, align: 'left', type: 'text' },
        { header: 'Nama Crew', key: 'nama', width: 24, align: 'left', type: 'text' },
        { header: 'Jabatan', key: 'jabatan', width: 18, align: 'left', type: 'text' },
        { header: 'Armada', key: 'armada', width: 20, align: 'left', type: 'text' },
    ];

    const financeCols = [
        { header: 'Hari Kerja', key: 'hari_kerja', width: 11, align: 'center', type: 'int' },
        { header: 'Total Pendapatan (Rp)', key: 'total_pendapatan', width: 20, align: 'right', type: 'currency', isPend: true },
        { header: 'BPJS TK (Rp)', key: 'bpjs_tk', width: 14, align: 'right', type: 'currency' },
        { header: 'BPJS Kes (Rp)', key: 'bpjs_kes', width: 14, align: 'right', type: 'currency' },
        { header: 'PPh (Rp)', key: 'pph', width: 14, align: 'right', type: 'currency' },
        { header: 'Pelunasan Kasbon (Rp)', key: 'kasbon', width: 19, align: 'right', type: 'currency' },
        { header: 'Pelunasan Klaim (Rp)', key: 'klaim', width: 19, align: 'right', type: 'currency' },
        { header: 'Total Pengurang (Rp)', key: 'total_pengurang', width: 20, align: 'right', type: 'currency', isPeng: true },
        { header: 'Dibayarkan ke Crew (Rp)', key: 'dibayarkan', width: 21, align: 'right', type: 'currency', isNet: true },
        { header: 'Kurang Bayar Crew (Rp)', key: 'kurang_bayar', width: 21, align: 'right', type: 'currency', isKurang: true },
        { header: 'Terbayar Langsung (Rp)', key: 'terbayar_langsung', width: 20, align: 'right', type: 'currency', isPend: true },
        { header: 'Sisa Tagihan Crew (Rp)', key: 'sisa_tagihan', width: 20, align: 'right', type: 'currency', isKurang: true },
        { header: 'Status', key: 'status', width: 15, align: 'center', type: 'text' },
    ];

    const bankCols = [
        { header: 'Bank', key: 'bank', width: 13, align: 'left', type: 'text' },
        { header: 'No. Rekening', key: 'norek', width: 19, align: 'left', type: 'text' },
        { header: 'Nama Pemilik Rekening', key: 'atas_nama', width: 24, align: 'left', type: 'text' },
    ];

    const allCols = [...infoCols, ...financeCols, ...bankCols];
    const totalColCount = allCols.length;
    const infoEnd = infoCols.length;
    const finStart = infoEnd + 1;
    const finEnd = infoEnd + financeCols.length;
    const bankStart = finEnd + 1;

    const wb = new ExcelJS.Workbook();
    wb.creator = 'Rimasa Monitoring';
    wb.created = new Date();

    const ws = wb.addWorksheet('Final Settlement Resign', {
        views: [{ state: 'frozen', xSplit: 5, ySplit: 5 }],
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
    titleCell.value = 'PT RIMASA — FINAL SETTLEMENT (CREW RESIGN)';
    titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
    titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    ws.getRow(1).height = 30;

    ws.mergeCells(2, 1, 2, totalColCount);
    const subCell = ws.getCell(2, 1);
    subCell.value = `${subtitleInfo ? `${subtitleInfo}   |   ` : ''}Jumlah Crew: ${items.length}   |   Dicetak: ${formatNow()}`;
    subCell.font = { name: 'Calibri', size: 10, italic: true, color: { argb: 'FF334155' } };
    subCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
    subCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    ws.getRow(2).height = 20;

    ws.getRow(3).height = 8;

    ws.getRow(4).height = 24;
    const groups = [
        { start: 1, end: infoEnd, label: 'DATA CREW RESIGN', bg: 'FF1E293B' },
        { start: finStart, end: finEnd, label: 'PERHITUNGAN FINAL SETTLEMENT & PELUNASAN', bg: 'FF0369A1' },
        { start: bankStart, end: totalColCount, label: 'DATA REKENING TRANSFER', bg: 'FF1E293B' },
    ];
    for (const grp of groups) {
        ws.mergeCells(4, grp.start, 4, grp.end);
        const cell = ws.getCell(4, grp.start);
        cell.value = grp.label;
        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: grp.bg } };
        cell.alignment = { vertical: 'middle', horizontal: 'center' };
        for (let c = grp.start; c <= grp.end; c++) {
            ws.getCell(4, c).border = HEADER_BORDER;
        }
    }

    const headerRow = ws.getRow(5);
    headerRow.height = 28;
    allCols.forEach((col, idx) => {
        const cNum = idx + 1;
        const cell = headerRow.getCell(cNum);
        cell.value = col.header;

        let bg = 'FF334155';
        if (col.isPend) bg = 'FF065F46';
        else if (col.isPeng || col.isKurang) bg = 'FF9F1239';
        else if (col.isNet) bg = 'FF0C4A6E';
        else if (cNum >= finStart && cNum <= finEnd) bg = 'FF0284C7';

        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
        cell.border = HEADER_BORDER;
    });

    const dataStartRow = 6;

    items.forEach((s, idx) => {
        const peng = s.details?.pengurang || [];
        let bpjsTk = 0;
        let bpjsKes = 0;
        let pph = 0;
        let kasbon = 0;
        let klaim = 0;

        for (const d of peng) {
            const label = String(d.komponen || '');
            const nom = Number(d.nominal || 0);
            if (/^BPJS TK$/i.test(label)) bpjsTk += nom;
            else if (/^BPJS Kesehatan$/i.test(label)) bpjsKes += nom;
            else if (/^PPh/i.test(label)) pph += nom;
            else if (/Kasbon/i.test(label)) kasbon += nom;
            else if (/Klaim/i.test(label)) klaim += nom;
        }

        const armadaLabel = s.crew?.armada ? `${s.crew.armada.kode} - ${s.crew.armada.nama}` : 'Rumah / HO';
        const dibayarkan = Math.max(0, Number(s.gaji_bersih || 0));
        const kurangBayar = Number(s.kurang_bayar_crew || 0);
        const terbayarLangsung = Number(s.kurang_bayar_terbayar || 0);
        const sisaTagihanVal = Math.max(0, kurangBayar - terbayarLangsung);

        const excelRow = ws.addRow({
            no: idx + 1,
            tgl_resign: s.tanggal_resign || '-',
            periode: `${s.periode_mulai || '-'} s/d ${s.periode_selesai || '-'}`,
            nik: String(s.crew?.nik || '-'),
            nama: s.crew?.nama || '-',
            jabatan: s.crew?.jabatan?.nama || '-',
            armada: armadaLabel,
            hari_kerja: Number(s.hari_kerja || 0),
            total_pendapatan: Number(s.total_pendapatan || 0),
            bpjs_tk: bpjsTk,
            bpjs_kes: bpjsKes,
            pph,
            kasbon,
            klaim,
            total_pengurang: Number(s.total_pengurang || 0),
            dibayarkan,
            kurang_bayar: kurangBayar,
            terbayar_langsung: terbayarLangsung,
            sisa_tagihan: sisaTagihanVal,
            status:
                kurangBayar > 0 && sisaTagihanVal > 0
                    ? 'Belum Lunas'
                    : s.status === 'settled'
                        ? 'Lunas / Selesai'
                        : 'Draft',
            bank: s.crew?.nama_bank || '-',
            norek: String(s.crew?.no_rekening || '-'),
            atas_nama: s.crew?.nama_pemilik_rekening || s.crew?.nama || '-',
        });
        excelRow.height = 22;

        const isZebra = idx % 2 === 1;
        allCols.forEach((col, cIdx) => {
            const cell = excelRow.getCell(cIdx + 1);
            cell.border = THIN_BORDER;

            let bg = isZebra ? 'FFF8FAFC' : 'FFFFFFFF';
            let fontColor = 'FF0F172A';
            let bold = col.key === 'nama';

            if (col.isPend) {
                bg = 'FFECFDF5';
                fontColor = 'FF065F46';
                bold = true;
            } else if (col.isPeng) {
                bg = 'FFFFF1F2';
                fontColor = 'FF9F1239';
                bold = true;
            } else if (col.isNet) {
                bg = 'FFE0F2FE';
                fontColor = 'FF0C4A6E';
                bold = true;
            } else if (col.isKurang && kurangBayar > 0) {
                bg = 'FFFFE4E6';
                fontColor = 'FFBE123C';
                bold = true;
            }

            cell.font = { name: 'Calibri', size: 10, bold, color: { argb: fontColor } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
            cell.alignment = { vertical: 'middle', horizontal: col.align || 'left' };

            if (col.type === 'currency') cell.numFmt = CURRENCY_FMT;
            else if (col.key === 'nik' || col.key === 'norek') cell.numFmt = '@';
        });
    });

    const dataEndRow = dataStartRow + items.length - 1;
    const totalRowNum = dataEndRow + 1;
    const totalRow = ws.getRow(totalRowNum);
    totalRow.height = 26;

    ws.mergeCells(totalRowNum, 1, totalRowNum, infoEnd);
    ws.getCell(totalRowNum, 1).value = `TOTAL KESELURUHAN (${items.length} CREW)`;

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

        let bg = 'FF0F172A';
        if (col.isPend) bg = 'FF065F46';
        else if (col.isPeng || col.isKurang) bg = 'FF9F1239';
        else if (col.isNet) bg = 'FF0369A1';

        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
        cell.alignment = {
            vertical: 'middle',
            horizontal: colNum <= infoEnd ? 'center' : col.align || 'right',
        };
        cell.border = TOTAL_BORDER;
    });

    ws.autoFilter = {
        from: { row: 5, column: 1 },
        to: { row: 5, column: totalColCount },
    };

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
