import { computed, onMounted, ref } from 'vue';

const STORAGE_KEY = 'masda_theme';
const VALID_THEMES = ['light', 'dark'];

const currentTheme = ref(readInitialTheme());
let transitionTimer = null;

function readInitialTheme() {
    if (typeof document !== 'undefined') {
        const attr = document.documentElement.dataset.theme;
        if (VALID_THEMES.includes(attr)) {
            return attr;
        }
    }

    if (typeof window !== 'undefined') {
        try {
            const stored = window.localStorage.getItem(STORAGE_KEY);
            if (VALID_THEMES.includes(stored)) {
                return stored;
            }
        } catch {
            return 'dark';
        }
    }

    return 'dark';
}

function applyThemeToDocument(theme, animate = false) {
    if (typeof document === 'undefined') return;

    const root = document.documentElement;
    if (animate) {
        if (transitionTimer) window.clearTimeout(transitionTimer);
        root.classList.add('theme-transitioning');
        transitionTimer = window.setTimeout(() => {
            root.classList.remove('theme-transitioning');
            transitionTimer = null;
        }, 200);
    }

    root.dataset.theme = theme;

    try {
        window.localStorage.setItem(STORAGE_KEY, theme);
    } catch {
        // Ignore storage errors in restricted environments
    }
}

export function useTheme() {
    const isLight = computed(() => currentTheme.value === 'light');
    const isDark = computed(() => currentTheme.value === 'dark');
    const themeLabel = computed(() => (isLight.value ? 'Mode Terang' : 'Mode Gelap'));

    function setTheme(nextTheme) {
        const normalized = nextTheme === 'light' ? 'light' : 'dark';
        if (currentTheme.value === normalized) return;

        currentTheme.value = normalized;
        applyThemeToDocument(normalized, true);
    }

    function toggleTheme() {
        setTheme(isLight.value ? 'dark' : 'light');
    }

    onMounted(() => {
        const resolved = readInitialTheme();
        currentTheme.value = resolved;
        applyThemeToDocument(resolved, false);
    });

    return {
        theme: currentTheme,
        isLight,
        isDark,
        themeLabel,
        setTheme,
        toggleTheme,
    };
}
