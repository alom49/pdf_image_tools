/* FilePro Tools — Complete Client-Side Image Processing Engine */
window.ImageEngine = (function () {
    'use strict';

    const { esc, formatBytes, baseName, createDropzone, createProgress, readAsArrayBuffer, readAsDataURL, loadImage, canvasToBlob, renderResultCard, trackProcess, alertHtml, downloadBlob, canvasToBmpBlob, buildIcoBlob, copyText } = window.ToolUI;

    function imageToCanvas(img, w = img.naturalWidth, h = img.naturalHeight, bg = null) {
        const c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(w));
        c.height = Math.max(1, Math.round(h));
        const ctx = c.getContext('2d');
        if (bg) { ctx.fillStyle = bg; ctx.fillRect(0, 0, c.width, c.height); }
        ctx.drawImage(img, 0, 0, c.width, c.height);
        return c;
    }

    // Minimal pure-JS JPEG EXIF parser (reads common IFD0 / ExifIFD / GPS tags)
    function parseJpegExif(arrayBuffer) {
        const dv = new DataView(arrayBuffer);
        const tags = {};
        if (dv.byteLength < 4 || dv.getUint16(0) !== 0xFFD8) return tags;
        let offset = 2;
        while (offset < dv.byteLength - 4) {
            const marker = dv.getUint16(offset);
            offset += 2;
            if (marker === 0xFFDA || marker === 0xFFD9) break;
            const len = dv.getUint16(offset);
            if (marker === 0xFFE1 && len > 10) {
                const sig = String.fromCharCode(dv.getUint8(offset + 2), dv.getUint8(offset + 3), dv.getUint8(offset + 4), dv.getUint8(offset + 5));
                if (sig === 'Exif') {
                    const tiffStart = offset + 8;
                    const le = dv.getUint16(tiffStart) === 0x4949;
                    const NAMES = { 0x010F: 'Camera Make', 0x0110: 'Camera Model', 0x0112: 'Orientation', 0x011A: 'X Resolution', 0x011B: 'Y Resolution', 0x0128: 'Resolution Unit', 0x0131: 'Software', 0x0132: 'Date/Time', 0x8769: '_ExifIFD', 0x8825: '_GPSIFD', 0x9003: 'Date Taken', 0x920A: 'Focal Length', 0x829A: 'Exposure Time', 0x829D: 'F-Number', 0x8827: 'ISO' };
                    const readAscii = (pos, count) => {
                        let s = '';
                        for (let i = 0; i < count - 1 && pos + i < dv.byteLength; i++) {
                            const ch = dv.getUint8(pos + i); if (ch === 0) break; s += String.fromCharCode(ch);
                        }
                        return s;
                    };
                    const readIfd = (rel) => {
                        const pos = tiffStart + rel;
                        if (pos + 2 > dv.byteLength) return;
                        const count = dv.getUint16(pos, le);
                        for (let i = 0; i < count; i++) {
                            const ePos = pos + 2 + i * 12;
                            if (ePos + 12 > dv.byteLength) break;
                            const tag = dv.getUint16(ePos, le);
                            const type = dv.getUint16(ePos + 2, le);
                            const cnt = dv.getUint32(ePos + 4, le);
                            const name = NAMES[tag];
                            if (!name) continue;
                            if (name === '_ExifIFD') { readIfd(dv.getUint32(ePos + 8, le)); continue; }
                            if (name === '_GPSIFD') { tags['GPS Metadata'] = 'Present (recommend stripping before sharing)'; continue; }
                            if (type === 2) {
                                const vOff = cnt > 4 ? tiffStart + dv.getUint32(ePos + 8, le) : ePos + 8;
                                tags[name] = readAscii(vOff, cnt);
                            } else if (type === 3) {
                                tags[name] = String(dv.getUint16(ePos + 8, le));
                            } else if (type === 5) {
                                const vOff = tiffStart + dv.getUint32(ePos + 8, le);
                                if (vOff + 8 <= dv.byteLength) {
                                    const num = dv.getUint32(vOff, le), den = dv.getUint32(vOff + 4, le);
                                    tags[name] = den ? (num / den).toFixed(2) : String(num);
                                }
                            }
                        }
                    };
                    try { readIfd(dv.getUint32(tiffStart + 4, le)); } catch (_) {}
                }
            }
            offset += len;
        }
        return tags;
    }

    // Rewrite JPEG JFIF DPI header
    function setJpegDpi(bytes, dpi) {
        const out = new Uint8Array(bytes);
        if (out[0] === 0xFF && out[1] === 0xD8 && out[2] === 0xFF && out[3] === 0xE0) {
            out[13] = 1; // dots per inch
            out[14] = (dpi >> 8) & 255; out[15] = dpi & 255;
            out[16] = (dpi >> 8) & 255; out[17] = dpi & 255;
        }
        return new Blob([out], { type: 'image/jpeg' });
    }

    // Read PNG pHYs DPI
    function readPngDpi(ab) {
        const dv = new DataView(ab);
        if (dv.byteLength < 33 || dv.getUint32(0) !== 0x89504E47) return null;
        let off = 8;
        while (off + 12 < dv.byteLength) {
            const len = dv.getUint32(off);
            const type = String.fromCharCode(dv.getUint8(off + 4), dv.getUint8(off + 5), dv.getUint8(off + 6), dv.getUint8(off + 7));
            if (type === 'pHYs' && len === 9 && dv.getUint8(off + 16) === 1) {
                return { x: Math.round(dv.getUint32(off + 8) * 0.0254), y: Math.round(dv.getUint32(off + 12) * 0.0254) };
            }
            off += 12 + len;
        }
        return null;
    }

    // -------- 1. IMAGE CONVERSION & BULK COMPRESSION --------
    async function mountConvertOrCompress(root, cfg, opts) {
        const { targetExt, mode, isHeic = false, isSvg = false } = opts;
        const mimeMap = { jpg: 'image/jpeg', png: 'image/png', webp: 'image/webp', bmp: 'image/bmp' };
        let filesArr = [];
        const statusEl = document.createElement('div'), prog = createProgress(), panel = document.createElement('div'), resultEl = document.createElement('div');

        const dzWrap = createDropzone(cfg, (files) => {
            filesArr = files; statusEl.innerHTML = ''; resultEl.innerHTML = '';
            const showQuality = targetExt === 'jpg' || targetExt === 'webp' || mode === 'compress';
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <p style="margin:0 0 12px;"><strong>${files.length} file(s) selected</strong> (${formatBytes(files.reduce((s, f) => s + f.size, 0))} total)</p>
                    <div class="settings-grid">
                        ${mode === 'compress' ? `
                            <div class="form-group"><label for="ic-preset">Compression Preset</label>
                                <select id="ic-preset" class="form-control">
                                    <option value="low">Low Compression (85% quality)</option>
                                    <option value="medium" selected>Medium (Recommended — 65%)</option>
                                    <option value="high">High Compression (42%)</option>
                                    <option value="custom">Custom Quality</option>
                                </select>
                            </div>
                        ` : ''}
                        ${showQuality ? `<div class="form-group"><label for="ic-q">Quality: <span id="ic-qv">${mode === 'compress' ? 65 : 90}</span>%</label><input id="ic-q" type="range" min="15" max="100" value="${mode === 'compress' ? 65 : 90}"></div>` : ''}
                        ${targetExt === 'jpg' || targetExt === 'bmp' ? `<div class="form-group"><label for="ic-bg">Transparency Fill Color</label><input id="ic-bg" type="color" class="form-control" value="#ffffff" style="height:40px;padding:3px;"></div>` : ''}
                        ${isSvg ? `<div class="form-group"><label for="ic-scale">SVG Render Scale</label><select id="ic-scale" class="form-control"><option value="1">1× (Original)</option><option value="2" selected>2× (Retina)</option><option value="4">4× (High-Res)</option></select></div>` : ''}
                        ${mode === 'compress' ? `<div class="form-group"><label for="ic-maxw">Max Width px (0 = keep original)</label><input id="ic-maxw" type="number" class="form-control" value="0" min="0" max="8000"></div>` : ''}
                        ${mode === 'compress' ? `<div class="form-group" style="justify-content:center;"><label><input id="ic-guard" type="checkbox" checked> Keep original if output is larger</label></div>` : ''}
                    </div>
                    <div class="tool-actions-bar">
                        <button type="button" class="btn btn-primary btn-lg" id="ic-go">${mode === 'compress' ? 'Compress Images' : `Convert to ${targetExt.toUpperCase()}`}</button>
                    </div>
                </div>
            `;
            const qI = panel.querySelector('#ic-q');
            const pSel = panel.querySelector('#ic-preset');
            qI?.addEventListener('input', () => panel.querySelector('#ic-qv').textContent = qI.value);
            pSel?.addEventListener('change', () => {
                const map = { low: 85, medium: 65, high: 42 };
                if (map[pSel.value] && qI) { qI.value = map[pSel.value]; panel.querySelector('#ic-qv').textContent = qI.value; }
            });

            panel.querySelector('#ic-go').addEventListener('click', async () => {
                statusEl.innerHTML = ''; resultEl.innerHTML = '';
                prog.show('Processing images...', 5);
                try {
                    if (isHeic) await window.LibLoader.load('heic2any');
                    if (filesArr.length > 1) await window.LibLoader.load('jszip');
                    const zip = filesArr.length > 1 ? new window.JSZip() : null;
                    const q = (parseInt(qI?.value || '90', 10)) / 100;
                    const bg = panel.querySelector('#ic-bg')?.value || null;
                    const svgScale = parseFloat(panel.querySelector('#ic-scale')?.value || '1');
                    const maxW = parseInt(panel.querySelector('#ic-maxw')?.value || '0', 10) || 0;
                    const guard = mode === 'compress' ? (panel.querySelector('#ic-guard')?.checked !== false) : false;

                    let origTotal = 0, outTotal = 0, keptCount = 0, rows = '', firstOut = null;
                    for (let i = 0; i < filesArr.length; i++) {
                        let f = filesArr[i];
                        origTotal += f.size;
                        prog.show(`Processing ${f.name} (${i + 1}/${filesArr.length})...`, 10 + (i / filesArr.length) * 80);
                        let srcBlob = f;
                        if (isHeic && /\.(heic|heif)$/i.test(f.name)) {
                            const conv = await window.heic2any({ blob: f, toType: targetExt === 'png' ? 'image/png' : 'image/jpeg', quality: q });
                            srcBlob = Array.isArray(conv) ? conv[0] : conv;
                        }
                        const url = URL.createObjectURL(srcBlob);
                        const img = await loadImage(url);
                        let w = img.naturalWidth * svgScale;
                        let h = img.naturalHeight * svgScale;
                        if (maxW > 0 && w > maxW) { h = (h / w) * maxW; w = maxW; }
                        const outExt = targetExt === 'auto'
                            ? (f.type === 'image/png' ? 'png' : (f.type === 'image/webp' ? 'webp' : 'jpg'))
                            : targetExt;
                        const canvas = imageToCanvas(img, w, h, (outExt === 'jpg' || outExt === 'bmp') ? (bg || '#ffffff') : null);
                        URL.revokeObjectURL(url);

                        let blob;
                        if (outExt === 'bmp') {
                            blob = canvasToBmpBlob(canvas, bg || '#ffffff');
                        } else if (outExt === 'png' && mode === 'compress') {
                            // Try PNG quantization; if Canvas 32-bit PNG is still bigger than original, test stronger step
                            const origImgData = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height);
                            const quantize = (step) => {
                                const ctx = canvas.getContext('2d');
                                const id = new ImageData(new Uint8ClampedArray(origImgData.data), origImgData.width, origImgData.height);
                                for (let p = 0; p < id.data.length; p += 4) {
                                    id.data[p] = Math.round(id.data[p] / step) * step;
                                    id.data[p + 1] = Math.round(id.data[p + 1] / step) * step;
                                    id.data[p + 2] = Math.round(id.data[p + 2] / step) * step;
                                }
                                ctx.putImageData(id, 0, 0);
                                return canvasToBlob(canvas, 'image/png');
                            };
                            const step1 = q < 0.5 ? 28 : (q < 0.72 ? 16 : 8);
                            blob = await quantize(step1);
                            if (blob.size >= f.size) {
                                const stronger = await quantize(Math.min(48, step1 * 2));
                                if (stronger.size < blob.size) blob = stronger;
                            }
                            // For compress-png, if 32-bit PNG still exceeds original size, try lossless-looking WebP fallback only on compress-gif/bulk; otherwise guard keeps original
                            if (blob.size >= f.size && cfg.slug === 'compress-gif') {
                                const webpTry = await canvasToBlob(canvas, 'image/webp', q);
                                if (webpTry.size < blob.size) blob = webpTry;
                            }
                        } else {
                            blob = await canvasToBlob(canvas, mimeMap[outExt] || 'image/jpeg', q);
                            // If compressing same format and output ended up larger, auto-step down quality once when not Custom
                            if (mode === 'compress' && blob.size >= f.size && q > 0.3 && pSel?.value !== 'custom') {
                                const retry = await canvasToBlob(canvas, mimeMap[outExt] || 'image/jpeg', Math.max(0.25, q * 0.65));
                                if (retry.size < blob.size) blob = retry;
                            }
                        }

                        let keptOrig = false;
                        if (guard && blob.size >= f.size) {
                            blob = f;
                            keptOrig = true;
                            keptCount++;
                        }
                        const finalExt = keptOrig ? (f.name.split('.').pop() || outExt) : (blob.type === 'image/webp' ? 'webp' : outExt);
                        outTotal += blob.size;
                        const outName = keptOrig ? f.name : `${baseName(f.name)}${mode === 'compress' ? '-compressed' : ''}.${finalExt}`;
                        if (zip) zip.file(outName, blob);
                        if (!firstOut) firstOut = { blob, name: outName, url: URL.createObjectURL(blob) };
                        const pct = Math.round((1 - blob.size / f.size) * 100);
                        const changeLabel = keptOrig
                            ? '<span style="color:var(--text-subtle);">Kept original</span>'
                            : `<span style="color:${pct >= 0 ? 'var(--success)' : 'var(--warning)'}">${pct >= 0 ? '-' + pct : '+' + Math.abs(pct)}%</span>`;
                        rows += `<tr><td>${esc(f.name)}</td><td>${formatBytes(f.size)}</td><td><strong>${formatBytes(blob.size)}</strong></td><td>${changeLabel}</td></tr>`;
                    }
                    const finalBlob = zip ? await zip.generateAsync({ type: 'blob' }) : firstOut.blob;
                    const finalName = zip ? `filepro-${mode === 'compress' ? 'compressed' : targetExt}.zip` : firstOut.name;
                    prog.hide(); trackProcess(cfg.slug);

                    if (mode === 'compress' && keptCount === filesArr.length) {
                        statusEl.innerHTML = alertHtml('info', 'Already optimized! Re-encoding at the selected quality did not produce a smaller file, so your original file(s) were kept unchanged. Lower the Quality slider, set a Max Width, or convert PNG photos to WebP/JPG for much smaller sizes.');
                    } else if (mode === 'compress' && keptCount > 0) {
                        statusEl.innerHTML = alertHtml('info', `${keptCount} file(s) were already smaller than the re-encoded version and were kept untouched.`);
                    } else if (mode === 'compress' && outTotal > origTotal) {
                        statusEl.innerHTML = alertHtml('warning', 'Output is larger than original. Lower Quality or enable "Keep original if output is larger".');
                    }

                    renderResultCard(resultEl, {
                        title: keptCount === filesArr.length && mode === 'compress'
                            ? 'Already optimal — kept original file(s)'
                            : `Processed ${filesArr.length} image(s)`,
                        blob: finalBlob, filename: finalName, origSize: origTotal,
                        previewHtml: filesArr.length === 1
                            ? `<img src="${firstOut.url}" alt="Output preview">`
                            : `<div class="table-wrap"><table class="data-table"><thead><tr><th>File</th><th>Original</th><th>Output</th><th>Change</th></tr></thead><tbody>${rows}</tbody></table></div>`,
                    });
                } catch (err) { prog.hide(); statusEl.innerHTML = alertHtml('error', err.message); }
            });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, statusEl, panel, resultEl);
    }

    // -------- 2. RESIZE / ROTATE / FLIP / BORDER / ROUNDED / FILTERS --------
    async function mountSimpleImageTransform(root, cfg, kind) {
        let srcFile = null, srcImg = null;
        const statusEl = document.createElement('div'), panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';

        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0];
            srcImg = await loadImage(await readAsDataURL(srcFile));
            preview.style.display = 'block'; resultEl.innerHTML = '';
            const w0 = srcImg.naturalWidth, h0 = srcImg.naturalHeight;
            let controlsHtml = '';
            if (kind === 'resize') {
                controlsHtml = `
                    <div class="settings-grid">
                        <div class="form-group"><label for="t-w">Width (px)</label><input id="t-w" type="number" class="form-control" value="${w0}" min="1" max="8000"></div>
                        <div class="form-group"><label for="t-h">Height (px)</label><input id="t-h" type="number" class="form-control" value="${h0}" min="1" max="8000"></div>
                        <div class="form-group"><label for="t-fmt">Output Format</label><select id="t-fmt" class="form-control"><option value="image/png">PNG</option><option value="image/jpeg" selected>JPG</option><option value="image/webp">WebP</option></select></div>
                        <div class="form-group" style="justify-content:center;"><label><input id="t-lock" type="checkbox" checked> Lock Aspect Ratio</label></div>
                    </div>`;
            } else if (kind === 'rotate') {
                controlsHtml = `
                    <div class="settings-grid">
                        <div class="form-group"><label for="t-deg">Angle: <span id="t-degv">90</span>°</label><input id="t-deg" type="range" min="-180" max="180" value="90"></div>
                        <div style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
                            <button type="button" class="btn btn-outline btn-sm" data-ang="90">90°</button>
                            <button type="button" class="btn btn-outline btn-sm" data-ang="180">180°</button>
                            <button type="button" class="btn btn-outline btn-sm" data-ang="-90">-90°</button>
                        </div>
                    </div>`;
            } else if (kind === 'flip') {
                controlsHtml = `<div style="display:flex;gap:12px;flex-wrap:wrap;"><label><input id="t-fh" type="checkbox" checked> Flip Horizontal</label><label><input id="t-fv" type="checkbox"> Flip Vertical</label></div>`;
            } else if (kind === 'border') {
                controlsHtml = `<div class="settings-grid">
                    <div class="form-group"><label for="t-bw">Border Width (px)</label><input id="t-bw" type="number" class="form-control" value="24" min="1" max="200"></div>
                    <div class="form-group"><label for="t-bc">Border Color</label><input id="t-bc" type="color" class="form-control" value="#2563EB" style="height:40px;padding:3px;"></div>
                    <div class="form-group"><label for="t-br">Inner Radius (px)</label><input id="t-br" type="number" class="form-control" value="0" min="0" max="200"></div>
                </div>`;
            } else if (kind === 'rounded') {
                controlsHtml = `<div class="settings-grid">
                    <div class="form-group"><label for="t-rad">Corner Radius (px): <span id="t-radv">60</span></label><input id="t-rad" type="range" min="0" max="${Math.round(Math.min(w0, h0) / 2)}" value="${Math.round(Math.min(w0, h0) / 8)}"></div>
                    <div class="form-group" style="justify-content:center;"><label><input id="t-circle" type="checkbox"> Circle / Avatar Crop</label></div>
                </div>`;
            } else if (kind === 'grayscale') {
                controlsHtml = `<div class="form-group" style="max-width:320px;"><label for="t-amt">Contrast: <span id="t-amtv">105</span>%</label><input id="t-amt" type="range" min="50" max="200" value="105"></div>`;
            } else if (kind === 'blur') {
                controlsHtml = `<div class="form-group" style="max-width:320px;"><label for="t-amt">Blur Radius: <span id="t-amtv">6</span> px</label><input id="t-amt" type="range" min="1" max="30" value="6"></div>`;
            } else if (kind === 'sharpen') {
                controlsHtml = `<div class="form-group" style="max-width:320px;"><label for="t-amt">Sharpen Strength: <span id="t-amtv">50</span>%</label><input id="t-amt" type="range" min="10" max="100" value="50"></div>`;
            } else if (kind === 'brightness' || kind === 'contrast' || kind === 'saturation') {
                controlsHtml = `<div class="form-group" style="max-width:340px;"><label for="t-amt">${kind[0].toUpperCase() + kind.slice(1)}: <span id="t-amtv">125</span>%</label><input id="t-amt" type="range" min="0" max="250" value="125"></div>`;
            }

            panel.innerHTML = `<div class="tool-settings-panel">${controlsHtml}<div class="tool-actions-bar"><button type="button" class="btn btn-primary btn-lg" id="t-dl">Process &amp; Download</button></div></div>`;
            const canvas = document.createElement('canvas'); preview.innerHTML = ''; preview.appendChild(canvas);

            const draw = () => {
                const ctx = canvas.getContext('2d');
                if (kind === 'resize') {
                    const nw = Math.min(8000, Math.max(1, parseInt(panel.querySelector('#t-w').value, 10) || w0));
                    const nh = Math.min(8000, Math.max(1, parseInt(panel.querySelector('#t-h').value, 10) || h0));
                    canvas.width = nw; canvas.height = nh;
                    ctx.drawImage(srcImg, 0, 0, nw, nh);
                } else if (kind === 'rotate') {
                    const deg = parseFloat(panel.querySelector('#t-deg').value || 0);
                    panel.querySelector('#t-degv').textContent = deg;
                    const rad = deg * Math.PI / 180;
                    const cos = Math.abs(Math.cos(rad)), sin = Math.abs(Math.sin(rad));
                    canvas.width = Math.round(w0 * cos + h0 * sin);
                    canvas.height = Math.round(w0 * sin + h0 * cos);
                    ctx.translate(canvas.width / 2, canvas.height / 2);
                    ctx.rotate(rad);
                    ctx.drawImage(srcImg, -w0 / 2, -h0 / 2);
                } else if (kind === 'flip') {
                    const fh = panel.querySelector('#t-fh').checked, fv = panel.querySelector('#t-fv').checked;
                    canvas.width = w0; canvas.height = h0;
                    ctx.translate(fh ? w0 : 0, fv ? h0 : 0);
                    ctx.scale(fh ? -1 : 1, fv ? -1 : 1);
                    ctx.drawImage(srcImg, 0, 0);
                } else if (kind === 'border') {
                    const bw = Math.max(1, Math.min(200, parseInt(panel.querySelector('#t-bw').value, 10) || 20));
                    const bc = panel.querySelector('#t-bc').value;
                    const br = Math.max(0, Math.min(Math.floor(Math.min(w0, h0) / 2), parseInt(panel.querySelector('#t-br').value, 10) || 0));
                    canvas.width = w0 + bw * 2; canvas.height = h0 + bw * 2;
                    ctx.fillStyle = bc; ctx.fillRect(0, 0, canvas.width, canvas.height);
                    if (br > 0) {
                        ctx.save();
                        ctx.beginPath();
                        ctx.roundRect(bw, bw, w0, h0, br);
                        ctx.clip();
                        ctx.drawImage(srcImg, bw, bw);
                        ctx.restore();
                    } else {
                        ctx.drawImage(srcImg, bw, bw);
                    }
                } else if (kind === 'rounded') {
                    const circle = panel.querySelector('#t-circle').checked;
                    const r = parseInt(panel.querySelector('#t-rad').value, 10) || 0;
                    panel.querySelector('#t-radv').textContent = r;
                    const size = Math.min(w0, h0);
                    canvas.width = circle ? size : w0; canvas.height = circle ? size : h0;
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    ctx.beginPath();
                    if (circle) ctx.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
                    else ctx.roundRect(0, 0, w0, h0, r);
                    ctx.clip();
                    ctx.drawImage(srcImg, circle ? -(w0 - size) / 2 : 0, circle ? -(h0 - size) / 2 : 0);
                } else if (kind === 'sharpen') {
                    const str = parseInt(panel.querySelector('#t-amt').value, 10) / 100;
                    panel.querySelector('#t-amtv').textContent = Math.round(str * 100);
                    canvas.width = w0; canvas.height = h0;
                    ctx.drawImage(srcImg, 0, 0);
                    const id = ctx.getImageData(0, 0, w0, h0);
                    const out = ctx.createImageData(w0, h0);
                    const s = id.data, d = out.data;
                    d.set(s);
                    const k = [0, -str, 0, -str, 1 + 4 * str, -str, 0, -str, 0];
                    for (let y = 1; y < h0 - 1; y++) {
                        for (let x = 1; x < w0 - 1; x++) {
                            const i = (y * w0 + x) * 4;
                            for (let c = 0; c < 3; c++) {
                                let sum = 0;
                                for (let ky = -1; ky <= 1; ky++) for (let kx = -1; kx <= 1; kx++) {
                                    sum += s[((y + ky) * w0 + (x + kx)) * 4 + c] * k[(ky + 1) * 3 + (kx + 1)];
                                }
                                d[i + c] = Math.min(255, Math.max(0, sum));
                            }
                            d[i + 3] = s[i + 3];
                        }
                    }
                    ctx.putImageData(out, 0, 0);
                } else {
                    const val = panel.querySelector('#t-amt').value;
                    panel.querySelector('#t-amtv').textContent = val;
                    canvas.width = w0; canvas.height = h0;
                    const fMap = {
                        grayscale: `grayscale(100%) contrast(${val}%)`,
                        blur: `blur(${val}px)`,
                        brightness: `brightness(${val}%)`,
                        contrast: `contrast(${val}%)`,
                        saturation: `saturate(${val}%)`,
                    };
                    ctx.filter = fMap[kind] || 'none';
                    ctx.drawImage(srcImg, 0, 0);
                }
            };

            if (kind === 'resize') {
                const wI = panel.querySelector('#t-w'), hI = panel.querySelector('#t-h'), lk = panel.querySelector('#t-lock');
                wI.addEventListener('input', () => {
                    const v = parseFloat(wI.value);
                    if (lk.checked && Number.isFinite(v) && v > 0) hI.value = Math.min(8000, Math.max(1, Math.round(v * (h0 / w0))));
                    draw();
                });
                hI.addEventListener('input', () => {
                    const v = parseFloat(hI.value);
                    if (lk.checked && Number.isFinite(v) && v > 0) wI.value = Math.min(8000, Math.max(1, Math.round(v * (w0 / h0))));
                    draw();
                });
            }
            panel.querySelectorAll('input, select').forEach(el => el.addEventListener('input', draw));
            panel.querySelectorAll('[data-ang]').forEach(b => b.addEventListener('click', () => { panel.querySelector('#t-deg').value = b.dataset.ang; draw(); }));
            draw();

            panel.querySelector('#t-dl').addEventListener('click', async () => {
                const mime = (kind === 'rounded' || kind === 'rotate') ? 'image/png' : (panel.querySelector('#t-fmt')?.value || 'image/png');
                const ext = mime === 'image/jpeg' ? 'jpg' : (mime === 'image/webp' ? 'webp' : 'png');
                const blob = await canvasToBlob(canvas, mime, 0.92);
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Image processed!', blob, filename: `${baseName(srcFile.name)}-${kind}.${ext}`, origSize: srcFile.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, statusEl, panel, preview, resultEl);
    }

    // -------- 3. INTERACTIVE IMAGE CROPPER (Cropper.js) --------
    async function mountCropper(root, cfg) {
        let cropper = null, srcFile = null;
        const panel = document.createElement('div'), stage = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0];
            await window.LibLoader.load('cropper');
            const url = await readAsDataURL(srcFile);
            stage.innerHTML = `<div style="max-height:480px;overflow:hidden;border-radius:12px;"><img id="cr-img" src="${url}" style="max-width:100%;"></div>`;
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <button type="button" class="btn btn-outline btn-sm" data-ar="NaN">Free</button>
                        <button type="button" class="btn btn-outline btn-sm" data-ar="1">1:1</button>
                        <button type="button" class="btn btn-outline btn-sm" data-ar="1.777777">16:9</button>
                        <button type="button" class="btn btn-outline btn-sm" data-ar="1.333333">4:3</button>
                        <button type="button" class="btn btn-outline btn-sm" data-ar="0.5625">9:16</button>
                        <button type="button" class="btn btn-outline btn-sm" id="cr-rot">↻ 90°</button>
                        <button type="button" class="btn btn-primary" id="cr-dl">Crop &amp; Download</button>
                    </div>
                </div>`;
            if (cropper) cropper.destroy();
            cropper = new window.Cropper(stage.querySelector('#cr-img'), { viewMode: 1, autoCropArea: 0.8 });
            panel.querySelectorAll('[data-ar]').forEach(b => b.addEventListener('click', () => cropper.setAspectRatio(parseFloat(b.dataset.ar))));
            panel.querySelector('#cr-rot').addEventListener('click', () => cropper.rotate(90));
            panel.querySelector('#cr-dl').addEventListener('click', async () => {
                const c = cropper.getCroppedCanvas();
                const blob = await canvasToBlob(c, 'image/png');
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: `Cropped to ${c.width} × ${c.height}px`, blob, filename: baseName(srcFile.name) + '-cropped.png', origSize: srcFile.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, stage, resultEl);
    }

    // -------- 4. FULL IMAGE EDITOR (Fabric.js) --------
    async function mountImageEditor(root, cfg) {
        let fc = null, srcFile = null;
        const panel = document.createElement('div'), stage = document.createElement('div'), resultEl = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0];
            await window.LibLoader.load('fabric');
            const url = await readAsDataURL(srcFile);
            const img = await loadImage(url);
            const scale = Math.min(1, 760 / img.naturalWidth, 520 / img.naturalHeight);
            stage.innerHTML = `<div class="preview-stage"><canvas id="ed-cvs"></canvas></div>`;
            panel.innerHTML = `
                <div class="tool-settings-panel">
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <button type="button" class="btn btn-outline btn-sm" id="ed-txt">+ Text</button>
                        <button type="button" class="btn btn-outline btn-sm" id="ed-rect">+ Rectangle</button>
                        <button type="button" class="btn btn-outline btn-sm" id="ed-circ">+ Circle</button>
                        <button type="button" class="btn btn-outline btn-sm" id="ed-draw">✎ Draw</button>
                        <input type="color" id="ed-col" value="#2563EB" title="Brush / Shape Color" style="height:34px;width:44px;">
                        <button type="button" class="btn btn-outline btn-sm" id="ed-del">Delete Selected</button>
                        <button type="button" class="btn btn-primary" id="ed-exp">Export PNG</button>
                    </div>
                </div>`;
            const c = stage.querySelector('#ed-cvs');
            c.width = Math.round(img.naturalWidth * scale); c.height = Math.round(img.naturalHeight * scale);
            fc = new window.fabric.Canvas(c, { backgroundColor: '#fff' });
            window.fabric.Image.fromURL(url, (fImg) => {
                fImg.scale(scale);
                fc.setBackgroundImage(fImg, fc.renderAll.bind(fc));
            });
            panel.querySelector('#ed-txt').addEventListener('click', () => { fc.isDrawingMode = false; fc.add(new window.fabric.IText('Double-click to edit', { left: 40, top: 40, fill: panel.querySelector('#ed-col').value, fontSize: 28, fontWeight: 'bold' })); });
            panel.querySelector('#ed-rect').addEventListener('click', () => { fc.isDrawingMode = false; fc.add(new window.fabric.Rect({ left: 60, top: 60, width: 120, height: 80, fill: 'transparent', stroke: panel.querySelector('#ed-col').value, strokeWidth: 4 })); });
            panel.querySelector('#ed-circ').addEventListener('click', () => { fc.isDrawingMode = false; fc.add(new window.fabric.Circle({ left: 80, top: 80, radius: 50, fill: 'transparent', stroke: panel.querySelector('#ed-col').value, strokeWidth: 4 })); });
            panel.querySelector('#ed-draw').addEventListener('click', (e) => { fc.isDrawingMode = !fc.isDrawingMode; fc.freeDrawingBrush.color = panel.querySelector('#ed-col').value; fc.freeDrawingBrush.width = 4; e.target.classList.toggle('btn-primary', fc.isDrawingMode); });
            panel.querySelector('#ed-del').addEventListener('click', () => { const a = fc.getActiveObject(); if (a) fc.remove(a); });
            panel.querySelector('#ed-exp').addEventListener('click', async () => {
                const res = await fetch(fc.toDataURL({ format: 'png', multiplier: 1 / scale }));
                const blob = await res.blob();
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Edited image exported!', blob, filename: baseName(srcFile.name) + '-edited.png', origSize: srcFile.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, stage, resultEl);
    }

    // -------- 5. BACKGROUND REMOVER (SMART CHROMA/EDGE FLOOD-FILL + BRUSH) --------
    async function mountBgRemover(root, cfg) {
        let srcFile = null, origData = null, canvas = null, ctx = null;
        const panel = document.createElement('div'), stage = document.createElement('div'), resultEl = document.createElement('div');
        stage.className = 'preview-stage'; stage.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0];
            const img = await loadImage(await readAsDataURL(srcFile));
            canvas = document.createElement('canvas'); canvas.width = img.naturalWidth; canvas.height = img.naturalHeight;
            ctx = canvas.getContext('2d'); ctx.drawImage(img, 0, 0);
            origData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            stage.innerHTML = ''; stage.style.backgroundImage = 'linear-gradient(45deg,#e2e8f0 25%,transparent 25%),linear-gradient(-45deg,#e2e8f0 25%,transparent 25%),linear-gradient(45deg,transparent 75%,#e2e8f0 75%),linear-gradient(-45deg,transparent 75%,#e2e8f0 75%)';
            stage.style.backgroundSize = '16px 16px'; stage.style.backgroundPosition = '0 0,0 8px,8px -8px,-8px 0';
            stage.appendChild(canvas); stage.style.display = 'block';
            panel.innerHTML = `
                <div class="alert alert-info"><span>Runs 100% locally using smart corner/color flood-fill &amp; chroma removal. Click anywhere on the background to pick the exact color to remove.</span></div>
                <div class="tool-settings-panel">
                    <div class="settings-grid">
                        <div class="form-group"><label for="bg-col">Target Color</label><input id="bg-col" type="color" class="form-control" value="#ffffff" style="height:40px;padding:3px;"></div>
                        <div class="form-group"><label for="bg-tol">Tolerance: <span id="bg-tolv">40</span></label><input id="bg-tol" type="range" min="5" max="150" value="40"></div>
                        <div class="form-group"><label for="bg-mode">Mode</label><select id="bg-mode" class="form-control"><option value="all" selected>All Matching Pixels</option><option value="edge">Connected Edges Only (Flood Fill)</option></select></div>
                    </div>
                    <div class="tool-actions-bar">
                        <button type="button" class="btn btn-primary" id="bg-run">Remove Background</button>
                        <button type="button" class="btn btn-outline" id="bg-reset">Reset</button>
                        <button type="button" class="btn btn-success" id="bg-dl">↓ Download Transparent PNG</button>
                    </div>
                </div>`;
            const apply = () => {
                const hex = panel.querySelector('#bg-col').value;
                const tr = parseInt(hex.slice(1, 3), 16), tg = parseInt(hex.slice(3, 5), 16), tb = parseInt(hex.slice(5, 7), 16);
                const tol = parseInt(panel.querySelector('#bg-tol').value, 10);
                const edgeOnly = panel.querySelector('#bg-mode').value === 'edge';
                const copy = new ImageData(new Uint8ClampedArray(origData.data), origData.width, origData.height);
                const d = copy.data, w = copy.width, h = copy.height;
                const match = (idx) => Math.hypot(d[idx] - tr, d[idx + 1] - tg, d[idx + 2] - tb) <= tol;
                if (!edgeOnly) {
                    for (let i = 0; i < d.length; i += 4) if (match(i)) d[i + 3] = 0;
                } else {
                    const vis = new Uint8Array(w * h), q = [];
                    const push = (x, y) => { const p = y * w + x; if (x >= 0 && y >= 0 && x < w && y < h && !vis[p] && match(p * 4)) { vis[p] = 1; q.push(p); } };
                    for (let x = 0; x < w; x++) { push(x, 0); push(x, h - 1); }
                    for (let y = 0; y < h; y++) { push(0, y); push(w - 1, y); }
                    while (q.length) {
                        const p = q.pop(), x = p % w, y = Math.floor(p / w);
                        d[p * 4 + 3] = 0;
                        push(x + 1, y); push(x - 1, y); push(x, y + 1); push(x, y - 1);
                    }
                }
                ctx.putImageData(copy, 0, 0);
            };
            canvas.style.cursor = 'crosshair';
            canvas.addEventListener('click', (e) => {
                const r = canvas.getBoundingClientRect();
                const x = Math.floor((e.clientX - r.left) * (canvas.width / r.width));
                const y = Math.floor((e.clientY - r.top) * (canvas.height / r.height));
                const i = (y * canvas.width + x) * 4;
                const hex = '#' + [origData.data[i], origData.data[i + 1], origData.data[i + 2]].map(v => v.toString(16).padStart(2, '0')).join('');
                panel.querySelector('#bg-col').value = hex;
                apply();
            });
            panel.querySelector('#bg-tol').addEventListener('input', e => { panel.querySelector('#bg-tolv').textContent = e.target.value; apply(); });
            panel.querySelector('#bg-run').addEventListener('click', apply);
            panel.querySelector('#bg-reset').addEventListener('click', () => ctx.putImageData(origData, 0, 0));
            panel.querySelector('#bg-dl').addEventListener('click', async () => {
                const blob = await canvasToBlob(canvas, 'image/png');
                trackProcess(cfg.slug);
                downloadBlob(blob, baseName(srcFile.name) + '-no-bg.png');
            });
            apply();
        });
        root.innerHTML = ''; root.append(dzWrap, panel, stage, resultEl);
    }

    // -------- 6. IMAGE WATERMARK / COLOR PICKER / METADATA / EXIF / DPI / RES / SIZE --------
    async function mountImageWatermark(root, cfg) {
        let srcFile = null, srcImg = null, wmImg = null;
        const panel = document.createElement('div'), preview = document.createElement('div'), resultEl = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            srcFile = files[0]; srcImg = await loadImage(await readAsDataURL(srcFile));
            preview.style.display = 'block';
            panel.innerHTML = `
                <div class="tool-settings-panel"><div class="settings-grid">
                    <div class="form-group"><label>Text Watermark</label><input id="iw-txt" class="form-control" value="© FilePro Tools"></div>
                    <div class="form-group"><label>Or Logo Image</label><input id="iw-logo" type="file" class="form-control" accept="image/png,image/jpeg,image/webp"></div>
                    <div class="form-group"><label>Opacity (%)</label><input id="iw-op" type="range" min="10" max="100" value="45"></div>
                    <div class="form-group"><label>Color</label><input id="iw-col" type="color" class="form-control" value="#ffffff" style="height:40px;padding:3px;"></div>
                    <div class="form-group"><label>Position</label><select id="iw-pos" class="form-control"><option value="br">Bottom Right</option><option value="center">Center</option><option value="tile">Tiled Pattern</option></select></div>
                </div><div class="tool-actions-bar"><button type="button" class="btn btn-primary" id="iw-dl">Apply &amp; Download</button></div></div>`;
            const c = document.createElement('canvas'); preview.innerHTML = ''; preview.appendChild(c);
            const draw = () => {
                c.width = srcImg.naturalWidth; c.height = srcImg.naturalHeight;
                const ctx = c.getContext('2d'); ctx.drawImage(srcImg, 0, 0);
                ctx.save(); ctx.globalAlpha = parseInt(panel.querySelector('#iw-op').value, 10) / 100;
                const pos = panel.querySelector('#iw-pos').value;
                if (wmImg) {
                    const w = c.width * 0.22, h = (wmImg.naturalHeight / wmImg.naturalWidth) * w;
                    ctx.drawImage(wmImg, pos === 'center' ? (c.width - w) / 2 : c.width - w - 24, pos === 'center' ? (c.height - h) / 2 : c.height - h - 24, w, h);
                } else {
                    const txt = panel.querySelector('#iw-txt').value;
                    const sz = Math.max(18, Math.round(c.width / 22));
                    ctx.font = `bold ${sz}px Inter, sans-serif`; ctx.fillStyle = panel.querySelector('#iw-col').value;
                    if (pos === 'tile') {
                        ctx.rotate(-0.45);
                        for (let y = -c.height; y < c.height * 2; y += sz * 4) for (let x = -c.width; x < c.width * 2; x += sz * 11) ctx.fillText(txt, x, y);
                    } else if (pos === 'center') { ctx.textAlign = 'center'; ctx.fillText(txt, c.width / 2, c.height / 2); }
                    else { ctx.textAlign = 'right'; ctx.fillText(txt, c.width - 24, c.height - 24); }
                }
                ctx.restore();
            };
            panel.querySelector('#iw-logo').addEventListener('change', async (e) => { wmImg = e.target.files[0] ? await loadImage(await readAsDataURL(e.target.files[0])) : null; draw(); });
            panel.querySelectorAll('input,select').forEach(el => el.addEventListener('input', draw));
            draw();
            panel.querySelector('#iw-dl').addEventListener('click', async () => {
                trackProcess(cfg.slug);
                renderResultCard(resultEl, { title: 'Watermarked image ready!', blob: await canvasToBlob(c, 'image/png'), filename: baseName(srcFile.name) + '-watermarked.png', origSize: srcFile.size });
            });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview, resultEl);
    }

    async function mountColorPicker(root, cfg) {
        const panel = document.createElement('div'), preview = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            const img = await loadImage(await readAsDataURL(files[0]));
            const c = imageToCanvas(img); c.style.cursor = 'crosshair';
            preview.innerHTML = ''; preview.appendChild(c); preview.style.display = 'block';
            const ctx = c.getContext('2d');
            // Sample palette
            const bins = {};
            const d = ctx.getImageData(0, 0, c.width, c.height).data;
            const step = Math.max(4, Math.floor((d.length / 4) / 2500)) * 4;
            for (let i = 0; i < d.length; i += step) {
                const hex = '#' + [d[i], d[i + 1], d[i + 2]].map(v => Math.min(240, Math.round(v / 16) * 16).toString(16).padStart(2, '0')).join('');
                bins[hex] = (bins[hex] || 0) + 1;
            }
            const top = Object.entries(bins).sort((a, b) => b[1] - a[1]).slice(0, 8).map(x => x[0]);
            panel.innerHTML = `<div class="tool-settings-panel"><div id="cp-picked" style="font-weight:700;">Click any pixel on the image below to pick its color.</div><h4 style="margin:12px 0 6px;">Dominant Palette (click to copy)</h4><div class="color-swatch-grid">${top.map(h => `<div class="color-swatch" data-hex="${h}"><span class="swatch-dot" style="background:${h}"></span>${h.toUpperCase()}</div>`).join('')}</div></div>`;
            panel.querySelectorAll('[data-hex]').forEach(sw => sw.addEventListener('click', () => copyText(sw.dataset.hex.toUpperCase(), 'Copied ' + sw.dataset.hex.toUpperCase())));
            c.addEventListener('click', (e) => {
                const r = c.getBoundingClientRect();
                const cx = Math.max(0, Math.min(c.width - 1, Math.floor((e.clientX - r.left) * c.width / r.width)));
                const cy = Math.max(0, Math.min(c.height - 1, Math.floor((e.clientY - r.top) * c.height / r.height)));
                const p = ctx.getImageData(cx, cy, 1, 1).data;
                const hex = '#' + [p[0], p[1], p[2]].map(v => v.toString(16).padStart(2, '0')).join('').toUpperCase();
                panel.querySelector('#cp-picked').innerHTML = `<span class="swatch-dot" style="display:inline-block;vertical-align:middle;background:${hex};margin-right:8px;"></span>${hex} · rgb(${p[0]}, ${p[1]}, ${p[2]})`;
                copyText(hex, 'Copied ' + hex);
            });
            trackProcess(cfg.slug);
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview);
    }

    async function mountBase64(root, cfg, decode = false) {
        if (!decode) {
            const out = document.createElement('div');
            const dzWrap = createDropzone(cfg, async (files) => {
                const dataUrl = await readAsDataURL(files[0]);
                trackProcess(cfg.slug);
                out.innerHTML = `<div class="tool-settings-panel">
                    <label><strong>Data URI</strong></label><textarea class="code-output" rows="6" readonly>${esc(dataUrl)}</textarea>
                    <div class="tool-actions-bar"><button class="btn btn-primary" id="b64-cp">Copy Data URI</button><button class="btn btn-outline" id="b64-img">Copy &lt;img&gt; Tag</button></div>
                </div>`;
                out.querySelector('#b64-cp').addEventListener('click', () => copyText(dataUrl, 'Copied Data URI'));
                out.querySelector('#b64-img').addEventListener('click', () => copyText(`<img src="${dataUrl}" alt="image">`, 'Copied HTML tag'));
            });
            root.innerHTML = ''; root.append(dzWrap, out);
        } else {
            root.innerHTML = `<div class="form-group"><label>Paste Base64 String or Data URI</label><textarea id="b64-in" class="code-output" rows="7" placeholder="data:image/png;base64,..."></textarea></div>
                <div class="tool-actions-bar"><button class="btn btn-primary btn-lg" id="b64-go">Decode Image</button></div><div id="b64-out"></div>`;
            root.querySelector('#b64-go').addEventListener('click', async () => {
                let raw = root.querySelector('#b64-in').value.replace(/\s+/g, '');
                if (!raw) return;
                if (!raw.startsWith('data:')) raw = 'data:image/png;base64,' + raw;
                try {
                    const img = await loadImage(raw);
                    const blob = await canvasToBlob(imageToCanvas(img), 'image/png');
                    trackProcess(cfg.slug);
                    renderResultCard(root.querySelector('#b64-out'), { title: `Decoded ${img.naturalWidth} × ${img.naturalHeight}px`, blob, filename: 'decoded.png', previewHtml: `<img src="${esc(raw)}" alt="Decoded">` });
                } catch (err) { root.querySelector('#b64-out').innerHTML = alertHtml('error', 'Invalid Base64 image data.'); }
            });
        }
    }

    async function mountMetadataOrExif(root, cfg, stripMode = false) {
        const out = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            const f = files[0]; const ab = await readAsArrayBuffer(f);
            const img = await loadImage(await readAsDataURL(f));
            const exif = f.type === 'image/jpeg' ? parseJpegExif(ab) : {};
            const rows = Object.entries(exif).map(([k, v]) => `<tr><td><strong>${esc(k)}</strong></td><td>${esc(v)}</td></tr>`).join('');
            trackProcess(cfg.slug);
            out.innerHTML = `<div class="tool-settings-panel">
                <div class="result-stats">
                    <div class="stat-pill"><small>Dimensions</small><strong>${img.naturalWidth} × ${img.naturalHeight}</strong></div>
                    <div class="stat-pill"><small>File Size</small><strong>${formatBytes(f.size)}</strong></div>
                    <div class="stat-pill"><small>Format</small><strong>${esc(f.type || 'Unknown')}</strong></div>
                    <div class="stat-pill"><small>Megapixels</small><strong>${((img.naturalWidth * img.naturalHeight) / 1e6).toFixed(2)} MP</strong></div>
                </div>
                ${rows ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>EXIF Field</th><th>Value</th></tr></thead><tbody>${rows}</tbody></table></div>` : alertHtml('info', 'No EXIF camera metadata tags detected in this file.')}
                <div class="tool-actions-bar"><button type="button" class="btn btn-success" id="ex-clean">↓ Download Clean Copy (EXIF Stripped)</button></div>
            </div>`;
            out.querySelector('#ex-clean').addEventListener('click', async () => {
                const mime = f.type === 'image/webp' ? 'image/webp' : (f.type === 'image/png' ? 'image/png' : 'image/jpeg');
                const blob = await canvasToBlob(imageToCanvas(img), mime, 0.94);
                downloadBlob(blob, baseName(f.name) + '-clean.' + (mime === 'image/png' ? 'png' : (mime === 'image/webp' ? 'webp' : 'jpg')));
            });
            if (stripMode) out.querySelector('#ex-clean').textContent = '↓ Save Image Without EXIF / GPS';
        });
        root.innerHTML = ''; root.append(dzWrap, out);
    }

    async function mountDpiOrStats(root, cfg, kind) {
        const out = document.createElement('div');
        const dzWrap = createDropzone(cfg, async (files) => {
            if (kind === 'size') {
                let rows = '';
                for (const f of files) {
                    const img = await loadImage(await readAsDataURL(f));
                    const mp = ((img.naturalWidth * img.naturalHeight) / 1e6).toFixed(2);
                    rows += `<tr><td>${esc(f.name)}</td><td>${img.naturalWidth} × ${img.naturalHeight}</td><td>${mp} MP</td><td><strong>${formatBytes(f.size)}</strong></td><td>${esc(f.type)}</td></tr>`;
                }
                out.innerHTML = `<div class="tool-settings-panel"><div class="table-wrap"><table class="data-table"><thead><tr><th>File</th><th>Dimensions</th><th>MP</th><th>Size</th><th>Format</th></tr></thead><tbody>${rows}</tbody></table></div></div>`;
                trackProcess(cfg.slug);
                return;
            }
            const f = files[0], ab = await readAsArrayBuffer(f), img = await loadImage(await readAsDataURL(f));
            const pngDpi = f.type === 'image/png' ? readPngDpi(ab) : null;
            const exif = f.type === 'image/jpeg' ? parseJpegExif(ab) : {};
            const dpiVal = pngDpi ? `${pngDpi.x} × ${pngDpi.y} DPI` : (exif['X Resolution'] ? `${exif['X Resolution']} DPI` : '72 DPI (standard default)');
            const gcd = (a, b) => b ? gcd(b, a % b) : a;
            const g = gcd(img.naturalWidth, img.naturalHeight);
            out.innerHTML = `<div class="tool-settings-panel">
                <div class="result-stats">
                    <div class="stat-pill"><small>Resolution</small><strong>${img.naturalWidth} × ${img.naturalHeight}</strong></div>
                    <div class="stat-pill"><small>Megapixels</small><strong>${((img.naturalWidth * img.naturalHeight) / 1e6).toFixed(2)} MP</strong></div>
                    <div class="stat-pill"><small>Aspect Ratio</small><strong>${img.naturalWidth / g}:${img.naturalHeight / g}</strong></div>
                    <div class="stat-pill"><small>Detected DPI</small><strong>${dpiVal}</strong></div>
                </div>
                <p style="font-size:0.9rem;color:var(--text-muted);">Print size at 300 DPI: <strong>${(img.naturalWidth / 300).toFixed(2)}" × ${(img.naturalHeight / 300).toFixed(2)}"</strong> · At 150 DPI: <strong>${(img.naturalWidth / 150).toFixed(2)}" × ${(img.naturalHeight / 150).toFixed(2)}"</strong></p>
                ${kind === 'dpi' ? `<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px;">
                    <label for="new-dpi"><strong>Update JPG DPI:</strong></label>
                    <select id="new-dpi" class="form-control" style="max-width:160px;"><option value="72">72 DPI</option><option value="150">150 DPI</option><option value="300" selected>300 DPI</option></select>
                    <button type="button" class="btn btn-primary" id="dpi-save">Download with New DPI</button>
                </div>` : ''}
            </div>`;
            out.querySelector('#dpi-save')?.addEventListener('click', async () => {
                const jb = await canvasToBlob(imageToCanvas(img, img.naturalWidth, img.naturalHeight, '#fff'), 'image/jpeg', 0.95);
                const dpi = parseInt(out.querySelector('#new-dpi').value, 10);
                downloadBlob(setJpegDpi(await jb.arrayBuffer(), dpi), `${baseName(f.name)}-${dpi}dpi.jpg`);
            });
            trackProcess(cfg.slug);
        });
        root.innerHTML = ''; root.append(dzWrap, out);
    }

    // -------- 7. FAVICON / QR / BARCODE / SOCIAL / PASSPORT / THUMBNAIL / COLLAGE --------
    async function mountFavicon(root, cfg) {
        const out = document.createElement('div'), prog = createProgress();
        const dzWrap = createDropzone(cfg, async (files) => {
            prog.show('Generating favicon package...', 25);
            await window.LibLoader.load('jszip');
            const img = await loadImage(await readAsDataURL(files[0]));
            const sizes = [16, 32, 48, 64, 180, 192, 512];
            const zip = new window.JSZip();
            const icoSources = [];
            for (const sz of sizes) {
                const c = document.createElement('canvas'); c.width = sz; c.height = sz;
                c.getContext('2d').drawImage(img, 0, 0, sz, sz);
                const b = await canvasToBlob(c, 'image/png');
                zip.file(sz === 180 ? 'apple-touch-icon.png' : `favicon-${sz}x${sz}.png`, b);
                if ([16, 32, 48].includes(sz)) icoSources.push({ size: sz, blob: b });
            }
            zip.file('favicon.ico', await buildIcoBlob(icoSources));
            zip.file('site.webmanifest', JSON.stringify({ name: 'My Website', icons: [{ src: '/favicon-192x192.png', sizes: '192x192', type: 'image/png' }, { src: '/favicon-512x512.png', sizes: '512x512', type: 'image/png' }] }, null, 2));
            zip.file('HEAD-TAGS.html', `<link rel="icon" href="/favicon.ico" sizes="any">\n<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">\n<link rel="apple-touch-icon" href="/apple-touch-icon.png">\n<link rel="manifest" href="/site.webmanifest">`);
            prog.hide(); trackProcess(cfg.slug);
            renderResultCard(out, { title: 'Complete Favicon Kit Ready (ICO + PNGs + Manifest)!', blob: await zip.generateAsync({ type: 'blob' }), filename: 'favicon-kit.zip' });
        });
        root.innerHTML = ''; root.append(dzWrap, prog.el, out);
    }

    async function mountQrCode(root, cfg) {
        await window.LibLoader.load('qrcode');
        root.innerHTML = `
            <div class="settings-grid">
                <div class="form-group" style="grid-column:1/-1;"><label for="qr-text">URL, Text, Wi-Fi, Email, or Phone</label><input id="qr-text" class="form-control" value="https://example.com" placeholder="Enter URL or text"></div>
                <div class="form-group"><label for="qr-fg">Foreground Color</label><input id="qr-fg" type="color" class="form-control" value="#172033" style="height:40px;padding:3px;"></div>
                <div class="form-group"><label for="qr-bg">Background Color</label><input id="qr-bg" type="color" class="form-control" value="#ffffff" style="height:40px;padding:3px;"></div>
                <div class="form-group"><label for="qr-sz">Size (px)</label><input id="qr-sz" type="number" class="form-control" value="512" min="128" max="2048"></div>
            </div>
            <div id="qr-err"></div>
            <div class="preview-stage"><canvas id="qr-cvs" width="300" height="300"></canvas></div>
            <div class="tool-actions-bar"><button class="btn btn-primary" id="qr-png">↓ Download PNG</button><button class="btn btn-outline" id="qr-svg">↓ Download SVG</button></div>`;
        const render = () => {
            const errEl = root.querySelector('#qr-err'); errEl.innerHTML = '';
            const val = root.querySelector('#qr-text').value || ' ';
            const fg = root.querySelector('#qr-fg').value, bg = root.querySelector('#qr-bg').value;
            try {
                const qr = window.qrcode(0, 'M'); qr.addData(val); qr.make();
                const n = qr.getModuleCount(), sz = Math.min(2048, Math.max(128, parseInt(root.querySelector('#qr-sz').value, 10) || 512));
                const cell = sz / (n + 4), cvs = root.querySelector('#qr-cvs');
                cvs.width = cvs.height = sz;
                const ctx = cvs.getContext('2d'); ctx.fillStyle = bg; ctx.fillRect(0, 0, sz, sz);
                ctx.fillStyle = fg;
                for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (qr.isDark(r, c)) ctx.fillRect(Math.floor((c + 2) * cell), Math.floor((r + 2) * cell), Math.ceil(cell), Math.ceil(cell));
                return { qr, fg, bg, n };
            } catch (err) {
                errEl.innerHTML = alertHtml('warning', 'Text is too long to encode into a standard QR code.');
                return null;
            }
        };
        const buildColoredSvg = ({ qr, fg, bg, n }) => {
            const cell = 8, margin = 2, dim = (n + margin * 2) * cell;
            let rects = `<rect width="${dim}" height="${dim}" fill="${esc(bg)}"/>`;
            for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) {
                if (qr.isDark(r, c)) rects += `<rect x="${(c + margin) * cell}" y="${(r + margin) * cell}" width="${cell}" height="${cell}" fill="${esc(fg)}"/>`;
            }
            return `<svg xmlns="http://www.w3.org/2000/svg" width="${dim}" height="${dim}" viewBox="0 0 ${dim} ${dim}">${rects}</svg>`;
        };
        root.querySelectorAll('input').forEach(i => i.addEventListener('input', render));
        render();
        root.querySelector('#qr-png').addEventListener('click', async () => { if (!render()) return; trackProcess(cfg.slug); downloadBlob(await canvasToBlob(root.querySelector('#qr-cvs'), 'image/png'), 'qrcode.png'); });
        root.querySelector('#qr-svg').addEventListener('click', () => { const res = render(); if (!res) return; trackProcess(cfg.slug); downloadBlob(new Blob([buildColoredSvg(res)], { type: 'image/svg+xml' }), 'qrcode.svg'); });
    }

    async function mountBarcode(root, cfg) {
        await window.LibLoader.load('jsbarcode');
        root.innerHTML = `
            <div class="settings-grid">
                <div class="form-group"><label for="bc-val">Barcode Value</label><input id="bc-val" class="form-control" value="FILEPRO-2026"></div>
                <div class="form-group"><label for="bc-fmt">Format</label><select id="bc-fmt" class="form-control"><option value="CODE128" selected>CODE128</option><option value="EAN13">EAN13 (12-13 digits)</option><option value="UPC">UPC (11-12 digits)</option><option value="CODE39">CODE39</option><option value="ITF14">ITF14 (14 digits)</option></select></div>
                <div class="form-group"><label for="bc-fg">Line Color</label><input id="bc-fg" type="color" class="form-control" value="#172033" style="height:40px;padding:3px;"></div>
            </div>
            <div id="bc-err"></div>
            <div class="preview-stage"><svg id="bc-svg"></svg></div>
            <div class="tool-actions-bar"><button class="btn btn-primary" id="bc-png">↓ Download PNG</button><button class="btn btn-outline" id="bc-dlsvg">↓ Download SVG</button></div>`;
        let lastOk = false;
        const render = () => {
            root.querySelector('#bc-err').innerHTML = '';
            lastOk = false;
            try {
                window.JsBarcode('#bc-svg', root.querySelector('#bc-val').value || '123456', { format: root.querySelector('#bc-fmt').value, lineColor: root.querySelector('#bc-fg').value, background: '#ffffff', displayValue: true });
                lastOk = true;
            } catch (e) { root.querySelector('#bc-err').innerHTML = alertHtml('warning', 'Input does not match selected barcode format requirements.'); }
        };
        root.querySelectorAll('input,select').forEach(el => el.addEventListener('input', render));
        render();
        root.querySelector('#bc-dlsvg').addEventListener('click', () => { if (!lastOk) return; trackProcess(cfg.slug); downloadBlob(new Blob([root.querySelector('#bc-svg').outerHTML], { type: 'image/svg+xml' }), 'barcode.svg'); });
        root.querySelector('#bc-png').addEventListener('click', async () => {
            if (!lastOk) return;
            const svgStr = new XMLSerializer().serializeToString(root.querySelector('#bc-svg'));
            const img = await loadImage('data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgStr))));
            downloadBlob(await canvasToBlob(imageToCanvas(img, Math.max(1, img.width * 2), Math.max(1, img.height * 2), '#fff'), 'image/png'), 'barcode.png');
            trackProcess(cfg.slug);
        });
    }

    async function mountPresetResizer(root, cfg, presets) {
        const panel = document.createElement('div'), preview = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            const img = await loadImage(await readAsDataURL(files[0]));
            preview.style.display = 'block';
            panel.innerHTML = `<div class="tool-settings-panel"><div class="settings-grid">
                <div class="form-group"><label>Preset Size</label><select id="pr-sz" class="form-control">${presets.map(([l, w, h]) => `<option value="${w}x${h}">${l} (${w}×${h}px)</option>`).join('')}</select></div>
                <div class="form-group"><label>Background Fill</label><input id="pr-bg" type="color" class="form-control" value="#ffffff" style="height:40px;padding:3px;"></div>
                <div class="form-group"><label>Fit Mode</label><select id="pr-fit" class="form-control"><option value="cover" selected>Crop to Fill</option><option value="contain">Fit with Background</option></select></div>
            </div><div class="tool-actions-bar"><button class="btn btn-primary" id="pr-dl">↓ Download Resized JPG</button></div></div>`;
            const c = document.createElement('canvas'); preview.innerHTML = ''; preview.appendChild(c);
            const draw = () => {
                const [tw, th] = panel.querySelector('#pr-sz').value.split('x').map(Number);
                c.width = tw; c.height = th;
                const ctx = c.getContext('2d'); ctx.fillStyle = panel.querySelector('#pr-bg').value; ctx.fillRect(0, 0, tw, th);
                const r = panel.querySelector('#pr-fit').value === 'cover' ? Math.max(tw / img.naturalWidth, th / img.naturalHeight) : Math.min(tw / img.naturalWidth, th / img.naturalHeight);
                const dw = img.naturalWidth * r, dh = img.naturalHeight * r;
                ctx.drawImage(img, (tw - dw) / 2, (th - dh) / 2, dw, dh);
            };
            panel.querySelectorAll('select,input').forEach(el => el.addEventListener('input', draw));
            draw();
            panel.querySelector('#pr-dl').addEventListener('click', async () => { trackProcess(cfg.slug); downloadBlob(await canvasToBlob(c, 'image/jpeg', 0.94), `${baseName(files[0].name)}-${c.width}x${c.height}.jpg`); });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview);
    }

    async function mountThumbnail(root, cfg) {
        let bgImg = null;
        root.innerHTML = `
            <div class="settings-grid">
                <div class="form-group"><label>Headline Text</label><input id="th-h" class="form-control" value="5 Smart PDF Tips"></div>
                <div class="form-group"><label>Subtitle</label><input id="th-s" class="form-control" value="Fast, Free & Private Workflow"></div>
                <div class="form-group"><label>Background Image (optional)</label><input id="th-bg" type="file" class="form-control" accept="image/*"></div>
                <div class="form-group"><label>Primary Color</label><input id="th-c1" type="color" class="form-control" value="#2563EB" style="height:40px;padding:3px;"></div>
            </div>
            <div id="th-err"></div>
            <div class="preview-stage"><canvas id="th-cvs" width="1280" height="720" style="max-width:100%;height:auto;"></canvas></div>
            <div class="tool-actions-bar"><button class="btn btn-primary" id="th-dl">↓ Download Thumbnail (1280×720)</button></div>`;
        const c = root.querySelector('#th-cvs');
        const draw = () => {
            const ctx = c.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 1280, 720);
            grad.addColorStop(0, root.querySelector('#th-c1').value); grad.addColorStop(1, '#7C3AED');
            ctx.fillStyle = grad; ctx.fillRect(0, 0, 1280, 720);
            if (bgImg) { ctx.save(); ctx.globalAlpha = 0.4; ctx.drawImage(bgImg, 0, 0, 1280, 720); ctx.restore(); }
            ctx.fillStyle = '#fff'; ctx.textAlign = 'center';
            ctx.font = 'bold 84px Plus Jakarta Sans, sans-serif'; ctx.fillText(root.querySelector('#th-h').value, 640, 340, 1140);
            ctx.font = '500 38px Inter, sans-serif'; ctx.fillStyle = 'rgba(255,255,255,0.88)'; ctx.fillText(root.querySelector('#th-s').value, 640, 420, 1000);
        };
        root.querySelector('#th-bg').addEventListener('change', async (e) => {
            root.querySelector('#th-err').innerHTML = '';
            try {
                bgImg = e.target.files[0] ? await loadImage(await readAsDataURL(e.target.files[0])) : null;
            } catch (_) {
                bgImg = null;
                root.querySelector('#th-err').innerHTML = alertHtml('error', 'Could not decode selected background image.');
            }
            draw();
        });
        root.querySelectorAll('input').forEach(i => i.addEventListener('input', draw));
        draw();
        root.querySelector('#th-dl').addEventListener('click', async () => { trackProcess(cfg.slug); downloadBlob(await canvasToBlob(c, 'image/jpeg', 0.94), 'thumbnail-1280x720.jpg'); });
    }

    async function mountCollage(root, cfg) {
        let imgs = [];
        const panel = document.createElement('div'), preview = document.createElement('div');
        preview.className = 'preview-stage'; preview.style.display = 'none';
        const dzWrap = createDropzone(cfg, async (files) => {
            imgs = await Promise.all(files.slice(0, 9).map(async f => loadImage(await readAsDataURL(f))));
            preview.style.display = 'block';
            panel.innerHTML = `<div class="tool-settings-panel"><div class="settings-grid">
                <div class="form-group"><label>Columns</label><select id="cl-cols" class="form-control"><option value="2" selected>2 Columns</option><option value="3">3 Columns</option><option value="1">1 Column (Strip)</option></select></div>
                <div class="form-group"><label>Spacing (px)</label><input id="cl-gap" type="number" class="form-control" value="16" min="0" max="80"></div>
                <div class="form-group"><label>Background</label><input id="cl-bg" type="color" class="form-control" value="#ffffff" style="height:40px;padding:3px;"></div>
            </div><div class="tool-actions-bar"><button class="btn btn-primary" id="cl-dl">↓ Download Collage PNG</button></div></div>`;
            const c = document.createElement('canvas'); preview.innerHTML = ''; preview.appendChild(c);
            const draw = () => {
                const cols = parseInt(panel.querySelector('#cl-cols').value, 10);
                const gapRaw = parseInt(panel.querySelector('#cl-gap').value, 10);
                const gap = Number.isNaN(gapRaw) ? 0 : Math.max(0, Math.min(80, gapRaw));
                const rows = Math.ceil(imgs.length / cols), cell = 420;
                c.width = cols * cell + (cols + 1) * gap; c.height = rows * cell + (rows + 1) * gap;
                const ctx = c.getContext('2d'); ctx.fillStyle = panel.querySelector('#cl-bg').value; ctx.fillRect(0, 0, c.width, c.height);
                imgs.forEach((im, idx) => {
                    const col = idx % cols, row = Math.floor(idx / cols);
                    const x = gap + col * (cell + gap), y = gap + row * (cell + gap);
                    const r = Math.max(cell / im.naturalWidth, cell / im.naturalHeight);
                    const dw = im.naturalWidth * r, dh = im.naturalHeight * r;
                    ctx.save(); ctx.beginPath(); ctx.rect(x, y, cell, cell); ctx.clip();
                    ctx.drawImage(im, x + (cell - dw) / 2, y + (cell - dh) / 2, dw, dh); ctx.restore();
                });
            };
            panel.querySelectorAll('select,input').forEach(el => el.addEventListener('input', draw));
            draw();
            panel.querySelector('#cl-dl').addEventListener('click', async () => { trackProcess(cfg.slug); downloadBlob(await canvasToBlob(c, 'image/png'), 'collage.png'); });
        });
        root.innerHTML = ''; root.append(dzWrap, panel, preview);
    }

    const SOCIAL_PRESETS = [
        ['Instagram Post (Square)', 1080, 1080], ['Instagram Story / Reel', 1080, 1920],
        ['YouTube Thumbnail', 1280, 720], ['X / Twitter Header', 1500, 500],
        ['Facebook Cover', 1200, 630], ['LinkedIn Banner', 1584, 396],
        ['Pinterest Pin', 1000, 1500], ['TikTok Video Cover', 1080, 1920],
    ];
    const PASSPORT_PRESETS = [
        ['US Passport (2×2 in @ 300 DPI)', 600, 600],
        ['India Passport (35×45 mm @ 300 DPI)', 413, 531],
        ['UK / EU / Schengen (35×45 mm @ 300 DPI)', 413, 531],
        ['Canada Visa (50×70 mm @ 300 DPI)', 591, 827],
        ['Australia Passport (35×45 mm @ 300 DPI)', 413, 531],
    ];

    const HANDLERS = {
        'image-convert-png': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'png', mode: 'convert' }),
        'image-convert-jpg': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'jpg', mode: 'convert' }),
        'image-convert-webp': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'webp', mode: 'convert' }),
        'image-convert-bmp': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'bmp', mode: 'convert' }),
        'heic-convert-jpg': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'jpg', mode: 'convert', isHeic: true }),
        'heic-convert-png': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'png', mode: 'convert', isHeic: true }),
        'svg-convert-png': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'png', mode: 'convert', isSvg: true }),
        'svg-convert-jpg': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'jpg', mode: 'convert', isSvg: true }),
        'image-compress-jpg': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'jpg', mode: 'compress' }),
        'image-compress-png': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'png', mode: 'compress' }),
        'image-compress-webp': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'webp', mode: 'compress' }),
        'image-compress-gif': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'png', mode: 'compress' }),
        'image-compress-bulk': (r, c) => mountConvertOrCompress(r, c, { targetExt: 'auto', mode: 'compress' }),
        'image-resize': (r, c) => mountSimpleImageTransform(r, c, 'resize'),
        'image-crop': mountCropper,
        'image-rotate': (r, c) => mountSimpleImageTransform(r, c, 'rotate'),
        'image-flip': (r, c) => mountSimpleImageTransform(r, c, 'flip'),
        'image-editor': mountImageEditor,
        'image-bg-remover': mountBgRemover,
        'image-watermark': mountImageWatermark,
        'image-border': (r, c) => mountSimpleImageTransform(r, c, 'border'),
        'image-rounded': (r, c) => mountSimpleImageTransform(r, c, 'rounded'),
        'image-filter-grayscale': (r, c) => mountSimpleImageTransform(r, c, 'grayscale'),
        'image-filter-blur': (r, c) => mountSimpleImageTransform(r, c, 'blur'),
        'image-filter-sharpen': (r, c) => mountSimpleImageTransform(r, c, 'sharpen'),
        'image-filter-brightness': (r, c) => mountSimpleImageTransform(r, c, 'brightness'),
        'image-filter-contrast': (r, c) => mountSimpleImageTransform(r, c, 'contrast'),
        'image-filter-saturation': (r, c) => mountSimpleImageTransform(r, c, 'saturation'),
        'image-color-picker': mountColorPicker,
        'image-to-base64': (r, c) => mountBase64(r, c, false),
        'base64-to-image': (r, c) => mountBase64(r, c, true),
        'image-metadata-viewer': (r, c) => mountMetadataOrExif(r, c, false),
        'exif-remover': (r, c) => mountMetadataOrExif(r, c, true),
        'image-dpi-checker': (r, c) => mountDpiOrStats(r, c, 'dpi'),
        'image-resolution-checker': (r, c) => mountDpiOrStats(r, c, 'res'),
        'image-size-checker': (r, c) => mountDpiOrStats(r, c, 'size'),
        'favicon-generator': mountFavicon,
        'qr-code-generator': mountQrCode,
        'barcode-generator': mountBarcode,
        'social-resizer': (r, c) => mountPresetResizer(r, c, SOCIAL_PRESETS),
        'passport-resizer': (r, c) => mountPresetResizer(r, c, PASSPORT_PRESETS),
        'thumbnail-generator': mountThumbnail,
        'collage-maker': mountCollage,
    };

    return { HANDLERS };
})();
