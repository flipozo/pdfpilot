<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    AlignLeft,
    Camera,
    Code,
    Crop,
    EyeOff,
    FileCode,
    FileImage,
    FileOutput,
    FilePlus,
    Files,
    FileText,
    FileType,
    FormInput,
    GitCompare,
    Hash,
    Image,
    ImageDown,
    Images,
    Layers,
    LayoutGrid,
    Lock,
    Minimize,
    Minimize2,
    Pencil,
    PenTool,
    Presentation,
    RefreshCw,
    RotateCw,
    Scaling,
    ScanText,
    Scissors,
    Sheet,
    Stamp,
    Table,
    Tags,
    Trash2,
    Unlock,
    Wrench,
} from '@lucide/vue';
import PlanBadge from '@/Components/PlanBadge.vue';

const ICON_MAP = {
    'align-left': AlignLeft,
    camera: Camera,
    code: Code,
    crop: Crop,
    'eye-off': EyeOff,
    'file-code': FileCode,
    'file-image': FileImage,
    'file-output': FileOutput,
    'file-plus': FilePlus,
    files: Files,
    'file-text': FileText,
    'file-type': FileType,
    'form-input': FormInput,
    'git-compare': GitCompare,
    hash: Hash,
    image: Image,
    'image-down': ImageDown,
    images: Images,
    layers: Layers,
    'layout-grid': LayoutGrid,
    lock: Lock,
    minimize: Minimize,
    'minimize-2': Minimize2,
    pencil: Pencil,
    'pen-tool': PenTool,
    presentation: Presentation,
    'refresh-cw': RefreshCw,
    'rotate-cw': RotateCw,
    scaling: Scaling,
    'scan-text': ScanText,
    scissors: Scissors,
    sheet: Sheet,
    stamp: Stamp,
    table: Table,
    tags: Tags,
    'trash-2': Trash2,
    unlock: Unlock,
    wrench: Wrench,
};

const props = defineProps({
    tool: { type: Object, required: true },
    userPlan: { type: String, default: 'guest' },
});

const emit = defineEmits(['upgrade-required']);

const isImageIcon = computed(() => {
    const icon = props.tool.icon || '';
    return icon.startsWith('http') || icon.startsWith('/') || icon.startsWith('data:');
});

const iconComponent = computed(() => ICON_MAP[props.tool.icon] || FileText);

const categoryColorClass = computed(() => {
    const map = {
        organize: 'bg-[#e5322d] text-white',
        optimize: 'bg-[#16a34a] text-white',
        convert: props.tool.slug.startsWith('pdf-to-') ? 'bg-[#f59e0b] text-white' : 'bg-[#2563eb] text-white',
        edit: 'bg-[#0891b2] text-white',
        security: 'bg-[#334155] text-white',
        image: 'bg-[#db2777] text-white',
    };
    return map[props.tool.category] || 'bg-[#e5322d] text-white';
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
            'group flex flex-col justify-between rounded-lg border p-5 focus:outline-none focus:ring-2 focus:ring-[#e5322d]',
            tool.enabled
                ? 'pp-card border-[#e6e6ee] bg-white hover:border-[#d1d1dc] hover:shadow-md'
                : 'border-[#e6e6ee] bg-slate-100/70 opacity-60 cursor-not-allowed',
        ]"
    >
        <div>
            <div class="flex items-start justify-between gap-2">
                <div
                    v-if="isImageIcon"
                    class="w-10 h-10 rounded-lg inline-flex items-center justify-center overflow-hidden transition-transform group-hover:scale-105"
                >
                    <img :src="tool.icon" :alt="tool.name" class="w-10 h-10 object-contain" />
                </div>
                <div
                    v-else
                    :class="['w-10 h-10 rounded-lg inline-flex items-center justify-center shadow-xs transition-transform group-hover:scale-105', categoryColorClass]"
                >
                    <component :is="iconComponent" class="w-5 h-5" />
                </div>
                <span
                    v-if="!tool.enabled"
                    class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-200 text-slate-600"
                >
                    Unavailable
                </span>
                <PlanBadge v-else-if="tool.tier === 'pro'" tier="pro" />
            </div>

            <h3 class="mt-4 text-[16px] font-semibold text-[#33333b] group-hover:text-[#e5322d] transition-colors">
                {{ tool.name }}
            </h3>
            <p class="mt-1.5 text-[13px] leading-[1.45] text-[#707078] line-clamp-2">
                {{ tool.description }}
            </p>
        </div>
    </Link>
</template>
