const MONTHS = {
    januari: 1, januar1: 1, januarl: 1, jan: 1, january: 1,
    februari: 2, februar1: 2, februarl: 2, feb: 2, pebruari: 2, february: 2,
    maret: 3, mar: 3, march: 3,
    april: 4, apr1l: 4, apr: 4,
    mei: 5, me1: 5, mel: 5, may: 5,
    juni: 6, jun1: 6, junl: 6, jun: 6, june: 6,
    juli: 7, jul1: 7, jull: 7, jul: 7, july: 7,
    agustus: 8, agust: 8, agu: 8, agt: 8, aug: 8, august: 8,
    september: 9, septembar: 9, sep: 9, sept: 9,
    oktober: 10, '0ktober': 10, okt: 10, oct: 10, october: 10,
    november: 11, novembar: 11, n0vember: 11, nopember: 11, nov: 11,
    desember: 12, desembar: 12, des: 12, dec: 12, december: 12,
};

function pad2(n) {
    return String(n).padStart(2, '0');
}

function toIsoDate(y, m, d) {
    let yi = Number(y);
    if (yi >= 0 && yi < 100) {
        yi += yi >= 80 ? 1900 : 2000;
    }
    const mi = Number(m);
    const di = Number(d);
    if (yi < 1980 || yi > 2099 || mi < 1 || mi > 12 || di < 1 || di > 31) return null;
    return `${yi}-${pad2(mi)}-${pad2(di)}`;
}

function parseMetadataFromFilename(fileName = '') {
    const base = String(fileName || '').replace(/\.[^.]+$/, '').trim();
    const out = { versi: '', berlaku_off: '', textForMatch: base };

    // Leading version like "3.3 SERTIFIKAT..." or "v3.3 ..." or "Rev 3.3"
    const verLead = base.match(/^(?:v(?:er(?:si)?)?\.?\s*)?(\d+(?:\.\d+)+)\b/i);
    const verTag = base.match(/\b(?:v(?:er(?:si)?)?|rev)\.?\s*(\d+(?:\.\d+)*)\b/i);
    if (verLead) {
        out.versi = verLead[1];
    } else if (verTag) {
        out.versi = verTag[1];
    }

    // Expiry date in filename like "(Exp.14.5.27)", "(Exp 14-05-2027)", "Exp_14.05.27"
    const expMatch = base.match(/exp(?:ired)?\.?\s*[:_\-\s]*(\d{1,2})[./\-](\d{1,2})[./\-](\d{2,4})/i);
    if (expMatch) {
        out.berlaku_off = toIsoDate(expMatch[3], expMatch[2], expMatch[1]) || '';
    }

    return out;
}

function extractAllDates(text) {
    const found = [];
    const seen = new Set();

    const pushDate = (iso, idx) => {
        if (!iso || seen.has(`${iso}@${idx}`)) return;
        seen.add(`${iso}@${idx}`);
        found.push({ iso, idx });
    };

    // 1. DD Month YYYY or DD-Month-YYYY or DDth Month YYYY (e.g. 21 Desember 2027, 05-Aug-2026, 5th March 2027)
    const monthNames = Object.keys(MONTHS).join('|');
    const reWord = new RegExp(`\\b(\\d{1,2})(?:st|nd|rd|th)?[\\s\\-/.]+(${monthNames})\\.?[\\s\\-/,]+(\\d{4})\\b`, 'gi');
    let m;
    while ((m = reWord.exec(text)) !== null) {
        const mon = MONTHS[m[2].toLowerCase()];
        pushDate(toIsoDate(m[3], mon, m[1]), m.index);
    }

    // 2. Month DD, YYYY (e.g. December 21, 2027 / March 5th, 2027)
    const reUs = new RegExp(`\\b(${monthNames})\\.?[\\s\\-]+(\\d{1,2})(?:st|nd|rd|th)?,?[\\s\\-]+(\\d{4})\\b`, 'gi');
    while ((m = reUs.exec(text)) !== null) {
        const mon = MONTHS[m[1].toLowerCase()];
        pushDate(toIsoDate(m[3], mon, m[2]), m.index);
    }

    // 3. DD-MM-YYYY or DD/MM/YYYY or DD.MM.YYYY (with optional OCR spaces around separators)
    const reDmy = /\b(\d{1,2})\s*[-/.]\s*(\d{1,2})\s*[-/.]\s*(\d{4})\b/g;
    while ((m = reDmy.exec(text)) !== null) {
        pushDate(toIsoDate(m[3], m[2], m[1]), m.index);
    }

    // 4. YYYY-MM-DD or YYYY/MM/DD
    const reIso = /\b(20\d{2}|19\d{2})\s*[-/.]\s*(\d{1,2})\s*[-/.]\s*(\d{1,2})\b/g;
    while ((m = reIso.exec(text)) !== null) {
        pushDate(toIsoDate(m[1], m[2], m[3]), m.index);
    }

    return found.sort((a, b) => a.idx - b.idx);
}

