<script setup>
defineProps({
    name: {
        type: String,
        required: true,
    },
    sizeClass: {
        type: String,
        default: 'h-5 w-5',
    },
});
</script>

<template>
    <svg
        :class="sizeClass"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <template v-if="name === 'home'">
            <path d="M3 10.5 12 3l9 7.5" />
            <path d="M5 9.5V20h14V9.5" />
        </template>
        <template v-else-if="name === 'flame'">
            <path d="M12 3c.5 3.5-2 5.5-2 8.5a4 4 0 0 0 8 0c0-2.5-1.5-4.5-2.5-6-.5 2-2 3-3.5 3.5" />
            <path d="M8.5 13.5A5.5 5.5 0 1 0 17.5 17" />
        </template>
        <template v-else-if="name === 'swords'">
            <path d="m14.5 17.5-9-9V4h4.5l9 9" />
            <path d="m13 19 6-6" />
            <path d="m16 16 4 4" />
            <path d="m5.5 17.5 9-9V4h-4.5l-9 9" />
        </template>
        <template v-else-if="name === 'info'">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 16v-4" />
            <path d="M12 8h.01" />
        </template>
        <template v-else-if="name === 'message'">
            <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5c-1.5 0-3-.4-4.2-1L3 20.5l1.5-4.8A8.5 8.5 0 1 1 21 11.5Z" />
        </template>
        <template v-else-if="name === 'shield'">
            <path d="M12 3 4 6.5v5.5c0 5 3.5 8.5 8 9.5 4.5-1 8-4.5 8-9.5V6.5L12 3Z" />
            <path d="m9 12 2 2 4-4" />
        </template>
        <template v-else-if="name === 'bolt'">
            <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" />
        </template>
        <template v-else-if="name === 'layers'">
            <path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Z" />
            <path d="m3 12 9 4.5 9-4.5" />
            <path d="m3 16.5 9 4.5 9-4.5" />
        </template>
        <template v-else-if="name === 'headset'">
            <path d="M4 13a8 8 0 0 1 16 0" />
            <rect x="3" y="13" width="3" height="6" rx="1.5" />
            <rect x="18" y="13" width="3" height="6" rx="1.5" />
            <path d="M21 17v1a3 3 0 0 1-3 3h-4" />
        </template>
        <template v-else-if="name === 'search'">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </template>
        <template v-else-if="name === 'chevron-left'">
            <path d="m15 18-6-6 6-6" />
        </template>
        <template v-else-if="name === 'chevron-right'">
            <path d="m9 18 6-6-6-6" />
        </template>
        <template v-else-if="name === 'chevron-down'">
            <path d="m6 9 6 6 6-6" />
        </template>
        <template v-else-if="name === 'arrow-right'">
            <path d="M5 12h14" />
            <path d="m13 6 6 6-6 6" />
        </template>
        <template v-else-if="name === 'check-circle'">
            <circle cx="12" cy="12" r="9" />
            <path d="m9 12 2 2 4-4" />
        </template>
        <template v-else-if="name === 'cart'">
            <circle cx="9" cy="19" r="1.5" />
            <circle cx="17" cy="19" r="1.5" />
            <path d="M3 4h2l2.2 10.5h10.8l2-7.5H6" />
        </template>
        <template v-else-if="name === 'wallet'">
            <rect x="3" y="6" width="18" height="13" rx="2" />
            <path d="M16 12h5" />
            <path d="M3 9h18" />
        </template>
        <template v-else-if="name === 'trending-up'">
            <path d="m3 17 6-6 4 4 8-8" />
            <path d="M15 7h6v6" />
        </template>
        <template v-else-if="name === 'award'">
            <circle cx="12" cy="9" r="5" />
            <path d="m8.5 13.5-1.5 7 5-2.5 5 2.5-1.5-7" />
        </template>
        <template v-else-if="name === 'dashboard'">
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
        </template>
        <template v-else-if="name === 'menu'">
            <path d="M4 6h16" />
            <path d="M4 12h16" />
            <path d="M4 18h16" />
        </template>
        <template v-else-if="name === 'list'">
            <path d="M8 6h13" />
            <path d="M8 12h13" />
            <path d="M8 18h13" />
            <path d="M3 6h.01" />
            <path d="M3 12h.01" />
            <path d="M3 18h.01" />
        </template>
        <template v-else-if="name === 'receipt'">
            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" />
            <path d="M9 8h6" />
            <path d="M9 12h6" />
        </template>
        <template v-else-if="name === 'chart'">
            <path d="M4 19V5" />
            <path d="M4 19h16" />
            <path d="M9 15v-4" />
            <path d="M14 15V8" />
            <path d="M19 15v-6" />
        </template>
        <template v-else-if="name === 'database'">
            <ellipse cx="12" cy="5" rx="8" ry="3" />
            <path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5" />
            <path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3" />
        </template>
        <template v-else-if="name === 'settings'">
            <circle cx="12" cy="12" r="3" />
            <path d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.4-6.4-1.4 1.4M7 17l-1.4 1.4m0-12.8L7 7m10 10 1.4 1.4" />
        </template>
        <template v-else-if="name === 'external-link'">
            <path d="M14 4h6v6" />
            <path d="M10 14 20 4" />
            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
        </template>
        <template v-else-if="name === 'bell'">
            <path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8" />
            <path d="M10.3 20a2 2 0 0 0 3.4 0" />
        </template>
        <template v-else-if="name === 'plus'">
            <path d="M12 5v14" />
            <path d="M5 12h14" />
        </template>
        <template v-else-if="name === 'close'">
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </template>
        <template v-else-if="name === 'image'">
            <rect x="3" y="4" width="18" height="16" rx="2" />
            <circle cx="8.5" cy="9.5" r="1.5" />
            <path d="m21 15-5-5L5 20" />
        </template>
        <template v-else-if="name === 'trash'">
            <path d="M4 7h16" />
            <path d="M10 11v6" />
            <path d="M14 11v6" />
            <path d="M6 7l1 13h10l1-13" />
            <path d="M9 7V4h6v3" />
        </template>
        <template v-else-if="name === 'edit'">
            <path d="M12 20h9" />
            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
        </template>
        <template v-else-if="name === 'logout'">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="m16 17 5-5-5-5" />
            <path d="M21 12H9" />
        </template>
        <template v-else-if="name === 'instagram'">
            <rect x="3" y="3" width="18" height="18" rx="5" />
            <circle cx="12" cy="12" r="4" />
            <circle cx="17.5" cy="6.5" r="0.8" fill="currentColor" stroke="none" />
        </template>
        <template v-else-if="name === 'tiktok'">
            <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
        </template>
        <template v-else-if="name === 'map-pin'">
            <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0Z" />
            <circle cx="12" cy="10" r="3" />
        </template>
        <template v-else-if="name === 'gamepad'">
            <path d="M6 12h4" />
            <path d="M8 10v4" />
            <path d="M15 13h.01" />
            <path d="M18 11h.01" />
            <path d="M17.32 5H6.68a4 4 0 0 0-3.98 3.59l-.02.15C2.6 9.42 2 14.46 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.41-1.41A2 2 0 0 1 9.83 16h4.34a2 2 0 0 1 1.42.59L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.54-.6-6.58-.68-7.26l-.02-.15A4 4 0 0 0 17.32 5Z" />
        </template>
        <template v-else-if="name === 'moon'">
            <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />
        </template>
        <template v-else-if="name === 'sun'">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2" />
            <path d="M12 20v2" />
            <path d="m4.93 4.93 1.41 1.41" />
            <path d="m17.66 17.66 1.41 1.41" />
            <path d="M2 12h2" />
            <path d="M20 12h2" />
            <path d="m6.34 17.66-1.41 1.41" />
            <path d="m19.07 4.93-1.41 1.41" />
        </template>
        <template v-else-if="name === 'eye'">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
            <circle cx="12" cy="12" r="3" />
        </template>
        <template v-else-if="name === 'eye-off'">
            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
            <path d="m2 2 20 20" />
        </template>
        <template v-else-if="name === 'users'">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </template>
        <template v-else>
            <circle cx="12" cy="12" r="8" />
        </template>
    </svg>
</template>
