/* FilePro Tools — Advanced Image Processing Engine (12 Power Tools) */
window.ImageAdvancedEngine = (function () {
    'use strict';

    const { esc, formatBytes, baseName, createDropzone, createProgress, readAsDataURL, loadImage, canvasToBlob, renderResultCard, trackProcess, alertHtml, downloadBlob, copyText } = window.ToolUI;

    const hexToRgbArr = (hex) => {
        const c = String(hex || '#000000').replace('#', '');
        const n = parseInt(c.length === 3 ? c.split('').map(x => x + x).join('') : c, 16) || 0;
        return [n >> 16 & 255, n >> 8 & 255, n & 255];
    };

    // 1. DUOTONE PHOTO EFFECT
    async function mountDuotone(root, cfg) {
        const PRESETS = [
            ['Indigo / Cyan', '#1E1B4B', '#22D3EE'],
            ['Royal / Violet', '#1E3A8A', '#C084FC'],
            ['Sunset Flame', '#4C0519', '#FB923C'],
            ['Emerald / Gold', '#064E3B', '#FDE047'],
            ['Noir Classic', '#0F172A', '#E2E8F0'],
        ];
        const panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
            preview.innerHTML = ''; preview.appendChild(c); preview.style.display = 'block';
            panel.innerHTML = `<div class="tool-settings-panel">
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                    ${PRESETS.map(([l, a, b]) => `<button type="button" class="btn btn-outline btn-sm" data-dt="${a}|${b}">${l}</button>`).join('')}
                </div>
                <div class="settings-grid">
                    <div class="form-group"><label>Shadow Color</label><input id="dt-a" type="color" class="form-control" value="#1E1B4B" style="height:40px;"></div>
                    <div class="form-group"><label>Highlight Color</label><input id="dt-b" type="color" class="form-control" value="#22D3EE" style="height:40px;"></div>
                    <div class="form-group"><label>Contrast: <span id="dt-cv">115</span>%</label><input id="dt-c" type="range" min="60" max="180" value="115"></div>
                </div>
                <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="dt-dl">↓ Download Duotone PNG</button></div>
            </div>`;
            const draw = () => {
                const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0);
                const id = ctx.getImageData(0, 0, c.width, c.height), d = id.data;
                const [r1, g1, b1] = hexToRgbArr(panel.querySelector('#dt-a').value);
                const [r2, g2, b2] = hexToRgbArr(panel.querySelector('#dt-b').value);
                const con = parseInt(panel.querySelector('#dt-c').value, 10) / 100;
                panel.querySelector('#dt-cv').textContent = Math.round(con * 100);
                for (let i = 0; i < d.length; i += 4) {
                    let t = (0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]) / 255;
                    t = Math.min(1, Math.max(0, (t - 0.5) * con + 0.5));
                    d[i] = r1 + (r2 - r1) * t;
                    d[i + 1] = g1 + (g2 - g1) * t;
                    d[i + 2] = b1 + (b2 - b1) * t;
                }
                ctx.putImageData(id, 0, 0);
            };
            panel.querySelectorAll('[data-dt]').forEach(b => b.addEventListener('click', () => {
                const [a, hi] = b.dataset.dt.split('|'); panel.querySelector('#dt-a').value = a; panel.querySelector('#dt-b').value = hi; draw();
            }));
            panel.querySelectorAll('input').forEach(i => i.addEventListener('input', draw));
            draw();
            panel.querySelector('#dt-dl').addEventListener('click', async () => {
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Duotone artwork ready!', blob: await canvasToBlob(c, 'image/png'), filename: baseName(f.name) + '-duotone.png', origSize: f.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview, resultEl);
    }

    // 2. PIXELATE & BLUR REGION (Privacy Face/Plate Masker)
    async function mountPixelate(root, cfg) {
        const panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        let activePointerUp = null;
        const dzWrap = createDropzone(cfg, async (files) => {
            if (activePointerUp) { window.removeEventListener('pointerup', activePointerUp); activePointerUp = null; }
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            const base = document.createElement('canvas'); base.width = img.naturalWidth; base.height = img.naturalHeight;
            base.getContext('2d').drawImage(img, 0, 0);
            const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight; c.style.cursor = 'crosshair'; c.style.touchAction = 'none';
            preview.innerHTML = ''; preview.appendChild(c); preview.style.display = 'block';
            const boxes = [];
            panel.innerHTML = `<div class="tool-settings-panel">
                <div class="settings-grid">
                    <div class="form-group"><label>Effect</label><select id="px-mode" class="form-control"><option value="pixelate" selected>Mosaic Pixelate</option><option value="blur">Heavy Blur</option><option value="black">Solid Black Bar</option></select></div>
                    <div class="form-group"><label>Strength (Block Size / Blur px): <span id="px-sv">18</span></label><input id="px-str" type="range" min="6" max="50" value="18"></div>
                </div>
                <p style="font-size:0.84rem;color:var(--text-subtle);margin:6px 0 0;">Click and drag rectangles over faces, emails, or sensitive regions below.</p>
                <div class="tool-actions-bar">
                    <button type="button" class="btn btn-outline btn-sm" id="px-undo">Undo Last Box</button>
                    <button type="button" class="btn btn-outline btn-sm" id="px-clear">Clear All</button>
                    <button type="button" class="btn btn-primary" id="px-dl">Save Masked Image</button>
                </div>
            </div>`;
            const paintBox = (ctx, b, mode, str) => {
                const bx = Math.max(0, Math.round(b.x)), by = Math.max(0, Math.round(b.y));
                const bw = Math.min(c.width - bx, Math.round(b.w)), bh = Math.min(c.height - by, Math.round(b.h));
                if (bw < 2 || bh < 2) return;
                if (mode === 'black') { ctx.fillStyle = '#000'; ctx.fillRect(bx, by, bw, bh); }
                else if (mode === 'blur') {
                    ctx.save(); ctx.beginPath(); ctx.rect(bx, by, bw, bh); ctx.clip();
                    ctx.filter = `blur(${str}px)`; ctx.drawImage(base, 0, 0); ctx.restore();
                } else {
                    const tmp = document.createElement('canvas');
                    tmp.width = Math.max(1, Math.round(bw / str)); tmp.height = Math.max(1, Math.round(bh / str));
                    const tc = tmp.getContext('2d'); tc.drawImage(base, bx, by, bw, bh, 0, 0, tmp.width, tmp.height);
                    ctx.save(); ctx.imageSmoothingEnabled = false;
                    ctx.drawImage(tmp, 0, 0, tmp.width, tmp.height, bx, by, bw, bh); ctx.restore();
                }
            };
            const redraw = (temp = null) => {
                const ctx = c.getContext('2d'); ctx.drawImage(base, 0, 0);
                const mode = panel.querySelector('#px-mode').value;
                const str = parseInt(panel.querySelector('#px-str').value, 10);
                boxes.forEach(b => paintBox(ctx, b, mode, str));
                if (temp) { ctx.strokeStyle = '#2563EB'; ctx.lineWidth = Math.max(2, c.width / 300); ctx.strokeRect(temp.x, temp.y, temp.w, temp.h); }
            };
            let dragging = false, sx = 0, sy = 0;
            const pt = (e) => { const r = c.getBoundingClientRect(); return { x: (e.clientX - r.left) * c.width / r.width, y: (e.clientY - r.top) * c.height / r.height }; };
            c.addEventListener('pointerdown', (e) => {
                dragging = true;
                try { c.setPointerCapture(e.pointerId); } catch (_) {}
                const p = pt(e); sx = p.x; sy = p.y;
            });
            c.addEventListener('pointermove', (e) => { if (!dragging) return; const p = pt(e); redraw({ x: Math.min(sx, p.x), y: Math.min(sy, p.y), w: Math.abs(p.x - sx), h: Math.abs(p.y - sy) }); });
            activePointerUp = (e) => {
                if (!dragging) return; dragging = false; const p = pt(e);
                const w = Math.abs(p.x - sx), h = Math.abs(p.y - sy);
                if (w > 4 && h > 4) boxes.push({ x: Math.min(sx, p.x), y: Math.min(sy, p.y), w, h });
                redraw();
            };
            window.addEventListener('pointerup', activePointerUp);
            panel.querySelector('#px-str').addEventListener('input', e => { panel.querySelector('#px-sv').textContent = e.target.value; redraw(); });
            panel.querySelector('#px-mode').addEventListener('change', () => redraw());
            panel.querySelector('#px-undo').addEventListener('click', () => { boxes.pop(); redraw(); });
            panel.querySelector('#px-clear').addEventListener('click', () => { boxes.length = 0; redraw(); });
            panel.querySelector('#px-dl').addEventListener('click', async () => {
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Masked image ready!', blob: await canvasToBlob(c, 'image/png'), filename: baseName(f.name) + '-masked.png', origSize: f.size });
            });
            redraw();
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview, resultEl);
    }

    // 3. IMAGE GRID SPLITTER (Instagram Puzzle / Carousel Tiles)
    async function mountSplitGrid(root, cfg) {
        const panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            const c = document.createElement('canvas'); preview.innerHTML = ''; preview.appendChild(c); preview.style.display = 'block';
            panel.innerHTML = `<div class="tool-settings-panel">
                <div class="settings-grid">
                    <div class="form-group"><label>Columns (Horizontal Tiles)</label><input id="gs-cols" type="number" class="form-control" value="3" min="1" max="10"></div>
                    <div class="form-group"><label>Rows (Vertical Tiles)</label><input id="gs-rows" type="number" class="form-control" value="3" min="1" max="10"></div>
                    <div class="form-group"><label>Format</label><select id="gs-fmt" class="form-control"><option value="png">PNG</option><option value="jpg">JPG</option></select></div>
                </div>
                <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="gs-go">Split &amp; Download ZIP</button></div>
            </div>`;
            const drawGrid = () => {
                const cols = Math.min(10, Math.max(1, parseInt(panel.querySelector('#gs-cols').value, 10) || 3));
                const rows = Math.min(10, Math.max(1, parseInt(panel.querySelector('#gs-rows').value, 10) || 3));
                c.width = img.naturalWidth; c.height = img.naturalHeight;
                const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0);
                ctx.strokeStyle = '#2563EB'; ctx.lineWidth = Math.max(2, c.width / 220); ctx.setLineDash([8, 6]);
                for (let x = 1; x < cols; x++) { const px = (x / cols) * c.width; ctx.beginPath(); ctx.moveTo(px, 0); ctx.lineTo(px, c.height); ctx.stroke(); }
                for (let y = 1; y < rows; y++) { const py = (y / rows) * c.height; ctx.beginPath(); ctx.moveTo(0, py); ctx.lineTo(c.width, py); ctx.stroke(); }
                ctx.setLineDash([]);
            };
            panel.querySelectorAll('input').forEach(i => i.addEventListener('input', drawGrid)); drawGrid();
            panel.querySelector('#gs-go').addEventListener('click', async () => {
                await window.LibLoader.load('jszip');
                const cols = Math.min(10, Math.max(1, parseInt(panel.querySelector('#gs-cols').value, 10) || 3));
                const rows = Math.min(10, Math.max(1, parseInt(panel.querySelector('#gs-rows').value, 10) || 3));
                const ext = panel.querySelector('#gs-fmt').value;
                const mime = ext === 'jpg' ? 'image/jpeg' : 'image/png';
                const tw = Math.floor(img.naturalWidth / cols), th = Math.floor(img.naturalHeight / rows);
                const zip = new window.JSZip();
                for (let r = 0; r < rows; r++) for (let cl = 0; cl < cols; cl++) {
                    const tc = document.createElement('canvas'); tc.width = tw; tc.height = th;
                    tc.getContext('2d').drawImage(img, cl * tw, r * th, tw, th, 0, 0, tw, th);
                    zip.file(`${baseName(f.name)}-r${r + 1}-c${cl + 1}.${ext}`, await canvasToBlob(tc, mime, 0.94));
                }
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: `Split into ${cols * rows} tiles (${tw}×${th}px each)`, blob: await zip.generateAsync({ type: 'blob' }), filename: `${baseName(f.name)}-${cols}x${rows}-tiles.zip`, origSize: f.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview, resultEl);
    }

    // 4. CSS SPRITE SHEET GENERATOR
    async function mountSpriteSheet(root, cfg) {
        const out = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const seenNames = {};
            const imgs = await Promise.all(files.map(async f => {
                const rawName = baseName(f.name).replace(/[^a-z0-9\-_]/gi, '-').toLowerCase() || 'item';
                seenNames[rawName] = (seenNames[rawName] || 0) + 1;
                const uniqueName = seenNames[rawName] > 1 ? `${rawName}-${seenNames[rawName]}` : rawName;
                return { name: uniqueName, img: await loadImage(await readAsDataURL(f)) };
            }));
            const pad = 8;
            let totalW = pad, maxH = 0;
            imgs.forEach(it => { totalW += it.img.naturalWidth + pad; maxH = Math.max(maxH, it.img.naturalHeight + pad * 2); });
            const c = document.createElement('canvas'); c.width = totalW; c.height = maxH;
            const ctx = c.getContext('2d');
            let x = pad, css = `.sprite {\n  background-image: url('sprite.png');\n  background-repeat: no-repeat;\n  display: inline-block;\n}\n`;
            imgs.forEach(it => {
                ctx.drawImage(it.img, x, pad);
                css += `.sprite-${it.name} {\n  width: ${it.img.naturalWidth}px;\n  height: ${it.img.naturalHeight}px;\n  background-position: -${x}px -${pad}px;\n}\n`;
                x += it.img.naturalWidth + pad;
            });
            const blob = await canvasToBlob(c, 'image/png');
            trackProcess(cfg.slug);
            out.innerHTML = `<div class="tool-settings-panel">
                <div class="preview-stage"><img src="${URL.createObjectURL(blob)}" alt="Sprite sheet preview"></div>
                <label style="display:block;margin:14px 0 6px;"><strong>Generated CSS</strong></label>
                <textarea class="code-output" rows="9" readonly>${esc(css)}</textarea>
                <div class="tool-actions-bar">
                    <button type="button" class="btn btn-primary" id="sp-dl">↓ Download sprite.png</button>
                    <button type="button" class="btn btn-outline" id="sp-cp">Copy CSS</button>
                </div>
            </div>`;
            out.querySelector('#sp-dl').addEventListener('click', () => downloadBlob(blob, 'sprite.png'));
            out.querySelector('#sp-cp').addEventListener('click', () => copyText(css, 'CSS copied'));
        });
        root.innerHTML = ''; root.append(dzWrap, out);
    }

    // 5. SVG OPTIMIZER & MINIFIER
    async function mountSvgOptimizer(root, cfg) {
        root.innerHTML = `
            <div class="form-group"><label>Upload .svg or Paste SVG Markup</label>
                <input type="file" id="sv-file" class="form-control" accept=".svg,image/svg+xml" style="margin-bottom:8px;">
                <textarea id="sv-in" class="code-output" rows="8" placeholder="<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; ...></svg>"></textarea>
            </div>
            <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:10px;">
                <label><input type="checkbox" id="sv-comments" checked> Remove Comments &amp; XML Decl</label>
                <label><input type="checkbox" id="sv-meta" checked> Remove Metadata / Editor Bloat</label>
                <label>Decimal Precision: <input id="sv-prec" type="number" value="2" min="0" max="5" style="width:55px;"></label>
            </div>
            <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="sv-go">Optimize SVG</button></div>
            <div id="sv-out"></div>`;
        root.querySelector('#sv-file').addEventListener('change', async (e) => { if (e.target.files[0]) root.querySelector('#sv-in').value = await e.target.files[0].text(); });
        root.querySelector('#sv-go').addEventListener('click', () => {
            const raw = root.querySelector('#sv-in').value;
            if (!raw.includes('<svg')) { root.querySelector('#sv-out').innerHTML = alertHtml('warning', 'Please paste or upload valid SVG markup.'); return; }
            let opt = raw;
            if (root.querySelector('#sv-comments').checked) opt = opt.replace(/<\?xml[\s\S]*?\?>/gi, '').replace(/<!--[\s\S]*?-->/g, '').replace(/<!DOCTYPE[\s\S]*?>/gi, '');
            if (root.querySelector('#sv-meta').checked) {
                opt = opt.replace(/<metadata[\s\S]*?<\/metadata>/gi, '').replace(/<title[\s\S]*?<\/title>/gi, '').replace(/<desc[\s\S]*?<\/desc>/gi, '');
                opt = opt.replace(/\s+(xmlns:(inkscape|sodipodi|sketch|serif|dc|cc|rdf)|inkscape:\w+|sodipodi:\w+|data-name)="[^"]*"/gi, '');
            }
            const precRaw = parseInt(root.querySelector('#sv-prec').value, 10);
            const prec = Number.isNaN(precRaw) ? 2 : Math.max(0, Math.min(5, precRaw));
            opt = opt.replace(/\d+\.\d{3,}/g, m => Number(m).toFixed(prec).replace(/\.?0+$/, ''));
            opt = opt.replace(/\s{2,}/g, ' ').replace(/>\s+</g, '><').replace(/<g\s*><\/g>/gi, '').trim();
            const origBytes = new Blob([raw]).size, outBytes = new Blob([opt]).size;
            const saved = origBytes ? Math.round((1 - outBytes / origBytes) * 100) : 0;
            const savedLabel = saved > 0 ? `-${saved}%` : (saved === 0 ? '0%' : `+${Math.abs(saved)}%`);
            const savedColor = saved > 0 ? 'var(--success)' : (saved === 0 ? 'var(--text-subtle)' : 'var(--warning)');
            trackProcess(cfg.slug);
            const outEl = root.querySelector('#sv-out');
            outEl.innerHTML = `<div class="result-box" style="margin-top:16px;">
                <div class="result-stats">
                    <div class="stat-pill"><small>Original</small><strong>${formatBytes(origBytes)}</strong></div>
                    <div class="stat-pill"><small>Optimized</small><strong>${formatBytes(outBytes)}</strong></div>
                    <div class="stat-pill"><small>Change</small><strong style="color:${savedColor}">${savedLabel}</strong></div>
                </div>
                <textarea class="code-output" rows="7" readonly>${esc(opt)}</textarea>
                <div class="tool-actions-bar"><button class="btn btn-success" id="sv-dl">↓ Download optimized.svg</button><button class="btn btn-outline" id="sv-cp">Copy SVG</button></div>
            </div>`;
            outEl.querySelector('#sv-dl').addEventListener('click', () => downloadBlob(new Blob([opt], { type: 'image/svg+xml' }), 'optimized.svg'));
            outEl.querySelector('#sv-cp').addEventListener('click', () => copyText(opt, 'Optimized SVG copied'));
        });
    }

    // 6. IMAGE TO ASCII ART
    async function mountAsciiArt(root, cfg) {
        const RAMPS = { detailed: '@%#*+=-:. ', blocks: '█▓▒░ ', minimal: '#+- ' };
        const panel = document.createElement('div'), out = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            panel.innerHTML = `<div class="tool-settings-panel"><div class="settings-grid">
                <div class="form-group"><label>Width (characters): <span id="ac-wv">90</span></label><input id="ac-w" type="range" min="30" max="160" value="90"></div>
                <div class="form-group"><label>Character Set</label><select id="ac-r" class="form-control"><option value="detailed" selected>Detailed (@%#*+=-:. )</option><option value="blocks">Unicode Blocks (█▓▒░)</option><option value="minimal">Minimal (#+- )</option></select></div>
                <div class="form-group" style="justify-content:center;"><label><input id="ac-inv" type="checkbox"> Invert Brightness (for light bg)</label></div>
            </div></div>`;
            const render = () => {
                const cols = parseInt(panel.querySelector('#ac-w').value, 10);
                panel.querySelector('#ac-wv').textContent = cols;
                const rows = Math.max(10, Math.round((img.naturalHeight / img.naturalWidth) * cols * 0.52));
                const ramp = RAMPS[panel.querySelector('#ac-r').value];
                const inv = panel.querySelector('#ac-inv').checked;
                const c = document.createElement('canvas'); c.width = cols; c.height = rows;
                const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0, cols, rows);
                const d = ctx.getImageData(0, 0, cols, rows).data;
                let txt = '';
                for (let y = 0; y < rows; y++) {
                    for (let x = 0; x < cols; x++) {
                        const i = (y * cols + x) * 4;
                        let lum = (0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]) / 255;
                        if (inv) lum = 1 - lum;
                        txt += ramp[Math.min(ramp.length - 1, Math.floor(lum * ramp.length))];
                    }
                    txt += '\n';
                }
                out.innerHTML = `<div class="tool-settings-panel"><pre style="background:#0F172A;color:#E2E8F0;padding:16px;border-radius:10px;overflow:auto;font-size:8px;line-height:1.05;margin:0;">${esc(txt)}</pre><div class="tool-actions-bar"><button class="btn btn-primary" id="ac-dl">↓ Download .txt</button><button class="btn btn-outline" id="ac-cp">Copy ASCII</button></div></div>`;
                out.querySelector('#ac-dl').addEventListener('click', () => downloadBlob(new Blob([txt], { type: 'text/plain' }), baseName(f.name) + '-ascii.txt'));
                out.querySelector('#ac-cp').addEventListener('click', () => copyText(txt, 'ASCII copied'));
            };
            panel.querySelectorAll('input,select').forEach(el => el.addEventListener('input', render));
            render(); trackProcess(cfg.slug);
        });
        root.innerHTML = ''; root.append(dzWrap, panel, out);
    }

    // 7. MEME GENERATOR
    async function mountMeme(root, cfg) {
        const panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            const c = document.createElement('canvas'); preview.innerHTML = ''; preview.appendChild(c); preview.style.display = 'block';
            panel.innerHTML = `<div class="tool-settings-panel"><div class="settings-grid">
                <div class="form-group"><label>Top Caption</label><input id="mm-top" class="form-control" value="WHEN ALL 122 TOOLS"></div>
                <div class="form-group"><label>Bottom Caption</label><input id="mm-bot" class="form-control" value="RUN IN YOUR BROWSER"></div>
                <div class="form-group"><label>Font Size Scale: <span id="mm-sv">100</span>%</label><input id="mm-sz" type="range" min="50" max="170" value="100"></div>
                <div class="form-group"><label>Text Color</label><input id="mm-col" type="color" class="form-control" value="#ffffff" style="height:40px;"></div>
            </div><div class="tool-actions-bar"><button class="btn btn-primary btn-lg" id="mm-dl">↓ Download Meme JPG</button></div></div>`;
            const draw = () => {
                c.width = img.naturalWidth; c.height = img.naturalHeight;
                const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0);
                const scale = parseInt(panel.querySelector('#mm-sz').value, 10) / 100;
                panel.querySelector('#mm-sv').textContent = Math.round(scale * 100);
                const fs = Math.max(20, Math.round((c.width / 11) * scale));
                ctx.font = `900 ${fs}px Impact, 'Arial Black', sans-serif`;
                ctx.textAlign = 'center'; ctx.fillStyle = panel.querySelector('#mm-col').value;
                ctx.strokeStyle = '#000000'; ctx.lineWidth = Math.max(3, Math.round(fs / 10)); ctx.lineJoin = 'round';
                const top = panel.querySelector('#mm-top').value.toUpperCase();
                const bot = panel.querySelector('#mm-bot').value.toUpperCase();
                if (top) { ctx.strokeText(top, c.width / 2, fs + 18, c.width - 30); ctx.fillText(top, c.width / 2, fs + 18, c.width - 30); }
                if (bot) { ctx.strokeText(bot, c.width / 2, c.height - 24, c.width - 30); ctx.fillText(bot, c.width / 2, c.height - 24, c.width - 30); }
            };
            panel.querySelectorAll('input').forEach(i => i.addEventListener('input', draw)); draw();
            panel.querySelector('#mm-dl').addEventListener('click', async () => {
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Meme ready!', blob: await canvasToBlob(c, 'image/jpeg', 0.94), filename: baseName(f.name) + '-meme.jpg', origSize: f.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview, resultEl);
    }

    // 8. COLOR BLINDNESS SIMULATOR
    async function mountColorBlindness(root, cfg) {
        const MATRICES = {
            protanopia: [0.567,0.433,0, 0.558,0.442,0, 0,0.242,0.758],
            deuteranopia: [0.625,0.375,0, 0.7,0.3,0, 0,0.3,0.7],
            tritanopia: [0.95,0.05,0, 0,0.433,0.567, 0,0.475,0.525],
            achromatopsia: [0.299,0.587,0.114, 0.299,0.587,0.114, 0.299,0.587,0.114],
        };
        const panel = document.createElement('div'), preview = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            panel.innerHTML = `<div class="tool-settings-panel"><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <select id="cb-mode" class="form-control" style="max-width:260px;">
                    <option value="deuteranopia">Deuteranopia (Green-Blind)</option>
                    <option value="protanopia">Protanopia (Red-Blind)</option>
                    <option value="tritanopia">Tritanopia (Blue-Blind)</option>
                    <option value="achromatopsia">Achromatopsia (Monochrome)</option>
                </select>
                <button type="button" class="btn btn-primary" id="cb-dl">↓ Download Simulation PNG</button>
            </div></div>`;
            const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
            preview.innerHTML = `<div class="compare-grid"><div class="preview-stage" style="margin:0;"><small><strong>Original</strong></small><img src="${img.src}" alt="Original"></div><div class="preview-stage" style="margin:0;" id="cb-sim-wrap"><small><strong id="cb-lbl">Deuteranopia</strong></small></div></div>`;
            preview.querySelector('#cb-sim-wrap').appendChild(c);
            const apply = () => {
                const mode = panel.querySelector('#cb-mode').value;
                preview.querySelector('#cb-lbl').textContent = mode[0].toUpperCase() + mode.slice(1);
                const m = MATRICES[mode];
                const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0);
                const id = ctx.getImageData(0, 0, c.width, c.height), d = id.data;
                for (let i = 0; i < d.length; i += 4) {
                    const r = d[i], g = d[i + 1], b = d[i + 2];
                    d[i] = m[0] * r + m[1] * g + m[2] * b;
                    d[i + 1] = m[3] * r + m[4] * g + m[5] * b;
                    d[i + 2] = m[6] * r + m[7] * g + m[8] * b;
                }
                ctx.putImageData(id, 0, 0);
            };
            panel.querySelector('#cb-mode').addEventListener('change', apply); apply();
            panel.querySelector('#cb-dl').addEventListener('click', async () => { trackProcess(cfg.slug); downloadBlob(await canvasToBlob(c, 'image/png'), `${baseName(f.name)}-${panel.querySelector('#cb-mode').value}.png`); });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview);
    }

    // 9. IMAGE HISTOGRAM ANALYZER
    async function mountHistogram(root, cfg) {
        const out = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const img = await loadImage(await readAsDataURL(files[0]));
            const c = document.createElement('canvas'); c.width = Math.min(800, img.naturalWidth); c.height = Math.round(img.naturalHeight * (c.width / img.naturalWidth));
            const ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0, c.width, c.height);
            const d = ctx.getImageData(0, 0, c.width, c.height).data;
            const rB = new Uint32Array(256), gB = new Uint32Array(256), bB = new Uint32Array(256), lB = new Uint32Array(256);
            let sum = 0, darkClip = 0, hiClip = 0, px = d.length / 4;
            for (let i = 0; i < d.length; i += 4) {
                rB[d[i]]++; gB[d[i + 1]]++; bB[d[i + 2]]++;
                const l = Math.round(0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]);
                lB[l]++; sum += l;
                if (l <= 3) darkClip++; if (l >= 252) hiClip++;
            }
            const hc = document.createElement('canvas'); hc.width = 768; hc.height = 240;
            const hx = hc.getContext('2d'); hx.fillStyle = '#0F172A'; hx.fillRect(0, 0, 768, 240);
            const maxV = Math.max(...lB, ...rB, ...gB, ...bB, 1);
            const drawCh = (bins, col) => {
                hx.beginPath(); hx.moveTo(0, 240);
                for (let i = 0; i < 256; i++) hx.lineTo(i * 3, 240 - (bins[i] / maxV) * 224);
                hx.lineTo(768, 240); hx.closePath(); hx.fillStyle = col; hx.fill();
            };
            drawCh(rB, 'rgba(239,68,68,0.4)'); drawCh(gB, 'rgba(34,197,94,0.4)'); drawCh(bB, 'rgba(59,130,246,0.4)'); drawCh(lB, 'rgba(255,255,255,0.28)');
            out.innerHTML = `<div class="tool-settings-panel">
                <div class="result-stats">
                    <div class="stat-pill"><small>Avg Brightness</small><strong>${Math.round((sum / px / 255) * 100)}%</strong></div>
                    <div class="stat-pill"><small>Clipped Shadows</small><strong>${((darkClip / px) * 100).toFixed(1)}%</strong></div>
                    <div class="stat-pill"><small>Clipped Highlights</small><strong>${((hiClip / px) * 100).toFixed(1)}%</strong></div>
                    <div class="stat-pill"><small>Resolution</small><strong>${img.naturalWidth} × ${img.naturalHeight}</strong></div>
                </div>
                <div class="preview-stage" id="hg-stage"></div>
            </div>`;
            out.querySelector('#hg-stage').appendChild(hc);
            trackProcess(cfg.slug);
        });
        root.innerHTML = ''; root.append(dzWrap, out);
    }

    // 10. IMAGE DIFF CHECKER (Pixel Heatmap + Similarity %)
    async function mountDiffChecker(root, cfg) {
        root.innerHTML = `
            <div class="compare-grid">
                <div class="tool-settings-panel"><label><strong>Image A (Before)</strong></label><input id="df-a" type="file" class="form-control" accept="image/*"></div>
                <div class="tool-settings-panel"><label><strong>Image B (After)</strong></label><input id="df-b" type="file" class="form-control" accept="image/*"></div>
            </div>
            <div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="df-go">Compare Images</button></div>
            <div id="df-out"></div>`;
        root.querySelector('#df-go').addEventListener('click', async () => {
            const fa = root.querySelector('#df-a').files[0], fb = root.querySelector('#df-b').files[0];
            const out = root.querySelector('#df-out');
            if (!fa || !fb) { out.innerHTML = alertHtml('warning', 'Please select both Image A and Image B.'); return; }
            try {
                const [ia, ib] = await Promise.all([loadImage(await readAsDataURL(fa)), loadImage(await readAsDataURL(fb))]);
                const sizeMismatch = ia.naturalWidth !== ib.naturalWidth || ia.naturalHeight !== ib.naturalHeight;
                const w = Math.max(ia.naturalWidth, ib.naturalWidth), h = Math.max(ia.naturalHeight, ib.naturalHeight);
                const ca = document.createElement('canvas'); ca.width = w; ca.height = h; ca.getContext('2d').drawImage(ia, 0, 0, w, h);
                const cb = document.createElement('canvas'); cb.width = w; cb.height = h; cb.getContext('2d').drawImage(ib, 0, 0, w, h);
                const da = ca.getContext('2d').getImageData(0, 0, w, h).data;
                const db = cb.getContext('2d').getImageData(0, 0, w, h).data;
                const dc = document.createElement('canvas'); dc.width = w; dc.height = h;
                const dctx = dc.getContext('2d'), did = dctx.createImageData(w, h), dd = did.data;
                let changed = 0, total = w * h;
                for (let i = 0; i < da.length; i += 4) {
                    const diff = Math.abs(da[i] - db[i]) + Math.abs(da[i + 1] - db[i + 1]) + Math.abs(da[i + 2] - db[i + 2]) + Math.abs(da[i + 3] - db[i + 3]);
                    if (diff > 20) { changed++; dd[i] = 220; dd[i + 1] = 38; dd[i + 2] = 38; dd[i + 3] = 255; }
                    else { const g = (da[i] + da[i + 1] + da[i + 2]) / 3; dd[i] = dd[i + 1] = dd[i + 2] = 200 + g * 0.2; dd[i + 3] = 255; }
                }
                dctx.putImageData(did, 0, 0);
                const sim = (100 - (changed / total) * 100).toFixed(2);
                out.innerHTML = `<div class="tool-settings-panel" style="margin-top:16px;">
                    ${sizeMismatch ? alertHtml('info', `Dimensions differ (${ia.naturalWidth}×${ia.naturalHeight} vs ${ib.naturalWidth}×${ib.naturalHeight}). Both images were scaled to ${w}×${h} for comparison.`) : ''}
                    <div class="result-stats">
                        <div class="stat-pill"><small>Pixel Similarity</small><strong style="color:var(--success)">${sim}%</strong></div>
                        <div class="stat-pill"><small>Changed Pixels</small><strong>${changed.toLocaleString()}</strong></div>
                        <div class="stat-pill"><small>Diff Percentage</small><strong style="color:var(--danger)">${((changed / total) * 100).toFixed(2)}%</strong></div>
                    </div>
                    <div class="preview-stage" id="df-stage"><small><strong>Difference Heatmap (Red = Changed Regions)</strong></small><br></div>
                </div>`;
                out.querySelector('#df-stage').appendChild(dc);
                trackProcess(cfg.slug);
            } catch (err) {
                out.innerHTML = alertHtml('error', 'Could not decode one or both selected images: ' + (err.message || err));
            }
        });
    }

    // 11. VIGNETTE, GRAIN & SEPIA STUDIO
    async function mountVignetteNoise(root, cfg) {
        const panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
            preview.innerHTML = ''; preview.appendChild(c); preview.style.display = 'block';
            panel.innerHTML = `<div class="tool-settings-panel"><div class="settings-grid">
                <div class="form-group"><label>Vignette: <span id="vn-vv">45</span>%</label><input id="vn-v" type="range" min="0" max="100" value="45"></div>
                <div class="form-group"><label>Film Grain: <span id="vn-gv">18</span></label><input id="vn-g" type="range" min="0" max="60" value="18"></div>
                <div class="form-group"><label>Sepia: <span id="vn-sv">25</span>%</label><input id="vn-s" type="range" min="0" max="100" value="25"></div>
                <div class="form-group"><label>Hue Rotate: <span id="vn-hv">0</span>°</label><input id="vn-h" type="range" min="-180" max="180" value="0"></div>
            </div><div class="tool-actions-bar"><button class="btn btn-primary btn-lg" id="vn-dl">↓ Download Styled PNG</button></div></div>`;
            const draw = () => {
                const vig = parseInt(panel.querySelector('#vn-v').value, 10) / 100;
                const grain = parseInt(panel.querySelector('#vn-g').value, 10);
                const sep = parseInt(panel.querySelector('#vn-s').value, 10);
                const hue = parseInt(panel.querySelector('#vn-h').value, 10);
                panel.querySelector('#vn-vv').textContent = Math.round(vig * 100);
                panel.querySelector('#vn-gv').textContent = grain;
                panel.querySelector('#vn-sv').textContent = sep;
                panel.querySelector('#vn-hv').textContent = hue;
                const ctx = c.getContext('2d');
                ctx.filter = `sepia(${sep}%) hue-rotate(${hue}deg)`;
                ctx.drawImage(img, 0, 0); ctx.filter = 'none';
                if (grain > 0) {
                    const id = ctx.getImageData(0, 0, c.width, c.height), d = id.data;
                    for (let i = 0; i < d.length; i += 4) { const n = (Math.random() - 0.5) * grain * 2; d[i] += n; d[i + 1] += n; d[i + 2] += n; }
                    ctx.putImageData(id, 0, 0);
                }
                if (vig > 0) {
                    const g = ctx.createRadialGradient(c.width / 2, c.height / 2, Math.min(c.width, c.height) * 0.25, c.width / 2, c.height / 2, Math.hypot(c.width, c.height) * 0.55);
                    g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(1, `rgba(0,0,0,${vig * 0.85})`);
                    ctx.fillStyle = g; ctx.fillRect(0, 0, c.width, c.height);
                }
            };
            panel.querySelectorAll('input').forEach(i => i.addEventListener('input', draw)); draw();
            panel.querySelector('#vn-dl').addEventListener('click', async () => {
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Styled photo ready!', blob: await canvasToBlob(c, 'image/png'), filename: baseName(f.name) + '-styled.png', origSize: f.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview, resultEl);
    }

    // 12. AVIF / NEXT-GEN IMAGE OPTIMIZER (JPG vs WebP vs AVIF Side-by-Side)
    async function mountAvifOptimizer(root, cfg) {
        const panel = document.createElement('div'), out = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0], img = await loadImage(await readAsDataURL(f));
            panel.innerHTML = `<div class="tool-settings-panel"><div class="settings-grid">
                <div class="form-group"><label>Quality: <span id="av-qv">78</span>%</label><input id="av-q" type="range" min="25" max="98" value="78"></div>
            </div><div class="tool-actions-bar"><button class="btn btn-primary" id="av-go">Compare Formats</button></div></div>`;
            const compare = async () => {
                const q = parseInt(panel.querySelector('#av-q').value, 10) / 100;
                panel.querySelector('#av-qv').textContent = Math.round(q * 100);
                // Flatten onto white only for JPEG; preserve transparency for WebP and AVIF
                const cJpg = document.createElement('canvas'); cJpg.width = img.naturalWidth; cJpg.height = img.naturalHeight;
                const jctx = cJpg.getContext('2d'); jctx.fillStyle = '#fff'; jctx.fillRect(0, 0, cJpg.width, cJpg.height); jctx.drawImage(img, 0, 0);
                const cAlpha = document.createElement('canvas'); cAlpha.width = img.naturalWidth; cAlpha.height = img.naturalHeight;
                cAlpha.getContext('2d').drawImage(img, 0, 0);
                const jpgB = await canvasToBlob(cJpg, 'image/jpeg', q);
                const webpB = await canvasToBlob(cAlpha, 'image/webp', q);
                const avifB = await canvasToBlob(cAlpha, 'image/avif', q).catch(() => null);
                const avifSupported = avifB && avifB.type === 'image/avif';
                const entries = [
                    { label: 'JPG', ext: 'jpg', blob: jpgB },
                    { label: 'WebP', ext: 'webp', blob: webpB },
                ];
                if (avifSupported) entries.push({ label: 'AVIF', ext: 'avif', blob: avifB });
                entries.sort((a, b) => a.blob.size - b.blob.size);
                out.innerHTML = `<div class="tool-settings-panel">
                    ${!avifSupported ? alertHtml('info', 'Your browser does not natively encode AVIF via Canvas; showing real JPG vs WebP optimization below.') : ''}
                    <div class="table-wrap"><table class="data-table"><thead><tr><th>Format</th><th>Size</th><th>vs Original</th><th>Download</th></tr></thead><tbody>
                        ${entries.map((e, i) => {
                            const red = Math.round((1 - e.blob.size / f.size) * 100);
                            return `<tr><td><strong>${e.label}</strong> ${i === 0 ? '<span class="badge badge-success">Smallest</span>' : ''}</td><td>${formatBytes(e.blob.size)}</td><td style="color:${red >= 0 ? 'var(--success)' : 'var(--warning)'}">${red >= 0 ? '-' + red : '+' + Math.abs(red)}%</td><td><button type="button" class="btn btn-outline btn-sm" data-dl="${e.ext}">↓ Save .${e.ext}</button></td></tr>`;
                        }).join('')}
                    </tbody></table></div>
                </div>`;
                entries.forEach(e => out.querySelector(`[data-dl="${e.ext}"]`).addEventListener('click', () => { trackProcess(cfg.slug); downloadBlob(e.blob, `${baseName(f.name)}.${e.ext}`); }));
            };
            panel.querySelector('#av-go').addEventListener('click', compare);
            panel.querySelector('#av-q').addEventListener('input', () => panel.querySelector('#av-qv').textContent = panel.querySelector('#av-q').value);
            compare();
        });
        root.innerHTML = ''; root.append(dzWrap, panel, out);
    }

    const HANDLERS = {
        'image-duotone': mountDuotone,
        'image-pixelate': mountPixelate,
        'image-split-grid': mountSplitGrid,
        'image-sprite-sheet': mountSpriteSheet,
        'image-svg-optimizer': mountSvgOptimizer,
        'image-ascii-art': mountAsciiArt,
        'image-meme-generator': mountMeme,
        'image-color-blindness-sim': mountColorBlindness,
        'image-histogram': mountHistogram,
        'image-diff-checker': mountDiffChecker,
        'image-vignette-noise': mountVignetteNoise,
        'image-avif-converter': mountAvifOptimizer,
    };

    return { HANDLERS };
})();
