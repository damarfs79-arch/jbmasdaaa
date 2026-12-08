<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    endsAt: {
        type: String,
        required: true,
    },
});

const now = ref(Date.now());
let timerId = null;

function stopTimer() {
    if (timerId) {
        clearInterval(timerId);
        timerId = null;
    }
}

function startTimer() {
    stopTimer();
    now.value = Date.now();
    if (remaining.value.expired) return;

    timerId = setInterval(() => {
        now.value = Date.now();
        if (remaining.value.expired) {
            stopTimer();
        }
    }, 1000);
}

onMounted(startTimer);
watch(() => props.endsAt, startTimer);
onUnmounted(stopTimer);

const remaining = computed(() => {
    const target = new Date(props.endsAt).getTime();
    const diff = Math.max(0, target - now.value);
    const totalSeconds = Math.floor(diff / 1000);
    const hours = String(Math.floor(totalSeconds / 3600)).padStart(2, '0');
    const minutes = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
    const seconds = String(totalSeconds % 60).padStart(2, '0');

    return { hours, minutes, seconds, expired: diff <= 0 };
});
</script>

<template>
    <div class="inline-flex items-center gap-1.5 text-xs font-semibold tabular-nums">
        <span class="text-ink-muted">Berakhir dalam</span>
        <span class="rounded border border-border-subtle bg-surface-alt px-2 py-1 text-accent-sky">{{ remaining.hours }}</span>
        <span class="text-ink-muted">:</span>
        <span class="rounded border border-border-subtle bg-surface-alt px-2 py-1 text-accent-sky">{{ remaining.minutes }}</span>
        <span class="text-ink-muted">:</span>
        <span class="rounded border border-border-subtle bg-surface-alt px-2 py-1 text-accent-sky">{{ remaining.seconds }}</span>
    </div>
</template>
