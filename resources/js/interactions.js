/**
 * WattWise micro-interactions, inspired by Bencho (gesture-driven micro-interactions)
 * and beUI (motion components: digit swap, morphing modal, toast motion).
 * Front-end only: nothing here reads or writes application data.
 *
 * - Digit roll: KPI numbers roll into place like an energy meter      [data-digit-roll]
 * - Spotlight + tilt: cards follow the pointer with a soft light      [data-spotlight] [data-tilt]
 * - Press spark: primary buttons give off a small electric spark      .btn-primary, [data-spark]
 * - Morphing dialog: dialogs grow out of the button that opened them  <dialog>
 * - Energy bar: a charging line runs along the top while a page loads
 */

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const onReady = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback);
    } else {
        callback();
    }
};

/* ------------------------------------------------------------------ */
/* Digit roll (beUI "Digit Swap")                                       */
/* ------------------------------------------------------------------ */

const setupDigitRoll = () => {
    const elements = document.querySelectorAll('[data-digit-roll]');
    if (!elements.length || reducedMotion()) {
        return;
    }

    const build = (element) => {
        const text = element.textContent.trim();
        const lineHeight = parseFloat(getComputedStyle(element).lineHeight) || element.offsetHeight;

        element.setAttribute('aria-label', text);
        element.classList.add('digit-roll');
        element.style.setProperty('--digit-h', `${lineHeight}px`);
        element.textContent = '';

        let digitIndex = 0;
        const strips = [];

        [...text].forEach((char) => {
            const cell = document.createElement('span');
            cell.className = 'digit-roll__cell';
            cell.setAttribute('aria-hidden', 'true');

            if (/\d/.test(char)) {
                const strip = document.createElement('span');
                strip.className = 'digit-roll__strip';
                // Two full turns before landing, like a meter spinning up.
                for (let turn = 0; turn < 2; turn++) {
                    for (let n = 0; n < 10; n++) {
                        const digit = document.createElement('span');
                        digit.textContent = n;
                        strip.append(digit);
                    }
                }
                const final = document.createElement('span');
                final.textContent = char;
                strip.append(final);
                cell.append(strip);
                strips.push({ strip, index: digitIndex++ });
            } else {
                cell.textContent = char;
            }

            element.append(cell);
        });

        return strips;
    };

    const run = (strips) => {
        strips.forEach(({ strip, index }) => {
            const total = strip.children.length - 1;
            strip.animate(
                [{ transform: 'translateY(0)' }, { transform: `translateY(calc(var(--digit-h) * -${total}))` }],
                {
                    duration: 1100 + index * 140,
                    delay: index * 60,
                    easing: 'cubic-bezier(0.22, 1.2, 0.36, 1)',
                    fill: 'forwards',
                },
            );
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    run(entry.target.__digitStrips);
                }
            });
        },
        { threshold: 0.4 },
    );

    elements.forEach((element) => {
        element.__digitStrips = build(element);
        observer.observe(element);
    });
};

/* ------------------------------------------------------------------ */
/* Spotlight + tilt cards (Bencho "hover")                              */
/* ------------------------------------------------------------------ */

const setupSpotlight = () => {
    if (!window.matchMedia('(hover: hover)').matches) {
        return;
    }

    document.querySelectorAll('[data-spotlight]').forEach((card) => {
        const tilt = card.hasAttribute('data-tilt') && !reducedMotion();

        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;
            card.style.setProperty('--spot-x', `${x}px`);
            card.style.setProperty('--spot-y', `${y}px`);

            if (tilt) {
                const rotateY = ((x / rect.width) - 0.5) * 6;
                const rotateX = (0.5 - (y / rect.height)) * 6;
                card.style.transform = `perspective(900px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-2px)`;
            }
        });

        card.addEventListener('pointerleave', () => {
            card.style.transform = '';
        });
    });
};

/* ------------------------------------------------------------------ */
/* Press spark (Bencho "press")                                         */
/* ------------------------------------------------------------------ */

const SPARK_COLORS = ['#60A5FA', '#38BDF8', '#FBBF24', '#FFFFFF'];

