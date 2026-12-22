/* FilePro Tools — Global Frontend Interactions */
(function () {
    'use strict';

    const FAV_KEY = 'fp_favorites_v1';
    const RECENT_KEY = 'fp_recent_v1';
    const COOKIE_KEY = 'fp_cookie_consent_v1';

    // Toast notification
    window.showToast = function (msg) {
        const el = document.getElementById('app-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('show');
        clearTimeout(el._timer);
        el._timer = setTimeout(() => el.classList.remove('show'), 2600);
    };

    // Theme toggle
    function syncThemeIcons() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        document.querySelectorAll('.theme-icon-light').forEach(el => { el.style.display = isDark ? 'none' : 'inline-flex'; });
        document.querySelectorAll('.theme-icon-dark').forEach(el => { el.style.display = isDark ? 'inline-flex' : 'none'; });
    }
    syncThemeIcons();

    const themeBtn = document.getElementById('theme-toggle-btn');
    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('fp_theme', next); } catch (_) {}
            syncThemeIcons();
        });
    }

    // Mobile drawer
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const drawer = document.getElementById('mobile-drawer');
    if (mobileBtn && drawer) {
        mobileBtn.addEventListener('click', () => {
            const open = drawer.classList.toggle('open');
            mobileBtn.setAttribute('aria-expanded', String(open));
        });
    }

    // Favorites storage
    function getList(key) {
        try {
            const parsed = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) { return []; }
    }
    function setList(key, list) {
        try { localStorage.setItem(key, JSON.stringify(list)); } catch (_) {}
    }

    function syncFavButtons() {
        const favs = getList(FAV_KEY).map(x => x.slug);
        document.querySelectorAll('.fav-toggle').forEach(btn => {
            const slug = btn.getAttribute('data-fav-slug');
            btn.classList.toggle('active', favs.includes(slug));
        });
    }
    syncFavButtons();

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.fav-toggle');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        const slug = btn.getAttribute('data-fav-slug');
        const name = btn.getAttribute('data-fav-name') || slug;
        if (!slug) return;
        let favs = getList(FAV_KEY);
        const exists = favs.some(x => x.slug === slug);
        if (exists) {
            favs = favs.filter(x => x.slug !== slug);
            window.showToast('Removed from favorites');
        } else {
            favs.unshift({ slug, name });
            favs = favs.slice(0, 16);
            window.showToast('Saved to favorites');
        }
        setList(FAV_KEY, favs);
        syncFavButtons();
        renderPersonalTools();
    });

    // Record recently used tool when visiting a tool page
    if (window.__TOOL_CONFIG__ && window.__TOOL_CONFIG__.slug) {
        let recents = getList(RECENT_KEY).filter(x => x.slug !== window.__TOOL_CONFIG__.slug);
        recents.unshift({ slug: window.__TOOL_CONFIG__.slug, name: window.__TOOL_CONFIG__.name });
        setList(RECENT_KEY, recents.slice(0, 10));
    }

    function renderPersonalTools() {
        const section = document.getElementById('personal-tools-section');
        if (!section) return;
        const favs = getList(FAV_KEY);
        const recents = getList(RECENT_KEY);
        const favWrap = document.getElementById('favorite-tools-wrap');
        const favList = document.getElementById('favorite-tools-list');
        const recWrap = document.getElementById('recent-tools-wrap');
        const recList = document.getElementById('recent-tools-list');

        if (!favs.length && !recents.length) {
            section.style.display = 'none';
            return;
        }
        section.style.display = 'block';
        if (favs.length && favWrap && favList) {
            favWrap.style.display = 'block';
            favList.innerHTML = favs.map(t => `<a class="chip" href="/${encodeURIComponent(t.slug)}">★ ${escapeHtml(t.name)}</a>`).join('');
        } else if (favWrap) { favWrap.style.display = 'none'; }
        if (recents.length && recWrap && recList) {
            recWrap.style.display = 'block';
            recList.innerHTML = recents.map(t => `<a class="chip" href="/${encodeURIComponent(t.slug)}">${escapeHtml(t.name)}</a>`).join('');
        } else if (recWrap) { recWrap.style.display = 'none'; }
    }
    renderPersonalTools();

    // Share / copy link button
    const shareBtn = document.getElementById('share-tool-btn');
    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            const url = shareBtn.getAttribute('data-url') || location.href;
            try {
                await navigator.clipboard.writeText(url);
                window.showToast('Link copied to clipboard');
            } catch (_) {
                window.prompt('Copy this link:', url);
            }
        });
    }

    // Live Search Helper
    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    let searchAbort = null;
    async function runToolSearch(query, container) {
        if (!container) return;
        if (searchAbort) searchAbort.abort();
        searchAbort = new AbortController();
        try {
            const res = await fetch('/api/search?q=' + encodeURIComponent(query), { signal: searchAbort.signal });
            const data = await res.json();
            const items = (data && data.results) || [];
            if (!items.length) {
                container.innerHTML = '<div style="padding:18px;text-align:center;color:var(--text-subtle);">No matching tools found.</div>';
            } else {
                container.innerHTML = items.map(t => `
                    <a class="search-result-item" href="/${encodeURIComponent(t.slug)}">
                        <span class="sr-icon" style="${t.category_slug === 'image-tools' ? 'background:var(--secondary-soft);color:var(--secondary);' : ''}">
                            ${t.category_slug === 'image-tools' ? 'IMG' : 'PDF'}
                        </span>
                        <span>
                            <strong>${escapeHtml(t.name)}</strong>
                            <small>${escapeHtml(t.subcategory)} · ${escapeHtml(t.short_description)}</small>
                        </span>
                    </a>
                `).join('');
            }
            container.classList.add('open');
        } catch (err) {
            if (err.name !== 'AbortError') console.error(err);
        }
    }

    // Hero live search
    const heroInput = document.getElementById('hero-search-input');
    const heroDrop = document.getElementById('hero-search-dropdown');
    if (heroInput && heroDrop) {
        let timer;
        heroInput.addEventListener('input', () => {
            clearTimeout(timer);
            const val = heroInput.value.trim();
            if (!val) { heroDrop.classList.remove('open'); return; }
            timer = setTimeout(() => runToolSearch(val, heroDrop), 150);
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.hero-search-wrap')) heroDrop.classList.remove('open');
        });
    }

    // Global Search Modal (Cmd+K / Ctrl+K)
    const modal = document.getElementById('search-modal');
    const modalInput = document.getElementById('modal-search-field');
    const modalResults = document.getElementById('modal-search-results');
    const openSearchBtn = document.getElementById('open-search-btn');
    const closeSearchBtn = document.getElementById('search-modal-close');

    function openSearchModal() {
        if (!modal) return;
        modal.classList.add('open');
        if (modalInput) {
            modalInput.focus();
            runToolSearch(modalInput.value.trim(), modalResults);
        }
    }
    function closeSearchModal() {
        if (modal) modal.classList.remove('open');
    }
    if (openSearchBtn) openSearchBtn.addEventListener('click', openSearchModal);
    if (closeSearchBtn) closeSearchBtn.addEventListener('click', closeSearchModal);
    if (modal) {
        modal.addEventListener('click', (e) => { if (e.target === modal) closeSearchModal(); });
    }
    if (modalInput && modalResults) {
        let timer;
        modalInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => runToolSearch(modalInput.value.trim(), modalResults), 140);
        });
    }
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openSearchModal();
        } else if (e.key === 'Escape') {
            closeSearchModal();
        }
    });

    // Directory instant client filter
    const dirFilter = document.getElementById('directory-filter-input');
    if (dirFilter) {
        dirFilter.addEventListener('input', () => {
            const q = dirFilter.value.trim().toLowerCase();
            document.querySelectorAll('[data-subcat-block]').forEach(block => {
                let visible = 0;
                block.querySelectorAll('.tool-card-wrap').forEach(cardWrap => {
                    const text = cardWrap.textContent.toLowerCase();
                    const show = !q || text.includes(q);
                    cardWrap.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                block.style.display = visible > 0 ? '' : 'none';
            });
        });
    }

    // Homepage quick file launcher
    const heroZone = document.getElementById('hero-dropzone');
    const heroFile = document.getElementById('hero-file-input');
    const heroQuick = document.getElementById('hero-quick-results');
    if (heroZone && heroFile && heroQuick) {
        const suggestFor = (ext) => {
            if (ext === 'pdf') return [
                ['Compress PDF', '/compress-pdf'], ['Merge PDF', '/merge-pdf'],
                ['Split PDF', '/split-pdf'], ['PDF to JPG', '/pdf-to-jpg'],
                ['PDF to Text', '/pdf-to-text'], ['Rotate PDF', '/rotate-pdf'],
                ['Protect PDF', '/protect-pdf'], ['PDF Viewer', '/pdf-viewer'],
            ];
            if (ext === 'heic' || ext === 'heif') return [
                ['HEIC to JPG', '/heic-to-jpg'], ['HEIC to PNG', '/heic-to-png'], ['HEIC to PDF', '/heic-to-pdf'],
            ];
            if (ext === 'svg') return [
                ['SVG to PNG', '/svg-to-png'], ['SVG to JPG', '/svg-to-jpg'], ['Favicon Generator', '/favicon-generator'],
            ];
            if (ext === 'docx' || ext === 'doc') return [['Word to PDF', '/word-to-pdf']];
            if (ext === 'xlsx' || ext === 'xls' || ext === 'csv') return [['Excel to PDF', '/excel-to-pdf']];
            if (ext === 'pptx' || ext === 'ppt') return [['PowerPoint to PDF', '/powerpoint-to-pdf']];
            if (ext === 'html' || ext === 'htm') return [['HTML to PDF', '/html-to-pdf']];
            if (ext === 'txt') return [['Text to PDF', '/text-to-pdf']];
            return [
                ['Image Compressor', '/bulk-image-compression'], ['Image Resizer', '/image-resizer'],
                ['Image Cropper', '/image-cropper'], ['Image to PDF', '/image-to-pdf'],
                ['JPG to PNG', '/jpg-to-png'], ['PNG to JPG', '/png-to-jpg'],
                ['JPG to WebP', '/jpg-to-webp'], ['Background Remover', '/image-background-remover'],
                ['EXIF Remover', '/exif-data-remover'],
            ];
        };
        const handleQuick = (files) => {
            if (!files || !files.length) return;
            const name = files[0].name;
            const ext = (name.split('.').pop() || '').toLowerCase();
            const links = suggestFor(ext);
            heroQuick.innerHTML = `<strong>Suggested tools for “${escapeHtml(name)}”:</strong><div class="hero-quick-links">`
                + links.map(([label, url]) => `<a href="${url}" class="btn btn-outline btn-sm">${escapeHtml(label)} →</a>`).join('')
                + '</div>';
            heroQuick.classList.add('open');
        };
        heroZone.addEventListener('click', () => heroFile.click());
        heroZone.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); heroFile.click(); } });
        heroFile.addEventListener('change', () => handleQuick(heroFile.files));
        ['dragenter', 'dragover'].forEach(ev => heroZone.addEventListener(ev, (e) => { e.preventDefault(); heroZone.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach(ev => heroZone.addEventListener(ev, (e) => { e.preventDefault(); heroZone.classList.remove('dragover'); }));
        heroZone.addEventListener('drop', (e) => handleQuick(e.dataTransfer.files));
    }

    // Cookie consent banner
    const cookieBanner = document.getElementById('cookie-banner');
    if (cookieBanner) {
        let saved = null;
        try { saved = localStorage.getItem(COOKIE_KEY); } catch (_) {}
        if (!saved) cookieBanner.classList.add('show');
        const saveChoice = (val) => {
            try { localStorage.setItem(COOKIE_KEY, val); } catch (_) {}
            cookieBanner.classList.remove('show');
        };
        document.getElementById('cookie-accept-btn')?.addEventListener('click', () => saveChoice('all'));
        document.getElementById('cookie-essential-btn')?.addEventListener('click', () => saveChoice('essential'));
        document.getElementById('reopen-cookie-btn')?.addEventListener('click', () => cookieBanner.classList.add('show'));
    }
})();
