<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, X } from '@lucide/vue';

const props = defineProps({
    kind: { type: String, required: true },
    layout: { type: Object, required: true },
    appearance: { type: Object, default: () => ({}) },
    user: { type: Object, default: null },
});

const emit = defineEmits(['toggle-menu']);
const isHeader = computed(() => props.kind === 'header');
const mobileOpen = ref(false);
const announcementDismissed = ref(false);
const openMenu = ref('');
const rows = computed(() => [
    ...(props.layout?.devices?.desktop || []).map((row) => ({ ...row, viewport: 'desktop' })),
    ...(props.layout?.devices?.mobile || []).map((row) => ({ ...row, viewport: 'mobile' })),
].filter((row) => !isHeader.value || row.id !== 'announcement' || (props.layout.settings?.announcementEnabled && !announcementDismissed.value)));
const logoUrl = computed(() => props.appearance?.logo_url || '');
const brandName = computed(() => props.appearance?.brand_name || 'PDFPilot');

const pathByLabel = {
    'all pdf tools': '/',
    'about': '/about',
    'about us': '/about',
    'blog': '/blog',
    'categories': '/',
    'compress pdf': '/tools/compress-pdf',
    'convert pdf': '/tools/jpg-to-pdf',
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

const hrefForLabel = (label) => pathByLabel[String(label || '').trim().toLowerCase()] || '/';
const itemsFrom = (value) => String(value || '').split(',').map((item) => item.trim()).filter(Boolean);
const rowColumns = (row) => row.columnKeys?.length ? row.columnKeys : Object.keys(row.columns || {});
const menuLabels = computed(() => (props.layout?.devices?.desktop || [])
    .flatMap((row) => Object.values(row.columns || {}).flat())
    .filter((element) => ['main-menu', 'menu'].includes(element.type))
    .flatMap((element) => itemsFrom(element.settings?.label)));
const isAnnouncementRow = (row) => isHeader.value && row.id === 'announcement';
const convertToLinks = [
    { label: 'JPG to PDF', href: '/tools/jpg-to-pdf' },
    { label: 'WORD to PDF', href: '/tools/word-to-pdf' },
    { label: 'EXCEL to PDF', href: '/tools/excel-to-pdf' },
    { label: 'HTML to PDF', href: '/tools/html-to-pdf' },
    { label: 'Scan to PDF', href: '/tools/scan-to-pdf' },
];
const convertFromLinks = [
    { label: 'PDF to JPG', href: '/tools/pdf-to-jpg' },
    { label: 'PDF to WORD', href: '/tools/pdf-to-word' },
    { label: 'PDF to EXCEL', href: '/tools/pdf-to-excel' },
    { label: 'PDF to POWERPOINT', href: '/tools/pdf-to-powerpoint' },
    { label: 'PDF to TEXT', href: '/tools/pdf-to-text' },
];
const megaCategories = [
    { title: 'Organize PDF', links: [
        { label: 'Merge PDF', href: '/tools/merge-pdf' },
        { label: 'Split PDF', href: '/tools/split-pdf' },
        { label: 'Remove pages', href: '/tools/remove-pages' },
        { label: 'Extract pages', href: '/tools/extract-pages' },
        { label: 'Organize PDF', href: '/tools/organize-pdf' },
    ] },
    { title: 'Optimize PDF', links: [
        { label: 'Compress PDF', href: '/tools/compress-pdf' },
        { label: 'Repair PDF', href: '/tools/repair-pdf' },
        { label: 'OCR PDF', href: '/tools/ocr-pdf' },
    ] },
    { title: 'Edit & Security', links: [
        { label: 'Rotate PDF', href: '/tools/rotate-pdf' },
        { label: 'Add page numbers', href: '/tools/add-page-numbers' },
        { label: 'Add watermark', href: '/tools/add-watermark' },
        { label: 'Protect PDF', href: '/tools/protect-pdf' },
        { label: 'Unlock PDF', href: '/tools/unlock-pdf' },
    ] },
    { title: 'Image Tools', links: [
        { label: 'Compress Image', href: '/tools/compress-image' },
        { label: 'Resize Image', href: '/tools/resize-image' },
        { label: 'Crop Image', href: '/tools/crop-image' },
        { label: 'Convert Image', href: '/tools/convert-image' },
    ] },
];
const closeMobileMenu = () => {
    mobileOpen.value = false;
    emit('toggle-menu');
};
const toggleMobileMenu = () => {
    mobileOpen.value = !mobileOpen.value;
    emit('toggle-menu');
};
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
                                v-if="element.settings.imageUrl || logoUrl || '/assets/images/pdfpilot-logo.svg'"
                                :src="element.settings.imageUrl || logoUrl || '/assets/images/pdfpilot-logo.svg'"
                                :alt="brandName"
                                :style="{ maxWidth: `${Number(element.settings.width || 160)}px` }"
                                class="max-h-10 w-auto object-contain"
                            />
                            <span v-else>{{ element.settings.label === 'FLIPOZO' ? brandName : element.settings.label || brandName }}</span>
                        </Link>

                        <nav
                            v-else-if="isHeader && ['main-menu', 'menu'].includes(element.type)"
                            class="hidden flex-wrap items-center gap-x-5 gap-y-2 text-[13px] font-semibold uppercase tracking-wide lg:flex"
                            :aria-label="element.type === 'main-menu' ? 'Main navigation' : 'Additional navigation'"
                        >
                            <template v-for="label in itemsFrom(element.settings.label)" :key="label">
                                <div v-if="['convert pdf', 'all pdf tools'].includes(label.toLowerCase())" class="relative" @mouseenter="openMenu = label" @mouseleave="openMenu = ''">
                                    <button type="button" class="inline-flex min-h-11 items-center gap-1 px-2.5 py-2 transition-colors hover:opacity-70" @click="openMenu = openMenu === label ? '' : label">
                                        {{ label }}
                                        <ChevronDown class="h-3.5 w-3.5" />
                                    </button>
                                    <div v-if="openMenu === label" class="absolute left-0 top-full z-40 pt-1 normal-case tracking-normal">
                                        <div v-if="label.toLowerCase() === 'convert pdf'" class="grid w-[420px] grid-cols-2 gap-6 rounded-lg border border-[#e6e6ee] bg-white p-5 text-[#33333b] shadow-lg">
                                            <div v-for="group in [{ title: 'Convert to PDF', links: convertToLinks }, { title: 'Convert from PDF', links: convertFromLinks }]" :key="group.title">
                                                <p class="mb-2.5 text-[11px] font-bold uppercase tracking-wider text-[#707078]">{{ group.title }}</p>
                                                <ul class="space-y-1.5 text-sm font-medium">
                                                    <li v-for="item in group.links" :key="item.href"><Link :href="item.href" class="block py-1 hover:text-[#e5322d]" @click="openMenu = ''">{{ item.label }}</Link></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div v-else class="grid w-[640px] grid-cols-4 gap-5 rounded-lg border border-[#e6e6ee] bg-white p-5 text-[#33333b] shadow-lg">
                                            <div v-for="category in megaCategories" :key="category.title">
                                                <p class="mb-2.5 text-[11px] font-bold uppercase tracking-wider text-[#707078]">{{ category.title }}</p>
                                                <ul class="space-y-1.5 text-[13px] font-medium">
                                                    <li v-for="item in category.links" :key="item.href"><Link :href="item.href" class="block py-1 hover:text-[#e5322d]" @click="openMenu = ''">{{ item.label }}</Link></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <Link v-else :href="hrefForLabel(label)" class="inline-flex min-h-11 items-center px-2.5 py-2 transition-colors hover:opacity-70">
                                    {{ label }}
                                </Link>
                            </template>
                        </nav>

                        <button
                            v-else-if="isHeader && element.type === 'mobile-menu'"
                            type="button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#e6e6ee] px-3 text-sm font-medium lg:hidden"
                            :aria-expanded="mobileOpen"
                            @click="toggleMobileMenu"
                        >
                            <span aria-hidden="true">☰</span>
                            <span v-if="element.settings.showLabel !== false">{{ element.settings.label || 'Menu' }}</span>
                            <span v-else class="sr-only">{{ element.settings.label || 'Open navigation' }}</span>
                        </button>

                        <div
                            v-else-if="isHeader && element.type === 'account'"
                            class="flex items-center gap-1 text-sm"
                        >
                            <template v-if="user">
                                <Link href="/dashboard" class="px-2 py-2 font-medium hover:opacity-70">Dashboard</Link>
                                <a v-if="user.is_admin" href="/admin" class="px-2 py-2 font-medium hover:opacity-70">Admin</a>
                                <Link href="/profile" class="px-2 py-2 font-medium hover:opacity-70">Profile</Link>
                                <Link href="/logout" method="post" as="button" class="px-2 py-2 font-medium hover:opacity-70">Log out</Link>
                            </template>
                            <template v-else>
                                <Link :href="element.settings.href || '/login'" class="px-2 py-2 font-semibold hover:opacity-70">{{ element.settings.label || 'Log in' }}</Link>
                                <Link href="/register" class="pp-btn rounded-lg bg-[#e5322d] px-4 py-2 font-semibold text-white hover:bg-[#c8231e]">Sign up</Link>
                            </template>
                        </div>

                        <Link
                            v-else-if="isHeader && element.type === 'button'"
                            :href="element.settings.href || '/pricing'"
                            :class="element.settings.variant === 'outline' ? 'inline-flex min-h-10 items-center rounded-lg border border-current/30 px-3 py-2 text-sm font-medium hover:bg-black/5' : 'inline-flex min-h-10 items-center rounded-lg bg-[#e5322d] px-4 py-2 text-sm font-semibold text-white hover:bg-[#c8231e]'"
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
                    <button
                        v-if="isAnnouncementRow(row) && columnKey === 'right' && layout.settings?.announcementDismissible !== false"
                        type="button"
                        aria-label="Dismiss announcement"
                        class="inline-flex min-h-9 w-9 items-center justify-center rounded-md hover:bg-black/10"
                        @click="announcementDismissed = true"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </section>
        <div v-if="isHeader && mobileOpen" class="space-y-1 border-b border-[#e6e6ee] bg-white px-4 py-3 text-sm text-[#33333b] lg:hidden">
            <Link v-for="label in menuLabels" :key="label" :href="hrefForLabel(label)" class="block rounded-lg px-3 py-2.5 font-medium hover:bg-slate-50" @click="closeMobileMenu">{{ label }}</Link>
            <Link v-if="appearance.show_pricing !== false" href="/pricing" class="block rounded-lg px-3 py-2.5 hover:bg-slate-50" @click="closeMobileMenu">Pricing</Link>
            <template v-if="user">
                <Link href="/dashboard" class="block rounded-lg px-3 py-2.5 hover:bg-slate-50" @click="closeMobileMenu">Dashboard</Link>
                <a v-if="user.is_admin" href="/admin" class="block rounded-lg px-3 py-2.5 hover:bg-slate-50" @click="closeMobileMenu">Admin</a>
                <Link href="/profile" class="block rounded-lg px-3 py-2.5 hover:bg-slate-50" @click="closeMobileMenu">Profile</Link>
                <Link href="/logout" method="post" as="button" class="block w-full rounded-lg px-3 py-2.5 text-left hover:bg-slate-50" @click="closeMobileMenu">Log out</Link>
            </template>
            <template v-else>
                <Link href="/login" class="block rounded-lg px-3 py-2.5 hover:bg-slate-50" @click="closeMobileMenu">Log in</Link>
                <Link href="/register" class="block rounded-lg px-3 py-2.5 font-semibold text-[#e5322d] hover:bg-red-50" @click="closeMobileMenu">Sign up</Link>
            </template>
        </div>
    </div>
</template>
