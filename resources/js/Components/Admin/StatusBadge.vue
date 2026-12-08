<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
    variant: {
        type: String,
        default: 'pill',
    },
});

const label = computed(() => {
    if (props.status === 'ready') return 'Ready';
    if (props.status === 'booked') return 'Proses';
    return 'Sold Out';
});

const pillClasses = computed(() => {
    if (props.status === 'ready') return 'border-ready/30 bg-ready/15 text-ready';
    if (props.status === 'booked') return 'border-booked/30 bg-booked/15 text-booked';
    return 'border-sold/30 bg-sold/15 text-sold';
});

const dotTextClass = computed(() => {
    if (props.status === 'ready') return 'text-ready';
    if (props.status === 'booked') return 'text-booked';
    return 'text-sold';
});

const dotBgClass = computed(() => {
    if (props.status === 'ready') return 'bg-ready';
    if (props.status === 'booked') return 'bg-booked';
    return 'bg-sold';
});
</script>

<template>
    <span
        v-if="variant === 'dot'"
        class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-medium"
        :class="dotTextClass"
    >
        <span class="h-1.5 w-1.5 shrink-0 rounded-full" :class="dotBgClass" aria-hidden="true" />
        <span>{{ label }}</span>
    </span>
    <span
        v-else
        class="inline-flex items-center whitespace-nowrap rounded border px-2.5 py-0.5 text-xs font-semibold"
        :class="pillClasses"
    >
        {{ label }}
    </span>
</template>
