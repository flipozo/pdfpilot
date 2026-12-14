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
    'sales-payments': '/admin/orders',
    'sales-member-plans': '/admin/member-plans',
    'sales-plans': '/admin/plans',
    'sales-credit-packs': '/admin/credit-packs',
    'sales-credit-ledger': '/admin/credit-ledger',
    'sales-coupons': '/admin/coupons',
    users: '/admin/users',
    'content-pages': '/admin/pages',
    'content-pages-create': '/admin/pages/create',
    'content-media': '/admin/media',
    'content-blog-posts': '/admin/posts/blog-posts',
    'content-blog-posts-create': '/admin/posts/blog-posts/create',
    'content-blog-categories': '/admin/posts/blog-categories',
    'content-blog-tags': '/admin/posts/tags',
    'content-faq': '/admin/faq',
    'content-messages': '/admin/messages',
    'content-contact-form': '/admin/contact-form',
    'content-announcement-bar': '/admin/announcement-bar',
    'content-header-builder': '/admin/header-builder',
    'content-footer-builder': '/admin/footer',
    'settings-store-setup': '/admin/settings/site-settings/site-setup',
    'settings-general': '/admin/settings/site-settings/general',
    'settings-appearance': '/admin/settings/site-settings/appearance',
    'settings-checkout': '/admin/settings/site-settings/checkout',
    'settings-email': '/admin/settings/email-configuration/mailing-settings',
    'settings-email-templates': '/admin/settings/email-configuration/email-templates',
    'settings-email-reminders': '/admin/settings/email-configuration/reminders',
    'settings-email-notifications': '/admin/settings/email-configuration/notifications',
    'settings-processing-engines': '/admin/settings/processing-engines',
    'settings-spam-protection': '/admin/settings/spam-protection',
    'settings-cookie-consent': '/admin/settings/cookie-consent',
    'settings-analytics': '/admin/settings/analytics',
    'settings-payment': '/admin/settings/payment',
    'settings-taxes': '/admin/settings/taxes',
    'settings-signin': '/admin/settings/social-login',
    'settings-regional-prices': '/admin/settings/regional-prices',
    'settings-backups': '/admin/settings/backups',
    'ads-slots': '/admin/ad-slots',
    'ads-settings': '/admin/ad-settings',
    'seo-settings': '/admin/seo/settings',
    'seo-sitemap': '/admin/seo/sitemap',
    'seo-robots': '/admin/seo/robots',
    'seo-webmaster': '/admin/seo/webmaster',
    'seo-redirects': '/admin/seo/redirects',
    'site-doctor': '/admin/site-doctor',
    'system-tools': '/admin/system-tools',
    'audit-log': '/admin/logs/audit-log',
    'email-logs': '/admin/logs/email-logs',
};

