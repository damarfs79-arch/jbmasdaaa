<script setup>
import { onUnmounted, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import SelectDropdown from '@/Components/SelectDropdown.vue';
import { PRICE_RANGE_OPTIONS, STATUS_FILTER_OPTIONS } from '@/utils/format';

const props = defineProps({
    search: {
        type: String,
        default: '',
    },
    selectedGame: {
        type: String,
        default: 'all',
    },
    selectedStatus: {
        type: String,
        default: 'all',
    },
    priceRange: {
        type: String,
        default: 'all',
    },
    games: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits([
    'update:search',
    'update:selectedGame',
    'update:selectedStatus',
    'update:priceRange',
]);

const localSearch = ref(props.search);
let searchTimer = null;

watch(() => props.search, (val) => {
    localSearch.value = val;
});

function onSearchInput(event) {
    const val = event.target.value;
    localSearch.value = val;
    if (searchTimer) window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        emit('update:search', val);
    }, 220);
}

onUnmounted(() => {
    if (searchTimer) window.clearTimeout(searchTimer);
});

const statusOptions = STATUS_FILTER_OPTIONS;
</script>

<template>
    <div class="rounded-xl border border-border-subtle bg-surface p-4 sm:p-5">
        <div class="grid gap-4 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="catalog-search" class="mb-1.5 block text-xs font-medium text-ink-muted">
                    Cari Kode Akun atau Spesifikasi
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                        <Icon name="search" size-class="h-4 w-4" />
                    </span>
                    <input
                        id="catalog-search"
                        type="search"
                        :value="localSearch"
                        placeholder="Contoh: #001 atau FF Sultan"
                        class="w-full rounded-lg border border-border-subtle bg-surface-alt py-2.5 pr-3 pl-9 text-sm text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                        @input="onSearchInput"
                    >
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="price-range" class="mb-1.5 block text-xs font-medium text-ink-muted">
                    Rentang Harga
                </label>
                <SelectDropdown
                    id="price-range"
                    :model-value="priceRange"
                    :options="PRICE_RANGE_OPTIONS"
                    button-class="py-2.5"
                    @update:model-value="emit('update:priceRange', $event)"
                />
            </div>

            <div class="md:col-span-4">
                <span class="mb-1.5 block text-xs font-medium text-ink-muted">Game</span>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        :aria-pressed="selectedGame === 'all'"
                        class="cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                        :class="selectedGame === 'all' ? 'border-accent bg-accent text-white' : 'border-border-subtle bg-surface-alt text-ink-muted hover:text-ink'"
                        @click="emit('update:selectedGame', 'all')"
                    >
                        Semua
                    </button>
                    <button
                        v-for="game in games"
                        :key="game.slug"
                        type="button"
                        :aria-pressed="selectedGame === game.slug"
                        class="cursor-pointer rounded-lg border px-3 py-2 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                        :class="selectedGame === game.slug ? 'border-accent bg-accent text-white' : 'border-border-subtle bg-surface-alt text-ink-muted hover:text-ink'"
                        @click="emit('update:selectedGame', game.slug)"
                    >
                        {{ game.name }}
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border-subtle pt-4">
            <span class="mr-1 text-xs font-medium text-ink-muted">Status:</span>
            <button
                v-for="opt in statusOptions"
                :key="opt.value"
                type="button"
                :aria-pressed="selectedStatus === opt.value"
                class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                :class="selectedStatus === opt.value ? 'border-accent-sky bg-accent-sky/15 text-accent-sky' : 'border-border-subtle bg-surface-alt text-ink-muted hover:text-ink'"
                @click="emit('update:selectedStatus', opt.value)"
            >
                {{ opt.label }}
            </button>
        </div>
    </div>
</template>
