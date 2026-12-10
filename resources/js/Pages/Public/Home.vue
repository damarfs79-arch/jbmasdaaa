<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import BannerSlider from '@/Components/Public/BannerSlider.vue';
import InfoMarquee from '@/Components/Public/InfoMarquee.vue';
import GameCategoryCard from '@/Components/Public/GameCategoryCard.vue';
import FlashSale from '@/Components/Public/FlashSale.vue';
import StockFilters from '@/Components/Public/StockFilters.vue';
import AccountCard from '@/Components/Public/AccountCard.vue';
import StepsSection from '@/Components/Public/StepsSection.vue';
import PerksBar from '@/Components/Public/PerksBar.vue';
import FaqAccordion from '@/Components/Public/FaqAccordion.vue';
import Icon from '@/Components/Icon.vue';
import { getEffectivePrice } from '@/utils/format';

const props = defineProps({
    games: {
        type: Array,
        default: () => [],
    },
    banners: {
        type: Array,
        default: () => [],
    },
    flashAccounts: {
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

function filterAndScroll(gameSlug = 'all') {
    selectedGame.value = gameSlug || 'all';
    const el = document.getElementById('stok');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
    }
}

function resetFilters() {
    search.value = '';
    selectedGame.value = 'all';
    selectedStatus.value = 'all';
    priceRange.value = 'all';
}
</script>

<template>
    <SeoHead :seo="seo" />

    <PublicLayout :admin-whatsapp="adminWhatsapp" :whatsapp-admins="settings?.whatsapp_admins || []">
        <div class="mx-auto w-full max-w-6xl space-y-10 px-4 py-8 sm:px-6">
            <BannerSlider :banners="banners" @cta-click="filterAndScroll" />

            <div v-reveal="0">
                <InfoMarquee />
            </div>

            <section class="space-y-4" aria-label="Kategori game">
                <div v-reveal="0" class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-ink uppercase sm:text-2xl">
                        KATEGORI <span class="text-rose-500 light:text-rose-600">GAME</span>
                    </h2>

                    <button
                        type="button"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-border-subtle bg-surface px-4 py-1.5 text-xs font-semibold text-ink transition-colors hover:border-accent-sky/50 hover:text-accent-sky focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="resetFilters(); filterAndScroll('all')"
                    >
                        <span>Lihat semua</span>
                        <Icon name="arrow-right" size-class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4">
                    <div
                        v-for="(game, idx) in games"
                        :key="game.id"
                        v-reveal="idx * 80"
                        class="flex"
                    >
                        <GameCategoryCard :game="game" />
                    </div>
                </div>
            </section>

            <FlashSale
                :accounts="flashAccounts"
                :admin-whatsapp="adminWhatsapp"
            />

            <section id="stok" class="space-y-4 scroll-mt-24">
                <div v-reveal="0" class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-ink uppercase sm:text-2xl">
                        STOK <span class="text-accent-sky">TERBARU</span>
                    </h2>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            :aria-expanded="showFilters"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-border-subtle bg-surface px-3.5 py-1.5 text-xs font-semibold text-ink-muted transition-colors hover:border-accent-sky/50 hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                            @click="showFilters = !showFilters"
                        >
                            <Icon name="settings" size-class="h-3.5 w-3.5" />
                            <span>Filter</span>
                        </button>

                        <Link
                            href="/stok"
                            class="inline-flex items-center gap-1.5 rounded-full border border-border-subtle bg-surface px-4 py-1.5 text-xs font-semibold text-ink transition-colors hover:border-accent-sky/50 hover:text-accent-sky focus-visible:outline-2 focus-visible:outline-accent-sky"
                        >
                            <span>Lihat semua</span>
                            <Icon name="arrow-right" size-class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                <StockFilters
                    v-if="showFilters"
                    v-model:search="search"
                    v-model:selected-game="selectedGame"
                    v-model:selected-status="selectedStatus"
                    v-model:price-range="priceRange"
                    :games="games"
                />

                <div v-if="filteredAccounts.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                    <div
                        v-for="(acc, idx) in filteredAccounts"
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

                <div
                    v-else
                    class="rounded-xl border border-border-subtle bg-surface p-10 text-center text-sm text-ink-muted"
                >
                    Tidak ada stok yang cocok dengan filter ini.
                </div>
            </section>

            <StepsSection />

            <PerksBar />

            <FaqAccordion
                :payment-methods="settings?.payment_methods || 'Transfer bank dan e-wallet sesuai arahan admin resmi.'"
                :warranty-terms="settings?.warranty_terms || 'Garansi keamanan akun sesuai ketentuan toko.'"
            />
        </div>
    </PublicLayout>
</template>
