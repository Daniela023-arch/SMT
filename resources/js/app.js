(() => {
    // Indicador global para peticiones, cargas, navegaciones y formularios.
    const loader = () => document.getElementById('multiverse-page-loader');
    let loaderTimer;
    let pendingWaits = 0;

    function revealPageLoader() {
        const element = loader();
        if (!element) return;
        element.classList.add('is-visible');
        element.setAttribute('aria-hidden', 'false');
    }

    function concealPageLoader() {
        clearTimeout(loaderTimer);
        const element = loader();
        if (!element) return;
        element.classList.remove('is-visible');
        element.setAttribute('aria-hidden', 'true');
    }

    function beginPageWait() {
        pendingWaits += 1;
        if (pendingWaits !== 1) return;

        //Hace que la opcion "cargando" se muestre después de 140ms
        clearTimeout(loaderTimer);
        loaderTimer = setTimeout(() => {
            if (pendingWaits > 0) revealPageLoader();
        }, 140);
    }

    function finishPageWait() {
        pendingWaits = Math.max(0, pendingWaits - 1);
        if (pendingWaits === 0) concealPageLoader();
    }

    function resetPageWaits() {
        pendingWaits = 0;
        concealPageLoader();
    }

    function animatePageEntrance() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const main = document.querySelector('main');
        if (!main) return;

        main.animate(
            [
                { opacity: 0, transform: 'translateY(8px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ],
            { duration: 360, easing: 'cubic-bezier(.2,.75,.25,1)' },
        );

        const cards = [...main.querySelectorAll('article, [data-page-animate]')]
            .filter((element, index, items) => items.indexOf(element) === index)
            .slice(0, 10);

        cards.forEach((card, index) => {
            card.animate(
                [
                    { opacity: 0, transform: 'translateY(12px) scale(.99)' },
                    { opacity: 1, transform: 'translateY(0) scale(1)' },
                ],
                {
                    duration: 420,
                    delay: Math.min(index * 55, 385),
                    easing: 'cubic-bezier(.2,.75,.25,1)',
                },
            );
        });
    }

    function schedulePageEntrance() {
        requestAnimationFrame(() => requestAnimationFrame(animatePageEntrance));
    }

    const observedChartAreas = new WeakSet();

    function whenChartEntersView(element, animate) {
        if (!element || observedChartAreas.has(element)) return;
        observedChartAreas.add(element);

        const play = () => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            animate();
        };

        if (!('IntersectionObserver' in window)) {
            play();
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) return;
            observer.disconnect();
            play();
        }, { threshold: .2 });
        observer.observe(element);
    }

    function animateDashboardCharts() {
        document.querySelectorAll('[data-chart-root]').forEach((chart) => {
            whenChartEntersView(chart, () => {
                chart.querySelectorAll('[data-chart-bar]').forEach((bar, index) => {
                    bar.animate(
                        [{ transform: 'scaleY(0)', opacity: .35 }, { transform: 'scaleY(1)', opacity: 1 }],
                        { duration: 1250, delay: Math.min(index * 100, 900), easing: 'cubic-bezier(.2,.75,.25,1)' },
                    );
                });

                chart.querySelectorAll('[data-chart-donut]').forEach((donut) => {
                    donut.animate(
                        [
                            { opacity: .35, transform: 'scale(.72) rotate(-45deg)' },
                            { opacity: 1, transform: 'scale(1) rotate(0)' },
                        ],
                        { duration: 1150, easing: 'cubic-bezier(.2,.75,.25,1)' },
                    );
                });
            });
        });
    }

    function scheduleDashboardCharts() {
        requestAnimationFrame(() => requestAnimationFrame(animateDashboardCharts));
    }

    function installLivewireLoaderHook() {
        if (!window.Livewire || window.__multiverseLoaderHookInstalled) return;
        window.__multiverseLoaderHookInstalled = true;

        window.Livewire.hook('request', ({ succeed, fail }) => {
            beginPageWait();
            let finished = false;
            const finish = () => {
                if (finished) return;
                finished = true;
                finishPageWait();
            };
            succeed(finish);
            fail(finish);
        });
    }

    function installInventoryMotionHook() {
        if (!window.Livewire || window.__multiverseInventoryMotionHookInstalled) return;
        window.__multiverseInventoryMotionHookInstalled = true;

        const changedStockValues = new WeakSet();

        window.Livewire.hook('morph.updating', ({ el, toEl }) => {
            if (!(el instanceof Element) || !(toEl instanceof Element) || !el.matches('[data-stock-value]')) return;
            if (el.textContent.trim() !== toEl.textContent.trim()) changedStockValues.add(el);
        });

        window.Livewire.hook('morph.updated', ({ el }) => {
            if (!(el instanceof Element) || !changedStockValues.has(el)) return;
            changedStockValues.delete(el);
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || typeof el.animate !== 'function') return;

            const row = el.closest('[data-stock-row]');
            row?.animate(
                [{ backgroundColor: 'rgba(16, 185, 129, .16)' }, { backgroundColor: 'rgba(16, 185, 129, 0)' }],
                { duration: 850, easing: 'ease-out' },
            );
            el.animate(
                [
                    { color: '#047857', transform: 'scale(1.12)' },
                    { color: getComputedStyle(el).color, transform: 'scale(1)' },
                ],
                { duration: 650, easing: 'cubic-bezier(.2,.75,.25,1)' },
            );
        });
    }

    document.addEventListener('livewire:init', installLivewireLoaderHook);
    document.addEventListener('livewire:init', installInventoryMotionHook);
    installLivewireLoaderHook();
    installInventoryMotionHook();
    document.addEventListener('livewire:navigate', beginPageWait);
    document.addEventListener('livewire:navigated', () => {
        finishPageWait();
        schedulePageEntrance();
        scheduleDashboardCharts();
    });
    window.addEventListener('pageshow', resetPageWaits);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedulePageEntrance, { once: true });
    } else {
        schedulePageEntrance();
    }

    for (const eventName of ['livewire-upload-start']) {
        document.addEventListener(eventName, beginPageWait, true);
    }
    for (const eventName of ['livewire-upload-finish', 'livewire-upload-error', 'livewire-upload-cancel']) {
        document.addEventListener(eventName, finishPageWait, true);
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('wire:navigate') || link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-page-loader')) return;

        const destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin || destination.href === window.location.href || (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash)) return;
        beginPageWait();
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-no-page-loader')) return;
        if ([...form.attributes].some(({ name }) => name.startsWith('wire:submit'))) return;
        beginPageWait();
    }, true);

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const toggle = event.target.closest('[data-password-toggle]');
        if (!toggle) return;

        const input = document.getElementById(toggle.getAttribute('data-password-toggle'));
        if (!(input instanceof HTMLInputElement)) return;

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(showPassword));
        toggle.setAttribute('aria-label', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
        toggle.querySelector('[data-password-icon="show"]')?.classList.toggle('hidden', showPassword);
        toggle.querySelector('[data-password-icon="hide"]')?.classList.toggle('hidden', !showPassword);
        input.focus({ preventScroll: true });
    });

    function animateTenantGrowth() {
        const line = document.querySelector('[data-tenant-growth-line]');
        const area = document.querySelector('[data-tenant-growth-area]');
        const points = [...document.querySelectorAll('[data-tenant-growth-point]')];
        const chart = line?.closest('[data-tenant-growth-chart]');
        if (!line || !area || !points.length || !chart) return;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            line.style.strokeDasharray = 'none';
            line.style.strokeDashoffset = '0';
            line.style.opacity = '1';
            area.style.opacity = '1';
            points.forEach((point) => { point.style.opacity = '1'; });
            return;
        }

        whenChartEntersView(chart, () => {
            // Se dibuja al entrar en pantalla, para que no termine antes de que el usuario la vea.
            const length = line.getTotalLength();
            const duration = 1800;
            line.style.strokeDasharray = `${length}`;
            line.style.strokeDashoffset = `${length}`;
            line.animate(
                [{ opacity: 0, strokeDashoffset: length }, { opacity: 1, strokeDashoffset: 0 }],
                { duration, easing: 'cubic-bezier(.45,0,.2,1)', fill: 'forwards' },
            );
            area.animate([{ opacity: 0 }, { opacity: 1 }], { duration, easing: 'cubic-bezier(.45,0,.2,1)', fill: 'forwards' });
            points.forEach((point, index) => {
                const progress = points.length > 1 ? index / (points.length - 1) : 0.5;
                point.animate(
                    [{ opacity: 0, transform: 'translateY(5px) scale(.55)' }, { opacity: 1, transform: 'translateY(0) scale(1)' }],
                    { duration: 420, delay: progress * (duration - 350), easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'forwards' },
                );
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', animateTenantGrowth, { once: true });
        document.addEventListener('DOMContentLoaded', scheduleDashboardCharts, { once: true });
    } else {
        requestAnimationFrame(animateTenantGrowth);
        scheduleDashboardCharts();
    }
    document.addEventListener('livewire:navigated', () => {
        requestAnimationFrame(animateTenantGrowth);
    });

    const activeScanners = new WeakMap();
    const formats = ['qr_code', 'ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e', 'itf', 'data_matrix', 'pdf417', 'aztec'];
    const lookupTimers = new WeakMap();
    const lookupControllers = new WeakMap();

    function lookupResultPanel(root) {
        return root.closest('section')?.querySelector('[data-barcode-lookup-panel]') ?? root;
    }

    function resetProductLookup(root) {
        const panel = lookupResultPanel(root);
        panel.querySelector('[data-barcode-lookup-product]')?.classList.add('hidden');
        panel.querySelector('[data-barcode-lookup-error]')?.classList.add('hidden');
        const empty = panel.querySelector('[data-barcode-lookup-empty]');
        empty?.classList.remove('hidden');
        const message = panel.querySelector('[data-barcode-lookup-message]');
        if (message) message.textContent = 'Listo para escanear';
    }

    async function lookupProduct(root, code) {
        const panel = lookupResultPanel(root);
        const oldController = lookupControllers.get(root);
        oldController?.abort();

        if (!code) {
            resetProductLookup(root);
            return;
        }

        const empty = panel.querySelector('[data-barcode-lookup-empty]');
        empty?.classList.remove('hidden');
        panel.querySelector('[data-barcode-lookup-product]')?.classList.add('hidden');
        panel.querySelector('[data-barcode-lookup-error]')?.classList.add('hidden');
        const message = panel.querySelector('[data-barcode-lookup-message]');
        if (message) message.textContent = 'Consultando código…';

        const controller = new AbortController();
        lookupControllers.set(root, controller);

        try {
            const url = new URL(root.dataset.barcodeLookupUrl, window.location.origin);
            url.searchParams.set('codigo', code);
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const body = await response.json();

            if (!response.ok) {
                const firstValidationError = body.errors ? Object.values(body.errors).flat()[0] : null;
                throw new Error(body.message || firstValidationError || 'No encontramos ese código en este almacén.');
            }

            const product = body.data;
            const productPanel = panel.querySelector('[data-barcode-lookup-product]');
            const error = panel.querySelector('[data-barcode-lookup-error]');
            const image = panel.querySelector('[data-barcode-product-image]');
            const placeholder = panel.querySelector('[data-barcode-product-placeholder]');
            const setText = (selector, value) => {
                const element = panel.querySelector(selector);
                if (element) element.textContent = value ?? '';
            };
            const showOptional = (selector, value) => {
                const element = panel.querySelector(selector);
                if (!element) return;
                element.textContent = value ?? '';
                element.classList.toggle('hidden', !value);
            };

            setText('[data-barcode-product-name]', product.nombre);
            setText('[data-barcode-product-sku]', product.sku);
            setText('[data-barcode-product-category]', product.categoria);
            setText('[data-barcode-product-stock]', Number(product.existencia).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));
            setText('[data-barcode-product-location]', product.ubicaciones?.length ? product.ubicaciones.join(', ') : '—');
            setText('[data-barcode-product-minimum]', Number(product.stock_minimo).toLocaleString('es-MX', { minimumFractionDigits: 0, maximumFractionDigits: 3 }));
            showOptional('[data-barcode-product-spec]', product.especificacion ? `Medida: ${product.especificacion}` : '');
            const packageText = product.unidad_empaque
                ? `Empaque: ${product.unidad_empaque}${product.cantidad_por_empaque ? ` · ${Number(product.cantidad_por_empaque).toLocaleString('es-MX')} ${product.unidad}` : ''}`
                : '';
            showOptional('[data-barcode-product-package]', packageText);

            if (product.imagen_url) {
                image.src = product.imagen_url;
                image.alt = product.nombre;
                image.classList.remove('hidden');
                placeholder?.classList.add('hidden');
            } else {
                image.removeAttribute('src');
                image.classList.add('hidden');
                placeholder?.classList.remove('hidden');
            }

            const status = panel.querySelector('[data-barcode-product-status]');
            status.textContent = product.estado;
            status.className = `rounded-full px-3 py-1 text-xs font-bold ${product.estado === 'Disponible' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200'}`;
            empty?.classList.add('hidden');
            error?.classList.add('hidden');
            productPanel?.classList.remove('hidden');
            root.querySelector('[data-barcode-status]').textContent = 'Producto encontrado en este almacén.';
        } catch (lookupError) {
            if (lookupError.name === 'AbortError') return;
            const error = panel.querySelector('[data-barcode-lookup-error]');
            const errorMessage = lookupError.message || 'No se pudo consultar el producto. Revisa tu conexión.';
            if (error) {
                error.textContent = errorMessage;
                error.classList.remove('hidden');
            }
            empty?.classList.add('hidden');
            panel.querySelector('[data-barcode-lookup-product]')?.classList.add('hidden');
            root.querySelector('[data-barcode-status]').textContent = errorMessage;
        }
    }

    document.addEventListener('input', (event) => {
        if (!(event.target instanceof Element)) return;
        const input = event.target.closest('[data-barcode-lookup-input]');
        const root = input?.closest('[data-barcode-lookup]');
        if (!input || !root) return;
        const panel = lookupResultPanel(root);

        clearTimeout(lookupTimers.get(root));
        lookupControllers.get(root)?.abort();
        const code = input.value.trim();
        if (!code) {
            lookupProduct(root, '');
            return;
        }
        panel.querySelector('[data-barcode-lookup-product]')?.classList.add('hidden');
        panel.querySelector('[data-barcode-lookup-error]')?.classList.add('hidden');
        panel.querySelector('[data-barcode-lookup-empty]')?.classList.remove('hidden');
        const message = panel.querySelector('[data-barcode-lookup-message]');
        if (message) message.textContent = 'Leyendo código…';
        lookupTimers.set(root, setTimeout(() => lookupProduct(root, code), 250));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || !(event.target instanceof Element)) return;
        const input = event.target.closest('[data-barcode-lookup-input]');
        const root = input?.closest('[data-barcode-lookup]');
        if (!input || !root) return;

        event.preventDefault();
        clearTimeout(lookupTimers.get(root));
        lookupProduct(root, input.value.trim());
    });

    function stopScanner(root, message = 'Cámara detenida.') {
        const scanner = activeScanners.get(root);
        if (scanner) {
            scanner.stream.getTracks().forEach((track) => track.stop());
            scanner.video.srcObject = null;
            scanner.video.classList.add('hidden');
            activeScanners.delete(root);
        }

        const status = root.querySelector('[data-barcode-status]');
        root.querySelector('[data-barcode-start]')?.classList.remove('hidden');
        root.querySelector('[data-barcode-stop]')?.classList.add('hidden');
        if (status) status.textContent = message;
    }

    async function startScanner(root) {
        const video = root.querySelector('[data-barcode-video]');
        const status = root.querySelector('[data-barcode-status]');

        if (!('BarcodeDetector' in window)) {
            status.textContent = 'Este navegador no puede escanear con cámara. Usa un lector USB/Bluetooth o escribe el código.';
            return;
        }

        if (!navigator.mediaDevices?.getUserMedia) {
            status.textContent = 'La cámara requiere localhost o una conexión HTTPS. Puedes usar un lector o escribir el código.';
            return;
        }

        try {
            const supported = await window.BarcodeDetector.getSupportedFormats();
            const detector = new window.BarcodeDetector({ formats: formats.filter((format) => supported.includes(format)) });
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            video.classList.remove('hidden');
            root.querySelector('[data-barcode-start]')?.classList.add('hidden');
            root.querySelector('[data-barcode-stop]')?.classList.remove('hidden');
            await video.play();
            status.textContent = 'Apunta la cámara al código. Se buscará automáticamente.';
            activeScanners.set(root, { detector, stream, video, awaitingClear: false });

            const scan = async () => {
                if (!root.isConnected || !activeScanners.has(root)) return;

                try {
                    const [result] = await detector.detect(video);
                    const scanner = activeScanners.get(root);
                    if (result?.rawValue && scanner && !scanner.awaitingClear) {
                        scanner.awaitingClear = true;
                        const input = root.querySelector('input[wire\\:model]');
                        input.value = result.rawValue;
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                        status.textContent = `Código detectado: ${result.rawValue}. Retira el artículo para escanear el siguiente.`;
                        root.querySelector('[data-barcode-submit]')?.click();
                    } else if (!result?.rawValue && scanner) {
                        scanner.awaitingClear = false;
                    }
                } catch (error) {
                    stopScanner(root, 'No se pudo leer el código. Intenta con más luz o escribe el código.');
                    return;
                }

                requestAnimationFrame(scan);
            };

            requestAnimationFrame(scan);
        } catch (error) {
            stopScanner(root, error.name === 'NotAllowedError' ? 'Da permiso de cámara al navegador para escanear.' : 'No se pudo iniciar la cámara. Usa un lector o escribe el código.');
        }
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const start = event.target.closest('[data-barcode-start]');
        if (start) {
            const root = start.closest('[data-barcode-scanner]');
            if (root) startScanner(root);
            return;
        }

        const stop = event.target.closest('[data-barcode-stop]');
        if (stop) {
            const root = stop.closest('[data-barcode-scanner]');
            if (root) stopScanner(root);
        }
    });

    document.addEventListener('livewire:navigating', () => {
        document.querySelectorAll('[data-barcode-scanner]').forEach((root) => stopScanner(root));
    });

    const focusBarcodeInput = () => {
        const input = document.querySelector('[data-barcode-input]');
        if (input && !input.disabled) input.focus({ preventScroll: true });
    };
    document.addEventListener('livewire:navigated', () => setTimeout(focusBarcodeInput, 50));
    document.addEventListener('barcode-ready', () => setTimeout(focusBarcodeInput, 50));
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', focusBarcodeInput, { once: true });
    else setTimeout(focusBarcodeInput, 50);
})();
