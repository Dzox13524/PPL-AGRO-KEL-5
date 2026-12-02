const ROUTE_ORDER = {
    '/admin/dashboard': 10,
    '/admin/karyawan': 11,
    '/admin/stok': 12,
    '/karyawan/tanaman': 20,
    '/karyawan/monitoring': 21,
    '/karyawan/diagnosis': 22,
};

const prefersReducedMotion = () =>
    Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

let navInProgress = false;

function normalizePath(urlLike) {
    try {
        return new URL(urlLike, window.location.origin).pathname.replace(/\/+$/, '') || '/';
    } catch (_) {
        return '/';
    }
}

function resolveMenuDirection(fromUrl, toUrl) {
    const fromRank = ROUTE_ORDER[normalizePath(fromUrl)];
    const toRank = ROUTE_ORDER[normalizePath(toUrl)];
    if (Number.isFinite(fromRank) && Number.isFinite(toRank)) {
        return toRank >= fromRank ? 'forward' : 'backward';
    }
    return 'forward';
}

function prefetchForTransition(targetUrl) {
    if (!targetUrl) return;
    try {
        if (HTMLScriptElement.supports && HTMLScriptElement.supports('speculationrules')) {
            const spec = document.createElement('script');
            spec.type = 'speculationrules';
            spec.textContent = JSON.stringify({
                prefetch: [{ source: 'list', urls: [targetUrl], eagerness: 'immediate' }],
            });
            document.head.appendChild(spec);
            return;
        }
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = targetUrl;
        document.head.appendChild(link);
    } catch (_) {}
}

export function startGreenWipeTransition(targetUrl, mode = 'login', onNavigate = null) {
    if (navInProgress) {
        return;
    }
    navInProgress = true;

    const navigate = () => {
        if (typeof onNavigate === 'function') {
            onNavigate();
        } else if (targetUrl) {
            window.location.href = targetUrl;
        }
    };

    try {
        sessionStorage.setItem('hidara_green_wipe', JSON.stringify({
            ts: Date.now(),
            mode,
        }));
        sessionStorage.removeItem('hidara_slash_wipe');
    } catch (_) {}

    if (prefersReducedMotion()) {
        navigate();
        return;
    }

    if (targetUrl && mode === 'login') {
        prefetchForTransition(targetUrl);
    }

    const curtain = document.getElementById('hidaraGreenCurtain');
    if (!curtain) {
        navigate();
        return;
    }

    document.documentElement.dataset.wipeMode = mode;
    curtain.classList.remove('is-exiting');
    void curtain.offsetWidth;
    curtain.classList.add('is-entering');

    setTimeout(navigate, 330);
}

export function startSlashWipeTransition(targetUrl, dir = 'forward') {
    if (navInProgress) {
        return;
    }
    navInProgress = true;

    try {
        sessionStorage.setItem('hidara_slash_wipe', JSON.stringify({
            ts: Date.now(),
            dir,
        }));
        sessionStorage.removeItem('hidara_green_wipe');
    } catch (_) {}

    if (prefersReducedMotion()) {
        window.location.href = targetUrl;
        return;
    }

    prefetchForTransition(targetUrl);

    const curtain = document.getElementById('hidaraSlashCurtain');
    if (!curtain) {
        window.location.href = targetUrl;
        return;
    }

    document.documentElement.dataset.slashDir = dir;
    curtain.classList.remove('is-exiting');
    void curtain.offsetWidth;
    curtain.classList.add('is-entering');

    setTimeout(() => {
        window.location.href = targetUrl;
    }, 195);
}

window.hidaraStartGreenWipe = startGreenWipeTransition;

/* Intercept internal dashboard/karyawan links with fast slanted diagonal wipe (js-curtains-wipe) */
document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!link) return;
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }
    if (link.hasAttribute('download') || (link.target && link.target !== '_self')) {
        return;
    }

    let url;
    try {
        url = new URL(link.href, window.location.href);
    } catch (_) {
        return;
    }

    if (url.origin !== window.location.origin) {
        return;
    }
    if (url.pathname === window.location.pathname && url.search === window.location.search) {
        return;
    }

    event.preventDefault();
    const dir = resolveMenuDirection(window.location.href, url.href);
    startSlashWipeTransition(url.href, dir);
});

