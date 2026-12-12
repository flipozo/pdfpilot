<script setup>
defineProps({
    tier: {
        type: String,
        default: 'free',
    },
});
</script>

<template>
    <span
        v-if="tier === 'pro'"
        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800"
    >
        Pro
    </span>
    <span
        v-else
        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800"
    >
        Free
    </span>
</template>
