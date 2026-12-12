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
    const PREFETCH_TTL_MS = 8000;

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
            'height:2.5px',
            'width:0%',
            'background:#0084f4',
            'z-index:9999',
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

        startProgress();

        try {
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

            const html = await response.text();
            if (controller.signal.aborted) {
                return;
            }

            const parser = new DOMParser();
            const nextDoc = parser.parseFromString(html, 'text/html');
            const nextLayout = nextDoc.body?.dataset?.spaLayout || '';
            const incomingContent = nextDoc.querySelector('[data-spa-content]');
            const currentContent = document.querySelector('[data-spa-content]');

            // Jika layout berbeda (misal publik <-> dashboard admin/alumni), lakukan navigasi normal
            if (!nextLayout || nextLayout !== activeLayout || !incomingContent || !currentContent) {
                window.location.href = response.url || targetUrl;
                return;
            }

            const finalUrl = response.url || targetUrl;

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

            // Render ulang ikon Lucide
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }

            // Muat resource eksternal (misal Leaflet) dan jalankan script halaman (misal Chart.js)
            await loadExternalResources(currentContent);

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
            prefetched = {
                url,
                promise: fetchPage(url),
                ts: Date.now(),
            };
            prefetched.promise.catch(() => {
                if (prefetched && prefetched.url === url) {
                    prefetched = null;
                }
            });
        }, 65);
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
})();
