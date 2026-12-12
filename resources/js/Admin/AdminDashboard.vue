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
        { id: 'overview', label: 'Dashboard', href: '/admin', icon: Home },
        { id: 'tools', label: 'Tools', href: '/admin/tools', icon: LayoutGrid },
        { id: 'jobs', label: 'Tool Jobs', href: '/admin/jobs', icon: FileText },
        {
            id: 'sales-payments',
            label: 'Payments',
            href: '/admin/sales/payments',
            icon: CreditCard,
            section: 'Sales',
            badge: props.sales?.pendingPaymentsCount > 0 ? props.sales.pendingPaymentsCount : undefined,
        },
        { id: 'sales-member-plans', label: 'Member Plans', href: '/admin/sales/member-plans', icon: Contact, section: 'Sales' },
        { id: 'sales-plans', label: 'Plans', href: '/admin/sales/plans', icon: LayoutGrid, section: 'Sales' },
        { id: 'sales-credit-packs', label: 'Credit Packs', href: '/admin/sales/credit-packs', icon: Coins, section: 'Sales' },
        { id: 'sales-credit-ledger', label: 'Credit Ledger', href: '/admin/sales/credit-ledger', icon: ListOrdered, section: 'Sales' },
        { id: 'sales-coupons', label: 'Coupons', href: '/admin/sales/coupons', icon: Ticket, section: 'Sales' },
        { id: 'sales-regional-prices', label: 'Regional Prices', href: '/admin/sales/regional-prices', icon: Globe, section: 'Sales' },
        { id: 'sales-taxes', label: 'Taxes', href: '/admin/sales/taxes', icon: Percent, section: 'Sales' },
        { id: 'sales-payment-settings', label: 'Payment settings', href: '/admin/sales/payment-settings', icon: Receipt, section: 'Sales' },
        { id: 'users', label: 'Members', href: '/admin/users', icon: Users, section: 'Users' },
        { id: 'users-signin-settings', label: 'Sign-in settings', href: '/admin/users/sign-in-settings', icon: Lock, section: 'Users' },
        { id: 'content-pages', label: 'Pages', href: '/admin/content/pages', icon: FileText, section: 'Content' },
        { id: 'content-media', label: 'Media Library', href: '/admin/content/media', icon: Folder, section: 'Content' },
        { id: 'content-blog-posts', label: 'Blog Posts', href: '/admin/content/blog-posts', icon: Newspaper, section: 'Content' },
        { id: 'content-blog-categories', label: 'Blog Categories', href: '/admin/content/blog-categories', icon: Folder, section: 'Content' },
        { id: 'content-faq', label: 'FAQ', href: '/admin/content/faq', icon: HelpCircle, section: 'Content' },
        {
            id: 'content-messages',
            label: 'Messages',
            href: '/admin/content/messages',
            icon: Inbox,
            section: 'Content',
            badge: props.content?.unreadMessagesCount > 0 ? props.content.unreadMessagesCount : undefined,
        },
        { id: 'content-contact-form', label: 'Contact form', href: '/admin/content/contact-form', icon: MessageSquare, section: 'Content' },
        { id: 'content-announcement-bar', label: 'Announcement bar', href: '/admin/content/announcement-bar', icon: Megaphone, section: 'Content' },
        { id: 'content-footer', label: 'Footer', href: '/admin/content/footer', icon: PanelBottom, section: 'Content' },
        { id: 'ads-slots', label: 'Ad Slots', href: '/admin/ads/slots', icon: Megaphone, section: 'Ads' },
        { id: 'ads-settings', label: 'Ad settings', href: '/admin/ads/settings', icon: SlidersHorizontal, section: 'Ads' },
        { id: 'seo-settings', label: 'SEO settings', href: '/admin/seo/settings', icon: Search, section: 'SEO' },
        { id: 'seo-pages', label: 'Page Titles & Descriptions', href: '/admin/seo/pages', icon: FileSearch, section: 'SEO' },
        { id: 'seo-redirects', label: 'Redirects', href: '/admin/seo/redirects', icon: ArrowLeftRight, section: 'SEO' },
        { id: 'localization-languages', label: 'Languages', href: '/admin/localization/languages', icon: Languages, section: 'Localization' },
        { id: 'localization-translations', label: 'Translations', href: '/admin/localization/translations', icon: PenLine, section: 'Localization' },
        { id: 'site-doctor', label: 'Site Doctor', href: '/admin/system/site-doctor', icon: Heart, section: 'System' },
        { id: 'system-tools', label: 'System tools', href: '/admin/system/tools', icon: Wrench, section: 'System' },
        { id: 'audit-log', label: 'Audit Log', href: '/admin/system/audit-log', icon: ClipboardList, section: 'System' },
        { id: 'settings', label: 'Settings', href: '/admin/settings', icon: Settings, section: 'System' },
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