/* Clean up bfcache restoration */
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    navInProgress = false;
    logoutModal.reset();
    deleteModal.reset();
    document.getElementById('hidaraWipeCritical')?.remove();
    document.getElementById('hidaraGreenCurtain')?.classList.remove('is-entering', 'is-exiting');
    document.getElementById('hidaraSlashCurtain')?.classList.remove('is-entering', 'is-exiting');
    document.documentElement.classList.remove(
        'hidara-wipe-entering',
        'hidara-wipe-exiting',
        'hidara-slash-entering',
        'hidara-slash-exiting'
    );
    delete document.documentElement.dataset.wipeMode;
    delete document.documentElement.dataset.slashDir;
});

/* Modern logout confirmation modal with green clip-wipe transition */
const logoutModal = (() => {
    let pendingFormId = null;
    let previousFocus = null;
    let closeTimer = 0;
    let isSubmitting = false;

    const els = () => ({
        modal: document.getElementById('hidaraLogoutModal'),
        backdrop: document.getElementById('hidaraLogoutBackdrop'),
        cancelBtn: document.getElementById('hidaraLogoutCancelBtn'),
        closeBtn: document.getElementById('hidaraLogoutCloseBtn'),
        confirmBtn: document.getElementById('hidaraLogoutConfirmBtn'),
        spinner: document.getElementById('hidaraLogoutSpinner'),
        confirmText: document.getElementById('hidaraLogoutConfirmText'),
    });

    function isOpen() {
        const { modal } = els();
        return Boolean(modal && !modal.classList.contains('hidden'));
    }

    function setSubmittingState(submitting) {
        isSubmitting = submitting;
        const { cancelBtn, closeBtn, confirmBtn, spinner, confirmText } = els();
        [cancelBtn, closeBtn, confirmBtn].forEach((btn) => {
            if (btn) btn.disabled = submitting;
        });
        if (spinner) spinner.classList.toggle('hidden', !submitting);
        if (confirmText) confirmText.textContent = submitting ? 'Keluar...' : 'Ya, Keluar';
    }

    function reset() {
        clearTimeout(closeTimer);
        setSubmittingState(false);
        pendingFormId = null;
        previousFocus = null;
        const { modal } = els();
        if (modal) {
            modal.classList.remove('is-open', 'flex');
            modal.classList.add('hidden');
        }
    }

    function open(formId) {
        bind();
        const { modal, cancelBtn } = els();
        const form = document.getElementById(formId);
        if (!form) return;

        if (!modal) {
            startGreenWipeTransition(null, 'logout', () => form.submit());
            return;
        }

        clearTimeout(closeTimer);
        pendingFormId = formId;
        previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setSubmittingState(false);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        void modal.offsetWidth;
        modal.classList.add('is-open');

        requestAnimationFrame(() => {
            cancelBtn?.focus({ preventScroll: true });
        });
    }

    function close() {
        if (isSubmitting) return;
        const { modal } = els();
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.remove('is-open');
        const finalize = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            pendingFormId = null;
            if (previousFocus && document.contains(previousFocus)) {
                previousFocus.focus({ preventScroll: true });
            }
            previousFocus = null;
        };

        if (prefersReducedMotion()) {
            finalize();
            return;
        }

        clearTimeout(closeTimer);
        closeTimer = setTimeout(finalize, 220);
    }

    function confirmSubmit() {
        if (isSubmitting || !pendingFormId) return;
        const form = document.getElementById(pendingFormId);
        if (!form) {
            close();
            return;
        }
        setSubmittingState(true);
        startGreenWipeTransition(null, 'logout', () => form.submit());
    }

    function bind() {
        const { modal, backdrop, cancelBtn, closeBtn, confirmBtn } = els();
        if (!modal || modal.dataset.bound === 'true') return;
        modal.dataset.bound = 'true';

        backdrop?.addEventListener('click', close);
        cancelBtn?.addEventListener('click', close);
        closeBtn?.addEventListener('click', close);
        confirmBtn?.addEventListener('click', confirmSubmit);

        document.addEventListener('keydown', (e) => {
            if (!isOpen()) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                close();
                return;
            }
            if (e.key === 'Tab') {
                const focusable = [closeBtn, cancelBtn, confirmBtn].filter((el) => el && !el.disabled);
                if (focusable.length === 0) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        }, true);
    }

    return { open, close, reset, bind };
})();

