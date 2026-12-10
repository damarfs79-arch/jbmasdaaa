<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import SeoHead from '@/Components/SeoHead.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { useWhatsappPicker } from '@/composables/useWhatsappPicker';
import { buildWhatsAppOrderUrl, formatRupiah, getEffectivePrice, isFlashSaleActive, resolveWhatsappAdmins } from '@/utils/format';

const props = defineProps({
    account: {
        type: Object,
        required: true,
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

const adminWhatsapp = computed(() => props.settings?.admin_whatsapp || '');
const whatsappAdmins = computed(() => resolveWhatsappAdmins(props.settings?.whatsapp_admins, adminWhatsapp.value));
const hasMultipleAdmins = computed(() => whatsappAdmins.value.length > 1);
const primaryAdminPhone = computed(() => whatsappAdmins.value[0]?.phone || adminWhatsapp.value);
const paymentMethods = computed(() => props.settings?.payment_methods || 'Transfer bank dan e-wallet sesuai arahan admin resmi.');
const warrantyTerms = computed(() => props.settings?.warranty_terms || 'Garansi keamanan akun sesuai ketentuan toko.');

const gallery = computed(() => {
    if (props.account.images?.length) {
        return props.account.images;
    }
    if (props.account.primary_image) {
        return [{ id: 'primary', url: props.account.primary_image }];
    }
    return [];
});

const activeImageIndex = ref(0);
const activeImage = computed(() => gallery.value[activeImageIndex.value] || null);
const failedImages = ref({});

watch(() => props.account.id, () => {
    activeImageIndex.value = 0;
    failedImages.value = {};
});

const hasActiveFlashSale = computed(() => isFlashSaleActive(props.account));
const displayPrice = computed(() => getEffectivePrice(props.account));

const discountPercent = computed(() => {
    if (
        hasActiveFlashSale.value &&
        props.account.sale_price < props.account.sell_price
    ) {
        return Math.round(((props.account.sell_price - props.account.sale_price) / props.account.sell_price) * 100);
    }
    return 0;
});

const { openAccountOrder } = useWhatsappPicker();
const waHref = computed(() => buildWhatsAppOrderUrl(primaryAdminPhone.value, props.account));

function prevImage() {
    if (gallery.value.length <= 1) return;
    activeImageIndex.value = (activeImageIndex.value - 1 + gallery.value.length) % gallery.value.length;
}

function nextImage() {
    if (gallery.value.length <= 1) return;
    activeImageIndex.value = (activeImageIndex.value + 1) % gallery.value.length;
}
</script>

<template>
    <SeoHead :seo="seo" :fallback-title="`${account.code} (${account.title}) - MAS DAAA JEMBER`" />

    <PublicLayout :admin-whatsapp="adminWhatsapp" :whatsapp-admins="settings?.whatsapp_admins || []">
        <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-8 sm:px-6">
            <!-- Breadcrumb -->
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-ink-muted uppercase" aria-label="Breadcrumb">
                <Link href="/" class="hover:text-ink">HOME</Link>
                <span aria-hidden="true">&rsaquo;</span>
                <Link
                    v-if="account.game"
                    :href="`/game/${account.game.slug}`"
                    class="hover:text-ink"
                >
                    {{ account.game.name }}
                </Link>
                <span aria-hidden="true">&rsaquo;</span>
                <span class="text-ink">{{ account.code }}</span>
            </nav>

            <!-- 2-Column Account Detail -->
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Left: Screenshot Gallery & Detail Stok -->
                <div class="space-y-6 lg:col-span-7">
                    <section class="rounded-xl border border-border-subtle bg-surface p-4 sm:p-5">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-accent-sky">
                                    {{ account.game?.name || 'Game' }}
                                </span>
                                <span
                                    v-if="discountPercent > 0"
                                    class="rounded border border-accent-sky/40 bg-accent-sky/15 px-2 py-0.5 text-[11px] font-bold text-accent-sky"
                                >
                                    -{{ discountPercent }}%
                                </span>
                            </div>
                            <span class="text-ink-muted">Dilihat {{ account.views_count }} kali</span>
                        </div>

                        <div class="relative aspect-[3/4] max-h-[540px] w-full overflow-hidden rounded-lg border border-border-subtle bg-surface-alt">
                            <img
                                v-if="activeImage && !failedImages[activeImage.id]"
                                :src="activeImage.url"
                                :alt="account.code"
                                width="600"
                                height="800"
                                fetchpriority="high"
                                decoding="async"
                                class="h-full w-full object-contain"
                                :class="account.status === 'sold' ? 'grayscale opacity-60' : ''"
                                @error="failedImages[activeImage.id] = true"
                            >
                            <div v-else class="flex h-full w-full flex-col items-center justify-center gap-2 text-ink-muted">
                                <Icon name="image" size-class="h-10 w-10" />
                                <span class="text-sm">Screenshot akun</span>
                            </div>

                            <div
                                v-if="account.status === 'sold'"
                                class="pointer-events-none absolute top-5 -right-10 z-10 w-36 rotate-45 bg-sold/95 py-1 text-center text-xs font-bold text-white"
                            >
                                SOLD OUT
                            </div>

                            <template v-if="gallery.length > 1">
                                <button
                                    type="button"
                                    aria-label="Screenshot sebelumnya"
                                    class="absolute top-1/2 left-3 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-border-subtle bg-canvas/85 text-ink hover:text-accent-sky"
                                    @click="prevImage"
                                >
                                    <Icon name="chevron-left" size-class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    aria-label="Screenshot berikutnya"
                                    class="absolute top-1/2 right-3 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-border-subtle bg-canvas/85 text-ink hover:text-accent-sky"
                                    @click="nextImage"
                                >
                                    <Icon name="chevron-right" size-class="h-4 w-4" />
                                </button>
                            </template>
                        </div>

                        <div v-if="gallery.length > 1" class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                v-for="(img, idx) in gallery"
                                :key="img.id"
                                type="button"
                                :aria-label="`Pilih screenshot ${idx + 1}`"
                                class="h-16 w-12 cursor-pointer overflow-hidden rounded-lg border transition-colors"
                                :class="idx === activeImageIndex ? 'border-accent-sky' : 'border-border-subtle opacity-65 hover:opacity-100'"
                                @click="activeImageIndex = idx"
                            >
                                <img
                                    :src="img.url"
                                    :alt="`Screenshot ${account.title} (${account.code}) ${idx + 1}`"
                                    width="48"
                                    height="64"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                            </button>
                        </div>
                    </section>

                    <section v-if="account.summary" class="rounded-xl border border-border-subtle bg-surface p-5">
                        <h2 class="text-sm font-semibold text-ink sm:text-base">Spesifikasi &amp; Detail Akun</h2>
                        <p class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-ink-muted">
                            {{ account.summary }}
                        </p>
                    </section>
                </div>

                <!-- Right: Account Metadata, Price, Status, Login Via & Purchase CTA -->
                <div class="space-y-4 lg:col-span-5">
                    <section class="rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <Link
                                v-if="account.game"
                                :href="`/game/${account.game.slug}`"
                                class="rounded border border-border-subtle bg-surface-alt px-2.5 py-1 text-xs font-semibold text-accent-sky hover:border-accent-sky/50"
                            >
                                {{ account.game.name }}
                            </Link>
                            <span v-else class="rounded border border-border-subtle bg-surface-alt px-2.5 py-1 text-xs font-semibold text-accent-sky">
                                Game
                            </span>
                            <StatusBadge :status="account.status" />
                        </div>

                        <div class="mt-3">
                            <div class="text-xs font-medium text-ink-muted">{{ account.code }}</div>
                            <h1 class="mt-0.5 text-xl font-bold text-ink sm:text-2xl">
                                {{ account.title }}
                            </h1>
                        </div>

                        <!-- Structured key details -->
                        <dl class="mt-4 divide-y divide-border-subtle overflow-hidden rounded-xl border border-border-subtle bg-surface-alt text-sm">
                            <div class="flex items-center justify-between gap-4 px-4 py-3">
                                <dt class="text-ink-muted">Kode Akun</dt>
                                <dd class="font-semibold text-ink">{{ account.code }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 px-4 py-3">
                                <dt class="text-ink-muted">Login Via</dt>
                                <dd class="font-semibold text-ink">{{ account.login_via || '-' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 px-4 py-3">
                                <dt class="text-ink-muted">Status</dt>
                                <dd><StatusBadge :status="account.status" /></dd>
                            </div>
                        </dl>

                        <!-- Price Box -->
                        <div class="mt-4 rounded-xl border border-border-subtle bg-surface-alt p-4">
                            <div class="text-xs font-medium text-ink-muted">Harga</div>
                            <div class="mt-1 flex flex-wrap items-baseline gap-2.5">
                                <span
                                    class="text-2xl font-bold sm:text-3xl"
                                    :class="account.status === 'sold' ? 'text-ink-muted' : 'text-ink'"
                                >
                                    {{ formatRupiah(displayPrice) }}
                                </span>
                                <span
                                    v-if="hasActiveFlashSale && account.sale_price < account.sell_price"
                                    class="text-sm text-ink-muted line-through"
                                >
                                    {{ formatRupiah(account.sell_price) }}
                                </span>
                            </div>
                            <p class="mt-2 text-xs text-ink-muted">
                                Pembayaran: {{ paymentMethods }}
                            </p>
                        </div>

                        <!-- Buy CTA -->
                        <div class="mt-5">
                            <button
                                v-if="account.status === 'ready' && hasMultipleAdmins"
                                type="button"
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-accent px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                                @click="openAccountOrder(account)"
                            >
                                <Icon name="message" size-class="h-4 w-4" />
                                <span>Pesan via WhatsApp</span>
                            </button>

                            <a
                                v-else-if="account.status === 'ready' && waHref"
                                :href="waHref"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-accent px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                            >
                                <Icon name="message" size-class="h-4 w-4" />
                                <span>Pesan via WhatsApp</span>
                            </a>

                            <button
                                v-else-if="account.status === 'ready'"
                                type="button"
                                disabled
                                class="flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl border border-border-subtle bg-surface-alt px-5 py-3 text-sm font-medium text-ink-muted"
                            >
                                <Icon name="message" size-class="h-4 w-4" />
                                <span>{{ adminWhatsapp ? `Hubungi Admin (${adminWhatsapp})` : 'Hubungi Admin' }}</span>
                            </button>

                            <div
                                v-else
                                class="flex w-full items-center justify-center rounded-xl border border-border-subtle bg-surface-alt px-5 py-3 text-sm font-semibold text-ink-muted"
                            >
                                {{ account.status === 'booked' ? 'Dalam Proses' : 'Sold Out' }}
                            </div>
                        </div>
                    </section>

                    <!-- Warranty Card -->
                    <section class="rounded-xl border border-ready/30 bg-ready/10 p-4">
                        <div class="flex items-start gap-3">
                            <Icon name="shield" size-class="mt-0.5 h-5 w-5 shrink-0 text-ready" />
                            <div>
                                <h2 class="text-xs font-bold text-ready uppercase">Garansi Toko</h2>
                                <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                    {{ warrantyTerms }}
                                </p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-6 text-xs text-ink-muted" aria-label="Navigasi stok terkait">
                <div class="flex flex-wrap items-center gap-3">
                    <Link
                        v-if="account.game"
                        :href="`/game/${account.game.slug}`"
                        class="font-medium text-accent-sky hover:underline"
                    >
                        Lihat stok {{ account.game.name }} lainnya
                    </Link>
                    <Link href="/stok" class="hover:text-ink">Semua Stok Terbaru</Link>
                </div>
                <div class="flex items-center gap-4">
                    <Link href="/#informasi" class="hover:text-ink">Cara Membeli</Link>
                    <Link href="/#faq" class="hover:text-ink">FAQ</Link>
                </div>
            </nav>
        </div>
    </PublicLayout>
</template>
