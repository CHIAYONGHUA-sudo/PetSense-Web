// [data-export-table=id] downloads that table's visible rows as an Excel file (.xlsx)
// data-export-name = file and sheet name, today's date is added to the file name
// a cell's data-export-value is saved instead of its text, e.g. 1250.00 for "RM 1,250.00" so Excel can add it up
// columns are sized to fit their longest value, the header row is bold and stays in view

document.querySelectorAll('[data-export-table]').forEach(button => {
    button.addEventListener('click', () => {
        const table = document.getElementById(button.dataset.exportTable);
        const name = button.dataset.exportName || 'export';

        // header + rows still shown by the filters, skipping "no results" rows
        const rows = [table.tHead.rows[0], ...[...table.tBodies[0].rows]
            .filter(row => !row.hidden && !row.classList.contains('empty-row'))]
            .map(row => [...row.cells].map(cell => (cell.dataset.exportValue ?? cell.textContent).trim().replace(/\s+/g, ' ')));

        const blob = new Blob([buildXlsx(rows, name)], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name + '-' + new Date().toISOString().slice(0, 10) + '.xlsx';
        link.click();
        URL.revokeObjectURL(link.href);
    });
});

// rows: array of arrays of text, first row is the header
function buildXlsx(rows, sheetName) {
    const esc = text => String(text)
        .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '') // characters XML can't hold
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    // 0 -> A, 25 -> Z, 26 -> AA
    const colName = i => (i >= 26 ? colName(Math.floor(i / 26) - 1) : '') + String.fromCharCode(65 + (i % 26));

    // plain numbers become real numbers (so Excel can add them up); "06" or "CST-006" stay text
    const isNumber = text => /^-?(0|[1-9]\d*)(\.\d+)?$/.test(text);

    // style ids from styles.xml: 0 normal, 1 bold header, 2 number with 2 decimals
    const sheetRows = rows.map((cells, r) => {
        const xml = cells.map((text, c) => {
            const ref = colName(c) + (r + 1);
            if (r > 0 && isNumber(text)) {
                return `<c r="${ref}"${text.includes('.') ? ' s="2"' : ''}><v>${text}</v></c>`;
            }
            return `<c r="${ref}" t="inlineStr"${r === 0 ? ' s="1"' : ''}><is><t xml:space="preserve">${esc(text)}</t></is></c>`;
        }).join('');
        return `<row r="${r + 1}">${xml}</row>`;
    }).join('');

    // width = longest value in the column (bold header counts a little wider), capped at 60
    const columnCount = Math.max(...rows.map(cells => cells.length));
    const cols = Array.from({ length: columnCount }, (_, c) => {
        const longest = Math.max(...rows.map((cells, r) => (cells[c] || '').length * (r === 0 ? 1.15 : 1)));
        return `<col min="${c + 1}" max="${c + 1}" width="${Math.min(Math.ceil(longest) + 3, 60)}" customWidth="1"/>`;
    }).join('');

    const safeSheetName = esc(String(sheetName).replace(/[\[\]:*?\/\\]/g, ' ').slice(0, 31) || 'Sheet1');
    const ns = 'http://schemas.openxmlformats.org';

    const files = {
        '[Content_Types].xml':
            `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` +
            `<Types xmlns="${ns}/package/2006/content-types">` +
            `<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>` +
            `<Default Extension="xml" ContentType="application/xml"/>` +
            `<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>` +
            `<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>` +
            `<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>` +
            `</Types>`,
        '_rels/.rels':
            `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` +
            `<Relationships xmlns="${ns}/package/2006/relationships">` +
            `<Relationship Id="rId1" Type="${ns}/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>` +
            `</Relationships>`,
        'xl/workbook.xml':
            `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` +
            `<workbook xmlns="${ns}/spreadsheetml/2006/main" xmlns:r="${ns}/officeDocument/2006/relationships">` +
            `<sheets><sheet name="${safeSheetName}" sheetId="1" r:id="rId1"/></sheets></workbook>`,
        'xl/_rels/workbook.xml.rels':
            `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` +
            `<Relationships xmlns="${ns}/package/2006/relationships">` +
            `<Relationship Id="rId1" Type="${ns}/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>` +
            `<Relationship Id="rId2" Type="${ns}/officeDocument/2006/relationships/styles" Target="styles.xml"/>` +
            `</Relationships>`,
        'xl/styles.xml':
            `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` +
            `<styleSheet xmlns="${ns}/spreadsheetml/2006/main">` +
            `<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>` +
            `<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>` +
            `<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>` +
            `<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>` +
            `<cellXfs count="3">` +
            `<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>` +
            `<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>` +
            `<xf numFmtId="2" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>` +
            `</cellXfs></styleSheet>`,
        'xl/worksheets/sheet1.xml':
            `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>` +
            `<worksheet xmlns="${ns}/spreadsheetml/2006/main">` +
            // keep the header row in view while scrolling
            `<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>` +
            `<cols>${cols}</cols><sheetData>${sheetRows}</sheetData></worksheet>`,
    };
    return zipStored(files);
}

// minimal zip writer (files stored without compression, which Excel accepts)
function zipStored(files) {
    const encoder = new TextEncoder();
    const crcTable = Array.from({ length: 256 }, (_, n) => {
        for (let k = 0; k < 8; k++) n = n & 1 ? 0xEDB88320 ^ (n >>> 1) : n >>> 1;
        return n >>> 0;
    });
    const crc32 = bytes => {
        let crc = 0xFFFFFFFF;
        for (const b of bytes) crc = crcTable[(crc ^ b) & 0xFF] ^ (crc >>> 8);
        return (crc ^ 0xFFFFFFFF) >>> 0;
    };

    const parts = [];
    const central = [];
    let offset = 0;

    for (const [path, text] of Object.entries(files)) {
        const name = encoder.encode(path);
        const data = encoder.encode(text);
        const crc = crc32(data);

        const local = new DataView(new ArrayBuffer(30));
        local.setUint32(0, 0x04034B50, true);  // local file header
        local.setUint16(4, 20, true);          // version needed
        local.setUint16(8, 0, true);           // stored
        local.setUint16(12, 0x21, true);       // date: 1 Jan 1980
        local.setUint32(14, crc, true);
        local.setUint32(18, data.length, true);
        local.setUint32(22, data.length, true);
        local.setUint16(26, name.length, true);
        parts.push(new Uint8Array(local.buffer), name, data);

        const entry = new DataView(new ArrayBuffer(46));
        entry.setUint32(0, 0x02014B50, true);  // central directory entry
        entry.setUint16(4, 20, true);
        entry.setUint16(6, 20, true);
        entry.setUint16(14, 0x21, true);
        entry.setUint32(16, crc, true);
        entry.setUint32(20, data.length, true);
        entry.setUint32(24, data.length, true);
        entry.setUint16(28, name.length, true);
        entry.setUint32(42, offset, true);
        central.push(new Uint8Array(entry.buffer), name);

        offset += 30 + name.length + data.length;
    }

    const centralSize = central.reduce((sum, part) => sum + part.length, 0);
    const end = new DataView(new ArrayBuffer(22));
    end.setUint32(0, 0x06054B50, true);        // end of central directory
    end.setUint16(8, Object.keys(files).length, true);
    end.setUint16(10, Object.keys(files).length, true);
    end.setUint32(12, centralSize, true);
    end.setUint32(16, offset, true);

    const all = [...parts, ...central, new Uint8Array(end.buffer)];
    const out = new Uint8Array(all.reduce((sum, part) => sum + part.length, 0));
    let pos = 0;
    for (const part of all) { out.set(part, pos); pos += part.length; }
    return out;
}
