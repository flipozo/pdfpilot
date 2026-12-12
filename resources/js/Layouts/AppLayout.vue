<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { FileText, Menu, X } from '@lucide/vue';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const appearance = computed(() => page.props.siteSettings?.appearance ?? {});
const cookieConsent = computed(() => page.props.siteSettings?.cookie_consent ?? {});
const mobileOpen = ref(false);
const consentDismissed = ref(true);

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
    <div class="min-h-screen flex flex-col bg-neutral-50 text-neutral-900">
        <header class="border-b border-neutral-200 bg-white/80 backdrop-blur-sm sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-2 font-semibold text-lg tracking-tight">
                    <FileText class="w-5 h-5 text-blue-600" />
                    <span>{{ appearance.brand_name || 'PDFTools' }}</span>
                </Link>

                <nav class="hidden md:flex items-center gap-5 text-sm font-medium text-neutral-600">
                    <Link href="/" class="hover:text-neutral-900 transition-colors">Tools</Link>
                    <Link v-if="appearance.show_scan_to_pdf !== false" href="/tools/scan-to-pdf" class="hover:text-neutral-900 transition-colors">Scan to PDF</Link>
                    <Link v-if="appearance.show_pricing !== false" href="/pricing" class="hover:text-neutral-900 transition-colors">Pricing</Link>
                    <template v-if="user">
                        <Link href="/dashboard" class="hover:text-neutral-900 transition-colors">Dashboard</Link>
                        <a v-if="user.is_admin" href="/admin" class="hover:text-neutral-900 transition-colors">Admin</a>
                        <Link href="/profile" class="hover:text-neutral-900 transition-colors">Profile</Link>
                        <Link href="/logout" method="post" as="button" class="hover:text-neutral-900 transition-colors">
                            Log out
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/login" class="hover:text-neutral-900 transition-colors">Log in</Link>
                        <Link href="/register" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors">
                            Sign up
                        </Link>
                    </template>
                </nav>

                <div class="flex md:hidden items-center gap-2">
                    <button
                        type="button"
                        @click="mobileOpen = !mobileOpen"
                        aria-label="Toggle navigation menu"
                        class="p-2 rounded-lg border border-neutral-200"
                    >
                        <X v-if="mobileOpen" class="w-5 h-5" />
                        <Menu v-else class="w-5 h-5" />
                    </button>
                </div>
            </div>

            <div v-if="mobileOpen" class="md:hidden border-t border-neutral-200 px-4 py-3 space-y-2 text-sm">
                <Link href="/" class="block py-1.5" @click="mobileOpen = false">Tools</Link>
                <Link href="/tools/scan-to-pdf" class="block py-1.5" @click="mobileOpen = false">Scan to PDF</Link>
                <Link href="/pricing" class="block py-1.5" @click="mobileOpen = false">Pricing</Link>
                <template v-if="user">
                    <Link href="/dashboard" class="block py-1.5" @click="mobileOpen = false">Dashboard</Link>
                    <a v-if="user.is_admin" href="/admin" class="block py-1.5" @click="mobileOpen = false">Admin</a>
                    <Link href="/profile" class="block py-1.5" @click="mobileOpen = false">Profile</Link>
                    <Link href="/logout" method="post" as="button" class="block py-1.5 text-left w-full">Log out</Link>
                </template>
                <template v-else>
                    <Link href="/login" class="block py-1.5" @click="mobileOpen = false">Log in</Link>
                    <Link href="/register" class="block py-1.5 font-semibold text-blue-600" @click="mobileOpen = false">Sign up</Link>
                </template>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-neutral-200 py-8 text-sm text-neutral-500">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p>{{ appearance.footer_text || 'PDFTools — Private, temporary PDF & image processing.' }}</p>
                <div class="flex items-center gap-5">
                    <Link href="/privacy" class="hover:text-neutral-900">Privacy</Link>
                    <Link href="/terms" class="hover:text-neutral-900">Terms</Link>
                    <Link href="/pricing" class="hover:text-neutral-900">Pricing</Link>
                </div>
            </div>
        </footer>

        <div
            v-if="cookieConsent.enabled && !consentDismissed"
            class="fixed bottom-4 left-4 right-4 sm:left-auto sm:max-w-md z-50 rounded-2xl border border-neutral-200 bg-white p-4 shadow-lg space-y-3"
        >
            <div>
                <p class="text-sm font-semibold text-neutral-900">{{ cookieConsent.title || 'We value your privacy' }}</p>
                <p class="text-xs text-neutral-600 mt-1">
                    {{ cookieConsent.message }}
                    <Link v-if="cookieConsent.privacy_url" :href="cookieConsent.privacy_url" class="text-blue-600 hover:underline ml-1">
                        Privacy Policy
                    </Link>
                </p>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    @click="respondConsent('declined')"
                    class="rounded-lg border border-neutral-300 px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                >
                    {{ cookieConsent.decline_text || 'Decline' }}
                </button>
                <button
                    type="button"
                    @click="respondConsent('accepted')"
                    class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                >
                    {{ cookieConsent.accept_text || 'Accept' }}
                </button>
            </div>
        </div>
    </div>
</template>
