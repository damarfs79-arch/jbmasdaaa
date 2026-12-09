<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { formatRupiah, formatThousands } from '@/utils/format';

const page = usePage();
const isSuperAdmin = computed(() => page.props.auth?.user?.role === 'super_admin');

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    games: {
        type: Array,
        default: () => [],
    },
    editingAccount: {
        type: Object,
        default: null,
    },
    defaultGameId: {
        type: [Number, String],
        default: '',
    },
});

const emit = defineEmits(['close']);

const previewUrl = ref(null);
const buyDisplay = ref('');
const sellDisplay = ref('');
const saleDisplay = ref('');
const extraPreviews = ref([]);
const existingGallery = ref([]);
let activePrimaryBlobUrl = null;

function revokePrimaryBlob() {
    if (activePrimaryBlobUrl) {
        URL.revokeObjectURL(activePrimaryBlobUrl);
        activePrimaryBlobUrl = null;
    }
}

function revokeAllExtraBlobs() {
    for (const item of extraPreviews.value) {
        if (item.url?.startsWith('blob:')) {
            URL.revokeObjectURL(item.url);
        }
    }
    extraPreviews.value = [];
}

onUnmounted(() => {
    revokePrimaryBlob();
    revokeAllExtraBlobs();
});

const form = useForm({
    code: '',
    title: '',
    game_id: '',
    buy_price: 0,
    sell_price: 0,
    is_flash_sale: false,
    sale_price: '',
    flash_sale_ends_at: '',
    status: 'ready',
    login_via: '',
    summary: '',
    private_notes: '',
    image: null,
    images: [],
    remove_image_ids: [],
});

function toLocalInputValue(isoString) {
    if (!isoString) return '';
    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) return '';
    const offsetMs = date.getTimezoneOffset() * 60000;
    return new Date(date.getTime() - offsetMs).toISOString().slice(0, 16);
}

function toIsoUtc(localValue) {
    if (!localValue) return null;
    const date = new Date(localValue);
    return Number.isNaN(date.getTime()) ? null : date.toISOString();
}

watch(
    () => [props.show, props.editingAccount],
    () => {
        if (!props.show) return;
        form.clearErrors();
        revokePrimaryBlob();
        revokeAllExtraBlobs();

        if (props.editingAccount) {
            const acc = props.editingAccount;
            form.code = acc.code;
            form.title = acc.title || '';
            form.game_id = acc.game_id;
            form.buy_price = acc.buy_price ?? 0;
            form.sell_price = acc.sell_price;
            form.is_flash_sale = Boolean(acc.is_flash_sale);
            form.sale_price = acc.sale_price ?? '';
            form.flash_sale_ends_at = toLocalInputValue(acc.flash_sale_ends_at);
            form.status = acc.status;
            form.login_via = acc.login_via || '';
            form.summary = acc.summary || '';
            form.private_notes = acc.private_notes || '';
            form.image = null;
            form.images = [];
            form.remove_image_ids = [];
            buyDisplay.value = acc.buy_price !== undefined ? formatThousands(acc.buy_price) : '';
            sellDisplay.value = formatThousands(acc.sell_price);
            saleDisplay.value = acc.sale_price ? formatThousands(acc.sale_price) : '';
            previewUrl.value = acc.primary_image || null;
            existingGallery.value = (acc.images || []).filter((img) => !img.is_primary);
        } else {
            form.reset();
            form.game_id = props.defaultGameId || props.games[0]?.id || '';
            form.status = 'ready';
            form.is_flash_sale = false;
            form.sale_price = '';
            form.flash_sale_ends_at = '';
            form.images = [];
            form.remove_image_ids = [];
            buyDisplay.value = '';
            sellDisplay.value = '';
            saleDisplay.value = '';
            previewUrl.value = null;
            existingGallery.value = [];
        }
    },
    { immediate: true },
);

const effectiveSellPrice = computed(() => {
    if (form.is_flash_sale && form.sale_price !== '' && form.sale_price !== null) {
        return Number(form.sale_price);
    }
    return Number(form.sell_price || 0);
});

const computedProfit = computed(() => effectiveSellPrice.value - Number(form.buy_price || 0));

const priceDisplays = {
    buy_price: buyDisplay,
    sell_price: sellDisplay,
    sale_price: saleDisplay,
};

