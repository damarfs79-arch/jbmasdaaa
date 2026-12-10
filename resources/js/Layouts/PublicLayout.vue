<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import GamingBackdrop from '@/Components/GamingBackdrop.vue';
import Icon from '@/Components/Icon.vue';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import WhatsAppAdminModal from '@/Components/Public/WhatsAppAdminModal.vue';
import { useWhatsappPicker } from '@/composables/useWhatsappPicker';
import { buildWhatsAppGeneralUrl, resolveWhatsappAdmins } from '@/utils/format';

const props = defineProps({
    adminWhatsapp: {
        type: String,
        default: '',
    },
    whatsappAdmins: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const mobileMenuOpen = ref(false);
const activeKey = ref('home');
const { isOpen: waModalOpen, targetAccount: waModalAccount, openGeneralContact, closePicker } = useWhatsappPicker();

const resolvedAdmins = computed(() => resolveWhatsappAdmins(props.whatsappAdmins, props.adminWhatsapp));
const hasMultipleAdmins = computed(() => resolvedAdmins.value.length > 1);
const primaryAdminPhone = computed(() => resolvedAdmins.value[0]?.phone || props.adminWhatsapp || '');

const isHome = computed(() => page.url === '/' || page.url.startsWith('/#'));

const navItems = [
    { key: 'home', label: 'Beranda', href: '/', icon: 'home' },
    { key: 'stok', label: 'Katalog Stok', href: '/#stok', icon: 'layers' },
    { key: 'flash', label: 'Flash Sale', href: '/#flash-sale', icon: 'bolt' },
    { key: 'cara', label: 'Cara Beli', href: '/#informasi', icon: 'info' },
    { key: 'faq', label: 'FAQ', href: '/#faq', icon: 'shield' },
];

watch(
    () => page.url,
    (url) => {
        mobileMenuOpen.value = false;
        if (url.includes('#stok') || url.startsWith('/stok')) {
            activeKey.value = 'stok';
        } else if (url.includes('#flash-sale')) {
            activeKey.value = 'flash';
        } else if (url.includes('#informasi')) {
            activeKey.value = 'cara';
        } else if (url.includes('#faq')) {
            activeKey.value = 'faq';
        } else if (url === '/') {
            activeKey.value = 'home';
        } else {
            activeKey.value = '';
        }
    },
    { immediate: true },
);

function selectMobileItem(key) {
    activeKey.value = key;
    mobileMenuOpen.value = false;
}

function adminContactHref() {
    return buildWhatsAppGeneralUrl(primaryAdminPhone.value) || '/#stok';
}
</script>

<template>
    <div class="relative min-h-screen w-full overflow-x-clip text-ink tabular-nums">
        <GamingBackdrop />
        <div class="relative z-10 flex min-h-screen flex-col">
            <header
                class="sticky top-0 z-30 border-b border-border-subtle bg-surface-alt/95 light:bg-surface/95 md:backdrop-blur-sm"
                @keydown.esc="mobileMenuOpen = false"
            >
                <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                    <Link
                        href="/"
                        class="flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                        @click="selectMobileItem('home')"
                    >
                        <img
                            src="/images/logo-mark.png"
                            alt="Logo MAS DAAA"
                            width="36"
                            height="36"
                            decoding="async"
                            class="h-8 w-auto shrink-0 object-contain light:invert light:hue-rotate-180 sm:h-9"
                        >
                        <div>
                            <div class="text-xs font-bold tracking-tight text-ink sm:text-sm">MASDAAAJEMBER</div>
                            <div class="text-[10px] font-medium text-ink-muted sm:text-xs">JUAL BELI AKUN GAME</div>
                        </div>
                    </Link>

                    <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                        <Link
                            v-for="item in navItems"
                            :key="item.key"
                            :href="item.href"
                            class="relative inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                            :class="(item.key === 'home' && isHome && activeKey === 'home') || activeKey === item.key
                                ? 'text-ink after:absolute after:right-3 after:bottom-0 after:left-3 after:h-0.5 after:rounded-full after:bg-accent-sky'
                                : 'text-ink-muted hover:text-ink'"
                            @click="activeKey = item.key"
                        >
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>

                    <div class="flex items-center gap-2">
                        <ThemeSwitcher />

                        <button
                            v-if="hasMultipleAdmins"
                            type="button"
                            class="hidden shrink-0 cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] md:inline-flex focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                            @click="openGeneralContact"
                        >
                            <Icon name="message" size-class="h-4 w-4" />
                            <span>Hubungi Admin</span>
                        </button>
                        <a
                            v-else
                            :href="adminContactHref()"
                            :target="adminContactHref().startsWith('http') ? '_blank' : undefined"
                            rel="noopener noreferrer"
                            class="hidden shrink-0 items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] md:inline-flex focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                        >
                            <Icon name="message" size-class="h-4 w-4" />
                            <span>Hubungi Admin</span>
                        </a>

                        <button
                            type="button"
                            :aria-expanded="mobileMenuOpen"
                            aria-controls="mobile-nav-panel"
                            :aria-label="mobileMenuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                            class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-surface text-ink transition-colors hover:border-accent-sky/50 hover:text-accent-sky md:hidden focus-visible:outline-2 focus-visible:outline-accent-sky"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                        >
                            <Icon :name="mobileMenuOpen ? 'close' : 'menu'" size-class="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <Transition
                    enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-2"
                >
                    <nav
                        v-if="mobileMenuOpen"
                        id="mobile-nav-panel"
                        class="border-t border-border-subtle bg-surface-alt px-4 py-3 md:hidden"
                        aria-label="Navigasi mobile"
                    >
                        <div class="space-y-1">
                            <Link
                                v-for="item in navItems"
                                :key="item.key"
                                :href="item.href"
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-accent-sky"
                                :class="activeKey === item.key
                                    ? 'border border-accent-sky/30 bg-accent/15 text-accent-sky'
                                    : 'text-ink-muted hover:bg-surface hover:text-ink'"
                                @click="selectMobileItem(item.key)"
                            >
                                <Icon :name="item.icon" size-class="h-4 w-4 shrink-0" />
                                <span>{{ item.label }}</span>
                            </Link>
                        </div>

                        <div class="mt-3 border-t border-border-subtle pt-3">
                            <button
                                v-if="hasMultipleAdmins"
                                type="button"
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                                @click="mobileMenuOpen = false; openGeneralContact()"
                            >
                                <Icon name="message" size-class="h-4 w-4" />
                                <span>Hubungi Admin</span>
                            </button>
                            <a
                                v-else
                                :href="adminContactHref()"
                                :target="adminContactHref().startsWith('http') ? '_blank' : undefined"
                                rel="noopener noreferrer"
                                class="flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                                @click="mobileMenuOpen = false"
                            >
                                <Icon name="message" size-class="h-4 w-4" />
                                <span>Hubungi Admin</span>
                            </a>
                        </div>
                    </nav>
                </Transition>
            </header>

            <main id="top" class="flex-1">
                <slot />
            </main>

            <footer class="mt-12 border-t border-border-subtle bg-surface-alt sm:mt-16">
                <div class="mx-auto grid w-full max-w-6xl gap-8 px-4 py-10 text-sm text-ink-muted sm:grid-cols-3 sm:px-6">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <img
                                src="/images/logo-mark.png"
                                alt="Logo MAS DAAA"
                                width="28"
                                height="28"
                                loading="lazy"
                                decoding="async"
                                class="h-7 w-auto shrink-0 object-contain light:invert light:hue-rotate-180"
                            >
                            <span class="text-sm font-bold text-ink">MASDAAAJEMBER</span>
                        </div>
                        <p class="mt-3 max-w-xs text-xs leading-relaxed text-ink-muted">
                            Toko akun Free Fire dan Mobile Legends. Pilih akun, tinjau screenshot, lalu transaksi lewat admin.
                        </p>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-ink">NAVIGASI</div>
                        <ul class="mt-3 space-y-2 text-xs">
                            <li>
                                <Link href="/" class="hover:text-ink">Home</Link>
                            </li>
                            <li>
                                <Link href="/game/free-fire" class="hover:text-ink">Stok Free Fire</Link>
                            </li>
                            <li>
                                <Link href="/game/mobile-legends" class="hover:text-ink">Stok Mobile Legends</Link>
                            </li>
                            <li>
                                <Link href="/#informasi" class="hover:text-ink">Cara Membeli</Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-ink">KONTAK &amp; SOSIAL MEDIA</div>
                        <div class="mt-3 flex flex-col items-start gap-2.5 text-xs">
                            <button
                                v-if="hasMultipleAdmins"
                                type="button"
                                class="inline-flex cursor-pointer items-center gap-2 hover:text-ink"
                                @click="openGeneralContact"
                            >
                                <Icon name="message" size-class="h-4 w-4 shrink-0 text-accent-sky" />
                                <span>WhatsApp Admin Resmi ({{ resolvedAdmins.length }} Admin)</span>
                            </button>
                            <a
                                v-else
                                :href="adminContactHref()"
                                :target="adminContactHref().startsWith('http') ? '_blank' : undefined"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 hover:text-ink"
                            >
                                <Icon name="message" size-class="h-4 w-4 shrink-0 text-accent-sky" />
                                <span>{{ primaryAdminPhone ? `WhatsApp ${primaryAdminPhone}` : 'WhatsApp Admin Resmi' }}</span>
                            </a>
                            <a
                                href="https://www.instagram.com/masdaaa_jember/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 hover:text-ink"
                            >
                                <Icon name="instagram" size-class="h-4 w-4 shrink-0 text-accent-sky" />
                                <span>Instagram: @masdaaa_jember</span>
                            </a>
                            <a
                                href="https://www.tiktok.com/@jbmasdaaa_jember"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 hover:text-ink"
                            >
                                <Icon name="tiktok" size-class="h-4 w-4 shrink-0 text-accent-sky" />
                                <span>TikTok: @jbmasdaaa_jember</span>
                            </a>
                            <a
                                href="https://maps.app.goo.gl/MsHiUUKawgpSD3HC6"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 hover:text-ink"
                            >
                                <Icon name="map-pin" size-class="h-4 w-4 shrink-0 text-accent-sky" />
                                <span>Lokasi: JB MAS DAAA JEMBER (Maps)</span>
                            </a>
                            <p class="pt-0.5 text-ink-muted">Admin siap membantu 24 jam</p>
                        </div>
                    </div>
                </div>
            </footer>
        </div>

        <WhatsAppAdminModal
            :show="waModalOpen"
            :admins="resolvedAdmins"
            :account="waModalAccount"
            @close="closePicker"
        />
    </div>
</template>
