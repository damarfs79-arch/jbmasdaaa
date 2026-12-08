<script setup>
import Icon from '@/Components/Icon.vue';

defineProps({
    items: {
        type: Array,
        default: () => [
            'Transaksi resmi hanya melalui WhatsApp Admin MASDAAAJEMBER',
            'Cek kode akun sebelum melakukan pembayaran',
            'Stok akun Free Fire & Mobile Legends diperbarui setiap hari',
        ],
    },
});
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-border-subtle bg-surface-alt py-3.5 light:border-slate-200 light:bg-surface sm:py-4">
        <div class="animate-marquee items-center gap-12 whitespace-nowrap text-sm font-semibold tracking-wide text-ink/90 sm:gap-16 sm:text-base">
            <div v-for="(item, idx) in [...items, ...items]" :key="idx" class="inline-flex items-center gap-2.5 px-3">
                <Icon name="info" size-class="h-4 w-4 shrink-0 text-accent-sky sm:h-5 sm:w-5" />
                <span>{{ item }}</span>
            </div>
        </div>
    </div>
</template>