function findDateNearKeyword(text, keywordRegex, stopRegex = null) {
    const flags = keywordRegex.flags.includes('g') ? keywordRegex.flags : `${keywordRegex.flags}g`;
    const re = new RegExp(keywordRegex.source, flags);
    let match;
    while ((match = re.exec(text)) !== null) {
        const lineStart = text.lastIndexOf('\n', match.index) + 1;
        const lineEndRaw = text.indexOf('\n', match.index);
        const lineEnd = lineEndRaw === -1 ? text.length : lineEndRaw;

        // 1. Check the exact same line as the keyword
        const sameLine = text.slice(lineStart, lineEnd);
        const sameLineDates = extractAllDates(sameLine);
        if (sameLineDates.length) {
            return sameLineDates[0].iso;
        }

        // 2. Check the line immediately ABOVE the keyword (Indonesian Kemenhub forms often print values slightly above dotted lines)
        if (lineStart > 1) {
            const prevEnd = lineStart - 1;
            const prevStart = text.lastIndexOf('\n', Math.max(0, prevEnd - 1)) + 1;
            const prevLine = text.slice(prevStart, prevEnd);
            if (!stopRegex || !stopRegex.test(prevLine)) {
                const prevDates = extractAllDates(prevLine);
                if (prevDates.length) {
                    return prevDates[prevDates.length - 1].iso;
                }
            }
        }

        // 3. Check after the keyword (stopping at next section/paragraph boundary)
        let slice = text.slice(match.index, match.index + 200);
        if (stopRegex) {
            const stopMatch = stopRegex.exec(slice.slice(match[0].length));
            if (stopMatch) {
                slice = slice.slice(0, match[0].length + stopMatch.index);
            }
        }
        const dates = extractAllDates(slice);
        if (dates.length) {
            return dates[0].iso;
        }
    }
    return null;
}

