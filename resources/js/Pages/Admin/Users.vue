<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);
const deleteError = computed(() => page.props.errors?.delete || '');

const modalOpen = ref(false);
const editingUser = ref(null);
const deletingUser = ref(null);
const isDeleting = ref(false);
const showPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    role: 'admin',
    password: '',
});

function roleLabel(role) {
    return role === 'super_admin' ? 'Super Admin' : 'Admin JB';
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

function openCreateModal() {
    editingUser.value = null;
    showPassword.value = false;
    form.reset();
    form.clearErrors();
    form.role = 'admin';
    modalOpen.value = true;
}

function openEditModal(user) {
    editingUser.value = user;
    showPassword.value = false;
    form.clearErrors();
    form.name = user.name || '';
    form.email = user.email || '';
    form.role = user.role || 'admin';
    form.password = '';
    modalOpen.value = true;
}

function submit() {
    if (editingUser.value) {
        form.put(`/admin/users/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
        return;
    }

    form.post('/admin/users', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
}

function confirmDelete() {
    if (!deletingUser.value || isDeleting.value) return;

    isDeleting.value = true;
    router.delete(`/admin/users/${deletingUser.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingUser.value = null;
        },
    });
}
</script>

<template>
    <Head title="Kelola Admin - Admin MASDAAAJEMBER" />

    <AdminLayout
        title="Kelola Admin"
        subtitle="Atur akun Super Admin dan Admin JB pengelola stok."
        active-menu="users"
    >
        <template #header-actions>
            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-accent px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                @click="openCreateModal"
            >
                <Icon name="plus" size-class="h-3.5 w-3.5" />
                <span>Tambah Admin</span>
            </button>
        </template>

        <div class="space-y-4">
            <div
                v-if="deleteError"
                class="rounded-lg border border-sold/40 bg-sold/10 px-4 py-3 text-sm text-sold"
                role="alert"
            >
                {{ deleteError }}
            </div>

            <section class="overflow-hidden rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)]">
                <div class="flex items-center justify-between gap-3 border-b border-[var(--admin-border)] px-4 py-3.5 sm:px-5">
                    <div class="flex items-baseline gap-2.5">
                        <h2 class="text-sm font-semibold text-ink sm:text-base">Daftar Akun Admin</h2>
                        <span class="text-xs text-ink-muted tabular-nums">{{ users.length }} akun</span>
                    </div>
                </div>

                <template v-if="users.length">
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-[var(--admin-border-subtle)] text-ink-muted">
                                    <th class="py-2.5 pr-3 pl-5 font-medium">Nama</th>
                                    <th class="px-3 py-2.5 font-medium">Email</th>
                                    <th class="px-3 py-2.5 font-medium">Role</th>
                                    <th class="px-3 py-2.5 font-medium">Dibuat</th>
                                    <th class="py-2.5 pr-5 pl-3 text-right font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--admin-border-subtle)]">
                                <tr
                                    v-for="user in users"
                                    :key="user.id"
                                    class="transition-colors hover:bg-ink/[0.025]"
                                >
                                    <td class="py-3 pr-3 pl-5 font-semibold text-ink">
                                        <span>{{ user.name }}</span>
                                        <span
                                            v-if="user.id === currentUserId"
                                            class="ml-2 rounded border border-[var(--admin-border)] px-1.5 py-0.5 text-[10px] font-medium text-ink-muted"
                                        >
                                            Anda
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-ink-muted">{{ user.email }}</td>
                                    <td class="px-3 py-3">
                                        <span
                                            class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold"
                                            :class="user.role === 'super_admin'
                                                ? 'border-accent-sky/40 bg-accent-sky/15 text-accent-sky'
                                                : 'border-[var(--admin-border)] bg-[var(--admin-canvas)] text-ink-muted'"
                                        >
                                            {{ roleLabel(user.role) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-ink-muted">{{ formatDate(user.created_at) }}</td>
                                    <td class="py-3 pr-5 pl-3 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                :aria-label="`Edit ${user.name}`"
                                                class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-accent-sky"
                                                @click="openEditModal(user)"
                                            >
                                                <Icon name="edit" size-class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="user.id !== currentUserId"
                                                type="button"
                                                :aria-label="`Hapus ${user.name}`"
                                                class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-sold"
                                                @click="deletingUser = user"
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
                            v-for="user in users"
                            :key="`m-${user.id}`"
                            class="flex items-start justify-between gap-3 px-4 py-3.5 text-xs"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-ink">{{ user.name }}</span>
                                    <span
                                        class="inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                                        :class="user.role === 'super_admin'
                                            ? 'border-accent-sky/40 bg-accent-sky/15 text-accent-sky'
                                            : 'border-[var(--admin-border)] bg-[var(--admin-canvas)] text-ink-muted'"
                                    >
                                        {{ roleLabel(user.role) }}
                                    </span>
                                    <span
                                        v-if="user.id === currentUserId"
                                        class="rounded border border-[var(--admin-border)] px-1.5 py-0.5 text-[10px] font-medium text-ink-muted"
                                    >
                                        Anda
                                    </span>
                                </div>
                                <div class="truncate text-ink-muted">{{ user.email }}</div>
                                <div class="text-[11px] text-ink-muted/75">Dibuat {{ formatDate(user.created_at) }}</div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1">
                                <button
                                    type="button"
                                    :aria-label="`Edit ${user.name}`"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-accent-sky"
                                    @click="openEditModal(user)"
                                >
                                    <Icon name="edit" size-class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    v-if="user.id !== currentUserId"
                                    type="button"
                                    :aria-label="`Hapus ${user.name}`"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-sold"
                                    @click="deletingUser = user"
                                >
                                    <Icon name="trash" size-class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </section>
        </div>

        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-user-title"
        >
            <div class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-[var(--admin-border)] pb-3.5">
                    <h2 id="modal-user-title" class="text-base font-bold text-ink">
                        {{ editingUser ? 'Edit Akun Admin' : 'Tambah Akun Admin' }}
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
                        <label for="user-name" class="mb-1 block text-xs font-medium text-ink-muted">Nama</label>
                        <input
                            id="user-name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Nama admin"
                            class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        >
                        <p v-if="form.errors.name" class="mt-1 text-xs text-sold">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label for="user-email" class="mb-1 block text-xs font-medium text-ink-muted">Email</label>
                        <input
                            id="user-email"
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="adminjb@masdaaamarket.com"
                            class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        >
                        <p v-if="form.errors.email" class="mt-1 text-xs text-sold">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="user-role" class="mb-1 block text-xs font-medium text-ink-muted">Role</label>
                        <select
                            id="user-role"
                            v-model="form.role"
                            class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        >
                            <option value="admin">Admin JB (Kelola stok, tanpa modal/laba)</option>
                            <option value="super_admin">Super Admin (Akses penuh)</option>
                        </select>
                        <p v-if="form.errors.role" class="mt-1 text-xs text-sold">{{ form.errors.role }}</p>
                    </div>

                    <div>
                        <label for="user-password" class="mb-1 block text-xs font-medium text-ink-muted">
                            {{ editingUser ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi' }}
                        </label>
                        <div class="relative">
                            <input
                                id="user-password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                :required="!editingUser"
                                autocomplete="new-password"
                                :placeholder="editingUser ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"
                                class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] py-2 pr-10 pl-3 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                            <button
                                type="button"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                :aria-pressed="showPassword"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-ink-muted transition-colors hover:text-ink"
                                @click="showPassword = !showPassword"
                            >
                                <Icon :name="showPassword ? 'eye-off' : 'eye'" size-class="h-4 w-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-xs text-sold">{{ form.errors.password }}</p>
                    </div>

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
                            {{ form.processing ? 'Menyimpan...' : (editingUser ? 'Simpan Perubahan' : 'Simpan Admin') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="deletingUser"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-delete-user-title"
        >
            <div class="w-full max-w-md rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
                <h2 id="modal-delete-user-title" class="text-base font-bold text-ink">
                    Hapus Akun Admin
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Yakin ingin menghapus akun <span class="font-semibold text-ink">{{ deletingUser.name }}</span> ({{ deletingUser.email }})?
                </p>

                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="w-full cursor-pointer rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-4 py-2 text-sm font-medium text-ink/85 hover:text-ink disabled:opacity-60 sm:w-auto"
                        @click="deletingUser = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="w-full cursor-pointer rounded-md bg-sold px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-600 disabled:opacity-60 sm:w-auto"
                        @click="confirmDelete"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
