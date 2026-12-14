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
            'cursor-pointer rounded-2xl border-2 border-dashed p-10 sm:p-12 text-center transition-all focus:outline-none focus:ring-2 focus:ring-[#e5322d]',
            isDragging
                ? 'border-[#e5322d] bg-red-50/70 shadow-sm'
                : 'border-slate-300 hover:border-[#e5322d] bg-white',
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
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#e5322d] mx-auto inline-flex items-center justify-center">
            <UploadCloud class="w-6 h-6" />
        </div>
        <div class="mt-4">
            <span class="pp-btn inline-flex items-center justify-center rounded-lg bg-[#e5322d] px-7 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-[#c8231e]">
                Select files
            </span>
        </div>
        <p class="mt-3 text-sm font-medium text-slate-700">
            or drop files here
        </p>
        <p class="mt-1 text-xs text-slate-500 pp-tabular">
            Up to {{ maxFiles }} file(s) &middot; Max {{ maxFileSizeMb }} MB each
        </p>
    </div>
</template>
