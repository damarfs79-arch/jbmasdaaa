<script setup>
import Icon from '@/Components/Icon.vue';

const perks = [
    {
        icon: 'shield',
        title: 'Transaksi Aman',
        subtitle: 'Proses jelas & terpercaya',
    },
    {
        icon: 'bolt',
        title: 'Proses Cepat',
        subtitle: 'Respon admin cepat',
    },
    {
        icon: 'layers',
        title: 'Pilihan Lengkap',
        subtitle: 'Banyak stok tersedia',
    },
    {
        icon: 'headset',
        title: 'Admin Ramah',
        subtitle: 'Siap membantu 24 jam',
    },
];
</script>

<template>
    <section class="space-y-6">
        <div v-reveal="0" class="mx-auto max-w-2xl text-center">
            <h2 class="text-xl font-bold text-ink uppercase sm:text-2xl">
                AMAN, CEPAT, <span class="text-accent-sky">TERPERCAYA</span>
            </h2>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
                Marketplace akun game #1 di Indonesia yang dipercaya ribuan gamer
            </p>
        </div>

        <div v-reveal="60" class="grid grid-cols-2 gap-3 rounded-xl border border-border-subtle bg-surface-alt p-4 light:border-slate-200 light:bg-surface sm:gap-4 sm:p-5 lg:grid-cols-4">
            <div
                v-for="(perk, idx) in perks"
                :key="perk.title"
                v-reveal="80 + idx * 70"
                class="flex items-center gap-3.5"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-border-subtle bg-surface text-accent-sky light:border-blue-200 light:bg-blue-50 light:text-accent">
                    <Icon :name="perk.icon" size-class="h-5 w-5" />
                </div>
                <div>
                    <div class="text-sm font-semibold text-ink">{{ perk.title }}</div>
                    <div class="text-xs text-ink-muted">{{ perk.subtitle }}</div>
                </div>
            </div>
        </div>
    </section>
</template>
