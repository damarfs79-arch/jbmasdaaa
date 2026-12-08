<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import { formatRupiah } from '@/utils/format';

const props = defineProps({
    accounts: {
        type: Array,
        default: () => [],
    },
    games: {
        type: Array,
        default: () => [],
    },
    initialGame: {
        type: String,
        default: 'all',
    },
    initialStatus: {
        type: String,
        default: 'all',
    },
});

const emit = defineEmits(['create', 'edit', 'delete']);

const searchInput = ref('');
const search = ref('');
const selectedGame = ref(props.initialGame || 'all');
const selectedStatus = ref(props.initialStatus || 'all');
const selectedPromo = ref('all');
const currentPage = ref(1);
const perPage = 15;
const failedThumbnails = ref({});
let searchTimer = null;

watch(searchInput, (val) => {
    if (searchTimer) window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        search.value = val;
        currentPage.value = 1;
    }, 220);
});

watch([selectedGame, selectedStatus, selectedPromo], () => {
    currentPage.value = 1;
});

onUnmounted(() => {
    if (searchTimer) window.clearTimeout(searchTimer);
});

function resetFilters() {
    searchInput.value = '';
    search.value = '';
    selectedGame.value = 'all';
    selectedStatus.value = 'all';
    selectedPromo.value = 'all';
    currentPage.value = 1;
}

const hasActiveFilter = computed(() =>
    searchInput.value.trim() !== ''
    || selectedGame.value !== 'all'
    || selectedStatus.value !== 'all'
    || selectedPromo.value !== 'all',
);

watch(
    () => props.initialGame,
    (val) => {
        selectedGame.value = val || 'all';
    },
);

watch(
    () => props.initialStatus,
    (val) => {
        selectedStatus.value = val || 'all';
    },
);

function isFlashExpired(acc) {
    if (!acc.is_flash_sale || !acc.flash_sale_ends_at) return false;
    return new Date(acc.flash_sale_ends_at).getTime() <= Date.now();
}

const filteredAccounts = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.accounts.filter((acc) => {
        if (selectedGame.value !== 'all' && acc.game?.slug !== selectedGame.value) {
            return false;
        }
        if (selectedStatus.value !== 'all' && acc.status !== selectedStatus.value) {
            return false;
        }
        if (selectedPromo.value === 'flash' && !acc.is_flash_sale) {
            return false;
        }
        if (query) {
            const hay = `${acc.code} ${acc.title || ''} ${acc.login_via || ''} ${acc.game?.name || ''}`.toLowerCase();
            if (!hay.includes(query)) return false;
        }
        return true;
    });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredAccounts.value.length / perPage)));
const safePage = computed(() => Math.min(currentPage.value, totalPages.value));
const paginatedAccounts = computed(() => {
    const start = (safePage.value - 1) * perPage;
    return filteredAccounts.value.slice(start, start + perPage);
});
</script>

