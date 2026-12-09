<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';

const props = defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
    subtitle: {
        type: String,
        default: 'Ringkasan stok, modal, dan keuntungan.',
    },
    activeMenu: {
        type: String,
        default: 'dashboard',
    },
    adminName: {
        type: String,
        default: 'Admin',
    },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const isSuperAdmin = computed(() => authUser.value?.role === 'super_admin');
const displayAdminName = computed(() => authUser.value?.name || props.adminName);
const roleLabel = computed(() => (isSuperAdmin.value ? 'Super Admin' : 'Admin JB'));

const mobileMenuOpen = ref(false);
const logoutModalOpen = ref(false);
const isLoggingOut = ref(false);

const baseMenuGroups = [
    {
        label: 'Utama',
        items: [
            { key: 'dashboard', label: 'Dashboard', href: '/admin', icon: 'dashboard' },
            { key: 'all-stock', label: 'Semua Stok', href: '/admin?status=all', icon: 'list' },
            { key: 'games', label: 'Kategori Game', href: '/admin/games', icon: 'gamepad' },
            { key: 'banners', label: 'Banner Slide', href: '/admin/banners', icon: 'image' },
        ],
    },
    {
        label: 'Stok per Game',
        items: [
            { key: 'free-fire', label: 'Stok Free Fire', href: '/admin?game=free-fire', icon: 'flame' },
            { key: 'mobile-legends', label: 'Stok Mobile Legends', href: '/admin?game=mobile-legends', icon: 'swords' },
        ],
    },
    {
        label: 'Laporan & Sistem',
        items: [
            { key: 'transactions', label: 'Transaksi', href: '/admin/transactions', icon: 'receipt' },
            { key: 'profit-report', label: 'Laporan Laba', href: '/admin/profit-report', icon: 'chart', superAdminOnly: true },
            { key: 'users', label: 'Kelola Admin', href: '/admin/users', icon: 'users', superAdminOnly: true },
            { key: 'settings', label: 'Pengaturan', href: '/admin/settings', icon: 'settings', superAdminOnly: true },
        ],
    },
];

const menuGroups = computed(() =>
    baseMenuGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => !item.superAdminOnly || isSuperAdmin.value),
        }))
        .filter((group) => group.items.length > 0),
);

function confirmLogout() {
    if (isLoggingOut.value) return;

    isLoggingOut.value = true;
    router.post('/admin/logout', {}, {
        onFinish: () => {
            isLoggingOut.value = false;
            logoutModalOpen.value = false;
        },
    });
}
</script>

