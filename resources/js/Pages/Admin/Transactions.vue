<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MetricCard from '@/Components/Admin/MetricCard.vue';
import Icon from '@/Components/Icon.vue';
import { formatRupiah, formatThousands } from '@/utils/format';

const page = usePage();
const isSuperAdmin = computed(() => page.props.auth?.user?.role === 'super_admin');

const props = defineProps({
    games: {
        type: Array,
        default: () => [],
    },
    transactions: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({ count: 0, totalRevenue: 0, totalProfit: 0 }),
    },
});

const searchInput = ref('');
const search = ref('');
const selectedGame = ref('all');
const editingTx = ref(null);
const deletingTx = ref(null);
const isDeleting = ref(false);
const soldPriceDisplay = ref('');
let searchTimer = null;

watch(searchInput, (val) => {
    if (searchTimer) window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        search.value = val;
    }, 220);
});

onUnmounted(() => {
    if (searchTimer) window.clearTimeout(searchTimer);
});

const form = useForm({
    buyer_name: '',
    buyer_contact: '',
    sold_price: 0,
    notes: '',
});

const filteredTransactions = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.transactions.filter((tx) => {
        if (selectedGame.value !== 'all' && tx.account?.game?.slug !== selectedGame.value) {
            return false;
        }
        if (query) {
            const hay = `${tx.account?.code || ''} ${tx.account?.title || ''} ${tx.buyer_name || ''} ${tx.buyer_contact || ''}`.toLowerCase();
            if (!hay.includes(query)) return false;
        }
        return true;
    });
});

const liveProfit = computed(() => {
    if (!editingTx.value) return 0;
    return Number(form.sold_price || 0) - Number(editingTx.value.buy_price_snapshot || 0);
});

function formatDateTime(isoString) {
    if (!isoString) return '-';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
}

function openEditModal(tx) {
    editingTx.value = tx;
    form.clearErrors();
    form.buyer_name = tx.buyer_name || '';
    form.buyer_contact = tx.buyer_contact || '';
    form.sold_price = tx.sold_price || 0;
    form.notes = tx.notes || '';
    soldPriceDisplay.value = formatThousands(tx.sold_price || 0);
}

function onSoldPriceInput(event) {
    const digits = String(event.target.value ?? '').replace(/\D/g, '');
    form.sold_price = digits ? Number(digits) : 0;
    form.clearErrors('sold_price');
    const formatted = digits ? formatThousands(digits) : '';
    soldPriceDisplay.value = formatted;
    event.target.value = formatted;
}

function submitEdit() {
    if (!editingTx.value) return;

    form.put(`/admin/transactions/${editingTx.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingTx.value = null;
        },
    });
}

function confirmDelete() {
    if (!deletingTx.value || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(`/admin/transactions/${deletingTx.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingTx.value = null;
        },
    });
}
</script>

