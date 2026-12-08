<script setup>
import { computed } from 'vue';
import Icon from '@/Components/Icon.vue';
import { useTheme } from '@/composables/useTheme';

defineProps({
    variant: {
        type: String,
        default: 'public',
    },
});

const { isLight, themeLabel, toggleTheme } = useTheme();

const buttonTooltip = computed(() =>
    isLight.value
        ? 'Mode Terang aktif — klik untuk pindah ke Mode Gelap'
        : 'Mode Gelap aktif — klik untuk pindah ke Mode Terang',
);
</script>

<template>
    <button
        type="button"
        :aria-pressed="isLight"
        :aria-label="buttonTooltip"
        :title="buttonTooltip"
        class="inline-flex cursor-pointer items-center justify-center border transition-colors duration-150 ease-out focus-visible:outline-2 focus-visible:outline-accent-sky"
        :class="variant === 'admin'
            ? 'h-8 w-8 rounded-md border-[var(--admin-border)] bg-[var(--admin-card)] text-ink-muted hover:border-accent-sky/50 hover:text-ink'
            : 'h-9 w-9 rounded-lg border-border-subtle bg-surface text-ink-muted hover:border-accent-sky/50 hover:text-ink light:border-slate-300 light:bg-surface-alt'"
        @click="toggleTheme"
    >
        <Icon
            :name="isLight ? 'sun' : 'moon'"
            size-class="h-4 w-4 shrink-0 transition-colors duration-150"
            :class="isLight ? 'text-amber-500' : 'text-accent-sky'"
        />
        <span class="sr-only">{{ themeLabel }}</span>
    </button>
</template>