<template>
    <div class="min-h-screen w-full overflow-x-clip bg-[var(--admin-canvas)] text-ink tabular-nums">
        <div class="flex min-h-screen w-full flex-col lg:flex-row">
            <aside
                class="w-full shrink-0 border-b border-[var(--admin-border)] bg-[var(--admin-sidebar)] lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-60 lg:flex-col lg:border-r lg:border-b-0"
                @keydown.esc="mobileMenuOpen = false"
            >
                <div class="flex items-center justify-between gap-3 border-b border-[var(--admin-border)] px-4 py-3.5">
                    <Link href="/admin" class="flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-accent-sky">
                        <img
                            src="/images/logo-mark.png"
                            alt="Logo MAS DAAA"
                            class="h-7 w-auto shrink-0 object-contain light:invert light:hue-rotate-180"
                        >
                        <div class="leading-tight">
                            <div class="text-sm font-bold text-ink">MAS DAAA JEMBER</div>
                            <div class="text-[11px] text-ink-muted">Admin Console</div>
                        </div>
                    </Link>

                    <button
                        type="button"
                        :aria-expanded="mobileMenuOpen"
                        aria-label="Buka menu admin"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border border-[var(--admin-border)] bg-[var(--admin-card)] text-ink-muted transition-colors hover:text-ink lg:hidden focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <Icon :name="mobileMenuOpen ? 'close' : 'list'" size-class="h-4 w-4" />
                    </button>
                </div>

                <div :class="mobileMenuOpen ? 'block' : 'hidden lg:flex lg:min-h-0 lg:flex-1 lg:flex-col lg:justify-between'">
                    <nav class="space-y-4 overflow-y-auto px-2.5 py-3" aria-label="Menu admin">
                        <div v-for="group in menuGroups" :key="group.label">
                            <div class="px-2.5 pb-1 text-[11px] font-medium text-ink-muted/75">
                                {{ group.label }}
                            </div>
                            <div class="grid grid-cols-1 gap-0.5 min-[400px]:grid-cols-2 sm:grid-cols-3 lg:grid-cols-1">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.key"
                                    :href="item.href"
                                    class="relative flex items-center gap-2.5 rounded-md px-2.5 py-2 text-[13px] font-medium transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                                    :class="activeMenu === item.key
                                        ? 'bg-ink/[0.08] text-ink before:absolute before:inset-y-1.5 before:left-0 before:w-0.5 before:rounded-full before:bg-accent-sky'
                                        : 'text-ink-muted hover:bg-ink/[0.04] hover:text-ink'"
                                    @click="mobileMenuOpen = false"
                                >
                                    <Icon
                                        :name="item.icon"
                                        size-class="h-4 w-4 shrink-0"
                                        :class="activeMenu === item.key ? 'text-accent-sky' : 'text-ink-muted/75'"
                                    />
                                    <span class="truncate">{{ item.label }}</span>
                                </Link>
                            </div>
                        </div>
                    </nav>

                    <div class="border-t border-[var(--admin-border)] p-2.5">
                        <a
                            href="/"
                            class="flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-[13px] font-medium text-ink-muted transition-colors hover:bg-ink/[0.04] hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                        >
                            <Icon name="external-link" size-class="h-4 w-4 shrink-0 text-ink-muted/75" />
                            <span>Lihat Website</span>
                        </a>
                    </div>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="flex flex-col gap-3 border-b border-[var(--admin-border)] bg-[var(--admin-sidebar)] px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <div class="min-w-0">
                        <h1 class="text-base font-bold tracking-tight text-ink sm:text-lg">{{ title }}</h1>
                        <p class="mt-0.5 text-xs text-ink-muted">{{ subtitle }}</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 sm:justify-end sm:gap-3">
                        <slot name="header-actions" />

                        <div class="flex items-center gap-2.5 sm:gap-3">
                            <ThemeSwitcher variant="admin" />

                            <div class="flex items-center gap-2 text-xs text-ink-muted">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-ink/[0.1] text-[11px] font-semibold text-ink">
                                    {{ displayAdminName.slice(0, 1).toUpperCase() }}
                                </span>
                                <span class="hidden font-medium text-ink sm:inline">{{ displayAdminName }}</span>
                                <span class="hidden rounded border border-[var(--admin-border)] bg-[var(--admin-card)] px-1.5 py-0.5 text-[10px] font-medium text-ink-muted md:inline">
                                    {{ roleLabel }}
                                </span>
                            </div>

                            <span class="h-4 w-px bg-[var(--admin-border)]" aria-hidden="true" />

                            <button
                                type="button"
                                aria-label="Keluar"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:bg-ink/[0.06] hover:text-sold focus-visible:outline-2 focus-visible:outline-accent-sky"
                                @click="logoutModalOpen = true"
                            >
                                <Icon name="logout" size-class="h-3.5 w-3.5" />
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </div>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    <slot />
                </main>
            </div>
        </div>

        <div
            v-if="logoutModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-logout-title"
            @keydown.esc="!isLoggingOut && (logoutModalOpen = false)"
            @click.self="!isLoggingOut && (logoutModalOpen = false)"
        >
            <div class="w-full max-w-md rounded-xl border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
                <h2 id="modal-logout-title" class="text-base font-bold text-ink">
                    Konfirmasi Keluar
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Yakin ingin keluar dari Admin Console? Anda perlu login ulang untuk mengakses dashboard.
                </p>

                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                    <button
                        type="button"
                        :disabled="isLoggingOut"
                        class="w-full cursor-pointer rounded-lg border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-4 py-2 text-sm font-medium text-ink-muted transition-colors hover:text-ink disabled:opacity-60 sm:w-auto focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="logoutModalOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isLoggingOut"
                        class="w-full cursor-pointer rounded-lg bg-sold px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-600 disabled:opacity-60 sm:w-auto focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="confirmLogout"
                    >
                        {{ isLoggingOut ? 'Keluar...' : 'Ya, Keluar' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
