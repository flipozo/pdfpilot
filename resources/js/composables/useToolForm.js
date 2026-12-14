import { computed, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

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

    const submit = () => {
        if (locked.value) {
            upgradeOpen.value = true;
            return;
        }
        form.post(`/tools/${props.tool.slug}`, { forceFormData: true });
    };

    return { form, locked, upgradeOpen, planLimits, maxFiles, onFilesSelected, removeFile, moveFile, submit };
}
