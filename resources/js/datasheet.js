/*
 * Product data sheet: builds the PDF in the visitor's browser and downloads it.
 * <button data-datasheet="/…/datasheet?lang=uz" data-busy="…" data-error="…">; progress is shown in the
 * [data-label] of the surrounding [data-datasheet-box], or in the button itself.
 * jsPDF and the fonts are loaded only on the first click.
 */
const C = { blue: '#0066FF', deep: '#0040B8', cyan: '#00B6E8', ink: '#0A1B3D', soft: '#2C3E5C', muted: '#6B7B95', line: '#E3EBF5', bg: '#F4F8FE' };
const W = 210, H = 297, M = 14;

document.querySelectorAll('[data-datasheet]').forEach((btn) => {
    btn.addEventListener('click', async () => {
        const label = btn.closest('[data-datasheet-box]')?.querySelector('[data-label]') || btn;
        const text = label.dataset.text ??= label.textContent;
        btn.disabled = true;
        label.textContent = btn.dataset.busy;
        try {
            const response = await fetch(btn.dataset.datasheet, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`datasheet ${response.status}`);
            const data = await response.json();
            (await build(data)).save(data.filename);
            label.textContent = text;
        } catch (e) {
            console.error(e);
            label.textContent = btn.dataset.error;
            setTimeout(() => { label.textContent = text; }, 4000);
        } finally {
            btn.disabled = false;
        }
    });
});

async function build(d) {
    const [{ jsPDF }, regular, bold, logo, ...photos] = await Promise.all([
        import('jspdf'),
        font(new URL('../fonts/datasheet/Manrope-Regular.ttf', import.meta.url)),
        font(new URL('../fonts/datasheet/Manrope-Bold.ttf', import.meta.url)),
        image(d.logo, 600, 'image/png'),
        ...d.photos.map((src, i) => image(src, i ? 420 : 1000)),
    ]);

    const pdf = new jsPDF({ unit: 'mm', format: 'a4', compress: true });
    for (const [file, style] of [[regular, 'normal'], [bold, 'bold']]) {
        pdf.addFileToVFS(`Manrope-${style}.ttf`, file);
        pdf.addFont(`Manrope-${style}.ttf`, 'Manrope', style);
    }
    pdf.setProperties({ title: d.name, subject: d.category || '', author: 'xprinter.uz', creator: 'xprinter.uz' });

    // Very wide pictures are brand logos that got into product galleries, not printer photos.
    cover(pdf, d, logo, photos.filter((p) => p && p.w / p.h < 3));
    if (d.sections.length) specs(pdf, d);
    footers(pdf, d);

    return pdf;
}

