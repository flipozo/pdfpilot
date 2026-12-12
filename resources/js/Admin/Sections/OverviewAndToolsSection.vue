<script setup>
import { computed, ref } from 'vue';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    Input,
    PageHeader,
    StatsCard,
    StatusBadge,
    Switch,
    useToast,
} from '@flipozo/admin-ui';
import {
    Activity,
    AlertTriangle,
    CheckCircle2,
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
const toolSearch = ref('');

const filteredTools = computed(() => {
    const q = toolSearch.value.trim().toLowerCase();
    if (!q) return toolsList.value;
    return toolsList.value.filter(
        (t) => t.name.toLowerCase().includes(q) || t.slug.toLowerCase().includes(q) || t.category.toLowerCase().includes(q),
    );
});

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
        <PageHeader
            title="Admin Overview"
            description="System metrics, active processing, and recent PDFTools jobs."
        >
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

        <Card>
            <CardHeader>
                <CardTitle>Recent Tool Jobs</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2.5 pr-4">Job ID</th>
                                <th class="py-2.5 pr-4">Tool</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 pr-4">Plan</th>
                                <th class="py-2.5 pr-4">Tier</th>
                                <th class="py-2.5">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="job in recentJobs" :key="job.id">
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ job.id }}</td>
                                <td class="py-2.5 pr-4 font-medium">{{ job.tool }}</td>
                                <td class="py-2.5 pr-4">
                                    <StatusBadge :status="jobStatusMap(job.status)" :label="job.status" />
                                </td>
                                <td class="py-2.5 pr-4">{{ job.plan }}</td>
                                <td class="py-2.5 pr-4">{{ job.tier }}</td>
                                <td class="py-2.5 text-xs text-muted-foreground">{{ job.created_at }}</td>
                            </tr>
                            <tr v-if="recentJobs.length === 0">
                                <td colspan="6" class="py-6 text-center text-muted-foreground">
                                    No jobs recorded yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Jobs -->
    <div v-if="activeTab === 'jobs'" class="space-y-6">
        <PageHeader title="Tool Jobs" description="Recent PDF & image processing jobs across all users and guests.">
            <template #actions>
                <Button @click="runCleanup" :disabled="cleaning">
                    <Trash2 class="w-4 h-4 mr-1.5" />
                    {{ cleaning ? 'Cleaning...' : 'Cleanup Expired Jobs' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2.5 pr-4">Job ID</th>
                                <th class="py-2.5 pr-4">Tool</th>
                                <th class="py-2.5 pr-4">Status</th>
                                <th class="py-2.5 pr-4">Plan</th>
                                <th class="py-2.5 pr-4">Tier</th>
                                <th class="py-2.5">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="job in recentJobs" :key="job.id">
                                <td class="py-2.5 pr-4 font-mono text-xs">{{ job.id }}</td>
                                <td class="py-2.5 pr-4 font-medium">{{ job.tool }}</td>
                                <td class="py-2.5 pr-4">
                                    <StatusBadge :status="jobStatusMap(job.status)" :label="job.status" />
                                </td>
                                <td class="py-2.5 pr-4">{{ job.plan }}</td>
                                <td class="py-2.5 pr-4">{{ job.tier }}</td>
                                <td class="py-2.5 text-xs text-muted-foreground">{{ job.created_at }}</td>
                            </tr>
                            <tr v-if="recentJobs.length === 0">
                                <td colspan="6" class="py-6 text-center text-muted-foreground">
                                    No jobs recorded yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Tools Catalog Management -->
    <div v-if="activeTab === 'tools'" class="space-y-6">
        <PageHeader title="Tools" description="Enable/disable PDF & image tools and configure Free vs Pro tier access.">
            <template #actions>
                <Button :disabled="savingTools" @click="saveToolOverrides">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ savingTools ? 'Saving...' : 'Save Tools' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-4">
                <Input v-model="toolSearch" placeholder="Search 41 tools by name, slug, or category..." class="sm:max-w-sm" />
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-4">Tool</th>
                                <th class="py-2 pr-4">Category</th>
                                <th class="py-2 pr-4">Tier</th>
                                <th class="py-2 pr-4">Binary</th>
                                <th class="py-2 text-right">Enabled</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="t in filteredTools" :key="t.slug">
                                <td class="py-2.5 pr-4">
                                    <p class="font-medium">{{ t.name }}</p>
                                    <p class="text-xs font-mono text-muted-foreground">{{ t.slug }}</p>
                                </td>
                                <td class="py-2.5 pr-4 text-xs uppercase">{{ t.category }}</td>
                                <td class="py-2.5 pr-4">
                                    <select v-model="t.tier" class="rounded-md border border-input bg-background px-2 py-1 text-xs">
                                        <option value="free">free</option>
                                        <option value="pro">pro</option>
                                    </select>
                                </td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-muted-foreground">{{ t.requires_binary || 'Pure PHP' }}</td>
                                <td class="py-2.5 text-right">
                                    <Switch v-model="t.enabled" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
