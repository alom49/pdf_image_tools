/* FilePro Tools — Shared Tool Workspace Utilities */
window.ToolUI = (function () {
    'use strict';

    const sessionHistory = [];

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function formatBytes(bytes) {
        if (!bytes || bytes < 1024) return (bytes || 0) + ' B';
        const units = ['KB', 'MB', 'GB'];
        let val = bytes / 1024;
        for (let i = 0; i < units.length; i++) {
            if (val < 1024 || i === units.length - 1) return val.toFixed(2) + ' ' + units[i];
            val /= 1024;
        }
        return bytes + ' B';
    }

    function baseName(filename) {
        const idx = filename.lastIndexOf('.');
        return idx > 0 ? filename.slice(0, idx) : filename;
    }

    function extOf(filename) {
        const idx = filename.lastIndexOf('.');
        return idx > 0 ? filename.slice(idx + 1).toLowerCase() : '';
    }

    function validateFiles(fileList, cfg) {
        const arr = Array.from(fileList || []);
        if (!arr.length) return { ok: false, error: 'Please select at least one file.' };
        const maxFiles = cfg.multiple ? (cfg.maxFiles || 20) : 1;
        if (arr.length > maxFiles) {
            return { ok: false, error: `Maximum ${maxFiles} file(s) allowed for this tool.` };
        }
        const maxSingleBytes = (cfg.maxSingleMb || 50) * 1024 * 1024;
        const maxTotalBytes = (cfg.maxTotalMb || 200) * 1024 * 1024;
        let total = 0;
        const allowedExts = (cfg.accept || '')
            .split(',')
            .map(s => s.trim().toLowerCase())
            .filter(s => s.startsWith('.'))
            .map(s => s.slice(1));
        const allowAnyImage = (cfg.accept || '').includes('image/*');

        for (const f of arr) {
            if (f.size === 0) return { ok: false, error: `"${f.name}" is empty.` };
            if (f.size > maxSingleBytes) {
                return { ok: false, error: `"${f.name}" exceeds the ${cfg.maxSingleMb || 50} MB single-file limit.` };
            }
            const ext = extOf(f.name);
            const okMime = allowAnyImage && f.type.startsWith('image/');
            if (allowedExts.length && !okMime && !allowedExts.includes(ext)) {
                return { ok: false, error: `Unsupported file type ".${ext}" (${f.name}). Supported: ${cfg.supportedFormats}` };
            }
            total += f.size;
        }
        if (total > maxTotalBytes) {
            return { ok: false, error: `Combined size (${formatBytes(total)}) exceeds the ${cfg.maxTotalMb || 200} MB limit.` };
        }
        return { ok: true, files: arr };
    }

    function downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 15000);

        // Session history
        sessionHistory.unshift({ name: filename, size: formatBytes(blob.size), url: URL.createObjectURL(blob) });
        renderSessionHistory();
    }

    function renderSessionHistory() {
        const box = document.getElementById('session-history-box');
        const list = document.getElementById('session-history-list');
        if (!box || !list || !sessionHistory.length) return;
        box.style.display = 'block';
        list.innerHTML = sessionHistory.slice(0, 8).map(h =>
            `<a class="chip" href="${h.url}" download="${esc(h.name)}">↓ ${esc(h.name)} <small>(${esc(h.size)})</small></a>`
        ).join('');
    }

    function trackProcess(slug) {
        try {
            fetch('/api/track', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ slug }),
                keepalive: true,
            }).catch(() => {});
        } catch (_) {}
    }

    function alertHtml(type, msg) {
        return `<div class="alert alert-${esc(type)}" role="alert"><span>${esc(msg)}</span></div>`;
    }

    function createDropzone(cfg, onFiles) {
        const wrap = document.createElement('div');
        const multiAttr = cfg.multiple ? 'multiple' : '';
        wrap.innerHTML = `
            <div class="dropzone" tabindex="0" role="button" aria-label="Upload files for ${esc(cfg.name)}">
                <div class="dropzone-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
                </div>
                <h2>Drop your file${cfg.multiple ? 's' : ''} here</h2>
                <p>or click to browse from your device</p>
                <span class="btn btn-primary">Browse File${cfg.multiple ? 's' : ''}</span>
                <div class="dropzone-limits">
                    Supported: <strong>${esc(cfg.supportedFormats || 'All')}</strong> · Max ${cfg.maxSingleMb} MB/file${cfg.multiple ? ` · Up to ${cfg.maxFiles} files` : ''}
                </div>
                <input type="file" class="sr-only" accept="${esc(cfg.accept || '')}" ${multiAttr}>
            </div>
            <div class="dz-error" style="margin-top:12px;"></div>
        `;
        const dz = wrap.querySelector('.dropzone');
        const input = wrap.querySelector('input[type="file"]');
        const errEl = wrap.querySelector('.dz-error');

        const handle = (files) => {
            errEl.innerHTML = '';
            const res = validateFiles(files, cfg);
            if (!res.ok) {
                errEl.innerHTML = alertHtml('error', res.error);
                return;
            }
            onFiles(res.files);
        };

        dz.addEventListener('click', () => input.click());
        dz.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
        input.addEventListener('change', () => { handle(input.files); input.value = ''; });
        ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.remove('dragover'); }));
        dz.addEventListener('drop', (e) => handle(e.dataTransfer.files));

        return wrap;
    }

    function createProgress() {
        const el = document.createElement('div');
        el.className = 'progress-box';
        el.style.display = 'none';
        el.innerHTML = `<div style="display:flex;justify-content:space-between;font-size:0.88rem;font-weight:600;"><span class="p-label">Processing...</span><span class="p-pct">0%</span></div><div class="progress-track"><div class="progress-fill"></div></div>`;
        return {
            el,
            show(label = 'Processing...', pct = 0) {
                el.style.display = 'block';
                el.querySelector('.p-label').textContent = label;
                el.querySelector('.p-pct').textContent = Math.round(pct) + '%';
                el.querySelector('.progress-fill').style.width = Math.min(100, Math.max(0, pct)) + '%';
            },
            hide() { el.style.display = 'none'; },
        };
    }

    function readAsArrayBuffer(file) {
        return new Promise((res, rej) => {
            const r = new FileReader();
            r.onload = () => res(r.result);
            r.onerror = () => rej(new Error('Could not read file: ' + file.name));
            r.readAsArrayBuffer(file);
        });
    }

    function readAsDataURL(file) {
        return new Promise((res, rej) => {
            const r = new FileReader();
            r.onload = () => res(r.result);
            r.onerror = () => rej(new Error('Could not read file: ' + file.name));
            r.readAsDataURL(file);
        });
    }

    function loadImage(src) {
        return new Promise((res, rej) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => res(img);
            img.onerror = () => rej(new Error('Could not decode image file.'));
            img.src = src;
        });
    }

    function canvasToBlob(canvas, mime = 'image/png', quality = 0.9) {
        return new Promise((res, rej) => {
            canvas.toBlob((blob) => {
                if (!blob) return rej(new Error('Failed to encode output image.'));
                res(blob);
            }, mime, quality);
        });
    }

    function renderResultCard(container, { title = 'Ready to Download!', blob, filename, origSize, previewHtml = '', extraBtns = '' }) {
        const reduction = (origSize && blob && origSize > 0)
            ? Math.round((1 - blob.size / origSize) * 100)
            : null;
        const stats = [];
        if (origSize) stats.push(`<div class="stat-pill"><small>Original Size</small><strong>${formatBytes(origSize)}</strong></div>`);
        if (blob) stats.push(`<div class="stat-pill"><small>Output Size</small><strong>${formatBytes(blob.size)}</strong></div>`);
        if (reduction !== null) {
            const label = reduction > 0 ? `-${reduction}%` : (reduction === 0 ? '0%' : `+${Math.abs(reduction)}%`);
            const color = reduction > 0 ? 'var(--success)' : (reduction === 0 ? 'var(--text-subtle)' : 'var(--warning)');
            stats.push(`<div class="stat-pill"><small>Size Change</small><strong style="color:${color}">${label}</strong></div>`);
        }

        const isIncreased = reduction !== null && reduction < 0;
        const headingColor = isIncreased ? 'var(--warning)' : (reduction === 0 ? 'var(--text)' : 'var(--success)');
        const headingIcon = isIncreased ? '!' : (reduction === 0 ? 'ℹ' : '✓');
        container.innerHTML = `
            <div class="result-box" style="${isIncreased ? 'background:var(--warning-soft);border-color:rgba(217,119,6,0.3);' : (reduction === 0 ? 'background:var(--surface-muted);border-color:var(--border-strong);' : '')}">
                <h3 style="margin:0 0 6px;color:${headingColor};display:flex;align-items:center;gap:8px;">${headingIcon} ${esc(title)}</h3>
                ${stats.length ? `<div class="result-stats">${stats.join('')}</div>` : ''}
                ${previewHtml ? `<div class="preview-stage">${previewHtml}</div>` : ''}
                <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:16px;">
                    ${blob ? `<button type="button" class="btn btn-success btn-lg" id="fp-dl-btn">↓ Download ${esc(filename)}</button>` : ''}
                    ${extraBtns}
                    <button type="button" class="btn btn-outline" id="fp-reset-btn">↺ Start Over</button>
                </div>
            </div>
        `;
        if (blob) {
            container.querySelector('#fp-dl-btn')?.addEventListener('click', () => downloadBlob(blob, filename));
        }
        container.querySelector('#fp-reset-btn')?.addEventListener('click', () => location.reload());
    }

    function parsePageRanges(str, maxPage) {
        const set = new Set();
        const parts = String(str || '').split(',').map(s => s.trim()).filter(Boolean);
        for (const p of parts) {
            if (p.includes('-')) {
                const [aRaw, bRaw] = p.split('-').map(x => parseInt(x.trim(), 10));
                if (!Number.isFinite(aRaw) || !Number.isFinite(bRaw)) continue;
                const a = Math.max(1, Math.min(aRaw, bRaw));
                const b = Math.min(maxPage, Math.max(aRaw, bRaw));
                for (let i = a; i <= b; i++) set.add(i);
            } else {
                const n = parseInt(p, 10);
                if (Number.isFinite(n) && n >= 1 && n <= maxPage) set.add(n);
            }
        }
        return Array.from(set).sort((a, b) => a - b);
    }

    function blobFromPdfBytes(bytes) {
        return new Blob([bytes], { type: 'application/pdf' });
    }

    // Pure-JS 24-bit Windows BMP encoder
    function canvasToBmpBlob(canvas, bgColor = '#ffffff') {
        const w = canvas.width;
        const h = canvas.height;
        const flat = document.createElement('canvas');
        flat.width = w; flat.height = h;
        const fctx = flat.getContext('2d');
        fctx.fillStyle = bgColor;
        fctx.fillRect(0, 0, w, h);
        fctx.drawImage(canvas, 0, 0);
        const rgba = fctx.getImageData(0, 0, w, h).data;

        const rowStride = Math.ceil((w * 3) / 4) * 4;
        const pixelDataSize = rowStride * h;
        const fileSize = 54 + pixelDataSize;
        const buf = new ArrayBuffer(fileSize);
        const dv = new DataView(buf);

        dv.setUint8(0, 0x42); dv.setUint8(1, 0x4D); // BM
        dv.setUint32(2, fileSize, true);
        dv.setUint32(10, 54, true); // pixel offset
        dv.setUint32(14, 40, true); // DIB header size
        dv.setInt32(18, w, true);
        dv.setInt32(22, -h, true); // top-down
        dv.setUint16(26, 1, true); // planes
        dv.setUint16(28, 24, true); // 24-bit
        dv.setUint32(34, pixelDataSize, true);

        const out = new Uint8Array(buf);
        for (let y = 0; y < h; y++) {
            const rowStart = 54 + y * rowStride;
            for (let x = 0; x < w; x++) {
                const i = (y * w + x) * 4;
                const o = rowStart + x * 3;
                out[o] = rgba[i + 2];     // B
                out[o + 1] = rgba[i + 1]; // G
                out[o + 2] = rgba[i];     // R
            }
        }
        return new Blob([buf], { type: 'image/bmp' });
    }

    // Pure-JS PNG-in-ICO packer (supports multiple sizes 16/32/48/64)
    async function buildIcoBlob(pngBlobs) {
        const entries = [];
        for (const item of pngBlobs) {
            const arr = new Uint8Array(await item.blob.arrayBuffer());
            entries.push({ size: item.size, data: arr });
        }
        const headerSize = 6 + entries.length * 16;
        let total = headerSize;
        entries.forEach(e => { total += e.data.length; });
        const buf = new ArrayBuffer(total);
        const dv = new DataView(buf);
        const u8 = new Uint8Array(buf);
        dv.setUint16(0, 0, true);
        dv.setUint16(2, 1, true); // ICO type
        dv.setUint16(4, entries.length, true);
        let offset = headerSize;
        entries.forEach((e, i) => {
            const p = 6 + i * 16;
            dv.setUint8(p, e.size >= 256 ? 0 : e.size);
            dv.setUint8(p + 1, e.size >= 256 ? 0 : e.size);
            dv.setUint8(p + 2, 0);
            dv.setUint8(p + 3, 0);
            dv.setUint16(p + 4, 1, true);
            dv.setUint16(p + 6, 32, true);
            dv.setUint32(p + 8, e.data.length, true);
            dv.setUint32(p + 12, offset, true);
            u8.set(e.data, offset);
            offset += e.data.length;
        });
        return new Blob([buf], { type: 'image/x-icon' });
    }

    async function copyText(text, successMsg = 'Copied to clipboard') {
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(text);
                if (window.showToast) window.showToast(successMsg);
                return true;
            }
        } catch (_) {}
        try {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            const ok = document.execCommand('copy');
            ta.remove();
            if (ok) {
                if (window.showToast) window.showToast(successMsg);
                return true;
            }
        } catch (_) {}
        if (window.showToast) window.showToast('Copy failed — please select and copy manually.');
        return false;
    }

    return {
        esc, formatBytes, baseName, extOf, validateFiles, downloadBlob,
        trackProcess, alertHtml, createDropzone, createProgress,
        readAsArrayBuffer, readAsDataURL, loadImage, canvasToBlob,
        renderResultCard, parsePageRanges, blobFromPdfBytes, canvasToBmpBlob, buildIcoBlob,
        copyText,
    };
})();
