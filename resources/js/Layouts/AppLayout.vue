<script setup>
import { computed, onMounted, provide, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import UpgradeDialog from '../Components/UpgradeDialog.vue';
import BuilderLayoutRenderer from '../Components/BuilderLayoutRenderer.vue';
import { builderLayouts } from '../Components/pdfPilotHeaderLayout';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const appearance = computed(() => page.props.siteSettings?.appearance ?? {});
const cookieConsent = computed(() => page.props.siteSettings?.cookie_consent ?? {});
const activeLayout = (kind) => builderLayouts(kind, page.props.siteSettings ?? {}).find((layout) => layout.isDefault);
const headerBuilderLayout = computed(() => activeLayout('header'));
const footerBuilderLayout = computed(() => activeLayout('footer'));
const ads = computed(() => page.props.siteSettings?.ads ?? { enabled: false, slots: [] });
const consentDismissed = ref(true);
const upgradeTool = ref(null);
const upgradeOpen = ref(false);

function promptUpgrade(tool) {
    upgradeTool.value = tool;
    upgradeOpen.value = true;
}
provide('promptUpgrade', promptUpgrade);

watch(() => page.props.flash?.upgrade_tool, (slug) => {
    if (!slug) return;
    const tool = page.props.siteSettings.navigationTools.find((item) => item.slug === slug);
    if (tool) promptUpgrade(tool);
}, { immediate: true });

const slotsFor = (placement) => (ads.value.enabled ? (ads.value.slots || []).filter((slot) => slot.placement === placement) : []);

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
            kind="footer"
            :layout="footerBuilderLayout"
            :appearance="appearance"
            :user="user"
        />

        <UpgradeDialog
            v-if="upgradeTool"
            v-model:open="upgradeOpen"
            :title="upgradeTool.name + ' is a Pro tool'"
        />

        <div
            v-if="cookieConsent.enabled && !consentDismissed"
            class="fixed bottom-4 left-4 right-4 sm:left-auto sm:max-w-md z-50 rounded-lg border border-[#e6e6ee] bg-white p-4 shadow-lg space-y-3"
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
