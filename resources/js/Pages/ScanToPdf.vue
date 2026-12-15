<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { Camera } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import UpgradeDialog from '@/Components/UpgradeDialog.vue';
import { useToolForm } from '@/composables/useToolForm';
import FileDropzone from '@/Components/FileDropzone.vue';
import FileList from '@/Components/FileList.vue';
import ToolOptionsForm from '@/Components/ToolOptionsForm.vue';

const props = defineProps({
    tool: { type: Object, required: true },
});

const page = usePage();
const {
    local, serverMode, result, busy, progress, cancel, form, locked, upgradeOpen, planLimits, maxFiles, onFilesSelected, removeFile, moveFile, submit,
} = useToolForm(props);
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
                    :locked="locked"
                    @upgrade-required="upgradeOpen = true"
                    @files-selected="onFilesSelected"
                />

                <FileList
                    :files="form.files"
                    :reorderable="true"
                    @remove="removeFile"
                    @move="moveFile"
                />

                <div class="rounded-lg border border-neutral-200 bg-white p-4">
                    <ToolOptionsForm v-model="form.options" :schema="tool.options" :errors="form.errors" />
                </div>

                <button
                    type="submit"
                    :disabled="busy || form.processing || form.files.length < tool.min_files"
                    class="w-full rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    {{ busy || form.processing ? 'Creating PDF...' : 'Create PDF from Scans' }}
                </button>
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
        <UpgradeDialog v-model:open="upgradeOpen" :title="tool.name + ' is a Pro tool'" />
    </AppLayout>
</template>
