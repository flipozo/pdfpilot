<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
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
        <section class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
            <div class="space-y-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">{{ tool.name }}</h1>
                    <PlanBadge :tier="tool.tier" />
                </div>
                <p class="text-neutral-600">{{ tool.description }}</p>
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

            <form @submit.prevent="submit" class="space-y-6">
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

                <div
                    v-if="tool.options.length > 0"
                    class="rounded-2xl border border-neutral-200 bg-white p-5"
                >
                    <h2 class="text-sm font-semibold text-neutral-900 mb-4">Options</h2>
                    <ToolOptionsForm
                        v-model="form.options"
                        :schema="tool.options"
                        :errors="form.errors"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="!canSubmit"
                    class="w-full rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    {{ form.processing ? 'Uploading...' : `Process ${tool.name}` }}
                </button>
            </form>
        </section>

        <UpgradeDialog v-model:open="upgradeOpen" />
    </AppLayout>
</template>
