import { onMounted, onUnmounted, ref } from 'vue';

const scrollY = ref(0);
const scrollProgress = ref(0);
const viewportHeight = ref(0);
const reducedMotion = ref(false);

let subscriberCount = 0;
let rafId = null;
let mediaQuery = null;

function syncMetrics() {
    rafId = null;
    if (typeof window === 'undefined') return;

    const doc = document.documentElement;
    const currentY = window.scrollY || window.pageYOffset || 0;
    const winHeight = window.innerHeight || 0;
    const maxScroll = Math.max(doc.scrollHeight - winHeight, 0);

    scrollY.value = currentY;
    viewportHeight.value = winHeight;
    scrollProgress.value = maxScroll > 0 ? Math.min(Math.max(currentY / maxScroll, 0), 1) : 0;
}

function scheduleSync() {
    if (rafId !== null || typeof window === 'undefined') return;
    rafId = window.requestAnimationFrame(syncMetrics);
}

function handleMediaChange(event) {
    reducedMotion.value = event.matches;
}

function attachListeners() {
    if (typeof window === 'undefined') return;

    if (typeof window.matchMedia === 'function') {
        mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        reducedMotion.value = mediaQuery.matches;
        mediaQuery.addEventListener?.('change', handleMediaChange);
    }

    syncMetrics();
    window.addEventListener('scroll', scheduleSync, { passive: true });
    window.addEventListener('resize', scheduleSync, { passive: true });
}

function detachListeners() {
    if (typeof window === 'undefined') return;

    window.removeEventListener('scroll', scheduleSync);
    window.removeEventListener('resize', scheduleSync);
    mediaQuery?.removeEventListener?.('change', handleMediaChange);
    mediaQuery = null;

    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
    }
}

export function useScrollScrub() {
    onMounted(() => {
        subscriberCount += 1;
        if (subscriberCount === 1) {
            attachListeners();
        } else {
            scheduleSync();
        }
    });

    onUnmounted(() => {
        subscriberCount = Math.max(0, subscriberCount - 1);
        if (subscriberCount === 0) {
            detachListeners();
        }
    });

    return {
        scrollY,
        scrollProgress,
        viewportHeight,
        reducedMotion,
    };
}