window.hidaraConfirmLogout = function (formId) {
    logoutModal.open(formId);
};

/* Modern reusable delete confirmation modal */
const deleteModal = (() => {
    let currentOptions = null;
    let previousFocus = null;
    let closeTimer = 0;
    let isSubmitting = false;

    const escapeHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const els = () => ({
        modal: document.getElementById('hidaraDeleteModal'),
        backdrop: document.getElementById('hidaraDeleteBackdrop'),
        cancelBtn: document.getElementById('hidaraDeleteCancelBtn'),
        closeBtn: document.getElementById('hidaraDeleteCloseBtn'),
        confirmBtn: document.getElementById('hidaraDeleteConfirmBtn'),
        spinner: document.getElementById('hidaraDeleteSpinner'),
        titleEl: document.getElementById('hidaraDeleteTitle'),
        descEl: document.getElementById('hidaraDeleteDesc'),
        confirmText: document.getElementById('hidaraDeleteConfirmText'),
    });

    function isOpen() {
        const { modal } = els();
        return Boolean(modal && !modal.classList.contains('hidden'));
    }

    function setSubmittingState(submitting) {
        isSubmitting = submitting;
        const { cancelBtn, closeBtn, confirmBtn, spinner, confirmText } = els();
        [cancelBtn, closeBtn, confirmBtn].forEach((btn) => {
            if (btn) btn.disabled = submitting;
        });
        if (spinner) spinner.classList.toggle('hidden', !submitting);
        if (confirmText) {
            confirmText.textContent = submitting
                ? (currentOptions?.loadingLabel || 'Menghapus...')
                : (currentOptions?.confirmLabel || 'Ya, Hapus');
        }
    }

    function reset() {
        clearTimeout(closeTimer);
        currentOptions = null;
        previousFocus = null;
        setSubmittingState(false);
        const { modal } = els();
        if (modal) {
            modal.classList.remove('is-open', 'flex');
            modal.classList.add('hidden');
        }
    }

    function open(options = {}) {
        bind();
        const { modal, cancelBtn, titleEl, descEl } = els();
        if (!modal) return;

        clearTimeout(closeTimer);
        currentOptions = options;
        previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        if (titleEl) {
            titleEl.textContent = options.title || 'Hapus Data?';
        }
        if (descEl) {
            if (options.subject) {
                const prefix = options.prefix ?? 'Data ';
                const suffix = options.suffix ?? ' akan dihapus secara permanen dan tidak dapat dikembalikan.';
                descEl.innerHTML = `${escapeHtml(prefix)}<strong class="text-gray-700">${escapeHtml(options.subject)}</strong>${escapeHtml(suffix)}`;
            } else {
                descEl.textContent = options.description || 'Data yang dipilih akan dihapus secara permanen dan tidak dapat dikembalikan.';
            }
        }

        setSubmittingState(false);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        void modal.offsetWidth;
        modal.classList.add('is-open');

        requestAnimationFrame(() => {
            cancelBtn?.focus({ preventScroll: true });
        });
    }

    function close(force = false) {
        if (isSubmitting && !force) return;
        const { modal } = els();
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.remove('is-open');
        const finalize = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            currentOptions = null;
            if (previousFocus && document.contains(previousFocus)) {
                previousFocus.focus({ preventScroll: true });
            }
            previousFocus = null;
        };

        if (prefersReducedMotion()) {
            finalize();
            return;
        }

        clearTimeout(closeTimer);
        closeTimer = setTimeout(finalize, 220);
    }

    async function confirmSubmit() {
        if (isSubmitting || typeof currentOptions?.onConfirm !== 'function') return;
        setSubmittingState(true);
        try {
            await currentOptions.onConfirm();
        } finally {
            setSubmittingState(false);
            close(true);
        }
    }

    function bind() {
        const { modal, backdrop, cancelBtn, closeBtn, confirmBtn } = els();
        if (!modal || modal.dataset.bound === 'true') return;
        modal.dataset.bound = 'true';

        backdrop?.addEventListener('click', () => close());
        cancelBtn?.addEventListener('click', () => close());
        closeBtn?.addEventListener('click', () => close());
        confirmBtn?.addEventListener('click', confirmSubmit);

        document.addEventListener('keydown', (e) => {
            if (!isOpen()) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                close();
                return;
            }
            if (e.key === 'Tab') {
                const focusable = [closeBtn, cancelBtn, confirmBtn].filter((el) => el && !el.disabled);
                if (focusable.length === 0) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        }, true);
    }

    return { open, close, reset, bind };
})();

