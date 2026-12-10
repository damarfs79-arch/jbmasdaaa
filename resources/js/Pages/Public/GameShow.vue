<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import AccountGrid from '@/Components/Public/AccountGrid.vue';
import SearchInput from '@/Components/Public/SearchInput.vue';
import Icon from '@/Components/Icon.vue';
import SelectDropdown from '@/Components/SelectDropdown.vue';
import { getEffectivePrice, isFlashSaleActive, PRICE_RANGE_OPTIONS, STATUS_FILTER_OPTIONS } from '@/utils/format';

const props = defineProps({
    game: {
        type: Object,
        required: true,
    },
    games: {
        type: Array,
        default: () => [],
    },
    accounts: {
        type: Array,
        default: () => [],
    },
    settings: {
        type: Object,
        default: () => ({}),
    },
    seo: {
        type: Object,
        default: null,
    },
});

const search = ref('');
const searchInput = ref('');
const isSearching = ref(false);
const quickFilter = ref('all');
const statusFilter = ref('all');
const priceRange = ref('all');
const showFilterPanel = ref(false);
let searchTimer = null;

watch(searchInput, (val) => {
    if (searchTimer) window.clearTimeout(searchTimer);

    if (val === search.value) {
        isSearching.value = false;
        return;
    }

    isSearching.value = true;
    searchTimer = window.setTimeout(() => {
        search.value = val;
        isSearching.value = false;
        searchTimer = null;
    }, 200);
});

function clearSearch() {
    if (searchTimer) {
        window.clearTimeout(searchTimer);
        searchTimer = null;
    }
    searchInput.value = '';
    search.value = '';
    isSearching.value = false;
}

function resetFilters() {
    clearSearch();
    quickFilter.value = 'all';
    statusFilter.value = 'all';
    priceRange.value = 'all';
}

onUnmounted(() => {
    if (searchTimer) window.clearTimeout(searchTimer);
});

const hasActiveFilters = computed(() => Boolean(
    search.value.trim()
    || quickFilter.value !== 'all'
    || statusFilter.value !== 'all'
    || priceRange.value !== 'all',
));

const otherGames = computed(() => props.games.filter((g) => g.slug !== props.game.slug));
const adminWhatsapp = computed(() => props.settings?.admin_whatsapp || '');
const isFreeFire = computed(() => props.game.slug === 'free-fire');
const gameShort = computed(() => (isFreeFire.value ? 'FF' : (props.game.slug === 'mobile-legends' ? 'ML' : props.game.name.slice(0, 3).toUpperCase())));
const fallbackIcon = computed(() => (isFreeFire.value ? 'flame' : (props.game.slug === 'mobile-legends' ? 'swords' : 'gamepad')));
const logoLoadError = ref(false);
watch(() => props.game.logo_url, () => {
    logoLoadError.value = false;
});

const quickChips = [
    { key: 'all', label: 'Semua' },
    { key: 'ready', label: 'Tersedia' },
    { key: 'flash', label: 'Flash Sale' },
];

const filteredAccounts = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.accounts.filter((acc) => {
        const effectivePrice = Number(getEffectivePrice(acc));

        if (quickFilter.value === 'ready' && acc.status !== 'ready') return false;
        if (quickFilter.value === 'flash' && !isFlashSaleActive(acc)) return false;

        if (statusFilter.value !== 'all' && acc.status !== statusFilter.value) return false;

        if (priceRange.value === 'under-300' && effectivePrice >= 300000) return false;
        if (priceRange.value === '300-600' && (effectivePrice < 300000 || effectivePrice > 600000)) return false;
        if (priceRange.value === '600-1000' && (effectivePrice <= 600000 || effectivePrice > 1000000)) return false;
        if (priceRange.value === 'above-1000' && effectivePrice <= 1000000) return false;

        if (query) {
            const hay = `${acc.code} ${acc.title} ${acc.summary || ''}`.toLowerCase();
            if (!hay.includes(query)) return false;
        }

        return true;
    });
});
</script>

