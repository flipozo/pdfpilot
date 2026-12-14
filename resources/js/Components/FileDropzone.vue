<script setup>
import { ref } from 'vue';
import { UploadCloud } from '@lucide/vue';

const props = defineProps({
    accept: { type: String, default: '.pdf' },
    multiple: { type: Boolean, default: true },
    maxFiles: { type: Number, default: 10 },
    maxFileSizeMb: { type: Number, default: 20 },
    capture: { type: String, default: null },
    locked: { type: Boolean, default: false },
});

const emit = defineEmits(['files-selected', 'upgrade-required']);
const isDragging = ref(false);
const inputRef = ref(null);

const selectFiles = () => {
    if (props.locked) {
        emit('upgrade-required');
        return;
    }
    inputRef.value?.click();
};

const handleFiles = (fileList) => {
    if (!fileList?.length) return;
    if (props.locked) {
        emit('upgrade-required');
        return;
    }
    emit('files-selected', Array.from(fileList));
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
    <input
        v-if="!locked"
        ref="inputRef"
        type="file"
        hidden
        :accept="accept"
        :multiple="multiple"
        :capture="capture || undefined"
        @change="onChange"
    />
    <button
        type="button"
        :aria-haspopup="locked ? 'dialog' : undefined"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="onDrop"
        @click="selectFiles"
        :class="[
            'block w-full cursor-pointer rounded-2xl border-2 border-dashed p-10 sm:p-12 text-center transition-all focus:outline-none focus:ring-2 focus:ring-[#e5322d]',
            isDragging
                ? 'border-[#e5322d] bg-red-50/70 shadow-sm'
                : 'border-slate-300 hover:border-[#e5322d] bg-white',
        ]"
    >
        <span class="w-12 h-12 rounded-2xl bg-red-50 text-[#e5322d] mx-auto inline-flex items-center justify-center">
            <UploadCloud class="w-6 h-6" />
        </span>
        <span class="mt-4 block">
            <span class="pp-btn inline-flex items-center justify-center rounded-lg bg-[#e5322d] px-7 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-[#c8231e]">
                Select files
            </span>
        </span>
        <span class="mt-3 block text-sm font-medium text-slate-700">
            or drop files here
        </span>
        <span class="mt-1 block text-xs text-slate-500 pp-tabular">
            Up to {{ maxFiles }} file(s) &middot; Max {{ maxFileSizeMb }} MB each
        </span>
    </button>
</template>
