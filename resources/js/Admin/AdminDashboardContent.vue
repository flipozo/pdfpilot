<script setup>
import { computed, reactive, ref } from 'vue';
import {
    AdminLayout,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    FormField,
    FormSection,
    Input,
    PageHeader,
    StatsCard,
    StatusBadge,
    Switch,
    Textarea,
    useToast,
} from '@flipozo/admin-ui';
import {
    Activity,
    AlertTriangle,
    CheckCircle2,
    FileText,
    HardDrive,
    Heart,
    LayoutDashboard,
    Mail,
    Plus,
    RefreshCw,
    RotateCcw,
    Send,
    Settings,
    Trash2,
    Users,
    Wrench,
    Zap,
} from '@lucide/vue';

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

const toast = useToast();
const activeTab = ref('overview');
const saving = ref(false);
const cleaning = ref(false);
const updatingRoleId = ref(null);
const runningDoctor = ref(false);
const runningTool = ref(null);
const loadingLogs = ref(false);
const sendingTestEmail = ref(false);
const testEmailTo = ref(props.adminUser.email || '');
const logSearch = ref('');
const logActionFilter = ref('');

const userRows = ref(props.users.map((u) => ({ ...u })));
const doctorReport = ref(props.doctor);
const auditLogRows = ref(props.auditLogs);
const pagesList = ref((props.content?.pages || []).map((p) => ({ ...p })));
const categoriesList = ref((props.content?.blogCategories || []).map((c) => ({ ...c })));
const postsList = ref((props.content?.blogPosts || []).map((p) => ({ ...p })));
const faqsList = ref((props.content?.faqs || []).map((f) => ({ ...f })));
const messagesList = ref((props.content?.messages || []).map((m) => ({ ...m })));
const mediaList = ref((props.mediaItems || []).map((m) => ({ ...m })));
const backupsList = ref((props.backups || []).map((b) => ({ ...b })));
const uploadingMedia = ref(false);

const newPage = reactive({ title: '', slug: '', meta_description: '', content: '', is_published: true });
const newCategory = reactive({ name: '', slug: '', description: '' });
const newPost = reactive({ title: '', slug: '', blog_category_id: '', excerpt: '', content: '', is_published: true });
const newFaq = reactive({ question: '', answer: '', category: 'General', sort_order: 0, is_published: true });

const toolsList = ref((props.toolsCatalog || []).map((t) => ({ ...t })));
const toolSearch = ref('');
const plansList = ref((props.sales?.plans || []).map((p) => ({ ...p })));
const memberPlansList = ref((props.sales?.memberPlans || []).map((m) => ({ ...m })));
const creditPacksList = ref((props.sales?.creditPacks || []).map((c) => ({ ...c })));
const creditLedgersList = ref((props.sales?.creditLedgers || []).map((l) => ({ ...l })));
const couponsList = ref((props.sales?.coupons || []).map((c) => ({ ...c })));
const regionalPricesList = ref((props.sales?.regionalPrices || []).map((r) => ({ ...r })));
const taxRatesList = ref((props.sales?.taxRates || []).map((t) => ({ ...t })));
const paymentsList = ref((props.sales?.payments || []).map((p) => ({ ...p })));

const newPlan = reactive({
    name: '',
    slug: '',
    description: '',
    price_monthly_cents: 900,
    price_yearly_cents: 9000,
    currency: 'USD',
    stripe_price_monthly: '',
    stripe_price_yearly: '',
    jobs_per_day: 200,
    max_file_size_mb: 100,
    max_files_per_job: 25,
    is_active: true,
    is_featured: false,
});
const newMemberPlan = reactive({ user_id: '', plan_id: '', billing_cycle: 'monthly', status: 'active' });
const newCreditPack = reactive({ name: '', credits: 100, price_cents: 500, currency: 'USD', stripe_price_id: '', is_active: true });
const newCreditAdjust = reactive({ user_id: '', delta: 50, reason: 'Admin grant', reference: '' });
const newCoupon = reactive({ code: '', discount_type: 'percent', discount_value: 20, max_uses: '', expires_at: '', is_active: true });
const newRegionalPrice = reactive({ plan_id: '', country_code: 'IN', currency: 'INR', price_monthly_cents: 49900, price_yearly_cents: 499000 });
const newTaxRate = reactive({ name: 'GST', country_code: 'IN', rate_percent: 18, is_inclusive: false, is_active: true });
const newPayment = reactive({ user_id: '', plan_id: '', credit_pack_id: '', amount_cents: 900, currency: 'USD', status: 'paid', provider: 'manual', notes: '' });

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

const selectedLangCode = ref(form.languages[0]?.code || 'en');
const newTransKey = ref('');
const newTransVal = ref('');

const addAdSlot = () => {
    form.ad_slots.push({
        id: `slot-${Date.now()}`,
        name: 'Custom Slot',
        placement: 'tool_bottom',
        code: '',
        enabled: true,
    });
};

const removeAdSlot = (idx) => {
    form.ad_slots.splice(idx, 1);
};

const addSeoPage = () => {
    form.seo_pages.push({ path: '/new-page', title: '', description: '', noindex: false });
};

const removeSeoPage = (idx) => {
    form.seo_pages.splice(idx, 1);
};

const addSeoRedirect = () => {
    form.seo_redirects.push({ from_path: '/old-path', to_url: '/', status_code: 301, enabled: true });
};

const removeSeoRedirect = (idx) => {
    form.seo_redirects.splice(idx, 1);
};

const addLanguage = () => {
    const code = `lang${form.languages.length + 1}`;
    form.languages.push({ code, name: 'New Language', native_name: 'New Language', rtl: false, enabled: true, is_default: false });
    if (!form.translations[code]) {
        form.translations[code] = { ...(form.translations.en || {}) };
    }
};

const setDefaultLanguage = (idx) => {
    form.languages.forEach((l, i) => {
        l.is_default = i === idx;
        if (i === idx) l.enabled = true;
    });
};

const removeLanguage = (idx) => {
    if (form.languages.length <= 1) return;
    const removed = form.languages.splice(idx, 1)[0];
    if (removed?.is_default && form.languages[0]) {
        form.languages[0].is_default = true;
    }
};

const addTranslationKey = () => {
    const k = newTransKey.value.trim();
    if (!k) return;
    if (!form.translations[selectedLangCode.value]) {
        form.translations[selectedLangCode.value] = {};
    }
    form.translations[selectedLangCode.value][k] = newTransVal.value;
    newTransKey.value = '';
    newTransVal.value = '';
};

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
        { label: 'Admin', href: '#overview' },
        { label: labels[activeTab.value] || 'Overview' },
    ];
});

const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const apiRequest = async (url, method, payload = null) => {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': getXsrfToken(),
        },
        body: payload ? JSON.stringify(payload) : null,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstError || data.message || `Request failed (${response.status})`);
    }
    return data;
};

const handleNavigate = (href) => {
    if (href.startsWith('#')) {
        activeTab.value = href.slice(1);
        if (activeTab.value === 'audit-log') {
            refreshAuditLogs();
        }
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

const sendTestEmail = async () => {
    sendingTestEmail.value = true;
    try {
        const res = await apiRequest('/admin/settings/test-email', 'POST', {
            to: testEmailTo.value,
        });
        toast.success('Test email sent', res.message);
    } catch (err) {
        toast.error('Test email failed', err.message);
    } finally {
        sendingTestEmail.value = false;
    }
};

const runCleanup = async () => {
    cleaning.value = true;
    try {
        const res = await apiRequest('/admin/cleanup', 'POST');
        toast.success('Cleanup complete', res.message);
    } catch (err) {
        toast.error('Cleanup failed', err.message);
    } finally {
        cleaning.value = false;
    }
};

const toggleRole = async (userRow) => {
    const nextRole = userRow.role === 'admin' ? 'user' : 'admin';
    updatingRoleId.value = userRow.id;
    try {
        const res = await apiRequest(`/admin/users/${userRow.id}/role`, 'PATCH', { role: nextRole });
        userRow.role = res.role;
        toast.success('Role updated', `${userRow.name} is now ${res.role}.`);
    } catch (err) {
        toast.error('Cannot update role', err.message);
    } finally {
        updatingRoleId.value = null;
    }
};

const addFooterLink = () => {
    form.footer_settings.links.push({ label: 'New Link', url: '/' });
};

const removeFooterLink = (idx) => {
    form.footer_settings.links.splice(idx, 1);
};

const createPage = async () => {
    try {
        const res = await apiRequest('/admin/content/pages', 'POST', newPage);
        pagesList.value.unshift(res.page);
        Object.assign(newPage, { title: '', slug: '', meta_description: '', content: '', is_published: true });
        toast.success('Page created');
    } catch (err) {
        toast.error('Failed to create page', err.message);
    }
};

const deletePage = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/pages/${id}`, 'DELETE');
        pagesList.value.splice(idx, 1);
        toast.success('Page deleted');
    } catch (err) {
        toast.error('Failed to delete page', err.message);
    }
};

const createCategory = async () => {
    try {
        const res = await apiRequest('/admin/content/blog-categories', 'POST', newCategory);
        categoriesList.value.push(res.category);
        Object.assign(newCategory, { name: '', slug: '', description: '' });
        toast.success('Category created');
    } catch (err) {
        toast.error('Failed to create category', err.message);
    }
};

const deleteCategory = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/blog-categories/${id}`, 'DELETE');
        categoriesList.value.splice(idx, 1);
        toast.success('Category deleted');
    } catch (err) {
        toast.error('Failed to delete category', err.message);
    }
};

const createPost = async () => {
    try {
        const res = await apiRequest('/admin/content/blog-posts', 'POST', {
            ...newPost,
            blog_category_id: newPost.blog_category_id ? Number(newPost.blog_category_id) : null,
        });
        postsList.value.unshift(res.post);
        Object.assign(newPost, { title: '', slug: '', blog_category_id: '', excerpt: '', content: '', is_published: true });
        toast.success('Blog post published');
    } catch (err) {
        toast.error('Failed to create post', err.message);
    }
};

const deletePost = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/blog-posts/${id}`, 'DELETE');
        postsList.value.splice(idx, 1);
        toast.success('Post deleted');
    } catch (err) {
        toast.error('Failed to delete post', err.message);
    }
};

const createFaq = async () => {
    try {
        const res = await apiRequest('/admin/content/faqs', 'POST', {
            ...newFaq,
            sort_order: Number(newFaq.sort_order),
        });
        faqsList.value.push(res.faq);
        Object.assign(newFaq, { question: '', answer: '', category: 'General', sort_order: 0, is_published: true });
        toast.success('FAQ added');
    } catch (err) {
        toast.error('Failed to add FAQ', err.message);
    }
};

const deleteFaq = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/faqs/${id}`, 'DELETE');
        faqsList.value.splice(idx, 1);
        toast.success('FAQ deleted');
    } catch (err) {
        toast.error('Failed to delete FAQ', err.message);
    }
};

const toggleMessageRead = async (msg) => {
    try {
        const res = await apiRequest(`/admin/content/messages/${msg.id}/read`, 'PATCH');
        msg.is_read = res.is_read;
    } catch (err) {
        toast.error('Failed to update message', err.message);
    }
};