/** Page 1: brand header, model, photo, key features, gallery. */
function cover(pdf, d, logo, photos) {
    // Two waves under a blue header.
    wave(pdf, C.cyan, 60);
    wave(pdf, C.deep, 54);
    pdf.setFillColor('#FFFFFF');
    pdf.roundedRect(M, 12, 58, 18, 4, 4, 'F');
    if (logo) fit(pdf, logo, M + 5, 14.5, 48, 13);
    write(pdf, 'xprinter.uz', W - M, 22.5, { size: 13, bold: true, color: '#FFFFFF', align: 'right' });

    // Photo on the right, name on the left.
    const [main, ...rest] = photos;
    if (main) fit(pdf, main, 108, 72, 88, 88);

    let y = 84;
    if (d.category) y = write(pdf, d.category, M, y, { size: 13, color: C.blue, width: 88 }) + 3;
    const size = fontSize(pdf, d.model, 78, 28, 15);
    const lines = split(pdf, d.model, 78, size, true);
    const h = lines.length * size * 0.42 + 9;
    pdf.setFillColor(C.blue);
    pdf.rect(0, y, 100, h, 'F');
    write(pdf, d.model, M, y + size * 0.36 + 4, { size, bold: true, color: '#FFFFFF', width: 78 });
    y += h + 9;

    if (d.features.length) {
        d.features.slice(0, 9).forEach((f) => {
            pdf.setFillColor(C.cyan);
            pdf.circle(M + 1.2, y - 1.3, 1.1, 'F');
            y = write(pdf, f, M + 5, y, { size: 10, color: C.ink, width: 84 }) + 2;
        });
    }
    y = Math.max(y + 3, main ? 168 : 0);
    if (d.description) {
        const shown = split(pdf, d.description, W - 2 * M, 9.5).slice(0, 7);
        y = write(pdf, shown.join('\n'), M, y, { size: 9.5, color: C.soft, width: W - 2 * M }) + 3;
    }

    // Gallery: up to 6 photos, three in a row, in the space that is left.
    const shots = rest.slice(0, 6);
    if (!shots.length) return;
    const gap = 5, w = (W - 2 * M - 2 * gap) / 3, rows = Math.ceil(shots.length / 3);
    const h2 = Math.min(44, (H - 24 - y - (rows - 1) * gap) / rows);
    if (h2 < 18) return;
    shots.forEach((p, i) => {
        const x = M + (i % 3) * (w + gap), top = y + Math.floor(i / 3) * (h2 + gap);
        pdf.setFillColor('#FFFFFF');
        pdf.setDrawColor(C.line);
        pdf.roundedRect(x, top, w, h2, 3, 3, 'FD');
        fit(pdf, p, x + 2, top + 2, w - 4, h2 - 4);
    });
}

/** Page 2 onwards: factory specifications in sections. */
function specs(pdf, d) {
    const key = 52, bottom = H - 38;
    let y;
    // Tighten the rows a little when that saves a nearly empty last page.
    let k = 1;
    const height = (name, value) => {
        const size = 8.2 * k;
        return Math.max(split(pdf, name, key - 6, size).length, split(pdf, value, W - 2 * M - key - 6, size).length) * 3.9 * k + 2.2 * k;
    };
    const total = () => d.sections.reduce((sum, s) => sum + 6.4 + s.rows.reduce((n, r) => n + height(...r), 0), 0);
    while (k > 0.86 && total() > bottom - 32) k -= 0.02;
    if (total() > bottom - 32) k = 1;
    const page = () => {
        pdf.addPage();
        const size = fontSize(pdf, d.model, W - 2 * M, 22, 12);
        write(pdf, d.model, M, 19, { size, bold: true, color: C.ink });
        write(pdf, d.category || d.labels.specs, M, 26, { size: 10, color: C.muted });
        y = 31;
    };
    const heading = (title) => {
        pdf.setFillColor(C.cyan);
        pdf.rect(M, y, W - 2 * M, 6.4, 'F');
        write(pdf, title, M + 3, y + 4.5, { size: 9, bold: true, color: '#FFFFFF' });
        y += 6.4;
    };

    page();
    d.sections.forEach((s) => {
        s.rows.forEach(([name, value], i) => {
            const a = split(pdf, name, key - 6, 8.2 * k), b = split(pdf, value, W - 2 * M - key - 6, 8.2 * k);
            const h = height(name, value);
            if (y + h + (i ? 0 : 6.4) > bottom) {
                page();
                heading(s.title || d.labels.specs);
            } else if (!i) {
                heading(s.title || d.labels.specs);
            }
            pdf.setFillColor(C.bg);
            pdf.rect(M, y, key, h, 'F');
            pdf.setDrawColor(C.line);
            pdf.line(M, y + h, W - M, y + h);
            write(pdf, a.join('\n'), M + 3, y + 4 * k, { size: 8.2 * k, color: C.muted });
            write(pdf, b.join('\n'), M + key + 3, y + 4 * k, { size: 8.2 * k, color: C.ink });
            y += h;
        });
    });
}

