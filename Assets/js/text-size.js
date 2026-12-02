/* Shared text-size control for every rendered page. */
(() => {
    const storageKey = 'ibhims-text-size';
    const sizes = [100, 110, 125, 140];
    let size = 100;

    try {
        const saved = Number(window.localStorage.getItem(storageKey));
        if (sizes.includes(saved)) size = saved;
    } catch (_) {
        // The control still works when browser storage is unavailable.
    }

    function fitModalViewport() {
        let scale = size / 100;
        if (document.body) {
            const probe = document.createElement('div');
            probe.style.cssText = 'position:absolute;width:100px;height:100px;visibility:hidden;pointer-events:none';
            document.body.appendChild(probe);
            const measuredScale = probe.getBoundingClientRect().height / probe.offsetHeight;
            probe.remove();
            if (Number.isFinite(measuredScale) && measuredScale > 0) scale = measuredScale;
        }

        document.documentElement.style.setProperty('--text-size-viewport-width', `${Math.floor(window.innerWidth / scale)}px`);
        document.documentElement.style.setProperty('--text-size-viewport-height', `${Math.floor(window.innerHeight / scale)}px`);
    }

    function applySize() {
        document.documentElement.style.zoom = size === 100 ? '' : `${size}%`;
        document.documentElement.toggleAttribute('data-text-zoomed', size !== 100);
        fitModalViewport();
    }

    applySize();
    window.addEventListener('resize', fitModalViewport);
    window.visualViewport?.addEventListener('resize', fitModalViewport);

    function mountControl() {
        fitModalViewport();
        const control = document.createElement('div');
        control.className = 'text-size-control';
        control.setAttribute('role', 'group');
        control.setAttribute('aria-label', 'Text size');
        control.innerHTML = `
            <span class="text-size-label">Text size</span>
            <button type="button" class="text-size-button" data-step="-1" aria-label="Decrease text size">A−</button>
            <output class="text-size-value" aria-live="polite"></output>
            <button type="button" class="text-size-button" data-step="1" aria-label="Increase text size">A+</button>
        `;

        const value = control.querySelector('.text-size-value');
        const decrease = control.querySelector('[data-step="-1"]');
        const increase = control.querySelector('[data-step="1"]');

        function update() {
            value.textContent = `${size}%`;
            decrease.disabled = size === sizes[0];
            increase.disabled = size === sizes[sizes.length - 1];
        }

        control.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-step]');
            if (!button) return;

            const index = sizes.indexOf(size) + Number(button.dataset.step);
            if (index < 0 || index >= sizes.length) return;

            size = sizes[index];
            applySize();
            update();
            try {
                window.localStorage.setItem(storageKey, String(size));
            } catch (_) {
                // Keep the selected size for this page when storage is unavailable.
            }
        });

        update();
        const toggle = document.querySelector('#text-size-toggle');
        const panel = document.querySelector('#text-size-panel');

        if (toggle && panel) {
            panel.querySelector('.text-size-panel').appendChild(control);
            control.classList.add('text-size-control--panel');

            const closePanel = () => {
                panel.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            };

            toggle.addEventListener('click', () => {
                panel.hidden = !panel.hidden;
                toggle.setAttribute('aria-expanded', String(!panel.hidden));
            });

            document.addEventListener('click', (event) => {
                if (!panel.contains(event.target) && !toggle.contains(event.target)) closePanel();
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !panel.hidden) {
                    closePanel();
                    toggle.focus();
                }
            });
        } else {
            document.body.appendChild(control);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountControl, { once: true });
    } else {
        mountControl();
    }
})();