const setupPressSpark = () => {
    document.addEventListener('pointerdown', (event) => {
        const button = event.target.closest('.btn-primary, [data-spark]');
        if (!button || button.disabled || reducedMotion()) {
            return;
        }


        const count = 10;
        for (let i = 0; i < count; i++) {
            const spark = document.createElement('span');
            spark.className = 'press-spark';
            spark.style.left = `${event.clientX}px`;
            spark.style.top = `${event.clientY}px`;
            spark.style.background = SPARK_COLORS[i % SPARK_COLORS.length];
            document.body.append(spark);

            const angle = (Math.PI * 2 * i) / count + Math.random() * 0.5;
            const distance = 18 + Math.random() * 22;
            const duration = 420 + Math.random() * 180;
            spark.animate(
                    [
                        { transform: 'translate(-50%, -50%) scale(1)', opacity: 1 },
                        {
                            transform: `translate(calc(-50% + ${Math.cos(angle) * distance}px), calc(-50% + ${Math.sin(angle) * distance}px)) scale(0.2)`,
                            opacity: 0,
                        },
                    ],
                { duration, easing: 'cubic-bezier(0.2, 0.8, 0.3, 1)', fill: 'forwards' },
            );
            // A timer, not animation.finished: background tabs may never settle the promise.
            setTimeout(() => spark.remove(), duration + 60);
        }
    });
};

/* ------------------------------------------------------------------ */
/* Morphing dialog (beUI "Morphing Modal")                              */
/* ------------------------------------------------------------------ */

let lastTriggerRect = null;

export const closeDialog = (dialog) => {
    if (!dialog.open || reducedMotion() || !dialog.animate) {
        dialog.close();
        return;
    }

    const animation = dialog.animate(
        [
            { transform: 'none', opacity: 1 },
            { transform: 'translateY(12px) scale(0.96)', opacity: 0 },
        ],
        { duration: 180, easing: 'ease-in', fill: 'forwards' },
    );

    setTimeout(() => {
        dialog.close();
        animation.cancel();
    }, 190);
};

const setupMorphDialogs = () => {
    document.addEventListener(
        'click',
        (event) => {
            const trigger = event.target.closest('[data-dialog-open]');
            lastTriggerRect = trigger ? trigger.getBoundingClientRect() : null;
        },
        true,
    );

    const animateOpen = (dialog) => {
        if (reducedMotion()) {
            return;
        }

        const rect = dialog.getBoundingClientRect();
        let from = 'translateY(16px) scale(0.96)';

        if (lastTriggerRect) {
            const dx = lastTriggerRect.left + lastTriggerRect.width / 2 - (rect.left + rect.width / 2);
            const dy = lastTriggerRect.top + lastTriggerRect.height / 2 - (rect.top + rect.height / 2);
            const scale = Math.max(0.15, Math.min(lastTriggerRect.width / rect.width, 0.6));
            from = `translate(${dx}px, ${dy}px) scale(${scale})`;
        }

        dialog.animate(
            [
                { transform: from, opacity: 0, borderRadius: '2rem' },
                { transform: 'none', opacity: 1, borderRadius: '1rem' },
            ],
            { duration: 420, easing: 'cubic-bezier(0.2, 1.15, 0.35, 1)' },
        );
        lastTriggerRect = null;
    };

    const observer = new MutationObserver((mutations) => {
        mutations.forEach(({ target }) => {
            if (target.open) {
                animateOpen(target);
            }
        });
    });

    document.querySelectorAll('dialog').forEach((dialog) => observer.observe(dialog, { attributes: true, attributeFilter: ['open'] }));
};

/* ------------------------------------------------------------------ */
/* Energy bar: charging line while the next page loads                  */
/* ------------------------------------------------------------------ */

const setupEnergyBar = () => {
    const bar = document.createElement('div');
    bar.className = 'energy-bar';
    bar.setAttribute('aria-hidden', 'true');
    document.body.append(bar);

    let fallback = null;
    const start = () => {
        bar.classList.add('is-loading');
        // Downloads and similar responses never unload the page: don't leave the bar hanging.
        clearTimeout(fallback);
        fallback = setTimeout(() => bar.classList.remove('is-loading'), 8000);
    };
    const stop = () => bar.classList.remove('is-loading');

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (
            !link ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            link.origin !== window.location.origin ||
            (link.pathname === window.location.pathname && link.hash)
        ) {
            return;
        }
        start();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!event.defaultPrevented && form.method !== 'dialog' && form.target !== '_blank') {
            start();
        }
    });

    window.addEventListener('pageshow', stop);
};

onReady(() => {
    setupDigitRoll();
    setupSpotlight();
    setupPressSpark();
    setupMorphDialogs();
    setupEnergyBar();
});