function updatePriceField(field, event) {
    const digits = String(event.target.value ?? '').replace(/\D/g, '');
    form[field] = digits ? Number(digits) : (field === 'sale_price' ? '' : 0);
    form.clearErrors(field);
    const formatted = digits ? formatThousands(digits) : '';
    priceDisplays[field].value = formatted;
    event.target.value = formatted;
}

function onPrimaryImageChange(event) {
    const file = event.target.files?.[0] || null;
    form.image = file;
    revokePrimaryBlob();
    if (file) {
        activePrimaryBlobUrl = URL.createObjectURL(file);
        previewUrl.value = activePrimaryBlobUrl;
    }
}

function onExtraImagesChange(event) {
    const files = Array.from(event.target.files || []);
    if (!files.length) return;
    form.images = [...form.images, ...files];
    extraPreviews.value = [
        ...extraPreviews.value,
        ...files.map((file) => ({ name: file.name, url: URL.createObjectURL(file) })),
    ];
    event.target.value = '';
}

function removeNewExtraImage(index) {
    const removed = extraPreviews.value[index];
    if (removed?.url?.startsWith('blob:')) {
        URL.revokeObjectURL(removed.url);
    }
    form.images = form.images.filter((_, i) => i !== index);
    extraPreviews.value = extraPreviews.value.filter((_, i) => i !== index);
}

function removeExistingGalleryImage(imageId) {
    form.remove_image_ids = [...form.remove_image_ids, imageId];
    existingGallery.value = existingGallery.value.filter((img) => img.id !== imageId);
}

