<script setup>
import { computed, nextTick, onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import { MousePointer2, Type, Highlighter, Square, Eraser, Pencil, ImagePlus, Signature, Undo2, Redo2, Trash2, Minus, Plus, ChevronLeft, ChevronRight, Download, X, Lock, StickyNote, Stamp } from '@lucide/vue';
import { authorizeExport, canvasBlob, friendlyError, validateFiles } from '../composables/pdfFiles.js';
import FileDropzone from './FileDropzone.vue';

const props = defineProps({ locked: Boolean, maxMb: Number });
const emit = defineEmits(['upgrade-required']);
const tools = [
    ['Select', MousePointer2, 'Drag an annotation to move it. Use the size control to resize it.'],
    ['Text', Type, 'Enter your text, then click on the page to place it.'],
    ['Image', ImagePlus, 'Choose a PNG or JPEG, then click the page to place it.'],
    ['Signature', Signature, 'Sign on the page with your mouse, pen or finger.'],
    ['Stamp', Stamp, 'Enter a short label and click the page to stamp it.'],
    ['Box', Square, 'Drag across the area you want to outline.'],
    ['Draw', Pencil, 'Drag to draw a freehand line.'],
    ['Highlight', Highlighter, 'Drag over the area you want to highlight.'],
    ['Note', StickyNote, 'Enter a note and click the page to place it.'],
    ['Whiteout', Eraser, 'Drag to cover content with a white rectangle.'],
];
const mode = ref('Text');
const color = ref('#242436');
const size = ref(16);
const text = ref('');
const imageInput = ref(null);
const picture = shallowRef(null);
const pdf = shallowRef(null);
const source = shallowRef(null);
const page = ref(1);
const zoom = ref(100);
const base = ref(null);
const overlay = ref(null);
const busy = ref(false);
const error = ref('');
const marks = ref([]);
const selected = ref(null);
const undo = ref([]);
const redo = ref([]);
const pageMarks = computed(() => marks.value.filter(m => m.page === page.value));
const active = computed(() => pageMarks.value.find(m => m.id === selected.value));
const tool = computed(() => tools.find(t => t[0] === mode.value));
const hasText = kind => ['Text','Note','Stamp'].includes(kind);
const colors = ['#242436','#e5322d','#4651cc','#18805c','#ffcf29'];
const ready = ref(false);
const saving = ref(false);
const status = ref('');
let controller;
let gesture, original, loadingTask, renderTask, serial = 0;

function snapshot() {
    return marks.value.map(m => ({ ...m, points: m.points?.map(p => ({...p})) }));
}
function remember() {
    undo.value = [...undo.value.slice(-39), snapshot()];
    redo.value = [];
}
function restore(from, to) {
    if (!from.length) return;
    to.push(snapshot());
    marks.value = from.pop();
    selected.value = null;
}
function remove() {
    if (!active.value) return;
    remember();
    marks.value = marks.value.filter(m => m.id !== selected.value);
    selected.value = null;
}
function choose(kind) {
    mode.value = kind;
    selected.value = null;
    error.value = '';
    if (kind === 'Highlight') color.value = '#ffcf29';
    if (kind === 'Image' && pdf.value) imageInput.value.click();
}
async function load(files) {
    if (props.locked) return emit('upgrade-required');
    const file = files[0];
    if (file.size > props.maxMb * 1048576) {
        error.value = 'Choose a PDF within your plan’s file size limit.';
        return;
    }
    busy.value = true;
    error.value = '';
    try {
        await validateFiles([file], ['application/pdf'], props.maxMb);
        const { openPdf } = await import('../composables/pdfRender.js');
        original = file;
        loadingTask = openPdf(await file.arrayBuffer());
        pdf.value = await loadingTask.promise;
        source.value = file.name;
        await nextTick();
        await renderPage();
        ready.value = true;
    } catch {
        closeDocument();
        error.value = 'Unable to open this PDF. Choose an unlocked, valid PDF.';
    } finally {
        busy.value = false;
    }
}
async function renderPage() {
    busy.value = true;
    selected.value = null;
    gesture = null;
    const current = await pdf.value.getPage(page.value);
    const viewport = current.getViewport({scale: 1});
    const scale = Math.min(2, 4096 / Math.max(viewport.width, viewport.height));
    const view = current.getViewport({scale});
    for (const canvas of [base.value,overlay.value]) {
        canvas.width = Math.ceil(view.width);
        canvas.height = Math.ceil(view.height);
    }
    renderTask = current.render({ canvas: base.value, viewport: view });
    await renderTask.promise;
    current.cleanup();
    repaint();
    busy.value = false;
}
async function changePage(delta) {
    page.value += delta;
    try { await renderPage(); }
    catch { closeDocument(); error.value = 'Unable to render this page.'; }
}
function closeDocument() {
    ready.value = false;
    controller?.abort();
    renderTask?.cancel();
    for (const canvas of [base.value,overlay.value]) {
        if (canvas) canvas.width = canvas.height = 0;
    }
    loadingTask?.destroy();
    original = pdf.value = source.value = selected.value = picture.value = gesture = null;
    marks.value = [];
    undo.value = [];
    redo.value = [];
    page.value = 1;
    zoom.value = 100;
    text.value = '';
    busy.value = false;
}
onBeforeUnmount(closeDocument);
async function addImage(event) {
    const file = event.target.files[0];
    event.target.value = '';
    if (!file) return;
    const url = URL.createObjectURL(file);
    try {
        if (!['image/png','image/jpeg'].includes(file.type) || file.size > 10485760) throw Error();
        const image = new Image();
        image.src = url;
        await image.decode();
        picture.value = image;
        mode.value = 'Image';
    } catch { error.value = 'Choose a PNG or JPEG up to 10 MB.'; }
    finally { URL.revokeObjectURL(url); }
}
function paint(canvas, list, preview = false) {
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0,0,canvas.width,canvas.height);
    for (const m of list) {
        ctx.save();
        ctx.translate(m.x, m.y);
        ctx.scale(m.scale,m.scale);
        ctx.fillStyle = ctx.strokeStyle = m.color;
        ctx.lineWidth = m.weight;
        ctx.lineJoin = ctx.lineCap = 'round';
        if (m.image) ctx.drawImage(m.image,0,0,m.w,m.h);
        else if (m.points) {
            ctx.beginPath();
            for (const p of m.points) ctx.lineTo(p.x,p.y);
            ctx.stroke();
        } else if (hasText(m.kind)) {
            ctx.font = (m.kind === 'Stamp' ? 'bold ' : '') + m.font + 'px sans-serif';
            ctx.textBaseline = 'top';
            const w = ctx.measureText(m.label).width + 16;
            if (m.kind === 'Note') { ctx.fillStyle = '#fff1a4'; ctx.fillRect(0,0,w,m.h); }
            if (m.kind === 'Stamp') ctx.strokeRect(0,0,w,m.h);
            ctx.fillStyle = m.color;
            ctx.fillText(m.label,8,6);
        } else if (m.kind === 'Box') ctx.strokeRect(0,0,m.w,m.h);
        else {
            if (m.kind === 'Whiteout') ctx.fillStyle = '#fff';
            else ctx.globalAlpha = 0.38;
            ctx.fillRect(0,0,m.w,m.h);
        }
        ctx.restore();
        if (preview && m.id === selected.value && mode.value === 'Select') {
            const b = bounds(m);
            ctx.save();
            ctx.strokeStyle = '#5545f5';
            ctx.lineWidth = 2;
            ctx.setLineDash([8,5]);
            ctx.strokeRect(b.x-4,b.y-4,b.w+8,b.h+8);
            ctx.restore();
        }
    }
}
function bounds(m) {
    let w = m.w;
    if (hasText(m.kind)) {
        const ctx = overlay.value.getContext('2d');
        ctx.font = (m.kind === 'Stamp' ? 'bold ' : '') + m.font + 'px sans-serif';
        w = ctx.measureText(m.label).width + 16;
    }
    return {x:m.x,y:m.y,w:w*m.scale,h:m.h*m.scale};
}
function repaint() {
    if (overlay.value) paint(overlay.value,pageMarks.value,true);
}
watch([pageMarks, selected, mode], repaint, {deep:true});
function position(e) {
    const canvas = overlay.value;
    const rect = canvas.getBoundingClientRect();
    return { x: (e.clientX-rect.left)*canvas.width/rect.width, y:(e.clientY-rect.top)*canvas.height/rect.height };
}
function start(e) {
    if (busy.value || e.button !== 0 || gesture) return;
    error.value = '';
    const p = position(e);
    const kind = mode.value;
    if (kind === 'Select') {
        const hit = [...pageMarks.value].reverse().find(m => {
            const b = bounds(m);
            return p.x >= b.x-6 && p.x <= b.x+b.w+6 && p.y >= b.y-6 && p.y <= b.y+b.h+6;
        });
        selected.value = hit?.id;
        if (!hit) return;
        gesture = { p, x:hit.x, y:hit.y, moving:true };
    } else {
        if (hasText(kind) && !text.value.trim()) { error.value = 'Enter text in the toolbar first.'; return; }
        if (kind === 'Image' && !picture.value) { imageInput.value.click(); return; }
        remember();
        const image = kind === 'Image' ? picture.value : null;
        const w = image ? overlay.value.width * 0.25 : 0;
        const font = size.value * 2;
        const mark = { id:++serial, page:page.value, ...p, kind, color:color.value, scale:1, image, font,
            label:text.value, w, h:image ? w*image.height/image.width : font+14, weight:Math.max(2,size.value/4) };
        if (['Draw','Signature'].includes(kind)) mark.points = [{x:0,y:0}];
        marks.value.push(mark);
        selected.value = mark.id;
        if (image || hasText(kind)) { mode.value = 'Select'; return; }
        mark.h = 0;
        gesture = {p};
    }
    overlay.value.setPointerCapture(e.pointerId);
}
function move(e) {
    const m = active.value;
    if (!gesture || !m) return;
    const p = position(e);
    const dx = p.x-gesture.p.x, dy = p.y-gesture.p.y;
    if (gesture.moving) {
        if (!gesture.changed) remember();
        gesture.changed = true;
        m.x = gesture.x+dx;
        m.y = gesture.y+dy;
    } else if (m.points) {
        m.points.push({x:dx,y:dy});
    } else {
        m.x = Math.min(p.x,gesture.p.x);
        m.y = Math.min(p.y,gesture.p.y);
        m.w = Math.abs(dx);
        m.h = Math.abs(dy);
    }
}
function finish() {
    const m = active.value;
    if (!gesture || !m) { gesture = null; return; }
    if (!gesture.moving && m.points) {
        let left=0, top=0, right=0, bottom=0;
        for (const p of m.points) {
            left=Math.min(left,p.x); top=Math.min(top,p.y);
            right=Math.max(right,p.x); bottom=Math.max(bottom,p.y);
        }
        m.x+=left; m.y+=top; m.w=right-left; m.h=bottom-top;
        m.points=m.points.map(p=>({x:p.x-left,y:p.y-top}));
    }
    if (!gesture.moving && m.w+m.h < 3) { marks.value.pop(); undo.value.pop(); selected.value=null; }
    gesture = null;
}
async function save() {
    if (props.locked) return emit('upgrade-required');
    busy.value = true;
    error.value = '';
    controller = new AbortController();
    const { signal } = controller;
    saving.value = true;
    const canvas = document.createElement('canvas');
    try {
        const { runPdf } = await import('../composables/runPdf.js');
        const layers = [];
        const pages = new Set(marks.value.map(m => m.page));
        for (const n of pages) {
            signal.throwIfAborted();
            status.value = 'Preparing ' + (layers.length+1) + ' / ' + pages.size;
            const view = (await pdf.value.getPage(n)).getViewport({scale:1});
            const scale = Math.min(2,4096/Math.max(view.width, view.height));
            canvas.width = Math.ceil(view.width*scale);
            canvas.height = Math.ceil(view.height*scale);
            paint(canvas, marks.value.filter(m=>m.page===n));
            const [x,y] = view.convertToPdfPoint(0,view.height);
            const unit = Math.hypot(view.transform[0],view.transform[1]);
            layers.push({index:n-1,blob:await canvasBlob(canvas), rotation:view.rotation,
                box:{x,y,width:view.width/unit,height:view.height/unit}});
            canvas.width = canvas.height = 0;
        }
        status.value = 'Saving…';
        const output = await runPdf({slug:'edit-pdf',files:[original],layers},signal,
            (done,total)=>{ status.value = 'Saving ' + done + ' / ' + total; });
        signal.throwIfAborted();
        await authorizeExport('edit-pdf');
        signal.throwIfAborted();
        const url = URL.createObjectURL(output.blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = source.value.replace(/\.pdf$/i,'') + '-edited.pdf';
        link.click();
        setTimeout(()=>URL.revokeObjectURL(url),60000);
    } catch (err) {
        if (err.reason === 'upgrade_required') emit('upgrade-required');
        else if (!signal.aborted) error.value = friendlyError(err);
    } finally {
        canvas.width = canvas.height = 0;
        busy.value = saving.value = false;
        status.value = '';
    }
}
</script>

<template>
    <div class="editor overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm"
        @keydown.delete="!['INPUT','TEXTAREA'].includes($event.target.tagName) && remove()">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 text-sm">
            <span class="flex min-w-0 items-center gap-2 font-semibold">
                <Pencil class="size-5 text-orange-600" />
                <span class="truncate">{{ source || 'Edit PDF' }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                <Lock class="size-3.5" /> File stays on this device
            </span>
            <button v-if="pdf" :disabled="busy" @click="closeDocument"><X /> Close file</button>
        </div>
        <template v-if="ready">
        <div class="flex gap-1 overflow-x-auto px-3 py-2" role="toolbar" aria-label="Annotation tools">
            <button v-for="[name, icon] in tools" :key="name" class="min-w-16 flex-1 flex-col gap-1 py-2"
                :aria-pressed="mode === name" :disabled="busy" @click="choose(name)">
                <component :is="icon" />{{ name }}
            </button>
            <input ref="imageInput" type="file" hidden accept="image/jpeg,image/png" @change="addImage" />
        </div>
        <div class="flex flex-wrap items-center gap-2 border-y border-slate-200 px-4 py-2 text-xs">
            <template v-if="mode !== 'Select'">
                <input v-if="hasText(mode)" v-model="text" maxlength="300" :placeholder="'Enter ' + mode.toLowerCase()" class="min-w-0 rounded-lg border border-slate-300 p-2" />
                <template v-if="!['Whiteout','Image'].includes(mode)">
                    <button v-for="shade in colors" :key="shade" :aria-label="'Color ' + shade" class="swatch" :class="shade === color && 'ring-2 ring-slate-400 ring-offset-2'"
                        :style="{backgroundColor:shade}" @click="color = shade" />
                    <input v-model="color" type="color" aria-label="Custom color" class="size-7" />
                </template>
                <label v-if="hasText(mode) || ['Signature','Draw','Box'].includes(mode)" class="flex items-center gap-2">
                    {{ hasText(mode) ? 'Text size' : 'Stroke' }} <input v-model.number="size" type="range" min="6" max="64" class="w-24 accent-red-600" />{{ size }}
                </label>
            </template>
            <template v-else-if="active">
                <input v-if="hasText(active.kind)" v-model="active.label" aria-label="Edit annotation" class="rounded-lg border p-2" @focus="remember" />
                <label>Size <input v-model.number="active.scale" type="range" min="0.1" max="4" step="0.05" @pointerdown="remember" @keydown="remember" /></label>
            </template>
            <div class="ml-auto flex gap-1">
                <button :disabled="!undo.length || busy" @click="restore(undo,redo)"><Undo2 /> Undo</button>
                <button :disabled="!redo.length || busy" @click="restore(redo,undo)"><Redo2 /> Redo</button>
                <button :disabled="!active || busy" @click="remove"><Trash2 /> Delete</button>
            </div>
        </div>
        </template>
        <p v-if="error" class="bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>
        <div class="grid" :class="ready && 'lg:grid-cols-[minmax(0,1fr)_260px]'">
            <div class="min-w-0 bg-[#eeeef3]">
                <div v-if="!pdf" class="mx-auto max-w-xl px-4 py-12">
                    <p v-if="busy" role="status">Opening PDF…</p>
                    <FileDropzone v-else accept="application/pdf" :locked="locked" :multiple="false" :max-files="1" :max-file-size-mb="maxMb"
                        @files-selected="load" @upgrade-required="emit('upgrade-required')" />
                </div>
                <template v-else>
                    <div class="flex items-center justify-center gap-2 p-2 text-xs">
                        <button aria-label="Previous page" :disabled="busy || page === 1" @click="changePage(-1)"><ChevronLeft /></button>
                        Page {{ page }} of {{ pdf.numPages }}
                        <button aria-label="Next page" :disabled="busy || page === pdf.numPages" @click="changePage(1)"><ChevronRight /></button>
                        <button aria-label="Zoom out" :disabled="zoom <= 50" @click="zoom -= 25"><Minus /></button>
                        {{ zoom }}%
                        <button aria-label="Zoom in" :disabled="zoom >= 250" @click="zoom += 25"><Plus /></button>
                    </div>
                    <div class="max-h-[72vh] overflow-auto px-4 pb-5">
                        <div class="relative mx-auto bg-white shadow-md" :style="{width: zoom+'%'}">
                            <canvas ref="base" class="block w-full" />
                            <canvas ref="overlay" class="absolute inset-0 w-full touch-none" :class="mode === 'Select' ? 'cursor-move' : 'cursor-crosshair'"
                                @pointerdown="start" @pointermove="move" @pointerup="finish" @pointercancel="finish" @lostpointercapture="finish" />
                        </div>
                    </div>
                </template>
            </div>
            <aside v-if="ready" class="flex flex-col gap-4 border-l border-slate-200 p-5 text-sm text-slate-600">
                <h2 class="text-xl font-semibold text-slate-950">{{ mode }}</h2>
                <p>{{ pdf ? tool[2] : 'Choose a PDF to start. ' + tool[2] }}</p>
                <p class="rounded-lg bg-amber-50 p-3 text-xs leading-relaxed text-amber-900">Annotations sit above the original page. Whiteout only hides content visually. Never use it to remove sensitive data.</p>
                <div v-if="pdf" class="space-y-1">
                    <h3 class="font-semibold text-slate-900">On this page · {{ pageMarks.length }}</h3>
                    <button v-for="m in pageMarks" :key="m.id" class="w-full" :aria-pressed="selected === m.id"
                        @click="mode='Select'; selected=m.id">
                        <span class="truncate">{{ m.kind }} {{ hasText(m.kind) ? m.label : '' }}</span>
                    </button>
                </div>
                <button class="save mt-auto" :disabled="busy || !marks.length" @click="save">
                    <Download /> {{ status || (busy ? 'Working…' : 'Save PDF') }}
                </button>
                <button v-if="saving" @click="controller.abort()">Cancel</button>
            </aside>
        </div>
    </div>
</template>

<style scoped>
.editor button {display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:8px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer}
.editor button:hover:not(:disabled){background:#f1f2f7}
.editor button:disabled{opacity:.42;cursor:not-allowed}
.editor button[aria-pressed=true],.editor button.save{background:#d63630;color:white}
.editor button[aria-pressed=true]:hover:not(:disabled),.editor button.save:hover:not(:disabled){background:#b52923}
.editor button.save{padding:13px;font-size:15px}
.editor button.swatch{width:22px;height:22px;border-radius:50%}
.editor button svg{width:18px;height:18px}
</style>
