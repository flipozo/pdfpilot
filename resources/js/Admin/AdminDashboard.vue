<script setup>
import { AdminUiProvider, Badge, Card, CardContent, CardHeader, CardTitle } from '@flipozo/admin-ui';

defineProps({
    stats: { type: Object, required: true },
    recentJobs: { type: Array, default: () => [] },
});
</script>

<template>
    <AdminUiProvider>
        <div class="min-h-screen bg-background text-foreground p-6 lg:p-10 space-y-8 max-w-7xl mx-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">PDFTools Admin</h1>
                    <p class="text-sm text-muted-foreground">System overview &amp; recent job activity</p>
                </div>
                <a href="/" class="text-sm font-medium underline">Back to App</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <Card>
                    <CardHeader><CardTitle>Total Users</CardTitle></CardHeader>
                    <CardContent><p class="text-3xl font-bold">{{ stats.total_users }}</p></CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Jobs Today</CardTitle></CardHeader>
                    <CardContent><p class="text-3xl font-bold">{{ stats.jobs_today }}</p></CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Active Jobs</CardTitle></CardHeader>
                    <CardContent><p class="text-3xl font-bold">{{ stats.active_jobs }}</p></CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Total Jobs</CardTitle></CardHeader>
                    <CardContent><p class="text-3xl font-bold">{{ stats.total_jobs }}</p></CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Failed Today</CardTitle></CardHeader>
                    <CardContent><p class="text-3xl font-bold">{{ stats.failed_today }}</p></CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Configured Tools</CardTitle></CardHeader>
                    <CardContent><p class="text-3xl font-bold">{{ stats.total_tools }}</p></CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader><CardTitle>Recent Tool Jobs</CardTitle></CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b">
                                <tr>
                                    <th class="py-2 pr-4">Job ID</th>
                                    <th class="py-2 pr-4">Tool</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 pr-4">Plan</th>
                                    <th class="py-2 pr-4">Tier</th>
                                    <th class="py-2">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="job in recentJobs" :key="job.id">
                                    <td class="py-2 pr-4 font-mono text-xs">{{ job.id }}</td>
                                    <td class="py-2 pr-4">{{ job.tool }}</td>
                                    <td class="py-2 pr-4"><Badge>{{ job.status }}</Badge></td>
                                    <td class="py-2 pr-4">{{ job.plan }}</td>
                                    <td class="py-2 pr-4">{{ job.tier }}</td>
                                    <td class="py-2 text-xs text-muted-foreground">{{ job.created_at }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AdminUiProvider>
</template>
