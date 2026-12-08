<script setup>
import { ref } from 'vue';
import Icon from '@/Components/Icon.vue';

defineProps({
    id: {
        type: String,
        default: 'account-search',
    },
    modelValue: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Cari akun atau kode...',
    },
    label: {
        type: String,
        default: 'Cari nama akun atau kode',
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue', 'clear']);

const inputRef = ref(null);

function handleInput(event) {
    emit('update:modelValue', event.target.value);
}

function handleClear() {
    emit('update:modelValue', '');
    emit('clear');
    inputRef.value?.focus();
}
</script>

<template>
    <div class="relative flex-1">
        <label :for="id" class="sr-only">{{ label }}</label>

        <span
            class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center"
            aria-hidden="true"
        >
            <Transition
                mode="out-in"
                enter-active-class="transition-[opacity,transform] duration-150 ease-out motion-reduce:transition-none"
                enter-from-class="opacity-0 scale-90"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition-[opacity,transform] duration-100 ease-out motion-reduce:transition-none"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-90"
            >
                <svg
                    v-if="loading"
                    key="loading"
                    class="h-4 w-4 animate-spin text-accent-sky motion-reduce:animate-none"
                    viewBox="0 0 24 24"
                    fill="none"
                >
                    <circle
                        cx="12"
                        cy="12"
                        r="9"
                        stroke="currentColor"
                        stroke-opacity="0.22"
                        stroke-width="2.2"
                    />
                    <path
                        d="M21 12a9 9 0 0 0-9-9"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                    />
                </svg>
                <Icon
                    v-else
                    key="search"
                    name="search"
                    size-class="h-4 w-4 text-ink-muted"
                />
            </Transition>
        </span>

        <input
            :id="id"
            ref="inputRef"
            :value="modelValue"
            type="text"
            inputmode="search"
            autocomplete="off"
            :placeholder="placeholder"
            class="w-full rounded-xl border border-border-subtle bg-surface py-2.5 pr-10 pl-10 text-sm text-ink placeholder:text-ink-muted transition-[border-color,box-shadow] duration-200 ease-out focus:border-accent-sky focus:ring-2 focus:ring-accent-sky/25 focus:outline-none motion-reduce:transition-none"
            @input="handleInput"
            @keydown.esc="modelValue && handleClear()"
        >

        <Transition
            enter-active-class="transition-[opacity,transform] duration-150 ease-out motion-reduce:transition-none"
            enter-from-class="opacity-0 translate-x-2"
            enter-to-class="opacity-100 translate-x-0"
            leave-active-class="transition-[opacity,transform] duration-150 ease-out motion-reduce:transition-none"
            leave-from-class="opacity-100 translate-x-0"
            leave-to-class="opacity-0 translate-x-2"
        >
            <button
                v-if="modelValue"
                type="button"
                aria-label="Hapus kata kunci pencarian"
                class="absolute inset-y-1.5 right-1.5 flex w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition-colors duration-150 hover:bg-ink/[0.06] hover:text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                @click="handleClear"
            >
                <Icon name="close" size-class="h-3.5 w-3.5" />
            </button>
        </Transition>
    </div>
</template>
