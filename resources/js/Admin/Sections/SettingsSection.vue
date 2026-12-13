<script setup>
import { computed, reactive, ref, watch } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    Checkbox,
    DataTable,
    FormField,
    FormSection,
    Input,
    RadioGroup,
    RadioGroupItem,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SortableList,
    StatusBadge,
    Switch,
    TextEditor,
    Textarea,
    formatCurrency,
    useToast,
} from '@flipozo/admin-ui';
import {
    AlertTriangle,
    Archive,
    ArrowLeft,
    BarChart3,
    Bell,
    ChevronRight,
    Copy,
    CreditCard,
    ExternalLink,
    Fingerprint,
    Globe,
    HardDrive,
    Lock,
    Mail,
    MailCheck,
    MailOpen,
    Palette,
    PanelLeft,
    Percent,
    Plus,
    Send,
    Settings,
    ShieldCheck,
    ShoppingCart,
    SquarePen,
    Store,
    Trash2,
    Upload,
} from '@lucide/vue';
import { apiRequest, getXsrfToken } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    settings: { type: Object, required: true },
    sales: { type: Object, default: () => ({}) },
    adminUser: { type: Object, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['update:activeTab', 'save']);

const currencyDisplayNames = typeof Intl !== 'undefined' && typeof Intl.DisplayNames === 'function'
    ? new Intl.DisplayNames(['en'], { type: 'currency' })
    : null;

const currencyCodes = typeof Intl !== 'undefined' && typeof Intl.supportedValuesOf === 'function'
    ? Intl.supportedValuesOf('currency')
    : ['USD', 'EUR', 'GBP', 'INR', 'CAD', 'AUD', 'JPY', 'SGD', 'AED', 'CHF'];

const currencyOptions = currencyCodes.map((code) => ({
    code,
    label: `${code} — ${currencyDisplayNames?.of(code) || code}`,
}));

const nextReceiptNumber = computed(() => {
    const min = Math.max(1, Number(props.form.payment_settings?.min_receipt_number || 1));
    const currentNext = Number(props.settings.payment_settings?.payments_count ?? 0) + 1;
    return Math.max(min, currentNext);
});

const emailNotificationGroups = [
    {
        id: 'order',
        title: 'Order Actions',
        items: [
            {
                key: 'order_paid_admin',
                title: 'Send mail to admin after New Order Paid',
                description: 'This email will be sent to the admin after an order is placed.',
                recipient: 'Admin',
                previewText: 'John Doe just placed an order. Here are the details:',
            },
            {
                key: 'order_receipt_customer',
                title: 'Purchase receipt to customer',
                description: 'This email will be sent to the customer after an order is placed.',
                recipient: 'Customer',
                previewText: 'Thank you for your purchase! Here is your order summary:',
            },
            {
                key: 'order_refund_admin',
                title: 'Send mail to admin after a refund',
                description: 'This email will be sent to the admin after an order is refunded (partial / full).',
                recipient: 'Admin',
                previewText: 'An order has been refunded. Here are the details:',
            },
            {
                key: 'order_refund_customer',
                title: 'Send mail to customer after a refund',
                description: 'This email will be sent to the customer after an order is refunded (partial / full).',
                recipient: 'Customer',
                previewText: 'Your refund has been processed. Here are the details:',
            },
            {
                key: 'order_offline_admin',
                title: 'Send mail to admin after New Order Placed (Offline Payment)',
                description: 'This email will be sent to the admin when an order is placed using offline payment method.',
                recipient: 'Admin',
                autoNote: 'Auto-enabled for offline payments',
                previewText: 'John Doe placed a manual/offline order. Here are the details:',
            },
        ],
    },
    {
        id: 'subscription',
        title: 'Subscription Actions',
        items: [
            {
                key: 'subscription_activated_customer',
                title: 'Send mail to customer when subscription is activated',
                description: 'This email will be sent when a Pro subscription becomes active.',
                recipient: 'Customer',
                previewText: 'Your Pro subscription is now active. Here are your plan details:',
            },
            {
                key: 'subscription_renewed_customer',
                title: 'Send mail to customer when subscription renews',
                description: 'This email will be sent when a recurring subscription payment succeeds.',
                recipient: 'Customer',
                previewText: 'Your subscription has been renewed. Here is your receipt:',
            },
            {
                key: 'subscription_canceled_customer',
                title: 'Send mail to customer when subscription is canceled',
                description: 'This email will be sent when a customer cancels their subscription.',
                recipient: 'Customer',
                previewText: 'Your subscription has been canceled as requested.',
            },
        ],
    },
    {
        id: 'scheduler',
        title: 'Scheduler / Reminder Actions',
        items: [
            {
                key: 'trial_ending_customer',
                title: 'Send trial ending reminder to customer',
                description: 'This email will be sent before a trial period ends.',
                recipient: 'Customer',
                previewText: 'Your trial period is ending soon. Review your plan details below:',
            },
            {
                key: 'renewal_reminder_customer',
                title: 'Send upcoming renewal reminder to customer',
                description: 'This email will be sent before a scheduled subscription renewal.',
                recipient: 'Customer',
                previewText: 'Your subscription is scheduled to renew soon. Here are the details:',
            },
        ],
    },
    {
        id: 'account',
        title: 'Account Actions',
        items: [
            {
                key: 'welcome_customer',
                title: 'Welcome email to new user',
                description: 'Sent when a new user registers an account.',
                recipient: 'Customer',
                previewText: 'Welcome! Your account is ready to use.',
            },
            {
                key: 'verify_email_customer',
                title: 'Email verification link to user',
                description: 'Sent to verify a newly registered user email address.',
                recipient: 'Customer',
                previewText: 'Please verify your email address to unlock all account features.',
            },
            {
                key: 'reset_password_customer',
                title: 'Password reset link to user',
                description: 'Sent when a user requests a password reset.',
                recipient: 'Customer',
                previewText: 'We received a request to reset your password.',
            },
        ],
    },
];

const editingNotificationKey = ref(null);

const editingNotificationMeta = computed(() => {
    if (!editingNotificationKey.value) return null;
    for (const group of emailNotificationGroups) {
        const found = group.items.find((item) => item.key === editingNotificationKey.value);
        if (found) return found;
    }
    return null;
});

const editingNotificationData = computed(() => {
    if (!editingNotificationKey.value) return null;
    if (!props.form.email_notifications) {
        props.form.email_notifications = {};
    }
    if (!props.form.email_notifications[editingNotificationKey.value]) {
        props.form.email_notifications[editingNotificationKey.value] = {
            enabled: true,
            subject: editingNotificationMeta.value?.title || '',
            body_type: 'default',
            custom_body: '',
        };
    }
    return props.form.email_notifications[editingNotificationKey.value];
});

const paymentGatewayMeta = {
    stripe: {
        id: 'stripe',
        label: 'Stripe',
        description: "Stripe's payments platform lets you accept credit cards, debit cards, and popular payment methods around the world all with a single integration.",
        docsUrl: 'https://dashboard.stripe.com/',
        webhookPath: '/stripe/webhook',
        webhookEvents: ['checkout.session.completed', 'invoice.paid', 'invoice.payment_failed', 'customer.subscription.updated', 'customer.subscription.deleted'],
    },
    paypal: {
        id: 'paypal',
        label: 'PayPal',
        description: 'PayPal is the faster, safer way to send and receive money or make an online payment. Get started or create a merchant account to accept payments.',
        docsUrl: 'https://developer.paypal.com/dashboard/',
        webhookPath: '/webhooks/paypal',
        webhookEvents: ['PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.REFUNDED', 'BILLING.SUBSCRIPTION.ACTIVATED', 'BILLING.SUBSCRIPTION.CANCELLED'],
    },
    razorpay: {
        id: 'razorpay',
        label: 'Razorpay',
        description: 'Pay securely with Razorpay - Cards, UPI, Netbanking, Wallets, and more.',
        docsUrl: 'https://dashboard.razorpay.com/',
        webhookPath: '/webhooks/razorpay',
        webhookEvents: ['payment.authorized', 'payment.captured', 'payment.failed', 'refund.processed', 'subscription.activated', 'subscription.cancelled', 'invoice.paid'],
    },
};

