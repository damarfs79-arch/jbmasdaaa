<script setup>
import { computed, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import { useScrollScrub } from '@/composables/useScrollScrub';

const props = defineProps({
    banners: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['cta-click']);

const currentIndex = ref(0);
const { scrollY, reducedMotion } = useScrollScrub();

const illustratedBgStyle = computed(() => {
    if (reducedMotion.value) return {};
    const offset = Math.min(scrollY.value * 0.07, 26);
    return { transform: `translate3d(0, ${offset.toFixed(1)}px, 0) scale(1.08)` };
});

const normalizedBanners = computed(() => {
    if (props.banners.length) {
        return props.banners;
    }
    return [
        {
            id: 1,
            title: 'GAME ACCOUNT STORE',
            subtitle: 'Temukan akun Free Fire dan Mobile Legends sesuai dengan keinginanmu.',
            cta_label: 'Lihat Stok Terbaru',
            target_game: 'all',
            image_path: '/images/banners/banner-welcome.jpg',
            image_url: '/images/banners/banner-welcome.jpg',
        },
    ];
});

const total = computed(() => normalizedBanners.value.length);

watch(total, (nextTotal) => {
    if (currentIndex.value >= nextTotal) {
        currentIndex.value = 0;
    }
});

const activeBanner = computed(() => normalizedBanners.value[currentIndex.value] || normalizedBanners.value[0]);
const prevBanner = computed(() => normalizedBanners.value[(currentIndex.value - 1 + total.value) % total.value] || null);
const nextBanner = computed(() => normalizedBanners.value[(currentIndex.value + 1) % total.value] || null);

const activeImageSrc = computed(() => activeBanner.value?.image_url || activeBanner.value?.image_path || '');
const prevImageSrc = computed(() => prevBanner.value?.image_url || prevBanner.value?.image_path || '');
const nextImageSrc = computed(() => nextBanner.value?.image_url || nextBanner.value?.image_path || '');
const isGraphicBanner = computed(() => activeImageSrc.value.includes('banner-welcome.jpg'));

function prev() {
    if (total.value <= 1) return;
    currentIndex.value = (currentIndex.value - 1 + total.value) % total.value;
}

function next() {
    if (total.value <= 1) return;
    currentIndex.value = (currentIndex.value + 1) % total.value;
}

function goTo(idx) {
    currentIndex.value = idx;
}
</script>

<template>
    <section class="relative w-full" aria-label="Banner promosi">
        <div class="relative flex items-center justify-center">
            <!-- Left side shadow peek -->
            <button
                v-if="total > 1 && prevImageSrc"
                type="button"
                aria-label="Banner sebelumnya"
                class="group relative z-0 -mr-2 hidden h-[240px] flex-1 max-w-[160px] cursor-pointer overflow-hidden lg:block focus-visible:outline-2 focus-visible:outline-accent-sky"
                @click="prev"
            >
                <img
                    :src="prevImageSrc"
                    alt=""
                    width="320"
                    height="240"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover opacity-35 transition-opacity duration-200 group-hover:opacity-55 light:opacity-30 light:group-hover:opacity-50"
                >
                <div
                    class="pointer-events-none absolute inset-0"
                    style="background: linear-gradient(to right, var(--color-canvas) 0%, var(--canvas-fade-55) 55%, var(--canvas-fade-25) 100%), linear-gradient(to bottom, var(--color-canvas) 0%, transparent 18%, transparent 82%, var(--color-canvas) 100%);"
                />
            </button>

            <div class="relative z-10 w-full max-w-[780px] shrink-0 overflow-hidden rounded-xl border border-accent-sky/35 bg-surface light:border-slate-300 light:shadow-md light:shadow-slate-900/10">
                <!-- Pure graphic banner -->
            <div
                v-if="isGraphicBanner"
                class="relative h-[210px] w-full sm:h-[300px]"
                style="background: var(--banner-graphic-bg);"
            >
                <h1 class="sr-only">
                    MAS DAAA JEMBER — Jual Beli Akun Game Free Fire dan Mobile Legends Aman &amp; Terpercaya
                </h1>
                <button
                    type="button"
                    aria-label="Lihat stok akun"
                    class="flex h-full w-full cursor-pointer items-center justify-center focus-visible:outline-2 focus-visible:outline-accent-sky"
                    @click="emit('cta-click', activeBanner.target_game || 'all')"
                >
                    <img
                        :src="activeImageSrc"
                        :alt="activeBanner.title || 'Banner MAS DAAA JEMBER'"
                        width="1024"
                        height="631"
                        fetchpriority="high"
                        decoding="async"
                        class="h-full w-auto max-w-full object-contain"
                        style="-webkit-mask-image: linear-gradient(to right, transparent 0%, black 5%, black 95%, transparent 100%); mask-image: linear-gradient(to right, transparent 0%, black 5%, black 95%, transparent 100%);"
                    >
                </button>

                <div v-if="total > 1" class="absolute right-3 bottom-3 z-10 flex items-center gap-1.5">
                    <button
                        type="button"
                        aria-label="Banner sebelumnya"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/15 bg-[#090D16]/85 text-slate-300 hover:text-white focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="prev"
                    >
                        <Icon name="chevron-left" size-class="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        aria-label="Banner berikutnya"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/15 bg-[#090D16]/85 text-slate-300 hover:text-white focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="next"
                    >
                        <Icon name="chevron-right" size-class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <!-- Illustrated banner with text overlay -->
            <div v-else class="relative min-h-[210px] overflow-hidden sm:min-h-[300px]">
                <img
                    v-if="activeImageSrc"
                    :src="activeImageSrc"
                    :alt="activeBanner.title"
                    width="1376"
                    height="768"
                    fetchpriority="high"
                    decoding="async"
                    class="absolute inset-0 h-full w-full object-cover will-change-transform"
                    :style="illustratedBgStyle"
                >
                <div
                    class="absolute inset-0"
                    style="background: var(--banner-scrim);"
                />

                <div class="relative z-10 flex h-full min-h-[210px] flex-col justify-between p-5 sm:min-h-[300px] sm:p-7">
                    <div class="max-w-md">
                        <span class="inline-flex items-center rounded-full border border-sky-400/40 bg-[#090D16]/85 px-3 py-1 text-xs font-semibold text-sky-300">
                            MASDAAAJEMBER
                        </span>

                        <h1 class="mt-3 text-xl font-bold tracking-tight text-white sm:text-3xl">
                            {{ activeBanner.title }}
                        </h1>

                        <p class="mt-2 text-xs leading-relaxed text-slate-200 sm:text-sm">
                            {{ activeBanner.subtitle }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-[#090D16]/85 px-2.5 py-1 text-[11px] font-medium text-white">
                                <Icon name="shield" size-class="h-3.5 w-3.5 text-sky-400" />
                                <span>Aman &amp; Terpercaya</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-[#090D16]/85 px-2.5 py-1 text-[11px] font-medium text-white">
                                <Icon name="bolt" size-class="h-3.5 w-3.5 text-sky-400" />
                                <span>Fast Respon</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-[#090D16]/85 px-2.5 py-1 text-[11px] font-medium text-white">
                                <Icon name="award" size-class="h-3.5 w-3.5 text-sky-400" />
                                <span>Stok Update</span>
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-4">
                        <button
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-accent px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                            @click="emit('cta-click', activeBanner.target_game || 'all')"
                        >
                            <span>{{ activeBanner.cta_label || 'Lihat Stok' }}</span>
                            <Icon name="arrow-right" size-class="h-4 w-4" />
                        </button>

                        <div v-if="total > 1" class="flex items-center gap-2">
                            <button
                                type="button"
                                aria-label="Banner sebelumnya"
                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/15 bg-[#090D16]/85 text-slate-300 hover:text-white focus-visible:outline-2 focus-visible:outline-accent-sky"
                                @click="prev"
                            >
                                <Icon name="chevron-left" size-class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                aria-label="Banner berikutnya"
                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/15 bg-[#090D16]/85 text-slate-300 hover:text-white focus-visible:outline-2 focus-visible:outline-accent-sky"
                                @click="next"
                            >
                                <Icon name="chevron-right" size-class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            </div>

            <!-- Right side shadow peek -->
            <button
                v-if="total > 1 && nextImageSrc"
                type="button"
                aria-label="Banner berikutnya"
                class="group relative z-0 -ml-2 hidden h-[240px] flex-1 max-w-[160px] cursor-pointer overflow-hidden lg:block focus-visible:outline-2 focus-visible:outline-accent-sky"
                @click="next"
            >
                <img
                    :src="nextImageSrc"
                    alt=""
                    width="320"
                    height="240"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover opacity-35 transition-opacity duration-200 group-hover:opacity-55 light:opacity-30 light:group-hover:opacity-50"
                >
                <div
                    class="pointer-events-none absolute inset-0"
                    style="background: linear-gradient(to left, var(--color-canvas) 0%, var(--canvas-fade-55) 55%, var(--canvas-fade-25) 100%), linear-gradient(to bottom, var(--color-canvas) 0%, transparent 18%, transparent 82%, var(--color-canvas) 100%);"
                />
            </button>
        </div>

        <div v-if="total > 1" class="mt-3 flex items-center justify-center gap-2">
            <button
                v-for="(banner, idx) in normalizedBanners"
                :key="banner.id || idx"
                type="button"
                :aria-label="`Pilih banner ${idx + 1}`"
                class="h-2 cursor-pointer rounded-full transition-all focus-visible:outline-2 focus-visible:outline-accent-sky"
                :class="idx === currentIndex ? 'w-6 bg-accent-sky' : 'w-2 bg-surface border border-border-subtle light:bg-slate-300 light:border-slate-300'"
                @click="goTo(idx)"
            />
        </div>
    </section>
</template>