const PATH_TO_TAB = {
    ...Object.fromEntries(Object.entries(TAB_PATHS).map(([tab, path]) => [path, tab])),
    '/admin/settings': 'settings-store-setup',
    '/admin/settings/general': 'settings-general',
    '/admin/settings/appearance': 'settings-appearance',
    '/admin/settings/checkout': 'settings-checkout',
    '/admin/settings/site-setup': 'settings-store-setup',
    '/admin/settings/store-setup': 'settings-store-setup',
    '/admin/settings/site-settings/store-setup': 'settings-store-setup',
    '/admin/settings/email': 'settings-email',
    '/admin/settings/email-configuration/email': 'settings-email',
    '/admin/settings/email-templates': 'settings-email-templates',
    '/admin/settings/reminders': 'settings-email-reminders',
    '/admin/settings/email-notifications': 'settings-email-notifications',
    '/admin/sales/payments': 'sales-payments',
    '/admin/sales/member-plans': 'sales-member-plans',
    '/admin/sales/plans': 'sales-plans',
    '/admin/sales/credit-packs': 'sales-credit-packs',
    '/admin/sales/credit-ledger': 'sales-credit-ledger',
    '/admin/sales/coupons': 'sales-coupons',
    '/admin/regional-prices': 'settings-regional-prices',
    '/admin/sales/regional-prices': 'settings-regional-prices',
    '/admin/sales/payment-settings': 'settings-payment',
    '/admin/sales/taxes': 'settings-taxes',
    '/admin/settings/sign-in': 'settings-signin',
    '/admin/users/sign-in-settings': 'settings-signin',
    '/admin/blog-posts': 'content-blog-posts',
    '/admin/blog-posts/create': 'content-blog-posts-create',
    '/admin/blog-categories': 'content-blog-categories',
    '/admin/blog-tags': 'content-blog-tags',
    '/admin/posts/blog-tags': 'content-blog-tags',
    '/admin/content/pages': 'content-pages',
    '/admin/content/pages/create': 'content-pages-create',
    '/admin/content/media': 'content-media',
    '/admin/content/blog-posts': 'content-blog-posts',
    '/admin/content/blog-posts/create': 'content-blog-posts-create',
    '/admin/content/blog-categories': 'content-blog-categories',
    '/admin/content/blog-tags': 'content-blog-tags',
    '/admin/content/faq': 'content-faq',
    '/admin/content/messages': 'content-messages',
    '/admin/content/contact-form': 'content-contact-form',
    '/admin/content/announcement-bar': 'content-announcement-bar',
    '/admin/content/footer': 'content-footer-builder',
    '/admin/content/header-builder': 'content-header-builder',
    '/admin/ads/slots': 'ads-slots',
    '/admin/ads/settings': 'ads-settings',
    '/admin/seo-settings': 'seo-settings',
    '/admin/redirects': 'seo-redirects',
    '/admin/system/site-doctor': 'site-doctor',
    '/admin/system/tools': 'system-tools',
    '/admin/audit-log': 'audit-log',
    '/admin/system/audit-log': 'audit-log',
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

const handleKeydown = (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        const saveTabs = new Set([
            'content-contact-form',
            'content-announcement-bar',
            'content-header-builder',
            'content-footer-builder',
            'ads-slots',
            'ads-settings',
            'seo-settings',
            'seo-sitemap',
            'seo-robots',
            'seo-webmaster',
            'seo-redirects',
        ]);
        if (sectionGroup.value === 'settings' || saveTabs.has(activeTab.value)) {
            event.preventDefault();
            if (!saving.value) {
                saveSettings();
            }
        }
    }
};

