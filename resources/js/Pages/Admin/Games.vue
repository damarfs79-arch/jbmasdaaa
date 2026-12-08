<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    games: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const deleteError = computed(() => page.props.errors?.delete || '');

const modalOpen = ref(false);
const editingGame = ref(null);
const deletingGame = ref(null);
const isDeleting = ref(false);
const previewUrl = ref(null);
const previewFailed = ref(false);
const fileSizeError = ref('');
const failedLogos = ref({});
let activeLogoBlobUrl = null;

function revokeLogoBlob() {
    if (activeLogoBlobUrl) {
        URL.revokeObjectURL(activeLogoBlobUrl);
        activeLogoBlobUrl = null;
    }
}

onUnmounted(revokeLogoBlob);

const form = useForm({
    name: '',
    slug: '',
    accent_color: '#2563EB',
    sort_order: 0,
    is_active: true,
    logo: null,
    logo_url: '',
    remove_logo: false,
});

function fallbackIconFor(slug) {
    if (slug === 'free-fire') return 'flame';
    if (slug === 'mobile-legends') return 'swords';
    return 'gamepad';
}

function openCreateModal() {
    editingGame.value = null;
    form.reset();
    form.clearErrors();
    form.accent_color = '#2563EB';
    form.sort_order = props.games.length + 1;
    form.is_active = true;
    form.remove_logo = false;
    previewUrl.value = null;
    previewFailed.value = false;
    fileSizeError.value = '';
    modalOpen.value = true;
}

function openEditModal(game) {
    editingGame.value = game;
    form.clearErrors();
    form.name = game.name;
    form.slug = game.slug;
    form.accent_color = game.accent_color || '#2563EB';
    form.sort_order = game.sort_order ?? 0;
    form.is_active = Boolean(game.is_active);
    form.logo = null;
    form.logo_url = game.logo_path && game.logo_path.startsWith('http') ? game.logo_path : '';
    form.remove_logo = false;
    previewUrl.value = game.logo_url || null;
    previewFailed.value = false;
    fileSizeError.value = '';
    modalOpen.value = true;
}

function onLogoFileChange(event) {
    const file = event.target.files?.[0] || null;
    fileSizeError.value = '';
    form.clearErrors('logo');

    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        fileSizeError.value = 'Ukuran file logo maksimal 2 MB.';
        event.target.value = '';
        return;
    }

    revokeLogoBlob();
    form.logo = file;
    form.logo_url = '';
    form.remove_logo = false;
    previewFailed.value = false;
    activeLogoBlobUrl = URL.createObjectURL(file);
    previewUrl.value = activeLogoBlobUrl;
}

function onLogoUrlInput() {
    form.clearErrors('logo_url');
    if (form.logo_url.trim()) {
        revokeLogoBlob();
        form.logo = null;
        form.remove_logo = false;
        previewFailed.value = false;
        previewUrl.value = form.logo_url.trim();
    } else if (!form.logo) {
        previewUrl.value = editingGame.value?.logo_url && !form.remove_logo ? editingGame.value.logo_url : null;
    }
}

function clearSelectedLogo() {
    revokeLogoBlob();
    form.logo = null;
    form.logo_url = '';
    form.remove_logo = true;
    previewUrl.value = null;
    previewFailed.value = false;
    fileSizeError.value = '';
}

