<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    kind: { type: String, required: true },
    layout: { type: Object, required: true },
    appearance: { type: Object, default: () => ({}) },
    user: { type: Object, default: null },
});

const emit = defineEmits(['toggle-menu']);
const isHeader = computed(() => props.kind === 'header');
const rows = computed(() => [
    ...(props.layout?.devices?.desktop || []).map((row) => ({ ...row, viewport: 'desktop' })),
    ...(props.layout?.devices?.mobile || []).map((row) => ({ ...row, viewport: 'mobile' })),
]);
const logoUrl = computed(() => props.appearance?.logo_url || '');
const brandName = computed(() => props.appearance?.brand_name || 'PDFPilot');

const pathByLabel = {
    'all pdf tools': '/',
    'about': '/about',
    'about us': '/about',
    'blog': '/blog',
    'categories': '/',
    'compress pdf': '/tools/compress-pdf',
    'contact': '/contact',
    'contact us': '/contact',
    'deals': '/pricing',
    'faq': '/faq',
    'home': '/',
    'jpg to pdf': '/tools/jpg-to-pdf',
    'login': '/login',
    'log in': '/login',
    'merge pdf': '/tools/merge-pdf',
    'pdf to jpg': '/tools/pdf-to-jpg',
    'pricing': '/pricing',
    'privacy': '/privacy',
    'privacy policy': '/privacy',
    'scan to pdf': '/tools/scan-to-pdf',
    'sign up': '/register',
    'split pdf': '/tools/split-pdf',
    'terms': '/terms',
    'terms of service': '/terms',
    'tools': '/',
};

const hrefForLabel = (label) => pathByLabel[String(label || '').trim().toLowerCase()] || '#';
const itemsFrom = (value) => String(value || '').split(',').map((item) => item.trim()).filter(Boolean);
const rowColumns = (row) => row.columnKeys?.length ? row.columnKeys : Object.keys(row.columns || {});
const columnClass = (columnKey) => {
    if (isHeader.value) {
        return [
            'flex min-w-0 flex-1 items-center gap-3',
            columnKey === 'left' && 'justify-start',
            columnKey === 'center' && 'justify-center',
            columnKey === 'right' && 'justify-end',
        ];
    }

    return 'min-w-0 space-y-3';
};
const footerGridClass = (columnCount) => {
    if (columnCount >= 4) {
        return 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';
    }
    if (columnCount === 3) {
        return 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3';
    }
    if (columnCount === 2) {
        return 'grid-cols-1 sm:grid-cols-2';
    }

    return 'grid-cols-1';
};
</script>