onMounted(() => {
    window.addEventListener('popstate', syncTabFromLocation);
    window.addEventListener('hashchange', syncTabFromLocation);
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('popstate', syncTabFromLocation);
    window.removeEventListener('hashchange', syncTabFromLocation);
    window.removeEventListener('keydown', handleKeydown);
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
    facebook_client_id: props.settings.facebook_client_id || '',
    facebook_client_secret: '',
    apple_client_id: props.settings.apple_client_id || '',
    apple_client_secret: '',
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
    mailing_settings: {
        reply_to_name: props.settings.mailing_settings?.reply_to_name || '',
        reply_to_email: props.settings.mailing_settings?.reply_to_email || '',
        email_footer: props.settings.mailing_settings?.email_footer || '',
        admin_email: props.settings.mailing_settings?.admin_email || props.adminUser?.email || '',
    },
    email_reminders: {
        enabled: Boolean(props.settings.email_reminders?.enabled ?? false),
        trial_ending_enabled: Boolean(props.settings.email_reminders?.trial_ending_enabled ?? true),
        trial_ending_days: Number(props.settings.email_reminders?.trial_ending_days ?? 3),
        yearly_enabled: Boolean(props.settings.email_reminders?.yearly_enabled ?? true),
        yearly_days: Number(props.settings.email_reminders?.yearly_days ?? 30),
        half_yearly_enabled: Boolean(props.settings.email_reminders?.half_yearly_enabled ?? true),
        half_yearly_days: Number(props.settings.email_reminders?.half_yearly_days ?? 21),
        quarterly_enabled: Boolean(props.settings.email_reminders?.quarterly_enabled ?? true),
        quarterly_days: Number(props.settings.email_reminders?.quarterly_days ?? 14),
        monthly_enabled: Boolean(props.settings.email_reminders?.monthly_enabled ?? true),
        monthly_days: Number(props.settings.email_reminders?.monthly_days ?? 7),
    },
    email_notifications: Object.fromEntries(
        Object.entries(props.settings.email_notifications || {}).map(([key, item]) => [
            key,
            {
                enabled: Boolean(item?.enabled ?? true),
                subject: item?.subject || '',
                body_type: item?.body_type || 'default',
                custom_body: item?.custom_body || '',
            },
        ]),
    ),
    appearance: {
        brand_name: props.settings.appearance?.brand_name || 'PDFTools',
        logo_url: props.settings.appearance?.logo_url || '',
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
        sitemap_include_tools: Boolean(props.settings.seo_settings?.sitemap_include_tools ?? true),
        sitemap_include_blog: Boolean(props.settings.seo_settings?.sitemap_include_blog ?? true),
        sitemap_include_pages: Boolean(props.settings.seo_settings?.sitemap_include_pages ?? true),
        sitemap_default_priority: String(props.settings.seo_settings?.sitemap_default_priority ?? '0.8'),
        sitemap_default_changefreq: props.settings.seo_settings?.sitemap_default_changefreq || 'weekly',
        sitemap_excluded_paths: props.settings.seo_settings?.sitemap_excluded_paths || '',
        robots_txt: props.settings.seo_settings?.robots_txt || "User-agent: *\nAllow: /\n",
    },
    seo_pages: (props.settings.seo_pages || []).map((p) => ({ ...p })),
    seo_redirects: (props.settings.seo_redirects || []).map((r) => ({ ...r })),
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
    header_settings: {
        sticky: Boolean(props.settings.header_settings?.sticky ?? true),
        show_brand_text: Boolean(props.settings.header_settings?.show_brand_text ?? true),
        show_auth_buttons: Boolean(props.settings.header_settings?.show_auth_buttons ?? true),
        cta_label: props.settings.header_settings?.cta_label ?? 'Pricing',
        cta_url: props.settings.header_settings?.cta_url ?? '/pricing',
        links: (props.settings.header_settings?.links || []).map((l) => ({ ...l })),
    },
    footer_settings: {
        description: props.settings.footer_settings?.description || '',
        copyright: props.settings.footer_settings?.copyright || '',
        links: (props.settings.footer_settings?.links || []).map((l) => ({ ...l })),
    },
    header_layouts: props.settings.header_layouts || [],
    footer_layouts: props.settings.footer_layouts || [],
    payment_settings: {
        currency: props.settings.payment_settings?.currency || 'USD',
        number_format: props.settings.payment_settings?.number_format || 'comma_dot',
        currency_format: props.settings.payment_settings?.currency_format || 'symbol_before',
        stripe_enabled: Boolean(props.settings.payment_settings?.stripe_enabled ?? true),
        invoice_prefix: props.settings.payment_settings?.invoice_prefix || 'INV-',
        min_receipt_number: Number(props.settings.payment_settings?.min_receipt_number ?? 1),
        gateway_order: props.settings.payment_settings?.gateway_order || ['stripe', 'paypal', 'razorpay'],
        gateways: {
            stripe: {
                mode: props.settings.payment_settings?.gateways?.stripe?.mode || 'live',
                test_key: props.settings.payment_settings?.gateways?.stripe?.test_key || '',
                test_secret: props.settings.payment_settings?.gateways?.stripe?.test_secret || '',
                webhook_secret: props.settings.payment_settings?.gateways?.stripe?.webhook_secret || '',
            },
            paypal: {
                enabled: Boolean(props.settings.payment_settings?.gateways?.paypal?.enabled ?? false),
                mode: props.settings.payment_settings?.gateways?.paypal?.mode || 'live',
                live_client_id: props.settings.payment_settings?.gateways?.paypal?.live_client_id || '',
                live_secret: props.settings.payment_settings?.gateways?.paypal?.live_secret || '',
                test_client_id: props.settings.payment_settings?.gateways?.paypal?.test_client_id || '',
                test_secret: props.settings.payment_settings?.gateways?.paypal?.test_secret || '',
            },
            razorpay: {
                enabled: Boolean(props.settings.payment_settings?.gateways?.razorpay?.enabled ?? false),
                mode: props.settings.payment_settings?.gateways?.razorpay?.mode || 'live',
                live_key: props.settings.payment_settings?.gateways?.razorpay?.live_key || '',
                live_secret: props.settings.payment_settings?.gateways?.razorpay?.live_secret || '',
                live_webhook_secret: props.settings.payment_settings?.gateways?.razorpay?.live_webhook_secret || '',
                test_key: props.settings.payment_settings?.gateways?.razorpay?.test_key || '',
                test_secret: props.settings.payment_settings?.gateways?.razorpay?.test_secret || '',
                test_webhook_secret: props.settings.payment_settings?.gateways?.razorpay?.test_webhook_secret || '',
            },
        },
    },
    store_settings: {
        store_name: props.settings.store_settings?.store_name || 'PDFTools',
        support_email: props.settings.store_settings?.support_email || '',
        business_address: props.settings.store_settings?.business_address || '',
        tax_id: props.settings.store_settings?.tax_id || '',
        prices_include_tax: Boolean(props.settings.store_settings?.prices_include_tax ?? false),
        enable_coupons: Boolean(props.settings.store_settings?.enable_coupons ?? true),
        enable_regional_pricing: Boolean(props.settings.store_settings?.enable_regional_pricing ?? true),
        receipt_footer: props.settings.store_settings?.receipt_footer || 'Thank you for your business!',
    },
    signin_settings: {
        registration_enabled: Boolean(props.settings.signin_settings?.registration_enabled ?? true),
        require_email_verification: Boolean(props.settings.signin_settings?.require_email_verification ?? true),
        social_login_enabled: Boolean(props.settings.signin_settings?.social_login_enabled ?? true),
        google_enabled: Boolean(props.settings.signin_settings?.google_enabled ?? true),
        github_enabled: Boolean(props.settings.signin_settings?.github_enabled ?? true),
        facebook_enabled: Boolean(props.settings.signin_settings?.facebook_enabled ?? true),
        apple_enabled: Boolean(props.settings.signin_settings?.apple_enabled ?? true),
        google_storage: props.settings.signin_settings?.google_storage || 'env',
        github_storage: props.settings.signin_settings?.github_storage || 'env',
        facebook_storage: props.settings.signin_settings?.facebook_storage || 'env',
        apple_storage: props.settings.signin_settings?.apple_storage || 'env',
    },
    backup_settings: {
        default_scope: props.settings.backup_settings?.default_scope || 'db',
        schedule_enabled: Boolean(props.settings.backup_settings?.schedule_enabled ?? false),
        schedule_frequency: props.settings.backup_settings?.schedule_frequency || 'daily',
        schedule_time: props.settings.backup_settings?.schedule_time || '02:00',
        verify_backup: Boolean(props.settings.backup_settings?.verify_backup ?? true),
        encryption_enabled: Boolean(props.settings.backup_settings?.encryption_enabled ?? false),
        archive_password: '',
        keep_all_days: props.settings.backup_settings?.keep_all_days ?? 7,
        keep_daily_days: props.settings.backup_settings?.keep_daily_days ?? 16,
        keep_weekly_weeks: props.settings.backup_settings?.keep_weekly_weeks ?? 8,
        keep_monthly_months: props.settings.backup_settings?.keep_monthly_months ?? 4,
        keep_yearly_years: props.settings.backup_settings?.keep_yearly_years ?? 2,
        max_storage_mb: props.settings.backup_settings?.max_storage_mb ?? 5000,
    },
    binaries: Object.fromEntries(
        Object.entries(props.settings.binaries || {}).map(([key, info]) => [key, info.path]),
    ),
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
        if (activeTab.value === 'content-header-builder') {
            form.header_layouts = JSON.parse(window.localStorage.getItem('pdfpilot-header-layout-builder') || '[]');
        }
        if (activeTab.value === 'content-footer-builder') {
            form.footer_layouts = JSON.parse(window.localStorage.getItem('pdfpilot-footer-layout-builder') || '[]');
        }

        const res = await apiRequest('/admin/settings', 'PATCH', {
            ...form,
            max_file_size_mb: Number(form.max_file_size_mb),
            max_files_per_job: Number(form.max_files_per_job),
            file_ttl_minutes: Number(form.file_ttl_minutes),
            spam_protection: {
                ...form.spam_protection,
                rate_limit_per_minute: Number(form.spam_protection.rate_limit_per_minute),
            },
            backup_settings: {
                ...form.backup_settings,
                keep_all_days: Number(form.backup_settings.keep_all_days),
                keep_daily_days: Number(form.backup_settings.keep_daily_days),
                keep_weekly_weeks: Number(form.backup_settings.keep_weekly_weeks),
                keep_monthly_months: Number(form.backup_settings.keep_monthly_months),
                keep_yearly_years: Number(form.backup_settings.keep_yearly_years),
                max_storage_mb: Number(form.backup_settings.max_storage_mb),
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
    if (tab === 'users') return 'users';
    if (tab.startsWith('content-')) return 'content';
    if (tab.startsWith('settings-')) return 'settings';
    if (tab.startsWith('ads-') || tab.startsWith('seo-')) return 'marketing';
    return 'system';
});
</script>

<template>
    <AdminLayout
        :current-path="currentPath"
        :user="adminUser"
        :no-padding="sectionGroup === 'settings' || ['seo-settings', 'seo-robots', 'seo-webmaster'].includes(activeTab)"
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
            @navigate-tab="activeTab = $event"
        />

        <SettingsSection
            v-else-if="sectionGroup === 'settings'"
            :active-tab="activeTab"
            :settings="settings"
            :sales="sales"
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
            @select-tab="activeTab = $event"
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
