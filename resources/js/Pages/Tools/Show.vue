<script setup>
import { computed, defineAsyncComponent } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Info, Loader2, ShieldCheck } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import UpgradeDialog from '@/Components/UpgradeDialog.vue';
import { useToolForm } from '@/composables/useToolForm';
import FileDropzone from '@/Components/FileDropzone.vue';
import FileList from '@/Components/FileList.vue';
import ToolOptionsForm from '@/Components/ToolOptionsForm.vue';
import PlanBadge from '@/Components/PlanBadge.vue';

const props = defineProps({
    tool: { type: Object, required: true },
});

const page = usePage();
const PdfPreview = defineAsyncComponent(() => import('@/Components/PdfPreview.vue'));
const PdfEditor = defineAsyncComponent(() => import('@/Components/PdfEditor.vue'));
const isEditor = computed(() => props.tool.slug === 'edit-pdf');
const {
    local, serverMode, result, busy, progress, cancel, form, locked, upgradeOpen, planLimits, maxFiles, onFilesSelected, removeFile, moveFile, submit,
} = useToolForm(props);
const editorFile = computed(() => isEditor.value && !locked.value ? form.files[0] : null);
const hasSettings = computed(() => !isEditor.value && props.tool.options.length > 0);

function closeEditor(message) {
    form.files = [];
    form.clearErrors('files');
    if (message) form.setError('files', message);
}

const flashError = computed(() => page.props.flash?.error ?? null);

const acceptString = computed(() => (props.tool.accepted_mimes || []).join(','));

const canSubmit = computed(() => {
    if (busy.value || form.processing) return false;
    if (form.files.length < props.tool.min_files) return false;

    for (const opt of props.tool.options || []) {
        if (opt.required) {
            const val = form.options[opt.key];
            if (val === undefined || val === null || String(val).trim() === '') {
                return false;
            }
        }
    }

    return true;
});
</script>

<template>
    <Head :title="tool.name" />

    <PdfEditor
        v-if="editorFile"
        :file="editorFile"
        :locked="locked"
        :max-mb="planLimits.max_file_size_mb"
        @close="closeEditor"
        @upgrade-required="upgradeOpen = true"
    />
    <AppLayout v-else>
        <section class="mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6 max-w-5xl">
            <div class="space-y-3">
                <Link href="/" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-slate-900">
                    <ArrowLeft class="w-3.5 h-3.5" />
                    <span>All tools</span>
                </Link>

                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950">{{ tool.name }}</h1>
                            <PlanBadge :tier="tool.tier" />
                        </div>
                        <p class="text-sm sm:text-base text-slate-600">{{ tool.description }}</p>
                    </div>
                    <div class="inline-flex items-center gap-1.5 text-xs text-slate-500 bg-white border border-slate-200 rounded-lg px-3 py-1.5">
                        <ShieldCheck class="w-4 h-4 text-emerald-600" />
                        <span>{{ local ? 'Processed on your device' : 'Server processing' }}</span>
                    </div>
                </div>
            </div>

            <div
                v-if="tool.notice"
                class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
            >
                <Info class="w-4 h-4 mt-0.5 shrink-0" />
                <span>{{ tool.notice }}</span>
            </div>

            <div
                v-if="flashError"
                aria-live="polite"
                class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
            >
                {{ flashError }}
            </div>

            <form @submit.prevent="!isEditor && submit()" :class="hasSettings ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-6'">
                <div :class="hasSettings ? 'lg:col-span-7 space-y-4' : 'space-y-4'">
                    <FileDropzone
                        v-if="tool.max_files > 0"
                        :accept="acceptString"
                        :multiple="maxFiles > 1"
                        :max-files="maxFiles"
                        :max-file-size-mb="planLimits.max_file_size_mb"
                        :locked="locked"
                        @upgrade-required="upgradeOpen = true"
                        @files-selected="onFilesSelected"
                    />

                    <p v-if="form.errors.files" class="text-sm text-red-600" aria-live="polite">
                        {{ form.errors.files }}
                    </p>

                    <FileList
                        :files="form.files"
                        :reorderable="tool.reorderable"
                        @remove="removeFile"
                        @move="moveFile"
                    />

                    <template v-if="local && tool.accepted_mimes.includes('application/pdf') && tool.slug !== 'unlock-pdf'">
                        <PdfPreview v-for="file in form.files.filter(item => item.type === 'application/pdf')" :key="file.name + file.size + file.lastModified"
                            :file="file" :max-mb="planLimits.max_file_size_mb" />
                    </template>

                    <div v-if="form.progress" class="rounded-lg border border-slate-200 bg-white p-3 space-y-1.5">
                        <div class="flex justify-between text-xs font-medium text-slate-600 pp-tabular">
                            <span>Uploading...</span>
                            <span>{{ form.progress.percentage }}%</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-[#e6e6ee] overflow-hidden">
                            <div class="h-full bg-[#e5322d] transition-all" :style="{ width: `${form.progress.percentage}%` }" />
                        </div>
                    </div>
                </div>

                <div v-if="!isEditor" :class="hasSettings ? 'lg:col-span-5 space-y-4' : ''">
                    <div
                        v-if="hasSettings"
                        class="rounded-lg border border-slate-200 bg-white p-5 space-y-4"
                    >
                        <h2 class="text-sm font-semibold text-slate-900">Tool Settings</h2>
                        <p v-if="tool.slug === 'compare-pdf'" class="text-sm">Visual mode compares rendered pages at up to 72 DPI and 1,200 pixels per side. Text mode compares extracted characters.</p>
                        <template v-if="tool.slug === 'compress-pdf'">
                            <p class="text-sm">Local lossless compression optimizes PDF structure. Image quality stays unchanged. Already optimized files may not shrink.</p>
                            <label v-if="tool.server_compression" class="block text-sm">
                                <input v-model="serverMode" type="checkbox" /> Use server compression instead (uploads PDF and may reduce image quality)
                            </label>
                        </template>
                        <ToolOptionsForm v-if="tool.slug !== 'compress-pdf' || serverMode"
                            v-model="form.options"
                            :schema="tool.options"
                            :errors="form.errors"
                        />
                    </div>

                    <p v-if="tool.slug === 'pdf-to-markdown'" class="text-sm">Exports page headings and extracted text. Complex layout and tables may be lost.</p>
                    <button
                        type="submit"
                        :disabled="!canSubmit"
                        class="pp-btn w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#e5322d] px-6 py-3.5 text-sm font-semibold text-white hover:bg-[#c8231e] disabled:opacity-50 disabled:cursor-not-allowed shadow-xs focus:outline-none focus:ring-2 focus:ring-[#e5322d]"
                    >
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        <span>{{ busy || form.processing ? 'Processing...' : `Process ${tool.name}` }}</span>
                    </button>
                </div>
                <div v-if="busy || result" class="col-span-full flex items-center justify-between gap-3 rounded-lg border bg-white p-4 text-sm" role="status">
                    <template v-if="busy">
                        <span>Processing on device… {{ progress }}</span>
                        <button type="button" class="font-semibold" @click="cancel">Cancel</button>
                    </template>
                    <template v-else>
                        <a :href="result.url" :download="result.name" class="font-semibold text-blue-700 underline">Download {{ result.name }}</a>
                        <span>{{ Math.ceil(result.size / 1024) }} KB</span>
                    </template>
                </div>
            </form>
        </section>
    </AppLayout>
    <UpgradeDialog v-model:open="upgradeOpen" :title="tool.name + ' is a Pro tool'" />
</template>
