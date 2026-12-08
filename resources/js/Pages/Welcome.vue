<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});

const stackItems = [
    {
        name: 'Laravel 13',
        description: 'Backend framework PHP dengan routing, middleware, dan migrasi database yang sudah aktif.',
    },
    {
        name: 'Vue 3 + Inertia.js',
        description: 'SPA modern berbasis komponen Vue 3 dengan routing server-side tanpa API terpisah.',
    },
    {
        name: 'Tailwind CSS v4',
        description: 'Utility-first styling terintegrasi dengan Vite dan tipografi Plus Jakarta Sans.',
    },
    {
        name: 'Docker Environment',
        description: 'Layanan PHP 8.4 FPM, Nginx, dan Node 22 Vite berjalan terisolasi dalam container.',
    },
];
</script>

<template>
    <Head title="Beranda" />

    <div class="min-h-screen bg-[#F8FAFC] text-[#1E293B]">
        <header class="border-b border-[#E2E8F0] bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
                <span class="text-lg font-bold text-[#1E293B]">Masda</span>
                <span class="rounded-md bg-[#E9EFF8] px-3 py-1 text-xs font-medium text-[#2563EB]">
                    Laravel v{{ laravelVersion }} / PHP {{ phpVersion }}
                </span>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-6 py-14">
            <section class="max-w-2xl">
                <h1 class="text-3xl font-bold tracking-tight text-[#1E293B] sm:text-4xl">
                    Aplikasi Laravel 13, Vue 3, Inertia, dan Tailwind Siap Digunakan
                </h1>
                <p class="mt-4 text-base leading-relaxed text-[#475569]">
                    Lingkungan pengembangan berjalan di dalam Docker dengan PHP-FPM, Nginx, dan Vite HMR.
                    Mulai bangun halaman Vue Anda di direktori <code class="rounded bg-[#E9EFF8] px-1.5 py-0.5 text-sm text-[#1E293B]">resources/js/Pages</code>.
                </p>
            </section>

            <section class="mt-10 grid gap-4 sm:grid-cols-2">
                <div
                    v-for="item in stackItems"
                    :key="item.name"
                    class="rounded-lg border border-[#E2E8F0] bg-white p-6"
                >
                    <h2 class="text-base font-semibold text-[#1E293B]">
                        {{ item.name }}
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                        {{ item.description }}
                    </p>
                </div>
            </section>
        </main>
    </div>
</template>
