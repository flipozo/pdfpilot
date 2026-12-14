<script setup>
import { onMounted, ref } from 'vue';
import {
    ActionMenu,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    DataTable,
    FormField,
    Input,
    PageHeader,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    StatsCard,
    StatusBadge,
    Switch,
    Textarea,
    useToast,
} from '@flipozo/admin-ui';
import {
    Activity,
    AlertTriangle,
    Check,
    FileText,
    Layers,
    LayoutDashboard,
    Pencil,
    Settings,
    Trash2,
    Upload,
    Users,
    Wrench,
} from '@lucide/vue';
import ToolEditPage from './ToolEditPage.vue';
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
const activityFilter = ref('all');
const editingTool = ref(null);

const openEditTool = (tool) => {
    editingTool.value = tool;
    if (window.location.pathname !== `/admin/tools/${tool.slug}/edit`) {
        window.history.pushState({}, '', `/admin/tools/${tool.slug}/edit`);
    }
};

const closeEditTool = () => {
    editingTool.value = null;
    if (window.location.pathname !== '/admin/tools') {
        window.history.pushState({}, '', '/admin/tools');
    }
};

onMounted(() => {
    const match = window.location.pathname.match(/^\/admin\/tools\/([^/]+)\/edit$/);
    if (match) {
        const tool = toolsList.value.find((t) => t.slug === match[1]);
        if (tool) {
            openEditTool(tool);
        }
    }
});

const saveEditedTool = async (payload) => {
    if (!editingTool.value) {
        return;
    }
    Object.assign(editingTool.value, payload);
    await saveToolOverrides();
    closeEditTool();
};

const filteredRecentJobs = () => {
    const jobs = props.recentJobs || [];
    return jobs.slice(0, 5);
};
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

