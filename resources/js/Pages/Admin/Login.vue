<script setup>
import { nextTick, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';

const showPassword = ref(false);
const errorSummaryRef = ref(null);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/admin/login', {
        onError: async () => {
            await nextTick();
            errorSummaryRef.value?.focus();
        },
    });
}
</script>

<template>
    <Head title="Login Admin - MASDAAAJEMBER" />

    <div class="flex min-h-screen flex-col justify-between bg-canvas px-4 py-6 text-ink tabular-nums sm:px-6">
        <div class="mx-auto flex w-full max-w-md items-center justify-between">
            <Link
                href="/"
                class="inline-flex items-center gap-1.5 rounded-lg border border-border-subtle bg-surface px-3 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:border-accent-sky/50 hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
            >
                <Icon name="chevron-left" size-class="h-3.5 w-3.5" />
                <span>Kembali ke Toko</span>
            </Link>

            <ThemeSwitcher variant="admin" />
        </div>

        <main class="mx-auto my-6 w-full max-w-md">
            <div class="rounded-xl border border-border-subtle border-t-2 border-t-accent bg-surface p-6 sm:p-8">
                <div class="flex flex-col items-center text-center">
                    <img
                        src="/images/logo.png"
                        alt="MAS DAAA - Jual Beli Akun Game"
                        class="h-16 w-auto object-contain light:invert light:hue-rotate-180 sm:h-20"
                    >
                    <h1 class="mt-3 text-lg font-bold tracking-tight text-ink">
                        Admin Console
                    </h1>
                    <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                        Masuk untuk mengelola stok, transaksi, dan pengaturan toko.
                    </p>
                </div>

                <div
                    v-if="form.hasErrors"
                    ref="errorSummaryRef"
                    tabindex="-1"
                    role="alert"
                    class="mt-5 rounded-lg border border-sold/40 bg-sold/10 px-3.5 py-2.5 text-xs text-sold focus:outline-none"
                >
                    Periksa kembali email atau kata sandi Anda.
                </div>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <div class="relative">
                            <input
                                id="login-email"
                                v-model="form.email"
                                type="email"
                                placeholder=" "
                                required
                                autocomplete="email"
                                :aria-invalid="Boolean(form.errors.email)"
                                :aria-describedby="form.errors.email ? 'login-email-error' : undefined"
                                class="floating-input peer h-14 w-full rounded-lg border bg-surface-alt px-3.5 pt-5 pb-1.5 text-sm text-ink transition-colors focus:border-accent-sky focus:outline-none motion-reduce:transition-none"
                                :class="form.errors.email ? 'border-sold/60' : 'border-border-subtle'"
                                @input="form.clearErrors('email')"
                            >
                            <label
                                for="login-email"
                                class="floating-label pointer-events-none absolute top-4 left-3.5 origin-left text-sm text-ink-muted transition-all duration-150 ease-out peer-focus:top-2 peer-focus:text-[11px] peer-focus:font-medium peer-focus:text-accent-sky peer-[:not(:placeholder-shown)]:top-2 peer-[:not(:placeholder-shown)]:text-[11px] peer-[:not(:placeholder-shown)]:font-medium motion-reduce:transition-none"
                            >
                                Email Admin
                            </label>
                        </div>
                        <p
                            v-if="form.errors.email"
                            id="login-email-error"
                            role="alert"
                            class="mt-1.5 text-xs text-sold"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <div class="relative">
                            <input
                                id="login-password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder=" "
                                required
                                autocomplete="current-password"
                                :aria-invalid="Boolean(form.errors.password)"
                                :aria-describedby="form.errors.password ? 'login-password-error' : undefined"
                                class="floating-input peer h-14 w-full rounded-lg border bg-surface-alt pt-5 pr-11 pb-1.5 pl-3.5 text-sm text-ink transition-colors focus:border-accent-sky focus:outline-none motion-reduce:transition-none"
                                :class="form.errors.password ? 'border-sold/60' : 'border-border-subtle'"
                                @input="form.clearErrors('password')"
                            >
                            <label
                                for="login-password"
                                class="floating-label pointer-events-none absolute top-4 left-3.5 origin-left text-sm text-ink-muted transition-all duration-150 ease-out peer-focus:top-2 peer-focus:text-[11px] peer-focus:font-medium peer-focus:text-accent-sky peer-[:not(:placeholder-shown)]:top-2 peer-[:not(:placeholder-shown)]:text-[11px] peer-[:not(:placeholder-shown)]:font-medium motion-reduce:transition-none"
                            >
                                Kata Sandi
                            </label>
                            <button
                                type="button"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                :aria-pressed="showPassword"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3.5 text-ink-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                                @click="showPassword = !showPassword"
                            >
                                <Icon :name="showPassword ? 'eye-off' : 'eye'" size-class="h-4 w-4" />
                            </button>
                        </div>
                        <p
                            v-if="form.errors.password"
                            id="login-password-error"
                            role="alert"
                            class="mt-1.5 text-xs text-sold"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-ink-muted select-none">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 cursor-pointer rounded border-border-subtle bg-surface-alt accent-accent"
                            >
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="h-11 w-full cursor-pointer rounded-lg bg-accent px-4 text-sm font-semibold text-white transition-colors hover:bg-[var(--color-accent-hover)] disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-sky"
                    >
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </button>
                </form>
            </div>
        </main>

        <footer class="text-center text-[11px] text-ink-muted">
            MAS DAAA JEMBER &middot; Admin Console
        </footer>
    </div>
</template>

<style scoped>
.floating-input:-webkit-autofill ~ .floating-label,
.floating-input:autofill ~ .floating-label {
    top: 0.5rem;
    font-size: 11px;
    line-height: 1rem;
    font-weight: 500;
}
</style>
