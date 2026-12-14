<script setup>
import { watch } from 'vue';
import {
    FOOTER_BUILDER_CONFIG,
    HEADER_BUILDER_CONFIG,
    LayoutBuilderView,
    useToast,
} from '@flipozo/admin-ui';
import { apiRequest } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    form: { type: Object, required: true },
});

const toast = useToast();

const builders = {
    'content-header-builder': {
        kind: 'Header',
        settingKey: 'header_layouts',
        config: {
            ...HEADER_BUILDER_CONFIG,
            title: 'Header Builder',
            singularLabel: 'Header',
            storageKey: 'pdfpilot-header-layout-builder',
        },
    },
    'content-footer-builder': {
        kind: 'Footer',
        settingKey: 'footer_layouts',
        config: {
            ...FOOTER_BUILDER_CONFIG,
            title: 'Footer Builder',
            singularLabel: 'Footer',
            storageKey: 'pdfpilot-footer-layout-builder',
        },
    },
};

watch(() => props.activeTab, (activeTab) => {
    const builder = builders[activeTab];
    if (!builder) {
        return;
    }

    try {
        const layouts = props.form[builder.settingKey];
        if (Array.isArray(layouts) && layouts.length > 0) {
            window.localStorage.setItem(builder.config.storageKey, JSON.stringify(layouts));
        } else {
            window.localStorage.removeItem(builder.config.storageKey);
        }
    } catch {
        toast.error('Builder unavailable', 'Could not load the saved layout data.');
    }
}, { immediate: true, flush: 'sync' });

const persistBuilderAfterSave = (event) => {
    const builder = builders[props.activeTab];
    const button = event.target instanceof Element ? event.target.closest('button') : null;

    if (!builder || !button?.textContent?.trim().startsWith(`Save ${builder.kind}`)) {
        return;
    }

    window.setTimeout(async () => {
        try {
            const layouts = JSON.parse(window.localStorage.getItem(builder.config.storageKey) || '[]');
            await apiRequest('/admin/settings', 'PATCH', { [builder.settingKey]: layouts });
            props.form[builder.settingKey] = layouts;
            toast.success(`${builder.kind} layouts saved`);
        } catch (error) {
            toast.error(`Failed to save ${builder.kind.toLowerCase()} layouts`, error.message || 'Could not save the layout data.');
        }
    }, 0);
};
</script>

<template>
    <div @click.capture="persistBuilderAfterSave">
        <LayoutBuilderView :key="activeTab" :config="builders[activeTab].config" />
    </div>
</template>