window.hidaraConfirmDelete = function (options) {
    deleteModal.open(options);
};

/* ── Smooth Scroll Reveal & Scroll Progress ── */
function initScrollAnimations() {
    window.__hidaraScrollInit = true;
    const scrollContainer = document.getElementById('appMain');
    const root = document.documentElement;

    if (!scrollContainer) {
        root.classList.remove('hidara-scroll-ready');
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        root.classList.remove('hidara-scroll-ready');
        scrollContainer.querySelectorAll('[data-scroll-reveal]').forEach((el) => {
            el.classList.add('is-revealed', 'is-reveal-settled');
        });
        return;
    }

    root.classList.add('hidara-scroll-ready');

    const progressWrap = document.getElementById('hidaraScrollProgress');
    const progressFill = progressWrap ? progressWrap.querySelector('span') : null;
    const topBar = document.getElementById('mobileTopBar');
    const scrollTopBtn = document.getElementById('hidaraScrollTopBtn');

    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', () => {
            scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    let scrollRaf = 0;
    function syncScrollChrome() {
        scrollRaf = 0;
        const top = scrollContainer.scrollTop;
        const maxScroll = Math.max(0, scrollContainer.scrollHeight - scrollContainer.clientHeight);
        const ratio = maxScroll > 8 ? Math.min(1, Math.max(0, top / maxScroll)) : 0;

        if (progressWrap && progressFill) {
            progressWrap.classList.toggle('is-active', maxScroll > 24 && top > 4);
            progressFill.style.transform = `scaleX(${ratio.toFixed(4)})`;
        }
        if (topBar) {
            topBar.classList.toggle('is-scrolled', top > 8);
        }
        if (scrollTopBtn) {
            scrollTopBtn.classList.toggle('is-visible', top > 220);
        }
    }

    const scheduleSyncChrome = () => {
        if (!scrollRaf) {
            scrollRaf = requestAnimationFrame(syncScrollChrome);
        }
    };

    scrollContainer.addEventListener('scroll', scheduleSyncChrome, { passive: true });
    window.addEventListener('resize', scheduleSyncChrome, { passive: true });

    const observed = new WeakSet();
    const pendingSettleTimers = new WeakMap();

    function markSettledSoon(el, delayMs) {
        const prev = pendingSettleTimers.get(el);
        if (prev) clearTimeout(prev);
        const timer = setTimeout(() => {
            if (el.classList.contains('is-revealed')) {
                el.classList.add('is-reveal-settled');
            }
            pendingSettleTimers.delete(el);
        }, 620 + delayMs);
        pendingSettleTimers.set(el, timer);
    }

    function revealElement(el, customDelayMs = null) {
        if (customDelayMs !== null) {
            el.style.setProperty('--reveal-delay', `${customDelayMs}ms`);
        }
        const delayMs = parseInt(el.style.getPropertyValue('--reveal-delay') || '0', 10) || 0;
        el.classList.add('is-revealed');
        markSettledSoon(el, delayMs);
    }

    function resetElementBelowFold(el) {
        const prev = pendingSettleTimers.get(el);
        if (prev) {
            clearTimeout(prev);
            pendingSettleTimers.delete(el);
        }
        el.classList.remove('is-revealed', 'is-reveal-settled');
    }

    const observer = new IntersectionObserver((entries) => {
        const curtainActive =
            root.classList.contains('hidara-wipe-entering') ||
            root.classList.contains('hidara-slash-entering');
        const batchDelayBase = curtainActive ? 110 : 0;

        let inBatchIdx = 0;
        entries.forEach((entry) => {
            const el = entry.target;
            if (entry.isIntersecting) {
                if (!el.classList.contains('is-revealed')) {
                    const hasExplicitDelay = el.dataset.scrollDelay !== undefined;
                    if (!hasExplicitDelay && !el.style.getPropertyValue('--reveal-delay')) {
                        const stagger = Math.min(inBatchIdx * 55, 220) + batchDelayBase;
                        el.style.setProperty('--reveal-delay', `${stagger}ms`);
                    }
                    inBatchIdx++;
                    revealElement(el);
                }
            } else if (entry.rootBounds && entry.boundingClientRect.top >= entry.rootBounds.bottom + 24) {
                if (el.getBoundingClientRect().height < scrollContainer.clientHeight * 0.9) {
                    resetElementBelowFold(el);
                }
            }
        });
    }, {
        root: scrollContainer,
        threshold: 0.06,
        rootMargin: '0px 0px -18px 0px',
    });

    function isIgnoredNode(el) {
        if (!(el instanceof Element)) return true;
        if (el.matches('script, style, [role="dialog"], .fixed')) return true;
        if (el.id === 'apiWarningBanner' || /modal|drawer|toast/i.test(el.id || '')) return true;
        return false;
    }

    function registerElement(el, delayMs = null) {
        if (isIgnoredNode(el) || observed.has(el)) return;
        if (!el.hasAttribute('data-scroll-reveal')) {
            el.setAttribute('data-scroll-reveal', '');
        }
        if (delayMs !== null) {
            el.dataset.scrollDelay = String(delayMs);
            el.style.setProperty('--reveal-delay', `${delayMs}ms`);
        }
        observed.add(el);
        observer.observe(el);
    }

    function discoverScrollTargets() {
        // 1. Register staggered grids first so their cards get clean row-aware delays
        scrollContainer.querySelectorAll('[data-scroll-grid]').forEach((grid) => {
            Array.from(grid.children).forEach((child, idx) => {
                if (!isIgnoredNode(child)) {
                    registerElement(child, Math.min((idx % 4) * 65, 210));
                }
            });
        });

        // 2. Register explicit [data-scroll-reveal] elements
        scrollContainer.querySelectorAll('[data-scroll-reveal]').forEach((el) => {
            const explicitDelay = el.dataset.scrollDelay !== undefined ? Number(el.dataset.scrollDelay) : null;
            registerElement(el, Number.isFinite(explicitDelay) ? explicitDelay : null);
        });

        // 3. Auto-enhance main page wrapper sections and top KPI card grids on pages without manual tags
        const pageWrap = Array.from(scrollContainer.children).find((el) => !isIgnoredNode(el));
        if (pageWrap && !isIgnoredNode(pageWrap)) {
            Array.from(pageWrap.children).forEach((section) => {
                if (isIgnoredNode(section)) return;
                if (section.classList.contains('grid')) {
                    Array.from(section.children).forEach((card, idx) => {
                        if (!isIgnoredNode(card) && !card.hasAttribute('data-scroll-grid')) {
                            registerElement(card, Math.min((idx % 4) * 65, 210));
                        }
                    });
                } else if (!section.hasAttribute('data-scroll-reveal') && !section.querySelector('[data-scroll-grid]')) {
                    registerElement(section);
                } else if (!section.hasAttribute('data-scroll-reveal')) {
                    const heading = section.firstElementChild;
                    if (heading && !isIgnoredNode(heading) && !heading.hasAttribute('data-scroll-grid')) {
                        registerElement(heading);
                    }
                }
            });
        }

        scheduleSyncChrome();
    }

    discoverScrollTargets();

    // Observe dynamic grid card updates (e.g. async API re-renders of plant/stock grids)
    const mutationTargets = scrollContainer.querySelectorAll('[data-scroll-grid], #activeBedsGrid, #plantedCardsGrid, #activePlantsGrid');
    const mutObserver = new MutationObserver((mutations) => {
        let updated = false;
        mutations.forEach((m) => {
            if (m.type === 'childList' && m.addedNodes.length > 0 && m.target instanceof Element) {
                Array.from(m.target.children).forEach((child, idx) => {
                    if (!isIgnoredNode(child)) {
                        registerElement(child, Math.min((idx % 4) * 65, 210));
                        updated = true;
                    }
                });
            }
        });
        if (updated) {
            scheduleSyncChrome();
        }
    });
    mutationTargets.forEach((t) => mutObserver.observe(t, { childList: true }));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollAnimations, { once: true });
} else {
    initScrollAnimations();
}

