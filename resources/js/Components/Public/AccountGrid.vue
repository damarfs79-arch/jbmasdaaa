<script setup>
import AccountCard from '@/Components/Public/AccountCard.vue';

defineProps({
    accounts: {
        type: Array,
        default: () => [],
    },
    adminWhatsapp: {
        type: String,
        default: '',
    },
    hasActiveFilters: {
        type: Boolean,
        default: false,
    },
    emptyMessage: {
        type: String,
        default: 'Tidak ada akun yang cocok dengan filter ini.',
    },
});

const emit = defineEmits(['reset']);

const MAX_STAGGER_ITEMS = 6;
const STAGGER_STEP_MS = 32;

function cardDelayStyle(index) {
    const cappedIndex = Math.min(index, MAX_STAGGER_ITEMS - 1);
    return {
        '--enter-delay': `${cappedIndex * STAGGER_STEP_MS}ms`,
    };
}
</script>

<template>
    <Transition
        mode="out-in"
        enter-active-class="transition-opacity duration-150 ease-out motion-reduce:transition-none"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-150 ease-out motion-reduce:transition-none"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <TransitionGroup
            v-if="accounts.length"
            key="grid"
            tag="div"
            name="account-card"
            appear
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4"
        >
            <div
                v-for="(acc, idx) in accounts"
                :key="acc.id"
                :style="cardDelayStyle(idx)"
                class="flex"
            >
                <AccountCard
                    class="w-full"
                    :account="acc"
                    :admin-whatsapp="adminWhatsapp"
                />
            </div>
        </TransitionGroup>

        <div
            v-else
            key="empty"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-border-subtle bg-surface px-6 py-12 text-center"
        >
            <p class="text-sm text-ink-muted">
                {{ emptyMessage }}
            </p>
            <button
                v-if="hasActiveFilters"
                type="button"
                class="cursor-pointer rounded-lg border border-border-subtle bg-surface-alt px-4 py-2 text-xs font-semibold text-ink transition-colors duration-150 hover:border-accent-sky/60 hover:text-accent-sky focus-visible:outline-2 focus-visible:outline-accent-sky"
                @click="emit('reset')"
            >
                Reset Filter
            </button>
        </div>
    </Transition>
</template>

<style scoped>
.account-card-enter-active {
    transition:
        opacity 200ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--enter-delay, 0ms);
    will-change: opacity, transform;
}

.account-card-enter-from {
    opacity: 0;
    transform: translateY(6px);
}

.account-card-enter-to {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    .account-card-enter-active {
        transition: none;
        transition-delay: 0ms;
    }

    .account-card-enter-from {
        opacity: 1;
        transform: none;
    }
}
</style>
