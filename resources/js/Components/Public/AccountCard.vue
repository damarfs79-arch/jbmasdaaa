<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { useWhatsappPicker } from '@/composables/useWhatsappPicker';
import { buildWhatsAppOrderUrl, formatRupiah, getEffectivePrice, isFlashSaleActive, resolveWhatsappAdmins } from '@/utils/format';

const props = defineProps({
    account: {
        type: Object,
        required: true,
    },
    adminWhatsapp: {
        type: String,
        default: '',
    },
});

const page = usePage();
const { openAccountOrder } = useWhatsappPicker();
const resolvedAdmins = computed(() =>
    resolveWhatsappAdmins(page.props.settings?.whatsapp_admins, props.adminWhatsapp || page.props.settings?.admin_whatsapp),
);
const hasMultipleAdmins = computed(() => resolvedAdmins.value.length > 1);
const primaryPhone = computed(() => resolvedAdmins.value[0]?.phone || props.adminWhatsapp);

const imageLoadError = ref(false);
watch(() => props.account.primary_image, () => {
    imageLoadError.value = false;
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

const statusLabel = computed(() => {
    if (props.account.status === 'ready') return 'Ready';
    if (props.account.status === 'booked') return 'Proses';
    return 'Sold Out';
});

const statusClass = computed(() => {
    if (props.account.status === 'ready') return 'bg-ready/15 text-ready border-ready/30';
    if (props.account.status === 'booked') return 'bg-booked/15 text-booked border-booked/30';
    return 'bg-sold/15 text-sold border-sold/30';
});

const waHref = computed(() => buildWhatsAppOrderUrl(primaryPhone.value, props.account));
</script>

<template>
    <article
        class="flex flex-col overflow-hidden rounded-xl border border-border-subtle bg-surface p-3 transition-colors hover:border-accent-sky/45 sm:p-4"
        :class="account.status === 'sold' ? 'opacity-70' : ''"
    >
        <!-- Top row: game & status (inline outside image) -->
        <div class="mb-2.5 flex items-center justify-between gap-1.5 text-[11px] sm:text-xs">
            <span class="truncate font-semibold text-accent-sky">
                {{ account.game?.name || 'Game' }}
            </span>

            <div class="flex shrink-0 items-center gap-1">
                <span
                    v-if="discountPercent > 0"
                    class="inline-flex items-center rounded border border-accent-sky/40 bg-accent-sky/15 px-1.5 py-0.5 text-[10px] font-bold text-accent-sky"
                >
                    -{{ discountPercent }}%
                </span>
                <span
                    class="inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                    :class="statusClass"
                >
                    {{ statusLabel }}
                </span>
            </div>
        </div>

        <!-- Screenshot frame & Kode Akun link to detail page -->
        <Link
            :href="`/akun/${account.slug}`"
            class="group block focus-visible:outline-2 focus-visible:outline-accent-sky"
        >
            <div class="relative aspect-[3/4] w-full overflow-hidden rounded-lg border border-border-subtle bg-surface-alt">
                <img
                    v-if="account.primary_image && !imageLoadError"
                    :src="account.primary_image"
                    :alt="`${account.title} (${account.code}) - Akun ${account.game?.name || 'Game'} MAS DAAA JEMBER`"
                    width="360"
                    height="480"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-contain transition-transform duration-200 group-hover:scale-[1.02]"
                    :class="account.status === 'sold' ? 'grayscale opacity-55' : ''"
                    @error="imageLoadError = true"
                >
                <div v-else class="flex h-full w-full flex-col items-center justify-center gap-1 text-ink-muted">
                    <Icon name="image" size-class="h-5 w-5 sm:h-6 sm:w-6" />
                    <span class="text-[10px] sm:text-xs">Screenshot akun</span>
                </div>

                <div
                    v-if="account.status === 'sold'"
                    class="pointer-events-none absolute top-3 -right-8 z-10 w-28 rotate-45 bg-sold/95 py-0.5 text-center text-[10px] font-bold text-white"
                >
                    SOLD OUT
                </div>
            </div>

            <div class="mt-3 flex-1">
                <div class="text-[11px] font-medium text-ink-muted sm:text-xs">Kode Akun</div>
                <h3 class="mt-0.5 line-clamp-1 text-sm font-semibold text-ink transition-colors group-hover:text-accent-sky sm:text-[15px]">
                    {{ account.code }}
                </h3>
            </div>
        </Link>

        <!-- Price & Compact Action Row -->
        <div class="mt-3.5 flex items-end justify-between gap-2 border-t border-border-subtle pt-3">
            <div class="min-w-0">
                <div
                    v-if="hasActiveFlashSale && account.sale_price < account.sell_price"
                    class="text-[11px] text-ink-muted line-through"
                >
                    {{ formatRupiah(account.sell_price) }}
                </div>
                <div
                    class="truncate text-sm font-bold sm:text-base"
                    :class="account.status === 'sold' ? 'text-ink-muted' : 'text-ink'"
                >
                    {{ formatRupiah(displayPrice) }}
                </div>
            </div>

            <button
                v-if="account.status === 'ready' && hasMultipleAdmins"
                type="button"
                :aria-label="`Pesan ${account.title}`"
                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                @click="openAccountOrder(account)"
            >
                <Icon name="message" size-class="h-3.5 w-3.5" />
                <span>Pesan</span>
            </button>

            <a
                v-else-if="account.status === 'ready' && waHref"
                :href="waHref"
                target="_blank"
                rel="noopener noreferrer"
                :aria-label="`Pesan ${account.title}`"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
            >
                <Icon name="message" size-class="h-3.5 w-3.5" />
                <span>Pesan</span>
            </a>

            <button
                v-else-if="account.status === 'ready'"
                type="button"
                disabled
                :title="adminWhatsapp ? `Hubungi ${adminWhatsapp}` : 'Hubungi Admin'"
                class="inline-flex shrink-0 cursor-not-allowed items-center gap-1.5 rounded-lg border border-border-subtle bg-surface-alt px-3 py-1.5 text-xs font-medium text-ink-muted"
            >
                <Icon name="message" size-class="h-3.5 w-3.5" />
                <span>Pesan</span>
            </button>

            <span
                v-else
                class="shrink-0 rounded-lg border border-border-subtle bg-surface-alt px-2.5 py-1.5 text-[10px] font-semibold text-ink-muted sm:text-xs"
            >
                {{ account.status === 'booked' ? 'Proses' : 'Sold Out' }}
            </span>
        </div>
    </article>
</template>