const deleteMessage = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/messages/${id}`, 'DELETE');
        messagesList.value.splice(idx, 1);
        toast.success('Message deleted');
    } catch (err) {
        toast.error('Failed to delete message', err.message);
    }
};

const filteredTools = computed(() => {
    const q = toolSearch.value.trim().toLowerCase();
    if (!q) return toolsList.value;
    return toolsList.value.filter(
        (t) => t.name.toLowerCase().includes(q) || t.slug.toLowerCase().includes(q) || t.category.toLowerCase().includes(q),
    );
});

const saveToolOverrides = async () => {
    saving.value = true;
    try {
        const overrides = {};
        for (const t of toolsList.value) {
            overrides[t.slug] = { enabled: Boolean(t.enabled), tier: t.tier };
        }
        await apiRequest('/admin/settings', 'PATCH', {
            ...form,
            max_file_size_mb: Number(form.max_file_size_mb),
            max_files_per_job: Number(form.max_files_per_job),
            file_ttl_minutes: Number(form.file_ttl_minutes),
            spam_protection: {
                ...form.spam_protection,
                rate_limit_per_minute: Number(form.spam_protection.rate_limit_per_minute),
            },
            tool_overrides: overrides,
        });
        toast.success('Tools updated', 'Tool availability and tiers saved.');
    } catch (err) {
        toast.error('Failed to save tools', err.message);
    } finally {
        saving.value = false;
    }
};

const createPlan = async () => {
    try {
        const res = await apiRequest('/admin/sales/plans', 'POST', {
            ...newPlan,
            price_monthly_cents: Number(newPlan.price_monthly_cents),
            price_yearly_cents: Number(newPlan.price_yearly_cents),
            jobs_per_day: Number(newPlan.jobs_per_day),
            max_file_size_mb: Number(newPlan.max_file_size_mb),
            max_files_per_job: Number(newPlan.max_files_per_job),
        });
        plansList.value.unshift(res.plan);
        Object.assign(newPlan, { name: '', slug: '', description: '' });
        toast.success('Plan created');
    } catch (err) {
        toast.error('Failed to create plan', err.message);
    }
};

const deletePlan = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/plans/${id}`, 'DELETE');
        plansList.value.splice(idx, 1);
        toast.success('Plan deleted');
    } catch (err) {
        toast.error('Failed to delete plan', err.message);
    }
};

const assignMemberPlan = async () => {
    try {
        const res = await apiRequest('/admin/sales/member-plans', 'POST', {
            ...newMemberPlan,
            user_id: Number(newMemberPlan.user_id),
            plan_id: Number(newMemberPlan.plan_id),
        });
        memberPlansList.value.unshift(res.member_plan);
        toast.success('Member plan assigned');
    } catch (err) {
        toast.error('Failed to assign plan', err.message);
    }
};

const updateMemberPlanStatus = async (mp, status) => {
    try {
        const res = await apiRequest(`/admin/sales/member-plans/${mp.id}`, 'PATCH', { status });
        mp.status = res.status;
        toast.success('Status updated');
    } catch (err) {
        toast.error('Failed to update status', err.message);
    }
};

const createCreditPack = async () => {
    try {
        const res = await apiRequest('/admin/sales/credit-packs', 'POST', {
            ...newCreditPack,
            credits: Number(newCreditPack.credits),
            price_cents: Number(newCreditPack.price_cents),
        });
        creditPacksList.value.unshift(res.pack);
        Object.assign(newCreditPack, { name: '' });
        toast.success('Credit pack created');
    } catch (err) {
        toast.error('Failed to create credit pack', err.message);
    }
};

const deleteCreditPack = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/credit-packs/${id}`, 'DELETE');
        creditPacksList.value.splice(idx, 1);
        toast.success('Credit pack deleted');
    } catch (err) {
        toast.error('Failed to delete credit pack', err.message);
    }
};

const adjustCredits = async () => {
    try {
        const res = await apiRequest('/admin/sales/credit-ledger', 'POST', {
            ...newCreditAdjust,
            user_id: Number(newCreditAdjust.user_id),
            delta: Number(newCreditAdjust.delta),
        });
        creditLedgersList.value.unshift(res.entry);
        const u = userRows.value.find((row) => row.id === Number(newCreditAdjust.user_id));
        if (u) u.credits = res.entry.balance_after;
        toast.success('Credits updated', `New balance: ${res.entry.balance_after}`);
    } catch (err) {
        toast.error('Failed to adjust credits', err.message);
    }
};

const createCoupon = async () => {
    try {
        const res = await apiRequest('/admin/sales/coupons', 'POST', {
            ...newCoupon,
            discount_value: Number(newCoupon.discount_value),
            max_uses: newCoupon.max_uses ? Number(newCoupon.max_uses) : null,
            expires_at: newCoupon.expires_at || null,
        });
        couponsList.value.unshift(res.coupon);
        Object.assign(newCoupon, { code: '' });
        toast.success('Coupon created');
    } catch (err) {
        toast.error('Failed to create coupon', err.message);
    }
};

const toggleCoupon = async (coupon) => {
    try {
        const res = await apiRequest(`/admin/sales/coupons/${coupon.id}/toggle`, 'PATCH');
        coupon.is_active = res.is_active;
    } catch (err) {
        toast.error('Failed to toggle coupon', err.message);
    }
};

const deleteCoupon = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/coupons/${id}`, 'DELETE');
        couponsList.value.splice(idx, 1);
        toast.success('Coupon deleted');
    } catch (err) {
        toast.error('Failed to delete coupon', err.message);
    }
};

const createRegionalPrice = async () => {
    try {
        const res = await apiRequest('/admin/sales/regional-prices', 'POST', {
            ...newRegionalPrice,
            plan_id: Number(newRegionalPrice.plan_id),
            price_monthly_cents: Number(newRegionalPrice.price_monthly_cents),
            price_yearly_cents: Number(newRegionalPrice.price_yearly_cents),
        });
        regionalPricesList.value.unshift(res.regional);
        toast.success('Regional price saved');
    } catch (err) {
        toast.error('Failed to save regional price', err.message);
    }
};

const deleteRegionalPrice = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/regional-prices/${id}`, 'DELETE');
        regionalPricesList.value.splice(idx, 1);
    } catch (err) {
        toast.error('Failed to delete regional price', err.message);
    }
};

const createTaxRate = async () => {
    try {
        const res = await apiRequest('/admin/sales/taxes', 'POST', {
            ...newTaxRate,
            rate_percent: Number(newTaxRate.rate_percent),
        });
        taxRatesList.value.unshift(res.tax);
        toast.success('Tax rate added');
    } catch (err) {
        toast.error('Failed to add tax rate', err.message);
    }
};

const deleteTaxRate = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/taxes/${id}`, 'DELETE');
        taxRatesList.value.splice(idx, 1);
    } catch (err) {
        toast.error('Failed to delete tax rate', err.message);
    }
};

const recordPayment = async () => {
    try {
        const res = await apiRequest('/admin/sales/payments', 'POST', {
            user_id: newPayment.user_id ? Number(newPayment.user_id) : null,
            plan_id: newPayment.plan_id ? Number(newPayment.plan_id) : null,
            credit_pack_id: newPayment.credit_pack_id ? Number(newPayment.credit_pack_id) : null,
            amount_cents: Number(newPayment.amount_cents),
            currency: newPayment.currency,
            status: newPayment.status,
            provider: newPayment.provider,
            notes: newPayment.notes,
        });
        paymentsList.value.unshift(res.payment);
        toast.success('Payment recorded');
    } catch (err) {
        toast.error('Failed to record payment', err.message);
    }
};

const updatePaymentStatus = async (payment, status) => {
    try {
        const res = await apiRequest(`/admin/sales/payments/${payment.id}/status`, 'PATCH', { status });
        payment.status = res.status;
        toast.success('Payment status updated');
    } catch (err) {
        toast.error('Failed to update payment', err.message);
    }
};

const jobStatusMap = (status) => {
    if (status === 'done') return 'success';
    if (status === 'failed') return 'error';
    if (status === 'processing') return 'info';
    return 'warning';
};

const doctorStatusMap = (status) => {
    if (status === 'pass') return 'success';
    if (status === 'fail') return 'error';
    return 'warning';
};

const runSiteDoctor = async () => {
    runningDoctor.value = true;
    try {
        const res = await apiRequest('/admin/site-doctor/run', 'POST');
        doctorReport.value = res.report;
        toast.success('Diagnostics complete', `Passed: ${res.report.summary.passed}, Warnings: ${res.report.summary.warnings}, Failed: ${res.report.summary.failed}`);
    } catch (err) {
        toast.error('Site Doctor failed', err.message);
    } finally {
        runningDoctor.value = false;
    }
};

const systemToolActions = [
    {
        id: 'clear-cache',
        title: 'Clear All Caches',
        description: 'Runs optimize:clear (config, routes, views, application cache).',
        button: 'Clear Cache',
        icon: RefreshCw,
        variant: 'outline',
    },
    {
        id: 'cache-config',
        title: 'Optimize & Cache',
        description: 'Caches config, routes, and Blade views for faster production boot.',
        button: 'Optimize App',
        icon: Zap,
        variant: 'outline',
    },
    {
        id: 'cleanup-jobs',
        title: 'Cleanup Expired Jobs',
        description: 'Deletes expired and abandoned tool jobs and temp folders.',
        button: 'Run Cleanup',
        icon: Trash2,
        variant: 'outline',
    },
    {
        id: 'retry-failed-jobs',
        title: 'Retry Failed Queue Jobs',
        description: 'Pushes all failed jobs back onto the queue for retry.',
        button: 'Retry Failed',
        icon: RotateCcw,
        variant: 'outline',
    },
    {
        id: 'flush-failed-jobs',
        title: 'Flush Failed Queue Jobs',
        description: 'Permanently removes all failed queue job records.',
        button: 'Flush Failed',
        icon: AlertTriangle,
        variant: 'outline',
    },
    {
        id: 'storage-link',
        title: 'Create Storage Symlink',
        description: 'Ensures public/storage points to storage/app/public.',
        button: 'Link Storage',
        icon: HardDrive,
        variant: 'outline',
    },
    {
        id: 'clear-logs',
        title: 'Clear Application Log',
        description: 'Truncates storage/logs/laravel.log to free disk space.',
        button: 'Clear Log',
        icon: FileText,
        variant: 'outline',
    },
    {
        id: 'run-backup',
        title: 'Create Database Backup',
        description: 'Runs Spatie Laravel Backup (--only-db) to create a ZIP archive.',
        button: 'Run Backup',
        icon: HardDrive,
        variant: 'outline',
    },
    {
        id: 'clean-backups',
        title: 'Cleanup Old Backups',
        description: 'Prunes old backup archives according to config/backup.php.',
        button: 'Clean Backups',
        icon: Trash2,
        variant: 'outline',
    },
];

const executeSystemTool = async (actionId) => {
    runningTool.value = actionId;
    try {
        const res = await apiRequest(`/admin/system-tools/${actionId}`, 'POST');
        if (Array.isArray(res.backups)) {
            backupsList.value = res.backups;
        }
        toast.success('System tool completed', res.message);
    } catch (err) {
        toast.error('System tool failed', err.message);
    } finally {
        runningTool.value = null;
    }
};

const handleMediaUpload = async (event) => {
    const file = event.target?.files?.[0];
    if (!file) return;
    uploadingMedia.value = true;
    try {
        const body = new FormData();
        body.append('file', file);
        const response = await fetch('/admin/media', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.message || `Upload failed (${response.status})`);
        }
        mediaList.value.unshift(data.media);
        toast.success('File uploaded', data.media.file_name);
    } catch (err) {
        toast.error('Upload failed', err.message);
    } finally {
        uploadingMedia.value = false;
        if (event.target) event.target.value = '';
    }
};

const deleteMediaItem = async (id, idx) => {
    try {
        await apiRequest(`/admin/media/${id}`, 'DELETE');
        mediaList.value.splice(idx, 1);
        toast.success('Media deleted');
    } catch (err) {
        toast.error('Failed to delete media', err.message);
    }
};

