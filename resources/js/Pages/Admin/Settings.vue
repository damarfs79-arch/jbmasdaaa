<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    adminWhatsapp: {
        type: String,
        default: '',
    },
    whatsappAdmins: {
        type: Array,
        default: () => [],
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

const initialAdmins = props.whatsappAdmins.length
    ? props.whatsappAdmins.map((item) => ({
        name: item.name || '',
        phone: item.phone || '',
        note: item.note || '',
    }))
    : [{ name: 'Admin 1', phone: props.adminWhatsapp || '', note: '' }];

const form = useForm({
    whatsapp_admins: initialAdmins,
    payment_methods: props.paymentMethods,
    warranty_terms: props.warrantyTerms,
});

function addAdmin() {
    if (form.whatsapp_admins.length >= 10) return;
    form.whatsapp_admins.push({
        name: `Admin ${form.whatsapp_admins.length + 1}`,
        phone: '',
        note: '',
    });
}

function removeAdmin(index) {
    if (form.whatsapp_admins.length <= 1) return;
    form.whatsapp_admins.splice(index, 1);
    form.clearErrors();
}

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
        subtitle="Atur daftar kontak WhatsApp admin, metode pembayaran, dan ketentuan garansi toko."
        active-menu="settings"
    >
        <div class="max-w-2xl rounded-lg border border-[var(--admin-border)] bg-[var(--admin-card)] p-5 sm:p-6">
            <form class="space-y-5" @submit.prevent="submit">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-semibold text-ink">Daftar Admin WhatsApp</div>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Jika lebih dari 1 admin aktif, pembeli akan memilih admin tujuan saat klik Pesan.
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="form.whatsapp_admins.length >= 10"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-[var(--admin-border)] bg-[var(--admin-canvas)] px-3 py-1.5 text-xs font-semibold text-ink transition-colors hover:border-accent-sky/60 hover:text-accent-sky disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-accent-sky"
                            @click="addAdmin"
                        >
                            <Icon name="plus" size-class="h-3.5 w-3.5" />
                            <span>Tambah Admin</span>
                        </button>
                    </div>

                    <p v-if="form.errors.whatsapp_admins" class="text-xs text-sold" role="alert">
                        {{ form.errors.whatsapp_admins }}
                    </p>

                    <div class="space-y-3">
                        <div
                            v-for="(admin, index) in form.whatsapp_admins"
                            :key="index"
                            class="rounded-lg border border-[var(--admin-border-subtle)] bg-[var(--admin-canvas)] p-3.5"
                        >
                            <div class="mb-2.5 flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-ink-muted">
                                    Kontak Admin #{{ index + 1 }}
                                </span>
                                <button
                                    v-if="form.whatsapp_admins.length > 1"
                                    type="button"
                                    :aria-label="`Hapus Admin #${index + 1}`"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded px-2 py-1 text-[11px] font-medium text-ink-muted transition-colors hover:bg-sold/10 hover:text-sold focus-visible:outline-2 focus-visible:outline-accent-sky"
                                    @click="removeAdmin(index)"
                                >
                                    <Icon name="trash" size-class="h-3.5 w-3.5" />
                                    <span>Hapus</span>
                                </button>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label :for="`wa-name-${index}`" class="mb-1 block text-[11px] font-medium text-ink-muted">
                                        Nama Admin
                                    </label>
                                    <input
                                        :id="`wa-name-${index}`"
                                        v-model="admin.name"
                                        type="text"
                                        required
                                        placeholder="Contoh: Admin 1"
                                        class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-card)] px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                                    >
                                    <p v-if="form.errors[`whatsapp_admins.${index}.name`]" class="mt-1 text-xs text-sold">
                                        {{ form.errors[`whatsapp_admins.${index}.name`] }}
                                    </p>
                                </div>

                                <div>
                                    <label :for="`wa-phone-${index}`" class="mb-1 block text-[11px] font-medium text-ink-muted">
                                        Nomor WhatsApp
                                    </label>
                                    <input
                                        :id="`wa-phone-${index}`"
                                        v-model="admin.phone"
                                        type="text"
                                        required
                                        placeholder="081234567890"
                                        class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-card)] px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                                    >
                                    <p v-if="form.errors[`whatsapp_admins.${index}.phone`]" class="mt-1 text-xs text-sold">
                                        {{ form.errors[`whatsapp_admins.${index}.phone`] }}
                                    </p>
                                </div>

                                <div>
                                    <label :for="`wa-note-${index}`" class="mb-1 block text-[11px] font-medium text-ink-muted">
                                        Keterangan (Opsional)
                                    </label>
                                    <input
                                        :id="`wa-note-${index}`"
                                        v-model="admin.note"
                                        type="text"
                                        placeholder="Fast Respon / CS"
                                        class="w-full rounded-md border border-[var(--admin-border)] bg-[var(--admin-card)] px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-accent-sky focus:outline-none"
                                    >
                                    <p v-if="form.errors[`whatsapp_admins.${index}.note`]" class="mt-1 text-xs text-sold">
                                        {{ form.errors[`whatsapp_admins.${index}.note`] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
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
                        class="w-full cursor-pointer rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 sm:w-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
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
