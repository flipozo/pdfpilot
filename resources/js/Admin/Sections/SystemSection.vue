<script setup>
import { ref, watch } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    Input,
    PageHeader,
    StatsCard,
    StatusBadge,
    useToast,
} from '@flipozo/admin-ui';
import {
    AlertTriangle,
    CheckCircle2,
    FileText,
    HardDrive,
    Heart,
    RefreshCw,
    RotateCcw,
    Trash2,
    Zap,
} from '@lucide/vue';
import { apiRequest } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    doctor: { type: Object, required: true },
    backups: { type: Array, default: () => [] },
    auditLogs: { type: Array, default: () => [] },
});

const toast = useToast();
const runningDoctor = ref(false);
const runningTool = ref(null);
const loadingLogs = ref(false);
const logSearch = ref('');
const logActionFilter = ref('');

const doctorReport = ref(props.doctor);
const auditLogRows = ref(props.auditLogs);
const backupsList = ref((props.backups || []).map((b) => ({ ...b })));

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

watch(() => props.activeTab, (tab) => {
    if (tab === 'audit-log') {
        refreshAuditLogs();
    }
});
</script>

<template>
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
</template>
