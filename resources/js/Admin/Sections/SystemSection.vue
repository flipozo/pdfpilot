<script setup>
import { ref, watch } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    DataTable,
    Input,
    PageHeader,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    StatsCard,
    StatusBadge,
    useToast,
} from '@flipozo/admin-ui';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileText,
    HardDrive,
    Heart,
    RefreshCw,
    RotateCcw,
    Trash2,
    Upload,
    Zap,
} from '@lucide/vue';
import { apiRequest, getXsrfToken } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    doctor: { type: Object, required: true },
    backups: { type: Array, default: () => [] },
    updates: { type: Array, default: () => [] },
    auditLogs: { type: Array, default: () => [] },
});

const toast = useToast();
const runningDoctor = ref(false);
const runningTool = ref(null);
const updateFileInput = ref(null);
const uploadingUpdate = ref(false);
const lastUpdateResult = ref(props.updates[0] || null);
const updateKey = ref(sessionStorage.getItem('pdfpilot-update'));
const updateError = ref('');

async function runUpdate(action = 'step') {
    uploadingUpdate.value = true;
    updateError.value = '';
    try {
        do {
            const response = await fetch('/recovery.php', {
                method: 'POST',
                headers: { 'X-Update-Key': updateKey.value },
                body: new URLSearchParams({ action }),
            });
            const result = await response.json();
            if (!response.ok || !result.phase) throw Error(result.message || 'Invalid update response.');
            lastUpdateResult.value = result;
            action = 'step';
        } while (!lastUpdateResult.value.done);
        sessionStorage.removeItem('pdfpilot-update');
        updateKey.value = null;
        if (lastUpdateResult.value.phase === 'complete') toast.success('Update complete', 'Reload to use the new version.');
    } catch (error) {
        updateError.value = error.message;
    } finally {
        uploadingUpdate.value = false;
    }
}