const sortableGateways = computed({
    get: () => {
        const order = Array.isArray(props.form.payment_settings?.gateway_order) && props.form.payment_settings.gateway_order.length
            ? props.form.payment_settings.gateway_order
            : ['stripe', 'paypal', 'razorpay'];
        const known = Object.keys(paymentGatewayMeta);
        const normalized = [...order.filter((id) => known.includes(id)), ...known.filter((id) => !order.includes(id))];
        return normalized.map((id) => paymentGatewayMeta[id]);
    },
    set: (items) => {
        props.form.payment_settings.gateway_order = items.map((item) => item.id);
    },
});

const managingGatewayId = ref(null);
const gatewayModeTab = ref('live');

const currentGatewayMeta = computed(() => (managingGatewayId.value ? paymentGatewayMeta[managingGatewayId.value] : null));

const isGatewayEnabled = (id) => {
    if (id === 'stripe') return Boolean(props.form.payment_settings?.stripe_enabled);
    return Boolean(props.form.payment_settings?.gateways?.[id]?.enabled);
};

const setGatewayEnabled = (id, value) => {
    if (id === 'stripe') {
        props.form.payment_settings.stripe_enabled = value;
        return;
    }
    if (!props.form.payment_settings.gateways) props.form.payment_settings.gateways = {};
    if (!props.form.payment_settings.gateways[id]) props.form.payment_settings.gateways[id] = { enabled: false, mode: 'live' };
    props.form.payment_settings.gateways[id].enabled = value;
};

const openManageGateway = (id) => {
    managingGatewayId.value = id;
    gatewayModeTab.value = props.form.payment_settings?.gateways?.[id]?.mode || 'live';
};

const siteOrigin = computed(() => {
    if (props.form.app_url) {
        return String(props.form.app_url).replace(/\/+$/, '');
    }
    if (typeof window !== 'undefined') {
        return window.location.origin;
    }
    return '';
});

const copyText = async (text, label = 'Copied') => {
    try {
        await navigator.clipboard.writeText(text);
        toast.success(label);
    } catch {
        toast.error('Copy failed');
    }
};

const toast = useToast();
const sendingTestEmail = ref(false);
const testEmailTo = ref(props.adminUser?.email || '');
const logoFileInput = ref(null);
const uploadingLogo = ref(false);
const faviconFileInput = ref(null);
const uploadingFavicon = ref(false);

const uploadAppearanceMedia = async (event, field, loadingRef, label) => {
    const file = event.target?.files?.[0];
    if (!file) return;
    loadingRef.value = true;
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
        props.form.appearance[field] = data.media.url;
        toast.success(`${label} uploaded`, 'Click Save Settings to apply.');
    } catch (err) {
        toast.error('Upload failed', err.message);
    } finally {
        loadingRef.value = false;
        if (event.target) event.target.value = '';
    }
};

const handleLogoUpload = (event) => uploadAppearanceMedia(event, 'logo_url', uploadingLogo, 'Logo');
const handleFaviconUpload = (event) => uploadAppearanceMedia(event, 'favicon_url', uploadingFavicon, 'Favicon');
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
    {
        id: 'settings-site-group',
        label: 'Site settings',
        icon: Settings,
        children: [
            { id: 'settings-store-setup', label: 'Site setup', icon: Store },
            { id: 'settings-checkout', label: 'Checkout', icon: ShoppingCart },
            { id: 'settings-general', label: 'General', icon: Settings },
            { id: 'settings-appearance', label: 'Appearance', icon: Palette },
        ],
    },
    { id: 'settings-signin', label: 'Social login', icon: Lock },
    {
        id: 'settings-email-group',
        label: 'Email Configuration',
        icon: Mail,
        children: [
            { id: 'settings-email', label: 'Mailing Settings', icon: Mail },
            { id: 'settings-email-templates', label: 'E-mail templates', icon: MailOpen },
            { id: 'settings-email-reminders', label: 'Reminders', icon: Bell },
            { id: 'settings-email-notifications', label: 'Email Notifications', icon: MailCheck },
        ],
    },
    { id: 'settings-payment', label: 'Payment Settings', icon: CreditCard },
    { id: 'settings-regional-prices', label: 'Regional Prices', icon: Globe },
    { id: 'settings-taxes', label: 'Tax settings', icon: Percent },
    { id: 'settings-processing-engines', label: 'Processing engines', icon: HardDrive },
    { id: 'settings-backups', label: 'Backups', icon: Archive },
    { id: 'settings-spam-protection', label: 'Spam protection', icon: Fingerprint },
    { id: 'settings-cookie-consent', label: 'Cookie consent', icon: ShieldCheck },
    { id: 'settings-analytics', label: 'Analytics & custom code', icon: BarChart3 },
];

