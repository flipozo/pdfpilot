<script setup>
import { computed, defineAsyncComponent, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { AdminLayout, useToast } from '@flipozo/admin-ui';
import { apiRequest } from './api';

const OverviewAndToolsSection = defineAsyncComponent(() => import('./Sections/OverviewAndToolsSection.vue'));
const SalesSection = defineAsyncComponent(() => import('./Sections/SalesSection.vue'));
const UsersSection = defineAsyncComponent(() => import('./Sections/UsersSection.vue'));
const ContentSection = defineAsyncComponent(() => import('./Sections/ContentSection.vue'));
const SettingsSection = defineAsyncComponent(() => import('./Sections/SettingsSection.vue'));
const MarketingSection = defineAsyncComponent(() => import('./Sections/MarketingSection.vue'));
const SystemSection = defineAsyncComponent(() => import('./Sections/SystemSection.vue'));

const props = defineProps({
    stats: { type: Object, required: true },
    recentJobs: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    toolsCatalog: { type: Array, default: () => [] },
    sales: { type: Object, required: true },
    content: { type: Object, required: true },
    mediaItems: { type: Array, default: () => [] },
    backups: { type: Array, default: () => [] },
    doctor: { type: Object, required: true },
    auditLogs: { type: Array, default: () => [] },
    adminUser: { type: Object, required: true },
});

const TAB_PATHS = {
    overview: '/admin',
    tools: '/admin/tools',
    jobs: '/admin/jobs',
    'sales-payments': '/admin/sales/payments',
    'sales-member-plans': '/admin/sales/member-plans',
    'sales-plans': '/admin/sales/plans',
    'sales-credit-packs': '/admin/sales/credit-packs',
    'sales-credit-ledger': '/admin/sales/credit-ledger',
    'sales-coupons': '/admin/sales/coupons',
    'sales-regional-prices': '/admin/sales/regional-prices',
    'sales-taxes': '/admin/sales/taxes',
    'sales-payment-settings': '/admin/sales/payment-settings',
    users: '/admin/users',
    'users-signin-settings': '/admin/users/sign-in-settings',
    'content-pages': '/admin/content/pages',
    'content-media': '/admin/content/media',
    'content-blog-posts': '/admin/content/blog-posts',
    'content-blog-categories': '/admin/content/blog-categories',
    'content-faq': '/admin/content/faq',
    'content-messages': '/admin/content/messages',
    'content-contact-form': '/admin/content/contact-form',
    'content-announcement-bar': '/admin/content/announcement-bar',
    'content-footer': '/admin/content/footer',
    'settings-general': '/admin/settings/general',
    'settings-appearance': '/admin/settings/appearance',
    'settings-email': '/admin/settings/email',
    'settings-email-templates': '/admin/settings/email-templates',
    'settings-processing-engines': '/admin/settings/processing-engines',
    'settings-spam-protection': '/admin/settings/spam-protection',
    'settings-cookie-consent': '/admin/settings/cookie-consent',
    'settings-analytics': '/admin/settings/analytics',
    'ads-slots': '/admin/ads/slots',
    'ads-settings': '/admin/ads/settings',
    'seo-settings': '/admin/seo/settings',
    'seo-pages': '/admin/seo/pages',
    'seo-redirects': '/admin/seo/redirects',
    'localization-languages': '/admin/localization/languages',
    'localization-translations': '/admin/localization/translations',
    'site-doctor': '/admin/system/site-doctor',
    'system-tools': '/admin/system/tools',
    'audit-log': '/admin/system/audit-log',
};

const PATH_TO_TAB = {
    ...Object.fromEntries(Object.entries(TAB_PATHS).map(([tab, path]) => [path, tab])),
    '/admin/settings': 'settings-general',
};

const resolveTabFromLocation = () => {
    if (typeof window === 'undefined') {
        return 'overview';
    }
    const cleanPath = window.location.pathname.replace(/\/+$/, '') || '/admin';
    if (PATH_TO_TAB[cleanPath]) {
        return PATH_TO_TAB[cleanPath];
    }
    if (window.location.hash) {
        const hashTab = window.location.hash.slice(1);
        if (TAB_PATHS[hashTab]) {
            return hashTab;
        }
    }
    return 'overview';
};

const toast = useToast();
const activeTab = ref(resolveTabFromLocation());
const currentPath = computed(() => TAB_PATHS[activeTab.value] || '/admin');
const saving = ref(false);

const syncTabFromLocation = () => {
    activeTab.value = resolveTabFromLocation();
};

watch(activeTab, (tab) => {
    if (typeof window === 'undefined') {
        return;
    }
    const targetPath = TAB_PATHS[tab];
    if (targetPath && window.location.pathname !== targetPath) {
        window.history.pushState(null, '', targetPath);
    }
});

onMounted(() => {
    window.addEventListener('popstate', syncTabFromLocation);
    window.addEventListener('hashchange', syncTabFromLocation);
});

onUnmounted(() => {
    window.removeEventListener('popstate', syncTabFromLocation);
    window.removeEventListener('hashchange', syncTabFromLocation);
});

const form = reactive({
    app_name: props.settings.app_name || 'PDFTools',
    app_url: props.settings.app_url || window.location.origin,
    site_description: props.settings.site_description || '',
    shared_hosting: Boolean(props.settings.shared_hosting),
    one_click_login: Boolean(props.settings.one_click_login),
    max_file_size_mb: props.settings.max_file_size_mb ?? 20,
    max_files_per_job: props.settings.max_files_per_job ?? 10,
    file_ttl_minutes: props.settings.file_ttl_minutes ?? 60,
    queue_connection: props.settings.queue_connection || 'sync',
    pdf_driver: props.settings.pdf_driver || 'dompdf',
    gotenberg_url: props.settings.gotenberg_url || '',
    google_client_id: props.settings.google_client_id || '',
    google_client_secret: '',
    github_client_id: props.settings.github_client_id || '',
    github_client_secret: '',
    stripe_key: props.settings.stripe_key || '',
    stripe_secret: '',
    stripe_price_pro_monthly: props.settings.stripe_price_pro_monthly || '',
    stripe_price_pro_yearly: props.settings.stripe_price_pro_yearly || '',
    mail: {
        mailer: props.settings.mail?.mailer || 'log',
        host: props.settings.mail?.host || '127.0.0.1',
        port: props.settings.mail?.port || '2525',
        username: props.settings.mail?.username || '',
        password: '',
        scheme: props.settings.mail?.scheme || '',
        from_address: props.settings.mail?.from_address || 'hello@example.com',
        from_name: props.settings.mail?.from_name || 'PDFTools',
    },
    appearance: {
        brand_name: props.settings.appearance?.brand_name || 'PDFTools',
        primary_color: props.settings.appearance?.primary_color || '#2563eb',
        footer_text: props.settings.appearance?.footer_text || '',
        show_pricing: props.settings.appearance?.show_pricing ?? true,
        show_scan_to_pdf: props.settings.appearance?.show_scan_to_pdf ?? true,
    },
    email_templates: {
        welcome_subject: props.settings.email_templates?.welcome_subject || '',
        welcome_body: props.settings.email_templates?.welcome_body || '',
        verify_email_subject: props.settings.email_templates?.verify_email_subject || '',
        verify_email_body: props.settings.email_templates?.verify_email_body || '',
        reset_password_subject: props.settings.email_templates?.reset_password_subject || '',
        reset_password_body: props.settings.email_templates?.reset_password_body || '',
    },
    spam_protection: {
        honeypot_enabled: Boolean(props.settings.spam_protection?.honeypot_enabled ?? true),
        captcha_provider: props.settings.spam_protection?.captcha_provider || 'none',
        captcha_site_key: props.settings.spam_protection?.captcha_site_key || '',
        captcha_secret_key: '',
        rate_limit_per_minute: props.settings.spam_protection?.rate_limit_per_minute ?? 20,
        blocked_email_domains: props.settings.spam_protection?.blocked_email_domains || '',
    },
    cookie_consent: {
        enabled: Boolean(props.settings.cookie_consent?.enabled ?? false),
        title: props.settings.cookie_consent?.title || 'We value your privacy',
        message: props.settings.cookie_consent?.message || '',
        accept_text: props.settings.cookie_consent?.accept_text || 'Accept',
        decline_text: props.settings.cookie_consent?.decline_text || 'Decline',
        privacy_url: props.settings.cookie_consent?.privacy_url || '/privacy',
    },
    analytics: {
        ga_measurement_id: props.settings.analytics?.ga_measurement_id || '',
        custom_head_code: props.settings.analytics?.custom_head_code || '',
        custom_body_code: props.settings.analytics?.custom_body_code || '',
    },
    ad_settings: {
        enabled: Boolean(props.settings.ad_settings?.enabled ?? false),
        hide_ads_for_pro: Boolean(props.settings.ad_settings?.hide_ads_for_pro ?? true),
        adsense_publisher_id: props.settings.ad_settings?.adsense_publisher_id || '',
        ads_txt: props.settings.ad_settings?.ads_txt || '',
    },
    ad_slots: (props.settings.ad_slots || []).map((s) => ({ ...s })),
    seo_settings: {
        title_suffix: props.settings.seo_settings?.title_suffix ?? ' — PDFTools',
        default_description: props.settings.seo_settings?.default_description || '',
        default_og_image: props.settings.seo_settings?.default_og_image || '',
        sitemap_enabled: Boolean(props.settings.seo_settings?.sitemap_enabled ?? true),
        robots_txt: props.settings.seo_settings?.robots_txt || "User-agent: *\nAllow: /\n",
    },
    seo_pages: (props.settings.seo_pages || []).map((p) => ({ ...p })),
    seo_redirects: (props.settings.seo_redirects || []).map((r) => ({ ...r })),
    languages: (props.settings.languages || []).map((l) => ({ ...l })),
    translations: JSON.parse(JSON.stringify(props.settings.translations || { en: {} })),
    contact_form: {
        enabled: Boolean(props.settings.contact_form?.enabled ?? true),
        title: props.settings.contact_form?.title || 'Contact Us',
        subtitle: props.settings.contact_form?.subtitle || '',
        recipient_email: props.settings.contact_form?.recipient_email || '',
        success_message: props.settings.contact_form?.success_message || 'Thanks! Your message has been received.',
    },
    announcement_bar: {
        enabled: Boolean(props.settings.announcement_bar?.enabled ?? false),
        text: props.settings.announcement_bar?.text || '',
        link_text: props.settings.announcement_bar?.link_text || '',
        link_url: props.settings.announcement_bar?.link_url || '',
        bg_color: props.settings.announcement_bar?.bg_color || '#2563eb',
        dismissible: Boolean(props.settings.announcement_bar?.dismissible ?? true),
    },
    footer_settings: {
        description: props.settings.footer_settings?.description || '',
        copyright: props.settings.footer_settings?.copyright || '',
        links: (props.settings.footer_settings?.links || []).map((l) => ({ ...l })),
    },
    payment_settings: {
        currency: props.settings.payment_settings?.currency || 'USD',
        stripe_enabled: Boolean(props.settings.payment_settings?.stripe_enabled ?? true),
        manual_payments_enabled: Boolean(props.settings.payment_settings?.manual_payments_enabled ?? true),
        invoice_prefix: props.settings.payment_settings?.invoice_prefix || 'INV-',
    },
    signin_settings: {
        registration_enabled: Boolean(props.settings.signin_settings?.registration_enabled ?? true),
        require_email_verification: Boolean(props.settings.signin_settings?.require_email_verification ?? true),
    },
    binaries: Object.fromEntries(
        Object.entries(props.settings.binaries || {}).map(([key, info]) => [key, info.path]),
    ),
});

const breadcrumbs = computed(() => {
    const labels = {
        overview: 'Dashboard',
        tools: 'Tools',
        jobs: 'Tool Jobs',
        users: 'Members',
        'users-signin-settings': 'Users — Sign-in settings',
        'sales-payments': 'Sales — Payments',
        'sales-member-plans': 'Sales — Member Plans',
        'sales-plans': 'Sales — Plans',
        'sales-credit-packs': 'Sales — Credit Packs',
        'sales-credit-ledger': 'Sales — Credit Ledger',
        'sales-coupons': 'Sales — Coupons',
        'sales-regional-prices': 'Sales — Regional Prices',
        'sales-taxes': 'Sales — Taxes',
        'sales-payment-settings': 'Sales — Payment settings',
        'content-pages': 'Content — Pages',
        'content-media': 'Content — Media Library',
        'content-blog-posts': 'Content — Blog Posts',
        'content-blog-categories': 'Content — Blog Categories',
        'content-faq': 'Content — FAQ',
        'content-messages': 'Content — Messages',
        'content-contact-form': 'Content — Contact form',
        'content-announcement-bar': 'Content — Announcement bar',
        'content-footer': 'Content — Footer',
        'settings-general': 'Settings — General',
        'settings-appearance': 'Settings — Appearance',
        'settings-email': 'Settings — E-mail',
        'settings-email-templates': 'Settings — E-mail templates',
        'settings-processing-engines': 'Settings — Processing engines',
        'settings-spam-protection': 'Settings — Spam protection',
        'settings-cookie-consent': 'Settings — Cookie consent',
        'settings-analytics': 'Settings — Analytics & custom code',
        'ads-slots': 'Ads — Ad Slots',
        'ads-settings': 'Ads — Ad settings',
        'seo-settings': 'SEO — SEO settings',
        'seo-pages': 'SEO — Page Titles & Descriptions',
        'seo-redirects': 'SEO — Redirects',
        'localization-languages': 'Localization — Languages',
        'localization-translations': 'Localization — Translations',
        'site-doctor': 'Site Doctor',
        'system-tools': 'System tools',
        'audit-log': 'Audit Log',
    };
    return [
        { label: 'Admin', href: '/admin' },
        { label: labels[activeTab.value] || 'Overview' },
    ];
});

const handleNavigate = (href, event) => {
    if (href.startsWith('#')) {
        event?.preventDefault();
        activeTab.value = href.slice(1);
        return;
    }
    const cleanHref = href.replace(/\/+$/, '') || '/';
    if (PATH_TO_TAB[cleanHref]) {
        event?.preventDefault();
        activeTab.value = PATH_TO_TAB[cleanHref];
        return;
    }
    window.location.href = href;
};

const handleLogout = async () => {
    await apiRequest('/logout', 'POST');
    window.location.href = '/';
};

const saveSettings = async () => {
    saving.value = true;
    try {
        const res = await apiRequest('/admin/settings', 'PATCH', {
            ...form,
            max_file_size_mb: Number(form.max_file_size_mb),
            max_files_per_job: Number(form.max_files_per_job),
            file_ttl_minutes: Number(form.file_ttl_minutes),
            spam_protection: {
                ...form.spam_protection,
                rate_limit_per_minute: Number(form.spam_protection.rate_limit_per_minute),
            },
        });
        toast.success('Settings saved', res.message || 'Configuration updated.');
    } catch (err) {
        toast.error('Failed to save settings', err.message);
    } finally {
        saving.value = false;
    }
};

const sectionGroup = computed(() => {
    const tab = activeTab.value;
    if (tab === 'overview' || tab === 'jobs' || tab === 'tools') return 'overview';
    if (tab.startsWith('sales-')) return 'sales';
    if (tab === 'users' || tab === 'users-signin-settings') return 'users';
    if (tab.startsWith('content-')) return 'content';
    if (tab.startsWith('settings-')) return 'settings';
    if (tab.startsWith('ads-') || tab.startsWith('seo-') || tab.startsWith('localization-')) return 'marketing';
    return 'system';
});
</script>

<template>
    <AdminLayout
        :current-path="currentPath"
        :breadcrumbs="breadcrumbs"
        :user="adminUser"
        @navigate="handleNavigate"
        @logout="handleLogout"
        @profile="handleNavigate('/profile')"
    >
        <OverviewAndToolsSection
            v-if="sectionGroup === 'overview'"
            :active-tab="activeTab"
            :stats="stats"
            :recent-jobs="recentJobs"
            :tools-catalog="toolsCatalog"
            :form="form"
            @navigate-tab="activeTab = $event"
        />

        <SalesSection
            v-else-if="sectionGroup === 'sales'"
            :active-tab="activeTab"
            :sales="sales"
            :users="users"
            :settings="settings"
            :form="form"
            :saving="saving"
            @save="saveSettings"
        />

        <UsersSection
            v-else-if="sectionGroup === 'users'"
            :active-tab="activeTab"
            :users="users"
            :settings="settings"
            :form="form"
            :saving="saving"
            @save="saveSettings"
        />

        <ContentSection
            v-else-if="sectionGroup === 'content'"
            :active-tab="activeTab"
            :content="content"
            :media-items="mediaItems"
            :form="form"
            :saving="saving"
            @save="saveSettings"
        />

        <SettingsSection
            v-else-if="sectionGroup === 'settings'"
            :active-tab="activeTab"
            :settings="settings"
            :admin-user="adminUser"
            :form="form"
            :saving="saving"
            @update:active-tab="activeTab = $event"
            @save="saveSettings"
        />

        <MarketingSection
            v-else-if="sectionGroup === 'marketing'"
            :active-tab="activeTab"
            :form="form"
            :saving="saving"
            @save="saveSettings"
        />

        <SystemSection
            v-else
            :active-tab="activeTab"
            :doctor="doctor"
            :backups="backups"
            :audit-logs="auditLogs"
        />
    </AdminLayout>
</template>
