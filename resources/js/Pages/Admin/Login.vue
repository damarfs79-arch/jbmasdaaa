<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/admin/login');
}
</script>

<template>
    <Head title="Login Admin - MASDAAAJEMBER" />

    <div class="flex min-h-screen items-center justify-center bg-canvas px-4 text-ink tabular-nums">
        <div class="w-full max-w-md rounded-xl border border-border-subtle bg-surface p-6 sm:p-8">
            <div class="flex flex-col items-center text-center">
                <img
                    src="/images/logo.png"
                    alt="MAS DAAA - Jual Beli Akun Game"
                    class="h-20 w-auto object-contain light:invert light:hue-rotate-180"
                >
                <p class="mt-2 text-xs text-ink-muted">Masuk ke Admin Panel</p>
            </div>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label for="login-email" class="mb-1.5 block text-xs font-medium text-ink-muted">Email</label>
                    <input
                        id="login-email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="email"
                        class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3.5 py-2.5 text-sm text-ink focus:border-accent-sky focus:outline-none"
                    >
                    <p v-if="form.errors.email" class="mt-1 text-xs text-sold">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="login-password" class="mb-1.5 block text-xs font-medium text-ink-muted">Kata Sandi</label>
                    <input
                        id="login-password"
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-lg border border-border-subtle bg-surface-alt px-3.5 py-2.5 text-sm text-ink focus:border-accent-sky focus:outline-none"
                    >
                    <p v-if="form.errors.password" class="mt-1 text-xs text-sold">{{ form.errors.password }}</p>
                </div>

                <label class="flex items-center gap-2 text-xs text-ink-muted">
                    <input v-model="form.remember" type="checkbox" class="rounded border-border-subtle bg-surface-alt">
                    <span>Ingat saya</span>
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full cursor-pointer rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                >
                    {{ form.processing ? 'Memproses...' : 'Masuk' }}
                </button>
            </form>
        </div>
    </div>
</template>
