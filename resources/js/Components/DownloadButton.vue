<script setup>
import { Download } from '@lucide/vue';

defineProps({
    href: { type: String, required: true },
    filename: { type: String, default: 'Download result' },
});
</script>

<template>
    <a
        :href="href"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500"
    >
        <Download class="w-4 h-4" />
        <span>Download {{ filename }}</span>
    </a>
</template>