const jobFilters = [
    {
        key: 'status',
        label: 'Status',
        options: [
            { label: 'Done', value: 'done' },
            { label: 'Processing', value: 'processing' },
            { label: 'Pending', value: 'pending' },
            { label: 'Failed', value: 'failed' },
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

const toolMeta = (slug) => toolsList.value.find((t) => t.slug === slug) || null;
const isImageIconPath = (icon) => Boolean(icon && (icon.startsWith('http') || icon.startsWith('/') || icon.startsWith('data:')));
const jobStatusBadgeVariant = (status) => {
    const s = String(status || '').toLowerCase();
    if (s === 'done' || s === 'completed') {
        return 'success';
    }
    if (s === 'failed' || s === 'error') {
        return 'destructive';
    }
    if (s === 'processing' || s === 'pending' || s === 'queued') {
        return 'warning';
    }
    return 'info';
};

const toolColumns = [
    { id: 'icon', header: 'Icon', accessorKey: 'icon' },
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
            overrides[t.slug] = {
                enabled: Boolean(t.enabled),
                tier: t.tier,
                name: t.name,
                description: t.description,
                icon: t.icon,
            };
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

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- Left Main Column -->
            <div class="lg:col-span-8 space-y-6">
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
                            <Badge :variant="jobStatusBadgeVariant(row.status)" class="capitalize">{{ row.status }}</Badge>
                        </template>
                        <template #cell-created_at="{ row }">
                            <span class="text-xs text-muted-foreground">{{ row.created_at }}</span>
                        </template>
                    </DataTable>
                </div>
            </div>

            <!-- Right Sidebar Column: Getting Started & Recent Activities -->
            <div class="lg:col-span-4">
                <Card>
                    <div class="p-4 space-y-3">
                        <h3 class="text-sm font-semibold text-foreground">Getting Started</h3>
                        <div class="space-y-1">
                            <button
                                type="button"
                                class="w-full flex items-center gap-2.5 rounded-md px-1.5 py-1.5 text-left text-sm hover:bg-muted/50 transition-colors"
                                @click="emit('navigate', 'tools')"
                            >
                                <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
                                    <Check class="w-2.5 h-2.5 stroke-[3]" />
                                </span>
                                <span>Configure PDF Tools</span>
                            </button>
                            <button
                                type="button"
                                class="w-full flex items-center gap-2.5 rounded-md px-1.5 py-1.5 text-left text-sm hover:bg-muted/50 transition-colors"
                                @click="emit('navigate', 'content-footer')"
                            >
                                <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
                                    <Check class="w-2.5 h-2.5 stroke-[3]" />
                                </span>
                                <span>Customize Header & Footer</span>
                            </button>
                            <button
                                type="button"
                                class="w-full flex items-center gap-2.5 rounded-md px-1.5 py-1.5 text-left text-sm hover:bg-muted/50 transition-colors"
                                @click="emit('navigate', 'sales-plans')"
                            >
                                <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
                                    <Check class="w-2.5 h-2.5 stroke-[3]" />
                                </span>
                                <span>Setup Payment Methods</span>
                            </button>
                            <button
                                type="button"
                                class="w-full flex items-center gap-2.5 rounded-md px-1.5 py-1.5 text-left text-sm hover:bg-muted/50 transition-colors"
                                @click="emit('navigate', 'settings-general')"
                            >
                                <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
                                    <Check class="w-2.5 h-2.5 stroke-[3]" />
                                </span>
                                <span>Review General Settings</span>
                            </button>
                        </div>
                    </div>

                    <div class="border-t border-dashed border-border p-4 space-y-4">
                        <div>
                            <h3 class="text-sm font-semibold text-foreground">Recent Activities</h3>
                            <p class="text-xs text-muted-foreground">{{ recentJobs.length }} new activities</p>
                        </div>

                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="tab in [
                                    { id: 'all', label: 'All' },
                                    { id: 'today', label: 'Today' },
                                    { id: 'yesterday', label: 'Yesterday' },
                                    { id: 'week', label: 'This Week' },
                                ]"
                                :key="tab.id"
                                type="button"
                                :class="[
                                    'px-2.5 py-1 rounded-md text-xs font-medium transition-colors',
                                    activityFilter === tab.id
                                        ? 'bg-muted text-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                ]"
                                @click="activityFilter = tab.id"
                            >
                                {{ tab.label }}
                            </button>
                        </div>

                        <div v-if="!recentJobs.length" class="py-6 text-center text-xs text-muted-foreground">
                            No recent activities yet.
                        </div>
                        <div v-else class="space-y-4">
                            <div
                                v-for="job in filteredRecentJobs()"
                                :key="job.id"
                                class="flex items-start gap-3 text-sm"
                            >
                                <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                                    <Layers class="w-3.5 h-3.5" />
                                </div>
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <p class="font-medium leading-tight truncate">{{ job.tool }}</p>
                                    <p class="text-xs text-muted-foreground">{{ job.created_at }}</p>
                                    <p class="text-xs text-muted-foreground">Status: {{ job.status }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </Card>
            </div>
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
            :filters="jobFilters"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search jobs by ID, tool, or status..."
            empty-title="No jobs recorded yet"
            empty-description="Processed PDF and image jobs will appear here."
        >
            <template #cell-id="{ row }">
                <span class="font-mono text-xs text-muted-foreground" :title="String(row.id)">
                    #{{ String(row.id).slice(0, 8) }}
                </span>
            </template>
            <template #cell-tool="{ row }">
                <div class="flex items-center gap-2.5">
                    <img
                        v-if="isImageIconPath(toolMeta(row.tool)?.icon)"
                        :src="toolMeta(row.tool).icon"
                        :alt="toolMeta(row.tool)?.name || row.tool"
                        class="h-6 w-6 object-contain shrink-0"
                    />
                    <div class="min-w-0">
                        <p class="font-medium leading-tight truncate">{{ toolMeta(row.tool)?.name || row.tool }}</p>
                        <p class="text-xs text-muted-foreground truncate">{{ row.tool }}</p>
                    </div>
                </div>
            </template>
            <template #cell-status="{ row }">
                <Badge :variant="jobStatusBadgeVariant(row.status)" class="capitalize">{{ row.status }}</Badge>
            </template>
            <template #cell-plan="{ row }">
                <Badge variant="outline" class="capitalize">{{ row.plan || 'guest' }}</Badge>
            </template>
            <template #cell-tier="{ row }">
                <Badge :variant="row.tier === 'pro' ? 'default' : 'info'" class="capitalize">{{ row.tier || 'free' }}</Badge>
            </template>
            <template #cell-created_at="{ row }">
                <span class="text-xs text-muted-foreground">{{ row.created_at }}</span>
            </template>
        </DataTable>
    </div>

    <!-- Tools Catalog Management -->
    <div v-if="activeTab === 'tools'" class="space-y-6">
        <template v-if="!editingTool">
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
                search-placeholder="Search tools by name, slug, or category..."
                empty-title="No tools found"
            >
                <template #cell-icon="{ row }">
                    <img
                        v-if="row.icon && (row.icon.startsWith('http') || row.icon.startsWith('/') || row.icon.startsWith('data:'))"
                        :src="row.icon"
                        :alt="row.name"
                        class="h-10 w-10 object-contain"
                    />
                    <span v-else class="text-xs text-muted-foreground">{{ row.icon || '—' }}</span>
                </template>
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
                    <div class="flex items-center gap-2">
                        <Switch
                            :model-value="row.tier === 'pro'"
                            @update:model-value="(v) => { row.tier = v ? 'pro' : 'free'; }"
                        />
                        <span class="text-xs font-medium capitalize">{{ row.tier }}</span>
                    </div>
                </template>
                <template #cell-requires_binary="{ row }">
                    <span class="text-xs text-muted-foreground">{{ row.requires_binary || 'Pure PHP' }}</span>
                </template>
                <template #cell-enabled="{ row }">
                    <Switch v-model="row.enabled" />
                </template>
                <template #actions="{ row }">
                    <ActionMenu
                        variant="dots"
                        :items="[{ label: 'Edit', icon: Pencil, onSelect: () => openEditTool(row) }]"
                    />
                </template>
            </DataTable>
        </template>

        <ToolEditPage
            v-else
            :tool="editingTool"
            :saving="savingTools"
            @cancel="closeEditTool"
            @save="saveEditedTool"
        />
    </div>
</template>
