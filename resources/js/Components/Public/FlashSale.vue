<script setup>
import { computed, ref } from 'vue';
import AccountCard from '@/Components/Public/AccountCard.vue';
import CountdownTimer from '@/Components/Public/CountdownTimer.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    accounts: {
        type: Array,
        default: () => [],
    },
    adminWhatsapp: {
        type: String,
        default: '',
    },
});

const activeIndex = ref(0);

const total = computed(() => props.accounts.length);
const prevIndex = computed(() => (activeIndex.value - 1 + total.value) % total.value);
const nextIndex = computed(() => (activeIndex.value + 1) % total.value);

const activeAccount = computed(() => props.accounts[activeIndex.value] || null);
const prevAccount = computed(() => (total.value > 1 ? props.accounts[prevIndex.value] : null));
const nextAccount = computed(() => (total.value > 2 ? props.accounts[nextIndex.value] : null));

function prev() {
    if (total.value <= 1) return;
    activeIndex.value = prevIndex.value;
}

function next() {
    if (total.value <= 1) return;
    activeIndex.value = nextIndex.value;
}
</script>

<template>
    <section v-if="accounts.length" id="flash-sale" class="scroll-mt-24 py-2">
        <div v-reveal="0" class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-accent-sky/40 bg-accent/20 text-accent-sky">
                    <Icon name="bolt" size-class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-ink uppercase sm:text-xl">
                        FLASH <span class="text-accent-sky">SALE</span>
                    </h2>
                    <p class="text-xs text-ink-muted">Promo waktu terbatas</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <CountdownTimer
                    v-if="activeAccount?.flash_sale_ends_at"
                    :key="activeAccount.id"
                    :ends-at="activeAccount.flash_sale_ends_at"
                />

                <div v-if="total > 1" class="hidden items-center gap-1.5 md:flex">
                    <button
                        type="button"
                        aria-label="Flash sale sebelumnya"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-surface text-ink-muted transition-colors hover:border-accent-sky/50 hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="prev"
                    >
                        <Icon name="chevron-left" size-class="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        aria-label="Flash sale berikutnya"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-border-subtle bg-surface text-ink-muted transition-colors hover:border-accent-sky/50 hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="next"
                    >
                        <Icon name="chevron-right" size-class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile: 2-column grid -->
        <div class="grid grid-cols-2 gap-2.5 md:hidden">
            <div
                v-for="(acc, idx) in accounts"
                :key="acc.id"
                v-reveal="(idx % 2) * 80"
                class="flex"
            >
                <AccountCard
                    class="w-full"
                    :account="acc"
                    :admin-whatsapp="adminWhatsapp"
                />
            </div>
        </div>

        <!-- Desktop: 3D Stage Deck Blue-Cyan -->
        <div v-reveal="80" class="hidden items-center justify-center gap-4 py-2 md:flex [perspective:1200px]">
            <!-- Left angled card -->
            <div
                v-if="prevAccount"
                class="w-full max-w-[300px] shrink-0 origin-right scale-90 opacity-65 transition-all duration-300 hover:opacity-90 motion-safe:[transform:rotateY(14deg)] motion-reduce:transform-none"
            >
                <div class="relative rounded-xl">
                    <AccountCard
                        :account="prevAccount"
                        :admin-whatsapp="adminWhatsapp"
                    />
                    <button
                        type="button"
                        :aria-label="`Lihat promo ${prevAccount.title}`"
                        class="absolute inset-0 z-10 cursor-pointer rounded-xl focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="prev"
                    />
                </div>
            </div>

            <!-- Center focused card -->
            <div
                v-if="activeAccount"
                class="z-20 w-full max-w-[360px] shrink-0 rounded-xl ring-1 ring-accent-sky/50 transition-all duration-300"
            >
                <AccountCard
                    :account="activeAccount"
                    :admin-whatsapp="adminWhatsapp"
                />
            </div>

            <!-- Right angled card -->
            <div
                v-if="nextAccount"
                class="w-full max-w-[300px] shrink-0 origin-left scale-90 opacity-65 transition-all duration-300 hover:opacity-90 motion-safe:[transform:rotateY(-14deg)] motion-reduce:transform-none"
            >
                <div class="relative rounded-xl">
                    <AccountCard
                        :account="nextAccount"
                        :admin-whatsapp="adminWhatsapp"
                    />
                    <button
                        type="button"
                        :aria-label="`Lihat promo ${nextAccount.title}`"
                        class="absolute inset-0 z-10 cursor-pointer rounded-xl focus-visible:outline-2 focus-visible:outline-accent-sky"
                        @click="next"
                    />
                </div>
            </div>
        </div>

        <div v-if="total > 1" class="mt-4 hidden items-center justify-center gap-2 md:flex">
            <button
                v-for="(acc, idx) in accounts"
                :key="acc.id"
                type="button"
                :aria-label="`Pilih flash sale ${idx + 1}`"
                class="h-2 cursor-pointer rounded-full transition-all focus-visible:outline-2 focus-visible:outline-accent-sky"
                :class="idx === activeIndex ? 'w-6 bg-accent-sky' : 'w-2 border border-border-subtle bg-surface light:border-slate-300 light:bg-slate-300'"
                @click="activeIndex = idx"
            />
        </div>
    </section>
</template>
