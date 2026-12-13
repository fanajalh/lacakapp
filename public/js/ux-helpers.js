(function () {
    if (window.__lacakUxInitialized) {
        return;
    }
    window.__lacakUxInitialized = true;

    let loaderTimeout = null;
    let exportDownloadIntent = false;

    const getLoader = () => document.getElementById('lacak-page-loader');
    const getTopBar = () => document.getElementById('lacak-top-bar');

    const showPageLoader = (text, maxDurationMs) => {
        clearTimeout(loaderTimeout);
        const topBar = getTopBar();
        if (topBar) {
            topBar.style.display = 'block';
            topBar.setAttribute('aria-hidden', 'false');
        }
        const loader = getLoader();
        if (!loader) {
            return;
        }
        const textEl = loader.querySelector('[data-loader-text]');
        if (textEl && text) {
            textEl.textContent = text;
        }
        loader.style.display = 'flex';
        loader.setAttribute('aria-hidden', 'false');

        // Failsafe: jangan pernah biarkan overlay mengunci halaman selamanya (mis. unduhan atau refresh dibatalkan)
        const safetyMs = typeof maxDurationMs === 'number' && maxDurationMs > 0 ? maxDurationMs : 8000;
        loaderTimeout = setTimeout(() => {
            hidePageLoader();
            document.querySelectorAll('form').forEach(resetFormButtons);
        }, safetyMs);
    };

    const hidePageLoader = () => {
        clearTimeout(loaderTimeout);
        const topBar = getTopBar();
        if (topBar) {
            topBar.style.display = 'none';
            topBar.setAttribute('aria-hidden', 'true');
        }
        const loader = getLoader();
        if (!loader) {
            return;
        }
        loader.style.display = 'none';
        loader.setAttribute('aria-hidden', 'true');
    };

    window.lacakShowLoader = showPageLoader;
    window.lacakHideLoader = hidePageLoader;

    const applyButtonLoading = (btn, customText) => {
        if (!btn || btn.dataset.lacakLoading === '1') {
            return;
        }
        btn.dataset.lacakLoading = '1';
        btn.dataset.originalHtml = btn.innerHTML;
        btn.dataset.wasDisabled = btn.disabled ? '1' : '0';

        const loadingLabel = customText || btn.dataset.loadingText || 'Memproses...';
        btn.style.minWidth = btn.offsetWidth ? btn.offsetWidth + 'px' : '';
        btn.disabled = true;
        btn.classList.add('opacity-80', 'cursor-wait');
        btn.innerHTML =
            '<span class="inline-flex items-center justify-center gap-2">' +
            '<svg class="h-3.5 w-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">' +
            '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>' +
            '<path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>' +
            '</svg>' +
            '<span>' + loadingLabel + '</span>' +
            '</span>';
    };

    const resetFormButtons = (form) => {
        if (!form) {
            return;
        }
        delete form.dataset.lacakSubmitting;
        form.querySelectorAll('[data-lacak-temp-submitter="1"]').forEach((el) => el.remove());
        form.querySelectorAll('button, input[type="submit"]').forEach((btn) => {
            if (btn.dataset.lacakLoading === '1') {
                if (btn.dataset.originalHtml !== undefined) {
                    btn.innerHTML = btn.dataset.originalHtml;
                }
                btn.disabled = btn.dataset.wasDisabled === '1';
                btn.style.minWidth = '';
                btn.classList.remove('opacity-80', 'cursor-wait');
                delete btn.dataset.lacakLoading;
                delete btn.dataset.originalHtml;
                delete btn.dataset.wasDisabled;
            }
        });
    };

    const submitWithLoading = (form, submitter) => {
        if (!form) {
            return;
        }
        if (form.dataset.lacakSubmitting === '1') {
            return;
        }
        form.dataset.lacakSubmitting = '1';

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const activeBtn =
            submitter && (submitter.tagName === 'BUTTON' || submitter.type === 'submit')
                ? submitter
                : form.querySelector('button[type="submit"]:not(:disabled), button:not([type]):not(:disabled), input[type="submit"]:not(:disabled)');

        if (activeBtn && activeBtn.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = activeBtn.name;
            hidden.value = activeBtn.value || '';
            hidden.setAttribute('data-lacak-temp-submitter', '1');
            form.appendChild(hidden);
        }

        if (activeBtn && activeBtn.tagName === 'BUTTON') {
            applyButtonLoading(activeBtn, activeBtn.dataset.loadingText || form.dataset.loadingText);
        }

        if (method !== 'GET') {
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                if (btn !== activeBtn) {
                    btn.disabled = true;
                }
            });
            showPageLoader('Memproses permintaan...');
        }

        form.submit();
    };

    // Tangkap klik link ekspor/unduhan agar tidak memicu overlay unload
    document.addEventListener('click', (event) => {
        const link = event.target?.closest?.('a[href]');
        if (!link) {
            return;
        }
        const href = (link.getAttribute('href') || '').toLowerCase();
        if (
            link.hasAttribute('download') ||
            link.hasAttribute('data-download') ||
            link.target === '_blank' ||
            href.includes('/export') ||
            href.includes('/dokumen/') ||
            href.includes('/print')
        ) {
            exportDownloadIntent = true;
            hidePageLoader();
            setTimeout(() => {
                exportDownloadIntent = false;
            }, 6000);
        }
    }, true);

    // Tangkap konfirmasi modal & anti-spam submit di seluruh form
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const submitter = event.submitter || null;
        if (form.dataset.lacakConfirmedSkip === '1') {
            delete form.dataset.lacakConfirmedSkip;
            return;
        }

        const confirmMessage = submitter?.dataset?.confirm || form.dataset.confirm;
        if (confirmMessage && typeof window.lacakConfirm === 'function') {
            event.preventDefault();
            event.stopPropagation();

            window.lacakConfirm({
                title: submitter?.dataset?.confirmTitle || form.dataset.confirmTitle || 'Konfirmasi Aksi',
                message: confirmMessage,
                confirmLabel: submitter?.dataset?.confirmLabel || form.dataset.confirmLabel || 'Ya, Lanjutkan',
                variant: submitter?.dataset?.confirmVariant || form.dataset.confirmVariant || 'danger',
                onConfirm: () => {
                    submitWithLoading(form, submitter);
                },
            });
            return;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const isAjaxHandled = form.dataset.noLoading === '1' || form.dataset.ajaxForm === '1';

        if (method === 'GET' && !form.hasAttribute('data-loading-form')) {
            return;
        }

        if (isAjaxHandled) {
            return;
        }

        if (form.dataset.lacakSubmitting === '1') {
            event.preventDefault();
            return;
        }

        form.dataset.lacakSubmitting = '1';

        const activeBtn =
            submitter && (submitter.tagName === 'BUTTON' || submitter.type === 'submit')
                ? submitter
                : form.querySelector('button[type="submit"]:not(:disabled), button:not([type]):not(:disabled)');

        if (activeBtn && activeBtn.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = activeBtn.name;
            hidden.value = activeBtn.value || '';
            hidden.setAttribute('data-lacak-temp-submitter', '1');
            form.appendChild(hidden);
        }

        if (activeBtn && activeBtn.tagName === 'BUTTON') {
            applyButtonLoading(activeBtn, activeBtn.dataset.loadingText || form.dataset.loadingText);
        }

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            if (btn !== activeBtn) {
                btn.disabled = true;
            }
        });

        if (method !== 'GET') {
            showPageLoader('Memproses permintaan...');
        }
    }, true);

    // Tampilkan bar tipis saja saat perpindahan halaman penuh (tanpa overlay mengunci layar jika download/batal)
    window.addEventListener('beforeunload', () => {
        if (exportDownloadIntent) {
            return;
        }
        const topBar = getTopBar();
        if (topBar) {
            topBar.style.display = 'block';
            topBar.setAttribute('aria-hidden', 'false');
        }
        clearTimeout(loaderTimeout);
        loaderTimeout = setTimeout(hidePageLoader, 3500);
    });

    const onReady = () => {
        hidePageLoader();
        document.querySelectorAll('form').forEach(resetFormButtons);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady);
    } else {
        onReady();
    }

    window.addEventListener('load', hidePageLoader);
    window.addEventListener('pageshow', onReady);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            hidePageLoader();
        }
    });
})();
