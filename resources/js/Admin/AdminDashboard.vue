<script setup>
import { AdminUiProvider } from '@flipozo/admin-ui';
import {
    BarChart3,
    ClipboardList,
    FileText,
    Fingerprint,
    HardDrive,
    Heart,
    LayoutDashboard,
    Mail,
    MailOpen,
    Palette,
    Settings,
    ShieldCheck,
    Users,
    Wrench,
} from '@lucide/vue';
import AdminDashboardContent from './AdminDashboardContent.vue';

defineProps({
    stats: { type: Object, required: true },
    recentJobs: { type: Array, default: () => [] },
    users: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    doctor: { type: Object, required: true },
    auditLogs: { type: Array, default: () => [] },
    adminUser: { type: Object, required: true },
});

const adminConfig = {
    appName: 'PDFTools Admin',
    homeHref: '/',
    storageKey: 'pdftools-admin',
    navigation: [
        { id: 'overview', label: 'Overview', href: '#overview', icon: LayoutDashboard, section: 'Workspace' },
        { id: 'jobs', label: 'Tool Jobs', href: '#jobs', icon: FileText, section: 'Workspace' },
        { id: 'users', label: 'Users & Roles', href: '#users', icon: Users, section: 'Management' },
        { id: 'settings-general', label: 'General', href: '#settings-general', icon: Settings, section: 'Settings' },
        { id: 'settings-appearance', label: 'Appearance', href: '#settings-appearance', icon: Palette, section: 'Settings' },
        { id: 'settings-email', label: 'E-mail', href: '#settings-email', icon: Mail, section: 'Settings' },
        { id: 'settings-email-templates', label: 'E-mail templates', href: '#settings-email-templates', icon: MailOpen, section: 'Settings' },
        { id: 'settings-processing-engines', label: 'Processing engines', href: '#settings-processing-engines', icon: HardDrive, section: 'Settings' },
        { id: 'settings-spam-protection', label: 'Spam protection', href: '#settings-spam-protection', icon: Fingerprint, section: 'Settings' },
        { id: 'settings-cookie-consent', label: 'Cookie consent', href: '#settings-cookie-consent', icon: ShieldCheck, section: 'Settings' },
        { id: 'settings-analytics', label: 'Analytics & custom code', href: '#settings-analytics', icon: BarChart3, section: 'Settings' },
        { id: 'site-doctor', label: 'Site Doctor', href: '#site-doctor', icon: Heart, section: 'System' },
        { id: 'system-tools', label: 'System tools', href: '#system-tools', icon: Wrench, section: 'System' },
        { id: 'audit-log', label: 'Audit Log', href: '#audit-log', icon: ClipboardList, section: 'System' },
    ],
    headerNavigation: [
        { id: 'back-to-app', label: 'Back to App', href: '/' },
    ],
};
</script>

<template>
    <AdminUiProvider :config="adminConfig">
        <AdminDashboardContent
            :stats="stats"
            :recent-jobs="recentJobs"
            :users="users"
            :settings="settings"
            :doctor="doctor"
            :audit-logs="auditLogs"
            :admin-user="adminUser"
        />
    </AdminUiProvider>
</template>
