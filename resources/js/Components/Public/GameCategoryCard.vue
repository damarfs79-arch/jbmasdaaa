<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { useScrollScrub } from '@/composables/useScrollScrub';

const props = defineProps({
    game: {
        type: Object,
        required: true,
    },
});

const isFreeFire = computed(() => props.game.slug === 'free-fire');
const fallbackIcon = computed(() => {
    if (isFreeFire.value) return 'flame';
    if (props.game.slug === 'mobile-legends') return 'swords';
    return 'gamepad';
});
const logoLoadError = ref(false);
watch(() => props.game.logo_url, () => {
    logoLoadError.value = false;
});

const cardRef = ref(null);
const { scrollY, viewportHeight, reducedMotion } = useScrollScrub();

const centerOffsetRatio = computed(() => {
    // Re-evaluate whenever scrollY or viewportHeight updates
    void scrollY.value;
    const vh = viewportHeight.value;
    const el = cardRef.value?.$el ?? cardRef.value;

    if (reducedMotion.value || !el || !vh) {
        return 0;
    }

    const rect = el.getBoundingClientRect();
    const cardCenter = rect.top + rect.height / 2;
    const viewportCenter = vh / 2;
    const raw = (cardCenter - viewportCenter) / (vh * 0.6);

    return Math.min(Math.max(raw, -1), 1);
});

const cardParallaxStyle = computed(() => {
    if (reducedMotion.value) return {};
    const y = centerOffsetRatio.value * 8;
    return {
        transform: `translate3d(0, ${y.toFixed(1)}px, 0)`,
    };
});

const iconParallaxStyle = computed(() => {
    if (reducedMotion.value) return {};
    const y = centerOffsetRatio.value * -7;
    return {
        transform: `translate3d(0, ${y.toFixed(1)}px, 0)`,
    };
});
</script>

<template>
    <Link
        ref="cardRef"
        :href="`/game/${game.slug}`"
        :style="cardParallaxStyle"
        class="group relative flex w-full items-center justify-between gap-2 overflow-hidden rounded-xl border p-3.5 text-left transition-colors will-change-transform sm:gap-3 sm:p-4 focus-visible:outline-2 focus-visible:outline-accent-sky"
        :class="isFreeFire
            ? 'border-rose-500/55 bg-gradient-to-br from-[#190A14] via-[#270D1D] to-[#130916] hover:border-rose-400 light:border-rose-200 light:bg-none light:bg-surface light:hover:border-rose-400 light:shadow-xs'
            : 'border-blue-500/55 bg-gradient-to-br from-[#09132B] via-[#0E1E44] to-[#0A1022] hover:border-accent-sky light:border-blue-200 light:bg-none light:bg-surface light:hover:border-accent light:shadow-xs'"
    >
        <div class="relative z-10 min-w-0">
            <div class="truncate text-sm font-bold tracking-tight text-ink uppercase sm:text-base lg:text-lg">
                {{ game.name }}
            </div>
            <div class="mt-0.5 text-[10px] font-medium tracking-wide text-ink-muted uppercase sm:text-[11px]">
                AKUN PREMIUM
            </div>
        </div>

        <div class="relative z-10 -mr-2 shrink-0 will-change-transform" :style="iconParallaxStyle" aria-hidden="true">
            <div
                class="flex h-12 w-12 rotate-12 items-center justify-center overflow-hidden rounded-lg border p-1.5 transition-transform duration-200 group-hover:rotate-6 sm:h-16 sm:w-16 sm:rounded-xl sm:p-2"
                :class="isFreeFire
                    ? 'border-rose-400/35 bg-rose-950/50 text-rose-400 light:border-rose-200 light:bg-rose-50 light:text-rose-600'
                    : 'border-sky-400/35 bg-blue-950/50 text-accent-sky light:border-blue-200 light:bg-blue-50 light:text-accent'"
            >
                <img
                    v-if="game.logo_url && !logoLoadError"
                    :src="game.logo_url"
                    :alt="`Logo ${game.name}`"
                    width="64"
                    height="64"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-contain"
                    @error="logoLoadError = true"
                >
                <Icon v-else :name="fallbackIcon" size-class="h-5 w-5 sm:h-7 sm:w-7" />
            </div>
        </div>
    </Link>
</template>
