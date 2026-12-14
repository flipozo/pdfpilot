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
    HardDrive,
    Heart,
    HelpCircle,
    Home,
    Inbox,
    Languages,
    LayoutGrid,
    ListOrdered,
    Mail,
    MailOpen,
    Megaphone,
    MessageSquare,
    Newspaper,
    Palette,
    PenLine,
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
    appName: props.settings?.appearance?.brand_name || 'PDFPilot',
    version: 'v0.0.2',
    logoUrl: props.settings?.appearance?.logo_url || '/assets/images/pdfpilot-logo.svg',
    homeHref: '/',
    storageKey: 'pdftools-admin',
    navigation: [
        { id: 'overview', label: 'Dashboard', href: '/admin', icon: Home },
        { id: 'tools', label: 'All Tools', href: '/admin/tools', icon: LayoutGrid },
        { id: 'jobs', label: 'Tool Jobs', href: '/admin/jobs', icon: FileText },
        { id: 'users', label: 'Members', href: '/admin/users', icon: Users, section: 'Users' },
        {
            id: 'sales-payments',
            label: 'Orders',
            href: '/admin/orders',
            icon: CreditCard,
            section: 'Sales',
            badge: props.sales?.pendingPaymentsCount > 0 ? props.sales.pendingPaymentsCount : undefined,
        },
        {
            id: 'sales-plans-group',
            label: 'Plans',
            icon: LayoutGrid,
            section: 'Sales',
            children: [
                { id: 'sales-plans', label: 'All Plans', href: '/admin/plans' },
                { id: 'sales-member-plans', label: 'Subscriptions', href: '/admin/member-plans' },
            ],
        },
        {
            id: 'sales-credits-group',
            label: 'Credits',
            icon: Coins,
            section: 'Sales',
            children: [
                { id: 'sales-credit-packs', label: 'Credit Packs', href: '/admin/credit-packs' },
                { id: 'sales-credit-ledger', label: 'Credit History', href: '/admin/credit-ledger' },
            ],
        },
        { id: 'sales-coupons', label: 'Coupons', href: '/admin/coupons', icon: Ticket, section: 'Sales' },
        {
            id: 'content-pages-group',
            label: 'Pages',
            icon: FileText,
            section: 'Content',
            children: [
                { id: 'content-pages', label: 'All Pages', href: '/admin/pages' },
                { id: 'content-pages-create', label: 'Add Page', href: '/admin/pages/create' },
            ],
        },
        {
            id: 'content-posts',
            label: 'Posts',
            icon: Newspaper,
            section: 'Content',
            children: [
                { id: 'content-blog-posts', label: 'All Posts', href: '/admin/posts/blog-posts' },
                { id: 'content-blog-posts-create', label: 'Add Post', href: '/admin/posts/blog-posts/create' },
                { id: 'content-blog-categories', label: 'Categories', href: '/admin/posts/blog-categories' },
                { id: 'content-blog-tags', label: 'Tags', href: '/admin/posts/tags' },
            ],
        },
        { id: 'content-faq', label: 'FAQ', href: '/admin/faq', icon: HelpCircle, section: 'Content' },
        { id: 'content-media', label: 'Media Library', href: '/admin/media', icon: Folder, section: 'Content' },
        {
            id: 'content-messages',
            label: 'Messages',
            href: '/admin/messages',
            icon: Inbox,
            section: 'Content',
            badge: props.content?.unreadMessagesCount > 0 ? props.content.unreadMessagesCount : undefined,
        },
        { id: 'content-contact-form', label: 'Contact form', href: '/admin/contact-form', icon: MessageSquare, section: 'Content' },
        { id: 'content-announcement-bar', label: 'Announcement bar', href: '/admin/announcement-bar', icon: Megaphone, section: 'Content' },
        {
            id: 'theme-builder',
            label: 'Theme Builder',
            icon: Palette,
            section: 'Content',
            children: [
                { id: 'content-header-builder', label: 'Header Builder', href: '/admin/header-builder' },
                { id: 'content-footer-builder', label: 'Footer Builder', href: '/admin/footer' },
            ],
        },
        { id: 'ads-settings', label: 'Ad settings', href: '/admin/ad-settings', icon: SlidersHorizontal, section: 'Ads' },
        { id: 'ads-slots', label: 'Ad Slots', href: '/admin/ad-slots', icon: Megaphone, section: 'Ads' },
        {
            id: 'seo',
            label: 'SEO',
            icon: Search,
            section: 'SEO',
            children: [
                { id: 'seo-settings', label: 'General Settings', href: '/admin/seo/settings' },
                { id: 'seo-sitemap', label: 'Sitemap Settings', href: '/admin/seo/sitemap' },
                { id: 'seo-redirects', label: 'URL Redirects', href: '/admin/seo/redirects' },
            ],
        },
        { id: 'site-doctor', label: 'Site Doctor', href: '/admin/site-doctor', icon: Heart, section: 'System' },
        { id: 'system-tools', label: 'System tools', href: '/admin/system-tools', icon: Wrench, section: 'System' },
        {
            id: 'logs',
            label: 'Logs',
            icon: ClipboardList,
            section: 'System',
            children: [
                { id: 'audit-log', label: 'Audit Log', href: '/admin/logs/audit-log' },
                { id: 'email-logs', label: 'Email Logs', href: '/admin/logs/email-logs' },
            ],
        },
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