const CERT_KEYWORD_MAP = [
    { match: /pas\s*besar|surat\s*laut|certificate\s*of\s*nationality/i, target: /pas\s*besar|surat\s*laut/i },
    { match: /surat\s*ukur|tonnage\s*certificate/i, target: /surat\s*ukur/i },
    { match: /garis\s*muat|load\s*line/i, target: /garis\s*muat|loadline/i },
    { match: /safe\s*manning|pengawakan\s*minimum/i, target: /safe\s*manning/i },
    { match: /keselamatan\s*konstruksi|safety\s*construction/i, target: /konstruksi/i },
    { match: /keselamatan\s*perlengkapan|safety\s*equipment/i, target: /perlengkapan/i },
    { match: /keselamatan\s*radio|safety\s*radio/i, target: /keselamatan\s*radio/i },
    { match: /anti\s*teritip|anti[-\s]*fouling/i, target: /anti\s*teritip/i },
    { match: /pencegahan\s*pencemaran|snpp|pollution\s*prevention/i, target: /snpp|pencegahan\s*pencemaran/i },
    { match: /klasifikasi\s*lambung|classification.*hull|sertifikat\s*lambung/i, target: /lambung/i },
    { match: /klasifikasi\s*mesin|classification.*machinery|sertifikat\s*mesin/i, target: /mesin/i },
    { match: /sscec|pengendalian\s*sanitasi|sanitation\s*control/i, target: /sscec|sanitasi/i },
    { match: /\bp3k\b|kotak\s*obat|medical\s*chest/i, target: /p3k/i },
    { match: /izin\s*stasiun\s*radio|\bisr\b|ship\s*station\s*license/i, target: /stasiun\s*radio|isr/i },
    { match: /penyingkiran\s*kerangka|wreck\s*removal/i, target: /kerangka/i },
    { match: /pencemaran\s*minyak\s*bahan\s*bakar|bunker\s*oil/i, target: /minyak/i },
    { match: /liferaft|rakit\s*penolong/i, target: /liferaft/i },
    { match: /fire\s*extinguish|pemadam\s*kebakaran|apar/i, target: /fire\s*extinguish/i },
    { match: /hydro\s*release|hydrostatic\s*release|\bhru\b/i, target: /hydro\s*release|hru/i },
    { match: /rencana\s*pola\s*trayek|\brpt\b/i, target: /pola\s*trayek|rpt/i },
];

