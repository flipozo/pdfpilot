<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import BuilderMenu from './BuilderMenu.vue';
import { navigation } from './builderNavigation';

const props = defineProps({
    kind: { type: String, required: true },
    layout: { type: Object, required: true },
    appearance: { type: Object, default: () => ({}) },
    user: { type: Object, default: null },
});

const page = usePage();
const isHeader = computed(() => props.kind === 'header');
const nav = computed(() => navigation(page.props.siteSettings, props.user, isHeader.value));
const mobileOpen = ref(null);
const announcementDismissed = ref(false);
const query = ref('');
const matches = computed(() => query.value.trim()
    ? nav.value.tools.filter((tool) => tool.label.toLowerCase().includes(query.value.trim().toLowerCase()))
    : []);
const brand = computed(() => props.appearance.brand_name || 'PDFPilot');
const logo = computed(() => props.appearance.logo_url || '/assets/images/pdfpilot-logo.svg');
const text = (value) => String(value || '')
    .replaceAll('{footer}', props.appearance.footer_text || page.props.siteSettings.footer_settings?.description || '')
    .replaceAll('{brand}', brand.value).replaceAll('{year}', String(new Date().getFullYear()));
const rows = computed(() => ['desktop', 'mobile'].flatMap((device) =>
    props.layout.devices[device]
        .filter((row) => row[device === 'desktop' ? 'visibleDesktop' : 'visibleMobile'] !== false)
        .filter((row) => row.id !== 'announcement' || !announcementDismissed.value)
        .map((row) => ({
            ...row, device,
            columns: (row.columnKeys || Object.keys(row.columns)).map((key) => ({
                key, elements: (row.columns[key] || []).map((element) => ({
                    ...element, links: nav.value.items(element),
                })),
            })),
        })),
));

const drawerLinks = computed(() => {
    const links = [];
    const mobileRows = rows.value.filter((row) => row.device === 'mobile');
    const seen = new Set(mobileRows
        .flatMap((row) => row.columns.flatMap((column) => column.elements.flatMap((element) => element.links)))
        .map((item) => item.href || item.label));
    for (const row of props.layout.devices.desktop) {
        if (row.id === 'announcement' || !mobileRows.some((mobile) => mobile.id === row.id)) continue;
        for (const element of Object.values(row.columns).flat()) {
            if (!['main-menu', 'menu', 'account', 'button'].includes(element.type)) continue;
            for (const item of nav.value.items(element)) {
                const key = item.href || item.label;
                if (!seen.has(key)) links.push(item);
                seen.add(key);
            }
        }
    }
    return links;
});

const rowClass = (row) => {
    if (isHeader.value) return row.device === 'mobile' ? 'flex xl:hidden' : 'hidden xl:flex';
    return row.device === 'mobile' ? 'flex md:hidden' : 'hidden md:flex';
};
const grid = (count) => ({
    2: 'grid-cols-1 sm:grid-cols-2',
    3: 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
    4: 'grid-cols-2 lg:grid-cols-4',
}[count] || 'grid-cols-1');

watch(() => page.url, () => {
    mobileOpen.value = null;
    query.value = '';
});
</script>