<template>
    <div
        :class="[
            'w-full',
            isHeader && layout.settings?.sticky && 'sticky top-0 z-30',
            isHeader && 'shadow-[0_1px_3px_rgba(0,0,0,0.03)]',
            layout.settings?.boxed && 'mx-auto max-w-7xl overflow-hidden rounded-lg',
            isHeader && layout.settings?.overlap && 'relative z-30 -mb-16',
            !isHeader && 'border-t border-[#e6e6ee] text-sm',
        ]"
    >
        <section
            v-for="row in rows"
            :key="`${row.viewport}-${row.id}`"
            :class="[
                row.viewport === 'mobile' ? (row.visibleMobile ? 'flex md:hidden' : 'hidden') : (row.visibleDesktop ? 'hidden md:flex' : 'hidden'),
                isHeader ? 'items-center' : 'px-4 py-8 sm:px-6 lg:px-8',
                row.borderTop && 'border-t border-[#e6e6ee]',
                row.borderBottom && 'border-b border-[#e6e6ee]',
            ]"
            :style="{
                minHeight: isHeader && row.height ? `${Number(row.height)}px` : undefined,
                backgroundColor: row.background || (isHeader ? '#ffffff' : '#ffffff'),
                color: row.textColor || '#33333b',
            }"
        >
            <div
                :class="[
                    'mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8',
                    isHeader ? 'flex items-center gap-4 py-2' : 'grid gap-8',
                    !isHeader && footerGridClass(rowColumns(row).length),
                ]"
            >
                <div
                    v-for="columnKey in rowColumns(row)"
                    :key="columnKey"
                    :class="columnClass(columnKey)"
                >
                    <template v-for="element in row.columns?.[columnKey] || []" :key="element.id">
                        <Link
                            v-if="element.type === 'logo'"
                            href="/"
                            class="inline-flex min-h-10 items-center gap-2 font-bold tracking-tight"
                        >
                            <img
                                v-if="element.settings.imageUrl || logoUrl"
                                :src="element.settings.imageUrl || logoUrl"
                                :alt="brandName"
                                :style="{ maxWidth: `${Number(element.settings.width || 160)}px` }"
                                class="max-h-10 w-auto object-contain"
                            />
                            <span v-else>{{ element.settings.label === 'FLIPOZO' ? brandName : element.settings.label || brandName }}</span>
                        </Link>

                        <nav
                            v-else-if="isHeader && ['main-menu', 'menu'].includes(element.type)"
                            class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium"
                            :aria-label="element.type === 'main-menu' ? 'Main navigation' : 'Additional navigation'"
                        >
                            <Link v-for="label in itemsFrom(element.settings.label)" :key="label" :href="hrefForLabel(label)" class="transition-colors hover:opacity-70">
                                {{ label }}
                            </Link>
                        </nav>

                        <button
                            v-else-if="isHeader && element.type === 'mobile-menu'"
                            type="button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#e6e6ee] px-3 text-sm font-medium lg:hidden"
                            @click="emit('toggle-menu')"
                        >
                            <span aria-hidden="true">☰</span>
                            <span v-if="element.settings.showLabel !== false">{{ element.settings.label || 'Menu' }}</span>
                            <span v-else class="sr-only">{{ element.settings.label || 'Open navigation' }}</span>
                        </button>

                        <Link
                            v-else-if="isHeader && element.type === 'account'"
                            :href="user ? '/dashboard' : (element.settings.href || '/login')"
                            class="text-sm font-medium hover:opacity-70"
                        >
                            {{ user ? 'Dashboard' : (element.settings.label || 'Log in') }}
                        </Link>

                        <Link
                            v-else-if="isHeader && element.type === 'button'"
                            :href="element.settings.href || '/pricing'"
                            class="inline-flex min-h-10 items-center rounded-lg bg-[#e5322d] px-4 py-2 text-sm font-semibold text-white hover:bg-[#c8231e]"
                        >
                            {{ element.settings.label || 'Open' }}
                        </Link>

                        <div v-else-if="isHeader && element.type === 'search'" class="rounded-lg border border-[#e6e6ee] px-3 py-2 text-xs text-[#707078]">
                            {{ element.settings.placeholder || 'Search' }}
                        </div>

                        <div v-else-if="!isHeader && element.type === 'menu'" class="space-y-2.5">
                            <p class="text-xs font-bold uppercase tracking-wider">{{ element.settings.heading || 'Links' }}</p>
                            <ul class="space-y-2 text-[13px]">
                                <li v-for="label in itemsFrom(element.settings.links)" :key="label">
                                    <Link :href="hrefForLabel(label)" class="transition-opacity hover:opacity-70">{{ label }}</Link>
                                </li>
                            </ul>
                        </div>

                        <div v-else-if="!isHeader && element.type === 'contact-info'" class="space-y-1 text-[13px]">
                            <p v-if="element.settings.phone">{{ element.settings.phone }}</p>
                            <a v-if="element.settings.email" :href="`mailto:${element.settings.email}`" class="hover:underline">{{ element.settings.email }}</a>
                        </div>

                        <div v-else-if="!isHeader && element.type === 'newsletter'" class="space-y-2.5">
                            <p class="font-semibold">{{ element.settings.heading || 'Subscribe' }}</p>
                            <div class="flex flex-wrap gap-2">
                                <input :placeholder="element.settings.placeholder || 'Email address'" class="min-h-10 min-w-0 rounded-lg border border-current/20 bg-white px-3 text-sm text-[#33333b]" />
                                <button type="button" class="min-h-10 rounded-lg bg-[#e5322d] px-4 text-sm font-semibold text-white">{{ element.settings.buttonLabel || 'Join' }}</button>
                            </div>
                        </div>

                        <p v-else-if="element.type === 'copyright'" class="text-xs opacity-80">{{ element.settings.text }}</p>
                        <p v-else-if="element.type === 'text'" class="text-xs leading-relaxed opacity-80">{{ element.settings.content }}</p>
                        <span v-else-if="element.type === 'divider'" :class="isHeader ? 'inline-block h-5 w-px bg-current/30' : 'block h-px w-full bg-current/20'" />
                        <p v-else-if="element.type === 'space'" :style="{ width: `${Number(element.settings.width || 24)}px` }" />
                        <p v-else-if="['social', 'payment-icons'].includes(element.type)" class="text-xs opacity-80">
                            {{ element.settings.links || element.settings.methods || element.settings.label || element.type }}
                        </p>
                        <p v-else-if="element.type === 'button'" class="inline-flex rounded-lg bg-[#e5322d] px-4 py-2 text-sm font-semibold text-white">
                            {{ element.settings.label || 'Learn more' }}
                        </p>
                        <span v-else class="inline-flex items-center rounded-lg border border-current/20 px-3 py-2 text-xs font-medium">
                            {{ element.settings.label || element.settings.title || element.type }}
                        </span>
                    </template>
                </div>
            </div>
        </section>
    </div>
</template>
