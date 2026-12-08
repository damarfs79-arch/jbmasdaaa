<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    adminWhatsapp: {
        type: String,
        default: '',
    },
    paymentMethods: {
        type: String,
        default: 'Transfer bank dan e-wallet sesuai arahan admin resmi.',
    },
    warrantyTerms: {
        type: String,
        default: 'Garansi keamanan akun sesuai ketentuan toko.',
    },
});

const form = useForm({
    admin_whatsapp: props.adminWhatsapp,
    payment_methods: props.paymentMethods,
    warranty_terms: props.warrantyTerms,
});

function submit() {
    form.put('/admin/settings', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Pengaturan - Admin MASDAAAJEMBER" />

    <AdminLayout
        title="Pengaturan"
        subtitle="Atur nomor WhatsApp, metode pembayaran, dan ketentuan garansi toko."
        active-menu="settings"
    >
        <div class="max-w-lg rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="admin-whatsapp" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        Nomor WhatsApp Admin
                    </label>
                    <input
                        id="admin-whatsapp"
                        v-model="form.admin_whatsapp"
                        type="text"
                        placeholder="Contoh: 081234567890 atau 6281234567890"
                        class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                    >
                    <p class="mt-1.5 text-xs text-ink-muted">
                        Dipakai untuk tombol Pesan otomatis pada etalase publik.
                    </p>
                    <p v-if="form.errors.admin_whatsapp" class="mt-1 text-xs text-sold">
                        {{ form.errors.admin_whatsapp }}
                    </p>
                </div>

                <div>
                    <label for="payment-methods" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        Metode Pembayaran
                    </label>
                    <textarea
                        id="payment-methods"
                        v-model="form.payment_methods"
                        rows="2"
                        placeholder="Contoh: Transfer Bank (BCA, BRI, Mandiri), Dana, GoPay, OVO, QRIS."
                        class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3.5 py-2.5 text-sm leading-relaxed text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                    />
                    <p v-if="form.errors.payment_methods" class="mt-1 text-xs text-sold">
                        {{ form.errors.payment_methods }}
                    </p>
                </div>

                <div>
                    <label for="warranty-terms" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        Ketentuan Garansi Toko
                    </label>
                    <textarea
                        id="warranty-terms"
                        v-model="form.warranty_terms"
                        rows="3"
                        placeholder="Contoh: Garansi aman anti hackback sesuai syarat dan ketentuan transaksi admin."
                        class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3.5 py-2.5 text-sm leading-relaxed text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                    />
                    <p v-if="form.errors.warranty_terms" class="mt-1 text-xs text-sold">
                        {{ form.errors.warranty_terms }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="cursor-pointer rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </button>

                    <span v-if="form.recentlySuccessful" class="text-xs font-medium text-ready">
                        Pengaturan tersimpan.
                    </span>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
