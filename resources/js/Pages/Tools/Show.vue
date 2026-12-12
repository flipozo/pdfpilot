<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Info, Loader2, ShieldCheck } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import FileDropzone from '@/Components/FileDropzone.vue';
import FileList from '@/Components/FileList.vue';
import ToolOptionsForm from '@/Components/ToolOptionsForm.vue';
import PlanBadge from '@/Components/PlanBadge.vue';
import UpgradeDialog from '@/Components/UpgradeDialog.vue';

const props = defineProps({
    tool: { type: Object, required: true },
});

const page = usePage();
const planLimits = computed(() => page.props.planLimits ?? { max_file_size_mb: 10, max_files_per_job: 3 });
const userPlan = computed(() => page.props.plan ?? 'guest');
const flashError = computed(() => page.props.flash?.error ?? null);
const quotaReason = computed(() => page.props.flash?.quota_reason ?? null);

const initialOptions = {};
for (const opt of props.tool.options || []) {
    initialOptions[opt.key] = opt.default ?? '';
}

const form = useForm({
    files: [],
    options: initialOptions,
});

const upgradeOpen = ref(false);

watch(quotaReason, (reason) => {
    if (reason === 'upgrade_required') {
        upgradeOpen.value = true;
    }
});

const maxFiles = computed(() => Math.min(props.tool.max_files, planLimits.value.max_files_per_job));
const acceptString = computed(() => (props.tool.accepted_mimes || []).join(','));

const canSubmit = computed(() => {
    if (form.processing) return false;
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

const onFilesSelected = (incoming) => {
    const combined = [...form.files, ...incoming].slice(0, maxFiles.value);
    form.files = combined;
};

const removeFile = (index) => {
    form.files = form.files.filter((_, i) => i !== index);
};

const moveFile = (from, to) => {
    const copy = [...form.files];
    const [item] = copy.splice(from, 1);
    copy.splice(to, 0, item);
    form.files = copy;
};

const submit = () => {
    if (props.tool.tier === 'pro' && userPlan.value !== 'pro') {
        upgradeOpen.value = true;
        return;
    }

    form.post(`/tools/${props.tool.slug}`, {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="tool.name" />

    <AppLayout>
        <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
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
                        <span>Auto-purged after processing</span>
                    </div>
                </div>
            </div>

            <div
                v-if="tool.notice"
                class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
            >
                <Info class="w-4 h-4 mt-0.5 shrink-0" />
                <span>{{ tool.notice }}</span>
            </div>

            <div
                v-if="flashError"
                aria-live="polite"
                class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
            >
                {{ flashError }}
            </div>

            <form @submit.prevent="submit" :class="tool.options.length > 0 ? 'grid lg:grid-cols-12 gap-6 items-start' : 'space-y-6'">
                <div :class="tool.options.length > 0 ? 'lg:col-span-7 space-y-4' : 'space-y-4'">
                    <FileDropzone
                        v-if="tool.max_files > 0"
                        :accept="acceptString"
                        :multiple="maxFiles > 1"
                        :max-files="maxFiles"
                        :max-file-size-mb="planLimits.max_file_size_mb"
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

                    <div v-if="form.progress" class="rounded-xl border border-slate-200 bg-white p-3 space-y-1.5">
                        <div class="flex justify-between text-xs font-medium text-slate-600 pp-tabular">
                            <span>Uploading...</span>
                            <span>{{ form.progress.percentage }}%</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-[#e6e6ee] overflow-hidden">
                            <div class="h-full bg-[#e5322d] transition-all" :style="{ width: `${form.progress.percentage}%` }" />
                        </div>
                    </div>
                </div>

                <div :class="tool.options.length > 0 ? 'lg:col-span-5 space-y-4' : ''">
                    <div
                        v-if="tool.options.length > 0"
                        class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4"
                    >
                        <h2 class="text-sm font-semibold text-slate-900">Tool Settings</h2>
                        <ToolOptionsForm
                            v-model="form.options"
                            :schema="tool.options"
                            :errors="form.errors"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="!canSubmit"
                        class="pp-btn w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#e5322d] px-6 py-3.5 text-sm font-semibold text-white hover:bg-[#c8231e] disabled:opacity-50 disabled:cursor-not-allowed shadow-xs focus:outline-none focus:ring-2 focus:ring-[#e5322d]"
                    >
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        <span>{{ form.processing ? 'Processing...' : `Process ${tool.name}` }}</span>
                    </button>
                </div>
            </form>
        </section>

        <UpgradeDialog v-model:open="upgradeOpen" />
    </AppLayout>
</template>
