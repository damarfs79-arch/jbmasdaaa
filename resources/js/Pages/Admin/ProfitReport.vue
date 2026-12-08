<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MetricCard from '@/Components/Admin/MetricCard.vue';
import { formatRupiah } from '@/utils/format';

const props = defineProps({
    games: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ period: 'all', game: 'all' }),
    },
    summary: {
        type: Object,
        default: () => ({
            count: 0,
            totalModal: 0,
            totalRevenue: 0,
            totalProfit: 0,
            marginPercent: 0,
            potentialProfit: 0,
        }),
    },
    gameBreakdown: {
        type: Array,
        default: () => [],
    },
    monthlyBreakdown: {
        type: Array,
        default: () => [],
    },
    items: {
        type: Array,
        default: () => [],
    },
});

const selectedPeriod = ref(props.filters?.period || 'all');
const selectedGame = ref(props.filters?.game || 'all');
const isLoading = ref(false);

watch(
    () => props.filters,
    (next) => {
        selectedPeriod.value = next?.period || 'all';
        selectedGame.value = next?.game || 'all';
    },
);

function applyFilters() {
    isLoading.value = true;
    router.get(
        '/admin/profit-report',
        {
            period: selectedPeriod.value,
            game: selectedGame.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => {
                isLoading.value = false;
            },
        },
    );
}

