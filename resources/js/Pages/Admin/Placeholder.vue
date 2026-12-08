<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
    title: {
        type: String,
        required: true,
    },
    activeMenu: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Head :title="`${title} - Admin MASDAAAJEMBER`" />

    <AdminLayout
        :title="title"
        subtitle="Halaman sementara."
        :active-menu="activeMenu"
    >
        <div class="rounded-xl border border-border-subtle bg-surface p-8 text-center text-sm text-ink-muted">
            Halaman {{ title }} belum tersedia.
        </div>
    </AdminLayout>
</template>
