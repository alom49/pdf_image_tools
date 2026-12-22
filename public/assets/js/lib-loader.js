/* FilePro Tools — Dynamic On-Demand Library Loader
 * Loads only the JS/CSS libraries required by the active tool for fast PageSpeed.
 */
window.LibLoader = (function () {
    'use strict';

    const loaded = new Map();

    const LIBS = {
        pdfLib: {
            js: 'https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js',
            check: () => Boolean(window.PDFLib),
        },
        pdfjs: {
            js: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
            check: () => Boolean(window.pdfjsLib),
            after: () => {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                }
            },
        },
        jszip: {
            js: 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
            check: () => Boolean(window.JSZip),
        },
        sortable: {
            js: 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js',
            check: () => Boolean(window.Sortable),
        },
        jspdf: {
            js: 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js',
            check: () => Boolean(window.jspdf && window.jspdf.jsPDF),
        },
        html2canvas: {
            js: 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js',
            check: () => Boolean(window.html2canvas),
        },
        mammoth: {
            js: 'https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.8.0/mammoth.browser.min.js',
            check: () => Boolean(window.mammoth),
        },
        xlsx: {
            js: 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js',
            check: () => Boolean(window.XLSX),
        },
        tesseract: {
            js: 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js',
            check: () => Boolean(window.Tesseract),
        },
        heic2any: {
            js: 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js',
            check: () => Boolean(window.heic2any),
        },
        cropper: {
            css: 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css',
            js: 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js',
            check: () => Boolean(window.Cropper),
        },
        fabric: {
            js: 'https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js',
            check: () => Boolean(window.fabric),
        },
        qrcode: {
            js: 'https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js',
            check: () => Boolean(window.qrcode),
        },
        jsbarcode: {
            js: 'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js',
            check: () => Boolean(window.JsBarcode),
        },
    };

    function loadCss(href) {
        return new Promise((resolve) => {
            if (document.querySelector(`link[href="${href}"]`)) return resolve();
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            link.onload = () => resolve();
            link.onerror = () => resolve();
            document.head.appendChild(link);
        });
    }

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.crossOrigin = 'anonymous';
            s.onload = () => resolve();
            s.onerror = () => reject(new Error('Failed to load library: ' + src));
            document.head.appendChild(s);
        });
    }

    async function loadOne(name) {
        const spec = LIBS[name];
        if (!spec) throw new Error('Unknown library: ' + name);
        if (spec.check()) {
            if (spec.after) spec.after();
            return;
        }
        if (loaded.has(name)) return loaded.get(name);
        const p = (async () => {
            if (spec.css) await loadCss(spec.css);
            await loadScript(spec.js);
            if (spec.after) spec.after();
        })().catch((err) => {
            loaded.delete(name);
            throw err;
        });
        loaded.set(name, p);
        return p;
    }

    async function load(...names) {
        for (const n of names) {
            await loadOne(n);
        }
    }

    return { load };
})();
