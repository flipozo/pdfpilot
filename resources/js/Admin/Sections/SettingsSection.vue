<script setup>
import { computed, reactive, ref, watch } from 'vue';
import {
    Button,
    DataTable,
    FormField,
    FormSection,
    Input,
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    StatusBadge,
    Switch,
    Textarea,
    useToast,
} from '@flipozo/admin-ui';
import {
    BarChart3,
    ChevronRight,
    CreditCard,
    Fingerprint,
    Globe,
    HardDrive,
    Lock,
    Mail,
    MailOpen,
    PanelLeft,
    Percent,
    Plus,
    Send,
    Settings,
    ShieldCheck,
    Trash2,
} from '@lucide/vue';
import { apiRequest } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    settings: { type: Object, required: true },
    sales: { type: Object, default: () => ({}) },
    adminUser: { type: Object, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['update:activeTab', 'save']);

const toast = useToast();
const sendingTestEmail = ref(false);
const testEmailTo = ref(props.adminUser?.email || '');
const plansList = ref((props.sales?.plans || []).map((p) => ({ ...p })));
const regionalPricesList = ref((props.sales?.regionalPrices || []).map((r) => ({ ...r })));
const newRegionalPrice = reactive({ plan_id: '', country_code: 'IN', currency: 'INR', price_monthly_cents: 49900, price_yearly_cents: 499000 });
const taxRatesList = ref((props.sales?.taxRates || []).map((t) => ({ ...t })));
const newTaxRate = reactive({ name: 'GST', country_code: 'IN', rate_percent: 18, is_inclusive: false, is_active: true });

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

