<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MetricCard from '@/Components/Admin/MetricCard.vue';
import StockDonut from '@/Components/Admin/StockDonut.vue';
import StockList from '@/Components/Admin/StockList.vue';
import AddStockModal from '@/Components/Admin/AddStockModal.vue';
import { formatRupiah } from '@/utils/format';

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
    gameBreakdown: {
        type: Array,
        default: () => [],
    },
    games: {
        type: Array,
        default: () => [],
    },
    accounts: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ game: 'all', status: 'all' }),
    },
});

const page = usePage();
const isSuperAdmin = computed(() => page.props.auth?.user?.role === 'super_admin');
const modalOpen = ref(false);
const editingAccount = ref(null);
const deletingAccount = ref(null);
const isDeleting = ref(false);

const activeMenu = computed(() => {
    if (props.filters?.game === 'free-fire') return 'free-fire';
    if (props.filters?.game === 'mobile-legends') return 'mobile-legends';
    if (page.url.includes('status=all')) return 'all-stock';
    return 'dashboard';
});

const isStockOnlyView = computed(() => activeMenu.value !== 'dashboard');

const defaultGameId = computed(() => {
    if (!props.filters?.game || props.filters.game === 'all') return '';
    return props.games.find((g) => g.slug === props.filters.game)?.id || '';
});

function stockShare(count) {
    if (!props.metrics?.totalStock) return 0;
    return Math.round((count / props.metrics.totalStock) * 100);
}

const readyShare = computed(() => stockShare(props.metrics?.readyCount || 0));
const soldShare = computed(() => stockShare(props.metrics?.soldCount || 0));

const pageMeta = computed(() => {
    if (activeMenu.value === 'free-fire') {
        return { title: 'Stok Free Fire', subtitle: 'Kelola data stok akun Free Fire.' };
    }
    if (activeMenu.value === 'mobile-legends') {
        return { title: 'Stok Mobile Legends', subtitle: 'Kelola data stok akun Mobile Legends.' };
    }
    if (activeMenu.value === 'all-stock') {
        return { title: 'Semua Stok', subtitle: 'Kelola seluruh data stok akun.' };
    }
    return {
        title: 'Dashboard',
        subtitle: isSuperAdmin.value ? 'Ringkasan stok, modal, dan keuntungan.' : 'Ringkasan dan pengelolaan stok akun.',
    };
});

function openCreateModal() {
    editingAccount.value = null;
    modalOpen.value = true;
}

function openEditModal(account) {
    editingAccount.value = account;
    modalOpen.value = true;
}

function requestDeleteAccount(account) {
    deletingAccount.value = account;
}

function confirmDeleteAccount() {
    if (!deletingAccount.value || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(`/admin/accounts/${deletingAccount.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingAccount.value = null;
        },
    });
}
</script>

<template>
    <Head title="Admin Dashboard - MASDAAAJEMBER" />

    <AdminLayout
        :title="pageMeta.title"
        :subtitle="pageMeta.subtitle"
        :active-menu="activeMenu"
    >
        <div class="space-y-5">
            <template v-if="!isStockOnlyView">
                <!-- Band 1: Ringkasan inventaris stok -->
                <section aria-label="Ringkasan inventaris stok">
                    <div class="grid divide-y divide-[var(--admin-border-subtle)] rounded-lg border border-[var(--admin-border)] bg-[var(--admin-sidebar)] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                        <div class="px-4 py-3">
                            <div class="text-xs font-medium text-ink-muted">Total Stok</div>
                            <div class="mt-1 flex items-baseline justify-between gap-2">
                                <span class="text-xl font-bold tracking-tight text-ink tabular-nums">
                                    {{ metrics.totalStock }}
                                </span>
                                <span class="text-[11px] text-ink-muted/75 tabular-nums">
                                    {{ metrics.bookedCount ? `${metrics.bookedCount} proses` : 'Semua akun' }}
                                </span>
                            </div>
                        </div>

                        <div class="px-4 py-3">
                            <div class="flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                                <span class="h-1.5 w-1.5 rounded-full bg-ready" aria-hidden="true" />
                                <span>Ready</span>
                            </div>
                            <div class="mt-1 flex items-baseline justify-between gap-2">
                                <span class="text-xl font-bold tracking-tight text-ink tabular-nums">
                                    {{ metrics.readyCount }}
                                </span>
                                <span class="text-[11px] text-ink-muted/75 tabular-nums">
                                    {{ readyShare }}% siap jual
                                </span>
                            </div>
                        </div>

                        <div class="px-4 py-3">
                            <div class="flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                                <span class="h-1.5 w-1.5 rounded-full bg-ink-muted/60" aria-hidden="true" />
                                <span>Terjual</span>
                            </div>
                            <div class="mt-1 flex items-baseline justify-between gap-2">
                                <span class="text-xl font-bold tracking-tight text-ink tabular-nums">
                                    {{ metrics.soldCount }}
                                </span>
                                <span class="text-[11px] text-ink-muted/75 tabular-nums">
                                    {{ soldShare }}% terjual
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Band 2: Nilai & profitabilitas (khusus Super Admin) -->
                <section v-if="isSuperAdmin" class="grid gap-4 sm:grid-cols-3" aria-label="Metrik nilai dan keuntungan">
                    <MetricCard
                        label="Total Modal Stok"
                        :value="formatRupiah(metrics.totalCapital)"
                        hint="Modal akun ready"
                    />
                    <MetricCard
                        label="Potensi Laba"
                        :value="formatRupiah(metrics.potentialProfit)"
                        hint="Estimasi margin akun ready"
                    />
                    <MetricCard
                        label="Laba Realisasi"
                        :value="formatRupiah(metrics.realizedProfit)"
                        hint="Profit bersih terjual"
                        :featured="true"
                    />
                </section>

                <!-- Band 3: Statistik & tabel stok -->
                <section class="grid items-start gap-5 xl:grid-cols-12">
                    <div class="xl:sticky xl:top-6 xl:col-span-4">
                        <StockDonut
                            :total-stock="metrics.totalStock"
                            :ready-count="metrics.readyCount"
                            :booked-count="metrics.bookedCount"
                            :sold-count="metrics.soldCount"
                            :game-breakdown="gameBreakdown"
                        />
                    </div>

                    <div class="min-w-0 xl:col-span-8">
                        <StockList
                            :accounts="accounts"
                            :games="games"
                            :initial-game="filters.game"
                            :initial-status="filters.status"
                            @create="openCreateModal"
                            @edit="openEditModal"
                            @delete="requestDeleteAccount"
                        />
                    </div>
                </section>
            </template>

            <StockList
                v-else
                :accounts="accounts"
                :games="games"
                :initial-game="filters.game"
                :initial-status="filters.status"
                @create="openCreateModal"
                @edit="openEditModal"
                @delete="requestDeleteAccount"
            />
        </div>

        <AddStockModal
            :show="modalOpen"
            :games="games"
            :editing-account="editingAccount"
            :default-game-id="defaultGameId"
            @close="modalOpen = false"
        />

        <div
            v-if="deletingAccount"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-delete-title"
        >
            <div class="w-full max-w-md rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="modal-delete-title" class="text-base font-bold text-ink">
                    Hapus Stok Akun
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Yakin ingin menghapus akun <span class="font-semibold text-ink">{{ deletingAccount.code }}</span> ({{ deletingAccount.title }})? Semua screenshot terkait juga akan dihapus.
                </p>

                <div class="mt-5 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink disabled:opacity-60"
                        @click="deletingAccount = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-lg bg-sold px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-600 disabled:opacity-60"
                        @click="confirmDeleteAccount"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Hapus Permanen' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