<template>
    <section class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--admin-border)] px-4 py-3 sm:px-5">
            <div class="flex items-baseline gap-2.5">
                <h2 class="text-sm font-semibold text-ink">Daftar Stok Akun</h2>
                <span class="text-xs text-ink-muted tabular-nums" role="status" aria-atomic="true">
                    {{ filteredAccounts.length }} akun
                </span>
            </div>

            <div class="flex items-center gap-3">
                <button
                    v-if="hasActiveFilter"
                    type="button"
                    class="cursor-pointer text-xs font-medium text-ink-muted transition-colors hover:text-ink"
                    @click="resetFilters"
                >
                    Reset filter
                </button>
                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-accent px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                    @click="emit('create')"
                >
                    <Icon name="plus" size-class="h-3.5 w-3.5" />
                    <span>Tambah Stok</span>
                </button>
            </div>
        </div>

        <div class="grid gap-2 border-b border-[var(--admin-border-subtle)] bg-[var(--admin-sidebar)] px-4 py-2.5 sm:grid-cols-3 sm:px-5 xl:grid-cols-12">
            <div class="relative sm:col-span-3 xl:col-span-5">
                <label for="admin-search-stock" class="sr-only">Cari stok akun</label>
                <Icon
                    name="search"
                    size-class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-ink-muted/75"
                />
                <input
                    id="admin-search-stock"
                    v-model="searchInput"
                    type="search"
                    placeholder="Cari kode, judul, login..."
                    class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] py-1.5 pr-3 pl-8 text-xs text-ink placeholder:text-ink-muted/75 focus:border-accent-sky/60 focus:outline-none"
                >
            </div>

            <div class="xl:col-span-3">
                <label for="admin-filter-game" class="sr-only">Filter Game</label>
                <select
                    id="admin-filter-game"
                    v-model="selectedGame"
                    class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-2.5 py-1.5 text-xs font-medium text-ink focus:border-accent-sky/60 focus:outline-none"
                >
                    <option value="all">Semua Game</option>
                    <option v-for="game in games" :key="game.id" :value="game.slug">
                        {{ game.name }}
                    </option>
                </select>
            </div>

            <div class="xl:col-span-2">
                <label for="admin-filter-status" class="sr-only">Filter Status</label>
                <select
                    id="admin-filter-status"
                    v-model="selectedStatus"
                    class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-2.5 py-1.5 text-xs font-medium text-ink focus:border-accent-sky/60 focus:outline-none"
                >
                    <option value="all">Semua Status</option>
                    <option value="ready">Ready</option>
                    <option value="booked">Proses</option>
                    <option value="sold">Sold Out</option>
                </select>
            </div>

            <div class="xl:col-span-2">
                <label for="admin-filter-promo" class="sr-only">Filter Promo</label>
                <select
                    id="admin-filter-promo"
                    v-model="selectedPromo"
                    class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-2.5 py-1.5 text-xs font-medium text-ink focus:border-accent-sky/60 focus:outline-none"
                >
                    <option value="all">Semua Promo</option>
                    <option value="flash">Flash Sale</option>
                </select>
            </div>
        </div>

        <template v-if="filteredAccounts.length">
            <!-- Desktop clean operational table -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-[var(--admin-border)] bg-[var(--admin-sidebar)] text-[11px] font-medium text-ink-muted">
                            <th class="py-2 pr-3 pl-4 font-medium sm:pl-5">Akun</th>
                            <th class="px-3 py-2 font-medium whitespace-nowrap">Game</th>
                            <th class="hidden px-3 py-2 font-medium whitespace-nowrap 2xl:table-cell">Login</th>
                            <th class="px-3 py-2 text-right font-medium whitespace-nowrap">Harga</th>
                            <th class="px-3 py-2 font-medium whitespace-nowrap">Status</th>
                            <th class="w-[76px] py-2 pr-4 pl-2 text-right font-medium whitespace-nowrap sm:pr-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--admin-border-subtle)]">
                        <tr
                            v-for="acc in paginatedAccounts"
                            :key="acc.id"
                            class="transition-colors hover:bg-ink/[0.025]"
                        >
                            <td class="py-2.5 pr-3 pl-4 sm:pl-5">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-9 w-11 shrink-0 overflow-hidden rounded border border-[var(--admin-border)] bg-[var(--admin-canvas)]">
                                        <img
                                            v-if="acc.primary_image && !failedThumbnails[acc.id]"
                                            :src="acc.primary_image"
                                            :alt="acc.title"
                                            width="44"
                                            height="36"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full object-cover"
                                            @error="failedThumbnails[acc.id] = true"
                                        >
                                        <div v-else class="flex h-full w-full items-center justify-center text-ink-muted/75">
                                            <Icon name="image" size-class="h-3.5 w-3.5" />
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[13px] leading-tight font-semibold text-ink tabular-nums">{{ acc.code }}</div>
                                        <div class="mt-0.5 max-w-[160px] truncate text-[11px] text-ink-muted xl:max-w-[200px]">
                                            {{ acc.title }}
                                        </div>
                                        <div v-if="acc.login_via" class="mt-0.5 truncate text-[11px] text-ink-muted/75 2xl:hidden">
                                            {{ acc.login_via }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap text-ink/85">
                                {{ acc.game?.name || '-' }}
                            </td>

                            <td class="hidden px-3 py-2.5 whitespace-nowrap text-ink-muted 2xl:table-cell">
                                {{ acc.login_via || '-' }}
                            </td>

                            <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums">
                                <template v-if="acc.is_flash_sale && acc.sale_price">
                                    <div class="text-[13px] leading-tight font-semibold text-ink">{{ formatRupiah(acc.sale_price) }}</div>
                                    <div class="mt-0.5 text-[11px] text-ink-muted/75">
                                        <span class="line-through">{{ formatRupiah(acc.sell_price) }}</span>
                                        <span> &middot; {{ isFlashExpired(acc) ? 'Berakhir' : 'Promo' }}</span>
                                    </div>
                                </template>
                                <div v-else class="text-[13px] font-semibold text-ink">
                                    {{ formatRupiah(acc.sell_price) }}
                                </div>
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <StatusBadge :status="acc.status" variant="dot" />
                            </td>

                            <td class="w-[76px] py-2.5 pr-4 pl-2 text-right whitespace-nowrap sm:pr-5">
                                <div class="inline-flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        :aria-label="`Edit ${acc.title}`"
                                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded border border-transparent text-ink-muted transition-colors hover:border-[var(--admin-border)] hover:bg-ink/[0.06] hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                                        @click="emit('edit', acc)"
                                    >
                                        <Icon name="edit" size-class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Hapus ${acc.title}`"
                                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded border border-transparent text-ink-muted transition-colors hover:border-sold/30 hover:bg-ink/[0.06] hover:text-sold focus-visible:outline-2 focus-visible:outline-accent-sky"
                                        @click="emit('delete', acc)"
                                    >
                                        <Icon name="trash" size-class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile hairline list -->
            <div class="divide-y divide-[var(--admin-border-subtle)] md:hidden">
                <div
                    v-for="acc in paginatedAccounts"
                    :key="`m-${acc.id}`"
                    class="flex flex-col gap-2.5 px-4 py-3.5 min-[400px]:flex-row min-[400px]:items-start min-[400px]:justify-between"
                >
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <div class="h-11 w-12 shrink-0 overflow-hidden rounded border border-[var(--admin-border)] bg-[var(--admin-canvas)]">
                            <img
                                v-if="acc.primary_image && !failedThumbnails[acc.id]"
                                :src="acc.primary_image"
                                :alt="acc.title"
                                width="48"
                                height="44"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                                @error="failedThumbnails[acc.id] = true"
                            >
                            <div v-else class="flex h-full w-full items-center justify-center text-ink-muted/75">
                                <Icon name="image" size-class="h-4 w-4" />
                            </div>
                        </div>

                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-ink">{{ acc.code }}</span>
                                <StatusBadge :status="acc.status" variant="dot" />
                            </div>
                            <div class="truncate text-xs text-ink/85">{{ acc.title }}</div>
                            <div class="text-[11px] text-ink-muted/75">
                                {{ acc.game?.name }}<span v-if="acc.login_via"> &middot; {{ acc.login_via }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-row items-center justify-between gap-2 pl-15 tabular-nums min-[400px]:flex-col min-[400px]:items-end min-[400px]:gap-1.5 min-[400px]:pl-0">
                        <div class="text-left min-[400px]:text-right">
                            <template v-if="acc.is_flash_sale && acc.sale_price">
                                <div class="text-sm font-semibold text-ink">{{ formatRupiah(acc.sale_price) }}</div>
                                <div class="text-[11px] text-ink-muted/75">
                                    <span class="line-through">{{ formatRupiah(acc.sell_price) }}</span>
                                    <span> &middot; {{ isFlashExpired(acc) ? 'Berakhir' : 'Promo' }}</span>
                                </div>
                            </template>
                            <div v-else class="text-sm font-semibold text-ink">
                                {{ formatRupiah(acc.sell_price) }}
                            </div>
                        </div>

                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                :aria-label="`Edit ${acc.title}`"
                                class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted hover:bg-ink/[0.06] hover:text-ink"
                                @click="emit('edit', acc)"
                            >
                                <Icon name="edit" size-class="h-3.5 w-3.5" />
                            </button>
                            <button
                                type="button"
                                :aria-label="`Hapus ${acc.title}`"
                                class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted hover:bg-ink/[0.06] hover:text-sold"
                                @click="emit('delete', acc)"
                            >
                                <Icon name="trash" size-class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div
                v-if="totalPages > 1"
                class="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--admin-border)] px-4 py-3 text-xs text-ink-muted sm:px-5"
            >
                <span class="tabular-nums">Halaman {{ safePage }} dari {{ totalPages }}</span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        :disabled="safePage <= 1"
                        class="cursor-pointer rounded border border-[var(--admin-border)] px-2.5 py-1 text-ink transition-colors hover:bg-ink/[0.05] disabled:cursor-not-allowed disabled:opacity-40"
                        @click="currentPage = safePage - 1"
                    >
                        Sebelumnya
                    </button>
                    <button
                        type="button"
                        :disabled="safePage >= totalPages"
                        class="cursor-pointer rounded border border-[var(--admin-border)] px-2.5 py-1 text-ink transition-colors hover:bg-ink/[0.05] disabled:cursor-not-allowed disabled:opacity-40"
                        @click="currentPage = safePage + 1"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </template>

        <div
            v-else
            class="px-4 py-10 text-center text-sm text-ink-muted"
        >
            Tidak ada stok yang cocok dengan filter ini.
        </div>
    </section>
</template>