const refreshAuditLogs = async () => {
    loadingLogs.value = true;
    try {
        const params = new URLSearchParams();
        if (logSearch.value.trim()) params.set('search', logSearch.value.trim());
        if (logActionFilter.value) params.set('action', logActionFilter.value);
        const query = params.toString();
        const res = await apiRequest(`/admin/audit-logs${query ? `?${query}` : ''}`, 'GET');
        auditLogRows.value = res.logs;
    } catch (err) {
        toast.error('Failed to load audit logs', err.message);
    } finally {
        loadingLogs.value = false;
    }
};

const clearAuditLogs = async () => {
    loadingLogs.value = true;
    try {
        const res = await apiRequest('/admin/audit-logs', 'DELETE');
        auditLogRows.value = res.logs;
        toast.success('Audit log cleared', res.message);
    } catch (err) {
        toast.error('Failed to clear audit log', err.message);
    } finally {
        loadingLogs.value = false;
    }
};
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
        <!-- Overview -->
        <div v-if="activeTab === 'overview'" class="space-y-6">
            <PageHeader
                title="Admin Overview"
                description="System metrics, active processing, and recent PDFTools jobs."
            >
                <template #actions>
                    <Button variant="outline" @click="activeTab = 'settings-general'">
                        <Settings class="w-4 h-4 mr-1.5" />
                        Settings
                    </Button>
                    <Button @click="runCleanup" :disabled="cleaning">
                        <Trash2 class="w-4 h-4 mr-1.5" />
                        {{ cleaning ? 'Cleaning...' : 'Run Cleanup' }}
                    </Button>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <StatsCard title="Total Users" :value="stats.total_users" :icon="Users" />
                <StatsCard title="Jobs Today" :value="stats.jobs_today" :icon="Activity" />
                <StatsCard title="Active Jobs" :value="stats.active_jobs" :icon="LayoutDashboard" />
                <StatsCard title="Total Jobs" :value="stats.total_jobs" :icon="FileText" />
                <StatsCard title="Failed Today" :value="stats.failed_today" :icon="AlertTriangle" />
                <StatsCard title="Configured Tools" :value="stats.total_tools" :icon="Wrench" />
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Recent Tool Jobs</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b text-muted-foreground">
                                <tr>
                                    <th class="py-2.5 pr-4">Job ID</th>
                                    <th class="py-2.5 pr-4">Tool</th>
                                    <th class="py-2.5 pr-4">Status</th>
                                    <th class="py-2.5 pr-4">Plan</th>
                                    <th class="py-2.5 pr-4">Tier</th>
                                    <th class="py-2.5">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="job in recentJobs" :key="job.id">
                                    <td class="py-2.5 pr-4 font-mono text-xs">{{ job.id }}</td>
                                    <td class="py-2.5 pr-4 font-medium">{{ job.tool }}</td>
                                    <td class="py-2.5 pr-4">
                                        <StatusBadge :status="jobStatusMap(job.status)" :label="job.status" />
                                    </td>
                                    <td class="py-2.5 pr-4">{{ job.plan }}</td>
                                    <td class="py-2.5 pr-4">{{ job.tier }}</td>
                                    <td class="py-2.5 text-xs text-muted-foreground">{{ job.created_at }}</td>
                                </tr>
                                <tr v-if="recentJobs.length === 0">
                                    <td colspan="6" class="py-6 text-center text-muted-foreground">
                                        No jobs recorded yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Jobs -->
        <div v-if="activeTab === 'jobs'" class="space-y-6">
            <PageHeader title="Tool Jobs" description="Recent PDF & image processing jobs across all users and guests.">
                <template #actions>
                    <Button @click="runCleanup" :disabled="cleaning">
                        <Trash2 class="w-4 h-4 mr-1.5" />
                        {{ cleaning ? 'Cleaning...' : 'Cleanup Expired Jobs' }}
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b text-muted-foreground">
                                <tr>
                                    <th class="py-2.5 pr-4">Job ID</th>
                                    <th class="py-2.5 pr-4">Tool</th>
                                    <th class="py-2.5 pr-4">Status</th>
                                    <th class="py-2.5 pr-4">Plan</th>
                                    <th class="py-2.5 pr-4">Tier</th>
                                    <th class="py-2.5">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="job in recentJobs" :key="job.id">
                                    <td class="py-2.5 pr-4 font-mono text-xs">{{ job.id }}</td>
                                    <td class="py-2.5 pr-4 font-medium">{{ job.tool }}</td>
                                    <td class="py-2.5 pr-4">
                                        <StatusBadge :status="jobStatusMap(job.status)" :label="job.status" />
                                    </td>
                                    <td class="py-2.5 pr-4">{{ job.plan }}</td>
                                    <td class="py-2.5 pr-4">{{ job.tier }}</td>
                                    <td class="py-2.5 text-xs text-muted-foreground">{{ job.created_at }}</td>
                                </tr>
                                <tr v-if="recentJobs.length === 0">
                                    <td colspan="6" class="py-6 text-center text-muted-foreground">
                                        No jobs recorded yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Users -->
        <div v-if="activeTab === 'users'" class="space-y-6">
            <PageHeader title="Users & Roles" description="Manage registered accounts and Spatie admin/user roles." />

            <Card>
                <CardContent class="pt-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b text-muted-foreground">
                                <tr>
                                    <th class="py-2.5 pr-4">Name</th>
                                    <th class="py-2.5 pr-4">Email</th>
                                    <th class="py-2.5 pr-4">Verified</th>
                                    <th class="py-2.5 pr-4">Role</th>
                                    <th class="py-2.5">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="u in userRows" :key="u.id">
                                    <td class="py-2.5 pr-4 font-medium">{{ u.name }}</td>
                                    <td class="py-2.5 pr-4">{{ u.email }}</td>
                                    <td class="py-2.5 pr-4">
                                        <StatusBadge :status="u.verified ? 'success' : 'warning'" :label="u.verified ? 'Verified' : 'Pending'" />
                                    </td>
                                    <td class="py-2.5 pr-4">
                                        <Badge :variant="u.role === 'admin' ? 'default' : 'secondary'">{{ u.role }}</Badge>
                                    </td>
                                    <td class="py-2.5">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            :disabled="updatingRoleId === u.id"
                                            @click="toggleRole(u)"
                                        >
                                            {{ u.role === 'admin' ? 'Make User' : 'Make Admin' }}
                                        </Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Tools Catalog Management -->
        <div v-if="activeTab === 'tools'" class="space-y-6">
            <PageHeader title="Tools" description="Enable/disable PDF & image tools and configure Free vs Pro tier access.">
                <template #actions>
                    <Button :disabled="saving" @click="saveToolOverrides">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Tools' }}
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6 space-y-4">
                    <Input v-model="toolSearch" placeholder="Search 41 tools by name, slug, or category..." class="sm:max-w-sm" />
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b text-muted-foreground">
                                <tr>
                                    <th class="py-2 pr-4">Tool</th>
                                    <th class="py-2 pr-4">Category</th>
                                    <th class="py-2 pr-4">Tier</th>
                                    <th class="py-2 pr-4">Binary</th>
                                    <th class="py-2 text-right">Enabled</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="t in filteredTools" :key="t.slug">
                                    <td class="py-2.5 pr-4">
                                        <p class="font-medium">{{ t.name }}</p>
                                        <p class="text-xs font-mono text-muted-foreground">{{ t.slug }}</p>
                                    </td>
                                    <td class="py-2.5 pr-4 text-xs uppercase">{{ t.category }}</td>
                                    <td class="py-2.5 pr-4">
                                        <select v-model="t.tier" class="rounded-md border border-input bg-background px-2 py-1 text-xs">
                                            <option value="free">free</option>
                                            <option value="pro">pro</option>
                                        </select>
                                    </td>
                                    <td class="py-2.5 pr-4 font-mono text-xs text-muted-foreground">{{ t.requires_binary || 'Pure PHP' }}</td>
                                    <td class="py-2.5 text-right">
                                        <Switch v-model="t.enabled" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Payments -->
        <div v-if="activeTab === 'sales-payments'" class="space-y-6">
            <PageHeader title="Payments" description="Track Stripe and manual payments. Marking a payment as paid fulfills its plan or credit pack." />

            <FormSection title="Record Payment" description="Create a manual or offline payment record.">
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Member">
                        <select v-model="newPayment.user_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Guest / None</option>
                            <option v-for="u in userRows" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
                        </select>
                    </FormField>
                    <FormField label="Plan (optional)">
                        <select v-model="newPayment.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">None</option>
                            <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Credit Pack (optional)">
                        <select v-model="newPayment.credit_pack_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">None</option>
                            <option v-for="cp in creditPacksList" :key="cp.id" :value="cp.id">{{ cp.name }} ({{ cp.credits }} cr)</option>
                        </select>
                    </FormField>
                </div>
                <div class="grid sm:grid-cols-4 gap-3">
                    <FormField label="Amount (cents)">
                        <Input v-model="newPayment.amount_cents" type="number" min="0" />
                    </FormField>
                    <FormField label="Currency">
                        <Input v-model="newPayment.currency" maxlength="3" />
                    </FormField>
                    <FormField label="Status">
                        <select v-model="newPayment.status" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="paid">paid</option>
                            <option value="pending">pending</option>
                            <option value="failed">failed</option>
                            <option value="refunded">refunded</option>
                        </select>
                    </FormField>
                    <FormField label="Provider">
                        <select v-model="newPayment.provider" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="manual">manual</option>
                            <option value="stripe">stripe</option>
                        </select>
                    </FormField>
                </div>
                <div class="flex justify-end">
                    <Button @click="recordPayment"><Plus class="w-4 h-4 mr-1.5" />Record Payment</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">ID</th>
                                <th class="py-2 pr-4">Member</th>
                                <th class="py-2 pr-4">Item</th>
                                <th class="py-2 pr-4">Amount</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 text-right">Update</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="pay in paymentsList" :key="pay.id">
                                <td class="py-2.5 pr-4 font-mono text-xs">#{{ pay.id }}</td>
                                <td class="py-2.5 pr-4">{{ pay.user?.email || 'Guest' }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ pay.plan?.name || pay.credit_pack?.name || 'Custom' }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ (pay.amount_cents / 100).toFixed(2) }} {{ pay.currency }}</td>
                                <td class="py-2.5 pr-4">
                                    <StatusBadge :status="pay.status === 'paid' ? 'success' : (pay.status === 'pending' ? 'warning' : 'error')" :label="pay.status" />
                                </td>
                                <td class="py-2.5 text-right">
                                    <select :value="pay.status" @change="updatePaymentStatus(pay, $event.target.value)" class="rounded-md border border-input bg-background px-2 py-1 text-xs">
                                        <option value="pending">pending</option>
                                        <option value="paid">paid</option>
                                        <option value="refunded">refunded</option>
                                        <option value="failed">failed</option>
                                    </select>
                                </td>
                            </tr>
                            <tr v-if="paymentsList.length === 0">
                                <td colspan="6" class="py-6 text-center text-muted-foreground">No payments recorded yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Member Plans -->
        <div v-if="activeTab === 'sales-member-plans'" class="space-y-6">
            <PageHeader title="Member Plans" description="Assign and manage active subscriptions for members." />

            <FormSection title="Assign Plan to Member" description="Grant immediate subscription access.">
                <div class="grid sm:grid-cols-4 gap-3">
                    <FormField label="Member">
                        <select v-model="newMemberPlan.user_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Select user...</option>
                            <option v-for="u in userRows" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Plan">
                        <select v-model="newMemberPlan.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Select plan...</option>
                            <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Cycle">
                        <select v-model="newMemberPlan.billing_cycle" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="monthly">monthly</option>
                            <option value="yearly">yearly</option>
                            <option value="lifetime">lifetime</option>
                        </select>
                    </FormField>
                    <FormField label="Status">
                        <select v-model="newMemberPlan.status" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="active">active</option>
                            <option value="trialing">trialing</option>
                        </select>
                    </FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newMemberPlan.user_id || !newMemberPlan.plan_id" @click="assignMemberPlan">Assign Plan</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Member</th>
                                <th class="py-2 pr-4">Plan</th>
                                <th class="py-2 pr-4">Cycle</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="mp in memberPlansList" :key="mp.id">
                                <td class="py-2.5 pr-4">{{ mp.user?.email }}</td>
                                <td class="py-2.5 pr-4 font-medium">{{ mp.plan?.name }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ mp.billing_cycle }}</td>
                                <td class="py-2.5 pr-4"><StatusBadge :status="mp.status === 'active' ? 'success' : 'warning'" :label="mp.status" /></td>
                                <td class="py-2.5 text-right">
                                    <select :value="mp.status" @change="updateMemberPlanStatus(mp, $event.target.value)" class="rounded-md border border-input bg-background px-2 py-1 text-xs">
                                        <option value="active">active</option>
                                        <option value="trialing">trialing</option>
                                        <option value="canceled">canceled</option>
                                        <option value="expired">expired</option>
                                    </select>
                                </td>
                            </tr>
                            <tr v-if="memberPlansList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No member plans assigned yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Plans -->
        <div v-if="activeTab === 'sales-plans'" class="space-y-6">
            <PageHeader title="Plans" description="Create and manage subscription tiers, quotas, and Stripe price IDs." />

            <FormSection title="Create Plan" description="Define pricing and daily processing limits.">
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Name"><Input v-model="newPlan.name" placeholder="Pro" /></FormField>
                    <FormField label="Monthly (cents)"><Input v-model="newPlan.price_monthly_cents" type="number" /></FormField>
                    <FormField label="Yearly (cents)"><Input v-model="newPlan.price_yearly_cents" type="number" /></FormField>
                </div>
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Jobs / Day"><Input v-model="newPlan.jobs_per_day" type="number" /></FormField>
                    <FormField label="Max File (MB)"><Input v-model="newPlan.max_file_size_mb" type="number" /></FormField>
                    <FormField label="Max Files / Job"><Input v-model="newPlan.max_files_per_job" type="number" /></FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newPlan.name" @click="createPlan"><Plus class="w-4 h-4 mr-1.5" />Create Plan</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Monthly</th>
                                <th class="py-2 pr-4">Yearly</th>
                                <th class="py-2 pr-4">Quotas</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(p, idx) in plansList" :key="p.id">
                                <td class="py-2.5 pr-4 font-medium">{{ p.name }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ (p.price_monthly_cents / 100).toFixed(2) }} {{ p.currency }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ (p.price_yearly_cents / 100).toFixed(2) }} {{ p.currency }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ p.jobs_per_day }}/day &middot; {{ p.max_file_size_mb }}MB</td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deletePlan(p.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                                </td>
                            </tr>
                            <tr v-if="plansList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No plans created yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Credit Packs -->
        <div v-if="activeTab === 'sales-credit-packs'" class="space-y-6">
            <PageHeader title="Credit Packs" description="Sell one-time pay-as-you-go credit bundles." />

            <FormSection title="Add Credit Pack" description="Define credit amount and price.">
                <div class="grid sm:grid-cols-4 gap-3">
                    <FormField label="Pack Name"><Input v-model="newCreditPack.name" placeholder="100 Credits" /></FormField>
                    <FormField label="Credits"><Input v-model="newCreditPack.credits" type="number" min="1" /></FormField>
                    <FormField label="Price (cents)"><Input v-model="newCreditPack.price_cents" type="number" min="0" /></FormField>
                    <FormField label="Currency"><Input v-model="newCreditPack.currency" maxlength="3" /></FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newCreditPack.name" @click="createCreditPack"><Plus class="w-4 h-4 mr-1.5" />Add Pack</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Credits</th>
                                <th class="py-2 pr-4">Price</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(cp, idx) in creditPacksList" :key="cp.id">
                                <td class="py-2.5 pr-4 font-medium">{{ cp.name }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ cp.credits }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ (cp.price_cents / 100).toFixed(2) }} {{ cp.currency }}</td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deleteCreditPack(cp.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                                </td>
                            </tr>
                            <tr v-if="creditPacksList.length === 0">
                                <td colspan="4" class="py-6 text-center text-muted-foreground">No credit packs yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Credit Ledger -->
        <div v-if="activeTab === 'sales-credit-ledger'" class="space-y-6">
            <PageHeader title="Credit Ledger" description="Audit trail of credit grants, deductions, and manual adjustments." />

            <FormSection title="Adjust Member Credits" description="Atomically updates user balance and appends a ledger entry.">
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Member">
                        <select v-model="newCreditAdjust.user_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Select user...</option>
                            <option v-for="u in userRows" :key="u.id" :value="u.id">{{ u.name }} ({{ u.credits }} cr)</option>
                        </select>
                    </FormField>
                    <FormField label="Delta (+/-)"><Input v-model="newCreditAdjust.delta" type="number" /></FormField>
                    <FormField label="Reason"><Input v-model="newCreditAdjust.reason" /></FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newCreditAdjust.user_id || !newCreditAdjust.delta" @click="adjustCredits">Apply Adjustment</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Member</th>
                                <th class="py-2 pr-4">Delta</th>
                                <th class="py-2 pr-4">Balance After</th>
                                <th class="py-2 pr-4">Reason</th>
                                <th class="py-2">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="entry in creditLedgersList" :key="entry.id">
                                <td class="py-2.5 pr-4">{{ entry.user?.email }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs" :class="entry.delta >= 0 ? 'text-emerald-600' : 'text-red-600'">
                                    {{ entry.delta >= 0 ? '+' : '' }}{{ entry.delta }}
                                </td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ entry.balance_after }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ entry.reason }}</td>
                                <td class="py-2.5 text-xs text-muted-foreground">{{ entry.created_at }}</td>
                            </tr>
                            <tr v-if="creditLedgersList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No ledger entries yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Coupons -->
        <div v-if="activeTab === 'sales-coupons'" class="space-y-6">
            <PageHeader title="Coupons" description="Create percentage or fixed-amount promo codes." />

            <FormSection title="Create Coupon" description="Codes are stored uppercase.">
                <div class="grid sm:grid-cols-4 gap-3">
                    <FormField label="Code"><Input v-model="newCoupon.code" placeholder="SAVE20" class="uppercase" /></FormField>
                    <FormField label="Type">
                        <select v-model="newCoupon.discount_type" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="percent">Percent (%)</option>
                            <option value="fixed">Fixed (cents)</option>
                        </select>
                    </FormField>
                    <FormField label="Value"><Input v-model="newCoupon.discount_value" type="number" min="1" /></FormField>
                    <FormField label="Max Uses (optional)"><Input v-model="newCoupon.max_uses" type="number" min="1" /></FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newCoupon.code" @click="createCoupon"><Plus class="w-4 h-4 mr-1.5" />Create Coupon</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Code</th>
                                <th class="py-2 pr-4">Discount</th>
                                <th class="py-2 pr-4">Uses</th>
                                <th class="py-2 pr-4">Active</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(c, idx) in couponsList" :key="c.id">
                                <td class="py-2.5 pr-4 font-mono font-semibold">{{ c.code }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ c.discount_type === 'percent' ? `${c.discount_value}%` : `${c.discount_value} cents` }}</td>
                                <td class="py-2.5 pr-4 text-xs">{{ c.used_count }} / {{ c.max_uses || '∞' }}</td>
                                <td class="py-2.5 pr-4"><Switch :model-value="c.is_active" @update:model-value="toggleCoupon(c)" /></td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deleteCoupon(c.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                                </td>
                            </tr>
                            <tr v-if="couponsList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No coupons created yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Regional Prices -->
        <div v-if="activeTab === 'sales-regional-prices'" class="space-y-6">
            <PageHeader title="Regional Prices" description="Override plan pricing by 2-letter country code (PPP / local currency)." />

            <FormSection title="Add Regional Price" description="Select a plan and country code.">
                <div class="grid sm:grid-cols-5 gap-3">
                    <FormField label="Plan">
                        <select v-model="newRegionalPrice.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Select plan...</option>
                            <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Country (ISO)"><Input v-model="newRegionalPrice.country_code" maxlength="2" /></FormField>
                    <FormField label="Currency"><Input v-model="newRegionalPrice.currency" maxlength="3" /></FormField>
                    <FormField label="Monthly (cents)"><Input v-model="newRegionalPrice.price_monthly_cents" type="number" /></FormField>
                    <FormField label="Yearly (cents)"><Input v-model="newRegionalPrice.price_yearly_cents" type="number" /></FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newRegionalPrice.plan_id" @click="createRegionalPrice">Save Regional Price</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Plan</th>
                                <th class="py-2 pr-4">Country</th>
                                <th class="py-2 pr-4">Monthly</th>
                                <th class="py-2 pr-4">Yearly</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(rp, idx) in regionalPricesList" :key="rp.id">
                                <td class="py-2.5 pr-4 font-medium">{{ rp.plan?.name }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ rp.country_code }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ (rp.price_monthly_cents / 100).toFixed(2) }} {{ rp.currency }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ (rp.price_yearly_cents / 100).toFixed(2) }} {{ rp.currency }}</td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deleteRegionalPrice(rp.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                                </td>
                            </tr>
                            <tr v-if="regionalPricesList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No regional prices configured.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Taxes -->
        <div v-if="activeTab === 'sales-taxes'" class="space-y-6">
            <PageHeader title="Taxes" description="Configure VAT, GST, or sales tax rates." />

            <FormSection title="Add Tax Rate" description="Specify country code or leave blank for global.">
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Tax Name"><Input v-model="newTaxRate.name" placeholder="GST" /></FormField>
                    <FormField label="Country (optional)"><Input v-model="newTaxRate.country_code" maxlength="2" /></FormField>
                    <FormField label="Rate (%)"><Input v-model="newTaxRate.rate_percent" type="number" step="0.01" /></FormField>
                </div>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <Switch v-model="newTaxRate.is_inclusive" />
                        <span>Tax Inclusive</span>
                    </label>
                    <Button :disabled="!newTaxRate.name" @click="createTaxRate"><Plus class="w-4 h-4 mr-1.5" />Add Tax Rate</Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Country</th>
                                <th class="py-2 pr-4">Rate</th>
                                <th class="py-2 pr-4">Mode</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(tax, idx) in taxRatesList" :key="tax.id">
                                <td class="py-2.5 pr-4 font-medium">{{ tax.name }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ tax.country_code || 'Global' }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ tax.rate_percent }}%</td>
                                <td class="py-2.5 pr-4 text-xs">{{ tax.is_inclusive ? 'Inclusive' : 'Exclusive' }}</td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deleteTaxRate(tax.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                                </td>
                            </tr>
                            <tr v-if="taxRatesList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No tax rates configured.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Sales: Payment settings -->
        <div v-if="activeTab === 'sales-payment-settings'" class="space-y-6">
            <PageHeader title="Payment Settings" description="Configure default currency, Stripe Cashier keys, and manual payment options.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Payment Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Checkout & Currency" description="Stored in settings and .env.">
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="Default Currency"><Input v-model="form.payment_settings.currency" maxlength="3" /></FormField>
                    <FormField label="Invoice Prefix"><Input v-model="form.payment_settings.invoice_prefix" /></FormField>
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Stripe Payments</p>
                        <p class="text-xs text-muted-foreground">Allow subscription checkouts via Laravel Cashier.</p>
                    </div>
                    <Switch v-model="form.payment_settings.stripe_enabled" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Manual / Offline Payments</p>
                        <p class="text-xs text-muted-foreground">Allow admins to record and fulfill manual payments.</p>
                    </div>
                    <Switch v-model="form.payment_settings.manual_payments_enabled" />
                </div>
                <FormField label="Stripe Publishable Key"><Input v-model="form.stripe_key" /></FormField>
                <FormField label="Stripe Secret Key" :help="settings.stripe_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input v-model="form.stripe_secret" type="password" placeholder="••••••••" />
                </FormField>
            </FormSection>
        </div>

        <!-- Users: Sign-in settings -->
        <div v-if="activeTab === 'users-signin-settings'" class="space-y-6">
            <PageHeader title="Sign-in Settings" description="Control registration, email verification, one-click login, and Socialite OAuth.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Sign-in Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Authentication Policies" description="Manage how users register and sign in.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Allow New Registrations</p>
                        <p class="text-xs text-muted-foreground">Enable public sign-up at /register.</p>
                    </div>
                    <Switch v-model="form.signin_settings.registration_enabled" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Require Email Verification</p>
                        <p class="text-xs text-muted-foreground">Require verified email before accessing billing.</p>
                    </div>
                    <Switch v-model="form.signin_settings.require_email_verification" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">One-Click Demo Login</p>
                        <p class="text-xs text-muted-foreground">Show quick Admin &amp; User login buttons on /login.</p>
                    </div>
                    <Switch v-model="form.one_click_login" />
                </div>
            </FormSection>

            <FormSection title="Socialite OAuth Providers" description="Google and GitHub login credentials.">
                <FormField label="Google Client ID"><Input v-model="form.google_client_id" /></FormField>
                <FormField label="Google Client Secret" :help="settings.google_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input v-model="form.google_client_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="GitHub Client ID"><Input v-model="form.github_client_id" /></FormField>
                <FormField label="GitHub Client Secret" :help="settings.github_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input v-model="form.github_client_secret" type="password" placeholder="••••••••" />
                </FormField>
            </FormSection>
        </div>

        <!-- Content: Pages -->
        <div v-if="activeTab === 'content-pages'" class="space-y-6">
            <PageHeader title="Pages" description="Create custom static pages accessible at /p/{slug}." />

            <FormSection title="Create Page" description="Published pages are immediately live on the storefront.">
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="Page Title">
                        <Input v-model="newPage.title" placeholder="About Us" />
                    </FormField>
                    <FormField label="Slug (optional)">
                        <Input v-model="newPage.slug" placeholder="about-us" />
                    </FormField>
                </div>
                <FormField label="Meta Description">
                    <Input v-model="newPage.meta_description" />
                </FormField>
                <FormField label="Content">
                    <Textarea v-model="newPage.content" rows="4" />
                </FormField>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <Switch v-model="newPage.is_published" />
                        <span>Published</span>
                    </label>
                    <Button :disabled="!newPage.title" @click="createPage">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Create Page
                    </Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Title</th>
                                <th class="py-2 pr-4">URL</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(p, idx) in pagesList" :key="p.id">
                                <td class="py-2.5 pr-4 font-medium">{{ p.title }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">
                                    <a :href="`/p/${p.slug}`" target="_blank" class="underline">/p/{{ p.slug }}</a>
                                </td>
                                <td class="py-2.5 pr-4">
                                    <StatusBadge :status="p.is_published ? 'success' : 'neutral'" :label="p.is_published ? 'Published' : 'Draft'" />
                                </td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deletePage(p.id, idx)">
                                        <Trash2 class="w-4 h-4 text-destructive" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="pagesList.length === 0">
                                <td colspan="4" class="py-6 text-center text-muted-foreground">No custom pages yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Content: Media Library -->
        <div v-if="activeTab === 'content-media'" class="space-y-6">
            <PageHeader title="Media Library" description="Powered by Spatie Laravel Media Library. Upload and manage reusable assets.">
                <template #actions>
                    <label class="inline-flex items-center gap-2 rounded-md bg-primary text-primary-foreground px-4 py-2 text-sm font-medium cursor-pointer hover:opacity-90">
                        <Plus class="w-4 h-4" />
                        <span>{{ uploadingMedia ? 'Uploading...' : 'Upload File' }}</span>
                        <input type="file" class="hidden" :disabled="uploadingMedia" @change="handleMediaUpload" />
                    </label>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">File</th>
                                <th class="py-2 pr-4">Type</th>
                                <th class="py-2 pr-4">Size</th>
                                <th class="py-2 pr-4">URL</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(item, idx) in mediaList" :key="item.id">
                                <td class="py-2.5 pr-4 font-medium">{{ item.file_name }}</td>
                                <td class="py-2.5 pr-4 text-xs font-mono">{{ item.mime_type }}</td>
                                <td class="py-2.5 pr-4 text-xs font-mono">{{ (item.size / 1024).toFixed(1) }} KB</td>
                                <td class="py-2.5 pr-4 text-xs font-mono">
                                    <a :href="item.url" target="_blank" class="underline">Open</a>
                                </td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deleteMediaItem(item.id, idx)">
                                        <Trash2 class="w-4 h-4 text-destructive" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="mediaList.length === 0">
                                <td colspan="5" class="py-6 text-center text-muted-foreground">No media uploaded yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Content: Blog Posts -->
        <div v-if="activeTab === 'content-blog-posts'" class="space-y-6">
            <PageHeader title="Blog Posts" description="Publish articles to /blog and /blog/{slug}." />

            <FormSection title="New Blog Post" description="Supports categories and automatic slug generation.">
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="Post Title">
                        <Input v-model="newPost.title" placeholder="How to Merge PDFs" />
                    </FormField>
                    <FormField label="Category">
                        <select v-model="newPost.blog_category_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Uncategorized</option>
                            <option v-for="c in categoriesList" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </FormField>
                </div>
                <FormField label="Excerpt">
                    <Input v-model="newPost.excerpt" placeholder="Short summary..." />
                </FormField>
                <FormField label="Content">
                    <Textarea v-model="newPost.content" rows="5" />
                </FormField>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <Switch v-model="newPost.is_published" />
                        <span>Published</span>
                    </label>
                    <Button :disabled="!newPost.title || !newPost.content" @click="createPost">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Publish Post
                    </Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Title</th>
                                <th class="py-2 pr-4">Category</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(post, idx) in postsList" :key="post.id">
                                <td class="py-2.5 pr-4 font-medium">
                                    <a :href="`/blog/${post.slug}`" target="_blank" class="hover:underline">{{ post.title }}</a>
                                </td>
                                <td class="py-2.5 pr-4 text-xs">{{ post.category?.name || '—' }}</td>
                                <td class="py-2.5 pr-4">
                                    <StatusBadge :status="post.is_published ? 'success' : 'neutral'" :label="post.is_published ? 'Published' : 'Draft'" />
                                </td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deletePost(post.id, idx)">
                                        <Trash2 class="w-4 h-4 text-destructive" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="postsList.length === 0">
                                <td colspan="4" class="py-6 text-center text-muted-foreground">No blog posts yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Content: Blog Categories -->
        <div v-if="activeTab === 'content-blog-categories'" class="space-y-6">
            <PageHeader title="Blog Categories" description="Organize blog posts by topic." />

            <FormSection title="Add Category" description="Categories appear as filter pills on /blog.">
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="Category Name">
                        <Input v-model="newCategory.name" placeholder="Tutorials" />
                    </FormField>
                    <FormField label="Slug (optional)">
                        <Input v-model="newCategory.slug" placeholder="tutorials" />
                    </FormField>
                </div>
                <FormField label="Description">
                    <Input v-model="newCategory.description" />
                </FormField>
                <div class="flex justify-end">
                    <Button :disabled="!newCategory.name" @click="createCategory">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Category
                    </Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Slug</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(cat, idx) in categoriesList" :key="cat.id">
                                <td class="py-2.5 pr-4 font-medium">{{ cat.name }}</td>
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ cat.slug }}</td>
                                <td class="py-2.5 text-right">
                                    <Button variant="ghost" size="sm" @click="deleteCategory(cat.id, idx)">
                                        <Trash2 class="w-4 h-4 text-destructive" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="categoriesList.length === 0">
                                <td colspan="3" class="py-6 text-center text-muted-foreground">No categories yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Content: FAQ -->
        <div v-if="activeTab === 'content-faq'" class="space-y-6">
            <PageHeader title="FAQ" description="Manage frequently asked questions displayed at /faq." />

            <FormSection title="Add FAQ Item" description="Published items render as an accordion on /faq.">
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="Question">
                        <Input v-model="newFaq.question" placeholder="Are my files deleted automatically?" />
                    </FormField>
                    <FormField label="Category">
                        <Input v-model="newFaq.category" placeholder="Privacy" />
                    </FormField>
                </div>
                <FormField label="Answer">
                    <Textarea v-model="newFaq.answer" rows="3" />
                </FormField>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <Switch v-model="newFaq.is_published" />
                        <span>Published</span>
                    </label>
                    <Button :disabled="!newFaq.question || !newFaq.answer" @click="createFaq">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add FAQ
                    </Button>
                </div>
            </FormSection>

            <Card>
                <CardContent class="pt-6 space-y-3">
                    <div v-for="(item, idx) in faqsList" :key="item.id" class="flex items-start justify-between gap-4 border-b pb-3 last:border-b-0">
                        <div>
                            <p class="font-medium text-sm">{{ item.question }}</p>
                            <p class="text-xs text-muted-foreground mt-1">{{ item.answer }}</p>
                        </div>
                        <Button variant="ghost" size="sm" @click="deleteFaq(item.id, idx)">
                            <Trash2 class="w-4 h-4 text-destructive" />
                        </Button>
                    </div>
                    <p v-if="faqsList.length === 0" class="text-center text-sm text-muted-foreground py-4">No FAQs yet.</p>
                </CardContent>
            </Card>
        </div>

        <!-- Content: Messages -->
        <div v-if="activeTab === 'content-messages'" class="space-y-6">
            <PageHeader title="Messages" description="Inbox of submissions from /contact." />

            <Card>
                <CardContent class="pt-6 space-y-4">
                    <div v-for="(msg, idx) in messagesList" :key="msg.id" class="rounded-lg border p-4 space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-sm">
                                    {{ msg.subject || 'No Subject' }}
                                    <Badge v-if="!msg.is_read" class="ml-2">New</Badge>
                                </p>
                                <p class="text-xs text-muted-foreground">{{ msg.name }} &lt;{{ msg.email }}&gt; &middot; {{ msg.created_at }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <Button variant="outline" size="sm" @click="toggleMessageRead(msg)">
                                    {{ msg.is_read ? 'Mark Unread' : 'Mark Read' }}
                                </Button>
                                <Button variant="ghost" size="sm" @click="deleteMessage(msg.id, idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                        <p class="text-sm whitespace-pre-wrap">{{ msg.message }}</p>
                    </div>
                    <p v-if="messagesList.length === 0" class="text-center text-sm text-muted-foreground py-6">Inbox is empty.</p>
                </CardContent>
            </Card>
        </div>

        <!-- Content: Contact form -->
        <div v-if="activeTab === 'content-contact-form'" class="space-y-6">
            <PageHeader title="Contact Form" description="Configure the public /contact page and email notifications.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Contact Page Settings" description="Submissions are saved to Messages and optionally emailed.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Contact Page</p>
                        <p class="text-xs text-muted-foreground">Allow visitors to submit messages at /contact.</p>
                    </div>
                    <Switch v-model="form.contact_form.enabled" />
                </div>
                <FormField label="Page Title">
                    <Input v-model="form.contact_form.title" />
                </FormField>
                <FormField label="Subtitle">
                    <Input v-model="form.contact_form.subtitle" />
                </FormField>
                <FormField label="Forward Submissions To Email (optional)">
                    <Input v-model="form.contact_form.recipient_email" type="email" placeholder="support@yourdomain.com" />
                </FormField>
                <FormField label="Success Message">
                    <Input v-model="form.contact_form.success_message" />
                </FormField>
            </FormSection>
        </div>

        <!-- Content: Announcement bar -->
        <div v-if="activeTab === 'content-announcement-bar'" class="space-y-6">
            <PageHeader title="Announcement Bar" description="Display a dismissible top banner across all public pages.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Top Banner" description="Rendered above the storefront header when enabled.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Announcement Bar</p>
                        <p class="text-xs text-muted-foreground">Show the top banner to visitors.</p>
                    </div>
                    <Switch v-model="form.announcement_bar.enabled" />
                </div>
                <FormField label="Banner Text">
                    <Input v-model="form.announcement_bar.text" />
                </FormField>
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="CTA Link Text">
                        <Input v-model="form.announcement_bar.link_text" />
                    </FormField>
                    <FormField label="CTA Link URL">
                        <Input v-model="form.announcement_bar.link_url" />
                    </FormField>
                </div>
                <FormField label="Background Color">
                    <div class="flex items-center gap-3">
                        <input v-model="form.announcement_bar.bg_color" type="color" class="h-9 w-14 rounded border border-input cursor-pointer" />
                        <Input v-model="form.announcement_bar.bg_color" class="max-w-xs font-mono" />
                    </div>
                </FormField>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Dismissible</p>
                        <p class="text-xs text-muted-foreground">Allow visitors to close the announcement bar.</p>
                    </div>
                    <Switch v-model="form.announcement_bar.dismissible" />
                </div>
            </FormSection>
        </div>

        <!-- Content: Footer -->
        <div v-if="activeTab === 'content-footer'" class="space-y-6">
            <PageHeader title="Footer" description="Customize footer text and navigation links.">
                <template #actions>
                    <Button variant="outline" @click="addFooterLink">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Link
                    </Button>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Footer' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Footer Content" description="Rendered at the bottom of every storefront page.">
                <FormField label="Footer Description">
                    <Input v-model="form.footer_settings.description" />
                </FormField>
                <FormField label="Copyright Text">
                    <Input v-model="form.footer_settings.copyright" />
                </FormField>
                <div class="space-y-2 pt-2">
                    <p class="text-sm font-medium">Footer Links</p>
                    <div v-for="(link, idx) in form.footer_settings.links" :key="idx" class="flex items-center gap-2">
                        <Input v-model="link.label" placeholder="Label" class="w-40" />
                        <Input v-model="link.url" placeholder="/path" class="flex-1 font-mono text-xs" />
                        <Button variant="ghost" size="sm" @click="removeFooterLink(idx)">
                            <Trash2 class="w-4 h-4 text-destructive" />
                        </Button>
                    </div>
                </div>
            </FormSection>
        </div>

        <!-- Settings: General -->
        <div v-if="activeTab === 'settings-general'" class="space-y-6">
            <PageHeader title="General Settings" description="Application identity, hosting mode, demo login, OAuth, and Stripe billing.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Application Identity" description="Basic site name, canonical URL, and description.">
                <FormField label="Application Name" for-id="app_name">
                    <Input id="app_name" v-model="form.app_name" />
                </FormField>
                <FormField label="Application URL" for-id="app_url">
                    <Input id="app_url" v-model="form.app_url" type="url" />
                </FormField>
                <FormField label="Site Description" for-id="site_description">
                    <Input id="site_description" v-model="form.site_description" />
                </FormField>
            </FormSection>

            <FormSection title="Hosting & Authentication" description="Shared hosting compatibility and demo login controls.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Shared Hosting Mode</p>
                        <p class="text-xs text-muted-foreground">Disable tools requiring external CLI binaries and use pure-PHP fallbacks.</p>
                    </div>
                    <Switch v-model="form.shared_hosting" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">One-Click Demo Login</p>
                        <p class="text-xs text-muted-foreground">Show quick Admin &amp; User login buttons on /login.</p>
                    </div>
                    <Switch v-model="form.one_click_login" />
                </div>
            </FormSection>

            <FormSection title="OAuth & Billing" description="Socialite (Google & GitHub) and Stripe Cashier credentials.">
                <FormField label="Google Client ID" for-id="google_client_id">
                    <Input id="google_client_id" v-model="form.google_client_id" />
                </FormField>
                <FormField label="Google Client Secret" for-id="google_client_secret" :help="settings.google_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="google_client_secret" v-model="form.google_client_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="GitHub Client ID" for-id="github_client_id">
                    <Input id="github_client_id" v-model="form.github_client_id" />
                </FormField>
                <FormField label="GitHub Client Secret" for-id="github_client_secret" :help="settings.github_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="github_client_secret" v-model="form.github_client_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Stripe Publishable Key" for-id="stripe_key">
                    <Input id="stripe_key" v-model="form.stripe_key" />
                </FormField>
                <FormField label="Stripe Secret Key" for-id="stripe_secret" :help="settings.stripe_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="stripe_secret" v-model="form.stripe_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Pro Monthly Price ID" for-id="stripe_price_pro_monthly">
                    <Input id="stripe_price_pro_monthly" v-model="form.stripe_price_pro_monthly" placeholder="price_..." />
                </FormField>
                <FormField label="Pro Yearly Price ID" for-id="stripe_price_pro_yearly">
                    <Input id="stripe_price_pro_yearly" v-model="form.stripe_price_pro_yearly" placeholder="price_..." />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Appearance -->
        <div v-if="activeTab === 'settings-appearance'" class="space-y-6">
            <PageHeader title="Appearance" description="Customize brand name, primary accent color, navigation links, and footer.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Branding & Theme" description="Applied to the public storefront header and footer.">
                <FormField label="Brand Name" for-id="brand_name">
                    <Input id="brand_name" v-model="form.appearance.brand_name" />
                </FormField>
                <FormField label="Primary Accent Color" for-id="primary_color">
                    <div class="flex items-center gap-3">
                        <input id="primary_color" v-model="form.appearance.primary_color" type="color" class="h-9 w-14 rounded border border-input cursor-pointer" />
                        <Input v-model="form.appearance.primary_color" class="max-w-xs font-mono" />
                    </div>
                </FormField>
                <FormField label="Footer Text" for-id="footer_text">
                    <Input id="footer_text" v-model="form.appearance.footer_text" />
                </FormField>
            </FormSection>

            <FormSection title="Navigation Visibility" description="Toggle optional links in the public header.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Show Pricing Link</p>
                        <p class="text-xs text-muted-foreground">Display the Pricing link in the top navigation bar.</p>
                    </div>
                    <Switch v-model="form.appearance.show_pricing" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Show Scan to PDF Link</p>
                        <p class="text-xs text-muted-foreground">Display the Scan to PDF shortcut in the top navigation bar.</p>
                    </div>
                    <Switch v-model="form.appearance.show_scan_to_pdf" />
                </div>
            </FormSection>
        </div>

        <!-- Settings: E-mail -->
        <div v-if="activeTab === 'settings-email'" class="space-y-6">
            <PageHeader title="E-mail Configuration" description="Configure SMTP / transactional mailer settings and send a test email.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Mail Transport" description="Writes MAIL_* values to .env and refreshes config.">
                <FormField label="Mailer Driver" for-id="mail_mailer">
                    <select id="mail_mailer" v-model="form.mail.mailer" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="log">log (Local / Debug)</option>
                        <option value="smtp">smtp</option>
                        <option value="sendmail">sendmail</option>
                        <option value="resend">resend</option>
                        <option value="postmark">postmark</option>
                    </select>
                </FormField>
                <FormField label="SMTP Host" for-id="mail_host">
                    <Input id="mail_host" v-model="form.mail.host" />
                </FormField>
                <FormField label="SMTP Port" for-id="mail_port">
                    <Input id="mail_port" v-model="form.mail.port" />
                </FormField>
                <FormField label="SMTP Username" for-id="mail_username">
                    <Input id="mail_username" v-model="form.mail.username" />
                </FormField>
                <FormField label="SMTP Password" for-id="mail_password" :help="settings.mail?.password_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="mail_password" v-model="form.mail.password" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Encryption / Scheme" for-id="mail_scheme">
                    <select id="mail_scheme" v-model="form.mail.scheme" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                    </select>
                </FormField>
                <FormField label="From Address" for-id="mail_from_address">
                    <Input id="mail_from_address" v-model="form.mail.from_address" type="email" />
                </FormField>
                <FormField label="From Name" for-id="mail_from_name">
                    <Input id="mail_from_name" v-model="form.mail.from_name" />
                </FormField>
            </FormSection>

            <FormSection title="Send Test Email" description="Verify your active mail driver delivers messages properly.">
                <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-end">
                    <FormField label="Recipient Email" for-id="test_email_to" class="flex-1 w-full">
                        <Input id="test_email_to" v-model="testEmailTo" type="email" placeholder="you@example.com" />
                    </FormField>
                    <Button variant="outline" :disabled="sendingTestEmail || !testEmailTo" @click="sendTestEmail">
                        <Send class="w-4 h-4 mr-1.5" />
                        {{ sendingTestEmail ? 'Sending...' : 'Send Test Email' }}
                    </Button>
                </div>
            </FormSection>
        </div>

        <!-- Settings: E-mail templates -->
        <div v-if="activeTab === 'settings-email-templates'" class="space-y-6">
            <PageHeader title="E-mail Templates" description="Customize transactional email subjects and bodies. Supports {name}, {app_name}, and {url}.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Templates' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Welcome Email" description="Sent when a new user registers.">
                <FormField label="Subject" for-id="tpl_welcome_subject">
                    <Input id="tpl_welcome_subject" v-model="form.email_templates.welcome_subject" />
                </FormField>
                <FormField label="Body" for-id="tpl_welcome_body">
                    <Textarea id="tpl_welcome_body" v-model="form.email_templates.welcome_body" rows="4" />
                </FormField>
            </FormSection>

            <FormSection title="Email Verification" description="Sent to verify a user's email address.">
                <FormField label="Subject" for-id="tpl_verify_subject">
                    <Input id="tpl_verify_subject" v-model="form.email_templates.verify_email_subject" />
                </FormField>
                <FormField label="Body" for-id="tpl_verify_body">
                    <Textarea id="tpl_verify_body" v-model="form.email_templates.verify_email_body" rows="4" />
                </FormField>
            </FormSection>

            <FormSection title="Password Reset" description="Sent when a user requests a password reset link.">
                <FormField label="Subject" for-id="tpl_reset_subject">
                    <Input id="tpl_reset_subject" v-model="form.email_templates.reset_password_subject" />
                </FormField>
                <FormField label="Body" for-id="tpl_reset_body">
                    <Textarea id="tpl_reset_body" v-model="form.email_templates.reset_password_body" rows="4" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Processing engines -->
        <div v-if="activeTab === 'settings-processing-engines'" class="space-y-6">
            <PageHeader title="Processing Engines" description="Configure upload limits, queue mode, PDF rendering driver, and CLI binary paths.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Upload & Retention Limits" description="Global file size, count, and temporary file TTL settings.">
                <FormField label="Max File Size (MB)" for-id="max_file_size_mb">
                    <Input id="max_file_size_mb" v-model="form.max_file_size_mb" type="number" min="1" max="500" />
                </FormField>
                <FormField label="Max Files Per Job" for-id="max_files_per_job">
                    <Input id="max_files_per_job" v-model="form.max_files_per_job" type="number" min="1" max="100" />
                </FormField>
                <FormField label="Temporary File TTL (Minutes)" for-id="file_ttl_minutes">
                    <Input id="file_ttl_minutes" v-model="form.file_ttl_minutes" type="number" min="5" max="1440" />
                </FormField>
            </FormSection>

            <FormSection title="Queue & PDF Rendering" description="Choose synchronous or queued execution and HTML-to-PDF driver.">
                <FormField label="Queue Connection" for-id="queue_connection" help="Use 'sync' for instant processing without a queue worker.">
                    <select id="queue_connection" v-model="form.queue_connection" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="sync">sync (Instant)</option>
                        <option value="database">database (Worker)</option>
                        <option value="redis">redis (Worker)</option>
                    </select>
                </FormField>
                <FormField label="PDF Driver" for-id="pdf_driver">
                    <select id="pdf_driver" v-model="form.pdf_driver" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="dompdf">dompdf (Pure PHP)</option>
                        <option value="gotenberg">gotenberg</option>
                        <option value="browsershot">browsershot</option>
                    </select>
                </FormField>
                <FormField v-if="form.pdf_driver === 'gotenberg'" label="Gotenberg URL" for-id="gotenberg_url">
                    <Input id="gotenberg_url" v-model="form.gotenberg_url" placeholder="http://localhost:3000" />
                </FormField>
            </FormSection>

            <FormSection title="System Binaries" description="Paths or command names for optional CLI tools on VPS servers.">
                <div v-for="(info, key) in settings.binaries" :key="key" class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label :for="`bin_${key}`" class="text-sm font-medium uppercase">{{ key }}</label>
                        <StatusBadge :status="info.available ? 'success' : 'neutral'" :label="info.available ? 'Detected' : 'Not Found'" />
                    </div>
                    <Input :id="`bin_${key}`" v-model="form.binaries[key]" />
                </div>
            </FormSection>
        </div>

        <!-- Settings: Spam protection -->
        <div v-if="activeTab === 'settings-spam-protection'" class="space-y-6">
            <PageHeader title="Spam Protection" description="Configure honeypot, CAPTCHA provider, rate limits, and blocked email domains.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Bot & Abuse Prevention" description="Protect registration and tool endpoints from automated abuse.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Honeypot Protection</p>
                        <p class="text-xs text-muted-foreground">Reject hidden-field submissions from automated bots.</p>
                    </div>
                    <Switch v-model="form.spam_protection.honeypot_enabled" />
                </div>
                <FormField label="CAPTCHA Provider" for-id="captcha_provider">
                    <select id="captcha_provider" v-model="form.spam_protection.captcha_provider" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="none">None (Disabled)</option>
                        <option value="turnstile">Cloudflare Turnstile</option>
                        <option value="recaptcha">Google reCAPTCHA</option>
                    </select>
                </FormField>
                <FormField v-if="form.spam_protection.captcha_provider !== 'none'" label="Site Key" for-id="captcha_site_key">
                    <Input id="captcha_site_key" v-model="form.spam_protection.captcha_site_key" />
                </FormField>
                <FormField
                    v-if="form.spam_protection.captcha_provider !== 'none'"
                    label="Secret Key"
                    for-id="captcha_secret_key"
                    :help="settings.spam_protection?.captcha_secret_key_set ? 'Configured (leave blank to keep)' : 'Not configured'"
                >
                    <Input id="captcha_secret_key" v-model="form.spam_protection.captcha_secret_key" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Tool Upload Rate Limit (Requests / Minute)" for-id="rate_limit_per_minute">
                    <Input id="rate_limit_per_minute" v-model="form.spam_protection.rate_limit_per_minute" type="number" min="1" max="1000" />
                </FormField>
                <FormField label="Blocked Email Domains (comma-separated)" for-id="blocked_email_domains" help="Example: mailinator.com, tempmail.com">
                    <Textarea id="blocked_email_domains" v-model="form.spam_protection.blocked_email_domains" rows="3" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Cookie consent -->
        <div v-if="activeTab === 'settings-cookie-consent'" class="space-y-6">
            <PageHeader title="Cookie Consent" description="Configure the GDPR/privacy cookie consent banner shown on public pages.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Consent Banner" description="Stored in database settings and rendered live in the storefront.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Cookie Consent Banner</p>
                        <p class="text-xs text-muted-foreground">Display the consent banner until a visitor accepts or declines.</p>
                    </div>
                    <Switch v-model="form.cookie_consent.enabled" />
                </div>
                <FormField label="Banner Title" for-id="cookie_title">
                    <Input id="cookie_title" v-model="form.cookie_consent.title" />
                </FormField>
                <FormField label="Banner Message" for-id="cookie_message">
                    <Textarea id="cookie_message" v-model="form.cookie_consent.message" rows="3" />
                </FormField>
                <FormField label="Accept Button Label" for-id="cookie_accept">
                    <Input id="cookie_accept" v-model="form.cookie_consent.accept_text" />
                </FormField>
                <FormField label="Decline Button Label" for-id="cookie_decline">
                    <Input id="cookie_decline" v-model="form.cookie_consent.decline_text" />
                </FormField>
                <FormField label="Privacy Policy URL" for-id="cookie_privacy_url">
                    <Input id="cookie_privacy_url" v-model="form.cookie_consent.privacy_url" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Analytics & custom code -->
        <div v-if="activeTab === 'settings-analytics'" class="space-y-6">
            <PageHeader title="Analytics & Custom Code" description="Inject Google Analytics and custom head/body HTML snippets into the public app.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Tracking & Scripts" description="Rendered automatically in app.blade.php for public pages.">
                <FormField label="Google Analytics Measurement ID" for-id="ga_measurement_id" help="Example: G-XXXXXXXXXX">
                    <Input id="ga_measurement_id" v-model="form.analytics.ga_measurement_id" placeholder="G-XXXXXXXXXX" />
                </FormField>
                <FormField label="Custom <head> Code" for-id="custom_head_code" help="Injected before </head>">
                    <Textarea id="custom_head_code" v-model="form.analytics.custom_head_code" rows="4" class="font-mono text-xs" />
                </FormField>
                <FormField label="Custom <body> Footer Code" for-id="custom_body_code" help="Injected before </body>">
                    <Textarea id="custom_body_code" v-model="form.analytics.custom_body_code" rows="4" class="font-mono text-xs" />
                </FormField>
            </FormSection>
        </div>

        <!-- Ads: Ad Slots -->
        <div v-if="activeTab === 'ads-slots'" class="space-y-6">
            <PageHeader title="Ad Slots" description="Manage HTML/AdSense snippets rendered across storefront placements.">
                <template #actions>
                    <Button variant="outline" @click="addAdSlot">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Slot
                    </Button>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Slots' }}
                    </Button>
                </template>
            </PageHeader>

            <div class="space-y-4">
                <Card v-for="(slot, idx) in form.ad_slots" :key="slot.id">
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-base">{{ slot.name || 'Ad Slot' }}</CardTitle>
                        <div class="flex items-center gap-3">
                            <Switch v-model="slot.enabled" />
                            <Button variant="ghost" size="sm" @click="removeAdSlot(idx)">
                                <Trash2 class="w-4 h-4 text-destructive" />
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="grid sm:grid-cols-2 gap-3">
                            <FormField label="Slot Name">
                                <Input v-model="slot.name" />
                            </FormField>
                            <FormField label="Placement">
                                <select v-model="slot.placement" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                                    <option value="header">Header Banner</option>
                                    <option value="tool_top">Above Tool Workspace</option>
                                    <option value="tool_bottom">Below Tool Workspace</option>
                                    <option value="download">Download Page</option>
                                    <option value="footer">Footer Banner</option>
                                </select>
                            </FormField>
                        </div>
                        <FormField label="Ad HTML / Script Code">
                            <Textarea v-model="slot.code" rows="3" class="font-mono text-xs" placeholder="<ins class='adsbygoogle' ...></ins>" />
                        </FormField>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="backupsList.length > 0">
                <CardHeader>
                    <CardTitle>Backup Archives (Spatie Laravel Backup)</CardTitle>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Archive</th>
                                <th class="py-2 pr-4">Size</th>
                                <th class="py-2">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="b in backupsList" :key="b.name">
                                <td class="py-2 pr-4 font-mono text-xs">{{ b.name }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ (b.size / 1024).toFixed(1) }} KB</td>
                                <td class="py-2 text-xs text-muted-foreground">{{ b.last_modified }}</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Ads: Ad settings -->
        <div v-if="activeTab === 'ads-settings'" class="space-y-6">
            <PageHeader title="Ad Settings" description="Global advertising controls, Pro ad-free toggle, AdSense ID, and ads.txt.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Ad Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Global Ad Controls" description="Controls whether ad slots are rendered on the frontend.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Ads</p>
                        <p class="text-xs text-muted-foreground">Render enabled ad slots on public pages.</p>
                    </div>
                    <Switch v-model="form.ad_settings.enabled" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Hide Ads for Pro Subscribers</p>
                        <p class="text-xs text-muted-foreground">Automatically hide all ads for authenticated Pro users.</p>
                    </div>
                    <Switch v-model="form.ad_settings.hide_ads_for_pro" />
                </div>
                <FormField label="Google AdSense Publisher ID" for-id="adsense_pub_id" help="Example: ca-pub-1234567890123456">
                    <Input id="adsense_pub_id" v-model="form.ad_settings.adsense_publisher_id" placeholder="ca-pub-..." />
                </FormField>
                <FormField label="ads.txt Content" for-id="ads_txt" help="Served live at /ads.txt">
                    <Textarea id="ads_txt" v-model="form.ad_settings.ads_txt" rows="4" class="font-mono text-xs" />
                </FormField>
            </FormSection>
        </div>

        <!-- SEO: SEO settings -->
        <div v-if="activeTab === 'seo-settings'" class="space-y-6">
            <PageHeader title="SEO Settings" description="Configure default meta tags, XML sitemap, and robots.txt.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save SEO Settings' }}
                    </Button>
                </template>
            </PageHeader>

            <FormSection title="Global Meta & Indexing" description="Applied across public routes when no page-specific override matches.">
                <FormField label="Title Suffix" for-id="seo_title_suffix">
                    <Input id="seo_title_suffix" v-model="form.seo_settings.title_suffix" placeholder=" — PDFTools" />
                </FormField>
                <FormField label="Default Meta Description" for-id="seo_default_desc">
                    <Textarea id="seo_default_desc" v-model="form.seo_settings.default_description" rows="2" />
                </FormField>
                <FormField label="Default OpenGraph Image URL" for-id="seo_og_image">
                    <Input id="seo_og_image" v-model="form.seo_settings.default_og_image" placeholder="https://..." />
                </FormField>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable XML Sitemap</p>
                        <p class="text-xs text-muted-foreground">Serve dynamic sitemap at /sitemap.xml.</p>
                    </div>
                    <Switch v-model="form.seo_settings.sitemap_enabled" />
                </div>
                <FormField label="robots.txt Content" for-id="seo_robots_txt" help="Served live at /robots.txt">
                    <Textarea id="seo_robots_txt" v-model="form.seo_settings.robots_txt" rows="4" class="font-mono text-xs" />
                </FormField>
            </FormSection>
        </div>

        <!-- SEO: Page Titles And Descriptions -->
        <div v-if="activeTab === 'seo-pages'" class="space-y-6">
            <PageHeader title="Page Titles & Descriptions" description="Override <title>, meta description, and noindex per URL path.">
                <template #actions>
                    <Button variant="outline" @click="addSeoPage">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Page Rule
                    </Button>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Pages' }}
                    </Button>
                </template>
            </PageHeader>

            <div class="space-y-4">
                <Card v-for="(pageRule, idx) in form.seo_pages" :key="idx">
                    <CardContent class="pt-6 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <FormField label="Path" class="flex-1">
                                <Input v-model="pageRule.path" placeholder="/tools/merge-pdf" />
                            </FormField>
                            <div class="flex items-center gap-3 pt-5">
                                <label class="inline-flex items-center gap-2 text-xs">
                                    <Switch v-model="pageRule.noindex" />
                                    <span>noindex</span>
                                </label>
                                <Button variant="ghost" size="sm" @click="removeSeoPage(idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                        <FormField label="Meta Title">
                            <Input v-model="pageRule.title" />
                        </FormField>
                        <FormField label="Meta Description">
                            <Textarea v-model="pageRule.description" rows="2" />
                        </FormField>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="backupsList.length > 0">
                <CardHeader>
                    <CardTitle>Backup Archives (Spatie Laravel Backup)</CardTitle>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Archive</th>
                                <th class="py-2 pr-4">Size</th>
                                <th class="py-2">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="b in backupsList" :key="b.name">
                                <td class="py-2 pr-4 font-mono text-xs">{{ b.name }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ (b.size / 1024).toFixed(1) }} KB</td>
                                <td class="py-2 text-xs text-muted-foreground">{{ b.last_modified }}</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- SEO: Redirects -->
        <div v-if="activeTab === 'seo-redirects'" class="space-y-6">
            <PageHeader title="URL Redirects" description="Manage 301/302 redirects enforced on incoming GET requests.">
                <template #actions>
                    <Button variant="outline" @click="addSeoRedirect">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Redirect
                    </Button>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Redirects' }}
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6 space-y-3">
                    <div v-for="(rule, idx) in form.seo_redirects" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center border-b pb-3 last:border-b-0">
                        <Input v-model="rule.from_path" placeholder="/old-url" class="sm:col-span-4 font-mono text-xs" />
                        <Input v-model="rule.to_url" placeholder="/new-url or https://..." class="sm:col-span-4 font-mono text-xs" />
                        <select v-model.number="rule.status_code" class="sm:col-span-2 rounded-md border border-input bg-background px-2 py-2 text-xs">
                            <option :value="301">301</option>
                            <option :value="302">302</option>
                        </select>
                        <div class="sm:col-span-2 flex items-center justify-end gap-2">
                            <Switch v-model="rule.enabled" />
                            <Button variant="ghost" size="sm" @click="removeSeoRedirect(idx)">
                                <Trash2 class="w-4 h-4 text-destructive" />
                            </Button>
                        </div>
                    </div>
                    <p v-if="form.seo_redirects.length === 0" class="text-sm text-muted-foreground text-center py-4">
                        No redirects configured yet.
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Localization: Languages -->
        <div v-if="activeTab === 'localization-languages'" class="space-y-6">
            <PageHeader title="Languages" description="Configure supported locales, RTL direction, and default language.">
                <template #actions>
                    <Button variant="outline" @click="addLanguage">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Language
                    </Button>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Languages' }}
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6 space-y-3">
                    <div v-for="(lang, idx) in form.languages" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center border-b pb-3 last:border-b-0">
                        <Input v-model="lang.code" placeholder="en" class="sm:col-span-2 font-mono text-xs" />
                        <Input v-model="lang.name" placeholder="English" class="sm:col-span-3 text-sm" />
                        <Input v-model="lang.native_name" placeholder="English" class="sm:col-span-3 text-sm" />
                        <div class="sm:col-span-4 flex items-center justify-end gap-2">
                            <label class="inline-flex items-center gap-1 text-xs">
                                <Switch v-model="lang.rtl" />
                                <span>RTL</span>
                            </label>
                            <label class="inline-flex items-center gap-1 text-xs">
                                <Switch v-model="lang.enabled" />
                                <span>On</span>
                            </label>
                            <Button size="sm" :variant="lang.is_default ? 'default' : 'outline'" @click="setDefaultLanguage(idx)">
                                {{ lang.is_default ? 'Default' : 'Set Default' }}
                            </Button>
                            <Button v-if="form.languages.length > 1" variant="ghost" size="sm" @click="removeLanguage(idx)">
                                <Trash2 class="w-4 h-4 text-destructive" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Localization: Translations -->
        <div v-if="activeTab === 'localization-translations'" class="space-y-6">
            <PageHeader title="Translations" description="Edit UI translation strings for each configured language.">
                <template #actions>
                    <Button :disabled="saving" @click="saveSettings">
                        <CheckCircle2 class="w-4 h-4 mr-1.5" />
                        {{ saving ? 'Saving...' : 'Save Translations' }}
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <label class="text-sm font-medium">Language:</label>
                        <select v-model="selectedLangCode" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option v-for="lang in form.languages" :key="lang.code" :value="lang.code">
                                {{ lang.name }} ({{ lang.code }})
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="(val, key) in (form.translations[selectedLangCode] || {})"
                            :key="key"
                            class="grid sm:grid-cols-12 gap-2 items-center"
                        >
                            <span class="sm:col-span-4 font-mono text-xs text-muted-foreground">{{ key }}</span>
                            <Input v-model="form.translations[selectedLangCode][key]" class="sm:col-span-8" />
                        </div>
                    </div>

                    <div class="pt-3 border-t flex flex-col sm:flex-row gap-2">
                        <Input v-model="newTransKey" placeholder="New key (e.g. hero.cta)" class="sm:w-56 font-mono text-xs" />
                        <Input v-model="newTransVal" placeholder="Translated text..." class="flex-1" />
                        <Button variant="outline" @click="addTranslationKey">
                            <Plus class="w-4 h-4 mr-1.5" />
                            Add Key
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Site Doctor -->
        <div v-if="activeTab === 'site-doctor'" class="space-y-6">
            <PageHeader
                title="Site Doctor"
                :description="`Health diagnostics checked at ${doctorReport.checked_at}`"
            >
                <template #actions>
                    <Button :disabled="runningDoctor" @click="runSiteDoctor">
                        <Heart class="w-4 h-4 mr-1.5" />
                        {{ runningDoctor ? 'Running...' : 'Re-run Diagnostics' }}
                    </Button>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <StatsCard title="Passed Checks" :value="doctorReport.summary.passed" trend="up" :icon="CheckCircle2" />
                <StatsCard title="Warnings" :value="doctorReport.summary.warnings" trend="neutral" :icon="AlertTriangle" />
                <StatsCard title="Failed Checks" :value="doctorReport.summary.failed" trend="down" :icon="AlertTriangle" />
            </div>

            <Card>
                <CardContent class="pt-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b text-muted-foreground">
                                <tr>
                                    <th class="py-2.5 pr-4">Category</th>
                                    <th class="py-2.5 pr-4">Check</th>
                                    <th class="py-2.5 pr-4">Status</th>
                                    <th class="py-2.5">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="check in doctorReport.checks" :key="check.id">
                                    <td class="py-2.5 pr-4 text-xs uppercase text-muted-foreground">{{ check.category }}</td>
                                    <td class="py-2.5 pr-4 font-medium">{{ check.label }}</td>
                                    <td class="py-2.5 pr-4">
                                        <StatusBadge :status="doctorStatusMap(check.status)" :label="check.status" />
                                    </td>
                                    <td class="py-2.5 text-muted-foreground">{{ check.detail }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- System tools -->
        <div v-if="activeTab === 'system-tools'" class="space-y-6">
            <PageHeader
                title="System tools"
                description="One-click maintenance, cache optimization, queue recovery, and log cleanup."
            />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <Card v-for="tool in systemToolActions" :key="tool.id">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <component :is="tool.icon" class="w-4 h-4 text-primary" />
                            <span>{{ tool.title }}</span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="flex items-center justify-between gap-4">
                        <p class="text-sm text-muted-foreground">{{ tool.description }}</p>
                        <Button
                            :variant="tool.variant"
                            size="sm"
                            :disabled="runningTool !== null"
                            @click="executeSystemTool(tool.id)"
                            class="shrink-0"
                        >
                            {{ runningTool === tool.id ? 'Running...' : tool.button }}
                        </Button>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="backupsList.length > 0">
                <CardHeader>
                    <CardTitle>Backup Archives (Spatie Laravel Backup)</CardTitle>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Archive</th>
                                <th class="py-2 pr-4">Size</th>
                                <th class="py-2">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="b in backupsList" :key="b.name">
                                <td class="py-2 pr-4 font-mono text-xs">{{ b.name }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ (b.size / 1024).toFixed(1) }} KB</td>
                                <td class="py-2 text-xs text-muted-foreground">{{ b.last_modified }}</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <!-- Audit Log -->
        <div v-if="activeTab === 'audit-log'" class="space-y-6">
            <PageHeader
                title="Audit Log"
                description="Track admin settings changes, role updates, diagnostics, and system tool runs."
            >
                <template #actions>
                    <Button variant="outline" :disabled="loadingLogs" @click="refreshAuditLogs">
                        <RefreshCw class="w-4 h-4 mr-1.5" />
                        Refresh
                    </Button>
                    <Button variant="outline" :disabled="loadingLogs" @click="clearAuditLogs">
                        <Trash2 class="w-4 h-4 mr-1.5" />
                        Clear Log
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="pt-6 space-y-4">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <Input
                            v-model="logSearch"
                            placeholder="Search action, target, or IP..."
                            @keyup.enter="refreshAuditLogs"
                            class="sm:max-w-xs"
                        />
                        <select
                            v-model="logActionFilter"
                            @change="refreshAuditLogs"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm sm:w-56"
                        >
                            <option value="">All Actions</option>
                            <option value="settings.updated">settings.updated</option>
                            <option value="user.role_updated">user.role_updated</option>
                            <option value="system_tool.executed">system_tool.executed</option>
                            <option value="site_doctor.checked">site_doctor.checked</option>
                            <option value="audit_log.cleared">audit_log.cleared</option>
                        </select>
                        <Button variant="outline" size="sm" @click="refreshAuditLogs">Filter</Button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b text-muted-foreground">
                                <tr>
                                    <th class="py-2.5 pr-4">Action</th>
                                    <th class="py-2.5 pr-4">Target</th>
                                    <th class="py-2.5 pr-4">Actor</th>
                                    <th class="py-2.5 pr-4">IP</th>
                                    <th class="py-2.5">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="log in auditLogRows" :key="log.id">
                                    <td class="py-2.5 pr-4">
                                        <Badge variant="secondary">{{ log.action }}</Badge>
                                    </td>
                                    <td class="py-2.5 pr-4 font-mono text-xs">{{ log.target || '—' }}</td>
                                    <td class="py-2.5 pr-4">{{ log.actor }}</td>
                                    <td class="py-2.5 pr-4 font-mono text-xs text-muted-foreground">{{ log.ip_address || '—' }}</td>
                                    <td class="py-2.5 text-xs text-muted-foreground">{{ log.created_at }}</td>
                                </tr>
                                <tr v-if="auditLogRows.length === 0">
                                    <td colspan="5" class="py-6 text-center text-muted-foreground">
                                        No audit log entries yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AdminLayout>
</template>
