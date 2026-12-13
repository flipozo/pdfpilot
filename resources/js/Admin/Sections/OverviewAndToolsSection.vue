<script setup>
import { ref } from 'vue';
import {
    Button,
    DataTable,
    PageHeader,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    StatsCard,
    StatusBadge,
    Switch,
    useToast,
} from '@flipozo/admin-ui';
import {
    Activity,
    AlertTriangle,
    FileText,
    LayoutDashboard,
    Settings,
    Trash2,
    Users,
    Wrench,
} from '@lucide/vue';
import { apiRequest, jobStatusMap } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    stats: { type: Object, required: true },
    recentJobs: { type: Array, default: () => [] },
    toolsCatalog: { type: Array, default: () => [] },
    form: { type: Object, required: true },
});

const emit = defineEmits(['navigate-tab']);

const toast = useToast();
const cleaning = ref(false);
const savingTools = ref(false);
const toolsList = ref((props.toolsCatalog || []).map((t) => ({ ...t })));

const jobColumns = [
    { id: 'id', header: 'Job ID', accessorKey: 'id', sortable: true },
    { id: 'tool', header: 'Tool', accessorKey: 'tool', sortable: true },
    { id: 'status', header: 'Status', accessorKey: 'status', sortable: true },
    { id: 'plan', header: 'Plan', accessorKey: 'plan', sortable: true },
    { id: 'tier', header: 'Tier', accessorKey: 'tier', sortable: true },
    { id: 'created_at', header: 'Created', accessorKey: 'created_at', sortable: true },
];

const toolColumns = [
    { id: 'name', header: 'Tool', accessorKey: 'name', sortable: true },
    { id: 'category', header: 'Category', accessorKey: 'category', sortable: true },
    { id: 'tier', header: 'Tier', accessorKey: 'tier', sortable: true },
    { id: 'requires_binary', header: 'Binary', accessorKey: 'requires_binary', sortable: true },
    { id: 'enabled', header: 'Enabled', accessorKey: 'enabled', align: 'right', sortable: true },
];

const toolFilters = [
    {
        key: 'enabled',
        label: 'Status',
        options: [
            { label: 'Active', value: 'true' },
            { label: 'Inactive', value: 'false' },
        ],
    },
    {
        key: 'tier',
        label: 'Tier',
        options: [
            { label: 'Free', value: 'free' },
            { label: 'Pro', value: 'pro' },
        ],
    },
];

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

const saveToolOverrides = async () => {
    savingTools.value = true;
    try {
        const overrides = {};
        for (const t of toolsList.value) {
            overrides[t.slug] = { enabled: Boolean(t.enabled), tier: t.tier };
        }
        await apiRequest('/admin/settings', 'PATCH', {
            ...props.form,
            max_file_size_mb: Number(props.form.max_file_size_mb),
            max_files_per_job: Number(props.form.max_files_per_job),
            file_ttl_minutes: Number(props.form.file_ttl_minutes),
            spam_protection: {
                ...props.form.spam_protection,
                rate_limit_per_minute: Number(props.form.spam_protection.rate_limit_per_minute),
            },
            tool_overrides: overrides,
        });
        toast.success('Tools updated', 'Tool availability and tiers saved.');
    } catch (err) {
        toast.error('Failed to save tools', err.message);
    } finally {
        savingTools.value = false;
    }
};
</script>

<template>
    <!-- Overview -->
    <div v-if="activeTab === 'overview'" class="space-y-6">
        <PageHeader title="Admin Overview">
            <template #actions>
                <Button variant="outline" @click="emit('navigate-tab', 'settings-general')">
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

        <div class="space-y-3">
            <h2 class="text-base font-semibold text-title">Recent Tool Jobs</h2>
            <DataTable
                :rows="recentJobs"
                :columns="jobColumns"
                :get-row-id="(row) => String(row.id)"
                :show-toolbar="false"
                empty-title="No jobs recorded yet"
                empty-description="Processed PDF and image jobs will appear here."
            >
                <template #cell-id="{ row }">
                    <span class="text-xs">{{ row.id }}</span>
                </template>
                <template #cell-tool="{ row }">
                    <span class="font-medium">{{ row.tool }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :status="jobStatusMap(row.status)" :label="row.status" />
                </template>
                <template #cell-created_at="{ row }">
                    <span class="text-xs text-muted-foreground">{{ row.created_at }}</span>
                </template>
            </DataTable>
        </div>
    </div>

    <!-- Jobs -->
    <div v-if="activeTab === 'jobs'" class="space-y-6">
        <PageHeader title="Tool Jobs">
            <template #actions>
                <Button @click="runCleanup" :disabled="cleaning">
                    <Trash2 />
                    {{ cleaning ? 'Cleaning...' : 'Cleanup Expired Jobs' }}
                </Button>
            </template>
        </PageHeader>

        <DataTable
            :rows="recentJobs"
            :columns="jobColumns"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search jobs by ID, tool, or status..."
            empty-title="No jobs recorded yet"
            empty-description="Processed PDF and image jobs will appear here."
        >
            <template #cell-id="{ row }">
                <span class="text-xs">{{ row.id }}</span>
            </template>
            <template #cell-tool="{ row }">
                <span class="font-medium">{{ row.tool }}</span>
            </template>
            <template #cell-status="{ row }">
                <StatusBadge :status="jobStatusMap(row.status)" :label="row.status" />
            </template>
            <template #cell-created_at="{ row }">
                <span class="text-xs text-muted-foreground">{{ row.created_at }}</span>
            </template>
        </DataTable>
    </div>

    <!-- Tools Catalog Management -->
    <div v-if="activeTab === 'tools'" class="space-y-6">
        <PageHeader title="All Tools">
            <template #actions>
                <Button shortcut="⌘S" :loading="savingTools" @click="saveToolOverrides">
                    {{ savingTools ? 'Saving...' : 'Save Tools' }}
                </Button>
            </template>
        </PageHeader>

        <DataTable
            :rows="toolsList"
            :columns="toolColumns"
            :filters="toolFilters"
            :get-row-id="(row) => row.slug"
            :page-size="50"
            search-placeholder="Search tools by name, slug, or category..."
            empty-title="No tools found"
        >
            <template #cell-name="{ row }">
                <div>
                    <p class="font-medium">{{ row.name }}</p>
                    <p class="text-xs text-muted-foreground">{{ row.slug }}</p>
                </div>
            </template>
            <template #cell-category="{ row }">
                <span class="text-xs uppercase">{{ row.category }}</span>
            </template>
            <template #cell-tier="{ row }">
                <Select v-model="row.tier">
                    <SelectTrigger class="h-8 w-24 text-xs">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="free">free</SelectItem>
                        <SelectItem value="pro">pro</SelectItem>
                    </SelectContent>
                </Select>
            </template>
            <template #cell-requires_binary="{ row }">
                <span class="text-xs text-muted-foreground">{{ row.requires_binary || 'Pure PHP' }}</span>
            </template>
            <template #cell-enabled="{ row }">
                <Switch v-model="row.enabled" />
            </template>
        </DataTable>
    </div>
</template>
