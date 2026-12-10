<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import StockFilters from '@/Components/Public/StockFilters.vue';
import AccountCard from '@/Components/Public/AccountCard.vue';
import Icon from '@/Components/Icon.vue';
import { getEffectivePrice } from '@/utils/format';

const props = defineProps({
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
const selectedGame = ref('all');
const selectedStatus = ref('all');
const priceRange = ref('all');
const showFilters = ref(false);
const visibleLimit = ref(18);

const adminWhatsapp = computed(() => props.settings?.admin_whatsapp || '');

const filteredAccounts = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.accounts.filter((acc) => {
        if (selectedGame.value !== 'all' && acc.game?.slug !== selectedGame.value) {
            return false;
        }
        if (selectedStatus.value !== 'all' && acc.status !== selectedStatus.value) {
            return false;
        }

        const price = Number(getEffectivePrice(acc));
        if (priceRange.value === 'under-300' && price >= 300000) return false;
        if (priceRange.value === '300-600' && (price < 300000 || price > 600000)) return false;
        if (priceRange.value === '600-1000' && (price <= 600000 || price > 1000000)) return false;
        if (priceRange.value === 'above-1000' && price <= 1000000) return false;

        if (query) {
            const hay = `${acc.code} ${acc.title} ${acc.game?.name || ''}`.toLowerCase();
            if (!hay.includes(query)) return false;
        }

        return true;
    });
});

const visibleAccounts = computed(() => filteredAccounts.value.slice(0, visibleLimit.value));
const hasMoreAccounts = computed(() => filteredAccounts.value.length > visibleLimit.value);

function resetFilters() {
    search.value = '';
    selectedGame.value = 'all';
    selectedStatus.value = 'all';
    priceRange.value = 'all';
    visibleLimit.value = 18;
}
</script>

<template>
    <SeoHead :seo="seo" fallback-title="Katalog Stok Akun Game - MAS DAAA JEMBER" />

    <PublicLayout :admin-whatsapp="adminWhatsapp" :whatsapp-admins="settings?.whatsapp_admins || []">
        <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-8 sm:px-6">
            <nav class="flex items-center gap-2 text-xs font-medium text-ink-muted uppercase" aria-label="Breadcrumb">
                <Link href="/" class="hover:text-ink">HOME</Link>
                <span aria-hidden="true">&rsaquo;</span>
                <span class="text-ink">STOK TERBARU</span>
            </nav>

            <section class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-ink uppercase sm:text-3xl">
                        STOK <span class="text-accent-sky">TERBARU</span>
                    </h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
                        Daftar lengkap stok akun Free Fire dan Mobile Legends terbaru yang diurutkan dari update paling baru.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="rounded-full border border-border-subtle bg-surface px-3.5 py-1.5 text-xs font-semibold text-ink-muted">
                        {{ filteredAccounts.length }} Akun
                    </span>
                    <button
                        type="button"
                        :aria-expanded="showFilters"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-border-subtle bg-surface px-4 py-1.5 text-xs font-semibold text-ink transition-colors hover:border-accent-sky/50 focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="showFilters = !showFilters"
                    >
                        <Icon name="settings" size-class="h-3.5 w-3.5" />
                        <span>Filter</span>
                    </button>
                </div>
            </section>

            <StockFilters
                v-if="showFilters"
                v-model:search="search"
                v-model:selected-game="selectedGame"
                v-model:selected-status="selectedStatus"
                v-model:price-range="priceRange"
                :games="games"
            />

            <section aria-label="Daftar semua stok terbaru">
                <h2 class="sr-only">Daftar Akun Game Tersedia</h2>
                <template v-if="filteredAccounts.length">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                        <div
                            v-for="(acc, idx) in visibleAccounts"
                            :key="acc.id"
                            v-reveal="(idx % 3) * 80"
                            class="flex"
                        >
                            <AccountCard
                                class="w-full"
                                :account="acc"
                                :admin-whatsapp="adminWhatsapp"
                            />
                        </div>
                    </div>

                    <div v-if="hasMoreAccounts" class="mt-6 flex justify-center">
                        <button
                            type="button"
                            class="cursor-pointer rounded-lg border border-border-subtle bg-surface px-5 py-2.5 text-xs font-semibold text-ink transition-colors hover:border-accent-sky/50 hover:text-accent-sky"
                            @click="visibleLimit += 18"
                        >
                            Tampilkan lebih banyak ({{ filteredAccounts.length - visibleLimit }} tersisa)
                        </button>
                    </div>
                </template>

                <div
                    v-else
                    class="rounded-xl border border-border-subtle bg-surface p-10 text-center"
                >
                    <p class="text-sm text-ink-muted">Tidak ada stok yang cocok dengan filter ini.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex cursor-pointer items-center rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-xs font-semibold text-ink hover:border-accent-sky/50"
                        @click="resetFilters"
                    >
                        Reset Filter
                    </button>
                </div>
            </section>

            <section class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-6 text-xs text-ink-muted" aria-label="Navigasi kategori terkait">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-ink">Kategori:</span>
                    <Link
                        v-for="game in games"
                        :key="game.slug"
                        :href="`/game/${game.slug}`"
                        class="rounded-md border border-border-subtle bg-surface px-2.5 py-1 hover:border-accent-sky/50 hover:text-ink"
                    >
                        Akun {{ game.name }}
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