<template>
    <Head title="Transaksi - Admin MASDAAAJEMBER" />

    <AdminLayout
        title="Transaksi"
        subtitle="Catatan otomatis setiap akun yang berstatus Sold Out."
        active-menu="transactions"
    >
        <div class="space-y-6">
            <section
                class="grid gap-4"
                :class="isSuperAdmin ? 'sm:grid-cols-3' : 'sm:grid-cols-2'"
                aria-label="Ringkasan transaksi"
            >
                <MetricCard label="Total Transaksi" :value="summary.count" icon="receipt" tone="blue" />
                <MetricCard label="Total Omzet" :value="formatRupiah(summary.totalRevenue)" icon="wallet" tone="sky" />
                <MetricCard
                    v-if="isSuperAdmin"
                    label="Total Laba Realisasi"
                    :value="formatRupiah(summary.totalProfit)"
                    icon="award"
                    tone="green"
                />
            </section>

            <section class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--admin-border)] px-4 py-3.5 sm:px-5">
                    <div class="flex items-baseline gap-2.5">
                        <h2 class="text-sm font-semibold text-ink sm:text-base">Riwayat Transaksi</h2>
                        <span class="text-xs text-ink-muted" role="status" aria-atomic="true">
                            {{ filteredTransactions.length }} transaksi
                        </span>
                    </div>

                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                        <div class="relative w-full sm:w-56">
                            <label for="tx-search" class="sr-only">Cari transaksi</label>
                            <Icon
                                name="search"
                                size-class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-ink-muted/75"
                            />
                            <input
                                id="tx-search"
                                v-model="searchInput"
                                type="search"
                                placeholder="Cari kode, pembeli..."
                                class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] py-1.5 pr-3 pl-8 text-xs text-ink placeholder:text-ink-muted/75 focus:border-accent-sky focus:outline-none"
                            >
                        </div>

                        <div class="w-full sm:w-auto">
                            <label for="tx-game-filter" class="sr-only">Filter Game</label>
                            <select
                                id="tx-game-filter"
                                v-model="selectedGame"
                                class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-2.5 py-1.5 text-xs font-medium text-ink focus:border-accent-sky focus:outline-none sm:w-auto"
                            >
                                <option value="all">Semua Game</option>
                                <option v-for="game in games" :key="game.id" :value="game.slug">
                                    {{ game.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <template v-if="filteredTransactions.length">
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-[var(--admin-border-subtle)] text-ink-muted">
                                    <th class="py-2.5 pr-3 pl-5 font-medium">Akun</th>
                                    <th class="px-3 py-2.5 font-medium">Pembeli</th>
                                    <th class="px-3 py-2.5 font-medium">Tanggal</th>
                                    <th v-if="isSuperAdmin" class="px-3 py-2.5 text-right font-medium">Modal</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Terjual</th>
                                    <th v-if="isSuperAdmin" class="px-3 py-2.5 text-right font-medium">Laba</th>
                                    <th class="py-2.5 pr-5 pl-3 text-right font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--admin-border-subtle)]">
                                <tr
                                    v-for="tx in filteredTransactions"
                                    :key="tx.id"
                                    class="transition-colors hover:bg-ink/[0.025]"
                                >
                                    <td class="py-3 pr-3 pl-5">
                                        <div class="font-semibold text-ink">{{ tx.account?.code || '-' }}</div>
                                        <div class="text-[11px] text-ink-muted">
                                            {{ tx.account?.game?.name || 'Game' }}
                                            <span v-if="tx.account?.title"> &bull; {{ tx.account.title }}</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-medium text-ink">{{ tx.buyer_name }}</div>
                                        <div v-if="tx.buyer_contact || tx.notes" class="max-w-[200px] truncate text-[11px] text-ink-muted">
                                            {{ tx.buyer_contact || tx.notes }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-ink-muted">
                                        {{ formatDateTime(tx.sold_at) }}
                                    </td>
                                    <td v-if="isSuperAdmin" class="px-3 py-3 text-right whitespace-nowrap text-ink-muted">
                                        {{ formatRupiah(tx.buy_price_snapshot) }}
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap font-semibold text-ink">
                                        {{ formatRupiah(tx.sold_price) }}
                                    </td>
                                    <td
                                        v-if="isSuperAdmin"
                                        class="px-3 py-3 text-right whitespace-nowrap font-semibold"
                                        :class="tx.profit < 0 ? 'text-sold' : 'text-ready'"
                                    >
                                        {{ formatRupiah(tx.profit) }}
                                    </td>
                                    <td class="py-3 pr-5 pl-3 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                aria-label="Edit transaksi"
                                                class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-accent-sky"
                                                @click="openEditModal(tx)"
                                            >
                                                <Icon name="edit" size-class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                aria-label="Hapus transaksi"
                                                class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-sold"
                                                @click="deletingTx = tx"
                                            >
                                                <Icon name="trash" size-class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-[var(--admin-border-subtle)] md:hidden">
                        <div
                            v-for="tx in filteredTransactions"
                            :key="`m-${tx.id}`"
                            class="space-y-2.5 px-4 py-3.5 text-xs"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-ink">{{ tx.account?.code || '-' }}</div>
                                    <div class="truncate text-[11px] text-ink-muted">
                                        {{ tx.account?.game?.name || 'Game' }}
                                        <span v-if="tx.account?.title"> &bull; {{ tx.account.title }}</span>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        aria-label="Edit transaksi"
                                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-accent-sky"
                                        @click="openEditModal(tx)"
                                    >
                                        <Icon name="edit" size-class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Hapus transaksi"
                                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-sold"
                                        @click="deletingTx = tx"
                                    >
                                        <Icon name="trash" size-class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-[11px] text-ink-muted">
                                <span class="font-medium text-ink">{{ tx.buyer_name }}</span>
                                <span>{{ formatDateTime(tx.sold_at) }}</span>
                            </div>

                            <div
                                class="grid gap-2 rounded-md border border-[var(--admin-border-subtle)] bg-[var(--admin-canvas)] px-3 py-2 tabular-nums"
                                :class="isSuperAdmin ? 'grid-cols-3' : 'grid-cols-1'"
                            >
                                <div v-if="isSuperAdmin">
                                    <div class="text-[10px] text-ink-muted">Modal</div>
                                    <div class="font-medium text-ink-muted">{{ formatRupiah(tx.buy_price_snapshot) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-ink-muted">Terjual</div>
                                    <div class="font-semibold text-ink">{{ formatRupiah(tx.sold_price) }}</div>
                                </div>
                                <div v-if="isSuperAdmin" class="text-right">
                                    <div class="text-[10px] text-ink-muted">Laba</div>
                                    <div class="font-semibold" :class="tx.profit < 0 ? 'text-sold' : 'text-ready'">
                                        {{ formatRupiah(tx.profit) }}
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
                    Belum ada transaksi. Transaksi otomatis muncul saat ada akun yang diubah menjadi Sold Out.
                </div>
            </section>
        </div>

        <!-- Edit Transaction Modal -->
        <div
            v-if="editingTx"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-tx-title"
        >
            <div class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-border-subtle pb-3.5">
                    <h2 id="modal-tx-title" class="text-base font-bold text-ink">
                        Edit Transaksi ({{ editingTx.account?.code }})
                    </h2>
                    <button
                        type="button"
                        aria-label="Tutup modal"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted hover:bg-surface-alt hover:text-ink"
                        @click="editingTx = null"
                    >
                        <Icon name="close" size-class="h-4 w-4" />
                    </button>
                </div>

                <form class="mt-4 space-y-3.5" @submit.prevent="submitEdit">
                    <div>
                        <label for="tx-buyer-name" class="mb-1 block text-xs font-medium text-ink-muted">Nama Pembeli</label>
                        <input
                            id="tx-buyer-name"
                            v-model="form.buyer_name"
                            type="text"
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        >
                        <p v-if="form.errors.buyer_name" class="mt-1 text-xs text-sold">{{ form.errors.buyer_name }}</p>
                    </div>

                    <div>
                        <label for="tx-buyer-contact" class="mb-1 block text-xs font-medium text-ink-muted">Kontak Pembeli (WhatsApp/Opsional)</label>
                        <input
                            id="tx-buyer-contact"
                            v-model="form.buyer_contact"
                            type="text"
                            placeholder="0812..."
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        >
                        <p v-if="form.errors.buyer_contact" class="mt-1 text-xs text-sold">{{ form.errors.buyer_contact }}</p>
                    </div>

                    <div>
                        <label for="tx-sold-price" class="mb-1 block text-xs font-medium text-ink-muted">Harga Terjual</label>
                        <input
                            id="tx-sold-price"
                            :value="soldPriceDisplay"
                            type="text"
                            inputmode="numeric"
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            @input="onSoldPriceInput"
                        >
                        <p v-if="form.errors.sold_price" class="mt-1 text-xs text-sold">{{ form.errors.sold_price }}</p>
                    </div>

                    <div v-if="isSuperAdmin" class="rounded-lg border border-border-subtle bg-surface-alt px-3.5 py-2.5 text-xs">
                        <span class="text-ink-muted">Modal: {{ formatRupiah(editingTx.buy_price_snapshot) }} &bull; </span>
                        <span :class="liveProfit < 0 ? 'font-bold text-sold' : 'font-bold text-ready'">
                            Laba: {{ formatRupiah(liveProfit) }}
                        </span>
                    </div>

                    <div>
                        <label for="tx-notes" class="mb-1 block text-xs font-medium text-ink-muted">Catatan</label>
                        <textarea
                            id="tx-notes"
                            v-model="form.notes"
                            rows="2"
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        />
                    </div>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                        <button
                            type="button"
                            class="w-full cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink sm:w-auto"
                            @click="editingTx = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full cursor-pointer rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 sm:w-auto"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="deletingTx"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-delete-tx-title"
        >
            <div class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="modal-delete-tx-title" class="text-base font-bold text-ink">
                    Hapus Transaksi
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Yakin ingin menghapus catatan transaksi akun <span class="font-semibold text-ink">{{ deletingTx.account?.code }}</span>?
                </p>

                <div class="mt-5 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink disabled:opacity-60"
                        @click="deletingTx = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-lg bg-sold px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-600 disabled:opacity-60"
                        @click="confirmDelete"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
