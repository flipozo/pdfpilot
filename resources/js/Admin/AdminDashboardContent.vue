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
    binaries: Object.fromEntries(
        Object.entries(props.settings.binaries || {}).map(([key, info]) => [key, info.path]),
    ),
});

const breadcrumbs = computed(() => {
    const labels = {
        overview: 'Overview',
        jobs: 'Tool Jobs',
        users: 'Users & Roles',
        'settings-general': 'Settings — General',
        'settings-appearance': 'Settings — Appearance',
        'settings-email': 'Settings — E-mail',
        'settings-email-templates': 'Settings — E-mail templates',
        'settings-processing-engines': 'Settings — Processing engines',
        'settings-spam-protection': 'Settings — Spam protection',
        'settings-cookie-consent': 'Settings — Cookie consent',
        'settings-analytics': 'Settings — Analytics & custom code',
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
];

const executeSystemTool = async (actionId) => {
    runningTool.value = actionId;
    try {
        const res = await apiRequest(`/admin/system-tools/${actionId}`, 'POST');
        toast.success('System tool completed', res.message);
    } catch (err) {
        toast.error('System tool failed', err.message);
    } finally {
        runningTool.value = null;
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
