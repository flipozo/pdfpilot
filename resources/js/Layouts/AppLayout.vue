<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, Menu, X } from '@lucide/vue';
import BuilderLayoutRenderer from '../Components/BuilderLayoutRenderer.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const appearance = computed(() => page.props.siteSettings?.appearance ?? {});
const cookieConsent = computed(() => page.props.siteSettings?.cookie_consent ?? {});
const announcementBar = computed(() => page.props.siteSettings?.announcement_bar ?? {});
const headerSettings = computed(() => page.props.siteSettings?.header_settings ?? {});
const footerSettings = computed(() => page.props.siteSettings?.footer_settings ?? {});
const headerBuilderLayout = computed(() => {
    const layouts = page.props.siteSettings?.header_layouts ?? [];
    return layouts.find((layout) => layout.isDefault) || layouts[0] || null;
});
const footerBuilderLayout = computed(() => {
    const layouts = page.props.siteSettings?.footer_layouts ?? [];
    return layouts.find((layout) => layout.isDefault) || layouts[0] || null;
});
const builderHeaderLinks = computed(() => {
    const mobileRows = headerBuilderLayout.value?.devices?.mobile || [];
    const rows = mobileRows.length > 0 ? mobileRows : (headerBuilderLayout.value?.devices?.desktop || []);
    return rows.flatMap((row) => Object.values(row.columns || {}).flat())
        .filter((element) => ['main-menu', 'menu'].includes(element.type))
        .flatMap((element) => String(element.settings?.label || '').split(',').map((label) => label.trim()).filter(Boolean));
});
const builderHeaderPathByLabel = {
    'all pdf tools': '/',
    about: '/about',
    'about us': '/about',
    blog: '/blog',
    contact: '/contact',
    faq: '/faq',
    home: '/',
    'merge pdf': '/tools/merge-pdf',
    pricing: '/pricing',
    privacy: '/privacy',
    'privacy policy': '/privacy',
    'scan to pdf': '/tools/scan-to-pdf',
    'split pdf': '/tools/split-pdf',
    terms: '/terms',
    tools: '/',
};
const builderHeaderHref = (label) => builderHeaderPathByLabel[String(label || '').toLowerCase()] || '/';
const ads = computed(() => page.props.siteSettings?.ads ?? { enabled: false, slots: [] });
const localization = computed(() => page.props.siteSettings?.localization ?? { locale: 'en', languages: [], translations: {} });
const mobileOpen = ref(false);
const convertMenuOpen = ref(false);
const allToolsMenuOpen = ref(false);
const consentDismissed = ref(true);
const announcementDismissed = ref(false);

const t = (key, fallback) => localization.value.translations?.[key] || fallback;
const slotsFor = (placement) => (ads.value.enabled ? (ads.value.slots || []).filter((s) => s.placement === placement) : []);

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
    {
        title: 'Organize PDF',
        links: [
            { label: 'Merge PDF', href: '/tools/merge-pdf' },
            { label: 'Split PDF', href: '/tools/split-pdf' },
            { label: 'Remove pages', href: '/tools/remove-pages' },
            { label: 'Extract pages', href: '/tools/extract-pages' },
            { label: 'Organize PDF', href: '/tools/organize-pdf' },
        ],
    },
    {
        title: 'Optimize PDF',
        links: [
            { label: 'Compress PDF', href: '/tools/compress-pdf' },
            { label: 'Repair PDF', href: '/tools/repair-pdf' },
            { label: 'OCR PDF', href: '/tools/ocr-pdf' },
        ],
    },
    {
        title: 'Edit & Security',
        links: [
            { label: 'Rotate PDF', href: '/tools/rotate-pdf' },
            { label: 'Add page numbers', href: '/tools/add-page-numbers' },
            { label: 'Add watermark', href: '/tools/add-watermark' },
            { label: 'Protect PDF', href: '/tools/protect-pdf' },
            { label: 'Unlock PDF', href: '/tools/unlock-pdf' },
        ],
    },
    {
        title: 'Image Tools',
        links: [
            { label: 'Compress Image', href: '/tools/compress-image' },
            { label: 'Resize Image', href: '/tools/resize-image' },
            { label: 'Crop Image', href: '/tools/crop-image' },
            { label: 'Convert Image', href: '/tools/convert-image' },
        ],
    },
];