/* --------------------------------------------------------------------------
 * Shared Form Validation & API Error Formatting Helpers
 * -------------------------------------------------------------------------- */
const DEFAULT_FIELD_LABELS = {
    nama: 'Nama',
    nama_barang: 'Nama Barang',
    jenis: 'Kategori',
    satuan: 'Satuan',
    jumlah_stok: 'Jumlah Stok',
    stok_minimum: 'Batas Stok Minimum',
    varietas: 'Varietas',
    kode_tanaman: 'Kode Tanaman',
    tanggal_tanam: 'Tanggal Tanam',
    tanggal_panen: 'Estimasi Panen',
    status: 'Status Fase',
    keterangan: 'Keterangan',
    plant_id: 'Batch Tanaman',
    tanggal_pengamatan: 'Tanggal Pengamatan',
    umur_tanaman: 'Umur Tanaman (Hari)',
    tinggi_cm: 'Tinggi (cm)',
    jumlah_daun: 'Jumlah Daun',
    berat_gram: 'Berat (gram)',
    ph_air: 'pH Air',
    ec: 'EC (mS/cm)',
    suhu_air: 'Suhu Air',
    kelembapan_persen: 'Kelembapan (%)',
    catatan: 'Catatan Kondisi',
    username: 'Username',
    password: 'Kata Sandi',
    image: 'Foto Daun',
    file: 'Foto Daun',
};

function escapeErrorHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function normalizeErrorFieldKey(rawField, loc) {
    if (typeof rawField === 'string' && rawField.trim() !== '') {
        return rawField.trim().split('.').pop();
    }
    if (Array.isArray(loc) && loc.length > 0) {
        const filtered = loc.filter((part) => !['body', 'query', 'path', 'form'].includes(String(part)));
        const candidate = filtered.length > 0 ? filtered[filtered.length - 1] : loc[loc.length - 1];
        return candidate !== undefined && candidate !== null ? String(candidate) : '';
    }
    if (typeof loc === 'string' && loc.trim() !== '') {
        return loc.trim().split('.').pop();
    }
    return '';
}

function formatErrorFieldLabel(fieldKey, fieldLabels) {
    if (!fieldKey) return '';
    if (fieldLabels && Object.prototype.hasOwnProperty.call(fieldLabels, fieldKey)) {
        return fieldLabels[fieldKey];
    }
    if (Object.prototype.hasOwnProperty.call(DEFAULT_FIELD_LABELS, fieldKey)) {
        return DEFAULT_FIELD_LABELS[fieldKey];
    }
    return fieldKey
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (ch) => ch.toUpperCase());
}

function cleanApiValidationMessage(rawMsg) {
    let msg = String(rawMsg ?? '').trim();
    if (!msg) return 'Input tidak valid.';
    msg = msg.replace(/^Value error,\s*/i, '').replace(/^Assertion failed,\s*/i, '').trim();

    const translations = [
        [/^Field required$/i, 'Wajib diisi.'],
        [/^Input should be a valid date(?: or datetime)?$/i, 'Format tanggal tidak valid.'],
        [/^Input should be a valid number.*$/i, 'Harus berupa angka yang valid.'],
        [/^Input should be a valid integer.*$/i, 'Harus berupa bilangan bulat yang valid.'],
        [/^Input should be greater than or equal to (.+)$/i, 'Nilai minimal $1.'],
        [/^Input should be less than or equal to (.+)$/i, 'Nilai maksimal $1.'],
        [/^String should have at least (\d+) characters?$/i, 'Minimal $1 karakter.'],
        [/^String should have at most (\d+) characters?$/i, 'Maksimal $1 karakter.'],
    ];
    for (const [pattern, replacement] of translations) {
        if (pattern.test(msg)) {
            msg = msg.replace(pattern, replacement);
            break;
        }
    }
    return msg;
}

