<script setup>
import { computed } from 'vue';
import { AdminUiProvider } from '@flipozo/admin-ui';
import {
    ArrowLeftRight,
    BarChart3,
    ClipboardList,
    Coins,
    Contact,
    CreditCard,
    FileSearch,
    FileText,
    Fingerprint,
    Folder,
    Globe,
    HardDrive,
    Heart,
    HelpCircle,
    Home,
    Inbox,
    Languages,
    LayoutGrid,
    ListOrdered,
    Lock,
    Mail,
    MailOpen,
    Megaphone,
    MessageSquare,
    Newspaper,
    Palette,
    PanelBottom,
    PenLine,
    Percent,
    Receipt,
    Search,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Ticket,
    Users,
    Wrench,
} from '@lucide/vue';
import AdminDashboardContent from './AdminDashboardContent.vue';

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

const adminConfig = computed(() => ({
    appName: 'PDFTools Admin',
    homeHref: '/',
    storageKey: 'pdftools-admin',
    navigation: [
        { id: 'overview', label: 'Dashboard', href: '#overview', icon: Home },
        { id: 'view-site', label: 'View site', href: '/', icon: Globe },
        { id: 'tools', label: 'Tools', href: '#tools', icon: LayoutGrid },
        { id: 'jobs', label: 'Tool Jobs', href: '#jobs', icon: FileText },
        {
            id: 'sales-payments',
            label: 'Payments',
            href: '#sales-payments',
            icon: CreditCard,
            section: 'Sales',
            badge: props.sales?.pendingPaymentsCount > 0 ? props.sales.pendingPaymentsCount : undefined,
        },
        { id: 'sales-member-plans', label: 'Member Plans', href: '#sales-member-plans', icon: Contact, section: 'Sales' },
        { id: 'sales-plans', label: 'Plans', href: '#sales-plans', icon: LayoutGrid, section: 'Sales' },
        { id: 'sales-credit-packs', label: 'Credit Packs', href: '#sales-credit-packs', icon: Coins, section: 'Sales' },
        { id: 'sales-credit-ledger', label: 'Credit Ledger', href: '#sales-credit-ledger', icon: ListOrdered, section: 'Sales' },
        { id: 'sales-coupons', label: 'Coupons', href: '#sales-coupons', icon: Ticket, section: 'Sales' },
        { id: 'sales-regional-prices', label: 'Regional Prices', href: '#sales-regional-prices', icon: Globe, section: 'Sales' },
        { id: 'sales-taxes', label: 'Taxes', href: '#sales-taxes', icon: Percent, section: 'Sales' },
        { id: 'sales-payment-settings', label: 'Payment settings', href: '#sales-payment-settings', icon: Receipt, section: 'Sales' },
        { id: 'users', label: 'Members', href: '#users', icon: Users, section: 'Users' },
        { id: 'users-signin-settings', label: 'Sign-in settings', href: '#users-signin-settings', icon: Lock, section: 'Users' },
        { id: 'content-pages', label: 'Pages', href: '#content-pages', icon: FileText, section: 'Content' },
        { id: 'content-media', label: 'Media Library', href: '#content-media', icon: Folder, section: 'Content' },
        { id: 'content-blog-posts', label: 'Blog Posts', href: '#content-blog-posts', icon: Newspaper, section: 'Content' },
        { id: 'content-blog-categories', label: 'Blog Categories', href: '#content-blog-categories', icon: Folder, section: 'Content' },
        { id: 'content-faq', label: 'FAQ', href: '#content-faq', icon: HelpCircle, section: 'Content' },
        {
            id: 'content-messages',
            label: 'Messages',
            href: '#content-messages',
            icon: Inbox,
            section: 'Content',
            badge: props.content?.unreadMessagesCount > 0 ? props.content.unreadMessagesCount : undefined,
        },
        { id: 'content-contact-form', label: 'Contact form', href: '#content-contact-form', icon: MessageSquare, section: 'Content' },
        { id: 'content-announcement-bar', label: 'Announcement bar', href: '#content-announcement-bar', icon: Megaphone, section: 'Content' },
        { id: 'content-footer', label: 'Footer', href: '#content-footer', icon: PanelBottom, section: 'Content' },
        { id: 'settings-general', label: 'General', href: '#settings-general', icon: Settings, section: 'Settings' },
        { id: 'settings-appearance', label: 'Appearance', href: '#settings-appearance', icon: Palette, section: 'Settings' },
        { id: 'settings-email', label: 'E-mail', href: '#settings-email', icon: Mail, section: 'Settings' },
        { id: 'settings-email-templates', label: 'E-mail templates', href: '#settings-email-templates', icon: MailOpen, section: 'Settings' },
        { id: 'settings-processing-engines', label: 'Processing engines', href: '#settings-processing-engines', icon: HardDrive, section: 'Settings' },
        { id: 'settings-spam-protection', label: 'Spam protection', href: '#settings-spam-protection', icon: Fingerprint, section: 'Settings' },
        { id: 'settings-cookie-consent', label: 'Cookie consent', href: '#settings-cookie-consent', icon: ShieldCheck, section: 'Settings' },
        { id: 'settings-analytics', label: 'Analytics & custom code', href: '#settings-analytics', icon: BarChart3, section: 'Settings' },
        { id: 'ads-slots', label: 'Ad Slots', href: '#ads-slots', icon: Megaphone, section: 'Ads' },
        { id: 'ads-settings', label: 'Ad settings', href: '#ads-settings', icon: SlidersHorizontal, section: 'Ads' },
        { id: 'seo-settings', label: 'SEO settings', href: '#seo-settings', icon: Search, section: 'SEO' },
        { id: 'seo-pages', label: 'Page Titles & Descriptions', href: '#seo-pages', icon: FileSearch, section: 'SEO' },
        { id: 'seo-redirects', label: 'Redirects', href: '#seo-redirects', icon: ArrowLeftRight, section: 'SEO' },
        { id: 'localization-languages', label: 'Languages', href: '#localization-languages', icon: Languages, section: 'Localization' },
        { id: 'localization-translations', label: 'Translations', href: '#localization-translations', icon: PenLine, section: 'Localization' },
        { id: 'site-doctor', label: 'Site Doctor', href: '#site-doctor', icon: Heart, section: 'System' },
        { id: 'system-tools', label: 'System tools', href: '#system-tools', icon: Wrench, section: 'System' },
        { id: 'audit-log', label: 'Audit Log', href: '#audit-log', icon: ClipboardList, section: 'System' },
    ],
    headerNavigation: [
        { id: 'back-to-app', label: 'Back to App', href: '/' },
    ],
}));
</script>

<template>
    <AdminUiProvider :config="adminConfig">
        <AdminDashboardContent
            :stats="stats"
            :recent-jobs="recentJobs"
            :users="users"
            :settings="settings"
            :tools-catalog="toolsCatalog"
            :sales="sales"
            :content="content"
            :media-items="mediaItems"
            :backups="backups"
            :doctor="doctor"
            :audit-logs="auditLogs"
            :admin-user="adminUser"
        />
    </AdminUiProvider>
</template>
