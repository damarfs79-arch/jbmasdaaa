<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    id: {
        type: String,
        default: undefined,
    },
    modelValue: {
        type: [String, Number],
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    buttonClass: {
        type: String,
        default: 'py-2',
    },
});

const emit = defineEmits(['update:modelValue']);

const rootRef = ref(null);
const open = ref(false);

const selectedLabel = computed(() => {
    const match = props.options.find((opt) => opt.value === props.modelValue);
    return match ? match.label : (props.options[0]?.label || '');
});

function selectOption(value) {
    emit('update:modelValue', value);
    open.value = false;
}

function handlePointerDown(event) {
    if (!open.value || !rootRef.value) return;
    if (!rootRef.value.contains(event.target)) {
        open.value = false;
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', handlePointerDown);
});

onUnmounted(() => {
    document.removeEventListener('pointerdown', handlePointerDown);
});
</script>

<template>
    <div
        ref="rootRef"
        class="relative"
        @keydown.esc.stop="open = false"
    >
        <button
            :id="id"
            type="button"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open"
            class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-border-subtle bg-surface-alt px-3 text-left text-sm text-ink transition-colors hover:border-accent-sky/50 focus:border-accent-sky focus:outline-none"
            :class="buttonClass"
            @click="open = !open"
        >
            <span class="truncate">{{ selectedLabel }}</span>
            <Icon
                name="chevron-down"
                size-class="h-4 w-4 shrink-0 text-ink-muted transition-transform duration-150"
                :class="open ? 'rotate-180 text-accent-sky' : ''"
            />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out motion-reduce:transition-none"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-100 ease-in motion-reduce:transition-none"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <ul
                v-if="open"
                role="listbox"
                class="absolute top-full left-0 z-40 mt-1.5 max-h-60 w-full overflow-auto rounded-lg border border-border-subtle bg-[var(--color-surface-elevated)] py-1 shadow-lg"
            >
                <li
                    v-for="opt in options"
                    :key="opt.value"
                    role="option"
                    :aria-selected="opt.value === modelValue"
                >
                    <button
                        type="button"
                        class="flex w-full cursor-pointer items-center justify-between px-3 py-2 text-left text-sm transition-colors"
                        :class="opt.value === modelValue
                            ? 'bg-accent/20 font-semibold text-accent-sky'
                            : 'text-ink-muted hover:bg-ink/[0.05] hover:text-ink'"
                        @click="selectOption(opt.value)"
                    >
                        <span class="truncate">{{ opt.label }}</span>
                    </button>
                </li>
            </ul>
        </Transition>
    </div>
</template>
