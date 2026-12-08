<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    seo: {
        type: Object,
        default: null,
    },
    fallbackTitle: {
        type: String,
        default: 'MAS DAAA JEMBER — Jual Beli Akun Game Aman & Terpercaya',
    },
});
</script>

<template>
    <Head :title="seo?.title || fallbackTitle">
        <meta v-if="seo?.description" head-key="description" name="description" :content="seo.description">
        <link v-if="seo?.canonical" head-key="canonical" rel="canonical" :href="seo.canonical">

        <meta v-if="seo?.type" head-key="og:type" property="og:type" :content="seo.type">
        <meta v-if="seo?.siteName" head-key="og:site_name" property="og:site_name" :content="seo.siteName">
        <meta head-key="og:locale" property="og:locale" content="id_ID">
        <meta v-if="seo?.title" head-key="og:title" property="og:title" :content="seo.title">
        <meta v-if="seo?.description" head-key="og:description" property="og:description" :content="seo.description">
        <meta v-if="seo?.canonical" head-key="og:url" property="og:url" :content="seo.canonical">
        <meta v-if="seo?.image" head-key="og:image" property="og:image" :content="seo.image">

        <meta head-key="twitter:card" name="twitter:card" content="summary_large_image">
        <meta v-if="seo?.title" head-key="twitter:title" name="twitter:title" :content="seo.title">
        <meta v-if="seo?.description" head-key="twitter:description" name="twitter:description" :content="seo.description">
        <meta v-if="seo?.image" head-key="twitter:image" name="twitter:image" :content="seo.image">
    </Head>
</template>
