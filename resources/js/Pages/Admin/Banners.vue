<script setup>
import { onUnmounted, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    banners: {
        type: Array,
        default: () => [],
    },
    games: {
        type: Array,
        default: () => [],
    },
});

const modalOpen = ref(false);
const editingBanner = ref(null);
const deletingBanner = ref(null);
const isDeleting = ref(false);
const previewUrl = ref(null);
const failedImages = ref({});
let activeBlobUrl = null;

const form = useForm({
    title: '',
    subtitle: '',
    cta_label: 'Lihat Stok',
    target_game: 'all',
    sort_order: 1,
    is_active: true,
    image: null,
});

function revokeBlob() {
    if (activeBlobUrl) {
        URL.revokeObjectURL(activeBlobUrl);
        activeBlobUrl = null;
    }
}

onUnmounted(revokeBlob);

function targetLabel(targetGame) {
    if (!targetGame || targetGame === 'all') return 'Semua Stok';
    return props.games.find((g) => g.slug === targetGame)?.name || targetGame;
}

function openCreateModal() {
    revokeBlob();
    editingBanner.value = null;
    form.reset();
    form.clearErrors();
    form.cta_label = 'Lihat Stok';
    form.target_game = 'all';
    form.sort_order = props.banners.length + 1;
    form.is_active = true;
    previewUrl.value = null;
    modalOpen.value = true;
}

function openEditModal(banner) {
    revokeBlob();
    editingBanner.value = banner;
    form.clearErrors();
    form.title = banner.title || '';
    form.subtitle = banner.subtitle || '';
    form.cta_label = banner.cta_label || 'Lihat Stok';
    form.target_game = banner.target_game || 'all';
    form.sort_order = banner.sort_order ?? 0;
    form.is_active = Boolean(banner.is_active);
    form.image = null;
    previewUrl.value = banner.image_url || banner.image_path || null;
    modalOpen.value = true;
}

function onImageChange(event) {
    const file = event.target.files?.[0] || null;
    form.clearErrors('image');
    if (!file) return;

    revokeBlob();
    form.image = file;
    activeBlobUrl = URL.createObjectURL(file);
    previewUrl.value = activeBlobUrl;
}

