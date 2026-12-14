<script setup>
import { computed, inject } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    tool: { type: Object, required: true },
    href: { type: String, required: true },
});

const page = usePage();
const promptUpgrade = inject('promptUpgrade');
const locked = computed(() => !page.props.planLimits.tiers.includes(props.tool.tier));
</script>

<template>
    <button
        v-if="locked || !tool.enabled"
        type="button"
        :disabled="!tool.enabled"
        aria-haspopup="dialog"
        class="text-left"
        @click="promptUpgrade(tool)"
    >
        <slot />
    </button>
    <Link v-else :href="href"><slot /></Link>
</template>