const handleUpdateUpload = async (event) => {
    const file = event.target?.files?.[0];
    if (!file) return;
    uploadingUpdate.value = true;
    lastUpdateResult.value = null;
    try {
        const body = new FormData();
        body.append('file', file);
        const response = await fetch('/admin/system-tools/update-upload', {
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
            throw new Error(data.message || `Update failed (${response.status})`);
        }
        if (!data.token) throw Error('Update did not start.');
        updateKey.value = data.token;
        sessionStorage.setItem('pdfpilot-update', data.token);
        lastUpdateResult.value = data;
        await runUpdate();
    } catch (err) {
        toast.error('Update failed', err.message);
    } finally {
        uploadingUpdate.value = false;
        if (event.target) event.target.value = '';
    }
};
const loadingLogs = ref(false);
const logSearch = ref('');
const logActionFilter = ref('');

const doctorReport = ref(props.doctor);
const auditLogRows = ref(props.auditLogs);
const backupsList = ref((props.backups || []).map((b) => ({ ...b })));

const doctorColumns = [
    { id: 'category', header: 'Category', accessorKey: 'category', sortable: true },
    { id: 'label', header: 'Check', accessorKey: 'label', sortable: true },
    { id: 'status', header: 'Status', accessorKey: 'status', sortable: true },
    { id: 'detail', header: 'Details', accessorKey: 'detail', sortable: false },
];

const backupColumns = [
    { id: 'name', header: 'Archive', accessorKey: 'name', sortable: true },
    { id: 'size', header: 'Size', accessorKey: 'size', sortable: true },
    { id: 'last_modified', header: 'Created', accessorKey: 'last_modified', sortable: true },
];

const auditLogColumns = [
    { id: 'action', header: 'Action', accessorKey: 'action', sortable: true },
    { id: 'target', header: 'Target', accessorKey: 'target', sortable: true },
    { id: 'actor', header: 'Actor', accessorKey: 'actor', sortable: true },
    { id: 'ip_address', header: 'IP', accessorKey: 'ip_address', sortable: true },
    { id: 'created_at', header: 'Timestamp', accessorKey: 'created_at', sortable: true },
];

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
        title: 'Backup Database Only',
        description: 'Runs Spatie Laravel Backup (--only-db) to archive only the database.',
        button: 'DB Backup',
        icon: HardDrive,
        variant: 'outline',
    },
    {
        id: 'run-backup-files',
        title: 'Backup Files Only',
        description: 'Runs Spatie Laravel Backup (--only-files) to archive app & storage files.',
        button: 'Files Backup',
        icon: FileText,
        variant: 'outline',
    },
    {
        id: 'run-backup-full',
        title: 'Full Backup (DB + Files)',
        description: 'Runs full Spatie backup (database + uploaded files & config).',
        button: 'Full Backup',
        icon: HardDrive,
        variant: 'outline',
    },
    {
        id: 'clean-backups',
        title: 'Cleanup Old Backups',
        description: 'Prunes old backup archives according to your retention settings.',
        button: 'Clean Backups',
        icon: Trash2,
        variant: 'outline',
    },
    {
        id: 'monitor-backups',
        title: 'Monitor Backup Health',
        description: 'Runs Spatie backup:monitor to verify backup age and storage thresholds.',
        button: 'Monitor Health',
        icon: CheckCircle2,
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

const deleteBackupFile = async (name) => {
    try {
        const res = await apiRequest(`/admin/backups/${encodeURIComponent(name)}`, 'DELETE');
        if (Array.isArray(res.backups)) {
            backupsList.value = res.backups;
        }
        toast.success('Backup deleted', res.message);
    } catch (err) {
        toast.error('Failed to delete backup', err.message);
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
        <PageHeader title="Site Doctor">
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

        <DataTable
            :rows="doctorReport.checks"
            :columns="doctorColumns"
            :get-row-id="(row) => String(row.id)"
            :show-toolbar="false"
            empty-title="No diagnostics run yet"
        >
            <template #cell-category="{ row }">
                <span class="text-xs uppercase text-muted-foreground">{{ row.category }}</span>
            </template>
            <template #cell-label="{ row }">
                <span class="font-medium">{{ row.label }}</span>
            </template>
            <template #cell-status="{ row }">
                <StatusBadge :status="doctorStatusMap(row.status)" :label="row.status" />
            </template>
            <template #cell-detail="{ row }">
                <span class="text-muted-foreground">{{ row.detail }}</span>
            </template>
        </DataTable>
    </div>

    <!-- System tools -->
    <div v-if="activeTab === 'system-tools'" class="space-y-6">
        <PageHeader title="System tools" />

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

        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                    <Upload class="w-4 h-4 text-primary" />
                    <span>Application Update (Manual ZIP Upload)</span>
                </CardTitle>
            </CardHeader>
            <CardContent class="space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <p class="text-sm text-muted-foreground">
                        Choose the official <code>-update.zip</code> from your release. Keep this tab open through backup, installation and migration. For an interrupted update, open <a class="underline" href="/recovery.php" target="_blank" rel="noopener">Recovery</a>.
                    </p>
                    <input
                        ref="updateFileInput"
                        type="file"
                        accept=".zip,application/zip"
                        class="hidden"
                        :disabled="uploadingUpdate"
                        @change="handleUpdateUpload"
                    />
                    <Button
                        type="button"
                        variant="dashed"
                        :loading="uploadingUpdate"
                        class="shrink-0"
                        @click="updateFileInput?.click()"
                    >
                        <Upload class="w-4 h-4 mr-1.5" />
                        {{ uploadingUpdate ? 'Applying Update...' : 'Upload Update ZIP' }}
                    </Button>
                </div>
                <div v-if="lastUpdateResult" class="rounded-lg border border-border bg-muted/40 p-3 text-xs space-y-1">
                    <p class="font-medium text-foreground">{{ lastUpdateResult.version }} · {{ lastUpdateResult.phase }} · {{ lastUpdateResult.percent }}%</p>
                    <progress class="w-full" :value="lastUpdateResult.percent" max="100" />
                    <p v-if="lastUpdateResult.backup">Database backup · {{ lastUpdateResult.backup }}</p>
                    <p v-if="lastUpdateResult.error">{{ lastUpdateResult.error }}</p>
                </div>
                <p v-if="updateError" role="alert">{{ updateError }}</p>
                <div v-if="updateKey && !uploadingUpdate" class="flex gap-2">
                    <Button @click="runUpdate()">Resume</Button>
                    <Button variant="outline" @click="runUpdate('rollback')">Cancel or restore files</Button>
                </div>
                <details v-if="updates.length" class="text-sm">
                    <summary>Update history</summary>
                    <p v-for="item in updates" :key="item.updated">{{ item.updated }} · {{ item.version }} · {{ item.phase }} {{ item.error }}</p>
                </details>
            </CardContent>
        </Card>

        <div class="space-y-3">
            <h2 class="text-base font-semibold text-title">Backup Archives (Spatie Laravel Backup)</h2>
            <DataTable
                :rows="backupsList"
                :columns="backupColumns"
                :get-row-id="(row) => row.name"
                :show-toolbar="false"
                empty-title="No backup archives"
            >
                <template #cell-name="{ row }">
                    <span class="text-xs">{{ row.name }}</span>
                </template>
                <template #cell-size="{ row }">
                    <span class="text-xs">{{ (row.size / 1024).toFixed(1) }} KB</span>
                </template>
                <template #cell-last_modified="{ row }">
                    <span class="text-xs text-muted-foreground">{{ row.last_modified }}</span>
                </template>
                <template #actions="{ row }">
                    <div class="inline-flex items-center gap-1.5">
                        <Button
                            as="a"
                            :href="`/admin/backups/${encodeURIComponent(row.name)}/download`"
                            download
                            variant="outline"
                            size="sm"
                        >
                            <Download />
                            Download
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            @click="deleteBackupFile(row.name)"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </div>
                </template>
            </DataTable>
        </div>
    </div>

    <!-- Audit Log -->
    <div v-if="activeTab === 'audit-log'" class="space-y-6">
        <PageHeader title="Audit Log">
            <template #actions>
                <Button variant="outline" :disabled="loadingLogs" @click="refreshAuditLogs">
                    <RefreshCw class="w-4 h-4 mr-1.5" />
                    Refresh
                </Button>
                <Button variant="destructive" :disabled="loadingLogs" @click="clearAuditLogs">
                    <Trash2 class="w-4 h-4 mr-1.5" />
                    Clear Log
                </Button>
            </template>
        </PageHeader>

        <DataTable
            :rows="auditLogRows"
            :columns="auditLogColumns"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search action, target, or IP..."
            empty-title="No audit log entries yet"
        >
            <template #cell-action="{ row }">
                <Badge variant="info">{{ row.action }}</Badge>
            </template>
            <template #cell-target="{ row }">
                <span class="text-xs">{{ row.target || '—' }}</span>
            </template>
            <template #cell-ip_address="{ row }">
                <span class="text-xs text-muted-foreground">{{ row.ip_address || '—' }}</span>
            </template>
            <template #cell-created_at="{ row }">
                <span class="text-xs text-muted-foreground">{{ row.created_at }}</span>
            </template>
        </DataTable>
    </div>

    <!-- System: Email Logs -->
    <div v-if="activeTab === 'email-logs'" class="space-y-6">
        <PageHeader title="Email Logs" />

        <DataTable
            :rows="[]"
            :columns="[
                { id: 'recipient', header: 'Recipient', accessorKey: 'recipient', sortable: true },
                { id: 'subject', header: 'Subject', accessorKey: 'subject', sortable: true },
                { id: 'status', header: 'Status', accessorKey: 'status', sortable: true },
                { id: 'created_at', header: 'Sent At', accessorKey: 'created_at', sortable: true },
            ]"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search email logs..."
            empty-title="No email logs recorded yet"
        />
    </div>
</template>
