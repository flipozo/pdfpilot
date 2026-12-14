<script setup>
import { ref, watch } from 'vue';
import {
    FOOTER_BUILDER_CONFIG,
    HEADER_BUILDER_CONFIG,
    LayoutBuilderView,
    Switch,
    useToast,
} from '@flipozo/admin-ui';
import { createPdfPilotHeaderLayout } from '../../Components/pdfPilotHeaderLayout';

const props = defineProps({
    activeTab: { type: String, required: true },
    form: { type: Object, required: true },
});
const emit = defineEmits(['save']);

const toast = useToast();
const headerStorageKey = 'pdfpilot-header-layout-builder-v2';
const announcementEnabled = ref(false);
const announcementDismissible = ref(true);

const builders = {
    'content-header-builder': {
        kind: 'Header',
        settingKey: 'header_layouts',
        config: {
            ...HEADER_BUILDER_CONFIG,
            title: 'Header Builder',
            singularLabel: 'Header',
            storageKey: headerStorageKey,
            createDefaultLayout: createPdfPilotHeaderLayout,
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

const readHeaderLayouts = () => {
    try {
        const layouts = JSON.parse(window.localStorage.getItem(headerStorageKey) || '[]');
        return Array.isArray(layouts) ? layouts : [];
    } catch {
        return [];
    }
};

const writeAnnouncementSetting = (setting, value) => {
    try {
        const layouts = readHeaderLayouts();
        const defaultLayout = layouts.find((layout) => layout.isDefault) || layouts[0];

        if (!defaultLayout) {
            return;
        }

        defaultLayout.settings = { ...defaultLayout.settings, [setting]: value };
        window.localStorage.setItem(headerStorageKey, JSON.stringify(layouts));
        props.form.header_layouts = layouts;
    } catch {
        toast.error('Builder unavailable', 'Could not update the announcement bar options.');
    }
};

const setAnnouncementEnabled = (value) => {
    announcementEnabled.value = value;
    writeAnnouncementSetting('announcementEnabled', value);
};

const setAnnouncementDismissible = (value) => {
    announcementDismissible.value = value;
    writeAnnouncementSetting('announcementDismissible', value);
};

watch(() => props.activeTab, (activeTab) => {
    const builder = builders[activeTab];
    if (!builder) {
        return;
    }

    try {
        const layouts = props.form[builder.settingKey];
        if (builder.kind === 'Header') {
            const savedLayouts = Array.isArray(layouts)
                ? layouts.filter((layout) => layout.settings?.pdfPilotHeaderVersion === 2)
                : [];
            const browserLayouts = readHeaderLayouts().filter((layout) => layout.settings?.pdfPilotHeaderVersion === 2);
            const currentLayouts = savedLayouts.length > 0
                ? savedLayouts
                : (browserLayouts.length > 0 ? browserLayouts : [createPdfPilotHeaderLayout()]);

            window.localStorage.setItem(headerStorageKey, JSON.stringify(currentLayouts));
            props.form.header_layouts = currentLayouts;
            const defaultLayout = currentLayouts.find((layout) => layout.isDefault) || currentLayouts[0];
            announcementEnabled.value = Boolean(defaultLayout?.settings?.announcementEnabled);
            announcementDismissible.value = defaultLayout?.settings?.announcementDismissible !== false;
        } else if (Array.isArray(layouts) && layouts.length > 0) {
            window.localStorage.setItem(builder.config.storageKey, JSON.stringify(layouts));
        }
    } catch {
        toast.error('Builder unavailable', 'Could not load the saved layout data.');
    }
}, { immediate: true, flush: 'sync' });

const persistBuilderAfterSave = (event) => {
    const builder = builders[props.activeTab];
    const button = event.target instanceof Element ? event.target.closest('button') : null;

    if (!builder || !button?.textContent?.includes(`Save ${builder.kind}`)) {
        return;
    }

    window.setTimeout(() => {
        try {
            const layouts = JSON.parse(window.localStorage.getItem(builder.config.storageKey) || '[]');
            if (builder.kind === 'Header') {
                const defaultLayout = layouts.find((layout) => layout.isDefault) || layouts[0];
                if (defaultLayout) {
                    defaultLayout.settings = {
                        ...defaultLayout.settings,
                        pdfPilotHeaderVersion: 2,
                        announcementEnabled: announcementEnabled.value,
                        announcementDismissible: announcementDismissible.value,
                    };
                    window.localStorage.setItem(headerStorageKey, JSON.stringify(layouts));
                }
            }
            props.form[builder.settingKey] = layouts;
            emit('save');
        } catch (error) {
            toast.error(`Failed to save ${builder.kind.toLowerCase()} layouts`, error.message || 'Could not save the layout data.');
        }
    }, 0);
};
</script>

<template>
    <div @click.capture="persistBuilderAfterSave">
        <div v-if="activeTab === 'content-header-builder'" class="mb-4 flex flex-wrap items-center gap-x-8 gap-y-3 rounded-lg border border-border bg-card px-4 py-3">
            <div class="flex items-center gap-3">
                <div>
                    <p class="text-sm font-medium">Show Announcement Bar</p>
                    <p class="text-xs text-muted-foreground">Edit its message, link, and colors in the top header row.</p>
                </div>
                <Switch
                    :model-value="announcementEnabled"
                    @update:model-value="setAnnouncementEnabled"
                />
            </div>
            <div class="flex items-center gap-3">
                <div>
                    <p class="text-sm font-medium">Allow dismissal</p>
                    <p class="text-xs text-muted-foreground">Visitors can close the announcement bar.</p>
                </div>
                <Switch
                    :model-value="announcementDismissible"
                    @update:model-value="setAnnouncementDismissible"
                />
            </div>
        </div>
        <LayoutBuilderView :key="activeTab" :config="builders[activeTab].config" />
    </div>
</template>
