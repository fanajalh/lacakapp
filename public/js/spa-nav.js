(function () {
    if (window.__lacakSpaInitialized) {
        return;
    }
    window.__lacakSpaInitialized = true;

    const currentLayout = () => document.body?.dataset?.spaLayout || '';
    const loadedExternalScripts = new Set(
        Array.from(document.querySelectorAll('script[src]')).map((el) => el.src)
    );
    const loadedStylesheets = new Set(
        Array.from(document.querySelectorAll('link[rel="stylesheet"][href]')).map((el) => el.href)
    );

    let activeController = null;
    let hoverTimer = null;
    let prefetched = null; // { url: string, promise: Promise<Response>, ts: number }
    let activeFeedObservers = [];
    const PREFETCH_TTL_MS = 8000;
    const SNAP_PREFIX = 'lacak_snap:';
    const SNAP_TTL_MS = 300000; // 5 menit selama cookie versi lacak_feed_v belum berubah

    const getCookie = (name) => {
        const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const match = document.cookie.match(new RegExp('(?:^|; )' + escaped + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : '';
    };

    const isCacheablePublicUrl = (urlStr) => {
        if (currentLayout() !== 'app') {
            return false;
        }
        try {
            const u = new URL(urlStr, window.location.href);
            const p = u.pathname;
            return (
                p === '/' ||
                p.startsWith('/lowongan-kerja') ||
                p.startsWith('/job-fair') ||
                p.startsWith('/berita') ||
                p === '/kebijakan-privasi' ||
                p === '/syarat-ketentuan'
            );
        } catch {
            return false;
        }
    };

    const clearSnapshotCache = () => {
        try {
            const toRemove = [];
            for (let i = 0; i < sessionStorage.length; i++) {
                const k = sessionStorage.key(i);
                if (k && k.startsWith(SNAP_PREFIX)) {
                    toRemove.push(k);
                }
            }
            toRemove.forEach((k) => sessionStorage.removeItem(k));
        } catch {
            // Abaikan jika sessionStorage tidak tersedia
        }
    };

    const readCachedHtml = (urlStr) => {
        if (!isCacheablePublicUrl(urlStr)) {
            return null;
        }
        const ver = getCookie('lacak_feed_v');
        if (!ver) {
            return null;
        }
        try {
            const raw = sessionStorage.getItem(SNAP_PREFIX + ver + ':' + urlStr);
            if (!raw) {
                return null;
            }
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed.html !== 'string' || Date.now() - parsed.ts > SNAP_TTL_MS) {
                sessionStorage.removeItem(SNAP_PREFIX + ver + ':' + urlStr);
                return null;
            }
            return parsed.html;
        } catch {
            return null;
        }
    };

    const writeCachedHtml = (urlStr, html) => {
        if (!isCacheablePublicUrl(urlStr)) {
            return;
        }
        const ver = getCookie('lacak_feed_v');
        if (!ver) {
            return;
        }
        try {
            // Hapus cache versi lama agar hemat memori
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                const k = sessionStorage.key(i);
                if (k && k.startsWith(SNAP_PREFIX) && !k.startsWith(SNAP_PREFIX + ver + ':')) {
                    sessionStorage.removeItem(k);
                }
            }
            sessionStorage.setItem(SNAP_PREFIX + ver + ':' + urlStr, JSON.stringify({ html, ts: Date.now() }));
        } catch {
            clearSnapshotCache();
        }
    };

    const cleanupFeedObservers = () => {
        activeFeedObservers.forEach((obs) => {
            try {
                obs.disconnect();
            } catch {}
        });
        activeFeedObservers = [];
    };

    const syncGridSpacers = (container) => {
        const cols = parseInt(container?.dataset?.gridCols || '0', 10);
        if (!cols || cols < 2) {
            return;
        }
        container.querySelectorAll('[data-grid-spacer]').forEach((el) => el.remove());
        const count = container.children.length;
        const remainder = count % cols;
        if (count > 0 && remainder > 0) {
            const needed = cols - remainder;
            for (let i = 0; i < needed; i++) {
                const spacer = document.createElement('div');
                spacer.className = 'hidden md:block bg-[#fafbfc]';
                spacer.setAttribute('data-grid-spacer', '');
                container.appendChild(spacer);
            }
        }
    };

    const appendFeedHtml = (container, html) => {
        if (!container || !html) {
            return;
        }
        if (container.tagName === 'TBODY') {
            const tmpTable = document.createElement('table');
            tmpTable.innerHTML = '<tbody>' + html + '</tbody>';
            const rows = Array.from(tmpTable.querySelector('tbody')?.children || []);
            rows.forEach((row) => {
                const groupKey = row.dataset?.groupHeader;
                if (groupKey && container.querySelector('tr[data-group-header="' + groupKey.replace(/"/g, '\\"') + '"]')) {
                    return;
                }
                container.appendChild(row);
            });
        } else {
            container.querySelectorAll('[data-grid-spacer]').forEach((el) => el.remove());
            const tpl = document.createElement('template');
            tpl.innerHTML = html;
            container.appendChild(tpl.content);
            syncGridSpacers(container);
        }
    };

    const initInfiniteFeeds = () => {
        cleanupFeedObservers();
        const triggers = document.querySelectorAll('[data-feed-more]');
        triggers.forEach((btn) => {
            if (btn.dataset.feedBound === '1') {
                return;
            }
            btn.dataset.feedBound = '1';

            let loading = false;
            const targetSel = btn.dataset.feedTarget || '';
            const labelEl = btn.querySelector('[data-feed-more-label]');
            const wrapEl = btn.closest('[data-feed-more-wrap]');
            const doneEl = wrapEl?.querySelector('[data-feed-done]');
            const defaultLabel = labelEl ? labelEl.textContent : btn.textContent;

            const loadMore = async () => {
                const nextUrl = btn.dataset.nextUrl || '';
                if (!nextUrl || loading) {
                    return;
                }
                const listEl = targetSel ? document.querySelector(targetSel) : null;
                if (!listEl) {
                    return;
                }

                loading = true;
                btn.disabled = true;
                if (labelEl) {
                    labelEl.textContent = 'Memuat...';
                }

                try {
                    const reqUrl = new URL(nextUrl, window.location.href);
                    reqUrl.searchParams.set('partial', '1');

                    const res = await fetch(reqUrl.toString(), {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-Feed-Partial': '1',
                            Accept: 'application/json',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) {
                        throw new Error('Gagal memuat data');
                    }

                    const data = await res.json();
                    if (data && typeof data.html === 'string' && data.html.trim() !== '') {
                        appendFeedHtml(listEl, data.html);
                        if (window.lucide && typeof window.lucide.createIcons === 'function') {
                            window.lucide.createIcons();
                        }
                        window.dispatchEvent(
                            new CustomEvent('lacak-feed-appended', {
                                detail: { target: targetSel, ids: data.ids || [] },
                            })
                        );
                    }

                    if (data && data.next_url) {
                        btn.dataset.nextUrl = data.next_url;
                        btn.disabled = false;
                        if (labelEl) {
                            labelEl.textContent = defaultLabel;
                        }
                    } else {
                        btn.dataset.nextUrl = '';
                        btn.classList.remove('inline-flex', 'flex');
                        btn.classList.add('hidden');
                        btn.hidden = true;
                        btn.style.display = 'none';
                        if (labelEl) {
                            labelEl.textContent = defaultLabel;
                        }
                        if (doneEl) {
                            doneEl.classList.remove('hidden');
                            doneEl.hidden = false;
                        }
                    }
                } catch {
                    btn.disabled = false;
                    if (labelEl) {
                        labelEl.textContent = 'Gagal memuat. Klik untuk coba lagi';
                    }
                } finally {
                    loading = false;
                }
            };

            btn.addEventListener('click', loadMore);

            if (btn.dataset.autoScroll === '1' && 'IntersectionObserver' in window) {
                const observer = new IntersectionObserver(
                    (entries) => {
                        if (entries.some((entry) => entry.isIntersecting)) {
                            loadMore();
                        }
                    },
                    { rootMargin: '220px 0px' }
                );
                observer.observe(btn);
                activeFeedObservers.push(observer);
            }
        });
    };

    // Slim top progress bar
    let progressBar = null;
    let progressTimer = null;

    const ensureProgressBar = () => {
        if (progressBar) {
            return progressBar;
        }
        const bar = document.createElement('div');
        bar.id = 'lacak-spa-progress';
        bar.setAttribute('aria-hidden', 'true');
        bar.style.cssText = [
            'position:fixed',
            'top:0',
            'left:0',
            'height:3px',
            'width:0%',
            'background:linear-gradient(90deg, #0B2447 0%, #0084f4 55%, #19A7CE 100%)',
            'box-shadow:0 1px 6px rgba(0, 132, 244, 0.35)',
            'z-index:101',
            'pointer-events:none',
            'opacity:0',
            'transition:width 180ms ease, opacity 220ms ease',
        ].join(';');
        document.body.appendChild(bar);
        progressBar = bar;
        return bar;
    };

    const startProgress = () => {
        const bar = ensureProgressBar();
        clearTimeout(progressTimer);
        bar.style.transition = 'none';
        bar.style.width = '0%';
        bar.style.opacity = '1';
        void bar.offsetWidth;
        bar.style.transition = 'width 280ms ease, opacity 220ms ease';
        bar.style.width = '68%';
    };

    const finishProgress = () => {
        if (!progressBar) {
            return;
        }
        progressBar.style.width = '100%';
        progressTimer = setTimeout(() => {
            if (!progressBar) {
                return;
            }
            progressBar.style.opacity = '0';
            setTimeout(() => {
                if (progressBar && progressBar.style.opacity === '0') {
                    progressBar.style.width = '0%';
                }
            }, 240);
        }, 120);
    };

    const isEligibleUrl = (urlObj) => {
        if (!urlObj || urlObj.origin !== window.location.origin) {
            return false;
        }
        if (urlObj.protocol !== 'http:' && urlObj.protocol !== 'https:') {
            return false;
        }
        const path = urlObj.pathname;
        if (
            path.startsWith('/admin/export/') ||
            path.includes('/export') ||
            path.startsWith('/dokumen/') ||
            path === '/logout'
        ) {
            return false;
        }
        return true;
    };

    const isEligibleLink = (link, event) => {
        if (!link || !link.href) {
            return false;
        }
        if (event) {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return false;
            }
        }
        if (
            link.hasAttribute('download') ||
            link.hasAttribute('data-no-spa') ||
            link.dataset.spa === 'false' ||
            (link.target && link.target !== '_self')
        ) {
            return false;
        }

        let urlObj;
        try {
            urlObj = new URL(link.href, window.location.href);
        } catch {
            return false;
        }

        if (!isEligibleUrl(urlObj)) {
            return false;
        }

        // Biarkan lompatan anchor di halaman yang sama bekerja normal
        if (
            urlObj.pathname === window.location.pathname &&
            urlObj.search === window.location.search &&
            urlObj.hash !== ''
        ) {
            return false;
        }

        return true;
    };

    const loadExternalResources = async (container) => {
        const stylesheets = Array.from(container.querySelectorAll('link[rel="stylesheet"][href]'));
        for (const linkEl of stylesheets) {
            const href = linkEl.href;
            linkEl.remove();
            if (!loadedStylesheets.has(href)) {
                loadedStylesheets.add(href);
                const newLink = document.createElement('link');
                newLink.rel = 'stylesheet';
                newLink.href = href;
                if (linkEl.crossOrigin) {
                    newLink.crossOrigin = linkEl.crossOrigin;
                }
                document.head.appendChild(newLink);
            }
        }

        const scripts = Array.from(container.querySelectorAll('script'));
        const inlineScripts = [];

        for (const scriptEl of scripts) {
            if (scriptEl.src) {
                const src = scriptEl.src;
                scriptEl.remove();
                if (!loadedExternalScripts.has(src)) {
                    await new Promise((resolve) => {
                        const newScript = document.createElement('script');
                        newScript.src = src;
                        if (scriptEl.crossOrigin) {
                            newScript.crossOrigin = scriptEl.crossOrigin;
                        }
                        newScript.onload = () => {
                            loadedExternalScripts.add(src);
                            resolve();
                        };
                        newScript.onerror = () => resolve();
                        document.head.appendChild(newScript);
                    });
                }
            } else {
                inlineScripts.push(scriptEl);
            }
        }

        for (const oldScript of inlineScripts) {
            const newScript = document.createElement('script');
            for (const attr of Array.from(oldScript.attributes)) {
                newScript.setAttribute(attr.name, attr.value);
            }
            newScript.textContent = oldScript.textContent;
            oldScript.replaceWith(newScript);
        }
    };

    const cleanupBeforeSwap = (contentEl) => {
        if (window.Chart) {
            contentEl.querySelectorAll('canvas').forEach((canvas) => {
                const existing = window.Chart.getChart(canvas);
                if (existing) {
                    existing.destroy();
                }
            });
        }

        if (window.Alpine && typeof window.Alpine.destroyTree === 'function') {
            try {
                window.Alpine.destroyTree(contentEl);
            } catch {
                // Abaikan jika tree sudah bersih
            }
        }
    };

    const fetchPage = (url, signal) => {
        return fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-SPA-Navigation': '1',
                Accept: 'text/html,application/xhtml+xml',
            },
            credentials: 'same-origin',
            signal,
        });
    };

    const navigate = async (targetUrl, { pushState = true } = {}) => {
        const activeLayout = currentLayout();
        if (!activeLayout) {
            window.location.href = targetUrl;
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        const controller = new AbortController();
        activeController = controller;
        const fetchTimeout = setTimeout(() => controller.abort(), 12000);

        startProgress();

        try {
            let html = readCachedHtml(targetUrl);
            let finalUrl = targetUrl;

            if (html === null) {
                let response;
                if (
                    prefetched &&
                    prefetched.url === targetUrl &&
                    Date.now() - prefetched.ts < PREFETCH_TTL_MS
                ) {
                    const cachedPromise = prefetched.promise;
                    prefetched = null;
                    response = await cachedPromise;
                } else {
                    if (prefetched && prefetched.controller) {
                        prefetched.controller.abort();
                    }
                    prefetched = null;
                    response = await fetchPage(targetUrl, controller.signal);
                }

                if (controller.signal.aborted) {
                    return;
                }

                const contentType = response.headers.get('content-type') || '';
                if (!response.ok || !contentType.includes('text/html')) {
                    window.location.href = response.url || targetUrl;
                    return;
                }

                html = await response.text();
                if (controller.signal.aborted) {
                    return;
                }

                finalUrl = response.url || targetUrl;
                if (!html.includes('data-lacak-flash-payload=')) {
                    writeCachedHtml(finalUrl, html);
                }
            }

            const parser = new DOMParser();
            const nextDoc = parser.parseFromString(html, 'text/html');
            const nextLayout = nextDoc.body?.dataset?.spaLayout || '';
            const incomingContent = nextDoc.querySelector('[data-spa-content]');
            const currentContent = document.querySelector('[data-spa-content]');

            // Jika layout berbeda (misal publik <-> dashboard admin/alumni), lakukan navigasi normal
            if (!nextLayout || nextLayout !== activeLayout || !incomingContent || !currentContent) {
                window.location.href = finalUrl;
                return;
            }

            // Update title
            if (nextDoc.title) {
                document.title = nextDoc.title;
            }

            // Update navigasi aktif (pertahankan posisi scroll sidebar)
            const currentNav = document.querySelector('[data-spa-nav]');
            const incomingNav = nextDoc.querySelector('[data-spa-nav]');
            if (currentNav && incomingNav) {
                const prevScroll = currentNav.scrollTop;
                currentNav.innerHTML = incomingNav.innerHTML;
                currentNav.scrollTop = prevScroll;
            }

            const currentMobileNav = document.querySelector('[data-spa-mobile-nav]');
            const incomingMobileNav = nextDoc.querySelector('[data-spa-mobile-nav]');
            if (currentMobileNav && incomingMobileNav) {
                currentMobileNav.innerHTML = incomingMobileNav.innerHTML;
            }

            // Update judul halaman & aksi header di layout dashboard (tanpa ganggu tombol sidebar mobile)
            const currentTitle = document.querySelector('[data-spa-title]');
            const incomingTitle = nextDoc.querySelector('[data-spa-title]');
            if (currentTitle && incomingTitle) {
                currentTitle.innerHTML = incomingTitle.innerHTML;
            }

            const currentHeaderAction = document.querySelector('[data-spa-header-action]');
            const incomingHeaderAction = nextDoc.querySelector('[data-spa-header-action]');
            if (currentHeaderAction && incomingHeaderAction) {
                currentHeaderAction.innerHTML = incomingHeaderAction.innerHTML;
            }

            // Swap konten utama
            cleanupBeforeSwap(currentContent);
            currentContent.className = incomingContent.className;
            currentContent.innerHTML = incomingContent.innerHTML;

            // Perbarui URL browser
            if (pushState && finalUrl !== window.location.href) {
                window.history.pushState({ spa: true, url: finalUrl }, '', finalUrl);
            }

            // Tutup sidebar/menu mobile Alpine
            window.dispatchEvent(new CustomEvent('spa-navigated', { detail: { url: finalUrl } }));

            const nextFlashEl = nextDoc.querySelector('[data-lacak-flash-payload]');
            if (nextFlashEl) {
                try {
                    const detail = JSON.parse(nextFlashEl.getAttribute('data-lacak-flash-payload'));
                    window.dispatchEvent(new CustomEvent('lacak-flash-modal', { detail }));
                } catch {}
            }

            // Render ulang ikon Lucide
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }

            // Muat resource eksternal (misal Leaflet) dan jalankan script halaman (misal Chart.js)
            await loadExternalResources(currentContent);

            // Aktifkan scroll load-more pada halaman baru
            initInfiniteFeeds();

            // Atur posisi scroll
            const parsedFinal = new URL(finalUrl, window.location.href);
            if (parsedFinal.hash) {
                const targetAnchor = document.getElementById(parsedFinal.hash.slice(1));
                if (targetAnchor) {
                    targetAnchor.scrollIntoView({ behavior: 'smooth' });
                } else {
                    window.scrollTo({ top: 0, behavior: 'instant' });
                }
            } else {
                window.scrollTo({ top: 0, behavior: 'instant' });
            }
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            window.location.href = targetUrl;
        } finally {
            clearTimeout(fetchTimeout);
            if (activeController === controller) {
                activeController = null;
            }
            finishProgress();
        }
    };

    // Simpan state awal browser
    window.history.replaceState({ spa: true, url: window.location.href }, '', window.location.href);

    // Intercept klik link internal
    document.addEventListener('click', (event) => {
        const link = event.target?.closest?.('a[href]');
        if (!isEligibleLink(link, event)) {
            return;
        }

        event.preventDefault();
        navigate(link.href, { pushState: true });
    });

    // Hover prefetching (mengambil halaman lebih awal saat kursor diarahkan ke link)
    document.addEventListener('mouseover', (event) => {
        const link = event.target?.closest?.('a[href]');
        if (!isEligibleLink(link)) {
            return;
        }
        const url = link.href;
        if (url === window.location.href) {
            return;
        }
        if (prefetched && prefetched.url === url && Date.now() - prefetched.ts < PREFETCH_TTL_MS) {
            return;
        }

        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(() => {
            if (prefetched && prefetched.controller) {
                prefetched.controller.abort();
            }
            const prefetchController = new AbortController();
            prefetched = {
                url,
                controller: prefetchController,
                promise: fetchPage(url, prefetchController.signal),
                ts: Date.now(),
            };
            prefetched.promise.catch(() => {
                if (prefetched && prefetched.url === url) {
                    prefetched = null;
                }
            });
        }, 65);
    });

    window.addEventListener('beforeunload', () => {
        if (activeController) {
            activeController.abort();
        }
        if (prefetched && prefetched.controller) {
            prefetched.controller.abort();
        }
    });

    document.addEventListener('mouseout', (event) => {
        if (event.target?.closest?.('a[href]')) {
            clearTimeout(hoverTimer);
        }
    });

    // Intercept form GET (pencarian & filter tanpa full reload)
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'GET') {
            prefetched = null;
            clearSnapshotCache();
            return;
        }

        if (
            form.hasAttribute('data-no-spa') ||
            form.dataset.spa === 'false' ||
            (form.target && form.target !== '_self')
        ) {
            return;
        }

        let targetUrl;
        try {
            targetUrl = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        } catch {
            return;
        }

        if (!isEligibleUrl(targetUrl)) {
            return;
        }

        const params = new URLSearchParams();
        const formData = new FormData(form);
        for (const [key, value] of formData.entries()) {
            if (typeof value === 'string') {
                params.append(key, value);
            }
        }
        targetUrl.search = params.toString();

        event.preventDefault();
        navigate(targetUrl.toString(), { pushState: true });
    });

    // Dukungan tombol Back & Forward browser
    window.addEventListener('popstate', () => {
        navigate(window.location.href, { pushState: false });
    });

    // Inisialisasi infinite scroll load-more & simpan snapshot halaman publik awal
    const bootFeeds = () => {
        initInfiniteFeeds();
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootFeeds);
    } else {
        bootFeeds();
    }
})();
