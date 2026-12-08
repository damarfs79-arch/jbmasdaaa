<script setup>
import { computed } from 'vue';
import { useScrollScrub } from '@/composables/useScrollScrub';

const { scrollY, reducedMotion } = useScrollScrub();

const watermarkStyle = computed(() => {
    if (reducedMotion.value) {
        return {};
    }
    const offset = Math.min(scrollY.value * 0.035, 30);
    return {
        transform: `translate3d(0, ${-offset.toFixed(1)}px, 0)`,
    };
});
</script>

<template>
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden bg-canvas" aria-hidden="true">
        <!-- Centered large watermark logo with subtle scroll parallax -->
        <div
            class="absolute inset-0 flex items-center justify-center p-6 will-change-transform"
            :style="watermarkStyle"
        >
            <img
                src="/images/logo.png"
                alt=""
                width="620"
                height="360"
                decoding="async"
                class="w-[300px] max-w-[82vw] select-none object-contain opacity-[0.16] transition-[opacity,filter] duration-200 light:invert light:hue-rotate-180 light:opacity-[0.07] sm:w-[480px] lg:w-[620px]"
            >
        </div>
    </div>
</template>
