<script setup>
import Icon from '@/Components/Icon.vue';

const steps = [
    {
        icon: 'search',
        title: 'CARI AKUN',
        description: 'Pilih akun game berstatus ready yang sesuai kebutuhan dari katalog MAS DAAA JEMBER.',
    },
    {
        icon: 'cart',
        title: 'PESAN',
        description: 'Klik tombol Pesan untuk langsung terhubung ke WhatsApp Admin resmi dengan data akun otomatis.',
    },
    {
        icon: 'wallet',
        title: 'BAYAR',
        description: 'Selesaikan pembayaran dengan aman sesuai metode yang diarahkan admin resmi kami.',
    },
    {
        icon: 'gamepad',
        title: 'MAIN!',
        description: 'Data akun dikirim segera setelah pembayaran terverifikasi dan siap langsung dimainkan.',
    },
];
</script>

<template>
    <section id="informasi" class="scroll-mt-24 space-y-8 py-2">
        <div v-reveal="0" class="mx-auto max-w-2xl text-center">
            <h2 class="text-xl font-bold text-ink uppercase sm:text-2xl">
                EMPAT LANGKAH <span class="text-accent-sky">MUDAH</span>
            </h2>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
                Dari pilih akun sampai siap main, hanya butuh beberapa menit.
            </p>
        </div>

        <ol class="grid grid-cols-2 gap-x-4 gap-y-6 py-2 sm:gap-6 lg:grid-cols-4 lg:gap-8">
            <li
                v-for="(step, idx) in steps"
                :key="step.title"
                v-reveal="idx * 75"
                class="relative flex flex-col items-center text-center"
            >
                <span
                    v-if="idx < steps.length - 1"
                    aria-hidden="true"
                    class="pointer-events-none absolute top-6 left-[calc(50%+1.5rem)] hidden h-px w-[calc(100%-1rem)] -translate-y-1/2 bg-accent-sky/35 lg:block"
                />

                <div class="relative z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-accent-sky/35 bg-surface-alt text-accent-sky light:border-slate-200 light:bg-surface light:text-accent">
                    <Icon :name="step.icon" size-class="h-5 w-5" />
                </div>

                <div class="mt-3.5 min-w-0 sm:mt-4">
                    <div class="flex items-center justify-center gap-1.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-accent-sky/40 bg-surface-alt text-[11px] font-semibold text-accent-sky light:border-accent light:bg-accent light:text-white">
                            {{ idx + 1 }}
                        </span>
                        <h3 class="text-xs font-semibold text-ink sm:text-sm lg:text-base">
                            {{ step.title }}
                        </h3>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-ink-muted sm:text-sm">
                        {{ step.description }}
                    </p>
                </div>
            </li>
        </ol>
    </section>
</template>
