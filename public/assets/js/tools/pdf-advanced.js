/* FilePro Tools — Advanced PDF Processing Engine (12 Power Tools) */
window.PdfAdvancedEngine = (function () {
    'use strict';

    const { esc, formatBytes, baseName, createDropzone, createProgress, readAsArrayBuffer, readAsDataURL, loadImage, canvasToBlob, renderResultCard, blobFromPdfBytes, trackProcess, alertHtml, downloadBlob, copyText } = window.ToolUI;

    const PAGE_SIZES = { a4: [595.28, 841.89], letter: [612, 792], legal: [612, 1008] };
    function hexToRgb(hex) {
        const clean = String(hex || '#000000').replace('#', '');
        const n = parseInt(clean.length === 3 ? clean.split('').map(c => c + c).join('') : clean, 16) || 0;
        return [(n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255];
    }
    function safePdfText(str) {
        return String(str ?? '').replace(/[^\x20-\x7E\xA0-\xFF]/g, '?');
    }

    // 1. SIGN PDF (Draw / Type / Upload + Live Placement + Optional Date Stamp)
    async function mountPdfSignature(root, cfg) {
        let srcFile = null, srcBytes = null, pdfJs = null, curPage = 1, sigCanvasData = null;
        let placeX = 0.62, placeY = 0.78, sigWidthPct = 24;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), stage = document.createElement('div'), resultEl = document.createElement('div');
        stage.className = 'preview-stage'; stage.style.display = 'none';

        let activePointerUp = null;
        const dzWrap = createDropzone(cfg, async (files) => {
            if (activePointerUp) { window.removeEventListener('pointerup', activePointerUp); activePointerUp = null; }
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile); sigCanvasData = null;
            prog.show('Loading PDF...', 25);
            try {
                await window.LibLoader.load('pdfjs', 'pdfLib');
                pdfJs = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                curPage = pdfJs.numPages; prog.hide();
                panel.innerHTML = `
                    <div class="tool-settings-panel">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                            <button type="button" class="btn btn-primary btn-sm" data-smode="draw">Draw Signature</button>
                            <button type="button" class="btn btn-outline btn-sm" data-smode="type">Type Signature</button>
                            <button type="button" class="btn btn-outline btn-sm" data-smode="upload">Upload Image</button>
                        </div>
                        <div id="sig-draw-box">
                            <canvas id="sig-pad" width="460" height="140" style="background:#fff;border:1.5px dashed #94A3B8;border-radius:10px;max-width:100%;touch-action:none;cursor:crosshair;"></canvas>
                            <div style="display:flex;gap:10px;align-items:center;margin-top:8px;">
                                <label style="font-size:0.85rem;">Ink: <input id="sig-ink" type="color" value="#0F172A"></label>
                                <button type="button" class="btn btn-outline btn-sm" id="sig-clear">Clear Pad</button>
                            </div>
                        </div>
                        <div id="sig-type-box" style="display:none;">
                            <div class="settings-grid">
                                <div class="form-group"><label>Full Name</label><input id="sig-name" class="form-control" value="John Doe"></div>
                                <div class="form-group"><label>Style</label><select id="sig-font" class="form-control"><option value="italic 48px Georgia, serif">Classic Serif</option><option value="italic bold 44px 'Times New Roman', serif">Formal Italic</option><option value="bold 40px 'Courier New', monospace">Clean Stamp</option></select></div>
                            </div>
                        </div>
                        <div id="sig-upload-box" style="display:none;">
                            <input id="sig-file" type="file" class="form-control" accept="image/png,image/jpeg,image/webp">
                        </div>
                        <div class="settings-grid" style="margin-top:14px;">
                            <div class="form-group"><label>Target Page (1–${pdfJs.numPages})</label><input id="sig-page" type="number" class="form-control" min="1" max="${pdfJs.numPages}" value="${curPage}"></div>
                            <div class="form-group"><label>Signature Width: <span id="sig-wv">24</span>%</label><input id="sig-w" type="range" min="10" max="55" value="24"></div>
                            <div class="form-group"><label>Optional Stamp Date</label><input id="sig-date" type="text" class="form-control" placeholder="e.g. Dec 20, 2026"></div>
                        </div>
                        <p style="font-size:0.84rem;color:var(--text-subtle);margin:8px 0 0;">Click anywhere on the PDF page preview below to place your signature.</p>
                        <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="sig-save">Apply Signature &amp; Save PDF</button></div>
                    </div>
                `;
                let activeMode = 'draw', uploadedSigImg = null;
                const pad = panel.querySelector('#sig-pad');
                const pctx = pad.getContext('2d');
                let drawing = false;
                const padPt = (e) => {
                    const r = pad.getBoundingClientRect();
                    const cx = e.touches ? e.touches[0].clientX : e.clientX;
                    const cy = e.touches ? e.touches[0].clientY : e.clientY;
                    return { x: (cx - r.left) * (pad.width / r.width), y: (cy - r.top) * (pad.height / r.height) };
                };
                pad.addEventListener('pointerdown', (e) => {
                    drawing = true;
                    try { pad.setPointerCapture(e.pointerId); } catch (_) {}
                    const pt = padPt(e); pctx.beginPath(); pctx.moveTo(pt.x, pt.y);
                    pctx.strokeStyle = panel.querySelector('#sig-ink').value; pctx.lineWidth = 2.8; pctx.lineCap = 'round'; pctx.lineJoin = 'round';
                });
                pad.addEventListener('pointermove', (e) => { if (!drawing) return; const pt = padPt(e); pctx.lineTo(pt.x, pt.y); pctx.stroke(); });
                activePointerUp = () => { if (drawing) { drawing = false; refreshSig(); drawPdfPreview(); } };
                window.addEventListener('pointerup', activePointerUp);

                const previewCvs = document.createElement('canvas');
                previewCvs.style.cursor = 'crosshair';
                stage.innerHTML = ''; stage.appendChild(previewCvs); stage.style.display = 'block';

                const refreshSig = () => {
                    if (activeMode === 'draw') {
                        sigCanvasData = pad;
                    } else if (activeMode === 'type') {
                        const tc = document.createElement('canvas'); tc.width = 480; tc.height = 130;
                        const tx = tc.getContext('2d');
                        tx.font = panel.querySelector('#sig-font').value;
                        tx.fillStyle = panel.querySelector('#sig-ink').value || '#0F172A';
                        tx.textAlign = 'center'; tx.textBaseline = 'middle';
                        tx.fillText(panel.querySelector('#sig-name').value || 'Signature', 240, 65, 440);
                        sigCanvasData = tc;
                    } else if (uploadedSigImg) {
                        const tc = document.createElement('canvas'); tc.width = uploadedSigImg.naturalWidth; tc.height = uploadedSigImg.naturalHeight;
                        tc.getContext('2d').drawImage(uploadedSigImg, 0, 0);
                        sigCanvasData = tc;
                    } else {
                        sigCanvasData = null;
                    }
                };

                const drawPdfPreview = async () => {
                    const pg = await pdfJs.getPage(curPage);
                    const vp0 = pg.getViewport({ scale: 1 });
                    const scale = Math.min(1.0, 680 / vp0.width);
                    const vp = pg.getViewport({ scale });
                    previewCvs.width = vp.width; previewCvs.height = vp.height;
                    const ctx = previewCvs.getContext('2d');
                    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, vp.width, vp.height);
                    await pg.render({ canvasContext: ctx, viewport: vp }).promise;
                    refreshSig();
                    if (sigCanvasData) {
                        const w = previewCvs.width * (sigWidthPct / 100);
                        const h = (sigCanvasData.height / sigCanvasData.width) * w;
                        const px = placeX * previewCvs.width, py = placeY * previewCvs.height;
                        ctx.drawImage(sigCanvasData, px, py, w, h);
                        const dt = panel.querySelector('#sig-date').value.trim();
                        if (dt) {
                            ctx.font = `${Math.max(10, 12 * scale)}px Helvetica, sans-serif`;
                            ctx.fillStyle = '#334155';
                            ctx.fillText(dt, px, py + h + 13 * scale);
                        }
                        ctx.strokeStyle = '#2563EB'; ctx.setLineDash([4, 3]);
                        ctx.strokeRect(px - 2, py - 2, w + 4, h + 4); ctx.setLineDash([]);
                    }
                };

                panel.querySelectorAll('[data-smode]').forEach(btn => btn.addEventListener('click', () => {
                    activeMode = btn.dataset.smode;
                    panel.querySelectorAll('[data-smode]').forEach(b => b.className = b === btn ? 'btn btn-primary btn-sm' : 'btn btn-outline btn-sm');
                    panel.querySelector('#sig-draw-box').style.display = activeMode === 'draw' ? 'block' : 'none';
                    panel.querySelector('#sig-type-box').style.display = activeMode === 'type' ? 'block' : 'none';
                    panel.querySelector('#sig-upload-box').style.display = activeMode === 'upload' ? 'block' : 'none';
                    drawPdfPreview();
                }));
                panel.querySelector('#sig-clear').addEventListener('click', () => { pctx.clearRect(0, 0, pad.width, pad.height); drawPdfPreview(); });
                panel.querySelector('#sig-file').addEventListener('change', async (e) => { if (e.target.files[0]) { uploadedSigImg = await loadImage(await readAsDataURL(e.target.files[0])); drawPdfPreview(); } });
                panel.querySelector('#sig-name').addEventListener('input', drawPdfPreview);
                panel.querySelector('#sig-font').addEventListener('change', drawPdfPreview);
                panel.querySelector('#sig-date').addEventListener('input', drawPdfPreview);
                panel.querySelector('#sig-w').addEventListener('input', (e) => { sigWidthPct = parseInt(e.target.value, 10); panel.querySelector('#sig-wv').textContent = sigWidthPct; drawPdfPreview(); });
                panel.querySelector('#sig-page').addEventListener('change', (e) => { curPage = Math.max(1, Math.min(pdfJs.numPages, parseInt(e.target.value, 10) || 1)); drawPdfPreview(); });
                previewCvs.addEventListener('click', (e) => {
                    const r = previewCvs.getBoundingClientRect();
                    placeX = Math.max(0, Math.min(0.88, (e.clientX - r.left) / r.width));
                    placeY = Math.max(0, Math.min(0.92, (e.clientY - r.top) / r.height));
                    drawPdfPreview();
                });

                panel.querySelector('#sig-save').addEventListener('click', async () => {
                    refreshSig();
                    statusEl.innerHTML = '';
                    if (!sigCanvasData) {
                        statusEl.innerHTML = alertHtml('warning', 'Please upload a signature image first (or switch to Draw / Type mode).');
                        return;
                    }
                    prog.show('Embedding signature...', 40);
                    try {
                        const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                        const pg = doc.getPage(curPage - 1);
                        const { width, height } = pg.getSize();
                        const pngBlob = await canvasToBlob(sigCanvasData, 'image/png');
                        const pngImg = await doc.embedPng(await pngBlob.arrayBuffer());
                        const w = width * (sigWidthPct / 100);
                        const h = (pngImg.height / pngImg.width) * w;
                        const x = placeX * width, y = height - placeY * height - h;
                        pg.drawImage(pngImg, { x, y, width: w, height: h });
                        const dt = safePdfText(panel.querySelector('#sig-date').value.trim());
                        if (dt) {
                            const font = await doc.embedFont(window.PDFLib.StandardFonts.Helvetica);
                            pg.drawText(dt, { x, y: Math.max(8, y - 14), size: 10, font, color: window.PDFLib.rgb(0.2, 0.25, 0.33) });
                        }
                        const out = await doc.save();
                        prog.hide(); trackProcess(cfg.slug);
                        renderResultCard(resultEl, { title: 'PDF signed successfully!', blob: blobFromPdfBytes(out), filename: baseName(srcFile.name) + '-signed.pdf', origSize: srcFile.size });
                    } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
                });
                drawPdfPreview();
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, stage, resultEl);
    }

    // 2. FILL PDF FORMS (Real AcroForm Field Discovery & Filling)
    async function mountPdfFormFiller(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; const buf = await readAsArrayBuffer(f);
            prog.show('Scanning interactive PDF form fields...', 30);
            try {
                await window.LibLoader.load('pdfLib');
                const doc = await window.PDFLib.PDFDocument.load(buf);
                const form = doc.getForm();
                const fields = form.getFields();
                prog.hide();
                if (!fields.length) {
                    panel.innerHTML = alertHtml('info', 'No interactive AcroForm fields were detected inside this PDF. To type onto a flat scanned form, use our Add Text to PDF or Sign PDF tool.');
                    return;
                }
                const PL = window.PDFLib;
                const isCheck = (fld) => (PL.PDFCheckBox && fld instanceof PL.PDFCheckBox) || typeof fld.isChecked === 'function';
                const isDrop = (fld) => (PL.PDFDropdown && fld instanceof PL.PDFDropdown) || (PL.PDFOptionList && fld instanceof PL.PDFOptionList) || (typeof fld.getOptions === 'function' && Array.isArray(fld.getSelected?.()));
                const isRadio = (fld) => (PL.PDFRadioGroup && fld instanceof PL.PDFRadioGroup) || (typeof fld.getOptions === 'function' && typeof fld.getSelected?.() === 'string');

                const inputsHtml = fields.map((fld, idx) => {
                    const name = fld.getName();
                    if (isCheck(fld)) {
                        return `<div class="form-group"><label><input type="checkbox" data-fidx="${idx}" ${fld.isChecked() ? 'checked' : ''}> ${esc(name)}</label></div>`;
                    }
                    if (isDrop(fld)) {
                        const opts = fld.getOptions ? fld.getOptions() : [];
                        const sel = fld.getSelected ? fld.getSelected() : [];
                        return `<div class="form-group"><label>${esc(name)}</label><select class="form-control" data-fidx="${idx}">${opts.map(o => `<option value="${esc(o)}" ${sel.includes(o) ? 'selected' : ''}>${esc(o)}</option>`).join('')}</select></div>`;
                    }
                    if (isRadio(fld)) {
                        const opts = fld.getOptions ? fld.getOptions() : [];
                        const cur = fld.getSelected ? fld.getSelected() : '';
                        return `<div class="form-group"><label>${esc(name)}</label><select class="form-control" data-fidx="${idx}">${opts.map(o => `<option value="${esc(o)}" ${cur === o ? 'selected' : ''}>${esc(o)}</option>`).join('')}</select></div>`;
                    }
                    const val = fld.getText ? (fld.getText() || '') : '';
                    return `<div class="form-group"><label>${esc(name)}</label><input type="text" class="form-control" data-fidx="${idx}" value="${esc(val)}"></div>`;
                }).join('');
                panel.innerHTML = `
                    <div class="tool-settings-panel">
                        <h3 style="margin-top:0;">Detected ${fields.length} Interactive Form Field(s)</h3>
                        <div class="settings-grid">${inputsHtml}</div>
                        <label style="display:inline-flex;gap:8px;align-items:center;margin-top:10px;"><input type="checkbox" id="ff-flatten"> Flatten fields (lock answers permanently)</label>
                        <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="ff-save">Save Filled PDF</button></div>
                    </div>
                `;
                panel.querySelector('#ff-save').addEventListener('click', async () => {
                    fields.forEach((fld, idx) => {
                        const el = panel.querySelector(`[data-fidx="${idx}"]`);
                        if (!el) return;
                        try {
                            if (isCheck(fld)) el.checked ? fld.check() : fld.uncheck();
                            else if (isDrop(fld) || isRadio(fld)) fld.select(el.value);
                            else if (fld.setText) fld.setText(el.value);
                        } catch (_) {}
                    });
                    if (panel.querySelector('#ff-flatten').checked) {
                        try { form.flatten(); } catch (_) {}
                    }
                    trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Filled PDF ready!', blob: blobFromPdfBytes(await doc.save()), filename: baseName(f.name) + '-filled.pdf', origSize: f.size });
                });
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // 3. BATES NUMBERING (Legal/Discovery Sequential Stamping)
    async function mountBatesNumbering(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label>Prefix</label><input id="bn-pre" class="form-control" value="DOC-"></div>
                        <div class="form-group"><label>Suffix</label><input id="bn-suf" class="form-control" value=""></div>
                        <div class="form-group"><label>Start Number</label><input id="bn-start" type="number" class="form-control" value="1" min="0"></div>
                        <div class="form-group"><label>Zero Padding Digits</label><input id="bn-digits" type="number" class="form-control" value="6" min="1" max="10"></div>
                        <div class="form-group"><label>Position</label><select id="bn-pos" class="form-control"><option value="br" selected>Bottom Right</option><option value="bl">Bottom Left</option><option value="bc">Bottom Center</option><option value="tr">Top Right</option><option value="tl">Top Left</option></select></div>
                        <div class="form-group"><label>Font Size (pt)</label><input id="bn-sz" type="number" class="form-control" value="10" min="6" max="30"></div>
                        <div class="form-group"><label>Color</label><input id="bn-col" type="color" class="form-control" value="#0F172A" style="height:40px;padding:3px;"></div>
                    </div>
                    <p style="font-size:0.86rem;color:var(--text-muted);margin:8px 0 0;">Preview: <strong id="bn-prev">DOC-000001</strong></p>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="bn-go">Apply Bates Numbers</button></div>
                </div>`;
            const updatePrev = () => {
                const pre = panel.querySelector('#bn-pre').value;
                const suf = panel.querySelector('#bn-suf').value;
                const st = Math.max(0, parseInt(panel.querySelector('#bn-start').value, 10) || 0);
                const d = Math.max(1, parseInt(panel.querySelector('#bn-digits').value, 10) || 6);
                panel.querySelector('#bn-prev').textContent = pre + String(st).padStart(d, '0') + suf;
            };
            panel.querySelectorAll('input').forEach(i => i.addEventListener('input', updatePrev));
            panel.querySelector('#bn-go').addEventListener('click', async () => {
                prog.show('Stamping Bates numbers...', 40);
                try {
                    await window.LibLoader.load('pdfLib');
                    const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                    const font = await doc.embedFont(window.PDFLib.StandardFonts.HelveticaBold);
                    const pre = panel.querySelector('#bn-pre').value, suf = panel.querySelector('#bn-suf').value;
                    const st = Math.max(0, parseInt(panel.querySelector('#bn-start').value, 10) || 0);
                    const digits = Math.max(1, parseInt(panel.querySelector('#bn-digits').value, 10) || 6);
                    const sz = Math.max(6, Math.min(30, parseInt(panel.querySelector('#bn-sz').value, 10) || 10));
                    const pos = panel.querySelector('#bn-pos').value;
                    const [r, g, b] = hexToRgb(panel.querySelector('#bn-col').value);
                    doc.getPages().forEach((pg, idx) => {
                        const { width, height } = pg.getSize();
                        const text = safePdfText(pre + String(st + idx).padStart(digits, '0') + suf);
                        const tw = font.widthOfTextAtSize(text, sz);
                        const m = 24;
                        const x = pos.endsWith('r') ? width - tw - m : (pos.endsWith('l') ? m : (width - tw) / 2);
                        const y = pos.startsWith('t') ? height - m - sz : m;
                        pg.drawText(text, { x, y, size: sz, font, color: window.PDFLib.rgb(r, g, b) });
                    });
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Bates numbers stamped!', blob: blobFromPdfBytes(await doc.save()), filename: baseName(srcFile.name) + '-bates.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // 4. HEADER & FOOTER
    async function mountHeaderFooter(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <p style="font-size:0.86rem;color:var(--text-subtle);margin:0 0 12px;">Available tokens: <code>{page}</code>, <code>{total}</code>, <code>{date}</code>, <code>{filename}</code></p>
                    <div class="settings-grid">
                        <div class="form-group"><label>Header Left</label><input id="hf-hl" class="form-control" placeholder="Confidential"></div>
                        <div class="form-group"><label>Header Center</label><input id="hf-hc" class="form-control" placeholder="{filename}"></div>
                        <div class="form-group"><label>Header Right</label><input id="hf-hr" class="form-control" placeholder="{date}"></div>
                        <div class="form-group"><label>Footer Left</label><input id="hf-fl" class="form-control" placeholder="Company Name"></div>
                        <div class="form-group"><label>Footer Center</label><input id="hf-fc" class="form-control" value="Page {page} of {total}"></div>
                        <div class="form-group"><label>Footer Right</label><input id="hf-fr" class="form-control" placeholder=""></div>
                    </div>
                    <div style="display:flex;gap:16px;align-items:center;margin-top:8px;flex-wrap:wrap;">
                        <label>Size (pt): <input id="hf-sz" type="number" value="9" min="6" max="20" style="width:65px;"></label>
                        <label>Color: <input id="hf-col" type="color" value="#475569"></label>
                        <label><input id="hf-line" type="checkbox" checked> Draw divider lines</label>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="hf-go">Apply Header &amp; Footer</button></div>
                </div>`;
            panel.querySelector('#hf-go').addEventListener('click', async () => {
                prog.show('Applying headers & footers...', 40);
                try {
                    await window.LibLoader.load('pdfLib');
                    const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                    const font = await doc.embedFont(window.PDFLib.StandardFonts.Helvetica);
                    const pages = doc.getPages();
                    const sz = parseInt(panel.querySelector('#hf-sz').value, 10) || 9;
                    const [r, g, b] = hexToRgb(panel.querySelector('#hf-col').value);
                    const col = window.PDFLib.rgb(r, g, b);
                    const drawLine = panel.querySelector('#hf-line').checked;
                    const today = new Date().toISOString().slice(0, 10);
                    const fmt = (s, p, tot) => s.replace(/\{page\}/g, p).replace(/\{total\}/g, tot).replace(/\{date\}/g, today).replace(/\{filename\}/g, srcFile.name).replace(/[^\x20-\x7E]/g, ' ');
                    pages.forEach((pg, i) => {
                        const { width, height } = pg.getSize();
                        const m = 28;
                        const hl = fmt(panel.querySelector('#hf-hl').value, i + 1, pages.length);
                        const hc = fmt(panel.querySelector('#hf-hc').value, i + 1, pages.length);
                        const hr = fmt(panel.querySelector('#hf-hr').value, i + 1, pages.length);
                        const fl = fmt(panel.querySelector('#hf-fl').value, i + 1, pages.length);
                        const fc = fmt(panel.querySelector('#hf-fc').value, i + 1, pages.length);
                        const fr = fmt(panel.querySelector('#hf-fr').value, i + 1, pages.length);
                        if (hl) pg.drawText(hl, { x: m, y: height - 22, size: sz, font, color: col });
                        if (hc) pg.drawText(hc, { x: (width - font.widthOfTextAtSize(hc, sz)) / 2, y: height - 22, size: sz, font, color: col });
                        if (hr) pg.drawText(hr, { x: width - m - font.widthOfTextAtSize(hr, sz), y: height - 22, size: sz, font, color: col });
                        if (fl) pg.drawText(fl, { x: m, y: 18, size: sz, font, color: col });
                        if (fc) pg.drawText(fc, { x: (width - font.widthOfTextAtSize(fc, sz)) / 2, y: 18, size: sz, font, color: col });
                        if (fr) pg.drawText(fr, { x: width - m - font.widthOfTextAtSize(fr, sz), y: 18, size: sz, font, color: col });
                        if (drawLine && (hl || hc || hr)) pg.drawLine({ start: { x: m, y: height - 28 }, end: { x: width - m, y: height - 28 }, thickness: 0.5, color: col, opacity: 0.4 });
                        if (drawLine && (fl || fc || fr)) pg.drawLine({ start: { x: m, y: 31 }, end: { x: width - m, y: 31 }, thickness: 0.5, color: col, opacity: 0.4 });
                    });
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Header & footer added!', blob: blobFromPdfBytes(await doc.save()), filename: baseName(srcFile.name) + '-hf.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // 5. PDF N-UP (2, 4, 6, 9 pages per sheet)
    async function mountPdfNup(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label>Pages Per Sheet</label><select id="nu-n" class="form-control"><option value="2" selected>2-Up (2 × 1 Landscape)</option><option value="4">4-Up (2 × 2 Grid)</option><option value="6">6-Up (3 × 2 Landscape)</option><option value="9">9-Up (3 × 3 Grid)</option></select></div>
                        <div class="form-group"><label>Sheet Size</label><select id="nu-sz" class="form-control"><option value="a4" selected>A4</option><option value="letter">US Letter</option></select></div>
                        <div class="form-group"><label>Gap / Margin (pt)</label><input id="nu-gap" type="number" class="form-control" value="16" min="0" max="60"></div>
                        <div class="form-group" style="justify-content:center;"><label><input id="nu-border" type="checkbox" checked> Draw page borders</label></div>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="nu-go">Generate N-Up PDF</button></div>
                </div>`;
            panel.querySelector('#nu-go').addEventListener('click', async () => {
                prog.show('Arranging sheets...', 30);
                try {
                    await window.LibLoader.load('pdfLib');
                    const src = await window.PDFLib.PDFDocument.load(srcBytes);
                    const out = await window.PDFLib.PDFDocument.create();
                    const n = parseInt(panel.querySelector('#nu-n').value, 10);
                    const [cols, rows, land] = { 2: [2, 1, true], 4: [2, 2, false], 6: [3, 2, true], 9: [3, 3, false] }[n];
                    const [sw, sh] = PAGE_SIZES[panel.querySelector('#nu-sz').value];
                    const pw = land ? sh : sw, ph = land ? sw : sh;
                    const gap = parseFloat(panel.querySelector('#nu-gap').value) || 0;
                    const border = panel.querySelector('#nu-border').checked;
                    const cellW = (pw - gap * (cols + 1)) / cols;
                    const cellH = (ph - gap * (rows + 1)) / rows;
                    const srcPages = src.getPages();
                    for (let i = 0; i < srcPages.length; i += n) {
                        const sheet = out.addPage([pw, ph]);
                        for (let j = 0; j < n && (i + j) < srcPages.length; j++) {
                            const [emb] = await out.embedPages([srcPages[i + j]]);
                            const c = j % cols, r = Math.floor(j / cols);
                            const x0 = gap + c * (cellW + gap), y0 = ph - gap - (r + 1) * cellH - r * gap;
                            const scale = Math.min(cellW / emb.width, cellH / emb.height);
                            const dw = emb.width * scale, dh = emb.height * scale;
                            sheet.drawPage(emb, { x: x0 + (cellW - dw) / 2, y: y0 + (cellH - dh) / 2, width: dw, height: dh });
                            if (border) sheet.drawRectangle({ x: x0, y: y0, width: cellW, height: cellH, borderColor: window.PDFLib.rgb(0.75, 0.78, 0.84), borderWidth: 0.6 });
                        }
                    }
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: `Created ${out.getPageCount()} ${n}-up sheet(s)`, blob: blobFromPdfBytes(await out.save()), filename: baseName(srcFile.name) + `-${n}up.pdf`, origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // 6. PDF BOOKLET MAKER (True Saddle-Stitch Duplex Imposition)
    async function mountBookletMaker(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label>Sheet Size (Landscape Spread)</label><select id="bk-sz" class="form-control"><option value="a4" selected>A4 Spread (folds to A5 booklet)</option><option value="letter">US Letter Spread (folds to Half-Letter)</option></select></div>
                        <div class="form-group"><label>Center Gutter (pt)</label><input id="bk-gut" type="number" class="form-control" value="18" min="0" max="60"></div>
                    </div>
                    <p style="font-size:0.86rem;color:var(--text-muted);margin:8px 0 0;">Pages are automatically padded to a multiple of 4 and arranged for duplex short-edge flipping, folding, and stapling.</p>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="bk-go">Create Printable Booklet</button></div>
                </div>`;
            panel.querySelector('#bk-go').addEventListener('click', async () => {
                prog.show('Computing saddle-stitch imposition...', 35);
                try {
                    await window.LibLoader.load('pdfLib');
                    const src = await window.PDFLib.PDFDocument.load(srcBytes);
                    const out = await window.PDFLib.PDFDocument.create();
                    const pages = src.getPages();
                    const n = pages.length;
                    const padded = Math.ceil(n / 4) * 4;
                    const [sw, sh] = PAGE_SIZES[panel.querySelector('#bk-sz').value];
                    const pw = sh, ph = sw; // landscape spread
                    const gut = parseFloat(panel.querySelector('#bk-gut').value) || 0;
                    const halfW = (pw - gut * 3) / 2, availH = ph - gut * 2;

                    const place = async (sheet, pageIdx, isRight) => {
                        if (pageIdx < 0 || pageIdx >= n) return;
                        const [emb] = await out.embedPages([pages[pageIdx]]);
                        const sc = Math.min(halfW / emb.width, availH / emb.height);
                        const dw = emb.width * sc, dh = emb.height * sc;
                        const x0 = isRight ? gut * 2 + halfW : gut;
                        sheet.drawPage(emb, { x: x0 + (halfW - dw) / 2, y: gut + (availH - dh) / 2, width: dw, height: dh });
                    };
                    for (let i = 0; i < padded / 2; i++) {
                        const sheet = out.addPage([pw, ph]);
                        if (i % 2 === 0) {
                            await place(sheet, padded - 1 - i, false);
                            await place(sheet, i, true);
                        } else {
                            await place(sheet, i, false);
                            await place(sheet, padded - 1 - i, true);
                        }
                    }
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: `Booklet ready (${padded / 4} folded sheet(s))`, blob: blobFromPdfBytes(await out.save()), filename: baseName(srcFile.name) + '-booklet.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // 7, 8, 9. PDF TO MARKDOWN / JSON / CSV (Table Reconstruction)
    async function mountPdfStructuredExport(root, cfg, format) {
        const statusEl = document.createElement('div'), prog = createProgress(), outEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; prog.show(`Extracting ${format.toUpperCase()}...`, 20);
            try {
                await window.LibLoader.load('pdfjs');
                const pdf = await window.pdfjsLib.getDocument({ data: await readAsArrayBuffer(f) }).promise;
                const pagesData = [];
                for (let p = 1; p <= pdf.numPages; p++) {
                    prog.show(`Parsing page ${p}/${pdf.numPages}...`, 20 + (p / pdf.numPages) * 70);
                    const pg = await pdf.getPage(p);
                    const vp = pg.getViewport({ scale: 1 });
                    const tc = await pg.getTextContent();
                    pagesData.push({ page: p, width: Math.round(vp.width), height: Math.round(vp.height), items: tc.items });
                }
                let resultStr = '', mime = 'text/plain', ext = format;
                const getFontSize = (it) => Math.hypot(it.transform[0] || 0, it.transform[1] || 0) || it.height || 12;
                if (format === 'json') {
                    const clean = {
                        filename: f.name,
                        pageCount: pdf.numPages,
                        pages: pagesData.map(pd => ({
                            page: pd.page, width: pd.width, height: pd.height,
                            textBlocks: pd.items.filter(it => it.str.trim()).map(it => ({
                                text: it.str, x: Math.round(it.transform[4]), y: Math.round(it.transform[5]),
                                fontSize: Math.round(getFontSize(it)),
                            })),
                        })),
                    };
                    resultStr = JSON.stringify(clean, null, 2); mime = 'application/json';
                } else if (format === 'md') {
                    const allSizes = pagesData.flatMap(pd => pd.items.map(getFontSize));
                    allSizes.sort((a, b) => a - b);
                    const bodySize = allSizes[Math.floor(allSizes.length / 2)] || 12;
                    resultStr = pagesData.map(pd => {
                        const rows = [];
                        pd.items.filter(it => it.str.trim()).forEach(it => {
                            const y = Math.round(it.transform[5] / 4) * 4;
                            const fs = getFontSize(it);
                            let row = rows.find(r => Math.abs(r.y - y) <= 4);
                            if (!row) { row = { y, maxFs: fs, parts: [] }; rows.push(row); }
                            row.maxFs = Math.max(row.maxFs, fs);
                            row.parts.push({ x: it.transform[4], t: it.str });
                        });
                        rows.sort((a, b) => b.y - a.y);
                        const lines = rows.map(r => {
                            const txt = r.parts.sort((a, b) => a.x - b.x).map(x => x.t).join(' ').replace(/\s+/g, ' ').trim();
                            if (r.maxFs >= bodySize * 1.45) return `## ${txt}`;
                            if (r.maxFs >= bodySize * 1.18) return `### ${txt}`;
                            return txt;
                        });
                        return `<!-- Page ${pd.page} -->\n\n` + lines.join('\n\n');
                    }).join('\n\n---\n\n');
                    mime = 'text/markdown';
                } else {
                    const csvEscape = s => `"${String(s).replace(/"/g, '""')}"`;
                    const csvRows = [];
                    pagesData.forEach(pd => {
                        const rowMap = [];
                        pd.items.filter(it => it.str.trim()).forEach(it => {
                            const y = Math.round(it.transform[5]);
                            let row = rowMap.find(r => Math.abs(r.y - y) <= 5);
                            if (!row) { row = { y, cells: [] }; rowMap.push(row); }
                            row.cells.push({ x: it.transform[4], text: it.str.trim() });
                        });
                        rowMap.sort((a, b) => b.y - a.y);
                        rowMap.forEach(r => {
                            r.cells.sort((a, b) => a.x - b.x);
                            csvRows.push([pd.page, ...r.cells.map(c => c.text)].map(csvEscape).join(','));
                        });
                    });
                    resultStr = csvRows.join('\n'); mime = 'text/csv';
                }
                prog.hide(); trackProcess(cfg.slug);
                outEl.innerHTML = `<div class="tool-settings-panel"><textarea class="code-output" rows="13" readonly>${esc(resultStr)}</textarea><div class="tool-actions-bar"><button class="btn btn-primary" id="se-dl">↓ Download .${ext}</button><button class="btn btn-outline" id="se-cp">Copy Output</button></div></div>`;
                outEl.querySelector('#se-dl').addEventListener('click', () => downloadBlob(new Blob([resultStr], { type: mime }), `${baseName(f.name)}.${ext}`));
                outEl.querySelector('#se-cp').addEventListener('click', () => copyText(resultStr, 'Copied to clipboard'));
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, outEl);
    }

    // 10. EXTRACT EMBEDDED IMAGES FROM PDF
    async function mountExtractImages(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), gallery = document.createElement('div'), resultEl = document.createElement('div');
        gallery.className = 'file-list';
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; gallery.innerHTML = ''; resultEl.innerHTML = ''; statusEl.innerHTML = '';
            prog.show('Scanning PDF objects for embedded images...', 15);
            try {
                await window.LibLoader.load('pdfjs', 'jszip');
                const pdf = await window.pdfjsLib.getDocument({ data: await readAsArrayBuffer(f) }).promise;
                const zip = new window.JSZip();
                let count = 0;
                const OPS = window.pdfjsLib.OPS;
                for (let p = 1; p <= pdf.numPages; p++) {
                    prog.show(`Scanning page ${p}/${pdf.numPages}...`, 15 + (p / pdf.numPages) * 75);
                    const pg = await pdf.getPage(p);
                    const opList = await pg.getOperatorList();
                    const seen = new Set();
                    for (let i = 0; i < opList.fnArray.length; i++) {
                        if (opList.fnArray[i] === OPS.paintImageXObject || opList.fnArray[i] === OPS.paintJpegXObject) {
                            const name = opList.argsArray[i][0];
                            if (seen.has(name)) continue; seen.add(name);
                            try {
                                const imgObj = await new Promise((resolve) => pg.objs.get(name, resolve));
                                if (!imgObj || !imgObj.width || !imgObj.height) continue;
                                const c = document.createElement('canvas'); c.width = imgObj.width; c.height = imgObj.height;
                                const ctx = c.getContext('2d');
                                if (imgObj.bitmap) ctx.drawImage(imgObj.bitmap, 0, 0);
                                else if (imgObj.data) {
                                    const id = ctx.createImageData(imgObj.width, imgObj.height);
                                    const src = imgObj.data, dst = id.data;
                                    if (src.length === imgObj.width * imgObj.height * 4) dst.set(src);
                                    else if (src.length === imgObj.width * imgObj.height * 3) {
                                        for (let k = 0, m = 0; k < src.length; k += 3, m += 4) { dst[m] = src[k]; dst[m + 1] = src[k + 1]; dst[m + 2] = src[k + 2]; dst[m + 3] = 255; }
                                    } else continue;
                                    ctx.putImageData(id, 0, 0);
                                } else continue;
                                const blob = await canvasToBlob(c, 'image/png');
                                count++;
                                const fname = `image-${count}-p${p}.png`;
                                zip.file(fname, blob);
                                const url = URL.createObjectURL(blob);
                                gallery.insertAdjacentHTML('beforeend', `<div class="file-thumb-card" style="cursor:default;"><img src="${url}" alt="${fname}"><div class="file-thumb-name">${fname}</div><div class="file-thumb-size">${imgObj.width}×${imgObj.height} · ${formatBytes(blob.size)}</div><a class="btn btn-outline btn-sm" style="margin-top:6px;" href="${url}" download="${fname}">↓ Save</a></div>`);
                            } catch (_) {}
                        }
                    }
                }
                prog.hide(); trackProcess(cfg.slug);
                if (!count) {
                    statusEl.innerHTML = alertHtml('info', 'No embedded raster images found in this PDF. To render full pages as images instead, try PDF to JPG or PDF to PNG.');
                    return;
                }
                renderResultCard(resultEl, { title: `Extracted ${count} embedded image(s)`, blob: await zip.generateAsync({ type: 'blob' }), filename: baseName(f.name) + '-images.zip' });
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, gallery, resultEl);
    }

    // 11 & 12. PDF GRAYSCALE & DARK MODE / INVERT COLORS
    async function mountPdfColorTransform(root, cfg, mode) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = mode === 'invert'
                ? `<div class="tool-settings-panel"><div class="settings-grid"><div class="form-group"><label>Dark Mode Theme</label><select id="pc-theme" class="form-control"><option value="slate" selected>Midnight Slate (Soft Dark Reading)</option><option value="pure">Pure Color Invert</option><option value="sepia">Warm Night Sepia</option></select></div></div><div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="pc-go">Convert to Dark Mode PDF</button></div></div>`
                : `<div class="tool-settings-panel"><div class="settings-grid"><div class="form-group"><label>Grayscale Style</label><select id="pc-theme" class="form-control"><option value="gray" selected>Balanced Grayscale</option><option value="inksaver">Ink-Saver Draft (Lighter Background)</option></select></div></div><div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="pc-go">Convert to Grayscale</button></div></div>`;
            panel.querySelector('#pc-go').addEventListener('click', async () => {
                prog.show('Transforming PDF pages...', 10);
                try {
                    await window.LibLoader.load('pdfjs', 'pdfLib');
                    const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                    const outDoc = await window.PDFLib.PDFDocument.create();
                    const theme = panel.querySelector('#pc-theme').value;
                    for (let p = 1; p <= pdf.numPages; p++) {
                        prog.show(`Processing page ${p}/${pdf.numPages}...`, 10 + (p / pdf.numPages) * 80);
                        const pg = await pdf.getPage(p);
                        const vp1 = pg.getViewport({ scale: 1 }), vp = pg.getViewport({ scale: 1.7 });
                        const c = document.createElement('canvas'); c.width = vp.width; c.height = vp.height;
                        const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        await pg.render({ canvasContext: ctx, viewport: vp }).promise;
                        const id = ctx.getImageData(0, 0, c.width, c.height), d = id.data;
                        for (let i = 0; i < d.length; i += 4) {
                            if (theme === 'pure') { d[i] = 255 - d[i]; d[i + 1] = 255 - d[i + 1]; d[i + 2] = 255 - d[i + 2]; }
                            else if (theme === 'slate') { d[i] = 15 + (255 - d[i]) * 0.86; d[i + 1] = 23 + (255 - d[i + 1]) * 0.84; d[i + 2] = 42 + (255 - d[i + 2]) * 0.8; }
                            else if (theme === 'sepia') {
                                const g = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                                d[i] = 28 + (255 - g) * 0.82; d[i + 1] = 22 + (255 - g) * 0.72; d[i + 2] = 16 + (255 - g) * 0.55;
                            } else {
                                let g = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                                if (theme === 'inksaver') g = Math.min(255, g * 1.12 + 12);
                                d[i] = d[i + 1] = d[i + 2] = g;
                            }
                        }
                        ctx.putImageData(id, 0, 0);
                        const img = await outDoc.embedJpg(await (await canvasToBlob(c, 'image/jpeg', 0.88)).arrayBuffer());
                        const np = outDoc.addPage([vp1.width, vp1.height]);
                        np.drawImage(img, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                    }
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Converted PDF ready!', blob: blobFromPdfBytes(await outDoc.save()), filename: `${baseName(srcFile.name)}-${mode}.pdf`, origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    const HANDLERS = {
        'pdf-signature': mountPdfSignature,
        'pdf-form-filler': mountPdfFormFiller,
        'pdf-bates-numbering': mountBatesNumbering,
        'pdf-header-footer': mountHeaderFooter,
        'pdf-nup-layout': mountPdfNup,
        'pdf-booklet-maker': mountBookletMaker,
        'pdf-to-markdown': (r, c) => mountPdfStructuredExport(r, c, 'md'),
        'pdf-to-json': (r, c) => mountPdfStructuredExport(r, c, 'json'),
        'pdf-to-csv': (r, c) => mountPdfStructuredExport(r, c, 'csv'),
        'pdf-image-extractor': mountExtractImages,
        'pdf-grayscale': (r, c) => mountPdfColorTransform(r, c, 'grayscale'),
        'pdf-invert-colors': (r, c) => mountPdfColorTransform(r, c, 'invert'),
    };

    return { HANDLERS };
})();
