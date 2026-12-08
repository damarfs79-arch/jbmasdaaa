<script setup>
import { computed, ref } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    paymentMethods: {
        type: String,
        default: 'Transfer bank dan e-wallet sesuai arahan admin resmi.',
    },
    warrantyTerms: {
        type: String,
        default: 'Garansi keamanan akun sesuai ketentuan toko.',
    },
});

const openIndex = ref(0);

const faqs = computed(() => [
    {
        question: 'Bagaimana cara membeli akun game di MAS DAAA JEMBER?',
        answer: 'Pilih akun berstatus Ready di katalog MAS DAAA JEMBER lalu klik tombol Pesan. Format pesan WhatsApp berisi kode, nama akun, game, dan harga otomatis terisi untuk dikirim ke Admin resmi.',
    },
    {
        question: 'Metode pembayaran apa saja yang diterima di MAS DAAA?',
        answer: props.paymentMethods,
    },
    {
        question: 'Apakah tersedia garansi akun setelah transaksi?',
        answer: props.warrantyTerms,
    },
    {
        question: 'Apa arti status Ready, Proses, dan Sold Out pada stok akun?',
        answer: 'Ready berarti stok akun masih tersedia dan siap dibeli. Proses berarti akun sedang dalam tahap transaksi dengan pembeli lain. Sold Out berarti akun sudah terjual.',
    },
]);

function toggle(idx) {
    openIndex.value = openIndex.value === idx ? -1 : idx;
}
</script>

<template>
    <section id="faq" class="scroll-mt-24 space-y-4">
        <div v-reveal="0">
            <h2 class="text-xl font-bold text-ink">Pertanyaan Umum (FAQ)</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Informasi singkat mengenai pembelian, pembayaran, dan garansi.
            </p>
        </div>

        <div class="space-y-2.5">
            <div
                v-for="(faq, idx) in faqs"
                :key="faq.question"
                v-reveal="idx * 65"
                class="rounded-xl border border-border-subtle bg-surface"
            >
                <button
                    type="button"
                    :aria-expanded="openIndex === idx"
                    class="flex w-full cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left text-sm font-semibold text-ink focus-visible:outline-2 focus-visible:outline-accent-sky"
                    @click="toggle(idx)"
                >
                    <span>{{ faq.question }}</span>
                    <Icon
                        name="chevron-down"
                        size-class="h-4 w-4 shrink-0 text-ink-muted transition-transform"
                        :class="openIndex === idx ? 'rotate-180 text-accent-sky' : ''"
                    />
                </button>
                <div v-if="openIndex === idx" class="border-t border-border-subtle px-5 py-3.5 text-sm leading-relaxed text-ink-muted">
                    {{ faq.answer }}
                </div>
            </div>
        </div>
    </section>
</template>
