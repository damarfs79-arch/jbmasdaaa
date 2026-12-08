<script setup>
defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    hint: {
        type: String,
        default: '',
    },
    icon: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'neutral',
    },
    featured: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        class="min-w-0 rounded-lg border px-4 py-3.5"
        :class="featured
            ? 'border-[var(--admin-border)] border-t-2 border-t-ready bg-[var(--admin-card-featured)]'
            : 'border-[var(--admin-border)] bg-[var(--admin-card)]'"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-medium text-ink-muted">{{ label }}</span>
            <span
                v-if="featured"
                class="h-1.5 w-1.5 shrink-0 rounded-full bg-ready"
                aria-hidden="true"
            />
        </div>
        <div class="mt-1.5 break-words text-lg font-bold tracking-tight text-ink tabular-nums sm:text-xl xl:text-2xl">
            {{ value }}
        </div>
        <p v-if="hint" class="mt-1 text-[11px] text-ink-muted/75">
            {{ hint }}
        </p>
    </div>
</template>
