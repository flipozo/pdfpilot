import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

import { authorizeExport, friendlyError, validateFiles } from './pdfFiles.js';

export function useToolForm(props) {
    const page = usePage();
    const planLimits = computed(() => page.props.planLimits);
    const locked = computed(() => !planLimits.value.tiers.includes(props.tool.tier));
    const upgradeOpen = ref(false);
    const maxFiles = computed(() => Math.min(props.tool.max_files, planLimits.value.max_files_per_job));
    const form = useForm({
        files: [],
        options: Object.fromEntries(props.tool.options.map((option) => [option.key, option.default ?? ''])),
    });

    // Access can change between opening the page and submitting the form.
    watch(() => page.props.flash?.quota_reason, (reason) => {
        if (reason === 'upgrade_required') {
            form.files = [];
            upgradeOpen.value = true;
        }
    }, { immediate: true });

    const onFilesSelected = (incoming) => {
        if (locked.value) {
            upgradeOpen.value = true;
            return;
        }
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

    const busy = ref(false);
    const serverMode = ref(false);
    const local = computed(() => props.tool.local && !serverMode.value);
    const result = ref(null);
    const progress = ref('');
    let controller;
    const clear = () => {
        controller?.abort();
        if (result.value) URL.revokeObjectURL(result.value.url);
        result.value = null;
        progress.value = '';
    };
    onBeforeUnmount(clear);
    watch([() => form.files, () => form.options, local, locked], clear, { deep:true });

    const submit = async () => {
        if (locked.value) {
            upgradeOpen.value = true;
            return;
        }
        if (busy.value || form.processing) return;
        if (!local.value) {
            if (window.confirm('Upload the selected files and settings to the site for processing? Configured conversion services may also receive the files.')) {
                form.post('/tools/' + props.tool.slug, { forceFormData: true });
            }
            return;
        }
        clear();
        form.clearErrors();
        busy.value = true;
        controller = new AbortController();
        const {signal} = controller;
        try {
            const files = [...form.files];
            await validateFiles(files, props.tool.accepted_mimes, planLimits.value.max_file_size_mb);
            const { runPdf } = await import('./runPdf.js');
            const output = await runPdf({slug:props.tool.slug,files,options:{...form.options}},signal,(done,total)=>{
                progress.value = done === total ? 'Finishing…' : done + ' / ' + total;
            });
            signal.throwIfAborted();
            await authorizeExport(props.tool.slug);
            signal.throwIfAborted();
            result.value = {name:output.name, url:URL.createObjectURL(output.blob), size:output.blob.size};
        } catch (error) {
            if (error.reason === 'upgrade_required') upgradeOpen.value = true;
            else if (!signal.aborted) form.setError('files', friendlyError(error));
        } finally {
            busy.value = false;
            progress.value = '';
        }
    };

    return { local, serverMode, result, progress, busy, cancel:clear, form, locked, upgradeOpen, planLimits, maxFiles, onFilesSelected, removeFile, moveFile, submit };
}