function submit() {
    if (fileSizeError.value) return;

    const targetUrl = editingGame.value
        ? `/admin/games/${editingGame.value.id}`
        : '/admin/games';

    form.transform((data) => ({
        ...data,
        is_active: data.is_active ? 1 : 0,
        remove_logo: data.remove_logo ? 1 : 0,
        ...(editingGame.value ? { _method: 'put' } : {}),
    })).post(targetUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
}

function removeLogoDirectly(game) {
    router.delete(`/admin/games/${game.id}/logo`, {
        preserveScroll: true,
    });
}

function confirmDeleteGame() {
    if (!deletingGame.value || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(`/admin/games/${deletingGame.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingGame.value = null;
        },
    });
}
</script>

<template>
    <Head title="Kategori Game - Admin MASDAAAJEMBER" />

    <AdminLayout
        title="Kategori Game"
        subtitle="Kelola kategori dan logo game yang tampil di halaman publik."
        active-menu="games"
    >
        <template #header-actions>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                @click="openCreateModal"
            >
                <Icon name="plus" size-class="h-4 w-4" />
                <span>Tambah Kategori</span>
            </button>
        </template>

        <div class="space-y-4">
            <div
                v-if="deleteError"
                class="rounded-xl border border-sold/40 bg-sold/10 px-4 py-3 text-sm text-sold"
                role="alert"
            >
                {{ deleteError }}
            </div>

            <div v-if="games.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="game in games"
                    :key="game.id"
                    class="flex flex-col justify-between gap-4 rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3.5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-canvas)] p-2 text-accent-sky">
                                <img
                                    v-if="game.logo_url && !failedLogos[game.id]"
                                    :src="game.logo_url"
                                    :alt="game.name"
                                    class="h-full w-full object-contain"
                                    @error="failedLogos[game.id] = true"
                                >
                                <Icon
                                    v-else
                                    :name="fallbackIconFor(game.slug)"
                                    size-class="h-6 w-6"
                                />
                            </div>

                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h2 class="truncate text-base font-bold text-ink">{{ game.name }}</h2>
                                    <span
                                        class="shrink-0 rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                                        :class="game.is_active
                                            ? 'border-ready/30 bg-ready/15 text-ready'
                                            : 'border-border-subtle bg-surface-alt text-ink-muted'"
                                    >
                                        {{ game.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="mt-0.5 truncate text-xs text-ink-muted">/{{ game.slug }}</div>
                                <div class="mt-1 flex items-center gap-2 text-xs text-ink-muted">
                                    <span>{{ game.accounts_count }} stok</span>
                                    <span>&bull;</span>
                                    <span>Urutan {{ game.sort_order }}</span>
                                </div>
                            </div>
                        </div>

                        <span
                            class="h-5 w-5 shrink-0 rounded-md border border-border-subtle"
                            :style="{ backgroundColor: game.accent_color || '#2563EB' }"
                            :title="`Warna aksen ${game.accent_color}`"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--admin-border)] pt-3">
                        <button
                            v-if="game.logo_url"
                            type="button"
                            class="cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-3 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:border-booked/50 hover:text-booked"
                            @click="removeLogoDirectly(game)"
                        >
                            Hapus Logo
                        </button>
                        <button
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-border-subtle bg-surface-alt px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:border-accent-sky/50 hover:text-accent-sky"
                            @click="openEditModal(game)"
                        >
                            <Icon name="edit" size-class="h-3.5 w-3.5" />
                            <span>Edit</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-border-subtle bg-surface-alt px-3 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:border-sold/50 hover:text-sold"
                            @click="deletingGame = game"
                        >
                            <Icon name="trash" size-class="h-3.5 w-3.5" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-xl border border-border-subtle bg-surface p-10 text-center text-sm text-ink-muted"
            >
                Belum ada kategori game. Klik Tambah Kategori untuk membuat kategori baru.
            </div>
        </div>

        <!-- Add / Edit Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-game-title"
        >
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-border-subtle pb-3.5">
                    <h2 id="modal-game-title" class="text-lg font-bold text-ink">
                        {{ editingGame ? 'Edit Kategori Game' : 'Tambah Kategori Game' }}
                    </h2>
                    <button
                        type="button"
                        aria-label="Tutup modal"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted hover:bg-surface-alt hover:text-ink"
                        @click="modalOpen = false"
                    >
                        <Icon name="close" size-class="h-4 w-4" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-ink-muted">Logo Game</label>
                        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:gap-4">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border-subtle bg-surface-alt p-2.5 text-accent-sky">
                                <img
                                    v-if="previewUrl && !previewFailed"
                                    :src="previewUrl"
                                    alt="Preview logo game"
                                    class="h-full w-full object-contain"
                                    @error="previewFailed = true"
                                >
                                <Icon
                                    v-else
                                    :name="fallbackIconFor(form.slug)"
                                    size-class="h-8 w-8"
                                />
                            </div>

                            <div class="min-w-0 flex-1 space-y-2">
                                <input
                                    id="game-logo-file"
                                    type="file"
                                    accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                    class="block w-full text-xs text-ink-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-border-subtle file:bg-surface-alt file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:border-accent-sky"
                                    @change="onLogoFileChange"
                                >
                                <p class="text-[11px] text-ink-muted">
                                    PNG, JPG, atau WEBP. Maksimal 2 MB. Kosongkan untuk memakai ikon bawaan.
                                </p>
                                <button
                                    v-if="previewUrl"
                                    type="button"
                                    class="cursor-pointer text-xs font-medium text-sold hover:underline"
                                    @click="clearSelectedLogo"
                                >
                                    Hapus logo &amp; pakai ikon bawaan
                                </button>
                            </div>
                        </div>
                        <p v-if="fileSizeError || form.errors.logo" class="mt-1 text-xs text-sold">
                            {{ fileSizeError || form.errors.logo }}
                        </p>
                    </div>

                    <div>
                        <label for="game-logo-url" class="mb-1 block text-xs font-medium text-ink-muted">
                            Atau URL Logo (Opsional)
                        </label>
                        <input
                            id="game-logo-url"
                            v-model="form.logo_url"
                            type="url"
                            placeholder="https://example.com/logo-game.png"
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            @input="onLogoUrlInput"
                        >
                        <p v-if="form.errors.logo_url" class="mt-1 text-xs text-sold">{{ form.errors.logo_url }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="game-name" class="mb-1 block text-xs font-medium text-ink-muted">Nama Game</label>
                            <input
                                id="game-name"
                                v-model="form.name"
                                type="text"
                                placeholder="Free Fire / PUBG Mobile"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                            <p v-if="form.errors.name" class="mt-1 text-xs text-sold">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label for="game-slug" class="mb-1 block text-xs font-medium text-ink-muted">Slug (Opsional)</label>
                            <input
                                id="game-slug"
                                v-model="form.slug"
                                type="text"
                                placeholder="Otomatis dari nama"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                            <p v-if="form.errors.slug" class="mt-1 text-xs text-sold">{{ form.errors.slug }}</p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="game-accent-color" class="mb-1 block text-xs font-medium text-ink-muted">Warna Aksen</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="form.accent_color"
                                    type="color"
                                    aria-label="Pilih warna aksen"
                                    class="h-9 w-11 cursor-pointer rounded-lg border border-border-subtle bg-surface-alt p-1"
                                >
                                <input
                                    id="game-accent-color"
                                    v-model="form.accent_color"
                                    type="text"
                                    placeholder="#2563EB"
                                    class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                                >
                            </div>
                            <p v-if="form.errors.accent_color" class="mt-1 text-xs text-sold">{{ form.errors.accent_color }}</p>
                        </div>

                        <div>
                            <label for="game-sort-order" class="mb-1 block text-xs font-medium text-ink-muted">Urutan Tampil</label>
                            <input
                                id="game-sort-order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                            <p v-if="form.errors.sort_order" class="mt-1 text-xs text-sold">{{ form.errors.sort_order }}</p>
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-border-subtle bg-surface-alt p-3">
                        <div>
                            <div class="text-xs font-semibold text-ink">Tampilkan di Halaman Publik</div>
                            <div class="text-[11px] text-ink-muted">Nonaktifkan jika kategori tidak ingin ditampilkan ke pengunjung.</div>
                        </div>
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 cursor-pointer accent-accent"
                        >
                    </label>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                        <button
                            type="button"
                            class="w-full cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink sm:w-auto"
                            @click="modalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing || Boolean(fileSizeError)"
                            class="w-full cursor-pointer rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 sm:w-auto"
                        >
                            {{ form.processing ? 'Menyimpan...' : (editingGame ? 'Simpan Perubahan' : 'Simpan Kategori') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="deletingGame"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-delete-game-title"
        >
            <div class="w-full max-w-md rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="modal-delete-game-title" class="text-base font-bold text-ink">
                    Hapus Kategori Game
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Yakin ingin menghapus kategori <span class="font-semibold text-ink">{{ deletingGame.name }}</span>? File logo terkait juga akan dihapus dari penyimpanan.
                </p>

                <div class="mt-5 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink disabled:opacity-60"
                        @click="deletingGame = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-lg bg-sold px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-600 disabled:opacity-60"
                        @click="confirmDeleteGame"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Hapus Permanen' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