const deleteTaxRate = async (id) => {
    try {
        await apiRequest(`/admin/sales/taxes/${id}`, 'DELETE');
        taxRatesList.value = taxRatesList.value.filter((t) => t.id !== id);
    } catch (err) {
        toast.error('Failed to delete tax rate', err.message);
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

const deleteRegionalPrice = async (id) => {
    try {
        await apiRequest(`/admin/sales/regional-prices/${id}`, 'DELETE');
        regionalPricesList.value = regionalPricesList.value.filter((r) => r.id !== id);
    } catch (err) {
        toast.error('Failed to delete regional price', err.message);
    }
};

const taxColumns = [
    { id: 'name', header: 'Name', accessorKey: 'name', sortable: true },
    { id: 'country_code', header: 'Country', accessorKey: 'country_code', sortable: true },
    { id: 'rate_percent', header: 'Rate', accessorKey: 'rate_percent', sortable: true },
    { id: 'is_inclusive', header: 'Mode', accessorKey: 'is_inclusive', sortable: true },
];

const regionalPriceColumns = [
    { id: 'plan', header: 'Plan', accessorFn: (row) => row.plan?.name || '', sortable: true },
    { id: 'country_code', header: 'Country', accessorKey: 'country_code', sortable: true },
    { id: 'price_monthly_cents', header: 'Monthly', accessorKey: 'price_monthly_cents', sortable: true },
    { id: 'price_yearly_cents', header: 'Yearly', accessorKey: 'price_yearly_cents', sortable: true },
];

const settingsNavItems = [
    { id: 'settings-general', label: 'Site settings', icon: Settings },
    { id: 'settings-signin', label: 'Sign-in settings', icon: Lock },
    {
        id: 'settings-email-group',
        label: 'Email Configuration',
        icon: Mail,
        children: [
            { id: 'settings-email', label: 'E-mail', icon: Mail },
            { id: 'settings-email-templates', label: 'E-mail templates', icon: MailOpen },
        ],
    },
    { id: 'settings-payment', label: 'Payment Settings', icon: CreditCard },
    { id: 'settings-regional-prices', label: 'Regional Prices', icon: Globe },
    { id: 'settings-taxes', label: 'Tax settings', icon: Percent },
    { id: 'settings-processing-engines', label: 'Processing engines', icon: HardDrive },
    { id: 'settings-spam-protection', label: 'Spam protection', icon: Fingerprint },
    { id: 'settings-cookie-consent', label: 'Cookie consent', icon: ShieldCheck },
    { id: 'settings-analytics', label: 'Analytics & custom code', icon: BarChart3 },
];

const mobileMenuOpen = ref(false);
const openGroups = ref(['settings-email-group']);

const isItemActive = (item) => {
    if (item.id === props.activeTab) {
        return true;
    }
    return Boolean(item.children?.some((child) => child.id === props.activeTab));
};

const isGroupOpen = (item) => openGroups.value.includes(item.id);

const toggleGroup = (id) => {
    openGroups.value = openGroups.value.includes(id)
        ? openGroups.value.filter((groupId) => groupId !== id)
        : [...openGroups.value, id];
};

const selectSettingsTab = (id) => {
    emit('update:activeTab', id);
    mobileMenuOpen.value = false;
};

watch(
    () => props.activeTab,
    (tab) => {
        for (const item of settingsNavItems) {
            if (item.children?.some((child) => child.id === tab) && !openGroups.value.includes(item.id)) {
                openGroups.value = [...openGroups.value, item.id];
            }
        }
    },
    { immediate: true },
);

const activeSettingsLabel = computed(() => {
    for (const item of settingsNavItems) {
        if (item.id === props.activeTab) {
            return item.label;
        }
        const child = item.children?.find((c) => c.id === props.activeTab);
        if (child) {
            return child.label;
        }
    }
    return 'Settings';
});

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
</script>

<template>
    <div class="flex h-full w-full overflow-hidden">
        <aside
            aria-label="Settings sections"
            class="hidden h-full w-[260px] shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground select-none md:flex"
        >
            <div class="shrink-0 border-b border-sidebar-border/70 px-4 py-3">
                <div class="flex h-7 items-center gap-2.5 px-1.5 text-foreground">
                    <PanelLeft class="h-5 w-5 shrink-0" aria-hidden="true" />
                    <h2 class="text-base font-medium">Settings</h2>
                </div>
            </div>
            <nav class="flex-1 space-y-1.5 overflow-y-auto p-4 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#cfd4dc] [&::-webkit-scrollbar-button]:hidden">
                <template v-for="item in settingsNavItems" :key="item.id">
                    <div v-if="item.children?.length">
                        <button
                            type="button"
                            :aria-expanded="isGroupOpen(item)"
                            class="group flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-left text-sm font-medium transition-colors"
                            :class="isItemActive(item) ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                            @click="toggleGroup(item.id)"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <component
                                    :is="item.icon"
                                    class="h-4 w-4 shrink-0 transition-colors"
                                    :class="isItemActive(item) ? 'text-foreground' : 'text-muted-foreground group-hover:text-foreground'"
                                    aria-hidden="true"
                                />
                                <span class="truncate leading-tight">{{ item.label }}</span>
                            </div>
                            <ChevronRight
                                class="h-3.5 w-3.5 shrink-0 text-muted-foreground transition-transform duration-200"
                                :class="{ 'rotate-90': isGroupOpen(item) }"
                                aria-hidden="true"
                            />
                        </button>
                        <div v-if="isGroupOpen(item)" class="mt-1.5 ml-4 border-l border-sidebar-border pl-3">
                            <ul class="space-y-1">
                                <li v-for="child in item.children" :key="child.id" class="relative">
                                    <span
                                        v-if="activeTab === child.id"
                                        class="absolute -left-[13px] top-1/2 h-5 w-[2px] -translate-y-1/2 rounded-full bg-sidebar-primary"
                                        aria-hidden="true"
                                    />
                                    <button
                                        type="button"
                                        :aria-current="activeTab === child.id ? 'page' : undefined"
                                        class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm font-medium transition-colors"
                                        :class="activeTab === child.id ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                                        @click="selectSettingsTab(child.id)"
                                    >
                                        <span class="truncate">{{ child.label }}</span>
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <button
                        v-else
                        type="button"
                        :aria-current="activeTab === item.id ? 'page' : undefined"
                        class="group flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-left text-sm font-medium transition-colors"
                        :class="activeTab === item.id ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                        @click="selectSettingsTab(item.id)"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <component
                                :is="item.icon"
                                class="h-4 w-4 shrink-0 transition-colors"
                                :class="activeTab === item.id ? 'text-foreground' : 'text-muted-foreground group-hover:text-foreground'"
                                aria-hidden="true"
                            />
                            <div class="min-w-0 flex-1">
                                <span class="block truncate leading-tight">{{ item.label }}</span>
                            </div>
                        </div>
                        <ChevronRight
                            v-if="activeTab === item.id"
                            class="ml-1.5 h-3.5 w-3.5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </button>
                </template>
            </nav>
        </aside>

        <Sheet :open="mobileMenuOpen" @update:open="mobileMenuOpen = $event">
            <SheetContent side="left" class="w-[260px] bg-sidebar p-0 text-sidebar-foreground">
                <SheetTitle class="sr-only">Settings</SheetTitle>
                <SheetDescription class="sr-only">Settings navigation sections</SheetDescription>
                <div class="border-b border-sidebar-border/70 px-4 py-3">
                    <div class="flex h-7 items-center gap-2.5 px-1.5 text-foreground">
                        <PanelLeft class="h-5 w-5 shrink-0" aria-hidden="true" />
                        <span class="text-base font-medium">Settings</span>
                    </div>
                </div>
                <nav class="flex-1 space-y-1.5 overflow-y-auto p-4 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#cfd4dc] [&::-webkit-scrollbar-button]:hidden">
                    <template v-for="item in settingsNavItems" :key="item.id">
                        <div v-if="item.children?.length">
                            <button
                                type="button"
                                :aria-expanded="isGroupOpen(item)"
                                class="flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-left text-sm font-medium transition-colors"
                                :class="isItemActive(item) ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                                @click="toggleGroup(item.id)"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span class="truncate leading-tight">{{ item.label }}</span>
                                </div>
                                <ChevronRight class="h-3.5 w-3.5 shrink-0 text-muted-foreground transition-transform duration-200" :class="{ 'rotate-90': isGroupOpen(item) }" aria-hidden="true" />
                            </button>
                            <div v-if="isGroupOpen(item)" class="mt-1.5 ml-4 border-l border-sidebar-border pl-3">
                                <ul class="space-y-1">
                                    <li v-for="child in item.children" :key="child.id" class="relative">
                                        <button
                                            type="button"
                                            class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm font-medium transition-colors"
                                            :class="activeTab === child.id ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                                            @click="selectSettingsTab(child.id)"
                                        >
                                            <span class="truncate">{{ child.label }}</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <button
                            v-else
                            type="button"
                            class="flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-left text-sm font-medium transition-colors"
                            :class="activeTab === item.id ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                            @click="selectSettingsTab(item.id)"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span class="truncate leading-tight">{{ item.label }}</span>
                            </div>
                            <ChevronRight v-if="activeTab === item.id" class="h-3.5 w-3.5 text-muted-foreground" aria-hidden="true" />
                        </button>
                    </template>
                </nav>
            </SheetContent>
        </Sheet>

        <div class="flex h-full min-w-0 flex-1 flex-col overflow-hidden bg-background">
            <div class="flex min-h-[53px] shrink-0 items-center justify-between gap-3 border-b border-border bg-card px-4 py-2 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        aria-label="Open settings menu"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-border bg-card text-foreground hover:bg-muted md:hidden cursor-pointer"
                        @click="mobileMenuOpen = true"
                    >
                        <PanelLeft class="h-4 w-4" aria-hidden="true" />
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-semibold text-title">{{ activeSettingsLabel }}</h1>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                        {{ saving ? 'Saving...' : 'Save Settings' }}
                    </Button>
                </div>
            </div>

            <div class="min-w-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 [scrollbar-gutter:stable]">
                <div class="mx-auto w-full max-w-4xl space-y-6">

        <!-- Settings: General -->
        <div v-if="activeTab === 'settings-general'" class="space-y-6">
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

        <!-- Settings: Payment -->
        <div v-if="activeTab === 'settings-payment'" class="space-y-6">
            <FormSection title="Checkout & Currency" description="Configure default currency, Stripe Cashier keys, and manual payment options.">
                <div class="grid sm:grid-cols-2 gap-3">
                    <FormField label="Default Currency" for-id="payment_currency">
                        <Input id="payment_currency" v-model="form.payment_settings.currency" maxlength="3" />
                    </FormField>
                    <FormField label="Invoice Prefix" for-id="payment_invoice_prefix">
                        <Input id="payment_invoice_prefix" v-model="form.payment_settings.invoice_prefix" />
                    </FormField>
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
                <FormField label="Stripe Publishable Key" for-id="payment_stripe_key">
                    <Input id="payment_stripe_key" v-model="form.stripe_key" />
                </FormField>
                <FormField label="Stripe Secret Key" for-id="payment_stripe_secret" :help="settings.stripe_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="payment_stripe_secret" v-model="form.stripe_secret" type="password" placeholder="••••••••" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Tax settings -->
        <div v-if="activeTab === 'settings-taxes'" class="space-y-6">
            <FormSection title="Add Tax Rate" description="Configure VAT, GST, or sales tax rates. Specify country code or leave blank for global.">
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Tax Name" for-id="tax_name"><Input id="tax_name" v-model="newTaxRate.name" placeholder="GST" /></FormField>
                    <FormField label="Country (optional)" for-id="tax_country"><Input id="tax_country" v-model="newTaxRate.country_code" maxlength="2" /></FormField>
                    <FormField label="Rate (%)" for-id="tax_rate"><Input id="tax_rate" v-model="newTaxRate.rate_percent" type="number" step="0.01" /></FormField>
                </div>
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <Switch v-model="newTaxRate.is_inclusive" />
                        <span>Tax Inclusive</span>
                    </label>
                    <Button :disabled="!newTaxRate.name" @click="createTaxRate"><Plus />Add Tax Rate</Button>
                </div>
            </FormSection>

            <DataTable
                :rows="taxRatesList"
                :columns="taxColumns"
                :get-row-id="(row) => String(row.id)"
                :show-toolbar="false"
                empty-title="No tax rates configured"
            >
                <template #cell-name="{ row }">
                    <span class="font-medium">{{ row.name }}</span>
                </template>
                <template #cell-country_code="{ row }">
                    <span class="font-mono text-xs">{{ row.country_code || 'Global' }}</span>
                </template>
                <template #cell-rate_percent="{ row }">
                    <span class="font-mono text-xs">{{ row.rate_percent }}%</span>
                </template>
                <template #cell-is_inclusive="{ row }">
                    <span class="text-xs">{{ row.is_inclusive ? 'Inclusive' : 'Exclusive' }}</span>
                </template>
                <template #actions="{ row }">
                    <Button variant="ghost" size="sm" @click="deleteTaxRate(row.id)">
                        <Trash2 class="text-destructive" />
                    </Button>
                </template>
            </DataTable>
        </div>

        <!-- Settings: Sign-in settings -->
        <div v-if="activeTab === 'settings-signin'" class="space-y-6">
            <FormSection title="Authentication Policies" description="Control registration, email verification, and one-click login.">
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
                <FormField label="Google Client ID" for-id="signin_google_client_id">
                    <Input id="signin_google_client_id" v-model="form.google_client_id" />
                </FormField>
                <FormField label="Google Client Secret" for-id="signin_google_client_secret" :help="settings.google_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="signin_google_client_secret" v-model="form.google_client_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="GitHub Client ID" for-id="signin_github_client_id">
                    <Input id="signin_github_client_id" v-model="form.github_client_id" />
                </FormField>
                <FormField label="GitHub Client Secret" for-id="signin_github_client_secret" :help="settings.github_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="signin_github_client_secret" v-model="form.github_client_secret" type="password" placeholder="••••••••" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Regional Prices -->
        <div v-if="activeTab === 'settings-regional-prices'" class="space-y-6">
            <FormSection title="Add Regional Price" description="Override plan pricing by 2-letter country code (PPP / local currency).">
                <div class="grid sm:grid-cols-5 gap-3">
                    <FormField label="Plan" for-id="rp_plan">
                        <select id="rp_plan" v-model="newRegionalPrice.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                            <option value="">Select plan...</option>
                            <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </FormField>
                    <FormField label="Country (ISO)" for-id="rp_country"><Input id="rp_country" v-model="newRegionalPrice.country_code" maxlength="2" /></FormField>
                    <FormField label="Currency" for-id="rp_currency"><Input id="rp_currency" v-model="newRegionalPrice.currency" maxlength="3" /></FormField>
                    <FormField label="Monthly (cents)" for-id="rp_monthly"><Input id="rp_monthly" v-model="newRegionalPrice.price_monthly_cents" type="number" /></FormField>
                    <FormField label="Yearly (cents)" for-id="rp_yearly"><Input id="rp_yearly" v-model="newRegionalPrice.price_yearly_cents" type="number" /></FormField>
                </div>
                <div class="flex justify-end">
                    <Button :disabled="!newRegionalPrice.plan_id" @click="createRegionalPrice">Save Regional Price</Button>
                </div>
            </FormSection>

            <DataTable
                :rows="regionalPricesList"
                :columns="regionalPriceColumns"
                :get-row-id="(row) => String(row.id)"
                :show-toolbar="false"
                empty-title="No regional prices configured"
            >
                <template #cell-plan="{ row }">
                    <span class="font-medium">{{ row.plan?.name }}</span>
                </template>
                <template #cell-country_code="{ row }">
                    <span class="font-mono text-xs">{{ row.country_code }}</span>
                </template>
                <template #cell-price_monthly_cents="{ row }">
                    <span class="font-mono text-xs">{{ (row.price_monthly_cents / 100).toFixed(2) }} {{ row.currency }}</span>
                </template>
                <template #cell-price_yearly_cents="{ row }">
                    <span class="font-mono text-xs">{{ (row.price_yearly_cents / 100).toFixed(2) }} {{ row.currency }}</span>
                </template>
                <template #actions="{ row }">
                    <Button variant="ghost" size="sm" @click="deleteRegionalPrice(row.id)">
                        <Trash2 class="text-destructive" />
                    </Button>
                </template>
            </DataTable>
        </div>
                </div>
            </div>
        </div>
    </div>
</template>