function formatDate(isoString) {
    if (!isoString) return '-';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

function csvCell(value) {
    const str = String(value ?? '');
    const safe = /^[=+\-@\t\r]/.test(str) ? `'${str}` : str;
    return `"${safe.replace(/"/g, '""')}"`;
}

function exportCsv() {
    if (!props.items.length) return;

    const header = ['Kode Akun', 'Judul', 'Game', 'Pembeli', 'Tanggal Terjual', 'Modal', 'Harga Terjual', 'Laba'];
    const rows = props.items.map((item) => [
        item.code,
        item.title,
        item.game_name,
        item.buyer_name,
        formatDate(item.sold_at),
        item.buy_price,
        item.sold_price,
        item.profit,
    ]);

    const csvContent = [header, ...rows]
        .map((row) => row.map(csvCell).join(','))
        .join('\n');

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `laporan-laba-${selectedPeriod.value}-${selectedGame.value}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}
</script>

<template>
    <Head title="Laporan Laba - Admin MASDAAAJEMBER" />

    <AdminLayout
        title="Laporan Laba"
        subtitle="Rekap modal, omzet, margin, dan rincian keuntungan penjualan."
        active-menu="profit-report"
    >
        <div class="space-y-6">
            <section class="flex flex-col gap-2.5 rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2.5">
                    <div>
                        <label for="report-period" class="sr-only">Periode</label>
                        <select
                            id="report-period"
                            v-model="selectedPeriod"
                            class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-1.5 text-xs font-medium text-ink focus:border-accent-sky focus:outline-none sm:w-auto"
                            @change="applyFilters"
                        >
                            <option value="all">Semua Waktu</option>
                            <option value="today">Hari Ini</option>
                            <option value="7d">7 Hari Terakhir</option>
                            <option value="30d">30 Hari Terakhir</option>
                            <option value="month">Bulan Ini</option>
                        </select>
                    </div>

                    <div>
                        <label for="report-game" class="sr-only">Game</label>
                        <select
                            id="report-game"
                            v-model="selectedGame"
                            class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-1.5 text-xs font-medium text-ink focus:border-accent-sky focus:outline-none sm:w-auto"
                            @change="applyFilters"
                        >
                            <option value="all">Semua Game</option>
                            <option v-for="game in games" :key="game.id" :value="game.slug">
                                {{ game.name }}
                            </option>
                        </select>
                    </div>
                    <span v-if="isLoading" class="col-span-2 text-xs text-ink-muted sm:col-span-1">Memuat data...</span>
                </div>

                <button
                    type="button"
                    :disabled="!items.length"
                    class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-1.5 text-xs font-semibold text-ink transition-colors hover:border-accent-sky/50 hover:text-accent-sky disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                    @click="exportCsv"
                >
                    Ekspor CSV
                </button>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan laba">
                <MetricCard label="Total Omzet" :value="formatRupiah(summary.totalRevenue)" icon="cart" tone="sky" />
                <MetricCard label="Modal Terjual" :value="formatRupiah(summary.totalModal)" icon="wallet" tone="amber" />
                <MetricCard
                    :label="`Laba Realisasi (${summary.marginPercent}%)`"
                    :value="formatRupiah(summary.totalProfit)"
                    icon="award"
                    tone="green"
                />
                <MetricCard label="Potensi Laba Stok" :value="formatRupiah(summary.potentialProfit)" icon="trending-up" tone="blue" />
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <div class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
                    <div class="border-b border-[var(--admin-border)] px-4 py-3.5 sm:px-5">
                        <h2 class="text-sm font-semibold text-ink sm:text-base">Laba per Kategori Game</h2>
                    </div>

                    <div v-if="gameBreakdown.length" class="divide-y divide-[var(--admin-border-subtle)]">
                        <div
                            v-for="row in gameBreakdown"
                            :key="row.id"
                            class="flex items-center justify-between gap-4 px-4 py-3 text-sm sm:px-5"
                        >
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-ink">{{ row.name }}</div>
                                <div class="mt-0.5 text-xs text-ink-muted">
                                    {{ row.count }} terjual &bull; Modal {{ formatRupiah(row.modal) }}
                                </div>
                            </div>
                            <div class="shrink-0 text-right tabular-nums">
                                <div class="font-bold" :class="row.profit < 0 ? 'text-sold' : 'text-ready'">
                                    {{ formatRupiah(row.profit) }}
                                </div>
                                <div class="mt-0.5 text-xs text-ink-muted">Omzet {{ formatRupiah(row.revenue) }}</div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-6 text-center text-xs text-ink-muted">
                        Belum ada data kategori game.
                    </div>
                </div>

                <div class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
                    <div class="border-b border-[var(--admin-border)] px-4 py-3.5 sm:px-5">
                        <h2 class="text-sm font-semibold text-ink sm:text-base">Rekap Laba per Bulan</h2>
                    </div>

                    <div v-if="monthlyBreakdown.length" class="divide-y divide-[var(--admin-border-subtle)]">
                        <div
                            v-for="row in monthlyBreakdown"
                            :key="row.key"
                            class="flex items-center justify-between gap-4 px-4 py-3 text-sm sm:px-5"
                        >
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-ink">{{ row.label }}</div>
                                <div class="mt-0.5 text-xs text-ink-muted">
                                    {{ row.count }} transaksi &bull; Modal {{ formatRupiah(row.modal) }}
                                </div>
                            </div>
                            <div class="shrink-0 text-right tabular-nums">
                                <div class="font-bold" :class="row.profit < 0 ? 'text-sold' : 'text-ready'">
                                    {{ formatRupiah(row.profit) }}
                                </div>
                                <div class="mt-0.5 text-xs text-ink-muted">Omzet {{ formatRupiah(row.revenue) }}</div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-6 text-center text-xs text-ink-muted">
                        Belum ada transaksi pada periode ini.
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
                <div class="flex items-center justify-between gap-3 border-b border-[var(--admin-border)] px-4 py-3.5 sm:px-5">
                    <h2 class="text-sm font-semibold text-ink sm:text-base">Rincian Laba Penjualan</h2>
                    <span class="text-xs text-ink-muted">
                        {{ items.length }} item
                    </span>
                </div>

                <template v-if="items.length">
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-[var(--admin-border-subtle)] text-ink-muted">
                                    <th class="py-2.5 pr-3 pl-5 font-medium">Akun</th>
                                    <th class="px-3 py-2.5 font-medium">Game</th>
                                    <th class="px-3 py-2.5 font-medium">Pembeli</th>
                                    <th class="px-3 py-2.5 font-medium">Tanggal</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Modal</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Harga Jual</th>
                                    <th class="py-2.5 pr-5 pl-3 text-right font-medium">Laba</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--admin-border-subtle)]">
                                <tr v-for="item in items" :key="item.id" class="transition-colors hover:bg-ink/[0.025]">
                                    <td class="py-3 pr-3 pl-5">
                                        <div class="font-semibold text-ink">{{ item.code }}</div>
                                        <div class="text-[11px] text-ink-muted">{{ item.title }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-ink-muted">{{ item.game_name }}</td>
                                    <td class="px-3 py-3 text-ink">{{ item.buyer_name }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap text-ink-muted">{{ formatDate(item.sold_at) }}</td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap text-ink-muted tabular-nums">{{ formatRupiah(item.buy_price) }}</td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap font-medium text-ink tabular-nums">{{ formatRupiah(item.sold_price) }}</td>
                                    <td
                                        class="py-3 pr-5 pl-3 text-right whitespace-nowrap font-bold tabular-nums"
                                        :class="item.profit < 0 ? 'text-sold' : 'text-ready'"
                                    >
                                        {{ formatRupiah(item.profit) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-[var(--admin-border-subtle)] md:hidden">
                        <div
                            v-for="item in items"
                            :key="`m-${item.id}`"
                            class="space-y-2 px-4 py-3.5 text-xs"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-ink">{{ item.code }}</div>
                                    <div class="truncate text-[11px] text-ink-muted">
                                        {{ item.game_name }} &bull; {{ item.title }}
                                    </div>
                                </div>
                                <span class="shrink-0 text-[11px] text-ink-muted">{{ formatDate(item.sold_at) }}</span>
                            </div>

                            <div class="text-[11px] text-ink-muted">
                                Pembeli: <span class="font-medium text-ink">{{ item.buyer_name }}</span>
                            </div>

                            <div class="grid grid-cols-3 gap-2 rounded-md border border-[var(--admin-border-subtle)] bg-[var(--admin-canvas)] px-3 py-2 tabular-nums">
                                <div>
                                    <div class="text-[10px] text-ink-muted">Modal</div>
                                    <div class="font-medium text-ink-muted">{{ formatRupiah(item.buy_price) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-ink-muted">Harga Jual</div>
                                    <div class="font-semibold text-ink">{{ formatRupiah(item.sold_price) }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[10px] text-ink-muted">Laba</div>
                                    <div class="font-bold" :class="item.profit < 0 ? 'text-sold' : 'text-ready'">
                                        {{ formatRupiah(item.profit) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <div
                    v-else
                    class="px-4 py-10 text-center text-sm text-ink-muted"
                >
                    Belum ada data penjualan untuk periode dan filter yang dipilih.
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
