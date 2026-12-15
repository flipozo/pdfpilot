<script setup>
import { ref, onBeforeUnmount } from 'vue';
import { validateFiles } from '../composables/pdfFiles.js';

const props = defineProps({ file: File, maxMb: Number });
const canvas = ref(null);
const page = ref(1);
const total = ref(0);
const message = ref('');
const busy = ref(false);
let task, render, generation = 0;

function release() {
    generation++;
    render?.cancel();
    task?.destroy();
    task = render = null;
    if (canvas.value) canvas.value.width = canvas.value.height = 0;
    page.value = 1;
    total.value = 0;
    message.value = '';
    busy.value = false;
}

async function show(number) {
    const id = generation;
    busy.value = true;
    try {
        if (!task) {
            await validateFiles([props.file],['application/pdf'],props.maxMb);
            const {openPdf} = await import('../composables/pdfRender.js');
            const data = await props.file.arrayBuffer();
            if (generation !== id) return;
            task = openPdf(data);
        }
        const pdf = await task.promise;
        if (generation !== id) return;
        total.value = pdf.numPages;
        const current = await pdf.getPage(number);
        if (generation !== id) return;
        const view = current.getViewport({scale:1});
        const viewport = current.getViewport({scale:Math.min(440/view.width,540/view.height)});
        canvas.value.width = Math.ceil(viewport.width);
        canvas.value.height = Math.ceil(viewport.height);
        render = current.render({canvas:canvas.value,viewport});
        await render.promise;
        current.cleanup();
        if (generation === id) page.value = number;
    } catch {
        if (generation === id) {
            release();
            message.value = 'Preview unavailable. Check the file size and password protection.';
        }
    } finally {
        if (generation === id) busy.value = false;
    }
}
onBeforeUnmount(release);
</script>

<template>
    <details class="text-sm text-slate-600" @toggle="$event.target.open ? show(1) : release()">
        <summary class="cursor-pointer">Preview · {{ file.name }}</summary>
        <p v-if="message" role="alert">{{ message }}</p>
        <div v-else class="flex flex-col items-center gap-2 py-2">
            <canvas ref="canvas" class="max-w-full shadow-sm" style="max-height:270px" />
            <div class="flex items-center gap-4">
                <button type="button" :disabled="busy || page <= 1" class="disabled:opacity-40" @click="show(page-1)">Previous</button>
                <span>{{ busy ? 'Loading…' : page + ' / ' + total }}</span>
                <button type="button" :disabled="busy || page >= total" class="disabled:opacity-40" @click="show(page+1)">Next</button>
            </div>
        </div>
    </details>
</template>