const switchLocale = (code) => {
    router.post(`/locale/${code}`, {}, { preserveScroll: true });
};

onMounted(() => {
    try {
        consentDismissed.value = Boolean(localStorage.getItem('pdftools_cookie_consent'));
    } catch {
        consentDismissed.value = false;
    }
});

const respondConsent = (choice) => {
    consentDismissed.value = true;
    try {
        localStorage.setItem('pdftools_cookie_consent', choice);
    } catch {
        // Ignore storage errors
    }
};
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#f5f5fa] text-[#33333b]">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#33333b] focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
        >
            Skip to main content
        </a>

        <div
            v-if="announcementBar.enabled && !announcementDismissed && announcementBar.text"
            :style="{ backgroundColor: announcementBar.bg_color || '#e5322d' }"
            class="text-white text-xs sm:text-sm py-2 px-4 flex items-center justify-center gap-3 relative"
        >
            <span>{{ announcementBar.text }}</span>
            <Link
                v-if="announcementBar.link_text && announcementBar.link_url"
                :href="announcementBar.link_url"
                class="underline font-semibold hover:opacity-90"
            >
                {{ announcementBar.link_text }}
            </Link>
            <button
                v-if="announcementBar.dismissible !== false"
                type="button"
                @click="announcementDismissed = true"
                aria-label="Dismiss announcement"
                class="absolute right-3 p-1 hover:opacity-80"
            >
                <X class="w-3.5 h-3.5" />
            </button>
        </div>

        <BuilderLayoutRenderer
            v-if="headerBuilderLayout"
            kind="header"
            :layout="headerBuilderLayout"
            :appearance="appearance"
            :user="user"
            @toggle-menu="mobileOpen = !mobileOpen"
        />

        <header v-else :class="['border-b border-[#e6e6ee] bg-white shadow-[0_1px_3px_rgba(0,0,0,0.03)]', headerSettings.sticky !== false ? 'sticky top-0 z-30' : '']">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-6">
                    <Link href="/" class="flex items-center gap-2 font-bold text-xl tracking-tight text-[#33333b] min-h-[44px]">
                        <img
                            :src="appearance.logo_url || '/assets/images/pdfpilot-logo.svg'"
                            :alt="appearance.brand_name || 'PDFPilot'"
                            class="h-8 w-auto max-w-[160px] object-contain"
                        />
                    </Link>

                    <nav class="hidden lg:flex items-center gap-1 text-[13px] font-semibold uppercase tracking-wide text-[#33333b]" aria-label="Main navigation">
                        <template v-if="headerSettings.links?.length">
                            <Link
                                v-for="(navLink, idx) in headerSettings.links"
                                :key="idx"
                                :href="navLink.url"
                                class="px-2.5 py-2 rounded-lg hover:text-[#e5322d] transition-colors min-h-[44px] inline-flex items-center"
                            >
                                {{ navLink.label }}
                            </Link>
                        </template>
                        <template v-else>
                            <Link href="/tools/merge-pdf" class="px-2.5 py-2 rounded-lg hover:text-[#e5322d] transition-colors min-h-[44px] inline-flex items-center">
                                Merge PDF
                            </Link>
                            <Link href="/tools/split-pdf" class="px-2.5 py-2 rounded-lg hover:text-[#e5322d] transition-colors min-h-[44px] inline-flex items-center">
                                Split PDF
                            </Link>
                            <Link href="/tools/compress-pdf" class="px-2.5 py-2 rounded-lg hover:text-[#e5322d] transition-colors min-h-[44px] inline-flex items-center">
                                Compress PDF
                            </Link>
                        </template>

                        <!-- Convert PDF Dropdown -->
                        <div class="relative" @mouseenter="convertMenuOpen = true" @mouseleave="convertMenuOpen = false">
                            <button
                                type="button"
                                @click="convertMenuOpen = !convertMenuOpen"
                                class="px-2.5 py-2 rounded-lg hover:text-[#e5322d] transition-colors min-h-[44px] inline-flex items-center gap-1 uppercase"
                            >
                                <span>Convert PDF</span>
                                <ChevronDown class="w-3.5 h-3.5" />
                            </button>
                            <div
                                v-if="convertMenuOpen"
                                class="absolute left-0 top-full pt-1 w-[420px] z-40"
                            >
                                <div class="rounded-xl border border-[#e6e6ee] bg-white shadow-lg p-5 grid grid-cols-2 gap-6 normal-case tracking-normal">
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#707078] mb-2.5">Convert to PDF</p>
                                        <ul class="space-y-1.5 text-sm font-medium">
                                            <li v-for="item in convertToLinks" :key="item.href">
                                                <Link :href="item.href" class="block py-1 text-[#33333b] hover:text-[#e5322d]" @click="convertMenuOpen = false">
                                                    {{ item.label }}
                                                </Link>
                                            </li>
                                        </ul>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#707078] mb-2.5">Convert from PDF</p>
                                        <ul class="space-y-1.5 text-sm font-medium">
                                            <li v-for="item in convertFromLinks" :key="item.href">
                                                <Link :href="item.href" class="block py-1 text-[#33333b] hover:text-[#e5322d]" @click="convertMenuOpen = false">
                                                    {{ item.label }}
                                                </Link>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- All PDF Tools Mega Dropdown -->
                        <div class="relative" @mouseenter="allToolsMenuOpen = true" @mouseleave="allToolsMenuOpen = false">
                            <button
                                type="button"
                                @click="allToolsMenuOpen = !allToolsMenuOpen"
                                class="px-2.5 py-2 rounded-lg hover:text-[#e5322d] transition-colors min-h-[44px] inline-flex items-center gap-1 uppercase"
                            >
                                <span>{{ t('nav.tools', 'All PDF Tools') }}</span>
                                <ChevronDown class="w-3.5 h-3.5" />
                            </button>
                            <div
                                v-if="allToolsMenuOpen"
                                class="absolute left-0 top-full pt-1 w-[640px] z-40"
                            >
                                <div class="rounded-xl border border-[#e6e6ee] bg-white shadow-lg p-5 grid grid-cols-4 gap-5 normal-case tracking-normal">
                                    <div v-for="cat in megaCategories" :key="cat.title">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#707078] mb-2.5">{{ cat.title }}</p>
                                        <ul class="space-y-1.5 text-[13px] font-medium">
                                            <li v-for="item in cat.links" :key="item.href">
                                                <Link :href="item.href" class="block py-1 text-[#33333b] hover:text-[#e5322d]" @click="allToolsMenuOpen = false">
                                                    {{ item.label }}
                                                </Link>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </nav>
                </div>

                <div class="hidden lg:flex items-center gap-2 text-sm">
                    <Link
                        v-if="appearance.show_pricing !== false"
                        href="/pricing"
                        class="px-3 py-2 rounded-lg font-medium text-[#47474f] hover:text-[#33333b] min-h-[44px] inline-flex items-center"
                    >
                        {{ t('nav.pricing', 'Pricing') }}
                    </Link>
                    <template v-if="user">
                        <Link href="/dashboard" class="px-3 py-2 rounded-lg font-medium text-[#47474f] hover:text-[#33333b] min-h-[44px] inline-flex items-center">
                            {{ t('nav.dashboard', 'Dashboard') }}
                        </Link>
                        <a v-if="user.is_admin" href="/admin" class="px-3 py-2 rounded-lg font-medium text-[#47474f] hover:text-[#33333b] min-h-[44px] inline-flex items-center">
                            Admin
                        </a>
                        <Link href="/profile" class="px-3 py-2 rounded-lg font-medium text-[#47474f] hover:text-[#33333b] min-h-[44px] inline-flex items-center">
                            Profile
                        </Link>
                        <Link href="/logout" method="post" as="button" class="px-3 py-2 rounded-lg font-medium text-[#47474f] hover:text-[#33333b] min-h-[44px] inline-flex items-center">
                            {{ t('nav.logout', 'Log out') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/login" class="px-3 py-2 rounded-lg font-semibold text-[#33333b] hover:text-[#e5322d] min-h-[44px] inline-flex items-center">
                            {{ t('nav.login', 'Log in') }}
                        </Link>
                        <Link href="/register" class="pp-btn px-4 py-2 rounded-lg bg-[#e5322d] text-white hover:bg-[#c8231e] min-h-[44px] inline-flex items-center font-semibold shadow-xs">
                            {{ t('nav.signup', 'Sign up') }}
                        </Link>
                    </template>
                </div>

                <div class="flex lg:hidden items-center gap-2">
                    <button
                        type="button"
                        @click="mobileOpen = !mobileOpen"
                        aria-label="Toggle navigation menu"
                        :aria-expanded="mobileOpen"
                        class="p-2.5 rounded-lg border border-[#e6e6ee] bg-white text-[#33333b] min-w-[44px] min-h-[44px] inline-flex items-center justify-center"
                    >
                        <X v-if="mobileOpen" class="w-5 h-5" />
                        <Menu v-else class="w-5 h-5" />
                    </button>
                </div>
            </div>

            <div v-if="mobileOpen" class="lg:hidden border-t border-[#e6e6ee] bg-white px-4 py-3 space-y-1 text-sm">
                <Link href="/tools/merge-pdf" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50 font-medium" @click="mobileOpen = false">Merge PDF</Link>
                <Link href="/tools/split-pdf" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50 font-medium" @click="mobileOpen = false">Split PDF</Link>
                <Link href="/tools/compress-pdf" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50 font-medium" @click="mobileOpen = false">Compress PDF</Link>
                <Link href="/" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50" @click="mobileOpen = false">{{ t('nav.tools', 'All PDF Tools') }}</Link>
                <Link v-if="appearance.show_pricing !== false" href="/pricing" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50" @click="mobileOpen = false">{{ t('nav.pricing', 'Pricing') }}</Link>
                <template v-if="user">
                    <Link href="/dashboard" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50" @click="mobileOpen = false">{{ t('nav.dashboard', 'Dashboard') }}</Link>
                    <a v-if="user.is_admin" href="/admin" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50" @click="mobileOpen = false">Admin</a>
                    <Link href="/profile" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50" @click="mobileOpen = false">Profile</Link>
                    <Link href="/logout" method="post" as="button" class="block px-3 py-2.5 rounded-lg text-left w-full hover:bg-slate-50">{{ t('nav.logout', 'Log out') }}</Link>
                </template>
                <template v-else>
                    <Link href="/login" class="block px-3 py-2.5 rounded-lg hover:bg-slate-50" @click="mobileOpen = false">{{ t('nav.login', 'Log in') }}</Link>
                    <Link href="/register" class="block px-3 py-2.5 rounded-lg font-semibold text-[#e5322d] hover:bg-red-50" @click="mobileOpen = false">{{ t('nav.signup', 'Sign up') }}</Link>
                </template>
            </div>
        </header>

        <div v-if="headerBuilderLayout && mobileOpen" class="space-y-1 border-b border-[#e6e6ee] bg-white px-4 py-3 text-sm lg:hidden">
            <Link v-for="label in builderHeaderLinks" :key="label" :href="builderHeaderHref(label)" class="block rounded-lg px-3 py-2.5 font-medium hover:bg-slate-50" @click="mobileOpen = false">
                {{ label }}
            </Link>
            <Link v-if="appearance.show_pricing !== false" href="/pricing" class="block rounded-lg px-3 py-2.5 hover:bg-slate-50" @click="mobileOpen = false">{{ t('nav.pricing', 'Pricing') }}</Link>
        </div>

        <div v-for="slot in slotsFor('header')" :key="slot.id" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4" v-html="slot.code" />

        <main id="main-content" class="flex-1">
            <slot />
        </main>

        <div v-for="slot in slotsFor('footer')" :key="slot.id" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4" v-html="slot.code" />

        <BuilderLayoutRenderer
            v-if="footerBuilderLayout"
            kind="footer"
            :layout="footerBuilderLayout"
            :appearance="appearance"
            :user="user"
        />

        <footer v-else class="border-t border-[#e6e6ee] bg-white pt-12 pb-8 text-sm text-[#707078]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                    <div class="col-span-2 md:col-span-1 space-y-3">
                        <div class="flex items-center gap-2 font-bold text-lg text-[#33333b]">
                            <img
                                :src="appearance.logo_url || '/assets/images/pdfpilot-logo.svg'"
                                :alt="appearance.brand_name || 'PDFPilot'"
                                class="h-7 w-auto max-w-[140px] object-contain"
                            />
                        </div>
                        <p class="text-xs leading-relaxed">
                            {{ footerSettings.description || appearance.footer_text || 'Every tool you need to work with PDFs in one place.' }}
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#33333b]">Product</p>
                        <ul class="space-y-2 text-[13px]">
                            <li><Link href="/tools/merge-pdf" class="hover:text-[#e5322d]">Merge PDF</Link></li>
                            <li><Link href="/tools/split-pdf" class="hover:text-[#e5322d]">Split PDF</Link></li>
                            <li><Link href="/tools/compress-pdf" class="hover:text-[#e5322d]">Compress PDF</Link></li>
                            <li><Link href="/pricing" class="hover:text-[#e5322d]">Pricing</Link></li>
                        </ul>
                    </div>

                    <div class="space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#33333b]">Resources</p>
                        <ul class="space-y-2 text-[13px]">
                            <li><Link href="/blog" class="hover:text-[#e5322d]">Blog</Link></li>
                            <li><Link href="/faq" class="hover:text-[#e5322d]">FAQ</Link></li>
                            <li><Link href="/contact" class="hover:text-[#e5322d]">Contact</Link></li>
                            <li><Link href="/tools/scan-to-pdf" class="hover:text-[#e5322d]">Scan to PDF</Link></li>
                        </ul>
                    </div>

                    <div class="space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#33333b]">Legal</p>
                        <ul class="space-y-2 text-[13px]">
                            <li><Link href="/privacy" class="hover:text-[#e5322d]">Privacy Policy</Link></li>
                            <li><Link href="/terms" class="hover:text-[#e5322d]">Terms of Service</Link></li>
                        </ul>
                    </div>
                </div>

                <div class="pt-6 border-t border-[#e6e6ee] flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
                    <p>{{ footerSettings.copyright || '© PDFPilot — All rights reserved.' }}</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <select
                            v-if="(localization.languages || []).length > 1"
                            :value="localization.locale"
                            @change="switchLocale($event.target.value)"
                            aria-label="Language"
                            class="rounded-lg border border-[#d1d1dc] bg-white px-2.5 py-1.5 text-xs text-[#33333b]"
                        >
                            <option v-for="lang in localization.languages" :key="lang.code" :value="lang.code">
                                {{ lang.native_name || lang.name }}
                            </option>
                        </select>
                        <template v-if="(footerSettings.links || []).length">
                            <Link
                                v-for="(item, idx) in footerSettings.links"
                                :key="idx"
                                :href="item.url"
                                class="hover:text-[#33333b]"
                            >
                                {{ item.label }}
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </footer>

        <div
            v-if="cookieConsent.enabled && !consentDismissed"
            class="fixed bottom-4 left-4 right-4 sm:left-auto sm:max-w-md z-50 rounded-xl border border-[#e6e6ee] bg-white p-4 shadow-lg space-y-3"
        >
            <div>
                <p class="text-sm font-semibold text-[#33333b]">{{ cookieConsent.title || 'We value your privacy' }}</p>
                <p class="text-xs text-[#707078] mt-1">
                    {{ cookieConsent.message }}
                    <Link v-if="cookieConsent.privacy_url" :href="cookieConsent.privacy_url" class="text-[#e5322d] hover:underline ml-1">
                        Privacy Policy
                    </Link>
                </p>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    @click="respondConsent('declined')"
                    class="pp-btn rounded-lg border border-[#d1d1dc] px-3 py-1.5 text-xs font-medium text-[#47474f] hover:bg-slate-50"
                >
                    {{ cookieConsent.decline_text || 'Decline' }}
                </button>
                <button
                    type="button"
                    @click="respondConsent('accepted')"
                    class="pp-btn rounded-lg bg-[#e5322d] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#c8231e]"
                >
                    {{ cookieConsent.accept_text || 'Accept' }}
                </button>
            </div>
        </div>
    </div>
</template>
