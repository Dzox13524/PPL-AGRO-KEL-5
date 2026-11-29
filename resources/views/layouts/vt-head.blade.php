<script>
    (function () {
        const root = document.documentElement;
        const reduce = () => Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

        function runCurtainReveal({ storageKey, criticalBg, curtainId, enteringClass, exitingClass, attrName, attrDefault, cleanupMs }) {
            let value = null;
            try {
                const raw = sessionStorage.getItem(storageKey);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    sessionStorage.removeItem(storageKey);
                    if (parsed && (Date.now() - Number(parsed.ts || 0)) < 12000) {
                        value = parsed.mode || parsed.dir || attrDefault;
                    }
                }
            } catch (_) {}

            if (!value || reduce()) {
                return false;
            }

            root.classList.add(enteringClass);
            root.dataset[attrName] = value;

            const criticalStyle = document.createElement('style');
            criticalStyle.id = 'hidaraWipeCritical';
            criticalStyle.textContent =
                `html.${enteringClass},html.${enteringClass} body{background:${criticalBg}!important;}` +
                `#${curtainId}{position:fixed;inset:0;z-index:9999;pointer-events:none;visibility:visible!important;}` +
                `#${curtainId} > div{position:absolute;inset:0;background:${criticalBg};clip-path:none!important;transform:none!important;}`;
            document.head.appendChild(criticalStyle);

            let cleaned = false;
            function cleanupAll() {
                if (cleaned) return;
                cleaned = true;
                const curtain = document.getElementById(curtainId);
                if (curtain) {
                    curtain.classList.remove('is-entering', 'is-exiting');
                }
                criticalStyle.remove();
                root.classList.remove(enteringClass, exitingClass);
                delete root.dataset[attrName];
            }

            function startReveal() {
                const curtain = document.getElementById(curtainId);
                if (!curtain) {
                    cleanupAll();
                    return;
                }

                let checks = 0;
                function waitForStylesheetAndReveal() {
                    const styleReady = getComputedStyle(curtain).overflow === 'hidden';
                    if (!styleReady && checks < 30) {
                        checks++;
                        requestAnimationFrame(waitForStylesheetAndReveal);
                        return;
                    }

                    criticalStyle.remove();
                    void curtain.offsetWidth;
                    curtain.classList.add('is-exiting');
                    root.classList.remove(enteringClass);
                    root.classList.add(exitingClass);

                    setTimeout(cleanupAll, cleanupMs);
                }

                waitForStylesheetAndReveal();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startReveal, { once: true });
            } else {
                startReveal();
            }

            setTimeout(cleanupAll, 2400);
            return true;
        }

        const handledClipWipe = runCurtainReveal({
            storageKey: 'hidara_green_wipe',
            criticalBg: '#0f5f38',
            curtainId: 'hidaraGreenCurtain',
            enteringClass: 'hidara-wipe-entering',
            exitingClass: 'hidara-wipe-exiting',
            attrName: 'wipeMode',
            attrDefault: 'login',
            cleanupMs: 390,
        });

        if (!handledClipWipe) {
            runCurtainReveal({
                storageKey: 'hidara_slash_wipe',
                criticalBg: '#1a9e5f',
                curtainId: 'hidaraSlashCurtain',
                enteringClass: 'hidara-slash-entering',
                exitingClass: 'hidara-slash-exiting',
                attrName: 'slashDir',
                attrDefault: 'forward',
                cleanupMs: 250,
            });
        }

        if ('IntersectionObserver' in window && !reduce()) {
            root.classList.add('hidara-scroll-ready');
            setTimeout(() => {
                if (!window.__hidaraScrollInit) {
                    root.classList.remove('hidara-scroll-ready');
                }
            }, 2500);
        }
    })();
</script>
