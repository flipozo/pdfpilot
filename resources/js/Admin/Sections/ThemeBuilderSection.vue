<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { HEADER_BUILDER_CONFIG, FOOTER_BUILDER_CONFIG, LayoutBuilderView, useToast } from '@flipozo/admin-ui';
import { apiRequest } from '../api';
import {
    builderLayouts, createPdfPilotHeaderLayout, createPdfPilotFooterLayout, mainMenu, secondaryMenu,
} from '../../Components/pdfPilotHeaderLayout';

const props = defineProps({
    activeTab: { type: String, required: true },
    form: { type: Object, required: true },
});

const toast = useToast();
const container = ref(null);
const isHeader = props.activeTab === 'content-header-builder';
const kind = isHeader ? 'header' : 'footer';
const settingKey = kind + '_layouts';
const base = isHeader ? HEADER_BUILDER_CONFIG : FOOTER_BUILDER_CONFIG;
const label = isHeader ? 'Header' : 'Footer';
const defaults = {
    logo: { label: props.form.appearance.brand_name, width: 112, stickyWidth: 112 },
    'main-menu': { label: mainMenu },
    menu: isHeader ? { label: secondaryMenu } : { heading: 'Resources', links: secondaryMenu },
    account: { label: 'Log in', href: '/login', showRegistration: true },
    search: { placeholder: 'Search tools' },
    text: { content: 'Your text here' },
    button: { label: 'Pricing', href: '/pricing' },
    copyright: { text: '© {brand} — All rights reserved.' },
};
const config = {
    ...base,
    title: label + ' Builder',
    singularLabel: label,
    storageKey: 'pdfpilot-' + kind + '-layout-builder-v3',
    settingLabels: isHeader
        ? { ...base.settingLabels, announcementDismissible: 'Allow visitors to dismiss the announcement' }
        : { boxed: 'Boxed layout' },
    catalog: base.catalog
        .filter(({ type }) => ['logo', 'main-menu', 'menu', 'mobile-menu', 'account', 'search', 'text',
            'button', 'divider', 'space', 'copyright', 'contact-info'].includes(type))
        .map((item) => ({
            ...item,
            defaultSettings: { ...item.defaultSettings, ...defaults[item.type] },
        })),
    createDefaultLayout: isHeader ? createPdfPilotHeaderLayout
        : (name, isDefault) => createPdfPilotFooterLayout(props.form.footer_settings, name, isDefault),
};

const ready = ref(false);
const status = ref('');
let previous = builderLayouts(kind, props.form);
let current = previous;
let snapshot = JSON.stringify(previous);
let pending = Promise.resolve();
try {
    localStorage.setItem(config.storageKey, snapshot);
    ready.value = true;
} catch {
    status.value = 'Enable browser storage to edit this layout.';
}

// Flipozo stores a copy of both visibility switches in each device canvas.
function synchronizeVisibility(layouts) {
    for (const layout of layouts) {
        const before = previous.find((item) => item.id === layout.id);
        const last = current.find((item) => item.id === layout.id);
        for (const desktop of layout.devices.desktop) {
            const mobile = layout.devices.mobile.find((row) => row.id === desktop.id);
            if (!mobile) continue;
            for (const [device, key] of [['desktop', 'visibleDesktop'], ['mobile', 'visibleMobile']]) {
                const changed = ['desktop', 'mobile'].find((view) => {
                    const old = before?.devices[view].find((row) => row.id === desktop.id);
                    return old && old[key] !== layout.devices[view].find((row) => row.id === desktop.id)[key];
                });
                const value = changed ? (changed === 'desktop' ? desktop : mobile)[key]
                    : last?.devices[device].find((row) => row.id === desktop.id)?.[key] ?? (device === 'desktop' ? desktop : mobile)[key];
                desktop[key] = mobile[key] = value !== false;
            }
        }
    }
}

function persist() {
    try {
        const raw = localStorage.getItem(config.storageKey);
        if (!raw) throw new Error('Could not read the layout from browser storage.');
        const layouts = builderLayouts(kind, { [settingKey]: JSON.parse(raw) });
        synchronizeVisibility(layouts);
        previous = JSON.parse(raw);
        current = layouts;
        snapshot = JSON.stringify(layouts);
        localStorage.setItem(config.storageKey, snapshot);
        status.value = 'Saving…';
        pending = pending.then(async () => {
            const result = await apiRequest('/admin/theme-builder/' + kind, 'PATCH', { layouts });
            if (!result.ok) throw new Error('Could not confirm the save. Please sign in again.');
            props.form[settingKey] = layouts;
            if (current === layouts) status.value = label + ' saved to site.';
        }).catch((error) => {
            status.value = 'Changes have not been saved to the site.';
            toast.error('Could not save ' + kind, error.message);
        });
    } catch (error) {
        status.value = 'Changes have not been saved to the site.';
        toast.error('Could not save ' + kind, error.message);
    }
}

// LayoutBuilderView writes synchronously on Save and on list actions, including imports in a dialog.
function captureAction(event) {
    const button = event.target.closest?.('button');
    if (!button || !ready.value) return;
    const save = container.value?.contains(button) && button.textContent.includes('Save ' + label);
    const before = localStorage.getItem(config.storageKey);
    window.setTimeout(() => {
        if (save || localStorage.getItem(config.storageKey) !== before) persist();
    }, 0);
}

function saveShortcut(event) {
    if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 's') return;
    event.preventDefault();
    const save = Array.from(container.value.querySelectorAll('button'))
        .find((button) => button.textContent.includes('Save ' + label));
    save?.click();
}

onMounted(() => {
    document.addEventListener('click', captureAction, true);
    window.addEventListener('keydown', saveShortcut);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', captureAction, true);
    window.removeEventListener('keydown', saveShortcut);
});
</script>

<template>
    <div ref="container" class="space-y-3">
        <LayoutBuilderView v-if="ready" :config="config" />
        <div class="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
            <p>Use each row’s settings to show or hide it on desktop and mobile. Separate menu items with commas. Use Label|/path for custom links.</p>
            <p role="status">{{ status }}</p>
        </div>
    </div>
</template>
