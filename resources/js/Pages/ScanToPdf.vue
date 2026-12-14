<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Camera } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import FileDropzone from '@/Components/FileDropzone.vue';
import FileList from '@/Components/FileList.vue';
import ToolOptionsForm from '@/Components/ToolOptionsForm.vue';

const props = defineProps({
    tool: { type: Object, required: true },
});

const page = usePage();
const planLimits = computed(() => page.props.planLimits ?? { max_file_size_mb: 10, max_files_per_job: 3 });

const form = useForm({
    files: [],
    options: Object.fromEntries(props.tool.options.map((option) => [option.key, option.default ?? ''])),
});

const maxFiles = computed(() => Math.min(props.tool.max_files, planLimits.value.max_files_per_job));

const onFilesSelected = (incoming) => {
    form.files = [...form.files, ...incoming].slice(0, maxFiles.value);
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
    form.post('/tools/scan-to-pdf', { forceFormData: true });
};
</script>

<template>
    <Head :title="tool.name" />

    <AppLayout>
        <section class="max-w-xl mx-auto px-4 py-8 space-y-6">
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-lg bg-blue-50 text-blue-600">
                    <Camera class="w-6 h-6" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold">{{ tool.name }}</h1>
                    <p class="text-sm text-neutral-600">{{ tool.description }}</p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <p v-if="page.props.flash?.error || Object.keys(form.errors).length" role="alert" class="text-sm text-red-700">
                    {{ page.props.flash?.error || Object.values(form.errors)[0] }}
                </p>
                <FileDropzone
                    :accept="tool.accepted_mimes.join(',')"
                    :multiple="true"
                    :max-files="maxFiles"
                    :max-file-size-mb="planLimits.max_file_size_mb"
                    capture="environment"
                    @files-selected="onFilesSelected"
                />

                <FileList
                    :files="form.files"
                    :reorderable="true"
                    @remove="removeFile"
                    @move="moveFile"
                />

                <div class="rounded-2xl border border-neutral-200 bg-white p-4">
                    <ToolOptionsForm v-model="form.options" :schema="tool.options" :errors="form.errors" />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || form.files.length < tool.min_files"
                    class="w-full rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    {{ form.processing ? 'Creating PDF...' : 'Create PDF from Scans' }}
                </button>
            </form>
        </section>
    </AppLayout>
</template>