export function parseMaritimeDocumentText(rawText, armadaList = [], jenisDokumenList = [], fileName = '') {
    const text = String(rawText || '').replace(/\r/g, '\n');
    // Clean dotted/underscored fill lines and common OCR O->0, l/I->1 typos next to digits
    const clean = text
        .replace(/[._]{2,}/g, ' ')
        .replace(/(?<=\d)[Oo](?=\d)/g, '0')
        .replace(/\b[Oo](?=\d)/g, '0')
        .replace(/\b(19|20)(\d)[lI|]\b/g, '$1$21')
        .replace(/\b(19|20)[lI|](\d)\b/g, '$11$2')
        .replace(/\b[lI|](\d)\s+(?=[A-Za-z]{3,})/g, '1$1 ')
        .replace(/[ \t]+/g, ' ');
    const upper = clean.toUpperCase();
    const fileMeta = parseMetadataFromFilename(fileName);

    const result = {
        armada_id: null,
        jenis_dokumen_id: null,
        versi: fileMeta.versi || '',
        no_dokumen: '',
        penerbit: '',
        berlaku_on: '',
        berlaku_off: '',
        tgl_endorse: '',
        is_permanen: false,
        raw_text: text.trim(),
    };

    // 1. Match Vessel / Armada (check both OCR text and filename)
    const norm = (s) => String(s || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
    const combinedForMatch = `${clean}\n${fileMeta.textForMatch}`;
    const textNorm = norm(combinedForMatch);
    for (const a of armadaList) {
        const nameCore = norm((a.nama || '').replace(/^(TB|TK|AB|KM|MT|MV)\s+/i, ''));
        const codeCore = norm(a.kode || '');
        if ((nameCore.length >= 4 && textNorm.includes(nameCore)) || (codeCore.length >= 4 && textNorm.includes(codeCore))) {
            result.armada_id = a.id;
            break;
        }
    }

    // 2. Match Jenis Sertifikat (check both OCR text and filename)
    for (const rule of CERT_KEYWORD_MAP) {
        if (rule.match.test(combinedForMatch)) {
            const matched = jenisDokumenList.find((j) => rule.target.test(j.nama));
            if (matched) {
                result.jenis_dokumen_id = matched.id;
                break;
            }
        }
    }

    // 3. Extract No Dokumen (Indonesian maritime cert patterns first, then generic No./Nomor/Cert No.)
    const marNo = clean.match(/\b((?:AL|PK|UM|FR|PP|SI|KP|SK)\s*[.,/-]?\s*\d{2,4}\s*\/\s*[A-Za-z0-9.,/\- ]{4,45})/i);
    if (marNo) {
        result.no_dokumen = marNo[1].replace(/\s*([/.-])\s*/g, '$1').trim().split(/\s+/)[0].replace(/[,.;:]+$/, '');
    } else {
        const genRe = /(?:no\.?\s*dokumen|nomor\s*sertifikat|no\.?\s*sertifikat|certificate\s*no\.?|cert\.?\s*no\.?|reg\.?\s*no\.?|nomor|no\.)\s*[:.\-]?\s*([A-Z0-9][A-Z0-9.,/\-]{4,45})/gi;
        let gm;
        while ((gm = genRe.exec(clean)) !== null) {
            const candidate = gm[1].trim().replace(/[,.;:]+$/, '');
            // Skip law references like "NO.17" from "UNDANG-UNDANG NO.17 TAHUN 2008"
            if (/^\d{1,3}$/.test(candidate)) continue;
            result.no_dokumen = candidate;
            break;
        }
    }

    // 4. Extract Penerbit (check Kemenhub/KSOP/UPP before generic "BKI" since Kemenhub certs often list "Klasifikasi: BKI" in footer)
    if (/KSOP|KESYAHBANDARAN|\bUPP\b|UNIT\s+PENYELENGGARA\s+PELABUHAN|MENTERI\s+PERHUBUNGAN|KEMENTERIAN\s+PERHUBUNGAN|DIREKTORAT\s+JENDERAL\s+PERHUBUNGAN\s+LAUT|DIREKTUR\s+JENDERAL\s+PERHUBUNGAN\s+LAUT/.test(upper)) {
        result.penerbit = 'Kementerian Perhubungan';
    } else if (/KARANTINA/.test(upper)) {
        result.penerbit = 'Karantina Kesehatan';
    } else if (/BIRO\s+KLASIFIKASI\s+INDONESIA|\bBKI\b/.test(upper)) {
        result.penerbit = 'Biro Klasifikasi Indonesia (BKI)';
    } else if (/LIFERAFT|FIRE\s+EXTINGUISH|APAR|ASURANSI|INSURANCE|SERVICE\s+STATION/.test(upper)) {
        result.penerbit = 'Vendor Swasta';
    }

    // 5. Extract Dates (Terbit, Expired, Endorse) BEFORE permanent check
    const stopBoundary = /(?:tanggal\s*selesainya|completion\s*date|catatan|notes|dok\s*terakhir|last\.?\s*docking|dua\s*inspeksi)/i;
    const tglTerbit =
        findDateNearKeyword(
            clean,
            /(?:diterbitkan\s+di|dikeluarkan\s+di|ditetapkan\s+di|tanggal\s*terbit|tgl\.?\s*terbit|tanggal\s*pengeluaran|issued\s*(?:at|on|in)|date\s*of\s*issue|issue\s*date)/i,
            stopBoundary
        ) ||
        findDateNearKeyword(clean, /(?:pada\s+tanggal|date\s*on)/i, stopBoundary);
    const tglExpired =
        findDateNearKeyword(
            clean,
            /(?:berlaku\s*(?:sampai|s\/d|s\.d\.?|hingga)|sampai\s*dengan\s*(?:tanggal)?|valid\s*(?:until|to|till|thru|through)|expiry\s*date|date\s*of\s*expiry|expires?\s*(?:on)?|expired|berakhir\s*(?:pada|tanggal)?|tgl\.?\s*berakhir|masa\s*berlaku)/i,
            stopBoundary
        ) || fileMeta.berlaku_off;
    const tglEndorse = findDateNearKeyword(
        clean,
        /(?:endorse|pengukuhan|annual\s*survey|pemeriksaan\s*tahunan)/i
    );

    const allDates = extractAllDates(clean).map((d) => d.iso);
    const uniqueSorted = Array.from(new Set(allDates)).sort();
    // Filter out very old dates (e.g. keel laid / build year) when recent certificate dates exist
    const recentDates = uniqueSorted.filter((d) => Number(d.slice(0, 4)) >= 2018);
    const candidateDates = recentDates.length >= 2 ? recentDates : uniqueSorted;

    // 7. Permanent check — only true if NO expiry date found & text explicitly states lifetime validity
    // (Note: "PERMANEN" / "PERMANENT" in maritime certs often means Full-Term vs Provisional, NOT lifetime!)
    const hasLifetimePhrase = /SEUMUR\s+HIDUP|BERLAKU\s+SELAMANYA|TIDAK\s+BERBATAS\s+WAKTU|NO\s+EXPIRY|SELAMA\s+TIDAK\s+ADA\s+PERUBAHAN/i.test(clean);
    if (hasLifetimePhrase && !tglExpired) {
        result.is_permanen = true;
    }

    if (tglTerbit) {
        result.berlaku_on = tglTerbit;
    } else if (tglExpired) {
        const beforeExp = candidateDates.filter((d) => d < tglExpired);
        result.berlaku_on = beforeExp.length ? beforeExp[beforeExp.length - 1] : '';
    } else if (candidateDates.length) {
        result.berlaku_on = candidateDates[0];
    }

    if (!result.is_permanen) {
        if (tglExpired) {
            result.berlaku_off = tglExpired;
        } else if (result.berlaku_on) {
            const afterOn = candidateDates.filter((d) => d > result.berlaku_on);
            result.berlaku_off = afterOn.length ? afterOn[afterOn.length - 1] : '';
        } else if (candidateDates.length >= 2) {
            result.berlaku_off = candidateDates[candidateDates.length - 1];
        }
    }

    if (tglEndorse && tglEndorse !== result.berlaku_off && tglEndorse !== result.berlaku_on) {
        result.tgl_endorse = tglEndorse;
    }

    return result;
}

async function runImageOcr(imageSource, onProgress) {
    const Tesseract = await import('tesseract.js');
    const worker = await Tesseract.createWorker('eng+ind', 1, {
        logger: (m) => {
            if (m.status === 'recognizing text' && typeof onProgress === 'function') {
                onProgress(Math.round((m.progress || 0) * 100), 'Membaca teks dari gambar (OCR)...');
            }
        },
    });

    try {
        const { data } = await worker.recognize(imageSource);
        return data?.text || '';
    } finally {
        await worker.terminate();
    }
}

export async function scanDocumentFile(file, armadaList, jenisDokumenList, onProgress) {
    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    let rawText = '';

    if (isPdf) {
        onProgress?.(15, 'Membuka file PDF...');
        const pdfjsLib = await import('pdfjs-dist');
        pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
            'pdfjs-dist/build/pdf.worker.min.mjs',
            import.meta.url
        ).toString();

        const arrayBuffer = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
        const maxPages = Math.min(3, pdf.numPages);

        for (let p = 1; p <= maxPages; p++) {
            const page = await pdf.getPage(p);
            const content = await page.getTextContent();
            rawText += content.items.map((item) => item.str || '').join(' ') + '\n';
        }

        // Ignore CamScanner watermark text when deciding whether PDF is a scanned image
        const meaningfulText = rawText
            .replace(/dipindai\s+dengan\s+camscanner|scanned\s+with\s+camscanner|\bcs\b/gi, '')
            .trim();

        // If PDF is a scanned image, OCR page 1 (Kapal, Jenis Sertifikat & Penerbit are on page 1 — 2x faster)
        if (meaningfulText.length < 100) {
            onProgress?.(25, 'PDF scan terdeteksi, menjalankan OCR halaman 1...');
            const page = await pdf.getPage(1);
            const viewport = page.getViewport({ scale: 2.0 });
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            const ctx = canvas.getContext('2d');
            await page.render({ canvasContext: ctx, viewport }).promise;
            rawText = await runImageOcr(canvas, onProgress);
        } else {
            onProgress?.(95, 'Mengekstrak data sertifikat...');
        }
    } else {
        onProgress?.(10, 'Menyiapkan OCR gambar...');
        rawText = await runImageOcr(file, onProgress);
    }

    onProgress?.(100, 'Selesai membaca dokumen.');
    return parseMaritimeDocumentText(rawText, armadaList, jenisDokumenList, file.name);
}