function submit() {
    const payloadTransform = (data) => {
        const payload = {
            ...data,
            sell_price: data.sell_price === '' ? 0 : Number(data.sell_price),
            is_flash_sale: data.is_flash_sale ? 1 : 0,
            sale_price: data.is_flash_sale && data.sale_price !== '' && data.sale_price !== null
                ? Number(data.sale_price)
                : null,
            flash_sale_ends_at: data.is_flash_sale ? toIsoUtc(data.flash_sale_ends_at) : null,
            ...(props.editingAccount ? { _method: 'put' } : {}),
        };

        if (isSuperAdmin.value) {
            payload.buy_price = data.buy_price === '' ? 0 : Number(data.buy_price);
        } else {
            delete payload.buy_price;
        }

        return payload;
    };

    const targetUrl = props.editingAccount
        ? `/admin/accounts/${props.editingAccount.id}`
        : '/admin/accounts';

    form.transform(payloadTransform).post(targetUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-stock-title"
    >
        <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-xl border border-border-subtle bg-surface p-5 sm:p-6">
            <div class="flex items-center justify-between border-b border-border-subtle pb-3.5">
                <h2 id="modal-stock-title" class="text-lg font-bold text-ink">
                    {{ editingAccount ? 'Edit Stok Akun' : 'Tambah Stok Akun' }}
                </h2>
                <button
                    type="button"
                    aria-label="Tutup modal"
                    class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted hover:bg-surface-alt hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                    @click="emit('close')"
                >
                    <Icon name="close" size-class="h-4 w-4" />
                </button>
            </div>

            <form class="mt-5 grid gap-5 md:grid-cols-12" @submit.prevent="submit">
                <div class="space-y-4 md:col-span-5">
                    <div>
                        <label for="stock-image" class="mb-1.5 block text-xs font-medium text-ink-muted">
                            Screenshot Utama
                        </label>
                        <div class="aspect-video max-h-56 w-full overflow-hidden rounded-lg border border-border-subtle bg-surface-alt md:aspect-square md:max-h-none">
                            <img
                                v-if="previewUrl"
                                :src="previewUrl"
                                alt="Preview screenshot akun"
                                class="h-full w-full object-contain"
                            >
                            <div v-else class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 text-center text-ink-muted">
                                <Icon name="image" size-class="h-8 w-8" />
                                <span class="text-xs">Belum ada screenshot</span>
                            </div>
                        </div>
                        <input
                            id="stock-image"
                            type="file"
                            accept="image/*"
                            class="mt-2.5 block w-full text-xs text-ink-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-border-subtle file:bg-surface-alt file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:border-accent-sky"
                            @change="onPrimaryImageChange"
                        >
                        <p v-if="form.errors.image" class="mt-1 text-xs text-sold">{{ form.errors.image }}</p>
                    </div>

                    <div>
                        <label for="stock-extra-images" class="mb-1.5 block text-xs font-medium text-ink-muted">
                            Screenshot Tambahan (Opsional)
                        </label>
                        <input
                            id="stock-extra-images"
                            type="file"
                            accept="image/*"
                            multiple
                            class="block w-full text-xs text-ink-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-border-subtle file:bg-surface-alt file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:border-accent-sky"
                            @change="onExtraImagesChange"
                        >
                        <p v-if="form.errors['images.0']" class="mt-1 text-xs text-sold">{{ form.errors['images.0'] }}</p>

                        <div v-if="existingGallery.length || extraPreviews.length" class="mt-2.5 grid grid-cols-3 gap-2">
                            <div
                                v-for="img in existingGallery"
                                :key="`existing-${img.id}`"
                                class="relative aspect-square overflow-hidden rounded-lg border border-border-subtle bg-surface-alt"
                            >
                                <img :src="img.url" alt="Galeri akun" class="h-full w-full object-cover">
                                <button
                                    type="button"
                                    aria-label="Hapus screenshot"
                                    class="absolute top-1 right-1 flex h-5 w-5 cursor-pointer items-center justify-center rounded-full bg-black/80 text-white hover:bg-sold"
                                    @click="removeExistingGalleryImage(img.id)"
                                >
                                    <Icon name="close" size-class="h-3 w-3" />
                                </button>
                            </div>

                            <div
                                v-for="(item, idx) in extraPreviews"
                                :key="`new-${idx}`"
                                class="relative aspect-square overflow-hidden rounded-lg border border-accent-sky/40 bg-surface-alt"
                            >
                                <img :src="item.url" :alt="item.name" class="h-full w-full object-cover">
                                <button
                                    type="button"
                                    aria-label="Batal upload screenshot"
                                    class="absolute top-1 right-1 flex h-5 w-5 cursor-pointer items-center justify-center rounded-full bg-black/80 text-white hover:bg-sold"
                                    @click="removeNewExtraImage(idx)"
                                >
                                    <Icon name="close" size-class="h-3 w-3" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-3.5 md:col-span-7">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="stock-code" class="mb-1 block text-xs font-medium text-ink-muted">Kode Akun</label>
                            <input
                                id="stock-code"
                                v-model="form.code"
                                type="text"
                                placeholder="FF-007 / ML-004"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                            <p v-if="form.errors.code" class="mt-1 text-xs text-sold">{{ form.errors.code }}</p>
                        </div>

                        <div>
                            <label for="stock-game" class="mb-1 block text-xs font-medium text-ink-muted">Game</label>
                            <select
                                id="stock-game"
                                v-model="form.game_id"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                                <option v-for="g in games" :key="g.id" :value="g.id">{{ g.name }}</option>
                            </select>
                            <p v-if="form.errors.game_id" class="mt-1 text-xs text-sold">{{ form.errors.game_id }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="stock-title" class="mb-1 block text-xs font-medium text-ink-muted">Judul Akun</label>
                        <input
                            id="stock-title"
                            v-model="form.title"
                            type="text"
                            placeholder="FF Criminal #007"
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                        >
                        <p v-if="form.errors.title" class="mt-1 text-xs text-sold">{{ form.errors.title }}</p>
                    </div>

                    <div class="grid gap-3" :class="isSuperAdmin ? 'sm:grid-cols-2' : ''">
                        <div v-if="isSuperAdmin">
                            <label for="stock-buy" class="mb-1 block text-xs font-medium text-ink-muted">Harga Beli (Modal)</label>
                            <input
                                id="stock-buy"
                                :value="buyDisplay"
                                type="text"
                                inputmode="numeric"
                                placeholder="500.000"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                                @input="updatePriceField('buy_price', $event)"
                            >
                            <p v-if="form.errors.buy_price" class="mt-1 text-xs text-sold">{{ form.errors.buy_price }}</p>
                        </div>

                        <div>
                            <label for="stock-sell" class="mb-1 block text-xs font-medium text-ink-muted">Harga Jual Normal</label>
                            <input
                                id="stock-sell"
                                :value="sellDisplay"
                                type="text"
                                inputmode="numeric"
                                placeholder="650.000"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                                @input="updatePriceField('sell_price', $event)"
                            >
                            <p v-if="form.errors.sell_price" class="mt-1 text-xs text-sold">{{ form.errors.sell_price }}</p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-border-subtle bg-surface-alt p-3.5">
                        <label class="flex cursor-pointer items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-semibold text-ink">Aktifkan Flash Sale</div>
                                <div class="text-[11px] text-ink-muted">Tampilkan di section Flash Sale selama belum melewati batas waktu.</div>
                            </div>
                            <input
                                v-model="form.is_flash_sale"
                                type="checkbox"
                                class="h-4 w-4 cursor-pointer accent-accent"
                            >
                        </label>

                        <div v-if="form.is_flash_sale" class="mt-3 grid gap-3 border-t border-border-subtle pt-3 sm:grid-cols-2">
                            <div>
                                <label for="stock-sale-price" class="mb-1 block text-xs font-medium text-ink-muted">Harga Promo</label>
                                <input
                                    id="stock-sale-price"
                                    :value="saleDisplay"
                                    type="text"
                                    inputmode="numeric"
                                    placeholder="590.000"
                                    class="w-full rounded-lg border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                                    @input="updatePriceField('sale_price', $event)"
                                >
                                <p v-if="form.errors.sale_price" class="mt-1 text-xs text-sold">{{ form.errors.sale_price }}</p>
                            </div>

                            <div>
                                <label for="stock-flash-ends" class="mb-1 block text-xs font-medium text-ink-muted">
                                    Berakhir Pada (Opsional)
                                </label>
                                <input
                                    id="stock-flash-ends"
                                    v-model="form.flash_sale_ends_at"
                                    type="datetime-local"
                                    class="w-full rounded-lg border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                                >
                                <p v-if="form.errors.flash_sale_ends_at" class="mt-1 text-xs text-sold">{{ form.errors.flash_sale_ends_at }}</p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="isSuperAdmin"
                        class="rounded-lg border px-3.5 py-2.5"
                        :class="computedProfit < 0 ? 'border-sold/40 bg-sold/10' : 'border-accent-sky/30 bg-surface-alt'"
                    >
                        <div class="text-xs font-medium text-ink-muted">
                            Estimasi Laba ({{ form.is_flash_sale ? 'Harga Promo' : 'Harga Normal' }})
                        </div>
                        <div
                            class="mt-0.5 text-lg font-bold"
                            :class="computedProfit < 0 ? 'text-sold' : 'text-accent-sky'"
                        >
                            {{ formatRupiah(computedProfit) }}
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="stock-status" class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                            <select
                                id="stock-status"
                                v-model="form.status"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                                <option value="ready">Ready</option>
                                <option value="booked">Proses</option>
                                <option value="sold">Sold Out</option>
                            </select>
                            <p v-if="form.errors.status" class="mt-1 text-xs text-sold">{{ form.errors.status }}</p>
                        </div>

                        <div>
                            <label for="stock-login-via" class="mb-1 block text-xs font-medium text-ink-muted">Login Via</label>
                            <input
                                id="stock-login-via"
                                v-model="form.login_via"
                                type="text"
                                placeholder="Facebook / Google / Moonton"
                                class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm text-ink focus:border-accent-sky focus:outline-none"
                            >
                            <p v-if="form.errors.login_via" class="mt-1 text-xs text-sold">{{ form.errors.login_via }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="stock-summary" class="mb-1 block text-xs font-medium text-ink-muted">
                            Ringkasan &amp; Spesifikasi Akun (Publik)
                        </label>
                        <textarea
                            id="stock-summary"
                            v-model="form.summary"
                            rows="3"
                            placeholder="- Vault: 620+&#10;- Senjata: 68&#10;- Item Lainnya: ..."
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm leading-relaxed text-ink focus:border-accent-sky focus:outline-none"
                        />
                        <p v-if="form.errors.summary" class="mt-1 text-xs text-sold">{{ form.errors.summary }}</p>
                    </div>

                    <div>
                        <label for="stock-private-notes" class="mb-1 block text-xs font-medium text-ink-muted">
                            Catatan Internal Admin (Privat)
                        </label>
                        <textarea
                            id="stock-private-notes"
                            v-model="form.private_notes"
                            rows="2"
                            placeholder="Catatan supplier, data pemulihan, dll. (tidak tampil ke publik)"
                            class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3 py-2 text-sm leading-relaxed text-ink focus:border-accent-sky focus:outline-none"
                        />
                        <p v-if="form.errors.private_notes" class="mt-1 text-xs text-sold">{{ form.errors.private_notes }}</p>
                    </div>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                        <button
                            type="button"
                            class="w-full cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-sm font-medium text-ink-muted hover:text-ink sm:w-auto focus-visible:outline-2 focus-visible:outline-accent-sky"
                            @click="emit('close')"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full cursor-pointer rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 sm:w-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                        >
                            {{ form.processing ? 'Menyimpan...' : (editingAccount ? 'Simpan Perubahan' : 'Simpan Stok') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
