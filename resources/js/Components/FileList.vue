<script setup>
import { ArrowDown, ArrowUp, File as FileIcon, Trash2 } from '@lucide/vue';

const props = defineProps({
    files: { type: Array, required: true },
    reorderable: { type: Boolean, default: false },
});

const emit = defineEmits(['remove', 'move']);

const formatSize = (bytes) => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};
</script>

<template>
    <ul v-if="files.length > 0" class="space-y-2">
        <li
            v-for="(file, index) in files"
            :key="`${file.name}-${file.size}-${index}`"
            class="flex items-center justify-between gap-3 rounded-lg border border-neutral-200 bg-white px-4 py-3"
        >
            <div class="flex items-center gap-3 min-w-0">
                <FileIcon class="w-4 h-4 shrink-0 text-blue-600" />
                <div class="min-w-0">
                    <p class="text-sm font-medium text-neutral-900 truncate">
                        {{ file.name }}
                    </p>
                    <p class="text-xs text-neutral-500">
                        {{ formatSize(file.size) }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <template v-if="reorderable && files.length > 1">
                    <button
                        type="button"
                        :disabled="index === 0"
                        @click="emit('move', index, index - 1)"
                        aria-label="Move file up"
                        class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 disabled:opacity-30"
                    >
                        <ArrowUp class="w-4 h-4" />
                    </button>
                    <button
                        type="button"
                        :disabled="index === files.length - 1"
                        @click="emit('move', index, index + 1)"
                        aria-label="Move file down"
                        class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 disabled:opacity-30"
                    >
                        <ArrowDown class="w-4 h-4" />
                    </button>
                </template>
                <button
                    type="button"
                    @click="emit('remove', index)"
                    aria-label="Remove file"
                    class="p-1.5 rounded-lg text-red-600 hover:bg-red-50"
                >
                    <Trash2 class="w-4 h-4" />
                </button>
            </div>
        </li>
    </ul>
</template>