function footers(pdf, d) {
    const pages = pdf.getNumberOfPages();
    for (let p = 1; p <= pages; p++) {
        pdf.setPage(p);
        if (p === pages) {
            // On a one-page sheet the QR code sits lower, beside the site address.
            const size = pages === 1 ? 14 : 24, top = H - 9 - size, cell = size / d.qr.length;
            const left = pages === 1 ? W - M - size : M;
            pdf.setFillColor(C.ink);
            d.qr.forEach((row, y) => [...row].forEach((bit, x) => {
                // Slight overlap hides hairlines between modules.
                if (bit === '1') pdf.rect(left + x * cell, top + y * cell, cell + 0.02, cell + 0.02, 'F');
            }));
            if (pages > 1) {
                let y = write(pdf, d.labels.scan, M + 29, top + 4, { size: 9, bold: true, color: C.ink, width: 140 });
                y = write(pdf, d.labels.platform, M + 29, y, { size: 8, color: C.soft, width: 140 });
                if (d.contacts.length) y = write(pdf, d.contacts.join('  ·  '), M + 29, y, { size: 8, color: C.soft, width: 140 });
                write(pdf, d.labels.note, M + 29, y, { size: 7, color: C.muted, width: 135 });
            }
        }
        if (p === 1) write(pdf, 'www.xprinter.uz', M, H - 10, { size: 9, color: C.blue });
        if (pages > 1) write(pdf, `${p} / ${pages}`, W - M, H - 10, { size: 8, color: C.muted, align: 'right' });
    }
}

// ── Drawing helpers ──────────────────────────────────────────

/** Writes text and returns the baseline for the next line. */
function write(pdf, text, x, y, { size = 10, bold = false, color = C.ink, align = 'left', width } = {}) {
    const lines = width ? split(pdf, text, width, size, bold) : String(text).split('\n');
    pdf.setFont('Manrope', bold ? 'bold' : 'normal').setFontSize(size).setTextColor(color);
    const step = size * 0.475;
    lines.forEach((line, i) => pdf.text(line, x, y + i * step, { align }));
    return y + lines.length * step;
}

function split(pdf, text, width, size, bold = false) {
    pdf.setFont('Manrope', bold ? 'bold' : 'normal').setFontSize(size);
    return pdf.splitTextToSize(String(text), width);
}

/** Largest size at which the text fits on one line, not below min. */
function fontSize(pdf, text, width, max, min) {
    pdf.setFont('Manrope', 'bold');
    let size = max;
    while (size > min && pdf.setFontSize(size).getTextWidth(text) > width) size -= 0.5;
    return size;
}

function wave(pdf, color, base) {
    pdf.setFillColor(color);
    pdf.lines([[W, 0], [0, base - 14], [-50, 22, -100, -14, -140, 2], [-30, 12, -50, 12, -70, 2]], 0, 0, [1, 1], 'F', true);
}

/** Draws an image centred inside a box, keeping its proportions. */
function fit(pdf, img, x, y, w, h) {
    const k = Math.min(w / img.w, h / img.h);
    pdf.addImage(img.data, img.type, x + (w - img.w * k) / 2, y + (h - img.h * k) / 2, img.w * k, img.h * k, undefined, 'FAST');
}

/** Site photos are WebP, which PDF can't hold: redraw them as JPEG on white. A missing photo is skipped. */
function image(src, max, type = 'image/jpeg') {
    return new Promise((resolve) => {
        const img = new Image();
        img.onerror = () => resolve(null);
        img.onload = () => {
            const k = Math.min(1, max / Math.max(img.naturalWidth, img.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.naturalWidth * k);
            canvas.height = Math.round(img.naturalHeight * k);
            const ctx = canvas.getContext('2d');
            if (type === 'image/jpeg') {
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
            }
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            resolve({ data: canvas.toDataURL(type, 0.86), type: type === 'image/png' ? 'PNG' : 'JPEG', w: canvas.width, h: canvas.height });
        };
        img.src = src;
    });
}

async function font(url) {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`font ${response.status}`);
    const bytes = new Uint8Array(await response.arrayBuffer());
    let binary = '';
    for (let i = 0; i < bytes.length; i += 8192) binary += String.fromCharCode(...bytes.subarray(i, i + 8192));
    return btoa(binary);
}
