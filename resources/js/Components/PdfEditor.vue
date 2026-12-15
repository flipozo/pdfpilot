<script setup>
import { computed, nextTick, onMounted, onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import { TextCursorInput, Info, FilePlus, ArrowRight, ZoomIn, ZoomOut, MousePointer2, Type, Highlighter, Square, Eraser, Pencil, ImagePlus, Signature, Undo2, Redo2, Trash2, Minus, Plus, X, StickyNote, Stamp } from '@lucide/vue';
import PdfThumbnail from './PdfThumbnail.vue';
import { FileError, authorizeExport, canvasBlob, friendlyError, validateFiles } from '../composables/pdfFiles.js';

const props = defineProps({ file: { type: File, required: true }, locked: Boolean, maxMb: Number });
const emit = defineEmits(['upgrade-required', 'close']);
const tools = [
    ['Select', MousePointer2, 'Choose a tool above, then click on the page. Use Edit text to change existing words or Text to add new ones.'],
    ['Edit text', TextCursorInput, 'Click a highlighted line to edit it. Press Enter to apply or Escape to cancel.'],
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
const mode = ref('Select');
const color = ref('#242436');
const size = ref(16);
const text = ref('');
const imageInput = ref(null);
const picture = shallowRef(null);
const pdf = shallowRef(null);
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
let gesture, loadingTask, renderTask, serial = 0;

const documentFile = shallowRef(props.file);
const changed = computed(() => marks.value.length || documentFile.value !== props.file);
const targets = shallowRef([]);
const editing = shallowRef(null);
const replacement = ref('');
const replacementInput = ref(null);
const fallbackFont = ref('sans-serif');
const textChanges = shallowRef([]);
const pageChanges = computed(() => textChanges.value.filter(change => change.page === page.value));
const addInput = ref(null);
const stage = ref(null);
const isEditingText = computed(() => mode.value === 'Edit text');
const normalized = value => value.trim().replace(/\s+/g,' ');
const visual = computed(() => !editing.value?.run || /[^\x20-\x7e\xa0-\xff]/.test(replacement.value));

async function runJob(job) {
    const { runPdf } = await import('../composables/runPdf.js');
    controller = new AbortController();
    return runPdf({files:[documentFile.value], ...job},controller.signal,()=>{});
}

async function findText() {
    busy.value = true;
    targets.value = [];
    try {
        const current = await pdf.value.getPage(page.value);
        const view = current.getViewport({scale:1});
        const content = await current.getTextContent({disableNormalization:true});
        const {runs} = await runJob({slug:'inspect-text',options:{page:page.value}}).catch(()=>({runs:[]}));
        const positions = new Map();
        for (const run of runs) {
            const key = run.x.toFixed(2)+'/'+run.y.toFixed(2);
            positions.set(key,positions.has(key) ? null : run);
        }
        const found = [];
        for (const item of content.items) {
            if (!item.str?.trim() || !item.width || !item.height) continue;
            const [a,b,c,d,x,y] = item.transform;
            if (Math.abs(b)>0.01 || Math.abs(c)>0.01 || a<=0 || d<=0 || view.rotation) continue;
            const candidate = positions.get(x.toFixed(2)+'/'+y.toFixed(2));
            const run = candidate && normalized(candidate.original) === normalized(item.str) &&
                Math.abs(candidate.size-d)<0.05 ? candidate : null;
            const ascent = content.styles[item.fontName]?.ascent || 0.82;
            const [left,top] = view.convertToViewportPoint(x,y+ascent*d);
            const w = item.width * view.scale / view.width;
            const h = d * view.scale / view.height;
            found.push({run, original:run?.original ?? item.str, x:left/view.width,y:top/view.height,w,h,ascent,
                style:{left:left/view.width*100+'%',top:top/view.height*100+'%',width:w*100+'%',height:h*100+'%'}});
        }
        targets.value = found;
        if (!found.length) error.value = 'No horizontal text detected. Use Text to add a label or Whiteout for a visual correction.';
    } catch (err) { error.value = friendlyError(err); }
    finally { busy.value = false; }
}

async function beginEdit(target) {
    if (busy.value || editing.value) return;
    error.value = '';
    editing.value = target;
    replacement.value = target.original;
    fallbackFont.value = target.run?.font.startsWith('Times') ? 'serif' : 'sans-serif';
    await nextTick();
    replacementInput.value?.focus();
    replacementInput.value?.select();
}

async function switchDocument(file, number) {
    const {openPdf} = await import('../composables/pdfRender.js');
    const task = openPdf(await file.arrayBuffer());
    const previous = loadingTask;
    try {
        const next = await task.promise;
        if (disposed) return task.destroy();
        loadingTask = task;
        pdf.value = next;
        documentFile.value = file;
        page.value = Math.min(number,next.numPages);
        await nextTick();
        await renderPage();
        await previous.destroy();
    } catch (err) {
        if (loadingTask === task) emit('close','Could not render the updated document.');
        await task.destroy();
        throw err;
    }
}

async function applyEdit() {
    const target = editing.value;
    if (!target || busy.value) return;
    if (replacement.value === target.original) { editing.value = null; return; }
    busy.value = true;
    error.value = '';
    try {
        if (visual.value) {
            const {width,height} = overlay.value;
            remember();
            marks.value.push({id:++serial,kind:'Correction',page:page.value,label:replacement.value,family:fallbackFont.value,
                x:target.x*width,y:target.y*height,w:target.w*width,h:target.h*height,ascent:target.ascent,scale:1});
            repaint();
        } else {
            const {id,original,page:number} = target.run;
            const output = await runJob({slug:'edit-pdf',layers:[],edits:[{id,original,page:number,value:replacement.value}]});
            remember();
            await switchDocument(output.blob,page.value);
            const change = {page:number,x:target.run.x,y:target.run.y,value:replacement.value};
            textChanges.value = [...textChanges.value.filter(entry =>
                entry.page !== number || entry.x !== change.x || entry.y !== change.y),change];
        }
        editing.value = null;
        await choose('Select');
    } catch (err) { error.value = friendlyError(err); }
    finally { busy.value = false; }
}

async function append(files = []) {
    if (busy.value || editing.value) return;
    busy.value = true;
    error.value = '';
    try {
        await validateFiles(files,['application/pdf'],props.maxMb);
        const inputs = [documentFile.value,...files];
        if (inputs.reduce((sum,f)=>sum+f.size,0)>160*1048576) throw new FileError('Choose a smaller batch of PDFs.');
        const output = await runJob({slug:'append-pages',files:inputs});
        remember();
        mode.value = 'Select';
        await switchDocument(output.blob,pdf.value.numPages+1);
        if (stage.value) stage.value.scrollTop = 0;
    } catch (err) { error.value = friendlyError(err); }
    finally { busy.value = false; }
}

function closeFile() {
    if (!(changed.value || editing.value) || window.confirm('Close this PDF and discard your unsaved edits?')) emit('close');
}

function snapshot() {
    return { file:documentFile.value, changes:textChanges.value, number:page.value, marks:marks.value.map(m => ({ ...m, points: m.points?.map(p => ({...p})) })) };
}
function remember() {
    undo.value = [...undo.value.slice(-39), snapshot()];
    const files = new Set();
    let bytes = 0;
    for (let i=undo.value.length-1;i>=0;i--) {
        const file = undo.value[i].file;
        if (!files.has(file)) bytes += file.size;
        files.add(file);
        if (bytes > 96000000 && i < undo.value.length-1) { undo.value.splice(0,i+1); break; }
    }
    redo.value = [];
}
async function restore(from, to) {
    if (!from.length || busy.value || editing.value) return;
    const state = from[from.length-1];
    const previous = snapshot();
    busy.value = true;
    try {
        mode.value = 'Select';
        if (state.file !== documentFile.value) await switchDocument(state.file,state.number);
        else if (state.number !== page.value) await changePage(state.number-page.value);
        to.push(previous);
        textChanges.value = state.changes;
        marks.value = from.pop().marks;
        selected.value = null;
        repaint();
    } catch (err) { error.value = friendlyError(err); }
    finally { busy.value = false; }
}
function remove() {
    if (!active.value || busy.value || editing.value) return;
    remember();
    marks.value = marks.value.filter(m => m.id !== selected.value);
    selected.value = null;
}
async function choose(kind) {
    if (editing.value) return;
    mode.value = kind;
    selected.value = null;
    error.value = '';
    if (kind === 'Edit text') return findText();
    if (kind === 'Highlight') color.value = '#ffcf29';
    if (kind === 'Image' && pdf.value) imageInput.value.click();
}
let disposed = false;
onMounted(async () => {
    const file = props.file;
    busy.value = true;
    error.value = '';
    try {
        await validateFiles([file], ['application/pdf'], props.maxMb);
        const { openPdf } = await import('../composables/pdfRender.js');
        const data = await file.arrayBuffer();
        if (disposed) return;
        loadingTask = openPdf(data);
        pdf.value = await loadingTask.promise;
        await nextTick();
        await renderPage();
        ready.value = true;
    } catch {
        if (!disposed) emit('close', file.size > props.maxMb * 1048576
            ? 'Choose a PDF within your plan’s file size limit.'
            : 'Unable to open this PDF. Choose an unlocked, valid PDF.');
    } finally {
        busy.value = false;
    }
});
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
    if (busy.value || editing.value || !delta) return;
    error.value = '';
    page.value += delta;
    if (stage.value) stage.value.scrollTop = 0;
    try { await renderPage(); if (isEditingText.value) await findText(); }
    catch { if (!disposed) emit('close', 'Unable to render this page.'); }
}
onBeforeUnmount(() => {
    disposed = true;
    ready.value = false;
    controller?.abort();
    renderTask?.cancel();
    renderTask = null;
    for (const canvas of [base.value,overlay.value]) {
        if (canvas) canvas.width = canvas.height = 0;
    }
    loadingTask?.destroy();
    loadingTask = null;
});
async function addImage(event) {
    const file = event.target.files[0];
    event.target.value = '';
    if (!file) return;
    const url = URL.createObjectURL(file);
    try {
        if (!['image/png','image/jpeg'].includes(file.type) || file.size > 10485760) throw Error();
        await validateFiles([file], ['image/png','image/jpeg'], 10);
        const image = new Image();
        image.src = url;
        await image.decode();
        picture.value = image;
        mode.value = 'Image';
    } catch { error.value = 'Choose a PNG or JPEG up to 10 MB. PNGs must be 16 megapixels or smaller.'; }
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
        if (m.kind === 'Correction') {
            ctx.fillStyle = 'white';
            ctx.fillRect(0,0,m.w,m.h);
            ctx.fillStyle = '#111';
            ctx.font = m.h+'px '+m.family;
            ctx.fillText(m.label,0,m.ascent*m.h);
        } else if (m.image) ctx.drawImage(m.image,0,0,m.w,m.h);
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
    if (isEditingText.value || busy.value || e.button !== 0 || gesture) return;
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
        const output = !layers.length ? {blob:documentFile.value} : await runPdf({slug:'edit-pdf',files:[documentFile.value],layers},signal,
            (done,total)=>{ status.value = 'Saving ' + done + ' / ' + total; });
        signal.throwIfAborted();
        await authorizeExport('edit-pdf');
        signal.throwIfAborted();
        const url = URL.createObjectURL(output.blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = props.file.name.replace(/\.pdf$/i,'') + '-edited.pdf';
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
    <div v-if="!ready" class="grid h-dvh place-items-center" role="status">Opening PDF…</div>
    <main v-show="ready" class="editor" @keydown.delete="!['INPUT','TEXTAREA'].includes($event.target.tagName) && remove()">
        <header class="flex items-center gap-2 border-b px-3 py-2 sm:gap-4 sm:px-6">
            <button aria-label="Close file" :disabled="busy" @click="closeFile"><X /></button>
            <div class="min-w-0 flex-1">
                <h1 class="font-semibold text-slate-950">Edit PDF</h1>
                <p class="truncate text-xs">{{ file.name }}</p>
            </div>
            <div class="pill">
                <button aria-label="Undo" :disabled="!undo.length || busy || !!editing" @click="restore(undo,redo)"><Undo2 /></button>
                <button aria-label="Redo" :disabled="!redo.length || busy || !!editing" @click="restore(redo,undo)"><Redo2 /></button>
            </div>
            <div class="pill">
                <button aria-label="Zoom out" :disabled="zoom <= 50" @click="zoom -= 25"><ZoomOut /></button>
                <span class="min-w-10 text-center text-sm">{{ zoom }}%</span>
                <button aria-label="Zoom in" :disabled="zoom >= 250" @click="zoom += 25"><ZoomIn /></button>
            </div>
        </header>
        <nav class="tools" role="toolbar" aria-label="PDF tools">
            <button v-for="[name, icon] in tools" :key="name" :aria-pressed="mode === name"
                :disabled="busy || !!editing" @click="choose(name)">
                <component :is="icon" />{{ name }}
            </button>
            <input ref="imageInput" type="file" hidden accept="image/jpeg,image/png" @change="addImage" />
        </nav>
        <p v-if="error" role="alert" class="bg-red-50 px-4 py-2 text-sm text-red-700">{{ error }}</p>
        <div v-if="pdf" class="workspace">
            <nav aria-label="Pages" class="pages">
                <button v-for="n in pdf.numPages" :key="n" class="thumb" :aria-current="n === page ? 'page' : undefined"
                    :disabled="busy || !!editing" @click="changePage(n-page)">
                    <PdfThumbnail :pdf="pdf" :number="n" />
                    <span>{{ n }}</span>
                </button>
                <button class="append" :disabled="busy || !!editing" @click="append()"><Plus /> Blank page</button>
                <button class="append" :disabled="busy || !!editing" @click="addInput.click()"><FilePlus /> Add files</button>
                <input ref="addInput" hidden type="file" multiple accept="application/pdf"
                    @change="$event.target.files.length && append(Array.from($event.target.files)); $event.target.value = ''" />
            </nav>
            <div ref="stage" class="stage">
                <div class="paper" :style="{width:zoom+'%'}">
                    <canvas ref="base" class="block w-full" />
                    <canvas ref="overlay" class="absolute inset-0 w-full" :class="mode === 'Select' ? 'cursor-move' : 'touch-none cursor-crosshair'"
                        @pointerdown="start" @pointermove="move" @pointerup="finish" @pointercancel="finish" @lostpointercapture="finish" />
                    <div v-if="isEditingText" class="absolute inset-0">
                        <button v-for="(target,index) in targets" :key="index" :style="target.style"
                            class="target" :aria-label="'Edit '+target.original" :aria-pressed="editing === target"
                            :disabled="busy || !!editing" @click="beginEdit(target)" />
                    </div>
                </div>
            </div>
            <aside class="panel">
                <div class="panel-body">
                    <h2>{{ mode === 'Select' ? 'Edit PDF' : mode }}</h2>
                    <div class="hint"><Info class="shrink-0" /><span>{{ tool[2] }}</span></div>
                    <form v-if="editing" class="space-y-3" @submit.prevent="applyEdit">
                        <label class="block font-semibold" for="replacement">Replacement text</label>
                        <input id="replacement" ref="replacementInput" v-model="replacement" maxlength="1000"
                            class="w-full rounded-lg border p-2" :disabled="busy" @keydown.esc="editing=null" />
                        <label v-if="visual" class="block">Replacement font
                            <select v-model="fallbackFont" class="mt-1 w-full rounded-lg border bg-white p-2">
                                <option value="sans-serif">Sans serif</option>
                                <option value="serif">Serif</option>
                                <option value="monospace">Monospace</option>
                            </select>
                        </label>
                        <p v-if="visual" class="rounded-lg bg-amber-50 p-3 text-amber-900">
                            Visual correction only. A white background and your chosen font will cover this line. The original text stays searchable.
                        </p>
                        <p v-else>{{ editing.run.font }} · {{ Math.round(editing.run.size*10)/10 }} pt. Longer text may overlap nearby content.</p>
                        <button class="primary" :disabled="busy" type="submit">{{ visual ? 'Apply visual correction' : 'Replace text' }}</button>
                        <button type="button" :disabled="busy" @click="editing=null">Cancel</button>
                    </form>
                    <template v-else-if="isEditingText">
                        <p>{{ busy ? 'Finding text…' : targets.length + ' text areas on this page' }}</p>
                        <p>Text editing is not secure redaction.</p>
                    </template>
                    <template v-else-if="mode !== 'Select'">
                        <input v-if="hasText(mode)" v-model="text" maxlength="300" :placeholder="'Enter ' + mode.toLowerCase()"
                            class="w-full rounded-lg border p-2" />
                        <div v-if="!['Whiteout','Image'].includes(mode)" class="flex flex-wrap items-center gap-2">
                            <button v-for="shade in colors" :key="shade" :aria-label="'Color ' + shade"
                                class="swatch" :class="shade === color && 'ring-2 ring-slate-400 ring-offset-2'"
                                :style="{backgroundColor:shade}" @click="color = shade" />
                            <input v-model="color" type="color" aria-label="Custom color" class="size-7" />
                        </div>
                        <label v-if="hasText(mode) || ['Signature','Draw','Box'].includes(mode)" class="flex items-center gap-2">
                            {{ hasText(mode) ? 'Text size' : 'Stroke' }}
                            <input v-model.number="size" type="range" min="6" max="64" class="min-w-0 flex-1 accent-red-600" />{{ size }}
                        </label>
                        <p v-if="mode === 'Whiteout'" class="text-amber-900">Whiteout only hides content visually. Do not use it for sensitive data.</p>
                    </template>
                    <template v-else-if="active">
                        <input v-if="hasText(active.kind) || active.kind === 'Correction'" v-model="active.label" aria-label="Edit annotation"
                            class="w-full rounded-lg border p-2" @focus="remember" />
                        <label class="flex items-center gap-2">Size <input v-model.number="active.scale" type="range" min="0.1" max="4" step="0.05"
                            class="min-w-0 flex-1" @pointerdown="remember" @keydown="remember" /></label>
                        <button @click="remove"><Trash2 /> Delete</button>
                    </template>
                    <h3 class="font-semibold text-slate-950">On this page</h3>
                    <p v-if="!pageMarks.length && !pageChanges.length" class="text-slate-500">Nothing added to this page yet.</p>
                    <div v-for="change in pageChanges" :key="change.x+'-'+change.y" class="flex items-center gap-2 rounded-lg border px-3 py-2">
                        <TextCursorInput /><span class="truncate">{{ change.value || 'Text removed' }}</span>
                    </div>
                    <button v-for="m in pageMarks" :key="m.id" class="entry" :aria-pressed="selected === m.id"
                        :disabled="busy || !!editing" @click="mode='Select'; selected=m.id">
                        <component :is="tools.find(t=>t[0]===m.kind)?.[1] || Type" />
                        <span class="truncate">{{ m.label && (hasText(m.kind) || m.kind==='Correction') ? m.label : m.kind }}</span>
                    </button>
                </div>
                <footer>
                    <button v-if="saving" @click="controller.abort()">Cancel</button>
                    <button class="primary save" :disabled="busy || !changed || !!editing" @click="save">
                        {{ status || (busy ? 'Working…' : 'Save PDF') }} <ArrowRight />
                    </button>
                </footer>
            </aside>
        </div>
    </main>
</template>

<style scoped>
.editor {--line:#e6e5f0;--accent:#be4b28;display:flex;flex-direction:column;height:100dvh;background:white;color:#50516b;font-size:14px;overflow:hidden}
.editor * {border-color:var(--line)}
.editor button {display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:8px;border-radius:999px;cursor:pointer}
.editor button:hover:not(:disabled) {background:#f3f3fa}
.editor button:disabled {opacity:.42;cursor:default}
.editor button:focus-visible {outline:2px solid #5855d7;outline-offset:2px}
.editor svg {width:19px;height:19px;flex-shrink:0}
.pill {display:flex;align-items:center;gap:6px;background:#f7f6fb;border-radius:999px;padding:5px}
.tools {display:flex;justify-content:safe center;gap:3px;overflow-x:auto;padding:7px 12px;border-bottom:1px solid var(--line);flex-shrink:0}
.tools button {flex-direction:column;min-width:68px;gap:2px;font-size:12px;line-height:15px;white-space:nowrap}
.editor .tools button[aria-pressed=true],.editor button.primary {color:white;background:var(--accent);box-shadow:0 6px 16px #bd4a2829}
.editor button.primary:hover:not(:disabled) {background:#a93e20}
.workspace {display:grid;flex:1;min-height:0;grid-template-columns:clamp(136px,12.2vw,190px) minmax(0,1fr) clamp(290px,25vw,380px);grid-template-rows:minmax(0,1fr)}
.pages {display:flex;flex-direction:column;align-items:center;gap:12px;border-right:1px solid var(--line);overflow:auto;padding:18px 12px}
.pages .thumb {flex-direction:column;width:85%;gap:10px;font-size:12px;border-radius:8px}
.thumb[aria-current=page] canvas {outline:2px solid var(--accent);outline-offset:3px}
.pages .append {width:100%;border:1.5px dashed var(--line);font-size:12px;white-space:nowrap}
.stage {overflow:auto;background:#f8f7fa;padding:32px 5%;overscroll-behavior:contain}
.paper {margin:auto;position:relative;background:white;box-shadow:0 0 0 1px #e3e3e9,0 12px 40px #28203916}
.editor .target {position:absolute;display:block;cursor:text;padding:0;border-radius:2px;outline:1px dashed #655bd855;background:#6255ed08}
.editor .target:hover:not(:disabled),.editor .target[aria-pressed=true] {background:#655bd82b;outline:1px solid #655bd8;opacity:1}
.panel {display:flex;min-height:0;flex-direction:column;border-left:1px solid var(--line)}
.panel-body {flex:1;min-height:0;overflow:auto;padding:20px}
.panel-body>*+* {margin-top:16px}
.panel h2 {font-weight:700;color:#10152c;font-size:18px;border-bottom:1px solid var(--line);margin:-4px -20px 20px;padding:0 20px 16px}
.hint {display:flex;gap:10px;border-radius:8px;background:#f1f3ff;border:1px solid #d8ddff;padding:14px;line-height:1.5;color:#242748}
.hint svg {color:#6473df}
.panel .entry {width:100%;justify-content:flex-start;padding:9px 14px;border:1px solid var(--line);margin-top:6px}
.entry[aria-pressed=true] {background:#fff2eb}
.editor .swatch {width:22px;height:22px}
.panel footer {display:flex;align-items:center;border-top:1px solid var(--line);padding:16px 20px}
.panel .save {width:100%;font-size:16px;font-weight:600;padding:15px}
.panel .save:disabled {opacity:.75}
@media(max-width:900px) {
    .workspace {grid-template-columns:minmax(0,1fr) 260px;grid-template-rows:74px minmax(0,1fr)}
    .pages {grid-column:1/-1;border-bottom:1px solid var(--line);flex-direction:row;padding:5px 12px}
    .pages .thumb {width:auto;flex-direction:row}
    .thumb canvas {width:32px;max-height:48px}
    .pages .append {width:auto;flex-shrink:0}
    .stage {padding:16px}
}
@media(max-width:680px) {
    .workspace {grid-template-columns:minmax(0,1fr);grid-template-rows:62px minmax(0,1fr) min(31dvh,240px)}
    .panel {border-top:1px solid var(--line)}
    .panel-body,.panel footer {padding:10px 14px}
    .panel h2 {display:none}
    .panel .save {font-size:14px;padding:9px}
    .panel-body>*+* {margin-top:8px}
    .pill {gap:0;padding:0}
    .editor header button {padding:6px}
    .tools {justify-content:flex-start}
}
</style>
