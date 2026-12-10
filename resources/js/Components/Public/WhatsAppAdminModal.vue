<script setup>
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import {
    buildWhatsAppGeneralUrl,
    buildWhatsAppOrderUrl,
    formatRupiah,
    getEffectivePrice,
} from '@/utils/format';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    admins: {
        type: Array,
        default: () => [],
    },
    account: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const closeButtonRef = ref(null);
let previousFocusedEl = null;

watch(
    () => props.show,
    async (isOpen) => {
        if (isOpen) {
            previousFocusedEl = document.activeElement;
            await nextTick();
            closeButtonRef.value?.focus();
        } else if (previousFocusedEl && typeof previousFocusedEl.focus === 'function') {
            previousFocusedEl.focus();
            previousFocusedEl = null;
        }
    },
);

onUnmounted(() => {
    previousFocusedEl = null;
});

const accountPrice = computed(() => (props.account ? getEffectivePrice(props.account) : 0));

function buildTargetHref(admin) {
    if (props.account) {
        return buildWhatsAppOrderUrl(admin.phone, props.account);
    }
    return buildWhatsAppGeneralUrl(admin.phone);
}
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="wa-picker-title"
        @keydown.esc="emit('close')"
        @click.self="emit('close')"
    >
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-border-subtle border-t-2 border-t-accent bg-surface p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-border-subtle pb-3.5">
                <div>
                    <h2 id="wa-picker-title" class="text-base font-bold text-ink">
                        Pilih Admin WhatsApp
                    </h2>
                    <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                        {{ account ? 'Pilih admin tujuan untuk melanjutkan pemesanan akun.' : 'Pilih admin resmi untuk bertanya seputar stok akun.' }}
                    </p>
                </div>

                <button
                    ref="closeButtonRef"
                    type="button"
                    aria-label="Tutup pilihan admin"
                    class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-surface-alt text-ink-muted transition-colors hover:border-accent-sky/50 hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                    @click="emit('close')"
                >
                    <Icon name="close" size-class="h-4 w-4" />
                </button>
            </div>

            <div
                v-if="account"
                class="mt-4 flex items-center justify-between gap-3 rounded-lg border border-border-subtle bg-surface-alt px-3.5 py-2.5 text-xs"
            >
                <div class="min-w-0">
                    <div class="font-semibold text-ink">{{ account.code }}</div>
                    <div v-if="account.title" class="truncate text-[11px] text-ink-muted">
                        {{ account.title }}
                    </div>
                </div>
                <div class="shrink-0 font-bold text-accent-sky tabular-nums">
                    {{ formatRupiah(accountPrice) }}
                </div>
            </div>

            <div class="mt-4 space-y-2.5">
                <a
                    v-for="(admin, index) in admins"
                    :key="`${admin.phone}-${index}`"
                    :href="buildTargetHref(admin)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="group flex min-h-[56px] items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface-alt px-3.5 py-3 transition-colors hover:border-accent-sky/60 hover:bg-surface-elevated focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                    @click="emit('close')"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-accent-sky/30 bg-accent/15 text-xs font-bold text-accent-sky">
                            {{ (admin.name || 'A').slice(0, 1).toUpperCase() }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="truncate text-sm font-semibold text-ink group-hover:text-accent-sky">
                                    {{ admin.name }}
                                </span>
                                <span
                                    v-if="admin.note"
                                    class="rounded border border-border-subtle bg-surface px-1.5 py-0.5 text-[10px] font-medium text-ink-muted"
                                >
                                    {{ admin.note }}
                                </span>
                            </div>
                            <div class="mt-0.5 text-xs text-ink-muted tabular-nums">
                                {{ admin.phone }}
                            </div>
                        </div>
                    </div>

                    <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-accent px-2.5 py-1.5 text-xs font-semibold text-white transition-colors group-hover:bg-[var(--color-accent-hover)]">
                        <Icon name="message" size-class="h-3.5 w-3.5" />
                        <span>Chat</span>
                    </span>
                </a>
            </div>
        </div>
    </div>
</template>
