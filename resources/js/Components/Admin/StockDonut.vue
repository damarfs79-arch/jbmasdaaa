<script setup>
import { computed } from 'vue';

const props = defineProps({
    totalStock: {
        type: Number,
        default: 0,
    },
    readyCount: {
        type: Number,
        default: 0,
    },
    bookedCount: {
        type: Number,
        default: 0,
    },
    soldCount: {
        type: Number,
        default: 0,
    },
    gameBreakdown: {
        type: Array,
        default: () => [],
    },
});

function pct(count) {
    if (props.totalStock <= 0) return 0;
    return Math.round((count / props.totalStock) * 100);
}

const statusRows = computed(() => [
    {
        key: 'ready',
        label: 'Ready',
        count: props.readyCount,
        percent: pct(props.readyCount),
        dotClass: 'bg-ready',
        barClass: 'bg-ready',
    },
    {
        key: 'booked',
        label: 'Proses',
        count: props.bookedCount,
        percent: pct(props.bookedCount),
        dotClass: 'bg-booked',
        barClass: 'bg-booked',
    },
    {
        key: 'sold',
        label: 'Sold Out',
        count: props.soldCount,
        percent: pct(props.soldCount),
        dotClass: 'bg-ink-muted/70',
        barClass: 'bg-ink-muted/50',
    },
]);

const gameRows = computed(() =>
    props.gameBreakdown.map((game, idx) => ({
        id: game.id,
        name: game.name,
        count: game.count,
        percent: pct(game.count),
        color: game.color || (idx === 0 ? '#38BDF8' : '#2563EB'),
    })),
);
</script>

<template>
    <section class="rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-4 sm:p-5">
        <div class="flex items-baseline justify-between gap-2 border-b border-[var(--admin-border-subtle)] pb-3">
            <h2 class="text-sm font-semibold text-ink">Statistik Stok</h2>
            <span class="text-xs font-medium text-ink-muted tabular-nums">
                {{ totalStock }} akun
            </span>
        </div>

        <div class="mt-4 space-y-5">
            <div>
                <div class="mb-2 flex items-center justify-between text-xs text-ink-muted">
                    <span class="font-medium">Berdasarkan Status</span>
                    <span class="tabular-nums">{{ pct(readyCount) }}% siap jual</span>
                </div>

                <div
                    class="flex h-2 w-full overflow-hidden rounded-sm bg-[var(--admin-canvas)]"
                    role="img"
                    aria-label="Proporsi status stok akun"
                >
                    <div
                        v-for="row in statusRows"
                        v-show="row.count > 0"
                        :key="`bar-${row.key}`"
                        class="h-full transition-[width] duration-200"
                        :class="row.barClass"
                        :style="{ width: `${row.percent}%` }"
                    />
                </div>

                <div class="mt-3 divide-y divide-[var(--admin-border-subtle)] text-xs">
                    <div
                        v-for="row in statusRows"
                        :key="row.key"
                        class="flex items-center justify-between gap-3 py-1.5"
                    >
                        <div class="flex items-center gap-2 text-ink/85">
                            <span class="h-2 w-2 shrink-0 rounded-full" :class="row.dotClass" />
                            <span>{{ row.label }}</span>
                        </div>
                        <div class="flex items-center gap-3 tabular-nums">
                            <span class="w-9 text-right text-[11px] text-ink-muted/75">{{ row.percent }}%</span>
                            <span class="w-6 text-right font-semibold text-ink">{{ row.count }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t border-[var(--admin-border-subtle)] pt-4">
                <div class="mb-3 text-xs font-medium text-ink-muted">
                    Distribusi per Game
                </div>

                <div v-if="gameRows.length" class="space-y-3">
                    <div v-for="game in gameRows" :key="game.id" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <div class="flex min-w-0 items-center gap-2">
                                <span
                                    class="h-2 w-2 shrink-0 rounded-full"
                                    :style="{ backgroundColor: game.color }"
                                />
                                <span class="truncate font-medium text-ink/90">{{ game.name }}</span>
                            </div>
                            <div class="flex shrink-0 items-center gap-2.5 tabular-nums">
                                <span class="text-[11px] text-ink-muted/75">{{ game.percent }}%</span>
                                <span class="w-6 text-right font-semibold text-ink">{{ game.count }}</span>
                            </div>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-sm bg-[var(--admin-canvas)]">
                            <div
                                class="h-full rounded-sm transition-[width] duration-200"
                                :style="{ width: `${game.percent}%`, backgroundColor: game.color }"
                            />
                        </div>
                    </div>
                </div>

                <p v-else class="text-xs text-ink-muted/75">
                    Belum ada kategori game aktif.
                </p>
            </div>
        </div>
    </section>
</template>
