/**
 * WattWise auth page: pull the lamp cord to switch the light on.
 * Every pull moves to the next light colour; after the last colour the lamp switches off.
 * Also handles the Masuk / Daftar tabs (client-side, the URL follows the active tab).
 */

const HUES = [45, 195, 145, 340, 265]; // amber, sky, green, rose, violet
const MAX_PULL = 70; // SVG units
const CORD_END = 300; // y2 of the cord line at rest

const body = document.querySelector('[data-auth]');

if (body) {
    const cord = body.querySelector('[data-cord]');
    const cordLine = body.querySelector('[data-cord-line]');
    const cordHandle = body.querySelector('[data-cord-handle]');
    const card = body.querySelector('[data-card]');
    const hint = body.querySelector('[data-hint]');
    const svg = cord.ownerSVGElement;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let step = body.dataset.startLit === '1' ? 0 : -1;

    /* ---------- Light ---------- */

    const render = () => {
        const lit = step >= 0;

        body.classList.toggle('is-lit', lit);
        body.style.setProperty('--hue', String(HUES[Math.max(step, 0)]));
        cord.setAttribute('aria-checked', String(lit));
        card.inert = !lit;

        if (!lit) {
            hint.textContent = 'Tarik talinya';
        } else if (step === HUES.length - 1) {
            hint.textContent = 'Tarik lagi untuk mematikan lampu';
        } else {
            hint.textContent = 'Tarik lagi untuk ganti warna';
        }
    };

    const flicker = () => {
        if (reducedMotion) {
            return;
        }
        body.classList.remove('is-flicker');
        void body.offsetWidth; // restart the animation
        body.classList.add('is-flicker');
        window.setTimeout(() => body.classList.remove('is-flicker'), 550);
    };

    const pull = ({ focusForm = false } = {}) => {
        const wasLit = step >= 0;
        step = step + 1 >= HUES.length ? -1 : step + 1;
        render();

        if (!wasLit && step >= 0) {
            flicker();
            // Stacked layout: the card sits below the lamp, so bring it into view.
            if (window.matchMedia('(max-width: 51.99rem)').matches) {
                window.setTimeout(() => card.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'center' }), 300);
            }
            if (focusForm) {
                window.setTimeout(() => activePanel()?.querySelector('input:not([type=hidden])')?.focus({ preventScroll: true }), 350);
            }
        }

        // The card is hidden again: do not leave focus inside it.
        if (step < 0 && card.contains(document.activeElement)) {
            cord.focus();
        }
    };

    /* ---------- Cord physics ---------- */

    let offset = 0;
    let springFrame = 0;

    const setOffset = (value) => {
        offset = value;
        cordLine.setAttribute('y2', String(CORD_END + value));
        cordHandle.setAttribute('transform', `translate(0 ${value})`);
    };

    // Damped spring back to rest, so the cord bounces a little.
    const springBack = () => {
        cancelAnimationFrame(springFrame);
        if (reducedMotion) {
            setOffset(0);
            return;
        }
        let velocity = 0;
        const tick = () => {
            velocity = (velocity - offset * 0.18) * 0.78;
            setOffset(offset + velocity);
            if (Math.abs(offset) > 0.2 || Math.abs(velocity) > 0.2) {
                springFrame = requestAnimationFrame(tick);
            } else {
                setOffset(0);
            }
        };
        springFrame = requestAnimationFrame(tick);
    };

    const svgUnitsPerPixel = () => {
        const rect = svg.getBoundingClientRect();
        return rect.height > 0 ? svg.viewBox.baseVal.height / rect.height : 1;
    };

    let drag = null;

    cord.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) {
            return;
        }
        event.preventDefault();
        cancelAnimationFrame(springFrame);
        cord.setPointerCapture(event.pointerId);
        cord.classList.add('is-dragging');
        drag = { startY: event.clientY, scale: svgUnitsPerPixel(), moved: 0, pointerType: event.pointerType };
    });

    cord.addEventListener('pointermove', (event) => {
        if (!drag) {
            return;
        }
        const dy = (event.clientY - drag.startY) * drag.scale;
        drag.moved = Math.max(drag.moved, Math.abs(dy));
        // Resist more the further it is pulled.
        const pulled = Math.max(0, dy);
        setOffset(MAX_PULL * (1 - Math.exp(-pulled / MAX_PULL)));
    });

    const endDrag = (event) => {
        if (!drag) {
            return;
        }
        const { moved, pointerType } = drag;
        drag = null;
        cord.classList.remove('is-dragging');
        if (cord.hasPointerCapture(event.pointerId)) {
            cord.releasePointerCapture(event.pointerId);
        }

        const isTap = moved < 6;
        if (isTap) {
            // A plain click: give the cord a small tug so it still feels pulled.
            setOffset(18);
        }
        if (isTap || offset > 14) {
            pull({ focusForm: pointerType === 'mouse' });
        }
        springBack();
    };

    cord.addEventListener('pointerup', endDrag);
    cord.addEventListener('pointercancel', (event) => {
        drag = null;
        cord.classList.remove('is-dragging');
        if (cord.hasPointerCapture(event.pointerId)) {
            cord.releasePointerCapture(event.pointerId);
        }
        springBack();
    });

    cord.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        event.preventDefault();
        if (event.repeat) {
            return;
        }
        setOffset(30);
        pull();
        springBack();
    });

    /* ---------- Tabs ---------- */

    const tabs = [...body.querySelectorAll('[role=tab]')];
    const panels = [...body.querySelectorAll('[data-panel]')];
    const urls = { login: body.dataset.loginUrl, register: body.dataset.registerUrl };
    const titles = { login: 'Masuk — WattWise', register: 'Daftar — WattWise' };

    const activePanel = () => panels.find((panel) => !panel.hidden);

    const showTab = (name, { focusTab = false } = {}) => {
        tabs.forEach((tab) => {
            const selected = tab.dataset.tab === name;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            if (selected && focusTab) {
                tab.focus();
            }
        });
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.panel !== name;
        });
        document.title = titles[name];
        // Keep the address bar (and a validation redirect back) on the matching page.
        if (urls[name] && window.location.href !== urls[name]) {
            window.history.replaceState(null, '', urls[name]);
        }
    };

    body.querySelectorAll('[data-tab]').forEach((button) => {
        button.addEventListener('click', () => showTab(button.dataset.tab));
    });

    // Arrow keys move between tabs, as in a regular tab list.
    tabs.forEach((tab, index) => {
        tab.tabIndex = tab.getAttribute('aria-selected') === 'true' ? 0 : -1;
        tab.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                return;
            }
            event.preventDefault();
            const next = tabs[(index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
            showTab(next.dataset.tab, { focusTab: true });
        });
    });

    render();
}