const mobileMenuOpen = ref(false);
const openGroups = ref(['settings-site-group', 'settings-email-group']);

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
            <FormSection title="Checkout & Pricing Behavior" description="Configure tax display, discount codes, regional pricing, and receipt messaging.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Prices Include Tax</p>
                        <p class="text-xs text-muted-foreground">Display plan and credit pack prices inclusive of applicable taxes.</p>
                    </div>
                    <Switch v-model="form.store_settings.prices_include_tax" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Discount Coupons</p>
                        <p class="text-xs text-muted-foreground">Allow customers to apply promotional coupon codes at checkout.</p>
                    </div>
                    <Switch v-model="form.store_settings.enable_coupons" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Regional Pricing</p>
                        <p class="text-xs text-muted-foreground">Automatically serve country-specific pricing overrides when configured.</p>
                    </div>
                    <Switch v-model="form.store_settings.enable_regional_pricing" />
                </div>
                <FormField label="Receipt & Invoice Footer" for-id="store_receipt_footer">
                    <Input id="store_receipt_footer" v-model="form.store_settings.receipt_footer" />
                </FormField>
            </FormSection>

            <FormSection title="Hosting & Authentication" description="Shared hosting compatibility.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Shared Hosting Mode</p>
                        <p class="text-xs text-muted-foreground">Disable tools requiring external CLI binaries and use pure-PHP fallbacks.</p>
                    </div>
                    <Switch v-model="form.shared_hosting" />
                </div>
            </FormSection>

            <FormSection title="Authentication Policies" description="Control registration and email verification.">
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

        <!-- Settings: Appearance -->
        <div v-if="activeTab === 'settings-appearance'" class="space-y-6">
            <FormSection title="Branding & Theme" description="Applied to the public site header and footer.">
                <FormField label="Primary Accent Color" for-id="primary_color">
                    <div class="flex items-center gap-3">
                        <input id="primary_color" v-model="form.appearance.primary_color" type="color" class="h-9 w-14 rounded border border-input cursor-pointer" />
                        <Input v-model="form.appearance.primary_color" class="max-w-xs" />
                    </div>
                </FormField>
                <FormField label="Footer Text" for-id="footer_text">
                    <Input id="footer_text" v-model="form.appearance.footer_text" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Site setup -->
        <div v-if="activeTab === 'settings-store-setup'" class="space-y-6">
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <label for="app_name" class="block text-sm font-medium text-foreground">Site Name</label>
                            <p class="text-xs text-muted-foreground leading-relaxed">Enter the public name of your site.</p>
                        </div>
                        <div class="md:col-span-8">
                            <Input id="app_name" v-model="form.app_name" />
                        </div>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <p class="text-sm font-medium text-foreground">Site Logo &amp; Favicon</p>
                            <p class="text-xs text-muted-foreground leading-relaxed">Upload your brand's logo (512px+ recommended) and browser favicon.</p>
                        </div>
                        <div class="md:col-span-8 grid sm:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <p class="text-xs font-medium text-muted-foreground">Site Logo</p>
                                <div class="flex items-center gap-3">
                                    <input
                                        ref="logoFileInput"
                                        type="file"
                                        accept="image/*"
                                        class="hidden"
                                        @change="handleLogoUpload"
                                    />
                                    <template v-if="form.appearance.logo_url">
                                        <button
                                            type="button"
                                            class="h-10 w-10 rounded-md border border-border bg-white p-1 flex items-center justify-center overflow-hidden hover:border-primary/60 transition-colors shrink-0"
                                            title="Change logo"
                                            @click="logoFileInput?.click()"
                                        >
                                            <img :src="form.appearance.logo_url" alt="Site logo" class="max-h-full max-w-full object-contain" />
                                        </button>
                                        <button
                                            type="button"
                                            class="text-sm font-medium text-destructive hover:underline"
                                            @click="form.appearance.logo_url = ''"
                                        >
                                            Remove
                                        </button>
                                    </template>
                                    <Button
                                        v-else
                                        type="button"
                                        variant="dashed"
                                        :loading="uploadingLogo"
                                        @click="logoFileInput?.click()"
                                    >
                                        <Upload class="w-4 h-4 mr-1.5" />
                                        {{ uploadingLogo ? 'Uploading...' : 'Add Media' }}
                                    </Button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <p class="text-xs font-medium text-muted-foreground">Favicon</p>
                                <div class="flex items-center gap-3">
                                    <input
                                        ref="faviconFileInput"
                                        type="file"
                                        accept="image/png,image/x-icon,image/svg+xml,image/*"
                                        class="hidden"
                                        @change="handleFaviconUpload"
                                    />
                                    <template v-if="form.appearance.favicon_url">
                                        <button
                                            type="button"
                                            class="h-10 w-10 rounded-md border border-border bg-white p-1 flex items-center justify-center overflow-hidden hover:border-primary/60 transition-colors shrink-0"
                                            title="Change favicon"
                                            @click="faviconFileInput?.click()"
                                        >
                                            <img :src="form.appearance.favicon_url" alt="Site favicon" class="max-h-full max-w-full object-contain" />
                                        </button>
                                        <button
                                            type="button"
                                            class="text-sm font-medium text-destructive hover:underline"
                                            @click="form.appearance.favicon_url = ''"
                                        >
                                            Remove
                                        </button>
                                    </template>
                                    <Button
                                        v-else
                                        type="button"
                                        variant="dashed"
                                        :loading="uploadingFavicon"
                                        @click="faviconFileInput?.click()"
                                    >
                                        <Upload class="w-4 h-4 mr-1.5" />
                                        {{ uploadingFavicon ? 'Uploading...' : 'Add Media' }}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <label for="site_description" class="block text-sm font-medium text-foreground">Site Description</label>
                            <p class="text-xs text-muted-foreground leading-relaxed">Short summary of your site used in metadata and footers.</p>
                        </div>
                        <div class="md:col-span-8">
                            <Input id="site_description" v-model="form.site_description" />
                        </div>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <label for="site_checkout_currency" class="block text-sm font-medium text-foreground">Checkout Currency</label>
                            <p class="text-xs text-muted-foreground leading-relaxed">Select the primary currency for your Site. This will be site default currency.</p>
                        </div>
                        <div class="md:col-span-8">
                            <Select v-model="form.payment_settings.currency">
                                <SelectTrigger id="site_checkout_currency">
                                    <SelectValue placeholder="Select currency..." />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="currency in currencyOptions" :key="currency.code" :value="currency.code">
                                        {{ currency.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-center">
                        <div class="md:col-span-4 space-y-1">
                            <p class="text-sm font-medium text-foreground">Number Format</p>
                            <p class="text-xs text-muted-foreground leading-relaxed">Select the character used to separate thousands or decimals in prices.</p>
                        </div>
                        <div class="md:col-span-8">
                            <RadioGroup v-model="form.payment_settings.number_format" class="flex flex-wrap items-center gap-6">
                                <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-normal">
                                    <RadioGroupItem value="comma_dot" />
                                    <span>Comma &amp; Dot (eg 10,000.00)</span>
                                </label>
                                <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-normal">
                                    <RadioGroupItem value="dot_comma" />
                                    <span>Dot &amp; Comma (eg 10.000,00)</span>
                                </label>
                            </RadioGroup>
                        </div>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <label for="site_currency_format" class="block text-sm font-medium text-foreground">Currency Formatting</label>
                            <p class="text-xs text-muted-foreground leading-relaxed">Select how the currency should be formatted.</p>
                        </div>
                        <div class="md:col-span-8">
                            <Select v-model="form.payment_settings.currency_format">
                                <SelectTrigger id="site_currency_format">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="symbol_before">Symbol before (eg: $100)</SelectItem>
                                    <SelectItem value="symbol_after">Symbol after (eg: 100$)</SelectItem>
                                    <SelectItem value="iso_before">ISO before (eg: USD 100)</SelectItem>
                                    <SelectItem value="iso_after">ISO after (eg: 100 USD)</SelectItem>
                                    <SelectItem value="symbol_iso">Symbol &amp; ISO (eg: $100 USD)</SelectItem>
                                    <SelectItem value="iso_symbol">ISO &amp; Symbol (eg: USD 100$)</SelectItem>
                                    <SelectItem value="iso_symbol_before">ISO-Symbol (eg: USD $100)</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Settings: Checkout -->
        <div v-if="activeTab === 'settings-checkout'" class="space-y-6">
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <p class="text-sm font-medium text-foreground">Receipt Settings</p>
                            <p class="text-xs text-muted-foreground leading-relaxed">Setup your receipt.</p>
                        </div>
                        <div class="md:col-span-8 space-y-4">
                            <div class="space-y-1.5">
                                <label for="min_receipt_number" class="block text-sm font-medium text-foreground">Minimum Receipt Number</label>
                                <Input
                                    id="min_receipt_number"
                                    v-model.number="form.payment_settings.min_receipt_number"
                                    type="number"
                                    min="1"
                                />
                                <p class="text-xs text-muted-foreground">Next Receipt Number: {{ nextReceiptNumber }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <label for="receipt_prefix" class="block text-sm font-medium text-foreground">Receipt Prefix</label>
                                <Input
                                    id="receipt_prefix"
                                    v-model="form.payment_settings.invoice_prefix"
                                    placeholder="INV-"
                                />
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Settings: Mailing Settings -->
        <div v-if="activeTab === 'settings-email'" class="space-y-6">
            <FormSection title="Email Configuration" description="Set your from name, email, and email footer. These configurations will be used to send emails from your site.">
                <div class="grid sm:grid-cols-2 gap-4">
                    <FormField label="From Name" for-id="mail_from_name" help="Name that will be used to send emails">
                        <Input id="mail_from_name" v-model="form.mail.from_name" />
                    </FormField>
                    <FormField label="From Email" for-id="mail_from_address" help="Provide a valid email address as per your domain/SMTP settings. This email will be used to send notifications.">
                        <Input id="mail_from_address" v-model="form.mail.from_address" type="email" />
                    </FormField>
                    <FormField label="Reply to name (Optional)" for-id="mail_reply_to_name" help="Name that will be used for reply to attribute">
                        <Input id="mail_reply_to_name" v-model="form.mailing_settings.reply_to_name" />
                    </FormField>
                    <FormField label="Reply to email (Optional)" for-id="mail_reply_to_email" help="If someone replies to your notification email, this is where you would like to receive it.">
                        <Input id="mail_reply_to_email" v-model="form.mailing_settings.reply_to_email" type="email" />
                    </FormField>
                </div>

                <FormField label="Email Footer" help="This email footer will be used for all emails sent from your site. It's highly recommended to use your business name and address in the footer for compliance.">
                    <TextEditor v-model="form.mailing_settings.email_footer" placeholder="Enter email footer..." />
                </FormField>

                <div class="grid gap-3 pt-4 border-t border-border md:grid-cols-12 md:gap-8 items-center">
                    <div class="md:col-span-5 space-y-1">
                        <label for="mailing_admin_email" class="block text-sm font-medium text-foreground">Admin Email Address</label>
                        <p class="text-xs text-muted-foreground leading-relaxed">Admin notifications will be sent to this email address.</p>
                    </div>
                    <div class="md:col-span-7">
                        <Input id="mailing_admin_email" v-model="form.mailing_settings.admin_email" type="email" />
                    </div>
                </div>
            </FormSection>

            <FormSection title="Mail Transport" description="Writes MAIL_* values to .env and refreshes config.">
                <FormField label="Mailer Driver" for-id="mail_mailer">
                    <Select v-model="form.mail.mailer">
                        <SelectTrigger id="mail_mailer">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="log">log (Local / Debug)</SelectItem>
                            <SelectItem value="smtp">smtp</SelectItem>
                            <SelectItem value="sendmail">sendmail</SelectItem>
                            <SelectItem value="resend">resend</SelectItem>
                            <SelectItem value="postmark">postmark</SelectItem>
                        </SelectContent>
                    </Select>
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
                    <Select
                        :model-value="form.mail.scheme || 'none'"
                        @update:model-value="(v) => (form.mail.scheme = v === 'none' ? '' : v)"
                    >
                        <SelectTrigger id="mail_scheme">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">None</SelectItem>
                            <SelectItem value="tls">TLS</SelectItem>
                            <SelectItem value="ssl">SSL</SelectItem>
                        </SelectContent>
                    </Select>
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

        <!-- Settings: Email Reminders -->
        <div v-if="activeTab === 'settings-email-reminders'" class="space-y-6">
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="px-6 py-5 space-y-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="space-y-1">
                                <p class="text-sm font-semibold text-foreground">Reminder Emails</p>
                                <p class="text-xs text-muted-foreground">Send automated reminders for Subscription trial ending and upcoming subscription renewals.</p>
                            </div>
                            <Switch v-model="form.email_reminders.enabled" />
                        </div>
                        <div class="rounded-lg border border-blue-200 bg-blue-50/70 px-4 py-2.5 text-xs text-slate-700">
                            Reminder emails must also be enabled in
                            <button type="button" class="font-medium text-blue-600 hover:underline cursor-pointer" @click="selectSettingsTab('settings-email-notifications')">
                                Email Notifications
                            </button>
                            under &ldquo;Scheduler / Reminder Actions&rdquo; to be delivered.
                        </div>
                    </div>

                    <div class="px-6 py-4 space-y-1">
                        <p class="text-sm font-semibold text-foreground">Subscription Reminders</p>
                        <p class="text-xs text-muted-foreground">Send reminders before subscription renewals and trial expirations.</p>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <p class="text-sm font-medium text-foreground">Trial Ending</p>
                            <p class="text-xs text-muted-foreground leading-relaxed">Notify customers before their trial ends and billing begins.</p>
                        </div>
                        <div class="md:col-span-8 space-y-2">
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground cursor-pointer">
                                <Checkbox v-model="form.email_reminders.trial_ending_enabled" />
                                <span>Enable</span>
                            </label>
                            <Input v-model.number="form.email_reminders.trial_ending_days" type="number" min="1" max="14" />
                            <p class="text-xs text-muted-foreground">Days before trial ends. Min: 1, Max: 14. Default: 3</p>
                        </div>
                    </div>

                    <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                        <div class="md:col-span-4 space-y-1">
                            <p class="text-sm font-medium text-foreground">Renewal Reminders</p>
                            <p class="text-xs text-muted-foreground leading-relaxed">Notify customers before upcoming subscription renewals.</p>
                        </div>
                        <div class="md:col-span-8 space-y-5">
                            <div class="space-y-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground cursor-pointer">
                                    <Checkbox v-model="form.email_reminders.yearly_enabled" />
                                    <span>Yearly (Recommended)</span>
                                </label>
                                <Input v-model.number="form.email_reminders.yearly_days" type="number" min="7" max="90" />
                                <p class="text-xs text-muted-foreground">Days before billing date. Min: 7, Max: 90. Default: 30</p>
                            </div>

                            <div class="space-y-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground cursor-pointer">
                                    <Checkbox v-model="form.email_reminders.half_yearly_enabled" />
                                    <span>Half Yearly</span>
                                </label>
                                <Input v-model.number="form.email_reminders.half_yearly_days" type="number" min="7" max="60" />
                                <p class="text-xs text-muted-foreground">Days before half yearly renewal. Min: 7, Max: 60. Default: 21</p>
                            </div>

                            <div class="space-y-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground cursor-pointer">
                                    <Checkbox v-model="form.email_reminders.quarterly_enabled" />
                                    <span>Quarterly</span>
                                </label>
                                <Input v-model.number="form.email_reminders.quarterly_days" type="number" min="7" max="60" />
                                <p class="text-xs text-muted-foreground">Days before quarterly renewal. Min: 7, Max: 60. Default: 14</p>
                            </div>

                            <div class="space-y-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-foreground cursor-pointer">
                                    <Checkbox v-model="form.email_reminders.monthly_enabled" />
                                    <span>Monthly</span>
                                </label>
                                <Input v-model.number="form.email_reminders.monthly_days" type="number" min="3" max="28" />
                                <p class="text-xs text-muted-foreground">Days before monthly renewal. Min: 3, Max: 28. Default: 7</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Settings: Email Notifications -->
        <div v-if="activeTab === 'settings-email-notifications'" class="space-y-6">
            <template v-if="!editingNotificationKey">
                <Card v-for="group in emailNotificationGroups" :key="group.id">
                    <CardContent class="p-0 divide-y divide-border">
                        <div class="flex items-center justify-between px-6 py-4">
                            <p class="text-sm font-semibold text-foreground">{{ group.title }}</p>
                            <span class="text-xs text-muted-foreground">{{ group.items.length }} Notifications</span>
                        </div>

                        <div class="grid grid-cols-12 gap-4 bg-muted/30 px-6 py-2.5 text-xs font-medium text-muted-foreground">
                            <div class="col-span-6">Notification Name</div>
                            <div class="col-span-2">Recipient</div>
                            <div class="col-span-3">Enabled</div>
                            <div class="col-span-1 text-right"></div>
                        </div>

                        <div
                            v-for="item in group.items"
                            :key="item.key"
                            class="grid grid-cols-12 items-center gap-4 px-6 py-4"
                        >
                            <div class="col-span-6 min-w-0 space-y-0.5">
                                <p class="text-sm font-medium text-foreground">{{ item.title }}</p>
                                <p class="text-xs text-muted-foreground">{{ item.description }}</p>
                            </div>
                            <div class="col-span-2 text-xs font-medium text-foreground">
                                {{ item.recipient }}
                            </div>
                            <div class="col-span-3">
                                <span v-if="item.autoNote" class="text-xs text-muted-foreground">{{ item.autoNote }}</span>
                                <Switch
                                    v-else
                                    :model-value="Boolean(form.email_notifications?.[item.key]?.enabled ?? true)"
                                    @update:model-value="(val) => {
                                        if (!form.email_notifications) form.email_notifications = {};
                                        if (!form.email_notifications[item.key]) form.email_notifications[item.key] = { enabled: true, subject: item.title, body_type: 'default', custom_body: '' };
                                        form.email_notifications[item.key].enabled = val;
                                    }"
                                />
                            </div>
                            <div class="col-span-1 flex justify-end">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    class="h-8 w-8"
                                    :title="`Edit ${item.title}`"
                                    @click="editingNotificationKey = item.key"
                                >
                                    <SquarePen class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </template>

            <template v-else-if="editingNotificationMeta && editingNotificationData">
                <div class="flex items-center justify-between gap-4">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground cursor-pointer"
                        @click="editingNotificationKey = null"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        <span>Back to Email Notifications</span>
                    </button>
                    <p class="text-xs text-muted-foreground">{{ editingNotificationMeta.title }}</p>
                </div>

                <div class="flex items-center gap-3">
                    <Switch v-model="editingNotificationData.enabled" />
                    <span class="text-sm font-medium text-foreground">Enable this email notification!</span>
                </div>

                <Card>
                    <CardContent class="p-6 space-y-5">
                        <FormField label="Email Subject" for-id="notif_subject">
                            <Input id="notif_subject" v-model="editingNotificationData.subject" />
                        </FormField>

                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-foreground">Email Body Type</label>
                            <div class="inline-flex rounded-lg border border-border bg-muted/40 p-0.5">
                                <button
                                    type="button"
                                    class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                    :class="editingNotificationData.body_type !== 'custom' ? 'bg-card text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                                    @click="editingNotificationData.body_type = 'default'"
                                >
                                    Default Body
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                    :class="editingNotificationData.body_type === 'custom' ? 'bg-card text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                                    @click="editingNotificationData.body_type = 'custom'"
                                >
                                    Customized Body
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="block text-sm font-medium text-foreground">Email Body</label>

                            <template v-if="editingNotificationData.body_type !== 'custom'">
                                <div class="flex items-center gap-2.5 rounded-lg border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs text-amber-800">
                                    <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                                    <span>The preview shown here uses sample data. Actual emails will be populated with real information.</span>
                                </div>

                                <div class="rounded-lg border border-border bg-muted/30 p-6">
                                    <div class="mx-auto max-w-xl rounded-lg border border-border bg-card p-6 space-y-5 shadow-xs">
                                        <div class="flex items-start justify-between border-b border-border pb-4">
                                            <div class="flex items-center gap-2">
                                                <img
                                                    v-if="form.appearance?.logo_url"
                                                    :src="form.appearance.logo_url"
                                                    :alt="form.app_name"
                                                    class="h-6 w-auto object-contain"
                                                />
                                                <span v-else class="text-sm font-semibold text-foreground">{{ form.app_name || 'PDFPilot' }}</span>
                                            </div>
                                            <div class="text-right text-xs text-muted-foreground">
                                                <div>Date: {{ new Date().toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) }}</div>
                                                <div>Order #1042</div>
                                            </div>
                                        </div>

                                        <p class="text-sm text-foreground">{{ editingNotificationMeta.previewText }}</p>

                                        <div class="space-y-2">
                                            <p class="text-sm font-semibold text-foreground">Order Summary</p>
                                            <div class="overflow-hidden rounded-md border border-border">
                                                <div class="grid grid-cols-12 bg-muted/50 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">
                                                    <div class="col-span-7">Item</div>
                                                    <div class="col-span-2 text-center">Qty</div>
                                                    <div class="col-span-3 text-right">Total</div>
                                                </div>
                                                <div class="grid grid-cols-12 items-center px-3 py-3 text-xs">
                                                    <div class="col-span-7 space-y-1">
                                                        <p class="font-medium text-foreground">Pro Plan</p>
                                                        <span class="inline-block rounded bg-muted px-1.5 py-0.5 text-[10px] text-muted-foreground">Monthly Plan</span>
                                                    </div>
                                                    <div class="col-span-2 text-center text-muted-foreground">1</div>
                                                    <div class="col-span-3 text-right font-medium text-foreground">{{ formatCurrency(9, form.payment_settings?.currency || 'USD') }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="rounded-md border border-border bg-muted/20 p-4 space-y-2">
                                            <div class="flex items-center justify-between text-sm font-semibold text-foreground">
                                                <span>Total</span>
                                                <span>{{ formatCurrency(9, form.payment_settings?.currency || 'USD') }}</span>
                                            </div>
                                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                                <span>Payment Method</span>
                                                <span>VISA &bull;&bull;&bull;&bull; 4242</span>
                                            </div>
                                        </div>

                                        <div v-if="form.mailing_settings?.email_footer" class="border-t border-border pt-3 text-xs text-muted-foreground" v-html="form.mailing_settings.email_footer" />
                                    </div>
                                </div>
                            </template>

                            <TextEditor
                                v-else
                                v-model="editingNotificationData.custom_body"
                                placeholder="Write your custom email body..."
                            />
                        </div>
                    </CardContent>
                </Card>

                <div class="flex justify-end">
                    <Button type="button" shortcut="⌘S" :loading="saving" @click="emit('save')">
                        {{ saving ? 'Updating...' : 'Update' }}
                    </Button>
                </div>
            </template>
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
                    <Select v-model="form.queue_connection">
                        <SelectTrigger id="queue_connection">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="sync">sync (Instant)</SelectItem>
                            <SelectItem value="database">database (Worker)</SelectItem>
                            <SelectItem value="redis">redis (Worker)</SelectItem>
                        </SelectContent>
                    </Select>
                </FormField>
                <FormField label="PDF Driver" for-id="pdf_driver">
                    <Select v-model="form.pdf_driver">
                        <SelectTrigger id="pdf_driver">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="dompdf">dompdf (Pure PHP)</SelectItem>
                            <SelectItem value="gotenberg">gotenberg</SelectItem>
                            <SelectItem value="browsershot">browsershot</SelectItem>
                        </SelectContent>
                    </Select>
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
                    <Select v-model="form.spam_protection.captcha_provider">
                        <SelectTrigger id="captcha_provider">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">None (Disabled)</SelectItem>
                            <SelectItem value="turnstile">Cloudflare Turnstile</SelectItem>
                            <SelectItem value="recaptcha">Google reCAPTCHA</SelectItem>
                        </SelectContent>
                    </Select>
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
                    <Textarea id="custom_head_code" v-model="form.analytics.custom_head_code" rows="4" class="text-xs" />
                </FormField>
                <FormField label="Custom <body> Footer Code" for-id="custom_body_code" help="Injected before </body>">
                    <Textarea id="custom_body_code" v-model="form.analytics.custom_body_code" rows="4" class="text-xs" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Payment -->
        <div v-if="activeTab === 'settings-payment'" class="space-y-6">
            <template v-if="!managingGatewayId">
                <Card>
                    <CardContent class="p-0">
                        <SortableList
                            v-model="sortableGateways"
                            class="[&_ul]:space-y-0 [&_ul]:divide-y [&_ul]:divide-border [&_li]:rounded-none [&_li]:border-0 [&_li]:bg-transparent [&_li]:px-6 [&_li]:py-4"
                        >
                            <template #item="{ item }">
                                <div class="flex flex-1 items-center justify-between gap-4 min-w-0">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex items-center gap-2.5">
                                            <img
                                                v-if="item.id === 'stripe'"
                                                :src="'/assets/images/payment-methods/stripe.svg'"
                                                alt="Stripe"
                                                class="h-5 w-auto object-contain"
                                            />
                                            <img
                                                v-else-if="item.id === 'paypal'"
                                                :src="'/assets/images/payment-methods/paypal-icon.svg'"
                                                alt="PayPal"
                                                class="h-5 w-auto object-contain"
                                            />
                                            <img
                                                v-else-if="item.id === 'razorpay'"
                                                :src="'/assets/images/payment-methods/razorpay-icon.svg'"
                                                alt="Razorpay"
                                                class="h-5 w-auto object-contain"
                                            />
                                            <span v-else class="text-sm font-semibold text-foreground">{{ item.label }}</span>
                                            <StatusBadge
                                                :status="isGatewayEnabled(item.id) ? 'success' : 'neutral'"
                                                :label="isGatewayEnabled(item.id) ? 'Active' : 'Disabled'"
                                            />
                                        </div>
                                        <p class="text-xs text-muted-foreground line-clamp-2">{{ item.description }}</p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="shrink-0"
                                        @click.stop="openManageGateway(item.id)"
                                    >
                                        Manage
                                    </Button>
                                </div>
                            </template>
                        </SortableList>
                    </CardContent>
                </Card>
            </template>

            <template v-else-if="currentGatewayMeta">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-2 text-sm">
                        <button
                            type="button"
                            class="font-semibold text-foreground hover:underline cursor-pointer"
                            @click="managingGatewayId = null"
                        >
                            Payment Settings
                        </button>
                        <ChevronRight class="h-4 w-4 text-muted-foreground" />
                        <span class="text-muted-foreground">{{ currentGatewayMeta.label }}</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="text-sm font-medium text-foreground">Payment Activation</span>
                        <Switch
                            :model-value="isGatewayEnabled(currentGatewayMeta.id)"
                            @update:model-value="(val) => setGatewayEnabled(currentGatewayMeta.id, val)"
                        />
                    </div>
                </div>

                <Card>
                    <CardContent class="p-0 divide-y divide-border">
                        <div class="flex items-center justify-between px-6 py-4">
                            <p class="text-sm font-semibold text-foreground">{{ currentGatewayMeta.label }}</p>
                            <a
                                v-if="currentGatewayMeta.docsUrl"
                                :href="currentGatewayMeta.docsUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-muted-foreground hover:text-foreground"
                                :title="`Open ${currentGatewayMeta.label} Dashboard`"
                            >
                                <ExternalLink class="h-4 w-4" />
                            </a>
                        </div>

                        <div class="p-6 space-y-5">
                            <p class="text-xs font-medium" :class="gatewayModeTab === 'live' ? 'text-emerald-600' : 'text-amber-600'">
                                Your site is in {{ gatewayModeTab === 'live' ? 'Live' : 'Test' }} mode
                            </p>

                            <div class="flex items-center gap-6 border-b border-border">
                                <button
                                    type="button"
                                    class="border-b-2 pb-2.5 text-sm font-medium transition-colors cursor-pointer"
                                    :class="gatewayModeTab === 'live' ? 'border-foreground text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'"
                                    @click="gatewayModeTab = 'live'"
                                >
                                    Live credentials
                                </button>
                                <button
                                    type="button"
                                    class="border-b-2 pb-2.5 text-sm font-medium transition-colors cursor-pointer"
                                    :class="gatewayModeTab === 'test' ? 'border-foreground text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'"
                                    @click="gatewayModeTab = 'test'"
                                >
                                    Test credentials
                                </button>
                            </div>

                            <!-- Stripe -->
                            <template v-if="currentGatewayMeta.id === 'stripe'">
                                <template v-if="gatewayModeTab === 'live'">
                                    <FormField label="Live Publishable Key" for-id="payment_stripe_key">
                                        <Input id="payment_stripe_key" v-model="form.stripe_key" placeholder="pk_live_..." />
                                    </FormField>
                                    <FormField label="Live Secret Key" for-id="payment_stripe_secret" :help="settings.stripe_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                                        <Input id="payment_stripe_secret" v-model="form.stripe_secret" type="password" placeholder="••••••••" />
                                    </FormField>
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <FormField label="Pro Monthly Price ID" for-id="stripe_price_pro_monthly">
                                            <Input id="stripe_price_pro_monthly" v-model="form.stripe_price_pro_monthly" placeholder="price_..." />
                                        </FormField>
                                        <FormField label="Pro Yearly Price ID" for-id="stripe_price_pro_yearly">
                                            <Input id="stripe_price_pro_yearly" v-model="form.stripe_price_pro_yearly" placeholder="price_..." />
                                        </FormField>
                                    </div>
                                </template>
                                <template v-else>
                                    <FormField label="Test Publishable Key" for-id="stripe_test_key">
                                        <Input id="stripe_test_key" v-model="form.payment_settings.gateways.stripe.test_key" placeholder="pk_test_..." />
                                    </FormField>
                                    <FormField label="Test Secret Key" for-id="stripe_test_secret">
                                        <Input id="stripe_test_secret" v-model="form.payment_settings.gateways.stripe.test_secret" type="password" placeholder="sk_test_..." />
                                    </FormField>
                                </template>
                                <FormField label="Webhook Secret" for-id="stripe_webhook_secret">
                                    <Input id="stripe_webhook_secret" v-model="form.payment_settings.gateways.stripe.webhook_secret" type="password" placeholder="whsec_..." />
                                </FormField>
                            </template>

                            <!-- PayPal -->
                            <template v-else-if="currentGatewayMeta.id === 'paypal'">
                                <template v-if="gatewayModeTab === 'live'">
                                    <FormField label="Live Client ID" for-id="paypal_live_client_id">
                                        <Input id="paypal_live_client_id" v-model="form.payment_settings.gateways.paypal.live_client_id" />
                                    </FormField>
                                    <FormField label="Live Client Secret" for-id="paypal_live_secret">
                                        <Input id="paypal_live_secret" v-model="form.payment_settings.gateways.paypal.live_secret" type="password" placeholder="••••••••" />
                                    </FormField>
                                </template>
                                <template v-else>
                                    <FormField label="Sandbox Client ID" for-id="paypal_test_client_id">
                                        <Input id="paypal_test_client_id" v-model="form.payment_settings.gateways.paypal.test_client_id" />
                                    </FormField>
                                    <FormField label="Sandbox Client Secret" for-id="paypal_test_secret">
                                        <Input id="paypal_test_secret" v-model="form.payment_settings.gateways.paypal.test_secret" type="password" placeholder="••••••••" />
                                    </FormField>
                                </template>
                            </template>

                            <!-- Razorpay -->
                            <template v-else-if="currentGatewayMeta.id === 'razorpay'">
                                <template v-if="gatewayModeTab === 'live'">
                                    <FormField label="Live API Key" for-id="razorpay_live_key">
                                        <Input id="razorpay_live_key" v-model="form.payment_settings.gateways.razorpay.live_key" placeholder="rzp_live_..." />
                                    </FormField>
                                    <FormField label="Live Key Secret" for-id="razorpay_live_secret">
                                        <Input id="razorpay_live_secret" v-model="form.payment_settings.gateways.razorpay.live_secret" type="password" placeholder="••••••••" />
                                    </FormField>
                                    <FormField label="Live Webhook Secret" for-id="razorpay_live_webhook">
                                        <Input id="razorpay_live_webhook" v-model="form.payment_settings.gateways.razorpay.live_webhook_secret" type="password" placeholder="Your live webhook secret" />
                                    </FormField>
                                </template>
                                <template v-else>
                                    <FormField label="Test API Key" for-id="razorpay_test_key">
                                        <Input id="razorpay_test_key" v-model="form.payment_settings.gateways.razorpay.test_key" placeholder="rzp_test_..." />
                                    </FormField>
                                    <FormField label="Test Key Secret" for-id="razorpay_test_secret">
                                        <Input id="razorpay_test_secret" v-model="form.payment_settings.gateways.razorpay.test_secret" type="password" placeholder="••••••••" />
                                    </FormField>
                                    <FormField label="Test Webhook Secret" for-id="razorpay_test_webhook">
                                        <Input id="razorpay_test_webhook" v-model="form.payment_settings.gateways.razorpay.test_webhook_secret" type="password" placeholder="Your test webhook secret" />
                                    </FormField>
                                </template>
                            </template>

                            <div v-if="currentGatewayMeta.webhookPath" class="space-y-4 pt-2 border-t border-border">
                                <div class="space-y-1.5">
                                    <p class="text-sm font-medium text-foreground">Webhook URL</p>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-md border border-border bg-muted/50 px-3 py-1.5 text-xs text-foreground hover:bg-muted cursor-pointer"
                                        @click="copyText(`${siteOrigin}${currentGatewayMeta.webhookPath}`, 'Webhook URL copied')"
                                    >
                                        <Copy class="h-3.5 w-3.5 text-muted-foreground" />
                                        <span>{{ siteOrigin }}{{ currentGatewayMeta.webhookPath }}</span>
                                    </button>
                                    <p class="text-xs text-muted-foreground">Configure this webhook URL with secret in your {{ currentGatewayMeta.label }} Dashboard.</p>
                                </div>

                                <div v-if="currentGatewayMeta.webhookEvents.length" class="space-y-2">
                                    <p class="text-sm font-medium text-foreground">Required Webhook Events</p>
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            v-for="ev in currentGatewayMeta.webhookEvents"
                                            :key="ev"
                                            type="button"
                                            class="inline-flex items-center gap-1.5 rounded-md border border-border bg-muted/40 px-2.5 py-1 text-xs text-foreground hover:bg-muted cursor-pointer"
                                            @click="copyText(ev, `Copied ${ev}`)"
                                        >
                                            <Copy class="h-3 w-3 text-muted-foreground" />
                                            <span>{{ ev }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </template>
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
                    <span class="text-xs">{{ row.country_code || 'Global' }}</span>
                </template>
                <template #cell-rate_percent="{ row }">
                    <span class="text-xs">{{ row.rate_percent }}%</span>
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

        <!-- Settings: Social login -->
        <div v-if="activeTab === 'settings-signin'" class="space-y-4">
            <!-- Google -->
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="flex items-center justify-between gap-4 px-6 py-5">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-border bg-card">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                                </svg>
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-foreground">Google</p>
                                    <StatusBadge
                                        v-if="!form.google_client_id && !settings.google_secret_set"
                                        status="warning"
                                        label="Not set yet"
                                    />
                                </div>
                                <p class="text-xs text-muted-foreground">Needs an app you create in Google Cloud Console.</p>
                            </div>
                        </div>
                        <Switch v-model="form.signin_settings.google_enabled" />
                    </div>

                    <template v-if="form.signin_settings.google_enabled">
                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-center">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Where to keep the ID and secret</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">In .env the secret stays out of the database and out of any database backup.</p>
                            </div>
                            <div class="md:col-span-7 flex justify-start md:justify-end">
                                <div class="inline-flex rounded-lg border border-border bg-card p-0.5">
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.google_storage === 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.google_storage = 'database'"
                                    >
                                        Database
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.google_storage !== 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.google_storage = 'env'"
                                    >
                                        .env
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="form.signin_settings.google_storage !== 'database'" class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Add to .env</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Replace the stars with the values from your app.</p>
                            </div>
                            <div class="md:col-span-7">
                                <div class="rounded-lg border border-border bg-muted/50 px-4 py-3 text-xs text-foreground space-y-1 select-all">
                                    <div>GOOGLE_CLIENT_ID={{ form.google_client_id || '******' }}</div>
                                    <div>GOOGLE_CLIENT_SECRET={{ settings.google_secret_set ? '••••••••' : '******' }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Client Credentials</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Enter your Google OAuth 2.0 Client ID and Secret.</p>
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <FormField label="Google Client ID" for-id="signin_google_client_id">
                                    <Input id="signin_google_client_id" v-model="form.google_client_id" />
                                </FormField>
                                <FormField label="Google Client Secret" for-id="signin_google_client_secret" :help="settings.google_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                                    <Input id="signin_google_client_secret" v-model="form.google_client_secret" type="password" placeholder="••••••••" />
                                </FormField>
                            </div>
                        </div>

                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Redirect URL</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Paste this into the app you created, where it asks for a redirect URL. It has to match exactly or sign-in fails.</p>
                            </div>
                            <div class="md:col-span-7 space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 truncate rounded-md border border-border bg-muted/50 px-3 py-2 text-xs text-foreground select-all">
                                        {{ siteOrigin }}/auth/google/callback
                                    </div>
                                    <Button type="button" variant="outline" size="sm" @click="copyText(`${siteOrigin}/auth/google/callback`, 'Redirect URL copied')">
                                        Copy
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </template>
                </CardContent>
            </Card>

            <!-- GitHub -->
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="flex items-center justify-between gap-4 px-6 py-5">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-border bg-card text-foreground">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-foreground">GitHub</p>
                                    <StatusBadge
                                        v-if="!form.github_client_id && !settings.github_secret_set"
                                        status="warning"
                                        label="Not set yet"
                                    />
                                </div>
                                <p class="text-xs text-muted-foreground">Needs an app from your GitHub developer settings.</p>
                            </div>
                        </div>
                        <Switch v-model="form.signin_settings.github_enabled" />
                    </div>

                    <template v-if="form.signin_settings.github_enabled">
                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-center">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Where to keep the ID and secret</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">In .env the secret stays out of the database and out of any database backup.</p>
                            </div>
                            <div class="md:col-span-7 flex justify-start md:justify-end">
                                <div class="inline-flex rounded-lg border border-border bg-card p-0.5">
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.github_storage === 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.github_storage = 'database'"
                                    >
                                        Database
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.github_storage !== 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.github_storage = 'env'"
                                    >
                                        .env
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="form.signin_settings.github_storage !== 'database'" class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Add to .env</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Replace the stars with the values from your app.</p>
                            </div>
                            <div class="md:col-span-7">
                                <div class="rounded-lg border border-border bg-muted/50 px-4 py-3 text-xs text-foreground space-y-1 select-all">
                                    <div>GITHUB_CLIENT_ID={{ form.github_client_id || '******' }}</div>
                                    <div>GITHUB_CLIENT_SECRET={{ settings.github_secret_set ? '••••••••' : '******' }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Client Credentials</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Enter your GitHub OAuth App Client ID and Secret.</p>
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <FormField label="GitHub Client ID" for-id="signin_github_client_id">
                                    <Input id="signin_github_client_id" v-model="form.github_client_id" />
                                </FormField>
                                <FormField label="GitHub Client Secret" for-id="signin_github_client_secret" :help="settings.github_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                                    <Input id="signin_github_client_secret" v-model="form.github_client_secret" type="password" placeholder="••••••••" />
                                </FormField>
                            </div>
                        </div>

                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Redirect URL</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Paste this into the app you created, where it asks for a redirect URL. It has to match exactly or sign-in fails.</p>
                            </div>
                            <div class="md:col-span-7 space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 truncate rounded-md border border-border bg-muted/50 px-3 py-2 text-xs text-foreground select-all">
                                        {{ siteOrigin }}/auth/github/callback
                                    </div>
                                    <Button type="button" variant="outline" size="sm" @click="copyText(`${siteOrigin}/auth/github/callback`, 'Redirect URL copied')">
                                        Copy
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </template>
                </CardContent>
            </Card>

            <!-- Facebook -->
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="flex items-center justify-between gap-4 px-6 py-5">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-border bg-card text-[#1877F2]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                                </svg>
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-foreground">Facebook</p>
                                    <StatusBadge
                                        v-if="!form.facebook_client_id && !settings.facebook_secret_set"
                                        status="warning"
                                        label="Not set yet"
                                    />
                                </div>
                                <p class="text-xs text-muted-foreground">Needs an app from the Meta developer dashboard.</p>
                            </div>
                        </div>
                        <Switch v-model="form.signin_settings.facebook_enabled" />
                    </div>

                    <template v-if="form.signin_settings.facebook_enabled">
                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-center">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Where to keep the ID and secret</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">In .env the secret stays out of the database and out of any database backup.</p>
                            </div>
                            <div class="md:col-span-7 flex justify-start md:justify-end">
                                <div class="inline-flex rounded-lg border border-border bg-card p-0.5">
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.facebook_storage === 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.facebook_storage = 'database'"
                                    >
                                        Database
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.facebook_storage !== 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.facebook_storage = 'env'"
                                    >
                                        .env
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="form.signin_settings.facebook_storage !== 'database'" class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Add to .env</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Replace the stars with the values from your app.</p>
                            </div>
                            <div class="md:col-span-7">
                                <div class="rounded-lg border border-border bg-muted/50 px-4 py-3 text-xs text-foreground space-y-1 select-all">
                                    <div>FACEBOOK_CLIENT_ID={{ form.facebook_client_id || '******' }}</div>
                                    <div>FACEBOOK_CLIENT_SECRET={{ settings.facebook_secret_set ? '••••••••' : '******' }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Client Credentials</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Saved directly to .env when you click Save Settings.</p>
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <FormField label="Facebook App ID" for-id="signin_facebook_client_id">
                                    <Input id="signin_facebook_client_id" v-model="form.facebook_client_id" />
                                </FormField>
                                <FormField label="Facebook App Secret" for-id="signin_facebook_client_secret" :help="settings.facebook_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                                    <Input id="signin_facebook_client_secret" v-model="form.facebook_client_secret" type="password" placeholder="••••••••" />
                                </FormField>
                            </div>
                        </div>

                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Redirect URL</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Paste this into the app you created, where it asks for a redirect URL. It has to match exactly or sign-in fails.</p>
                            </div>
                            <div class="md:col-span-7 space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 truncate rounded-md border border-border bg-muted/50 px-3 py-2 text-xs text-foreground select-all">
                                        {{ siteOrigin }}/auth/facebook/callback
                                    </div>
                                    <Button type="button" variant="outline" size="sm" @click="copyText(`${siteOrigin}/auth/facebook/callback`, 'Redirect URL copied')">
                                        Copy
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </template>
                </CardContent>
            </Card>

            <!-- Apple ID -->
            <Card>
                <CardContent class="p-0 divide-y divide-border">
                    <div class="flex items-center justify-between gap-4 px-6 py-5">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-border bg-card text-foreground">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M17.05 20.28c-.98.95-2.05.8-3.08.35-1.09-.46-2.09-.48-3.24 0-1.44.62-2.2.44-3.06-.35C2.79 15.25 3.51 7.59 9.05 7.31c1.35.07 2.29.74 3.08.8 1.18-.24 2.31-.93 3.57-.84 1.51.12 2.65.72 3.4 1.8-3.12 1.87-2.38 5.98.48 7.13-.57 1.5-1.31 2.99-2.54 4.09l.01-.01zM12.03 7.25c-.15-2.23 1.66-4.07 3.74-4.25.29 2.58-2.34 4.5-3.74 4.25z" />
                                </svg>
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-foreground">Apple ID</p>
                                    <StatusBadge
                                        v-if="!form.apple_client_id && !settings.apple_secret_set"
                                        status="warning"
                                        label="Not set yet"
                                    />
                                </div>
                                <p class="text-xs text-muted-foreground">Needs a Services ID and key created in Apple Developer.</p>
                            </div>
                        </div>
                        <Switch v-model="form.signin_settings.apple_enabled" />
                    </div>

                    <template v-if="form.signin_settings.apple_enabled">
                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-center">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Where to keep the ID and secret</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">In .env the secret stays out of the database and out of any database backup.</p>
                            </div>
                            <div class="md:col-span-7 flex justify-start md:justify-end">
                                <div class="inline-flex rounded-lg border border-border bg-card p-0.5">
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.apple_storage === 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.apple_storage = 'database'"
                                    >
                                        Database
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                        :class="form.signin_settings.apple_storage !== 'database' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                                        @click="form.signin_settings.apple_storage = 'env'"
                                    >
                                        .env
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="form.signin_settings.apple_storage !== 'database'" class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Add to .env</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Replace the stars with the values from your app.</p>
                            </div>
                            <div class="md:col-span-7">
                                <div class="rounded-lg border border-border bg-muted/50 px-4 py-3 text-xs text-foreground space-y-1 select-all">
                                    <div>APPLE_CLIENT_ID={{ form.apple_client_id || '******' }}</div>
                                    <div>APPLE_CLIENT_SECRET={{ settings.apple_secret_set ? '••••••••' : '******' }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Client Credentials</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Saved directly to .env when you click Save Settings.</p>
                            </div>
                            <div class="md:col-span-7 space-y-3">
                                <FormField label="Apple Services ID (Client ID)" for-id="signin_apple_client_id">
                                    <Input id="signin_apple_client_id" v-model="form.apple_client_id" />
                                </FormField>
                                <FormField label="Apple Client Secret (JWT)" for-id="signin_apple_client_secret" :help="settings.apple_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                                    <Input id="signin_apple_client_secret" v-model="form.apple_client_secret" type="password" placeholder="••••••••" />
                                </FormField>
                            </div>
                        </div>

                        <div class="grid gap-3 px-6 py-5 md:grid-cols-12 md:gap-8 items-start">
                            <div class="md:col-span-5 space-y-1">
                                <p class="text-sm font-medium text-foreground">Redirect URL</p>
                                <p class="text-xs text-muted-foreground leading-relaxed">Paste this into the app you created, where it asks for a redirect URL. It has to match exactly or sign-in fails.</p>
                            </div>
                            <div class="md:col-span-7 space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 truncate rounded-md border border-border bg-muted/50 px-3 py-2 text-xs text-foreground select-all">
                                        {{ siteOrigin }}/auth/apple/callback
                                    </div>
                                    <Button type="button" variant="outline" size="sm" @click="copyText(`${siteOrigin}/auth/apple/callback`, 'Redirect URL copied')">
                                        Copy
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </template>
                </CardContent>
            </Card>
        </div>

        <!-- Settings: Regional Prices -->
        <div v-if="activeTab === 'settings-regional-prices'" class="space-y-6">
            <FormSection title="Add Regional Price" description="Override plan pricing by 2-letter country code (PPP / local currency).">
                <div class="grid sm:grid-cols-5 gap-3">
                    <FormField label="Plan" for-id="rp_plan">
                        <Select
                            :model-value="newRegionalPrice.plan_id ? String(newRegionalPrice.plan_id) : undefined"
                            @update:model-value="(v) => (newRegionalPrice.plan_id = v)"
                        >
                            <SelectTrigger id="rp_plan">
                                <SelectValue placeholder="Select plan..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="p in plansList" :key="p.id" :value="String(p.id)">{{ p.name }}</SelectItem>
                            </SelectContent>
                        </Select>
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
                    <span class="text-xs">{{ row.country_code }}</span>
                </template>
                <template #cell-price_monthly_cents="{ row }">
                    <span class="text-xs">{{ formatCurrency(row.price_monthly_cents / 100, row.currency || 'USD') }}</span>
                </template>
                <template #cell-price_yearly_cents="{ row }">
                    <span class="text-xs">{{ formatCurrency(row.price_yearly_cents / 100, row.currency || 'USD') }}</span>
                </template>
                <template #actions="{ row }">
                    <Button variant="ghost" size="sm" @click="deleteRegionalPrice(row.id)">
                        <Trash2 class="text-destructive" />
                    </Button>
                </template>
            </DataTable>
        </div>

        <!-- Settings: Backups -->
        <div v-if="activeTab === 'settings-backups'" class="space-y-6">
            <FormSection title="Automated Scheduling" description="Runs backup:run, backup:clean, and backup:monitor via Laravel Scheduler.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Scheduled Backups</p>
                        <p class="text-xs text-muted-foreground">Automatically run backups, retention cleanup, and health monitoring.</p>
                    </div>
                    <Switch v-model="form.backup_settings.schedule_enabled" />
                </div>
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Default Scope" for-id="backup_default_scope">
                        <Select v-model="form.backup_settings.default_scope">
                            <SelectTrigger id="backup_default_scope">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="db">Database Only (--only-db)</SelectItem>
                                <SelectItem value="files">Files Only (--only-files)</SelectItem>
                                <SelectItem value="full">Full Backup (DB + Files)</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField label="Frequency" for-id="backup_schedule_frequency">
                        <Select v-model="form.backup_settings.schedule_frequency">
                            <SelectTrigger id="backup_schedule_frequency">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="daily">Daily</SelectItem>
                                <SelectItem value="weekly">Weekly (Sundays)</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField label="Run Time (24h)" for-id="backup_schedule_time">
                        <Input id="backup_schedule_time" v-model="form.backup_settings.schedule_time" type="time" />
                    </FormField>
                </div>
            </FormSection>

            <FormSection title="Archive Encryption &amp; Verification" description="Protect ZIP archives with AES-256 encryption and verify integrity after creation.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Encrypt Backup Archives</p>
                        <p class="text-xs text-muted-foreground">Encrypts ZIP entries using BACKUP_ARCHIVE_PASSWORD.</p>
                    </div>
                    <Switch v-model="form.backup_settings.encryption_enabled" />
                </div>
                <FormField
                    label="Archive Password"
                    for-id="backup_archive_password"
                    :help="settings.backup_settings?.archive_password_set ? 'Configured in .env (leave blank to keep)' : 'Not configured'"
                >
                    <Input id="backup_archive_password" v-model="form.backup_settings.archive_password" type="password" placeholder="••••••••" />
                </FormField>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Verify Archive Integrity</p>
                        <p class="text-xs text-muted-foreground">Re-open each ZIP after creation to confirm it is valid and non-empty.</p>
                    </div>
                    <Switch v-model="form.backup_settings.verify_backup" />
                </div>
            </FormSection>

            <FormSection title="Retention &amp; Smart Cleanup" description="Tiered cleanup rules applied when running backup:clean.">
                <div class="grid sm:grid-cols-3 gap-3">
                    <FormField label="Keep All (days)" for-id="backup_keep_all">
                        <Input id="backup_keep_all" v-model="form.backup_settings.keep_all_days" type="number" min="0" />
                    </FormField>
                    <FormField label="Keep Daily (days)" for-id="backup_keep_daily">
                        <Input id="backup_keep_daily" v-model="form.backup_settings.keep_daily_days" type="number" min="0" />
                    </FormField>
                    <FormField label="Keep Weekly (weeks)" for-id="backup_keep_weekly">
                        <Input id="backup_keep_weekly" v-model="form.backup_settings.keep_weekly_weeks" type="number" min="0" />
                    </FormField>
                    <FormField label="Keep Monthly (months)" for-id="backup_keep_monthly">
                        <Input id="backup_keep_monthly" v-model="form.backup_settings.keep_monthly_months" type="number" min="0" />
                    </FormField>
                    <FormField label="Keep Yearly (years)" for-id="backup_keep_yearly">
                        <Input id="backup_keep_yearly" v-model="form.backup_settings.keep_yearly_years" type="number" min="0" />
                    </FormField>
                    <FormField label="Max Storage Cap (MB)" for-id="backup_max_mb" help="0 = unlimited">
                        <Input id="backup_max_mb" v-model="form.backup_settings.max_storage_mb" type="number" min="0" />
                    </FormField>
                </div>
            </FormSection>
        </div>
                </div>
            </div>
        </div>
    </div>
</template>
