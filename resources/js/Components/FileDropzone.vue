<script setup>
import { ref } from 'vue';
import { UploadCloud } from '@lucide/vue';

const props = defineProps({
    accept: { type: String, default: '.pdf' },
    multiple: { type: Boolean, default: true },
    maxFiles: { type: Number, default: 10 },
    maxFileSizeMb: { type: Number, default: 20 },
    capture: { type: String, default: null },
});

const emit = defineEmits(['files-selected']);
const isDragging = ref(false);
const inputRef = ref(null);

const handleFiles = (fileList) => {
    const files = Array.from(fileList || []);
    if (files.length > 0) {
        emit('files-selected', files);
    }
};

const onDrop = (event) => {
    isDragging.value = false;
    handleFiles(event.dataTransfer?.files);
};

const onChange = (event) => {
    handleFiles(event.target.files);
    event.target.value = '';
};
</script>

<template>
    <div
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="onDrop"
        @click="inputRef?.click()"
        @keydown.enter.space.prevent="inputRef?.click()"
        role="button"
        tabindex="0"
        :class="[
            'cursor-pointer rounded-2xl border-2 border-dashed p-8 text-center transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500',
            isDragging
                ? 'border-blue-500 bg-blue-50/70'
                : 'border-neutral-300 hover:border-blue-400 bg-white',
        ]"
    >
        <input
            ref="inputRef"
            type="file"
            class="sr-only"
            :accept="accept"
            :multiple="multiple"
            :capture="capture || undefined"
            @change="onChange"
        />
        <UploadCloud class="w-10 h-10 mx-auto text-blue-600" />
        <p class="mt-3 text-sm font-semibold text-neutral-900">
            Drop files here or click to browse
        </p>
        <p class="mt-1 text-xs text-neutral-500">
            Up to {{ maxFiles }} file(s), max {{ maxFileSizeMb }} MB each
        </p>
    </div>
</template>
