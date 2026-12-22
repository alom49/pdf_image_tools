/* FilePro Tools — Complete Client-Side PDF Processing Engine */
window.PdfEngine = (function () {
    'use strict';

    const { esc, formatBytes, baseName, createDropzone, createProgress, readAsArrayBuffer, readAsDataURL, loadImage, canvasToBlob, renderResultCard, parsePageRanges, blobFromPdfBytes, trackProcess, alertHtml, downloadBlob } = window.ToolUI;

    const PAGE_SIZES = {
        a4: [595.28, 841.89],
        a3: [841.89, 1190.55],
        a5: [419.53, 595.28],
        letter: [612, 792],
        legal: [612, 1008],
    };
    const MM_TO_PT = 2.83464567;

    function hexToRgb(hex) {
        const clean = String(hex || '#000000').replace('#', '');
        const n = parseInt(clean.length === 3 ? clean.split('').map(c => c + c).join('') : clean, 16) || 0;
        return [(n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255];
    }

    function safePdfText(str) {
        return String(str ?? '').replace(/[^\x20-\x7E\xA0-\xFF]/g, '?');
    }

    function isPngFile(file) {
        if (!file) return false;
        if (file.type === 'image/png') return true;
        return /\.png$/i.test(file.name || '');
    }

    async function renderPdfThumb(pdfDoc, pageNum, scale = 0.28, rotationExtra = 0) {
        const page = await pdfDoc.getPage(pageNum);
        const vp = page.getViewport({ scale, rotation: (page.rotate + rotationExtra) % 360 });
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.floor(vp.width));
        canvas.height = Math.max(1, Math.floor(vp.height));
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        await page.render({ canvasContext: ctx, viewport: vp }).promise;
        return { canvas, width: vp.width, height: vp.height };
    }

    // Pure-JS MD5 + RC4 for genuine PDF 1.4 128-bit Standard Encryption (V=2, R=3)
    const PdfCrypto = (function () {
        function md5Bytes(input) {
            const bytes = input instanceof Uint8Array ? input : new Uint8Array(input);
            const len = bytes.length;
            const nWords = (((len + 8) >>> 6) + 1) << 4;
            const words = new Uint32Array(nWords);
            for (let i = 0; i < len; i++) words[i >>> 2] |= bytes[i] << ((i % 4) << 3);
            words[len >>> 2] |= 0x80 << ((len % 4) << 3);
            words[nWords - 2] = (len << 3) >>> 0;
            words[nWords - 1] = len >>> 29;
            const K = new Uint32Array(64);
            for (let i = 0; i < 64; i++) K[i] = Math.floor(Math.abs(Math.sin(i + 1)) * 0x100000000) >>> 0;
            const S = [7,12,17,22,7,12,17,22,7,12,17,22,7,12,17,22,5,9,14,20,5,9,14,20,5,9,14,20,5,9,14,20,4,11,16,23,4,11,16,23,4,11,16,23,4,11,16,23,6,10,15,21,6,10,15,21,6,10,15,21,6,10,15,21];
            let a0 = 0x67452301, b0 = 0xefcdab89, c0 = 0x98badcfe, d0 = 0x10325476;
            for (let i = 0; i < nWords; i += 16) {
                let A = a0, B = b0, C = c0, D = d0;
                for (let j = 0; j < 64; j++) {
                    let F, g;
                    if (j < 16) { F = (B & C) | ((~B) & D); g = j; }
                    else if (j < 32) { F = (D & B) | ((~D) & C); g = (5 * j + 1) % 16; }
                    else if (j < 48) { F = B ^ C ^ D; g = (3 * j + 5) % 16; }
                    else { F = C ^ (B | (~D)); g = (7 * j) % 16; }
                    F = (F + A + K[j] + words[i + g]) >>> 0;
                    A = D; D = C; C = B;
                    B = (B + ((F << S[j]) | (F >>> (32 - S[j])))) >>> 0;
                }
                a0 = (a0 + A) >>> 0; b0 = (b0 + B) >>> 0; c0 = (c0 + C) >>> 0; d0 = (d0 + D) >>> 0;
            }
            const out = new Uint8Array(16);
            [a0, b0, c0, d0].forEach((w, idx) => {
                out[idx * 4] = w & 255; out[idx * 4 + 1] = (w >>> 8) & 255;
                out[idx * 4 + 2] = (w >>> 16) & 255; out[idx * 4 + 3] = (w >>> 24) & 255;
            });
            return out;
        }
        function rc4(key, data) {
            const S = new Uint8Array(256);
            for (let i = 0; i < 256; i++) S[i] = i;
            let j = 0;
            for (let i = 0; i < 256; i++) {
                j = (j + S[i] + key[i % key.length]) & 255;
                const tmp = S[i]; S[i] = S[j]; S[j] = tmp;
            }
            const out = new Uint8Array(data.length);
            let i = 0; j = 0;
            for (let k = 0; k < data.length; k++) {
                i = (i + 1) & 255;
                j = (j + S[i]) & 255;
                const tmp = S[i]; S[i] = S[j]; S[j] = tmp;
                out[k] = data[k] ^ S[(S[i] + S[j]) & 255];
            }
            return out;
        }
        function concat(...arrays) {
            const total = arrays.reduce((s, a) => s + a.length, 0);
            const out = new Uint8Array(total);
            let off = 0;
            for (const a of arrays) { out.set(a, off); off += a.length; }
            return out;
        }
        function padPassword(pw) {
            const PADDING = new Uint8Array([0x28,0xBF,0x4E,0x5E,0x4E,0x75,0x8A,0x41,0x64,0x00,0x4E,0x56,0xFF,0xFA,0x01,0x08,0x2E,0x2E,0x00,0xB6,0xD0,0x68,0x3E,0x80,0x2F,0x0C,0xA9,0xFE,0x64,0x53,0x69,0x7A]);
            const raw = new TextEncoder().encode(pw || '');
            const out = new Uint8Array(32);
            const take = Math.min(32, raw.length);
            out.set(raw.subarray(0, take), 0);
            if (take < 32) out.set(PADDING.subarray(0, 32 - take), take);
            return out;
        }
        function hex(u8) {
            return Array.from(u8).map(b => b.toString(16).padStart(2, '0')).join('').toUpperCase();
        }
        // Build a genuinely encrypted PDF 1.4 from array of { jpegBytes, wPt, hPt, wPx, hPx }
        function buildEncryptedPdf(pages, userPass, ownerPass, allowPrint = true, allowCopy = true) {
            const P = (0xFFFFF0C0 | (allowPrint ? 4 : 0) | (allowCopy ? 16 : 0)) | 0;
            const PBytes = new Uint8Array([P & 255, (P >>> 8) & 255, (P >>> 16) & 255, (P >>> 24) & 255]);
            const fileId = crypto.getRandomValues(new Uint8Array(16));
            const uPad = padPassword(userPass);
            const oPad = padPassword(ownerPass || userPass);
            // Owner key /O
            let oKey = md5Bytes(oPad);
            for (let i = 0; i < 50; i++) oKey = md5Bytes(oKey);
            let O = rc4(oKey, uPad);
            for (let i = 1; i <= 19; i++) {
                const tk = oKey.map(b => b ^ i);
                O = rc4(tk, O);
            }
            // Encryption key (128-bit)
            let encKey = md5Bytes(concat(uPad, O, PBytes, fileId));
            for (let i = 0; i < 50; i++) encKey = md5Bytes(encKey);
            // User key /U
            const PADDING = padPassword('');
            let U = rc4(encKey, md5Bytes(concat(PADDING, fileId)));
            for (let i = 1; i <= 19; i++) {
                const tk = encKey.map(b => b ^ i);
                U = rc4(tk, U);
            }
            U = concat(U, new Uint8Array(16));

            function objKey(objNum) {
                const ext = new Uint8Array([objNum & 255, (objNum >>> 8) & 255, (objNum >>> 16) & 255, 0, 0]);
                return md5Bytes(concat(encKey, ext)).subarray(0, 16);
            }

            const enc = new TextEncoder();
            const chunks = [];
            let offset = 0;
            const push = (val) => {
                const u8 = typeof val === 'string' ? enc.encode(val) : val;
                chunks.push(u8);
                offset += u8.length;
            };
            const xref = [0];
            const startObj = (num) => { xref[num] = offset; push(`${num} 0 obj\n`); };

            push('%PDF-1.4\n%\xE2\xE3\xCF\xD3\n');
            // 1: Catalog, 2: Pages
            startObj(1); push('<< /Type /Catalog /Pages 2 0 R >>\nendobj\n');
            const kids = pages.map((_, i) => `${3 + i * 3} 0 R`).join(' ');
            startObj(2); push(`<< /Type /Pages /Kids [ ${kids} ] /Count ${pages.length} >>\nendobj\n`);

            pages.forEach((pg, i) => {
                const pageNum = 3 + i * 3;
                const imgNum = pageNum + 1;
                const cntNum = pageNum + 2;
                const w = pg.wPt.toFixed(2), h = pg.hPt.toFixed(2);
                startObj(pageNum);
                push(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${w} ${h}] /Resources << /XObject << /Im0 ${imgNum} 0 R >> >> /Contents ${cntNum} 0 R >>\nendobj\n`);

                const encImg = rc4(objKey(imgNum), pg.jpegBytes);
                startObj(imgNum);
                push(`<< /Type /XObject /Subtype /Image /Width ${pg.wPx} /Height ${pg.hPx} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${encImg.length} >>\nstream\n`);
                push(encImg);
                push('\nendstream\nendobj\n');

                const streamStr = `q ${w} 0 0 ${h} 0 0 cm /Im0 Do Q`;
                const encCnt = rc4(objKey(cntNum), enc.encode(streamStr));
                startObj(cntNum);
                push(`<< /Length ${encCnt.length} >>\nstream\n`);
                push(encCnt);
                push('\nendstream\nendobj\n');
            });

            const encObjNum = 3 + pages.length * 3;
            startObj(encObjNum);
            push(`<< /Filter /Standard /V 2 /R 3 /Length 128 /P ${P} /O <${hex(O)}> /U <${hex(U)}> >>\nendobj\n`);

            const totalObjs = encObjNum + 1;
            const xrefOffset = offset;
            push(`xref\n0 ${totalObjs}\n0000000000 65535 f \n`);
            for (let i = 1; i < totalObjs; i++) {
                push(String(xref[i]).padStart(10, '0') + ' 00000 n \n');
            }
            push(`trailer\n<< /Size ${totalObjs} /Root 1 0 R /Encrypt ${encObjNum} 0 R /ID [<${hex(fileId)}> <${hex(fileId)}>] >>\nstartxref\n${xrefOffset}\n%%EOF\n`);
            return new Blob(chunks, { type: 'application/pdf' });
        }
        return { buildEncryptedPdf };
    })();

    // -------- 1. IMAGES TO PDF (JPG/PNG/WebP/BMP/Image/HEIC) --------
    async function mountImagesToPdf(root, cfg, isHeic = false) {
        let items = [];
        const dzWrap = createDropzone(cfg, async (files) => {
            prog.show('Preparing image previews...', 10);
            try {
                if (isHeic) await window.LibLoader.load('heic2any');
                for (let i = 0; i < files.length; i++) {
                    let f = files[i];
                    let blob = f;
                    if (isHeic && /\.(heic|heif)$/i.test(f.name)) {
                        const conv = await window.heic2any({ blob: f, toType: 'image/jpeg', quality: 0.92 });
                        blob = Array.isArray(conv) ? conv[0] : conv;
                    }
                    const url = URL.createObjectURL(blob);
                    items.push({ id: Math.random().toString(36).slice(2), name: f.name, size: blob.size, blob, url });
                    prog.show(`Loaded ${i + 1}/${files.length}`, ((i + 1) / files.length) * 100);
                }
                prog.hide();
                renderWorkspace();
            } catch (err) {
                prog.hide();
                statusEl.innerHTML = alertHtml('error', err.message || 'Could not load images.');
            }
        });

        const listEl = document.createElement('div');
        listEl.className = 'file-list';
        const settingsEl = document.createElement('div');
        settingsEl.className = 'tool-settings-panel';
        settingsEl.style.display = 'none';
        settingsEl.innerHTML = `
            <div class="settings-grid">
                <div class="form-group"><label for="i2p-size">Page Size</label>
                    <select id="i2p-size" class="form-control">
                        <option value="a4" selected>A4 (210 × 297 mm)</option>
                        <option value="a3">A3 (297 × 420 mm)</option>
                        <option value="letter">US Letter (8.5 × 11 in)</option>
                        <option value="legal">US Legal (8.5 × 14 in)</option>
                        <option value="original">Original Image Size</option>
                    </select>
                </div>
                <div class="form-group"><label for="i2p-orient">Orientation</label>
                    <select id="i2p-orient" class="form-control">
                        <option value="portrait" selected>Portrait</option>
                        <option value="landscape">Landscape</option>
                        <option value="auto">Auto (Match Image)</option>
                    </select>
                </div>
                <div class="form-group"><label for="i2p-margin">Margin</label>
                    <select id="i2p-margin" class="form-control">
                        <option value="0">None (0 mm)</option>
                        <option value="8" selected>Small (8 mm)</option>
                        <option value="16">Medium (16 mm)</option>
                        <option value="25">Large (25 mm)</option>
                    </select>
                </div>
                <div class="form-group"><label for="i2p-fit">Image Fit</label>
                    <select id="i2p-fit" class="form-control">
                        <option value="contain" selected>Fit (Preserve Full Image)</option>
                        <option value="cover">Fill Page (Crop Edges)</option>
                    </select>
                </div>
            </div>
            <div class="tool-actions-bar">
                <button type="button" class="btn btn-primary btn-lg" id="i2p-convert-btn">Convert to PDF</button>
                <button type="button" class="btn btn-outline" id="i2p-clear-btn">Clear All</button>
                <span style="font-size:0.84rem;color:var(--text-subtle);">Tip: Drag thumbnails to reorder pages.</span>
            </div>
        `;
        const prog = createProgress();
        const statusEl = document.createElement('div');
        const resultEl = document.createElement('div');
        root.innerHTML = '';
        root.append(dzWrap, listEl, settingsEl, prog.el, statusEl, resultEl);

        let sortableInst = null;
        async function renderWorkspace() {
            listEl.innerHTML = items.map(it => `
                <div class="file-thumb-card" data-id="${it.id}">
                    <button type="button" class="thumb-remove" data-rm="${it.id}" aria-label="Remove">×</button>
                    <img src="${it.url}" alt="${esc(it.name)}">
                    <div class="file-thumb-name">${esc(it.name)}</div>
                    <div class="file-thumb-size">${formatBytes(it.size)}</div>
                </div>
            `).join('');
            settingsEl.style.display = items.length ? 'block' : 'none';
            listEl.querySelectorAll('[data-rm]').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    items = items.filter(x => x.id !== btn.dataset.rm);
                    renderWorkspace();
                });
            });
            if (items.length > 1) {
                await window.LibLoader.load('sortable');
                if (sortableInst) sortableInst.destroy();
                sortableInst = window.Sortable.create(listEl, {
                    animation: 150,
                    onEnd: () => {
                        const order = Array.from(listEl.children).map(el => el.dataset.id);
                        items.sort((a, b) => order.indexOf(a.id) - order.indexOf(b.id));
                    },
                });
            }
        }

        settingsEl.querySelector('#i2p-clear-btn').addEventListener('click', () => { items = []; resultEl.innerHTML = ''; renderWorkspace(); });
        settingsEl.querySelector('#i2p-convert-btn').addEventListener('click', async () => {
            if (!items.length) return;
            statusEl.innerHTML = '';
            resultEl.innerHTML = '';
            prog.show('Loading PDF library...', 5);
            try {
                await window.LibLoader.load('pdfLib');
                const pdfDoc = await window.PDFLib.PDFDocument.create();
                const sizeKey = settingsEl.querySelector('#i2p-size').value;
                const orient = settingsEl.querySelector('#i2p-orient').value;
                const marginPt = parseFloat(settingsEl.querySelector('#i2p-margin').value) * MM_TO_PT;
                const fit = settingsEl.querySelector('#i2p-fit').value;

                let origTotal = 0;
                for (let i = 0; i < items.length; i++) {
                    prog.show(`Embedding image ${i + 1} of ${items.length}...`, 10 + (i / items.length) * 80);
                    const it = items[i];
                    origTotal += it.size;
                    const img = await loadImage(it.url);
                    const cvs = document.createElement('canvas');
                    cvs.width = img.naturalWidth;
                    cvs.height = img.naturalHeight;
                    const ctx = cvs.getContext('2d');
                    const isPng = it.blob.type === 'image/png' || it.blob.type === 'image/webp';
                    if (!isPng) { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cvs.width, cvs.height); }
                    ctx.drawImage(img, 0, 0);
                    const encoded = await canvasToBlob(cvs, isPng ? 'image/png' : 'image/jpeg', 0.92);
                    const buf = await encoded.arrayBuffer();
                    const pdfImg = isPng ? await pdfDoc.embedPng(buf) : await pdfDoc.embedJpg(buf);

                    let pw, ph;
                    if (sizeKey === 'original') {
                        pw = pdfImg.width + marginPt * 2;
                        ph = pdfImg.height + marginPt * 2;
                    } else {
                        const [sw, sh] = PAGE_SIZES[sizeKey];
                        const isLand = orient === 'landscape' || (orient === 'auto' && pdfImg.width > pdfImg.height);
                        pw = isLand ? sh : sw;
                        ph = isLand ? sw : sh;
                    }
                    const page = pdfDoc.addPage([pw, ph]);
                    const availW = Math.max(10, pw - marginPt * 2);
                    const availH = Math.max(10, ph - marginPt * 2);
                    const ratio = fit === 'cover'
                        ? Math.max(availW / pdfImg.width, availH / pdfImg.height)
                        : Math.min(availW / pdfImg.width, availH / pdfImg.height);
                    const dw = pdfImg.width * ratio;
                    const dh = pdfImg.height * ratio;
                    page.drawImage(pdfImg, { x: (pw - dw) / 2, y: (ph - dh) / 2, width: dw, height: dh });
                }
                prog.show('Finalizing PDF...', 96);
                const bytes = await pdfDoc.save();
                prog.hide();
                trackProcess(cfg.slug);
                renderResultCard(resultEl, {
                    title: `PDF created from ${items.length} image(s)`,
                    blob: blobFromPdfBytes(bytes),
                    filename: (items.length === 1 ? baseName(items[0].name) : 'images-combined') + '.pdf',
                    origSize: origTotal,
                });
            } catch (err) {
                prog.hide();
                statusEl.innerHTML = alertHtml('error', err.message || 'Conversion failed.');
            }
        });
    }

    // -------- 2. MERGE PDF --------
    async function mountMergePdf(root, cfg) {
        let filesArr = [];
        const dzWrap = createDropzone(cfg, async (files) => {
            for (const f of files) {
                filesArr.push({ id: Math.random().toString(36).slice(2), file: f, name: f.name, size: f.size });
            }
            renderList();
        });
        const listEl = document.createElement('div');
        listEl.className = 'file-list';
        const actions = document.createElement('div');
        actions.className = 'tool-actions-bar';
        actions.style.display = 'none';
        actions.innerHTML = `
            <button type="button" class="btn btn-primary btn-lg" id="mp-go">Merge PDF Files</button>
            <button type="button" class="btn btn-outline" id="mp-clear">Clear All</button>
            <span style="font-size:0.84rem;color:var(--text-subtle);">Drag cards to change merge order.</span>
        `;
        const prog = createProgress();
        const statusEl = document.createElement('div');
        const resultEl = document.createElement('div');
        root.innerHTML = '';
        root.append(dzWrap, listEl, actions, prog.el, statusEl, resultEl);

        let sortInst = null;
        async function renderList() {
            listEl.innerHTML = filesArr.map((it, idx) => `
                <div class="file-thumb-card" data-id="${it.id}">
                    <button type="button" class="thumb-remove" data-rm="${it.id}">×</button>
                    <div style="height:86px;display:flex;align-items:center;justify-content:center;background:var(--primary-soft);color:var(--primary);border-radius:8px;font-weight:800;font-size:1.3rem;margin-bottom:8px;">PDF #${idx + 1}</div>
                    <div class="file-thumb-name">${esc(it.name)}</div>
                    <div class="file-thumb-size">${formatBytes(it.size)}</div>
                </div>
            `).join('');
            actions.style.display = filesArr.length ? 'flex' : 'none';
            listEl.querySelectorAll('[data-rm]').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    filesArr = filesArr.filter(x => x.id !== btn.dataset.rm);
                    renderList();
                });
            });
            if (filesArr.length > 1) {
                await window.LibLoader.load('sortable');
                if (sortInst) sortInst.destroy();
                sortInst = window.Sortable.create(listEl, {
                    animation: 150,
                    onEnd: () => {
                        const order = Array.from(listEl.children).map(el => el.dataset.id);
                        filesArr.sort((a, b) => order.indexOf(a.id) - order.indexOf(b.id));
                    },
                });
            }
        }
        actions.querySelector('#mp-clear').addEventListener('click', () => { filesArr = []; resultEl.innerHTML = ''; renderList(); });
        actions.querySelector('#mp-go').addEventListener('click', async () => {
            if (filesArr.length < 2) {
                statusEl.innerHTML = alertHtml('warning', 'Please add at least 2 PDF files to merge.');
                return;
            }
            statusEl.innerHTML = '';
            resultEl.innerHTML = '';
            prog.show('Loading PDF engine...', 10);
            try {
                await window.LibLoader.load('pdfLib');
                const merged = await window.PDFLib.PDFDocument.create();
                let totalBytes = 0;
                for (let i = 0; i < filesArr.length; i++) {
                    prog.show(`Merging ${filesArr[i].name}...`, 15 + (i / filesArr.length) * 75);
                    totalBytes += filesArr[i].size;
                    const buf = await readAsArrayBuffer(filesArr[i].file);
                    const src = await window.PDFLib.PDFDocument.load(buf, { ignoreEncryption: false });
                    const pages = await merged.copyPages(src, src.getPageIndices());
                    pages.forEach(p => merged.addPage(p));
                }
                const out = await merged.save();
                prog.hide();
                trackProcess(cfg.slug);
                renderResultCard(resultEl, {
                    title: `Merged ${filesArr.length} PDFs (${merged.getPageCount()} pages)`,
                    blob: blobFromPdfBytes(out),
                    filename: 'merged.pdf',
                    origSize: totalBytes,
                });
            } catch (err) {
                prog.hide();
                statusEl.innerHTML = alertHtml('error', 'Merge failed: ' + (err.message || 'Check that files are valid and not password-locked.'));
            }
        });
    }

    // -------- 3. SPLIT PDF --------
    async function mountSplitPdf(root, cfg) {
        let srcFile = null, srcBytes = null, pageCount = 0;
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const panel = document.createElement('div');
        const resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0];
            statusEl.innerHTML = ''; resultEl.innerHTML = '';
            prog.show('Reading PDF...', 30);
            try {
                await window.LibLoader.load('pdfLib');
                srcBytes = await readAsArrayBuffer(srcFile);
                const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                pageCount = doc.getPageCount();
                prog.hide();
                panel.innerHTML = `
                    <div class="tool-settings-panel">
                        <p style="margin:0 0 12px;"><strong>${esc(srcFile.name)}</strong> — ${pageCount} page(s) (${formatBytes(srcFile.size)})</p>
                        <div class="settings-grid">
                            <div class="form-group"><label for="sp-mode">Split Mode</label>
                                <select id="sp-mode" class="form-control">
                                    <option value="ranges">Custom page ranges (single PDF)</option>
                                    <option value="every">Split every N pages (ZIP)</option>
                                    <option value="all">Extract every page separately (ZIP)</option>
                                </select>
                            </div>
                            <div class="form-group" id="sp-val-wrap"><label for="sp-val">Page Range (e.g., 1-3, 5)</label>
                                <input id="sp-val" class="form-control" type="text" value="1-${Math.min(pageCount, 2)}">
                            </div>
                        </div>
                        <div class="tool-actions-bar">
                            <button type="button" class="btn btn-primary btn-lg" id="sp-go">Split PDF</button>
                        </div>
                    </div>
                `;
                const modeSel = panel.querySelector('#sp-mode');
                const valWrap = panel.querySelector('#sp-val-wrap');
                const valInput = panel.querySelector('#sp-val');
                modeSel.addEventListener('change', () => {
                    if (modeSel.value === 'all') valWrap.style.display = 'none';
                    else if (modeSel.value === 'every') {
                        valWrap.style.display = 'flex';
                        valWrap.querySelector('label').textContent = 'Pages per chunk (N)';
                        valInput.value = '1';
                    } else {
                        valWrap.style.display = 'flex';
                        valWrap.querySelector('label').textContent = 'Page Range (e.g., 1-3, 5)';
                        valInput.value = `1-${Math.min(pageCount, 2)}`;
                    }
                });
                panel.querySelector('#sp-go').addEventListener('click', async () => {
                    try {
                        prog.show('Splitting PDF...', 25);
                        const src = await window.PDFLib.PDFDocument.load(srcBytes);
                        const mode = modeSel.value;
                        if (mode === 'ranges') {
                            const pages = parsePageRanges(valInput.value, pageCount);
                            if (!pages.length) throw new Error('Enter valid page numbers between 1 and ' + pageCount + '.');
                            const out = await window.PDFLib.PDFDocument.create();
                            const copied = await out.copyPages(src, pages.map(p => p - 1));
                            copied.forEach(p => out.addPage(p));
                            const bytes = await out.save();
                            prog.hide(); trackProcess(cfg.slug);
                            renderResultCard(resultEl, {
                                title: `Extracted ${pages.length} page(s)`,
                                blob: blobFromPdfBytes(bytes),
                                filename: baseName(srcFile.name) + '-split.pdf',
                                origSize: srcFile.size,
                            });
                        } else {
                            await window.LibLoader.load('jszip');
                            const zip = new window.JSZip();
                            const step = mode === 'all' ? 1 : Math.max(1, parseInt(valInput.value, 10) || 1);
                            let part = 1;
                            for (let start = 0; start < pageCount; start += step) {
                                const end = Math.min(pageCount, start + step);
                                const indices = [];
                                for (let i = start; i < end; i++) indices.push(i);
                                const chunk = await window.PDFLib.PDFDocument.create();
                                const copied = await chunk.copyPages(src, indices);
                                copied.forEach(p => chunk.addPage(p));
                                zip.file(`${baseName(srcFile.name)}-part-${part}.pdf`, await chunk.save());
                                part++;
                                prog.show(`Creating part ${part - 1}...`, 25 + (end / pageCount) * 65);
                            }
                            const zipBlob = await zip.generateAsync({ type: 'blob' });
                            prog.hide(); trackProcess(cfg.slug);
                            renderResultCard(resultEl, {
                                title: `Split into ${part - 1} PDF file(s)`,
                                blob: zipBlob,
                                filename: baseName(srcFile.name) + '-split.zip',
                                origSize: srcFile.size,
                            });
                        }
                    } catch (err) {
                        prog.hide(); statusEl.innerHTML = alertHtml('error', err.message);
                    }
                });
            } catch (err) {
                prog.hide(); statusEl.innerHTML = alertHtml('error', err.message || 'Invalid PDF.');
            }
        });
        root.innerHTML = '';
        root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // -------- 4. VISUAL PAGE PICKER (ORGANIZE / DELETE / EXTRACT / ROTATE) --------
    async function mountVisualPdfEditor(root, cfg, mode) {
        let srcFile = null, srcBytes = null, pageStates = [];
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const toolbar = document.createElement('div');
        const grid = document.createElement('div');
        grid.className = 'pdf-page-grid';
        const resultEl = document.createElement('div');

        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0];
            statusEl.innerHTML = ''; resultEl.innerHTML = ''; grid.innerHTML = ''; toolbar.innerHTML = '';
            prog.show('Rendering page thumbnails...', 10);
            try {
                await window.LibLoader.load('pdfjs', 'pdfLib');
                srcBytes = await readAsArrayBuffer(srcFile);
                const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                pageStates = [];
                for (let p = 1; p <= pdf.numPages; p++) {
                    const thumb = await renderPdfThumb(pdf, p, 0.28);
                    pageStates.push({ origPage: p, rot: 0, selected: mode === 'extract' && p === 1, deleted: false, canvas: thumb.canvas });
                    prog.show(`Rendering page ${p}/${pdf.numPages}...`, 10 + (p / pdf.numPages) * 85);
                }
                prog.hide();
                renderToolbar();
                renderGrid();
            } catch (err) {
                prog.hide();
                statusEl.innerHTML = alertHtml('error', err.message || 'Could not load PDF.');
            }
        });

        function renderToolbar() {
            const btnLabel = { organize: 'Save Organized PDF', delete: 'Delete Selected Pages', extract: 'Extract Selected Pages', rotate: 'Save Rotated PDF' }[mode];
            const tip = {
                organize: 'Drag thumbnails to reorder, rotate individual pages, or click × to remove pages.',
                delete: 'Click pages to mark them for deletion (red highlight), then click Delete Selected Pages.',
                extract: 'Click pages to select them (blue highlight) or enter ranges below.',
                rotate: 'Use Rotate All buttons or click individual page rotate buttons.',
            }[mode];
            toolbar.innerHTML = `
                <div class="tool-settings-panel">
                    <p style="margin:0 0 12px;font-size:0.9rem;">${tip}</p>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                        ${mode === 'rotate' || mode === 'organize' ? `
                            <button type="button" class="btn btn-outline btn-sm" id="ve-rot-all-r">↻ Rotate All +90°</button>
                            <button type="button" class="btn btn-outline btn-sm" id="ve-rot-all-l">↺ Rotate All -90°</button>
                        ` : ''}
                        ${mode === 'extract' ? `
                            <input type="text" id="ve-range" class="form-control" style="max-width:200px;" placeholder="e.g. 1-3, 5">
                            <button type="button" class="btn btn-outline btn-sm" id="ve-apply-range">Apply Range</button>
                        ` : ''}
                        <button type="button" class="btn btn-primary" id="ve-save">${btnLabel}</button>
                    </div>
                </div>
            `;
            toolbar.querySelector('#ve-rot-all-r')?.addEventListener('click', () => { pageStates.forEach(s => s.rot = (s.rot + 90) % 360); renderGrid(); });
            toolbar.querySelector('#ve-rot-all-l')?.addEventListener('click', () => { pageStates.forEach(s => s.rot = (s.rot + 270) % 360); renderGrid(); });
            toolbar.querySelector('#ve-apply-range')?.addEventListener('click', () => {
                const picked = parsePageRanges(toolbar.querySelector('#ve-range').value, pageStates.length);
                pageStates.forEach(s => { s.selected = picked.includes(s.origPage); });
                renderGrid();
            });
            toolbar.querySelector('#ve-save').addEventListener('click', savePdf);
        }

        let sortInst = null;
        async function renderGrid() {
            grid.innerHTML = '';
            pageStates.forEach((s, idx) => {
                const card = document.createElement('div');
                card.className = 'pdf-page-card' + (s.selected ? ' selected' : '') + (s.deleted ? ' marked-delete' : '');
                card.dataset.orig = String(s.origPage);
                s.canvas.style.transform = `rotate(${s.rot}deg)`;
                card.appendChild(s.canvas);
                const lbl = document.createElement('div');
                lbl.className = 'pdf-page-label';
                lbl.textContent = `Page ${s.origPage}` + (s.rot ? ` (${s.rot}°)` : '');
                card.appendChild(lbl);
                if (mode === 'rotate' || mode === 'organize') {
                    const tools = document.createElement('div');
                    tools.className = 'pdf-page-tools';
                    const rb = document.createElement('button');
                    rb.type = 'button'; rb.className = 'btn btn-outline btn-sm'; rb.textContent = '↻';
                    rb.addEventListener('click', (e) => { e.stopPropagation(); s.rot = (s.rot + 90) % 360; renderGrid(); });
                    tools.appendChild(rb);
                    if (mode === 'organize') {
                        const db = document.createElement('button');
                        db.type = 'button'; db.className = 'btn btn-outline btn-sm'; db.textContent = s.deleted ? '↺' : '×';
                        db.addEventListener('click', (e) => { e.stopPropagation(); s.deleted = !s.deleted; renderGrid(); });
                        tools.appendChild(db);
                    }
                    card.appendChild(tools);
                }
                if (mode === 'delete') card.addEventListener('click', () => { s.deleted = !s.deleted; renderGrid(); });
                if (mode === 'extract') card.addEventListener('click', () => { s.selected = !s.selected; renderGrid(); });
                grid.appendChild(card);
            });
            if (mode === 'organize' && pageStates.length > 1) {
                await window.LibLoader.load('sortable');
                if (sortInst) sortInst.destroy();
                sortInst = window.Sortable.create(grid, {
                    animation: 150,
                    onEnd: () => {
                        const order = Array.from(grid.children).map(el => parseInt(el.dataset.orig, 10));
                        pageStates.sort((a, b) => order.indexOf(a.origPage) - order.indexOf(b.origPage));
                    },
                });
            }
        }

        async function savePdf() {
            statusEl.innerHTML = '';
            const keep = mode === 'extract'
                ? pageStates.filter(s => s.selected)
                : pageStates.filter(s => !s.deleted);
            if (!keep.length) {
                statusEl.innerHTML = alertHtml('warning', 'At least one page must remain in the output PDF.');
                return;
            }
            prog.show('Rebuilding PDF...', 40);
            try {
                const src = await window.PDFLib.PDFDocument.load(srcBytes);
                const out = await window.PDFLib.PDFDocument.create();
                const copied = await out.copyPages(src, keep.map(k => k.origPage - 1));
                copied.forEach((p, idx) => {
                    const addRot = keep[idx].rot;
                    if (addRot) p.setRotation(window.PDFLib.degrees((p.getRotation().angle + addRot) % 360));
                    out.addPage(p);
                });
                const bytes = await out.save();
                prog.hide(); trackProcess(cfg.slug);
                renderResultCard(resultEl, {
                    title: `Saved ${keep.length} page(s)`,
                    blob: blobFromPdfBytes(bytes),
                    filename: `${baseName(srcFile.name)}-${mode}.pdf`,
                    origSize: srcFile.size,
                });
            } catch (err) {
                prog.hide(); statusEl.innerHTML = alertHtml('error', err.message);
            }
        }

        root.innerHTML = '';
        root.append(dzWrap, prog.el, statusEl, toolbar, grid, resultEl);
    }

    // -------- 5. PDF TO IMAGE (JPG/PNG/WebP) --------
    async function mountPdfToImage(root, cfg, format) {
        const mime = format === 'png' ? 'image/png' : (format === 'webp' ? 'image/webp' : 'image/jpeg');
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const panel = document.createElement('div');
        const gallery = document.createElement('div');
        gallery.className = 'file-list';
        const resultEl = document.createElement('div');

        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; statusEl.innerHTML = ''; gallery.innerHTML = ''; resultEl.innerHTML = '';
            srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="p2i-dpi">Resolution / Scale</label>
                            <select id="p2i-dpi" class="form-control">
                                <option value="1">Standard (72 DPI)</option>
                                <option value="1.5">Sharp (108 DPI)</option>
                                <option value="2" selected>High (144 DPI)</option>
                                <option value="3">Print (216 DPI)</option>
                            </select>
                        </div>
                        ${format !== 'png' ? `<div class="form-group"><label for="p2i-q">Quality: <span id="p2i-qv">90</span>%</label><input id="p2i-q" type="range" min="30" max="100" value="90"></div>` : ''}
                    </div>
                    <div class="tool-actions-bar">
                        <button type="button" class="btn btn-primary btn-lg" id="p2i-go">Convert to ${format.toUpperCase()}</button>
                    </div>
                </div>
            `;
            panel.querySelector('#p2i-q')?.addEventListener('input', (e) => panel.querySelector('#p2i-qv').textContent = e.target.value);
            panel.querySelector('#p2i-go').addEventListener('click', async () => {
                gallery.innerHTML = ''; resultEl.innerHTML = '';
                prog.show('Loading PDF.js...', 5);
                try {
                    await window.LibLoader.load('pdfjs', 'jszip');
                    const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                    const scale = parseFloat(panel.querySelector('#p2i-dpi').value);
                    const q = (parseInt(panel.querySelector('#p2i-q')?.value || '90', 10)) / 100;
                    const zip = new window.JSZip();
                    const outputs = [];
                    for (let p = 1; p <= pdf.numPages; p++) {
                        prog.show(`Rendering page ${p}/${pdf.numPages}...`, 10 + (p / pdf.numPages) * 80);
                        const page = await pdf.getPage(p);
                        const vp = page.getViewport({ scale });
                        const c = document.createElement('canvas');
                        c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
                        const ctx = c.getContext('2d');
                        if (format !== 'png') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); }
                        await page.render({ canvasContext: ctx, viewport: vp }).promise;
                        const blob = await canvasToBlob(c, mime, q);
                        const fname = `${baseName(srcFile.name)}-page-${p}.${format}`;
                        zip.file(fname, blob);
                        const url = URL.createObjectURL(blob);
                        outputs.push({ fname, blob, url });
                        gallery.insertAdjacentHTML('beforeend', `
                            <div class="file-thumb-card" style="cursor:default;">
                                <img src="${url}" alt="Page ${p}">
                                <div class="file-thumb-name">Page ${p}</div>
                                <div class="file-thumb-size">${formatBytes(blob.size)}</div>
                                <a class="btn btn-outline btn-sm" style="margin-top:6px;" href="${url}" download="${esc(fname)}">↓ Save</a>
                            </div>
                        `);
                    }
                    const dlBlob = outputs.length === 1 ? outputs[0].blob : await zip.generateAsync({ type: 'blob' });
                    const dlName = outputs.length === 1 ? outputs[0].fname : `${baseName(srcFile.name)}-${format}.zip`;
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, {
                        title: `Converted ${outputs.length} page(s) to ${format.toUpperCase()}`,
                        blob: dlBlob, filename: dlName, origSize: srcFile.size,
                    });
                } catch (err) {
                    prog.hide(); statusEl.innerHTML = alertHtml('error', err.message);
                }
            });
        });
        root.innerHTML = '';
        root.append(dzWrap, prog.el, statusEl, panel, gallery, resultEl);
    }

    // -------- 6. COMPRESS PDF (SMART LOSSLESS + RASTER + SIZE GUARANTEE) --------
    async function mountCompressPdf(root, cfg, preset = 'recommended') {
        const PRESETS = {
            extreme: { dpi: 0.9, quality: 38, gray: false, mode: 'raster' },
            recommended: { dpi: 1.15, quality: 55, gray: false, mode: 'smart' },
            low: { dpi: 1.35, quality: 72, gray: false, mode: 'smart' },
            custom: { dpi: 1.15, quality: 58, gray: false, mode: 'raster' },
        };
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const panel = document.createElement('div');
        const resultEl = document.createElement('div');

        // Candidate A: Lossless structural optimization (keeps crisp vector text & fonts)
        async function tryLosslessOptimize(rawBytes, stripMeta) {
            const doc = await window.PDFLib.PDFDocument.load(rawBytes.slice(0), { ignoreEncryption: true, updateMetadata: false });
            if (stripMeta) {
                doc.setTitle('');
                doc.setAuthor('');
                doc.setSubject('');
                doc.setKeywords([]);
                doc.setCreator('');
                doc.setProducer('');
            }
            const bytes = await doc.save({ useObjectStreams: true, addDefaultPage: false });
            return { bytes, label: 'Lossless optimization (vector text preserved)' };
        }

        // Candidate B: Rasterize pages at given scale & JPEG quality
        async function tryRasterCompress(pdf, scale, q, gray, onStep) {
            const outDoc = await window.PDFLib.PDFDocument.create();
            for (let p = 1; p <= pdf.numPages; p++) {
                if (onStep) onStep(p, pdf.numPages);
                const page = await pdf.getPage(p);
                const vpOrig = page.getViewport({ scale: 1 });
                const vp = page.getViewport({ scale });
                const c = document.createElement('canvas');
                c.width = Math.max(1, Math.floor(vp.width));
                c.height = Math.max(1, Math.floor(vp.height));
                const ctx = c.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, c.width, c.height);
                await page.render({ canvasContext: ctx, viewport: vp }).promise;
                if (gray) {
                    const id = ctx.getImageData(0, 0, c.width, c.height);
                    for (let i = 0; i < id.data.length; i += 4) {
                        const g = 0.299 * id.data[i] + 0.587 * id.data[i + 1] + 0.114 * id.data[i + 2];
                        id.data[i] = id.data[i + 1] = id.data[i + 2] = g;
                    }
                    ctx.putImageData(id, 0, 0);
                }
                const jpgBlob = await canvasToBlob(c, 'image/jpeg', q);
                const jpgImg = await outDoc.embedJpg(await jpgBlob.arrayBuffer());
                const np = outDoc.addPage([vpOrig.width, vpOrig.height]);
                np.drawImage(jpgImg, { x: 0, y: 0, width: vpOrig.width, height: vpOrig.height });
            }
            const bytes = await outDoc.save({ useObjectStreams: true, addDefaultPage: false });
            return { bytes, label: `Re-compressed (${scale.toFixed(2)}× scale, ${Math.round(q * 100)}% JPEG${gray ? ', grayscale' : ''})` };
        }

        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            const def = PRESETS[preset] || PRESETS.recommended;
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <p style="margin:0 0 12px;"><strong>${esc(srcFile.name)}</strong> (${formatBytes(srcFile.size)})</p>
                    <div class="settings-grid">
                        <div class="form-group"><label for="cp-preset">Compression Level</label>
                            <select id="cp-preset" class="form-control">
                                <option value="extreme" ${preset === 'extreme' ? 'selected' : ''}>Extreme (Smallest Size)</option>
                                <option value="recommended" ${preset === 'recommended' ? 'selected' : ''}>Recommended (Smart Smaller Output)</option>
                                <option value="low" ${preset === 'low' ? 'selected' : ''}>Low (Lossless First, Best Clarity)</option>
                                <option value="custom" ${preset === 'custom' ? 'selected' : ''}>Custom Settings</option>
                            </select>
                        </div>
                        <div class="form-group"><label for="cp-dpi">Render Scale: <span id="cp-dpiv">${def.dpi}</span>x</label>
                            <input id="cp-dpi" type="range" min="0.5" max="2.0" step="0.05" value="${def.dpi}">
                        </div>
                        <div class="form-group"><label for="cp-q">JPEG Quality: <span id="cp-qv">${def.quality}</span>%</label>
                            <input id="cp-q" type="range" min="15" max="90" value="${def.quality}">
                        </div>
                        <div class="form-group" style="justify-content:center;gap:6px;">
                            <label><input id="cp-gray" type="checkbox"> Convert to Grayscale (smaller)</label>
                            <label><input id="cp-meta" type="checkbox" checked> Strip extra metadata</label>
                            <label><input id="cp-guard" type="checkbox" checked> Never output a larger file</label>
                        </div>
                    </div>
                    <div class="tool-actions-bar">
                        <button type="button" class="btn btn-primary btn-lg" id="cp-go">Compress PDF</button>
                    </div>
                </div>
            `;
            const pSel = panel.querySelector('#cp-preset');
            const dpiI = panel.querySelector('#cp-dpi');
            const qI = panel.querySelector('#cp-q');
            pSel.addEventListener('change', () => {
                const p = PRESETS[pSel.value];
                dpiI.value = p.dpi; qI.value = p.quality;
                panel.querySelector('#cp-dpiv').textContent = p.dpi;
                panel.querySelector('#cp-qv').textContent = p.quality;
            });
            dpiI.addEventListener('input', () => panel.querySelector('#cp-dpiv').textContent = dpiI.value);
            qI.addEventListener('input', () => panel.querySelector('#cp-qv').textContent = qI.value);

            panel.querySelector('#cp-go').addEventListener('click', async () => {
                resultEl.innerHTML = ''; statusEl.innerHTML = '';
                prog.show('Analyzing PDF structure...', 8);
                try {
                    await window.LibLoader.load('pdfjs', 'pdfLib');
                    const level = pSel.value;
                    const scale = parseFloat(dpiI.value);
                    const q = parseInt(qI.value, 10) / 100;
                    const gray = panel.querySelector('#cp-gray').checked;
                    const stripMeta = panel.querySelector('#cp-meta').checked;
                    const guard = panel.querySelector('#cp-guard').checked;

                    const candidates = [];

                    // Step 1: Always try lossless structural optimization first (keeps crisp text & often shrinks PDFs!)
                    try {
                        prog.show('Testing lossless optimization...', 15);
                        const lossless = await tryLosslessOptimize(srcBytes, stripMeta);
                        candidates.push(lossless);
                    } catch (_) {}

                    // Step 2: Try rasterized compression at user settings
                    const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                    const raster1 = await tryRasterCompress(pdf, scale, q, gray, (p, total) => {
                        prog.show(`Compressing page ${p}/${total}...`, 22 + (p / total) * 55);
                    });
                    candidates.push(raster1);

                    // Pick the smallest candidate so far
                    candidates.sort((a, b) => a.bytes.byteLength - b.bytes.byteLength);
                    let best = candidates[0];

                    // Step 3: If even the smallest candidate is STILL >= original and preset is extreme/recommended,
                    // auto-try one stronger pass (lower scale/quality) to genuinely shrink image-heavy PDFs.
                    if (best.bytes.byteLength >= srcFile.size && level !== 'low' && (scale > 0.75 || q > 0.4)) {
                        const tighterScale = Math.max(0.65, scale * 0.72);
                        const tighterQ = Math.max(0.28, q * 0.68);
                        prog.show('Auto-tuning for a smaller file size...', 84);
                        const raster2 = await tryRasterCompress(pdf, tighterScale, tighterQ, gray, (p, total) => {
                            prog.show(`Stronger pass: page ${p}/${total}...`, 82 + (p / total) * 14);
                        });
                        if (raster2.bytes.byteLength < best.bytes.byteLength) {
                            best = raster2;
                        }
                    }

                    prog.hide();
                    trackProcess(cfg.slug);

                    if (guard && best.bytes.byteLength >= srcFile.size) {
                        statusEl.innerHTML = alertHtml('info', 'This PDF is already tightly optimized (text/vector PDFs are often much smaller than rasterized images). Kept the original file so the size did not increase. To force a smaller raster copy, try lower Render Scale (0.6×), lower Quality (25–35%), and enable Grayscale.');
                        renderResultCard(resultEl, {
                            title: 'Already optimized — kept original smallest file',
                            blob: new Blob([srcBytes], { type: 'application/pdf' }),
                            filename: srcFile.name,
                            origSize: srcFile.size,
                        });
                        return;
                    }

                    const increased = best.bytes.byteLength > srcFile.size;
                    if (increased) {
                        statusEl.innerHTML = alertHtml('warning', 'The selected settings produced a larger file than the original. Lower Render Scale / JPEG Quality or turn on "Never output a larger file".');
                    }
                    renderResultCard(resultEl, {
                        title: increased
                            ? 'Output is larger than original'
                            : `Compression complete — ${best.label}`,
                        blob: blobFromPdfBytes(best.bytes),
                        filename: baseName(srcFile.name) + '-compressed.pdf',
                        origSize: srcFile.size,
                    });
                } catch (err) {
                    prog.hide(); statusEl.innerHTML = alertHtml('error', err.message);
                }
            });
        });
        root.innerHTML = '';
        root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // -------- 7. ADD WATERMARK / PAGE NUMBERS --------
    async function mountPageNumbers(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const panel = document.createElement('div');
        const resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="pn-pos">Position</label>
                            <select id="pn-pos" class="form-control">
                                <option value="bottom-center" selected>Bottom Center</option>
                                <option value="bottom-right">Bottom Right</option>
                                <option value="bottom-left">Bottom Left</option>
                                <option value="top-center">Top Center</option>
                                <option value="top-right">Top Right</option>
                            </select>
                        </div>
                        <div class="form-group"><label for="pn-fmt">Format</label>
                            <select id="pn-fmt" class="form-control">
                                <option value="{n}">1, 2, 3</option>
                                <option value="Page {n}">Page 1, Page 2</option>
                                <option value="Page {n} of {total}" selected>Page 1 of N</option>
                                <option value="{n} / {total}">1 / N</option>
                            </select>
                        </div>
                        <div class="form-group"><label for="pn-start">Start Number</label><input id="pn-start" type="number" class="form-control" value="1" min="0"></div>
                        <div class="form-group"><label for="pn-size">Font Size (pt)</label><input id="pn-size" type="number" class="form-control" value="11" min="6" max="48"></div>
                        <div class="form-group"><label for="pn-color">Color</label><input id="pn-color" type="color" class="form-control" value="#334155" style="height:40px;padding:3px;"></div>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="pn-go">Add Page Numbers</button></div>
                </div>
            `;
            panel.querySelector('#pn-go').addEventListener('click', async () => {
                prog.show('Adding page numbers...', 40);
                try {
                    await window.LibLoader.load('pdfLib');
                    const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                    const font = await doc.embedFont(window.PDFLib.StandardFonts.Helvetica);
                    const pages = doc.getPages();
                    const pos = panel.querySelector('#pn-pos').value;
                    const fmt = panel.querySelector('#pn-fmt').value;
                    const startRaw = parseInt(panel.querySelector('#pn-start').value, 10);
                    const start = Number.isNaN(startRaw) ? 1 : Math.max(0, startRaw);
                    const sz = Math.max(6, Math.min(72, parseInt(panel.querySelector('#pn-size').value, 10) || 11));
                    const [r, g, b] = hexToRgb(panel.querySelector('#pn-color').value);
                    const total = pages.length + start - 1;
                    pages.forEach((p, idx) => {
                        const { width, height } = p.getSize();
                        const text = safePdfText(fmt.replace('{n}', String(start + idx)).replace('{total}', String(total)));
                        const tw = font.widthOfTextAtSize(text, sz);
                        const margin = 28;
                        let x = (width - tw) / 2, y = margin;
                        if (pos.endsWith('right')) x = width - tw - margin;
                        if (pos.endsWith('left')) x = margin;
                        if (pos.startsWith('top')) y = height - margin - sz;
                        p.drawText(text, { x, y, size: sz, font, color: window.PDFLib.rgb(r, g, b) });
                    });
                    const out = await doc.save();
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Page numbers added!', blob: blobFromPdfBytes(out), filename: baseName(srcFile.name) + '-numbered.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    async function mountWatermarkPdf(root, cfg) {
        let srcFile = null, srcBytes = null, wmImgFile = null;
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const panel = document.createElement('div');
        const resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile); wmImgFile = null;
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="wm-type">Type</label>
                            <select id="wm-type" class="form-control"><option value="text" selected>Text Watermark</option><option value="image">Image / Logo Watermark</option></select>
                        </div>
                        <div class="form-group" id="wm-text-wrap"><label for="wm-text">Watermark Text</label><input id="wm-text" class="form-control" value="CONFIDENTIAL"></div>
                        <div class="form-group" id="wm-img-wrap" style="display:none;"><label for="wm-img">Logo Image</label><input id="wm-img" type="file" class="form-control" accept="image/png,image/jpeg"></div>
                        <div class="form-group"><label for="wm-size">Size</label><input id="wm-size" type="number" class="form-control" value="44" min="10" max="140"></div>
                        <div class="form-group"><label for="wm-op">Opacity: <span id="wm-opv">30</span>%</label><input id="wm-op" type="range" min="5" max="100" value="30"></div>
                        <div class="form-group"><label for="wm-ang">Angle (°)</label><input id="wm-ang" type="number" class="form-control" value="45" min="-180" max="180"></div>
                        <div class="form-group"><label for="wm-col">Color</label><input id="wm-col" type="color" class="form-control" value="#2563EB" style="height:40px;padding:3px;"></div>
                    </div>
                    <label style="display:inline-flex;gap:6px;align-items:center;margin-top:8px;font-size:0.9rem;"><input id="wm-tile" type="checkbox"> Tile across entire page</label>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="wm-go">Apply Watermark</button></div>
                </div>
            `;
            panel.querySelector('#wm-op').addEventListener('input', e => panel.querySelector('#wm-opv').textContent = e.target.value);
            panel.querySelector('#wm-type').addEventListener('change', e => {
                const isImg = e.target.value === 'image';
                panel.querySelector('#wm-text-wrap').style.display = isImg ? 'none' : 'flex';
                panel.querySelector('#wm-img-wrap').style.display = isImg ? 'flex' : 'none';
            });
            panel.querySelector('#wm-img').addEventListener('change', e => { wmImgFile = e.target.files[0] || null; });
            panel.querySelector('#wm-go').addEventListener('click', async () => {
                prog.show('Applying watermark...', 35);
                try {
                    await window.LibLoader.load('pdfLib');
                    const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                    const type = panel.querySelector('#wm-type').value;
                    const opacity = parseInt(panel.querySelector('#wm-op').value, 10) / 100;
                    const angleRaw = parseInt(panel.querySelector('#wm-ang').value, 10);
                    const angle = Number.isNaN(angleRaw) ? 0 : angleRaw;
                    const rad = angle * Math.PI / 180;
                    const cosA = Math.cos(rad), sinA = Math.sin(rad);
                    const tile = panel.querySelector('#wm-tile').checked;
                    const pages = doc.getPages();
                    if (type === 'image') {
                        if (!wmImgFile) throw new Error('Please choose a PNG or JPG logo image.');
                        const buf = await readAsArrayBuffer(wmImgFile);
                        const img = isPngFile(wmImgFile) ? await doc.embedPng(buf) : await doc.embedJpg(buf);
                        const szPct = Math.max(10, parseInt(panel.querySelector('#wm-size').value, 10) || 40);
                        pages.forEach(p => {
                            const { width, height } = p.getSize();
                            const w = width * (szPct / 150);
                            const h = (img.height / img.width) * w;
                            // Pivot around page center so rotated logo stays centered
                            const dx = (w * cosA - h * sinA) / 2;
                            const dy = (w * sinA + h * cosA) / 2;
                            p.drawImage(img, { x: width / 2 - dx, y: height / 2 - dy, width: w, height: h, opacity, rotate: window.PDFLib.degrees(angle) });
                        });
                    } else {
                        const font = await doc.embedFont(window.PDFLib.StandardFonts.HelveticaBold);
                        const text = safePdfText(panel.querySelector('#wm-text').value || 'WATERMARK');
                        const size = Math.max(10, Math.min(140, parseInt(panel.querySelector('#wm-size').value, 10) || 44));
                        const [r, g, b] = hexToRgb(panel.querySelector('#wm-col').value);
                        pages.forEach(p => {
                            const { width, height } = p.getSize();
                            const tw = font.widthOfTextAtSize(text, size);
                            if (tile) {
                                const stepX = Math.max(120, tw * 0.65 + 90);
                                for (let y = 40; y < height; y += size * 4) {
                                    for (let x = -20; x < width; x += stepX) {
                                        p.drawText(text, { x, y, size: size * 0.65, font, opacity, color: window.PDFLib.rgb(r, g, b), rotate: window.PDFLib.degrees(angle) });
                                    }
                                }
                            } else {
                                const dx = (tw * cosA - size * 0.7 * sinA) / 2;
                                const dy = (tw * sinA + size * 0.7 * cosA) / 2;
                                p.drawText(text, { x: width / 2 - dx, y: height / 2 - dy, size, font, opacity, color: window.PDFLib.rgb(r, g, b), rotate: window.PDFLib.degrees(angle) });
                            }
                        });
                    }
                    const out = await doc.save();
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Watermark applied!', blob: blobFromPdfBytes(out), filename: baseName(srcFile.name) + '-watermarked.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // -------- 8. ADD TEXT / ADD IMAGE TO PDF (LIVE CANVAS PLACEMENT) --------
    async function mountOverlayOnPdf(root, cfg, kind) {
        let srcFile = null, srcBytes = null, pdfDocJs = null, curPage = 1, vpScale = 1.0, imgData = null;
        let placeX = 0.2, placeY = 0.2;
        const statusEl = document.createElement('div');
        const prog = createProgress();
        const panel = document.createElement('div');
        const stage = document.createElement('div');
        stage.className = 'preview-stage'; stage.style.display = 'none';
        const resultEl = document.createElement('div');

        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile); imgData = null;
            prog.show('Rendering PDF preview...', 30);
            try {
                await window.LibLoader.load('pdfjs', 'pdfLib');
                pdfDocJs = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                curPage = 1; prog.hide();
                panel.innerHTML = `
                    <div class="tool-settings-panel">
                        <div class="settings-grid">
                            <div class="form-group"><label for="ov-page">Target Page (1–${pdfDocJs.numPages})</label><input id="ov-page" type="number" class="form-control" min="1" max="${pdfDocJs.numPages}" value="1"></div>
                            ${kind === 'text' ? `
                                <div class="form-group"><label for="ov-text">Text to Insert</label><input id="ov-text" class="form-control" value="Approved"></div>
                                <div class="form-group"><label for="ov-size">Font Size (pt)</label><input id="ov-size" type="number" class="form-control" value="22" min="8" max="96"></div>
                                <div class="form-group"><label for="ov-col">Color</label><input id="ov-col" type="color" class="form-control" value="#2563EB" style="height:40px;padding:3px;"></div>
                            ` : `
                                <div class="form-group"><label for="ov-img">Image / Signature (PNG/JPG)</label><input id="ov-img" type="file" class="form-control" accept="image/png,image/jpeg"></div>
                                <div class="form-group"><label for="ov-w">Width (% of page)</label><input id="ov-w" type="range" min="5" max="90" value="28"></div>
                                <div class="form-group"><label for="ov-op">Opacity (%)</label><input id="ov-op" type="range" min="15" max="100" value="100"></div>
                            `}
                        </div>
                        <p style="font-size:0.84rem;color:var(--text-subtle);margin:10px 0 0;">Click anywhere on the preview below to set the exact placement position.</p>
                        <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="ov-save">Save PDF</button></div>
                    </div>
                `;
                const canvas = document.createElement('canvas');
                canvas.style.cursor = 'crosshair';
                stage.innerHTML = ''; stage.appendChild(canvas); stage.style.display = 'block';

                const drawPreview = async () => {
                    const page = await pdfDocJs.getPage(curPage);
                    const vp = page.getViewport({ scale: 1.0 });
                    vpScale = Math.min(1.0, 680 / vp.width);
                    const svp = page.getViewport({ scale: vpScale });
                    canvas.width = svp.width; canvas.height = svp.height;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
                    await page.render({ canvasContext: ctx, viewport: svp }).promise;
                    const px = placeX * canvas.width, py = placeY * canvas.height;
                    if (kind === 'text') {
                        const txt = panel.querySelector('#ov-text').value;
                        const sz = (parseInt(panel.querySelector('#ov-size').value, 10) || 20) * vpScale;
                        ctx.font = `bold ${sz}px Helvetica, sans-serif`;
                        ctx.fillStyle = panel.querySelector('#ov-col').value;
                        ctx.fillText(txt, px, py);
                        ctx.strokeStyle = '#2563EB'; ctx.strokeRect(px - 2, py - sz, ctx.measureText(txt).width + 4, sz + 6);
                    } else if (imgData) {
                        const w = canvas.width * (parseInt(panel.querySelector('#ov-w').value, 10) / 100);
                        const h = (imgData.el.naturalHeight / imgData.el.naturalWidth) * w;
                        ctx.save();
                        ctx.globalAlpha = parseInt(panel.querySelector('#ov-op').value, 10) / 100;
                        ctx.drawImage(imgData.el, px, py, w, h);
                        ctx.restore();
                        ctx.strokeStyle = '#2563EB'; ctx.strokeRect(px, py, w, h);
                    } else {
                        ctx.fillStyle = '#2563EB'; ctx.beginPath(); ctx.arc(px, py, 6, 0, Math.PI * 2); ctx.fill();
                    }
                };
                drawPreview();

                canvas.addEventListener('click', (e) => {
                    const rect = canvas.getBoundingClientRect();
                    placeX = Math.max(0, Math.min(0.95, (e.clientX - rect.left) / rect.width));
                    placeY = Math.max(0, Math.min(0.95, (e.clientY - rect.top) / rect.height));
                    drawPreview();
                });
                panel.querySelector('#ov-page').addEventListener('change', (e) => {
                    curPage = Math.max(1, Math.min(pdfDocJs.numPages, parseInt(e.target.value, 10) || 1));
                    drawPreview();
                });
                if (kind === 'text') {
                    ['#ov-text', '#ov-size', '#ov-col'].forEach(sel => panel.querySelector(sel).addEventListener('input', drawPreview));
                } else {
                    panel.querySelector('#ov-img').addEventListener('change', async (e) => {
                        const f = e.target.files[0]; if (!f) return;
                        const url = await readAsDataURL(f);
                        const el = await loadImage(url);
                        imgData = { file: f, el };
                        drawPreview();
                    });
                    ['#ov-w', '#ov-op'].forEach(sel => panel.querySelector(sel).addEventListener('input', drawPreview));
                }

                panel.querySelector('#ov-save').addEventListener('click', async () => {
                    prog.show('Saving PDF...', 40);
                    try {
                        const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                        const pg = doc.getPage(curPage - 1);
                        const { width, height } = pg.getSize();
                        if (kind === 'text') {
                            const font = await doc.embedFont(window.PDFLib.StandardFonts.HelveticaBold);
                            const sz = parseInt(panel.querySelector('#ov-size').value, 10) || 20;
                            const [r, g, b] = hexToRgb(panel.querySelector('#ov-col').value);
                            pg.drawText(safePdfText(panel.querySelector('#ov-text').value), {
                                x: placeX * width, y: height - placeY * height, size: sz, font, color: window.PDFLib.rgb(r, g, b),
                            });
                        } else {
                            if (!imgData) throw new Error('Please upload an image or signature first.');
                            const buf = await readAsArrayBuffer(imgData.file);
                            const emb = isPngFile(imgData.file) ? await doc.embedPng(buf) : await doc.embedJpg(buf);
                            const w = width * (parseInt(panel.querySelector('#ov-w').value, 10) / 100);
                            const h = (emb.height / emb.width) * w;
                            pg.drawImage(emb, {
                                x: placeX * width, y: height - placeY * height - h, width: w, height: h,
                                opacity: parseInt(panel.querySelector('#ov-op').value, 10) / 100,
                            });
                        }
                        const out = await doc.save();
                        prog.hide(); trackProcess(cfg.slug);
                        renderResultCard(resultEl, { title: 'Saved updated PDF!', blob: blobFromPdfBytes(out), filename: baseName(srcFile.name) + '-edited.pdf', origSize: srcFile.size });
                    } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
                });
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, stage, resultEl);
    }

    // -------- 9. CROP & RESIZE PDF --------
    async function mountCropPdf(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="cr-t">Top Margin (mm)</label><input id="cr-t" type="number" class="form-control" value="10" min="0" max="150"></div>
                        <div class="form-group"><label for="cr-r">Right Margin (mm)</label><input id="cr-r" type="number" class="form-control" value="10" min="0" max="150"></div>
                        <div class="form-group"><label for="cr-b">Bottom Margin (mm)</label><input id="cr-b" type="number" class="form-control" value="10" min="0" max="150"></div>
                        <div class="form-group"><label for="cr-l">Left Margin (mm)</label><input id="cr-l" type="number" class="form-control" value="10" min="0" max="150"></div>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="cr-go">Crop PDF Pages</button></div>
                </div>
            `;
            panel.querySelector('#cr-go').addEventListener('click', async () => {
                prog.show('Cropping pages...', 45);
                try {
                    await window.LibLoader.load('pdfLib');
                    const doc = await window.PDFLib.PDFDocument.load(srcBytes);
                    const t = Math.max(0, parseFloat(panel.querySelector('#cr-t').value || 0) * MM_TO_PT);
                    const r = Math.max(0, parseFloat(panel.querySelector('#cr-r').value || 0) * MM_TO_PT);
                    const b = Math.max(0, parseFloat(panel.querySelector('#cr-b').value || 0) * MM_TO_PT);
                    const l = Math.max(0, parseFloat(panel.querySelector('#cr-l').value || 0) * MM_TO_PT);
                    doc.getPages().forEach(p => {
                        const { width, height } = p.getSize();
                        const cl = Math.min(l, Math.max(0, width - 20));
                        const cb = Math.min(b, Math.max(0, height - 20));
                        const nw = Math.max(20, width - cl - r);
                        const nh = Math.max(20, height - t - cb);
                        p.setCropBox(cl, cb, nw, nh);
                        p.setMediaBox(cl, cb, nw, nh);
                    });
                    const out = await doc.save();
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'PDF cropped!', blob: blobFromPdfBytes(out), filename: baseName(srcFile.name) + '-cropped.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    async function mountResizePdf(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="rs-size">Target Page Size</label>
                            <select id="rs-size" class="form-control">
                                <option value="a4" selected>A4 (210 × 297 mm)</option>
                                <option value="a3">A3 (297 × 420 mm)</option>
                                <option value="a5">A5 (148 × 210 mm)</option>
                                <option value="letter">US Letter (8.5 × 11 in)</option>
                                <option value="legal">US Legal (8.5 × 14 in)</option>
                            </select>
                        </div>
                        <div class="form-group"><label for="rs-orient">Orientation</label>
                            <select id="rs-orient" class="form-control"><option value="portrait">Portrait</option><option value="landscape">Landscape</option></select>
                        </div>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="rs-go">Resize PDF</button></div>
                </div>
            `;
            panel.querySelector('#rs-go').addEventListener('click', async () => {
                prog.show('Resizing pages...', 45);
                try {
                    await window.LibLoader.load('pdfLib');
                    const src = await window.PDFLib.PDFDocument.load(srcBytes);
                    const out = await window.PDFLib.PDFDocument.create();
                    const [sw, sh] = PAGE_SIZES[panel.querySelector('#rs-size').value];
                    const isLand = panel.querySelector('#rs-orient').value === 'landscape';
                    const tw = isLand ? sh : sw, th = isLand ? sw : sh;
                    const pages = src.getPages();
                    for (let i = 0; i < pages.length; i++) {
                        const [emb] = await out.embedPages([pages[i]]);
                        const scale = Math.min(tw / emb.width, th / emb.height);
                        const dw = emb.width * scale, dh = emb.height * scale;
                        const np = out.addPage([tw, th]);
                        np.drawPage(emb, { x: (tw - dw) / 2, y: (th - dh) / 2, width: dw, height: dh });
                    }
                    const bytes = await out.save();
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'PDF resized!', blob: blobFromPdfBytes(bytes), filename: baseName(srcFile.name) + '-resized.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // -------- 10. PROTECT PDF (REAL 128-BIT RC4 ENCRYPTION) & UNLOCK PDF --------
    async function mountProtectPdf(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <p style="margin:0 0 12px;"><strong>${esc(srcFile.name)}</strong> — Encrypted locally with standard PDF 1.4 RC4 128-bit password security.</p>
                    <div class="settings-grid">
                        <div class="form-group"><label for="pr-pw">Open Password</label><input id="pr-pw" type="password" class="form-control" placeholder="Enter strong password"></div>
                        <div class="form-group"><label for="pr-pw2">Confirm Password</label><input id="pr-pw2" type="password" class="form-control" placeholder="Re-enter password"></div>
                    </div>
                    <div style="display:flex;gap:16px;margin-top:8px;font-size:0.9rem;">
                        <label><input id="pr-print" type="checkbox" checked> Allow Printing</label>
                        <label><input id="pr-copy" type="checkbox"> Allow Copying</label>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="pr-go">Encrypt &amp; Protect PDF</button></div>
                </div>
            `;
            panel.querySelector('#pr-go').addEventListener('click', async () => {
                const pw = panel.querySelector('#pr-pw').value;
                const pw2 = panel.querySelector('#pr-pw2').value;
                if (pw.length < 3) { statusEl.innerHTML = alertHtml('warning', 'Please enter a password of at least 3 characters.'); return; }
                if (pw !== pw2) { statusEl.innerHTML = alertHtml('error', 'Passwords do not match.'); return; }
                statusEl.innerHTML = ''; resultEl.innerHTML = '';
                prog.show('Encrypting PDF locally...', 10);
                try {
                    await window.LibLoader.load('pdfjs');
                    const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                    const pagePayloads = [];
                    for (let p = 1; p <= pdf.numPages; p++) {
                        prog.show(`Securing page ${p}/${pdf.numPages}...`, 10 + (p / pdf.numPages) * 80);
                        const page = await pdf.getPage(p);
                        const vp1 = page.getViewport({ scale: 1 });
                        const vp = page.getViewport({ scale: 1.8 });
                        const c = document.createElement('canvas');
                        c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
                        const ctx = c.getContext('2d');
                        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        await page.render({ canvasContext: ctx, viewport: vp }).promise;
                        const jb = await canvasToBlob(c, 'image/jpeg', 0.9);
                        pagePayloads.push({ jpegBytes: new Uint8Array(await jb.arrayBuffer()), wPt: vp1.width, hPt: vp1.height, wPx: c.width, hPx: c.height });
                    }
                    const blob = PdfCrypto.buildEncryptedPdf(pagePayloads, pw, pw + '_owner', panel.querySelector('#pr-print').checked, panel.querySelector('#pr-copy').checked);
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, {
                        title: 'PDF encrypted with 128-bit password protection!',
                        blob, filename: baseName(srcFile.name) + '-protected.pdf', origSize: srcFile.size,
                    });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    async function mountUnlockPdf(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="alert alert-info"><span>For authorized documents only: enter the valid document password to create an unlocked copy.</span></div>
                    <div class="form-group" style="max-width:360px;"><label for="ul-pw">Current PDF Password</label><input id="ul-pw" type="password" class="form-control" placeholder="Enter PDF password"></div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="ul-go">Unlock PDF</button></div>
                </div>
            `;
            panel.querySelector('#ul-go').addEventListener('click', async () => {
                const pw = panel.querySelector('#ul-pw').value;
                statusEl.innerHTML = ''; resultEl.innerHTML = '';
                prog.show('Verifying password & decrypting...', 20);
                try {
                    await window.LibLoader.load('pdfjs', 'pdfLib');
                    const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0), password: pw }).promise;
                    const outDoc = await window.PDFLib.PDFDocument.create();
                    for (let p = 1; p <= pdf.numPages; p++) {
                        prog.show(`Saving unlocked page ${p}/${pdf.numPages}...`, 20 + (p / pdf.numPages) * 70);
                        const page = await pdf.getPage(p);
                        const vp1 = page.getViewport({ scale: 1 });
                        const vp = page.getViewport({ scale: 2.0 });
                        const c = document.createElement('canvas');
                        c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
                        const ctx = c.getContext('2d');
                        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        await page.render({ canvasContext: ctx, viewport: vp }).promise;
                        const jb = await canvasToBlob(c, 'image/jpeg', 0.92);
                        const img = await outDoc.embedJpg(await jb.arrayBuffer());
                        const np = outDoc.addPage([vp1.width, vp1.height]);
                        np.drawImage(img, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                    }
                    const bytes = await outDoc.save();
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'PDF unlocked successfully!', blob: blobFromPdfBytes(bytes), filename: baseName(srcFile.name) + '-unlocked.pdf', origSize: srcFile.size });
                } catch (err) {
                    prog.hide();
                    statusEl.innerHTML = alertHtml('error', err.name === 'PasswordException' ? 'Incorrect password. Please enter the valid password for this PDF.' : err.message);
                }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // -------- 11. REDACT PDF (PERMANENT RASTER BURN) --------
    async function mountRedactPdf(root, cfg) {
        let srcFile = null, srcBytes = null, pdfJs = null, curPage = 1, boxes = {};
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), stage = document.createElement('div'), resultEl = document.createElement('div');
        stage.className = 'preview-stage'; stage.style.display = 'none';
        let activeMouseUp = null;
        const dzWrap = createDropzone(cfg, async (files) => {
            if (activeMouseUp) { window.removeEventListener('mouseup', activeMouseUp); activeMouseUp = null; }
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile); boxes = {};
            prog.show('Loading PDF...', 30);
            try {
                await window.LibLoader.load('pdfjs', 'pdfLib');
                pdfJs = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                curPage = 1; prog.hide();
                panel.innerHTML = `
                    <div class="tool-settings-panel">
                        <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                            <button type="button" class="btn btn-outline btn-sm" id="rd-prev">← Prev</button>
                            <span id="rd-info" style="font-weight:600;">Page 1 / ${pdfJs.numPages}</span>
                            <button type="button" class="btn btn-outline btn-sm" id="rd-next">Next →</button>
                            <button type="button" class="btn btn-outline btn-sm" id="rd-clear">Clear Page Boxes</button>
                            <button type="button" class="btn btn-primary" id="rd-apply">Apply Permanent Redaction</button>
                        </div>
                        <p style="font-size:0.84rem;color:var(--text-subtle);margin:8px 0 0;">Click and drag on the page below to draw black redaction rectangles. Output pages are permanently flattened into images so hidden text cannot be copied.</p>
                    </div>
                `;
                const canvas = document.createElement('canvas'); canvas.style.cursor = 'crosshair';
                stage.innerHTML = ''; stage.appendChild(canvas); stage.style.display = 'block';
                let baseCanvas = document.createElement('canvas'), drawing = false, startX = 0, startY = 0;

                const renderPage = async () => {
                    panel.querySelector('#rd-info').textContent = `Page ${curPage} / ${pdfJs.numPages}`;
                    const pg = await pdfJs.getPage(curPage);
                    const vp = pg.getViewport({ scale: 1.25 });
                    baseCanvas.width = canvas.width = vp.width; baseCanvas.height = canvas.height = vp.height;
                    const bctx = baseCanvas.getContext('2d'); bctx.fillStyle = '#fff'; bctx.fillRect(0, 0, vp.width, vp.height);
                    await pg.render({ canvasContext: bctx, viewport: vp }).promise;
                    paintOverlay();
                };
                const paintOverlay = (tempBox = null) => {
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(baseCanvas, 0, 0);
                    ctx.fillStyle = '#000';
                    (boxes[curPage] || []).forEach(b => ctx.fillRect(b.x * canvas.width, b.y * canvas.height, b.w * canvas.width, b.h * canvas.height));
                    if (tempBox) { ctx.fillStyle = 'rgba(0,0,0,0.7)'; ctx.fillRect(tempBox.x, tempBox.y, tempBox.w, tempBox.h); }
                };
                canvas.addEventListener('mousedown', (e) => {
                    const r = canvas.getBoundingClientRect();
                    drawing = true;
                    startX = (e.clientX - r.left) * (canvas.width / r.width);
                    startY = (e.clientY - r.top) * (canvas.height / r.height);
                });
                canvas.addEventListener('mousemove', (e) => {
                    if (!drawing) return;
                    const r = canvas.getBoundingClientRect();
                    const cx = (e.clientX - r.left) * (canvas.width / r.width);
                    const cy = (e.clientY - r.top) * (canvas.height / r.height);
                    paintOverlay({ x: Math.min(startX, cx), y: Math.min(startY, cy), w: Math.abs(cx - startX), h: Math.abs(cy - startY) });
                });
                activeMouseUp = (e) => {
                    if (!drawing) return; drawing = false;
                    const r = canvas.getBoundingClientRect();
                    const cx = (e.clientX - r.left) * (canvas.width / r.width);
                    const cy = (e.clientY - r.top) * (canvas.height / r.height);
                    const w = Math.abs(cx - startX), h = Math.abs(cy - startY);
                    if (w > 4 && h > 4) {
                        boxes[curPage] = boxes[curPage] || [];
                        boxes[curPage].push({ x: Math.min(startX, cx) / canvas.width, y: Math.min(startY, cy) / canvas.height, w: w / canvas.width, h: h / canvas.height });
                    }
                    paintOverlay();
                };
                window.addEventListener('mouseup', activeMouseUp);
                panel.querySelector('#rd-prev').addEventListener('click', () => { if (curPage > 1) { curPage--; renderPage(); } });
                panel.querySelector('#rd-next').addEventListener('click', () => { if (curPage < pdfJs.numPages) { curPage++; renderPage(); } });
                panel.querySelector('#rd-clear').addEventListener('click', () => { boxes[curPage] = []; paintOverlay(); });
                panel.querySelector('#rd-apply').addEventListener('click', async () => {
                    prog.show('Burning redactions permanently...', 15);
                    try {
                        const out = await window.PDFLib.PDFDocument.create();
                        for (let p = 1; p <= pdfJs.numPages; p++) {
                            prog.show(`Redacting page ${p}/${pdfJs.numPages}...`, 15 + (p / pdfJs.numPages) * 75);
                            const pg = await pdfJs.getPage(p);
                            const vp1 = pg.getViewport({ scale: 1 });
                            const vp = pg.getViewport({ scale: 2 });
                            const c = document.createElement('canvas'); c.width = vp.width; c.height = vp.height;
                            const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                            await pg.render({ canvasContext: ctx, viewport: vp }).promise;
                            ctx.fillStyle = '#000';
                            (boxes[p] || []).forEach(b => ctx.fillRect(b.x * c.width, b.y * c.height, b.w * c.width, b.h * c.height));
                            const img = await out.embedJpg(await (await canvasToBlob(c, 'image/jpeg', 0.9)).arrayBuffer());
                            const np = out.addPage([vp1.width, vp1.height]);
                            np.drawImage(img, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                        }
                        const bytes = await out.save();
                        prog.hide(); trackProcess(cfg.slug);
                        renderResultCard(resultEl, { title: 'Redacted PDF ready!', blob: blobFromPdfBytes(bytes), filename: baseName(srcFile.name) + '-redacted.pdf', origSize: srcFile.size });
                    } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
                });
                renderPage();
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, stage, resultEl);
    }

    // -------- 12. FLATTEN / REPAIR / METADATA / COUNTER / SIZE CHECKER --------
    async function mountFlattenPdf(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; prog.show('Flattening form fields & annotations...', 45);
            try {
                await window.LibLoader.load('pdfLib');
                const doc = await window.PDFLib.PDFDocument.load(await readAsArrayBuffer(f));
                try { doc.getForm().flatten(); } catch (_) {}
                const out = await doc.save();
                prog.hide(); trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'PDF flattened successfully!', blob: blobFromPdfBytes(out), filename: baseName(f.name) + '-flattened.pdf', origSize: f.size });
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, resultEl);
    }

    async function mountRepairPdf(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; const buf = await readAsArrayBuffer(f);
            prog.show('Analyzing & attempting structural repair...', 30);
            try {
                await window.LibLoader.load('pdfLib', 'pdfjs');
                let outBytes = null, method = 'xref rebuild';
                try {
                    const doc = await window.PDFLib.PDFDocument.load(buf, { ignoreEncryption: true, updateMetadata: false });
                    outBytes = await doc.save({ useObjectStreams: false });
                } catch (_) {
                    method = 'page render recovery';
                    const pdf = await window.pdfjsLib.getDocument({ data: buf.slice(0), stopAtErrors: false }).promise;
                    const outDoc = await window.PDFLib.PDFDocument.create();
                    for (let p = 1; p <= pdf.numPages; p++) {
                        const pg = await pdf.getPage(p);
                        const vp1 = pg.getViewport({ scale: 1 });
                        const vp = pg.getViewport({ scale: 1.8 });
                        const c = document.createElement('canvas'); c.width = vp.width; c.height = vp.height;
                        const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        await pg.render({ canvasContext: ctx, viewport: vp }).promise;
                        const img = await outDoc.embedJpg(await (await canvasToBlob(c, 'image/jpeg', 0.9)).arrayBuffer());
                        const np = outDoc.addPage([vp1.width, vp1.height]);
                        np.drawImage(img, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                    }
                    outBytes = await outDoc.save();
                }
                prog.hide(); trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: `Best-effort recovery complete (${method})`, blob: blobFromPdfBytes(outBytes), filename: baseName(f.name) + '-repaired.pdf', origSize: f.size });
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', 'Could not recover this file: ' + err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, resultEl);
    }

    async function mountPdfMetadata(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), outEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; const buf = await readAsArrayBuffer(f);
            prog.show('Reading PDF metadata & security flags...', 40);
            try {
                await window.LibLoader.load('pdfLib', 'pdfjs');
                const rawStr = new TextDecoder('latin1').decode(buf.slice(0, Math.min(buf.byteLength, 2000000)));
                const hasJs = /\/JavaScript|\/JS\b/.test(rawStr);
                const hasOpenAction = /\/OpenAction\b/.test(rawStr);
                const hasAcroForm = /\/AcroForm\b/.test(rawStr);
                const hasEncrypt = /\/Encrypt\b/.test(rawStr);
                const doc = await window.PDFLib.PDFDocument.load(buf, { ignoreEncryption: true });
                const info = {
                    Title: doc.getTitle() || '',
                    Author: doc.getAuthor() || '',
                    Subject: doc.getSubject() || '',
                    Keywords: doc.getKeywords() || '',
                    Creator: doc.getCreator() || '',
                    Producer: doc.getProducer() || '',
                };
                prog.hide(); trackProcess(cfg.slug);
                outEl.innerHTML = `
                    <div class="tool-settings-panel">
                        <h3 style="margin-top:0;">Security Audit Flags</h3>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
                            <span class="badge ${hasEncrypt ? 'badge-warning' : 'badge-success'}">Encrypted: ${hasEncrypt ? 'Yes' : 'No'}</span>
                            <span class="badge ${hasJs ? 'badge-danger' : 'badge-success'}">Embedded JS: ${hasJs ? 'Detected' : 'None'}</span>
                            <span class="badge ${hasOpenAction ? 'badge-warning' : 'badge-success'}">OpenAction: ${hasOpenAction ? 'Present' : 'None'}</span>
                            <span class="badge badge-primary">Forms (AcroForm): ${hasAcroForm ? 'Yes' : 'No'}</span>
                            <span class="badge">Pages: ${doc.getPageCount()}</span>
                        </div>
                        <h3>Document Metadata (Editable)</h3>
                        <div class="settings-grid">
                            ${Object.entries(info).map(([k, v]) => `<div class="form-group"><label>${k}</label><input data-meta="${k}" class="form-control" value="${esc(v)}"></div>`).join('')}
                        </div>
                        <div class="tool-actions-bar">
                            <button type="button" class="btn btn-primary" id="md-save">Save Updated Metadata</button>
                            <button type="button" class="btn btn-outline" id="md-strip">Strip All Metadata</button>
                        </div>
                    </div>
                `;
                const saveMeta = async (strip) => {
                    doc.setTitle(strip ? '' : outEl.querySelector('[data-meta="Title"]').value);
                    doc.setAuthor(strip ? '' : outEl.querySelector('[data-meta="Author"]').value);
                    doc.setSubject(strip ? '' : outEl.querySelector('[data-meta="Subject"]').value);
                    const kw = strip ? '' : outEl.querySelector('[data-meta="Keywords"]').value;
                    doc.setKeywords(kw ? kw.split(',').map(s => s.trim()) : []);
                    doc.setCreator(strip ? '' : outEl.querySelector('[data-meta="Creator"]').value);
                    doc.setProducer(strip ? '' : outEl.querySelector('[data-meta="Producer"]').value);
                    downloadBlob(blobFromPdfBytes(await doc.save()), baseName(f.name) + (strip ? '-clean.pdf' : '-metadata.pdf'));
                };
                outEl.querySelector('#md-save').addEventListener('click', () => saveMeta(false));
                outEl.querySelector('#md-strip').addEventListener('click', () => saveMeta(true));
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, outEl);
    }

    async function mountPdfStats(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), outEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            prog.show('Inspecting PDF files...', 20);
            try {
                await window.LibLoader.load('pdfLib');
                let totalPages = 0, totalSize = 0, rows = '';
                for (let i = 0; i < files.length; i++) {
                    const f = files[i]; totalSize += f.size;
                    const doc = await window.PDFLib.PDFDocument.load(await readAsArrayBuffer(f), { ignoreEncryption: true });
                    const pc = doc.getPageCount(); totalPages += pc;
                    const p0 = doc.getPage(0).getSize();
                    const wMm = (p0.width / MM_TO_PT).toFixed(0), hMm = (p0.height / MM_TO_PT).toFixed(0);
                    const avgKb = pc ? (f.size / pc / 1024).toFixed(1) : '0';
                    rows += `<tr><td>${esc(f.name)}</td><td><strong>${pc}</strong></td><td>${formatBytes(f.size)}</td><td>${avgKb} KB/page</td><td>${wMm} × ${hMm} mm</td></tr>`;
                }
                prog.hide(); trackProcess(cfg.slug);
                outEl.innerHTML = `
                    <div class="tool-settings-panel">
                        <div class="result-stats">
                            <div class="stat-pill"><small>Files Analyzed</small><strong>${files.length}</strong></div>
                            <div class="stat-pill"><small>Total Pages</small><strong>${totalPages}</strong></div>
                            <div class="stat-pill"><small>Combined Size</small><strong>${formatBytes(totalSize)}</strong></div>
                            <div class="stat-pill"><small>Avg Per Page</small><strong>${totalPages ? formatBytes(Math.round(totalSize / totalPages)) : '0 B'}</strong></div>
                        </div>
                        <div class="table-wrap"><table class="data-table"><thead><tr><th>Filename</th><th>Pages</th><th>File Size</th><th>Avg/Page</th><th>First Page Size</th></tr></thead><tbody>${rows}</tbody></table></div>
                    </div>
                `;
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, outEl);
    }

    // -------- 13. PDF TO TEXT / HTML / VIEWER / COMPARE --------
    async function mountPdfToText(root, cfg, asHtml = false) {
        const statusEl = document.createElement('div'), prog = createProgress(), outEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; prog.show('Extracting text...', 15);
            try {
                await window.LibLoader.load('pdfjs');
                const pdf = await window.pdfjsLib.getDocument({ data: await readAsArrayBuffer(f) }).promise;
                const chunks = [];
                for (let p = 1; p <= pdf.numPages; p++) {
                    prog.show(`Reading page ${p}/${pdf.numPages}...`, 15 + (p / pdf.numPages) * 80);
                    const pg = await pdf.getPage(p);
                    const tc = await pg.getTextContent();
                    const text = tc.items.map(it => it.str + (it.hasEOL ? '\n' : ' ')).join('').replace(/ +\n/g, '\n');
                    chunks.push(asHtml ? `<section class="pdf-page"><h2>Page ${p}</h2><p>${esc(text).replace(/\n+/g, '</p><p>')}</p></section>` : `--- Page ${p} ---\n${text}`);
                }
                const output = asHtml
                    ? `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>${esc(baseName(f.name))}</title><style>body{font-family:system-ui,sans-serif;max-width:800px;margin:2rem auto;padding:0 1rem;line-height:1.6}section{margin-bottom:2rem;padding-bottom:1rem;border-bottom:1px solid #ddd}</style></head><body>\n${chunks.join('\n')}\n</body></html>`
                    : chunks.join('\n\n');
                prog.hide(); trackProcess(cfg.slug);
                const ext = asHtml ? 'html' : 'txt';
                outEl.innerHTML = `
                    <div class="tool-settings-panel">
                        <textarea class="code-output" rows="12" readonly>${esc(output)}</textarea>
                        <div class="tool-actions-bar">
                            <button type="button" class="btn btn-primary" id="tx-dl">↓ Download .${ext}</button>
                            <button type="button" class="btn btn-outline" id="tx-copy">Copy Output</button>
                        </div>
                    </div>
                `;
                outEl.querySelector('#tx-dl').addEventListener('click', () => downloadBlob(new Blob([output], { type: asHtml ? 'text/html' : 'text/plain' }), `${baseName(f.name)}.${ext}`));
                outEl.querySelector('#tx-copy').addEventListener('click', async () => { await navigator.clipboard.writeText(output); window.showToast('Copied to clipboard'); });
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, outEl);
    }

    async function mountPdfViewer(root, cfg) {
        const statusEl = document.createElement('div'), prog = createProgress(), viewerEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; prog.show('Opening PDF...', 30);
            try {
                await window.LibLoader.load('pdfjs');
                const pdf = await window.pdfjsLib.getDocument({ data: await readAsArrayBuffer(f) }).promise;
                let cur = 1, scale = 1.25, rot = 0;
                prog.hide(); trackProcess(cfg.slug);
                viewerEl.innerHTML = `
                    <div class="tool-settings-panel">
                        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
                            <div style="display:flex;gap:8px;align-items:center;">
                                <button type="button" class="btn btn-outline btn-sm" id="vw-prev">←</button>
                                <span id="vw-page" style="font-weight:600;">1 / ${pdf.numPages}</span>
                                <button type="button" class="btn btn-outline btn-sm" id="vw-next">→</button>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <button type="button" class="btn btn-outline btn-sm" id="vw-zm">−</button>
                                <span id="vw-zv">125%</span>
                                <button type="button" class="btn btn-outline btn-sm" id="vw-zp">+</button>
                                <button type="button" class="btn btn-outline btn-sm" id="vw-rot">↻</button>
                                <button type="button" class="btn btn-outline btn-sm" id="vw-fs">Fullscreen</button>
                            </div>
                        </div>
                    </div>
                    <div class="preview-stage" id="vw-stage"><canvas id="vw-cvs"></canvas></div>
                `;
                const cvs = viewerEl.querySelector('#vw-cvs');
                const render = async () => {
                    const pg = await pdf.getPage(cur);
                    const vp = pg.getViewport({ scale, rotation: (pg.rotate + rot) % 360 });
                    cvs.width = vp.width; cvs.height = vp.height;
                    await pg.render({ canvasContext: cvs.getContext('2d'), viewport: vp }).promise;
                    viewerEl.querySelector('#vw-page').textContent = `${cur} / ${pdf.numPages}`;
                    viewerEl.querySelector('#vw-zv').textContent = `${Math.round(scale * 100)}%`;
                };
                viewerEl.querySelector('#vw-prev').addEventListener('click', () => { if (cur > 1) { cur--; render(); } });
                viewerEl.querySelector('#vw-next').addEventListener('click', () => { if (cur < pdf.numPages) { cur++; render(); } });
                viewerEl.querySelector('#vw-zm').addEventListener('click', () => { scale = Math.max(0.5, scale - 0.2); render(); });
                viewerEl.querySelector('#vw-zp').addEventListener('click', () => { scale = Math.min(3.0, scale + 0.2); render(); });
                viewerEl.querySelector('#vw-rot').addEventListener('click', () => { rot = (rot + 90) % 360; render(); });
                viewerEl.querySelector('#vw-fs').addEventListener('click', () => viewerEl.querySelector('#vw-stage').requestFullscreen?.());
                render();
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, viewerEl);
    }

    async function mountPdfCompare(root, cfg) {
        root.innerHTML = `
            <div class="compare-grid">
                <div class="tool-settings-panel"><label><strong>Original PDF (A)</strong></label><input id="cmp-a" type="file" class="form-control" accept=".pdf"></div>
                <div class="tool-settings-panel"><label><strong>Modified PDF (B)</strong></label><input id="cmp-b" type="file" class="form-control" accept=".pdf"></div>
            </div>
            <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="cmp-go">Compare PDFs</button></div>
            <div id="cmp-out" style="margin-top:16px;"></div>
        `;
        root.querySelector('#cmp-go').addEventListener('click', async () => {
            const fa = root.querySelector('#cmp-a').files[0], fb = root.querySelector('#cmp-b').files[0];
            const out = root.querySelector('#cmp-out');
            if (!fa || !fb) { out.innerHTML = alertHtml('warning', 'Select both PDF A and PDF B to compare.'); return; }
            await window.LibLoader.load('pdfjs');
            const getText = async (f) => {
                const pdf = await window.pdfjsLib.getDocument({ data: await readAsArrayBuffer(f) }).promise;
                const lines = [];
                for (let p = 1; p <= pdf.numPages; p++) {
                    const tc = await (await pdf.getPage(p)).getTextContent();
                    lines.push(`[Page ${p}] ` + tc.items.map(x => x.str).join(' '));
                }
                return { pages: pdf.numPages, lines };
            };
            const [a, b] = await Promise.all([getText(fa), getText(fb)]);
            const maxL = Math.max(a.lines.length, b.lines.length);
            let html = `<div class="result-stats"><div class="stat-pill"><small>PDF A Pages</small><strong>${a.pages}</strong></div><div class="stat-pill"><small>PDF B Pages</small><strong>${b.pages}</strong></div></div><div class="compare-grid">`;
            let diffs = 0;
            for (let i = 0; i < maxL; i++) {
                const same = (a.lines[i] || '') === (b.lines[i] || '');
                if (!same) diffs++;
                html += `<div class="prose-card" style="padding:12px;margin:0;border-color:${same ? 'var(--border)' : 'var(--warning)'};"><small>${esc(fa.name)}</small><p style="margin:4px 0 0;font-size:0.86rem;">${esc(a.lines[i] || '(missing)')}</p></div>`;
                html += `<div class="prose-card" style="padding:12px;margin:0;border-color:${same ? 'var(--border)' : 'var(--success)'};"><small>${esc(fb.name)}</small><p style="margin:4px 0 0;font-size:0.86rem;">${esc(b.lines[i] || '(missing)')}</p></div>`;
            }
            html += '</div>';
            out.innerHTML = alertHtml(diffs ? 'info' : 'success', diffs ? `Found differences on ${diffs} page(s).` : 'Text content matches across all pages.') + html;
            trackProcess(cfg.slug);
        });
    }

    // -------- 14. OFFICE / HTML / TEXT TO PDF --------
    async function mountTextToPdf(root, cfg) {
        root.innerHTML = `
            <div class="form-group"><label for="t2p-txt">Paste Text or Upload .txt File</label>
                <input type="file" id="t2p-file" class="form-control" accept=".txt,text/plain" style="margin-bottom:8px;">
                <textarea id="t2p-txt" class="form-control" rows="10" placeholder="Type or paste your document text here..."></textarea>
            </div>
            <div class="settings-grid">
                <div class="form-group"><label for="t2p-size">Page Size</label><select id="t2p-size" class="form-control"><option value="a4">A4</option><option value="letter">Letter</option><option value="legal">Legal</option></select></div>
                <div class="form-group"><label for="t2p-fs">Font Size (pt)</label><input id="t2p-fs" type="number" class="form-control" value="12" min="8" max="28"></div>
                <div class="form-group"><label for="t2p-m">Margin (mm)</label><input id="t2p-m" type="number" class="form-control" value="18" min="5" max="50"></div>
            </div>
            <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="t2p-go">Create PDF</button></div>
            <div id="t2p-out"></div>
        `;
        root.querySelector('#t2p-file').addEventListener('change', async (e) => {
            if (e.target.files[0]) root.querySelector('#t2p-txt').value = await e.target.files[0].text();
        });
        root.querySelector('#t2p-go').addEventListener('click', async () => {
            const text = root.querySelector('#t2p-txt').value;
            if (!text.trim()) { root.querySelector('#t2p-out').innerHTML = alertHtml('warning', 'Please enter some text.'); return; }
            await window.LibLoader.load('pdfLib');
            const doc = await window.PDFLib.PDFDocument.create();
            const font = await doc.embedFont(window.PDFLib.StandardFonts.Helvetica);
            const [pw, ph] = PAGE_SIZES[root.querySelector('#t2p-size').value];
            const fs = parseInt(root.querySelector('#t2p-fs').value, 10) || 12;
            const margin = parseFloat(root.querySelector('#t2p-m').value) * MM_TO_PT;
            const maxW = pw - margin * 2, lh = fs * 1.45;
            let page = doc.addPage([pw, ph]), y = ph - margin - fs;
            const sanitize = s => s.replace(/[^\x20-\x7E]/g, ' ');
            for (const para of text.replace(/\r/g, '').split('\n')) {
                const words = sanitize(para).split(/\s+/);
                let line = '';
                for (const w of words) {
                    const test = line ? line + ' ' + w : w;
                    if (font.widthOfTextAtSize(test, fs) > maxW && line) {
                        if (y < margin) { page = doc.addPage([pw, ph]); y = ph - margin - fs; }
                        page.drawText(line, { x: margin, y, size: fs, font });
                        y -= lh; line = w;
                    } else { line = test; }
                }
                if (y < margin) { page = doc.addPage([pw, ph]); y = ph - margin - fs; }
                if (line) page.drawText(line, { x: margin, y, size: fs, font });
                y -= lh;
            }
            trackProcess(cfg.slug);
            renderResultCard(root.querySelector('#t2p-out'), { title: 'Text PDF created!', blob: blobFromPdfBytes(await doc.save()), filename: 'document.pdf' });
        });
    }

    async function htmlStringToPdf(htmlStr, filename, statusEl, prog, resultEl, slug) {
        prog.show('Rendering HTML to PDF...', 35);
        await window.LibLoader.load('html2canvas', 'jspdf');
        const frame = document.createElement('div');
        frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:794px;background:#fff;color:#111;padding:36px;font-family:system-ui,sans-serif;line-height:1.5;';
        frame.innerHTML = htmlStr.replace(/<script[\s\S]*?<\/script>/gi, '');
        document.body.appendChild(frame);
        try {
            const canvas = await window.html2canvas(frame, { scale: 1.6, useCORS: true, backgroundColor: '#ffffff' });
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({ unit: 'pt', format: 'a4' });
            const pw = pdf.internal.pageSize.getWidth(), ph = pdf.internal.pageSize.getHeight();
            const imgH = (canvas.height * pw) / canvas.width;
            const imgData = canvas.toDataURL('image/jpeg', 0.92);
            let left = imgH, pos = 0;
            pdf.addImage(imgData, 'JPEG', 0, pos, pw, imgH);
            left -= ph;
            while (left > 0) {
                pos -= ph; pdf.addPage(); pdf.addImage(imgData, 'JPEG', 0, pos, pw, imgH); left -= ph;
            }
            prog.hide(); trackProcess(slug);
            renderResultCard(resultEl, { title: 'PDF generated!', blob: pdf.output('blob'), filename });
        } finally { frame.remove(); }
    }

    async function mountHtmlToPdf(root, cfg) {
        root.innerHTML = `
            <div class="form-group"><label for="h2p-file">Upload .html or Paste HTML Markup</label>
                <input type="file" id="h2p-file" class="form-control" accept=".html,.htm" style="margin-bottom:8px;">
                <textarea id="h2p-code" class="code-output" rows="10"><h1>Sample Report</h1><p>Edit this HTML or upload an .html file to convert it directly to PDF.</p></textarea>
            </div>
            <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="h2p-go">Generate PDF</button></div>
            <div id="h2p-prog"></div><div id="h2p-st"></div><div id="h2p-out"></div>
        `;
        const prog = createProgress(); root.querySelector('#h2p-prog').appendChild(prog.el);
        root.querySelector('#h2p-file').addEventListener('change', async (e) => {
            if (e.target.files[0]) root.querySelector('#h2p-code').value = await e.target.files[0].text();
        });
        root.querySelector('#h2p-go').addEventListener('click', () =>
            htmlStringToPdf(root.querySelector('#h2p-code').value, 'page.pdf', root.querySelector('#h2p-st'), prog, root.querySelector('#h2p-out'), cfg.slug)
                .catch(err => { prog.hide(); root.querySelector('#h2p-st').innerHTML = alertHtml('error', err.message); })
        );
    }

    async function mountOfficeToPdf(root, cfg, kind) {
        const statusEl = document.createElement('div'), prog = createProgress(), resultEl = document.createElement('div');
        const note = alertHtml('info', 'Runs locally in your browser: preserves text, headings, lists, and tables cleanly. For pixel-exact proprietary Office themes/macros, LibreOffice server mode can be added on VPS hosting.');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; statusEl.innerHTML = ''; resultEl.innerHTML = '';
            try {
                if (kind === 'word') {
                    prog.show('Converting DOCX...', 20);
                    await window.LibLoader.load('mammoth');
                    const res = await window.mammoth.convertToHtml({ arrayBuffer: await readAsArrayBuffer(f) });
                    await htmlStringToPdf(res.value || '<p>(Empty document)</p>', baseName(f.name) + '.pdf', statusEl, prog, resultEl, cfg.slug);
                } else if (kind === 'excel') {
                    prog.show('Parsing spreadsheet...', 20);
                    await window.LibLoader.load('xlsx');
                    const wb = window.XLSX.read(await readAsArrayBuffer(f), { type: 'array' });
                    const tables = wb.SheetNames.map(n => `<h2>${esc(n)}</h2>` + window.XLSX.utils.sheet_to_html(wb.Sheets[n])).join('<hr>');
                    await htmlStringToPdf(`<style>table{border-collapse:collapse;width:100%;font-size:11px}td,th{border:1px solid #cbd5e1;padding:4px 6px}</style>${tables}`, baseName(f.name) + '.pdf', statusEl, prog, resultEl, cfg.slug);
                } else {
                    prog.show('Reading PPTX slides...', 20);
                    await window.LibLoader.load('jszip', 'jspdf');
                    const zip = await window.JSZip.loadAsync(await readAsArrayBuffer(f));
                    const slideKeys = Object.keys(zip.files).filter(k => /^ppt\/slides\/slide\d+\.xml$/i.test(k)).sort((a, b) => parseInt(a.match(/\d+/)[0], 10) - parseInt(b.match(/\d+/)[0], 10));
                    if (!slideKeys.length) throw new Error('No slides found inside PPTX archive.');
                    const { jsPDF } = window.jspdf;
                    const pdf = new jsPDF({ orientation: 'landscape', unit: 'pt', format: [960, 540] });
                    for (let i = 0; i < slideKeys.length; i++) {
                        if (i > 0) pdf.addPage([960, 540], 'landscape');
                        const xml = await zip.files[slideKeys[i]].async('string');
                        const docXml = new DOMParser().parseFromString(xml, 'application/xml');
                        let nodes = Array.from(docXml.getElementsByTagName('a:t'));
                        if (!nodes.length) nodes = Array.from(docXml.getElementsByTagNameNS('*', 't'));
                        const texts = nodes.map(n => (n.textContent || '').trim()).filter(Boolean);
                        pdf.setFillColor(248, 250, 252); pdf.rect(0, 0, 960, 540, 'F');
                        pdf.setFillColor(37, 99, 235); pdf.rect(0, 0, 960, 10, 'F');
                        pdf.setFontSize(22); pdf.setTextColor(23, 32, 51);
                        pdf.text(texts[0] || `Slide ${i + 1}`, 48, 74, { maxWidth: 860 });
                        pdf.setFontSize(14); pdf.setTextColor(71, 85, 105);
                        let y = 128;
                        for (const line of texts.slice(1)) {
                            const wrapped = pdf.splitTextToSize('• ' + line, 850);
                            pdf.text(wrapped, 56, y); y += wrapped.length * 20 + 6;
                            if (y > 495) break;
                        }
                        pdf.setFontSize(10); pdf.text(`Slide ${i + 1} / ${slideKeys.length}`, 860, 518);
                    }
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: `Converted ${slideKeys.length} slides`, blob: pdf.output('blob'), filename: baseName(f.name) + '.pdf', origSize: f.size });
                }
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
        });
        root.innerHTML = note; root.append(dzWrap, prog.el, statusEl, resultEl);
    }

    // -------- 15. SCANNER ENHANCE & OCR / SEARCHABLE PDF --------
    async function mountScannerEnhance(root, cfg) {
        let srcFile = null, srcBytes = null;
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcBytes = await readAsArrayBuffer(srcFile);
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="sc-mode">Enhancement Mode</label>
                            <select id="sc-mode" class="form-control"><option value="bw" selected>Crisp Black &amp; White Document</option><option value="gray">Clean Grayscale</option><option value="color">Boost Color Contrast</option></select>
                        </div>
                        <div class="form-group"><label for="sc-thr">Threshold / Contrast: <span id="sc-tv">165</span></label><input id="sc-thr" type="range" min="90" max="230" value="165"></div>
                    </div>
                    <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="sc-go">Enhance Scanned PDF</button></div>
                </div>
            `;
            panel.querySelector('#sc-thr').addEventListener('input', e => panel.querySelector('#sc-tv').textContent = e.target.value);
            panel.querySelector('#sc-go').addEventListener('click', async () => {
                prog.show('Enhancing pages...', 10);
                try {
                    await window.LibLoader.load('pdfjs', 'pdfLib');
                    const pdf = await window.pdfjsLib.getDocument({ data: srcBytes.slice(0) }).promise;
                    const outDoc = await window.PDFLib.PDFDocument.create();
                    const mode = panel.querySelector('#sc-mode').value;
                    const thr = parseInt(panel.querySelector('#sc-thr').value, 10);
                    for (let p = 1; p <= pdf.numPages; p++) {
                        prog.show(`Enhancing page ${p}/${pdf.numPages}...`, 10 + (p / pdf.numPages) * 80);
                        const pg = await pdf.getPage(p);
                        const vp1 = pg.getViewport({ scale: 1 }), vp = pg.getViewport({ scale: 2.0 });
                        const c = document.createElement('canvas'); c.width = vp.width; c.height = vp.height;
                        const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        await pg.render({ canvasContext: ctx, viewport: vp }).promise;
                        const id = ctx.getImageData(0, 0, c.width, c.height);
                        const d = id.data;
                        for (let i = 0; i < d.length; i += 4) {
                            const luma = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                            if (mode === 'bw') {
                                const v = luma > thr ? 255 : Math.max(0, luma * 0.35);
                                d[i] = d[i + 1] = d[i + 2] = v;
                            } else if (mode === 'gray') {
                                const v = Math.min(255, Math.max(0, (luma - 128) * 1.35 + 140));
                                d[i] = d[i + 1] = d[i + 2] = v;
                            } else {
                                const f = 1.25;
                                d[i] = Math.min(255, Math.max(0, (d[i] - 128) * f + 135));
                                d[i + 1] = Math.min(255, Math.max(0, (d[i + 1] - 128) * f + 135));
                                d[i + 2] = Math.min(255, Math.max(0, (d[i + 2] - 128) * f + 135));
                            }
                        }
                        ctx.putImageData(id, 0, 0);
                        const img = await outDoc.embedJpg(await (await canvasToBlob(c, 'image/jpeg', 0.88)).arrayBuffer());
                        const np = outDoc.addPage([vp1.width, vp1.height]);
                        np.drawImage(img, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                    }
                    prog.hide(); trackProcess(cfg.slug);
                    renderResultCard(resultEl, { title: 'Enhanced scanned PDF ready!', blob: blobFromPdfBytes(await outDoc.save()), filename: baseName(srcFile.name) + '-enhanced.pdf', origSize: srcFile.size });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    async function mountPdfOcr(root, cfg, searchable = false) {
        const statusEl = document.createElement('div'), prog = createProgress(), outEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; statusEl.innerHTML = ''; outEl.innerHTML = '';
            prog.show('Loading Tesseract OCR engine (first run downloads language data)...', 5);
            try {
                await window.LibLoader.load('pdfjs', 'tesseract');
                if (searchable) await window.LibLoader.load('pdfLib');
                const pdf = await window.pdfjsLib.getDocument({ data: await readAsArrayBuffer(f) }).promise;
                const outDoc = searchable ? await window.PDFLib.PDFDocument.create() : null;
                const font = searchable ? await outDoc.embedFont(window.PDFLib.StandardFonts.Helvetica) : null;
                const texts = [];
                const worker = await window.Tesseract.createWorker('eng');
                for (let p = 1; p <= pdf.numPages; p++) {
                    prog.show(`Running OCR on page ${p}/${pdf.numPages}...`, 10 + (p / pdf.numPages) * 85);
                    const pg = await pdf.getPage(p);
                    const vp1 = pg.getViewport({ scale: 1 }), vp = pg.getViewport({ scale: 2 });
                    const c = document.createElement('canvas'); c.width = vp.width; c.height = vp.height;
                    const ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                    await pg.render({ canvasContext: ctx, viewport: vp }).promise;
                    const res = await worker.recognize(c);
                    texts.push(`--- Page ${p} ---\n${res.data.text}`);
                    if (searchable) {
                        const img = await outDoc.embedJpg(await (await canvasToBlob(c, 'image/jpeg', 0.86)).arrayBuffer());
                        const np = outDoc.addPage([vp1.width, vp1.height]);
                        np.drawImage(img, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                        const sx = vp1.width / vp.width, sy = vp1.height / vp.height;
                        (res.data.words || []).forEach(w => {
                            const txt = (w.text || '').replace(/[^\x20-\x7E]/g, '').trim();
                            if (!txt) return;
                            const h = Math.max(6, (w.bbox.y1 - w.bbox.y0) * sy);
                            np.drawText(txt, { x: w.bbox.x0 * sx, y: vp1.height - w.bbox.y1 * sy, size: h * 0.85, font, opacity: 0.01 });
                        });
                    }
                }
                await worker.terminate();
                prog.hide(); trackProcess(cfg.slug);
                if (searchable) {
                    renderResultCard(outEl, { title: 'Searchable PDF created with OCR text layer!', blob: blobFromPdfBytes(await outDoc.save()), filename: baseName(f.name) + '-searchable.pdf', origSize: f.size });
                } else {
                    const combined = texts.join('\n\n');
                    outEl.innerHTML = `<div class="tool-settings-panel"><textarea class="code-output" rows="12">${esc(combined)}</textarea><div class="tool-actions-bar"><button type="button" class="btn btn-primary" id="ocr-dl">↓ Download Text</button><button type="button" class="btn btn-outline" id="ocr-cp">Copy Text</button></div></div>`;
                    outEl.querySelector('#ocr-dl').addEventListener('click', () => downloadBlob(new Blob([combined], { type: 'text/plain' }), baseName(f.name) + '-ocr.txt'));
                    outEl.querySelector('#ocr-cp').addEventListener('click', async () => { await navigator.clipboard.writeText(combined); window.showToast('OCR text copied'); });
                }
            } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', 'OCR failed: ' + err.message); }
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, outEl);
    }

    const HANDLERS = {
        'images-to-pdf': (r, c) => mountImagesToPdf(r, c, false),
        'heic-to-pdf': (r, c) => mountImagesToPdf(r, c, true),
        'word-to-pdf': (r, c) => mountOfficeToPdf(r, c, 'word'),
        'excel-to-pdf': (r, c) => mountOfficeToPdf(r, c, 'excel'),
        'powerpoint-to-pdf': (r, c) => mountOfficeToPdf(r, c, 'ppt'),
        'html-to-pdf': mountHtmlToPdf,
        'text-to-pdf': mountTextToPdf,
        'pdf-to-image': (r, c) => {
            const fmt = c.slug.includes('png') ? 'png' : (c.slug.includes('webp') ? 'webp' : 'jpg');
            mountPdfToImage(r, c, fmt);
        },
        'pdf-to-text': (r, c) => mountPdfToText(r, c, false),
        'pdf-to-html': (r, c) => mountPdfToText(r, c, true),
        'merge-pdf': mountMergePdf,
        'split-pdf': mountSplitPdf,
        'organize-pdf': (r, c) => mountVisualPdfEditor(r, c, 'organize'),
        'delete-pdf-pages': (r, c) => mountVisualPdfEditor(r, c, 'delete'),
        'extract-pdf-pages': (r, c) => mountVisualPdfEditor(r, c, 'extract'),
        'rotate-pdf': (r, c) => mountVisualPdfEditor(r, c, 'rotate'),
        'add-page-numbers': mountPageNumbers,
        'add-watermark': mountWatermarkPdf,
        'add-text-to-pdf': (r, c) => mountOverlayOnPdf(r, c, 'text'),
        'add-image-to-pdf': (r, c) => mountOverlayOnPdf(r, c, 'image'),
        'crop-pdf': mountCropPdf,
        'resize-pdf': mountResizePdf,
        'protect-pdf': mountProtectPdf,
        'unlock-pdf': mountUnlockPdf,
        'compress-pdf': (r, c) => mountCompressPdf(r, c, 'recommended'),
        'compress-pdf-extreme': (r, c) => mountCompressPdf(r, c, 'extreme'),
        'compress-pdf-recommended': (r, c) => mountCompressPdf(r, c, 'recommended'),
        'compress-pdf-low': (r, c) => mountCompressPdf(r, c, 'low'),
        'compress-pdf-custom': (r, c) => mountCompressPdf(r, c, 'custom'),
        'redact-pdf': mountRedactPdf,
        'flatten-pdf': mountFlattenPdf,
        'pdf-metadata': mountPdfMetadata,
        'pdf-page-counter': mountPdfStats,
        'pdf-size-checker': mountPdfStats,
        'pdf-repair': mountRepairPdf,
        'pdf-viewer': mountPdfViewer,
        'pdf-compare': mountPdfCompare,
        'pdf-scanner-enhance': mountScannerEnhance,
        'pdf-ocr': (r, c) => mountPdfOcr(r, c, false),
        'pdf-to-searchable': (r, c) => mountPdfOcr(r, c, true),
    };

    return { HANDLERS };
})();