function submit() {
    const targetUrl = editingBanner.value
        ? `/admin/banners/${editingBanner.value.id}`
        : '/admin/banners';

    form.transform((data) => ({
        ...data,
        is_active: data.is_active ? 1 : 0,
        ...(editingBanner.value ? { _method: 'put' } : {}),
    })).post(targetUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
}

function confirmDelete() {
    if (!deletingBanner.value || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(`/admin/banners/${deletingBanner.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingBanner.value = null;
        },
    });
}
</script>

<template>
    <Head title="Banner Slide - Admin MASDAAAJEMBER" />

    <AdminLayout
        title="Banner Slide"
        subtitle="Kelola banner promosi yang tampil di halaman beranda."
        active-menu="banners"
    >
        <template #header-actions>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-accent px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                @click="openCreateModal"
            >
                <Icon name="plus" size-class="h-3.5 w-3.5" />
                <span>Tambah Slide</span>
            </button>
        </template>

        <section class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
            <div class="flex items-center justify-between gap-3 border-b border-[var(--admin-border)] px-4 py-3.5 sm:px-5">
                <div class="flex items-baseline gap-2.5">
                    <h2 class="text-sm font-semibold text-ink sm:text-base">Daftar Slide Beranda</h2>
                    <span class="text-xs text-ink-muted tabular-nums">{{ banners.length }} slide</span>
                </div>
            </div>

            <div v-if="banners.length" class="divide-y divide-[var(--admin-border-subtle)]">
                <article
                    v-for="banner in banners"
                    :key="banner.id"
                    class="flex flex-col gap-3 px-4 py-3.5 transition-colors hover:bg-ink/[0.02] sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-5"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-3.5">
                        <div class="h-14 w-24 shrink-0 overflow-hidden rounded border border-[var(--admin-border)] bg-[var(--admin-canvas)]">
                            <img
                                v-if="(banner.image_url || banner.image_path) && !failedImages[banner.id]"
                                :src="banner.image_url || banner.image_path"
                                :alt="banner.title"
                                width="96"
                                height="56"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                                @error="failedImages[banner.id] = true"
                            >
                            <div v-else class="flex h-full w-full items-center justify-center text-ink-muted/75">
                                <Icon name="image" size-class="h-4 w-4" />
                            </div>
                        </div>

                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[13px] font-semibold text-ink">{{ banner.title }}</span>
                                <span
                                    class="inline-flex items-center gap-1.5 text-xs font-medium"
                                    :class="banner.is_active ? 'text-ready' : 'text-ink-muted'"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full"
                                        :class="banner.is_active ? 'bg-ready' : 'bg-ink-muted/60'"
                                    />
                                    <span>{{ banner.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                            </div>
                            <p v-if="banner.subtitle" class="max-w-lg truncate text-xs text-ink-muted">
                                {{ banner.subtitle }}
                            </p>
                            <div class="text-[11px] text-ink-muted/75">
                                Target: {{ targetLabel(banner.target_game) }} &middot; Urutan {{ banner.sort_order }}
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center justify-end gap-1 sm:justify-start">
                        <button
                            type="button"
                            :aria-label="`Edit ${banner.title}`"
                            class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-ink"
                            @click="openEditModal(banner)"
                        >
                            <Icon name="edit" size-class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            :aria-label="`Hapus ${banner.title}`"
                            class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-sold"
                            @click="deletingBanner = banner"
                        >
                            <Icon name="trash" size-class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="px-4 py-10 text-center text-sm text-ink-muted">
                Belum ada slide banner. Halaman beranda akan menampilkan banner bawaan.
            </div>
        </section>

        <!-- Add / Edit Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-banner-title"
        >
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-[var(--admin-border)] pb-3.5">
                    <h2 id="modal-banner-title" class="text-base font-bold text-ink">
                        {{ editingBanner ? 'Edit Slide Banner' : 'Tambah Slide Banner' }}
                    </h2>
                    <button
                        type="button"
                        aria-label="Tutup modal"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded text-ink-muted hover:bg-ink/[0.06] hover:text-ink"
                        @click="modalOpen = false"
                    >
                        <Icon name="close" size-class="h-4 w-4" />
                    </button>
                </div>

                <form class="mt-4 space-y-4" @submit.prevent="submit">
                    <div>
                        <label for="banner-image" class="mb-1.5 block text-xs font-medium text-ink-muted">Gambar Slide</label>
                        <div class="aspect-video w-full overflow-hidden rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)]">
                            <img
                                v-if="previewUrl"
                                :src="previewUrl"
                                alt="Preview slide banner"
                                class="h-full w-full object-cover"
                            >
                            <div v-else class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-ink-muted/75">
                                <Icon name="image" size-class="h-7 w-7" />
                                <span class="text-xs">Belum ada gambar</span>
                            </div>
                        </div>
                        <input
                            id="banner-image"
                            type="file"
                            accept="image/*"
                            class="mt-2.5 block w-full text-xs text-ink-muted file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-[var(--admin-border)] file:bg-[var(--admin-canvas)] file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:border-slate-500"
                            @change="onImageChange"
                        >
                        <p v-if="form.errors.image" class="mt-1 text-xs text-sold">{{ form.errors.image }}</p>
                    </div>

                    <div>
                        <label for="banner-title" class="mb-1 block text-xs font-medium text-ink-muted">Judul Slide</label>
                        <input
                            id="banner-title"
                            v-model="form.title"
                            type="text"
                            placeholder="STOK AKUN FREE FIRE"
                            class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-slate-500 focus:outline-none"
                        >
                        <p v-if="form.errors.title" class="mt-1 text-xs text-sold">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label for="banner-subtitle" class="mb-1 block text-xs font-medium text-ink-muted">Subjudul (Opsional)</label>
                        <textarea
                            id="banner-subtitle"
                            v-model="form.subtitle"
                            rows="2"
                            placeholder="Koleksi akun terkurasi siap pindah tangan."
                            class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-slate-500 focus:outline-none"
                        />
                        <p v-if="form.errors.subtitle" class="mt-1 text-xs text-sold">{{ form.errors.subtitle }}</p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="banner-cta" class="mb-1 block text-xs font-medium text-ink-muted">Teks Tombol</label>
                            <input
                                id="banner-cta"
                                v-model="form.cta_label"
                                type="text"
                                placeholder="Lihat Stok"
                                class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-slate-500 focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="banner-target" class="mb-1 block text-xs font-medium text-ink-muted">Target Game</label>
                            <select
                                id="banner-target"
                                v-model="form.target_game"
                                class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-slate-500 focus:outline-none"
                            >
                                <option value="all">Semua Stok</option>
                                <option v-for="g in games" :key="g.id" :value="g.slug">{{ g.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="banner-order" class="mb-1 block text-xs font-medium text-ink-muted">Urutan</label>
                            <input
                                id="banner-order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-slate-500 focus:outline-none"
                            >
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] p-3">
                        <span class="text-xs font-medium text-ink">Tampilkan di Beranda</span>
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 cursor-pointer accent-accent"
                        >
                    </label>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                        <button
                            type="button"
                            class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-4 py-2 text-sm font-medium text-ink/85 hover:text-ink sm:w-auto"
                            @click="modalOpen = false"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full cursor-pointer rounded-md bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 sm:w-auto"
                        >
                            {{ form.processing ? 'Menyimpan...' : (editingBanner ? 'Simpan Perubahan' : 'Simpan Slide') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="deletingBanner"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-delete-banner-title"
        >
            <div class="w-full max-w-md rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
                <h2 id="modal-delete-banner-title" class="text-base font-bold text-ink">
                    Hapus Slide Banner
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Yakin ingin menghapus slide <span class="font-semibold text-ink">{{ deletingBanner.title }}</span>? Slide tidak akan tampil lagi di halaman beranda.
                </p>

                <div class="mt-5 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-4 py-2 text-sm font-medium text-ink/85 hover:text-ink disabled:opacity-60"
                        @click="deletingBanner = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="cursor-pointer rounded-md bg-sold px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-600 disabled:opacity-60"
                        @click="confirmDelete"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