window.hidaraParseApiError = function (json, fallback = 'Terjadi kesalahan saat memproses data.', fieldLabels = {}) {
    if (!json || typeof json !== 'object') {
        return { items: [], text: fallback, firstField: null };
    }

    const items = [];
    const pushItem = (rawField, loc, rawMsg) => {
        const field = normalizeErrorFieldKey(rawField, loc);
        const label = formatErrorFieldLabel(field, fieldLabels);
        const msg = cleanApiValidationMessage(rawMsg);
        items.push({ field, label, msg });
    };

    if (Array.isArray(json.errors) && json.errors.length > 0) {
        json.errors.forEach((entry) => {
            if (typeof entry === 'string') {
                pushItem('', null, entry);
            } else if (entry && typeof entry === 'object') {
                pushItem(entry.field || entry.path, entry.loc, entry.message || entry.msg || entry.detail || JSON.stringify(entry));
            }
        });
    } else if (json.errors && typeof json.errors === 'object' && !Array.isArray(json.errors)) {
        Object.entries(json.errors).forEach(([fieldKey, val]) => {
            if (Array.isArray(val)) {
                val.forEach((m) => pushItem(fieldKey, null, m));
            } else if (val !== null && val !== undefined) {
                pushItem(fieldKey, null, String(val));
            }
        });
    } else if (Array.isArray(json.detail) && json.detail.length > 0) {
        json.detail.forEach((entry) => {
            if (typeof entry === 'string') {
                pushItem('', null, entry);
            } else if (entry && typeof entry === 'object') {
                pushItem(entry.field, entry.loc, entry.msg || entry.message || JSON.stringify(entry));
            }
        });
    }

    if (items.length > 0) {
        const lines = items.map((item) => {
            if (!item.label) return item.msg;
            const lowerMsg = item.msg.toLowerCase();
            const lowerLabel = item.label.toLowerCase();
            return lowerMsg.startsWith(lowerLabel) ? item.msg : `${item.label}: ${item.msg}`;
        });
        const firstField = items.find((item) => item.field)?.field || null;
        return { items, text: lines.join(' | '), firstField };
    }

    if (typeof json.detail === 'string' && json.detail.trim() !== '') {
        return { items: [], text: cleanApiValidationMessage(json.detail), firstField: null };
    }
    if (typeof json.message === 'string' && json.message.trim() !== '') {
        return { items: [], text: json.message.trim(), firstField: null };
    }

    return { items: [], text: fallback, firstField: null };
};

const ERROR_RING_CLASSES = ['border-rose-400', 'ring-2', 'ring-rose-500/20'];

function clearFieldHighlight(el) {
    if (!el || !el.classList) return;
    el.classList.remove(...ERROR_RING_CLASSES);
}

