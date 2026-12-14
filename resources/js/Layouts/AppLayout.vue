<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import BuilderLayoutRenderer from '../Components/BuilderLayoutRenderer.vue';
import { createPdfPilotHeaderLayout } from '../Components/pdfPilotHeaderLayout';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const appearance = computed(() => page.props.siteSettings?.appearance ?? {});
const cookieConsent = computed(() => page.props.siteSettings?.cookie_consent ?? {});
const footerSettings = computed(() => page.props.siteSettings?.footer_settings ?? {});
const headerBuilderLayout = computed(() => {
    const layouts = (page.props.siteSettings?.header_layouts ?? [])
        .filter((layout) => layout.settings?.pdfPilotHeaderVersion === 2);
    return layouts.find((layout) => layout.isDefault) || layouts[0] || createPdfPilotHeaderLayout();
});
const footerBuilderLayout = computed(() => {
    const layouts = page.props.siteSettings?.footer_layouts ?? [];
    return layouts.find((layout) => layout.isDefault) || layouts[0] || null;
});
const ads = computed(() => page.props.siteSettings?.ads ?? { enabled: false, slots: [] });
const localization = computed(() => page.props.siteSettings?.localization ?? { locale: 'en', languages: [], translations: {} });
const consentDismissed = ref(true);

const t = (key, fallback) => localization.value.translations?.[key] || fallback;
const slotsFor = (placement) => (ads.value.enabled ? (ads.value.slots || []).filter((slot) => slot.placement === placement) : []);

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

        <BuilderLayoutRenderer
            kind="header"
            :layout="headerBuilderLayout"
            :appearance="appearance"
            :user="user"
        />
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
