const observerMap = new WeakMap();
const timerMap = new WeakMap();

const REVEAL_DURATION_MS = 700;
const REVEAL_EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function clearRevealStyles(el) {
    el.style.transition = '';
    el.style.transitionDelay = '';
    el.style.opacity = '';
    el.style.transform = '';
    el.style.willChange = '';
}

function revealElement(el, delayMs) {
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            el.style.transition = `opacity ${REVEAL_DURATION_MS}ms ${REVEAL_EASING}, transform ${REVEAL_DURATION_MS}ms ${REVEAL_EASING}`;
            el.style.transitionDelay = `${delayMs}ms`;
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        });
    });

    const timeoutId = window.setTimeout(() => {
        clearRevealStyles(el);
        timerMap.delete(el);
    }, REVEAL_DURATION_MS + delayMs + 80);

    timerMap.set(el, timeoutId);
}

export const vReveal = {
    mounted(el, binding) {
        if (typeof window === 'undefined' || !('IntersectionObserver' in window) || prefersReducedMotion()) {
            return;
        }

        const delayMs = Number(binding.value) || 0;
        const rect = el.getBoundingClientRect();
        if (rect.top <= window.innerHeight * 0.95) {
            return;
        }

        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.willChange = 'opacity, transform';

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting || entry.boundingClientRect.top < window.innerHeight) {
                        revealElement(el, delayMs);
                        observer.unobserve(el);
                        observer.disconnect();
                        observerMap.delete(el);
                        break;
                    }
                }
            },
            {
                threshold: 0.06,
                rootMargin: '0px 0px -32px 0px',
            },
        );

        observer.observe(el);
        observerMap.set(el, observer);
    },

    unmounted(el) {
        const observer = observerMap.get(el);
        if (observer) {
            observer.disconnect();
            observerMap.delete(el);
        }

        const timeoutId = timerMap.get(el);
        if (timeoutId) {
            window.clearTimeout(timeoutId);
            timerMap.delete(el);
        }
    },
};
