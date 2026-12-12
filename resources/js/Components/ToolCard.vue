<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import * as Icons from '@lucide/vue';
import PlanBadge from '@/Components/PlanBadge.vue';

const props = defineProps({
    tool: { type: Object, required: true },
    userPlan: { type: String, default: 'guest' },
});

const emit = defineEmits(['upgrade-required']);

const iconComponent = computed(() => {
    const pascal = String(props.tool.icon || 'file-text')
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join('');
    return Icons[pascal] || Icons.FileText;
});

const isLocked = computed(() => props.tool.tier === 'pro' && props.userPlan !== 'pro');

const handleClick = (event) => {
    if (!props.tool.enabled) {
        event.preventDefault();
        return;
    }
    if (isLocked.value) {
        event.preventDefault();
        emit('upgrade-required', props.tool);
    }
};
</script>

<template>
    <Link
        :href="tool.enabled ? `/tools/${tool.slug}` : '#'"
        @click="handleClick"
        :aria-disabled="!tool.enabled"
        :class="[
            'group flex flex-col justify-between rounded-xl border p-4 transition-all focus:outline-none focus:ring-2 focus:ring-blue-500',
            tool.enabled
                ? 'border-neutral-200 bg-white hover:border-blue-400 hover:shadow-sm'
                : 'border-neutral-200/70 bg-neutral-100/70 opacity-60 cursor-not-allowed',
        ]"
    >
        <div>
            <div class="flex items-start justify-between gap-2">
                <div class="p-2 rounded-lg bg-blue-50 text-blue-600">
                    <component :is="iconComponent" class="w-5 h-5" />
                </div>
                <span
                    v-if="!tool.enabled"
                    class="px-2 py-0.5 rounded-full text-xs font-medium bg-neutral-200 text-neutral-600"
                >
                    Coming soon
                </span>
                <PlanBadge v-else-if="tool.tier === 'pro'" tier="pro" />
            </div>

            <h3 class="mt-3 font-semibold text-neutral-900 group-hover:text-blue-600 transition-colors">
                {{ tool.name }}
            </h3>
            <p class="mt-1 text-sm text-neutral-600 line-clamp-2">
                {{ tool.description }}
            </p>
        </div>
    </Link>
</template>
