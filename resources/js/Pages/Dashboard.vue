<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Download } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PlanBadge from '@/Components/PlanBadge.vue';

const props = defineProps({
    plan: { type: String, required: true },
    limits: { type: Object, required: true },
    usage: { type: Object, required: true },
    renewalDate: { type: String, default: null },
    recentJobs: { type: Array, default: () => [] },
});

const dailyPercent = computed(() => {
    const max = Math.max(1, props.limits.jobs_per_day || 1);
    return Math.min(100, Math.round(((props.usage.jobs_today || 0) / max) * 100));
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-950">Dashboard</h1>
                        <PlanBadge :tier="plan === 'pro' ? 'pro' : 'free'" />
                    </div>
                    <p v-if="renewalDate" class="text-sm text-slate-500 mt-1">
                        Renews on {{ renewalDate }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        href="/profile"
                        class="pp-btn px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Account Settings
                    </Link>
                    <Link
                        v-if="plan !== 'pro'"
                        href="/pricing"
                        class="pp-btn px-4 py-2 rounded-xl bg-[#0f62fe] text-white text-sm font-semibold hover:bg-[#0353e9]"
                    >
                        Upgrade to Pro
                    </Link>
                    <a
                        v-else
                        href="/billing"
                        class="pp-btn px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold hover:bg-slate-50"
                    >
                        Manage billing
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-1">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Current Plan</p>
                    <p class="text-2xl font-bold text-slate-950">{{ limits.label }}</p>
                    <p class="text-xs text-slate-500 pp-tabular">Up to {{ limits.max_file_size_mb }} MB / file</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-2">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Jobs Today</p>
                    <p class="text-2xl font-bold text-slate-950 pp-tabular">{{ usage.jobs_today }} / {{ limits.jobs_per_day }}</p>
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-[#0f62fe]" :style="{ width: `${dailyPercent}%` }" />
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-1">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Concurrent Jobs</p>
                    <p class="text-2xl font-bold text-slate-950 pp-tabular">{{ usage.concurrent_jobs }} / {{ limits.concurrent_jobs }}</p>
                    <p class="text-xs text-slate-500">Active queue slots</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">Recent Jobs (Last 24 Hours)</h2>
                    <Link href="/" class="text-xs font-semibold text-[#0f62fe] hover:underline inline-flex items-center gap-1">
                        <span>New job</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                </div>
                <div v-if="recentJobs.length === 0" class="p-8 text-center space-y-3">
                    <p class="text-sm text-slate-500">No jobs processed in the last 24 hours.</p>
                    <Link href="/tools/merge-pdf" class="pp-btn inline-flex items-center gap-1.5 rounded-xl bg-[#0f62fe] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0353e9]">
                        Start with Merge PDF
                    </Link>
                </div>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="job in recentJobs" :key="job.id" class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50/70 transition-colors">
                        <div>
                            <Link :href="`/jobs/${job.id}`" class="font-medium text-slate-900 hover:text-[#0f62fe]">
                                {{ job.tool_name }}
                            </Link>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <span class="capitalize font-medium">{{ job.status }}</span> &middot; {{ new Date(job.created_at).toLocaleString() }}
                            </p>
                        </div>
                        <a
                            v-if="job.download_url"
                            :href="job.download_url"
                            class="pp-btn inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50"
                        >
                            <Download class="w-3.5 h-3.5" />
                            <span>Download</span>
                        </a>
                    </li>
                </ul>
            </div>
        </section>
    </AppLayout>
</template>