<template>
    <component
        :is="isHeader ? 'header' : 'footer'"
        :class="[
            'w-full',
            isHeader && 'z-30 shadow-xs',
            isHeader && (layout.settings.sticky ? 'sticky top-0' : 'relative'),
            isHeader && layout.settings.overlap && '-mb-16',
            layout.settings.boxed && 'mx-auto max-w-7xl rounded-lg',
        ]"
        :style="{ '--color-accent': appearance.primary_color || '#e5322d' }"
        @keydown.esc="mobileOpen = null"
    >
        <section
            v-for="row in rows"
            :key="row.device + row.id"
            :class="[
                rowClass(row), 'relative items-center border-border-subtle',
                row.borderTop && 'border-t', row.borderBottom && 'border-b',
            ]"
            :style="{
                minHeight: row.height ? row.height + 'px' : undefined,
                backgroundColor: row.background || '#ffffff',
                color: row.textColor || '#33333b',
            }"
        >
            <div
                :class="[
                    'mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8',
                    isHeader ? 'flex items-center gap-3 text-sm' : ['grid gap-6 text-[13px]', grid(row.columns.length)],
                    !isHeader && (row.id === 'main' ? 'py-10' : 'py-5'),
                    row.id === 'announcement' && 'justify-center py-1 pr-10',
                ]"
            >
                <div
                    v-for="column in row.columns"
                    :key="column.key"
                    :class="[
                        isHeader ? 'flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1' : 'min-w-0 space-y-3',
                        isHeader && column.key === 'center' && 'flex-1 justify-center',
                        isHeader && column.key === 'right' && 'justify-end',
                        row.id === 'announcement' && 'text-center',
                    ]"
                >
                    <template v-for="element in column.elements" :key="element.id">
                        <Link v-if="element.type === 'logo'" href="/" class="inline-flex min-h-11 items-center">
                            <img
                                :src="element.settings.imageUrl || logo"
                                :alt="brand"
                                :width="element.settings.addDimensions ? element.settings.width : undefined"
                                :style="{ width: Number(element.settings.width || 112) + 'px' }"
                                class="max-h-12 max-w-full object-contain"
                            />
                        </Link>

                        <div v-else-if="element.links.length" :class="[
                            element.type === 'main-menu' && 'text-[13px] font-semibold uppercase tracking-wide',
                            element.type === 'main-menu' && element.settings.align === 'left' && 'mr-auto',
                            element.settings.align === 'right' && 'ml-auto',
                        ]">
                            <p v-if="!isHeader && element.settings.heading" class="mb-2.5 text-xs font-bold uppercase tracking-wider">
                                {{ element.settings.heading }}
                            </p>
                            <BuilderMenu
                                :items="element.links"
                                :stacked="!isHeader && !!element.settings.heading"
                                :compact="!isHeader || row.id === 'announcement' || row.id === 'top'"
                                :announcement="row.id === 'announcement'"
                            />
                        </div>

                        <button
                            v-else-if="element.type === 'mobile-menu' && drawerLinks.length"
                            type="button"
                            :aria-expanded="mobileOpen === row.device"
                            :aria-label="element.settings.label || 'Menu'"
                            class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg border border-border-subtle px-2"
                            @click="mobileOpen = mobileOpen === row.device ? null : row.device"
                        >
                            <X v-if="mobileOpen" class="size-5" />
                            <Menu v-else class="size-5" />
                            <span v-if="element.settings.showLabel">{{ element.settings.label }}</span>
                        </button>

                        <div v-else-if="element.type === 'search'" class="relative min-w-0">
                            <input v-model="query" type="search" :placeholder="element.settings.placeholder" aria-label="Search tools"
                                class="w-full rounded-lg border border-border-subtle bg-white px-3 py-2 text-ink" @keydown.esc="query = ''" />
                            <div v-if="query.trim()" class="absolute top-full z-40 max-h-64 w-full overflow-auto rounded-lg bg-white p-2 text-ink shadow-lg">
                                <BuilderMenu v-if="matches.length" :items="matches" stacked compact @navigate="query = ''" />
                                <span v-else>No matching tools</span>
                            </div>
                        </div>

                        <div v-else-if="element.type === 'contact-info'" class="space-y-1">
                            <p v-if="element.settings.phone">{{ element.settings.phone }}</p>
                            <a v-if="element.settings.email" :href="'mailto:' + element.settings.email" class="hover:underline">{{ element.settings.email }}</a>
                        </div>
                        <p v-else-if="element.type === 'copyright'" class="text-xs">{{ text(element.settings.text) }}</p>
                        <p v-else-if="element.type === 'text'" class="whitespace-pre-line text-sm leading-relaxed">{{ text(element.settings.content) }}</p>
                        <span v-else-if="element.type === 'divider'" :class="isHeader ? 'w-px bg-current/30' : 'block h-px w-full bg-current/20'"
                            :style="{ height: isHeader ? Number(element.settings.height || 20) + 'px' : undefined }" />
                        <span v-else-if="element.type === 'space'" class="block" :style="{ width: Number(element.settings.width || 24) + 'px' }" />
                        <p v-else-if="['social', 'payment-icons'].includes(element.type)" class="text-xs">{{ element.settings.links || element.settings.methods }}</p>
                    </template>
                </div>
                <button
                    v-if="row.id === 'announcement' && layout.settings.announcementDismissible !== false"
                    type="button"
                    aria-label="Dismiss announcement"
                    class="absolute right-2 inline-flex size-9 items-center justify-center rounded-lg hover:bg-black/10"
                    @click="announcementDismissed = true"
                >
                    <X class="size-4" />
                </button>
            </div>
        </section>
        <nav v-if="isHeader && mobileOpen" :class="mobileOpen === 'mobile' ? 'xl:hidden' : 'hidden xl:block'" class="max-h-[75vh] overflow-y-auto border-b border-border-subtle bg-white px-4 py-3 text-sm" aria-label="Mobile navigation">
            <BuilderMenu :items="drawerLinks" stacked @navigate="mobileOpen = null" />
        </nav>
    </component>
</template>