window.hidaraRenderFormError = function (boxEl, errorInput, fieldElementMap = {}) {
    Object.values(fieldElementMap).forEach((el) => clearFieldHighlight(el));

    if (!boxEl) return;
    if (!errorInput) {
        boxEl.classList.add('hidden');
        boxEl.innerHTML = '';
        return;
    }

    let parsed;
    if (typeof errorInput === 'string') {
        parsed = { items: [], text: errorInput, firstField: null };
    } else if (Array.isArray(errorInput.items)) {
        parsed = errorInput;
    } else {
        const field = errorInput.field || null;
        const label = errorInput.label || '';
        const msg = errorInput.message || errorInput.msg || errorInput.text || 'Periksa kembali input Anda.';
        parsed = {
            items: [{ field, label, msg }],
            text: label ? `${label}: ${msg}` : msg,
            firstField: field,
        };
    }

    if (parsed.items.length > 1) {
        const listHtml = parsed.items
            .map((item) => {
                const prefix = item.label && !item.msg.toLowerCase().startsWith(item.label.toLowerCase())
                    ? `<strong class="font-semibold">${escapeErrorHtml(item.label)}:</strong> `
                    : '';
                return `<li>${prefix}${escapeErrorHtml(item.msg)}</li>`;
            })
            .join('');
        boxEl.innerHTML = `<p class="font-semibold mb-1">Periksa kembali bagian yang salah:</p><ul class="list-disc pl-4 space-y-0.5">${listHtml}</ul>`;
    } else if (parsed.items.length === 1) {
        const item = parsed.items[0];
        if (item.label && !item.msg.toLowerCase().startsWith(item.label.toLowerCase())) {
            boxEl.innerHTML = `<strong class="font-semibold">${escapeErrorHtml(item.label)}:</strong> ${escapeErrorHtml(item.msg)}`;
        } else {
            boxEl.textContent = item.msg;
        }
    } else {
        boxEl.textContent = parsed.text;
    }

    boxEl.classList.remove('hidden');

    let focusedEl = null;
    parsed.items.forEach((item) => {
        if (!item.field) return;
        const targetEl = fieldElementMap[item.field];
        if (targetEl && targetEl.classList) {
            targetEl.classList.add(...ERROR_RING_CLASSES);
            if (!targetEl.dataset.hidaraClearBound) {
                const clearSelf = () => clearFieldHighlight(targetEl);
                targetEl.addEventListener('input', clearSelf);
                targetEl.addEventListener('change', clearSelf);
                targetEl.dataset.hidaraClearBound = '1';
            }
            if (!focusedEl) {
                focusedEl = targetEl;
            }
        }
    });

    if (focusedEl && typeof focusedEl.focus === 'function') {
        try {
            focusedEl.focus({ preventScroll: false });
        } catch (_) {}
    } else if (typeof boxEl.scrollIntoView === 'function') {
        boxEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
};

/* --------------------------------------------------------------------------
 * Progressive Web App (Service Worker, Install Prompt & Offline Banner)
 * -------------------------------------------------------------------------- */
(function initPwa() {
    let deferredInstallPrompt = null;

    function isRunningStandalone() {
        return Boolean(
            (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
            window.navigator.standalone === true
        );
    }

    function toggleInstallButtons(visible) {
        document.querySelectorAll('[data-pwa-install]').forEach((btn) => {
            btn.classList.toggle('hidden', !visible);
            btn.classList.toggle('flex', visible && !btn.dataset.pwaInline);
            btn.classList.toggle('inline-flex', visible && btn.dataset.pwaInline === 'true');
        });
    }

    function ensureOfflineBanner() {
        let banner = document.getElementById('hidaraOfflineBanner');
        if (banner) return banner;
        banner = document.createElement('div');
        banner.id = 'hidaraOfflineBanner';
        banner.setAttribute('role', 'status');
        banner.setAttribute('aria-live', 'polite');
        banner.className = 'hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-[70] items-center gap-2 px-4 py-2.5 rounded-full bg-amber-950/90 text-amber-100 text-xs font-medium shadow-lg backdrop-blur border border-amber-400/30';
        banner.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span><span>Koneksi terputus &mdash; mode offline</span>';
        document.body.appendChild(banner);
        return banner;
    }

    function syncOnlineState() {
        const isOffline = navigator.onLine === false;
        const banner = document.getElementById('hidaraOfflineBanner') || (isOffline ? ensureOfflineBanner() : null);
        if (!banner) return;
        banner.classList.toggle('hidden', !isOffline);
        banner.classList.toggle('flex', isOffline);
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        if (isRunningStandalone()) return;
        deferredInstallPrompt = event;
        toggleInstallButtons(true);
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        toggleInstallButtons(false);
    });

    document.addEventListener('click', async (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-pwa-install]') : null;
        if (!trigger || !deferredInstallPrompt) return;

        trigger.disabled = true;
        try {
            await deferredInstallPrompt.prompt();
            const choice = await deferredInstallPrompt.userChoice;
            if (choice && choice.outcome === 'accepted') {
                toggleInstallButtons(false);
            }
        } catch (_) {
        } finally {
            deferredInstallPrompt = null;
            trigger.disabled = false;
        }
    });

    window.addEventListener('online', syncOnlineState);
    window.addEventListener('offline', syncOnlineState);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncOnlineState, { once: true });
    } else {
        syncOnlineState();
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        }, { once: true });
    }
})();