<template>
    <SeoHead :seo="seo" :fallback-title="`Jual Beli Akun ${game.name} - MAS DAAA JEMBER`" />

    <PublicLayout :admin-whatsapp="adminWhatsapp" :whatsapp-admins="settings?.whatsapp_admins || []">
        <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-8 sm:px-6">
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs font-medium text-ink-muted uppercase" aria-label="Breadcrumb">
                <Link href="/" class="hover:text-ink">HOME</Link>
                <span aria-hidden="true">&rsaquo;</span>
                <span>BELI AKUN</span>
                <span aria-hidden="true">&rsaquo;</span>
                <span class="text-ink">{{ game.name }}</span>
            </nav>

            <!-- Game Header -->
            <section class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div
                    class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border p-2"
                    :class="isFreeFire
                        ? 'border-rose-500/50 bg-rose-950/40 text-rose-400 light:border-rose-200 light:bg-rose-50 light:text-rose-600'
                        : 'border-blue-500/50 bg-blue-950/50 text-accent-sky light:border-blue-200 light:bg-blue-50 light:text-accent'"
                >
                    <img
                        v-if="game.logo_url && !logoLoadError"
                        :src="game.logo_url"
                        :alt="game.name"
                        class="h-full w-full object-contain"
                        @error="logoLoadError = true"
                    >
                    <Icon v-else :name="fallbackIcon" size-class="h-8 w-8" />
                </div>

                <div>
                    <div class="text-xs font-semibold tracking-wider text-ink-muted uppercase">
                        BELI AKUN GAME
                    </div>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink uppercase sm:text-3xl">
                        JUAL BELI AKUN {{ game.name }} ({{ gameShort }})
                        <span :class="isFreeFire ? 'text-rose-400' : 'text-accent-sky'">MURAH &amp; AMAN</span>
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-ink-muted">
                        Pilihan stok akun {{ game.name }} dari harga terjangkau hingga akun koleksi, transaksi langsung bersama admin resmi MASDAAAJEMBER.
                    </p>
                </div>
            </section>

            <!-- Count + Search + Filter -->
            <section class="space-y-3">
                <div
                    class="text-xs font-semibold tracking-wider text-ink-muted uppercase tabular-nums"
                    aria-live="polite"
                >
                    {{ filteredAccounts.length }} AKUN TERSEDIA
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <SearchInput
                        id="game-search"
                        v-model="searchInput"
                        :loading="isSearching"
                        :placeholder="`Cari nama akun atau kode ${game.name}...`"
                        @clear="clearSearch"
                    />

                    <button
                        type="button"
                        :aria-expanded="showFilterPanel"
                        class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-border-subtle bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:border-accent-sky/50 focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="showFilterPanel = !showFilterPanel"
                    >
                        <Icon name="settings" size-class="h-4 w-4 text-ink-muted" />
                        <span>Filter</span>
                        <Icon name="chevron-down" size-class="h-4 w-4 text-ink-muted" />
                    </button>
                </div>

                <div v-if="showFilterPanel" class="grid gap-3 rounded-xl border border-border-subtle bg-surface p-4 sm:grid-cols-2">
                    <div>
                        <label for="game-status-filter" class="mb-1.5 block text-xs font-medium text-ink-muted">
                            Status Akun
                        </label>
                        <SelectDropdown
                            id="game-status-filter"
                            v-model="statusFilter"
                            :options="STATUS_FILTER_OPTIONS"
                        />
                    </div>

                    <div>
                        <label for="game-price-filter" class="mb-1.5 block text-xs font-medium text-ink-muted">
                            Rentang Harga
                        </label>
                        <SelectDropdown
                            id="game-price-filter"
                            v-model="priceRange"
                            :options="PRICE_RANGE_OPTIONS"
                        />
                    </div>
                </div>

                <!-- Quick Filter Chips -->
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button
                        v-for="chip in quickChips"
                        :key="chip.key"
                        type="button"
                        :aria-pressed="quickFilter === chip.key"
                        class="cursor-pointer rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                        :class="quickFilter === chip.key
                            ? (isFreeFire ? 'border-rose-500 bg-rose-500/20 text-rose-300 light:border-rose-500 light:bg-rose-50 light:text-rose-700' : 'border-accent-sky bg-accent/25 text-accent-sky light:border-accent light:bg-accent/10 light:text-accent')
                            : 'border-border-subtle bg-surface text-ink-muted hover:text-ink'"
                        @click="quickFilter = chip.key"
                    >
                        {{ chip.label }}
                    </button>
                </div>
            </section>

            <!-- Account Grid -->
            <section aria-label="Daftar akun game">
                <h2 class="sr-only">Daftar Stok Akun {{ game.name }}</h2>
                <AccountGrid
                    :accounts="filteredAccounts"
                    :admin-whatsapp="adminWhatsapp"
                    :has-active-filters="hasActiveFilters"
                    empty-message="Tidak ada akun yang cocok dengan pencarian atau filter ini."
                    @reset="resetFilters"
                />
            </section>

            <section class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-6 text-xs text-ink-muted" aria-label="Kategori dan halaman lainnya">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-ink">Lihat Kategori Lain:</span>
                    <Link
                        v-for="item in otherGames"
                        :key="item.slug"
                        :href="`/game/${item.slug}`"
                        class="rounded-md border border-border-subtle bg-surface px-2.5 py-1 hover:border-accent-sky/50 hover:text-ink"
                    >
                        Stok {{ item.name }}
                    </Link>
                    <Link
                        href="/stok"
                        class="rounded-md border border-border-subtle bg-surface px-2.5 py-1 hover:border-accent-sky/50 hover:text-ink"
                    >
                        Semua Stok Akun
                    </Link>
                </div>
                <div class="flex items-center gap-4">
                    <Link href="/#informasi" class="hover:text-ink">Cara Beli</Link>
                    <Link href="/#faq" class="hover:text-ink">FAQ</Link>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>

