<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({ pdf: Object, number: Number });
const canvas = ref(null);
const visible = ref(false);
let observer;
onMounted(() => {
    observer = new IntersectionObserver(([entry]) => { visible.value = entry.isIntersecting; });
    observer.observe(canvas.value);
});
onBeforeUnmount(() => observer?.disconnect());

watch([visible, () => props.pdf], async ([shown, pdf], _, cleanup) => {
    if (!shown || !pdf) return;
    let stale = false, task;
    const node = canvas.value;
    cleanup(() => {
        stale = true;
        task?.cancel();
        node.width = node.height = 0;
    });
    try {
        const page = await pdf.getPage(props.number);
        if (stale) return;
        const view = page.getViewport({scale:1});
        const viewport = page.getViewport({scale:Math.min(240/view.width,340/view.height)});
        node.width = Math.ceil(viewport.width);
        node.height = Math.ceil(viewport.height);
        task = page.render({canvas:node,viewport});
        await task.promise;
        page.cleanup();
    } catch {
        // Page navigation stays available if a thumbnail cannot be rendered.
        if (!stale) node.width = node.height = 0;
    }
});
</script>

<template>
    <canvas ref="canvas" aria-hidden="true" class="block w-full bg-white shadow-md" />
</template>
