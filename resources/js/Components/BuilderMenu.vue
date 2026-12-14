<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import ToolLink from './ToolLink.vue';
import { ChevronDown } from '@lucide/vue';

defineProps({
    items: { type: Array, required: true },
    stacked: Boolean,
    compact: Boolean,
    announcement: Boolean,
});
const emit = defineEmits(['navigate']);
const open = ref(null);
let closeTimer;
function enter(event, index) {
    if (event.pointerType !== 'mouse') return;
    clearTimeout(closeTimer);
    open.value = index;
}
function leave(event) {
    if (event.pointerType === 'mouse') {
        closeTimer = setTimeout(() => { open.value = null; }, 180);
    }
}
onBeforeUnmount(() => clearTimeout(closeTimer));
const navigate = () => {
    open.value = null;
    emit('navigate');
};
const anchor = (href) => !href.startsWith('/') || href === '/admin' ? 'a' : Link;
</script>

<template>
    <div :class="stacked ? 'flex flex-col items-stretch gap-1' : 'flex flex-wrap items-center gap-x-1 gap-y-1'">
        <template v-for="(item, index) in items" :key="index">
            <div
                v-if="item.groups"
                @pointerenter="!stacked && enter($event, index)"
                @pointerleave="!stacked && leave($event)"
                @focusout="!$event.currentTarget.contains($event.relatedTarget) && (open = null)"
                @keydown.esc="open = null"
            >
                <button
                    type="button"
                    :aria-expanded="open === index"
                    class="inline-flex min-h-11 items-center gap-1 px-2 py-2 uppercase hover:text-accent"
                    @click="open = open === index && (stacked || $event.pointerType !== 'mouse') ? null : index"
                >
                    {{ item.label }}
                    <ChevronDown class="size-3.5" />
                </button>
                <div
                    v-if="open === index"
                    @pointerenter="!stacked && enter($event, index)"
                    :class="[
                        'grid max-h-[65vh] gap-5 overflow-y-auto rounded-lg border border-border-subtle bg-white p-5 text-left text-ink shadow-lg normal-case tracking-normal',
                        stacked ? 'grid-cols-1 sm:grid-cols-2' : 'absolute inset-x-0 top-full z-40 mx-auto w-fit max-w-full',
                        !stacked && (item.groups.length > 2 ? 'grid-cols-3' : 'grid-cols-2'),
                    ]"
                >
                    <div v-for="group in item.groups" :key="group.title" class="min-w-36">
                        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-ink-muted">{{ group.title }}</p>
                        <ToolLink
                            :tool="child.tool"
                            v-for="child in group.links"
                            :key="child.href"
                            :href="child.href"
                            class="block py-1 text-[13px] font-medium hover:text-accent"
                            @click="navigate"
                        >{{ child.label }}</ToolLink>
                    </div>
                </div>
            </div>
            <component
                :is="item.tool ? ToolLink : anchor(item.href)"
                v-else
                :href="item.href"
                v-bind="item.tool ? { tool: item.tool } : item.logout ? { method: 'post', as: 'button' } : {}"
                :class="[
                    'inline-flex items-center rounded-lg text-left transition-colors',
                    compact ? 'py-0.5 pr-2' : 'min-h-11 px-2 py-2',
                    announcement ? 'font-semibold underline' : item.primary ? 'bg-accent px-4 font-semibold text-white hover:opacity-90' : 'hover:text-accent',
                ]"
                @click="navigate"
            >{{ item.label }}</component>
        </template>
    </div>
</template>
