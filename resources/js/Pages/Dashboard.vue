<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PlanBadge from '@/Components/PlanBadge.vue';

defineProps({
    plan: { type: String, required: true },
    limits: { type: Object, required: true },
    usage: { type: Object, required: true },
    renewalDate: { type: String, default: null },
    recentJobs: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <section class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-bold">Dashboard</h1>
                        <PlanBadge :tier="plan === 'pro' ? 'pro' : 'free'" />
                    </div>
                    <p v-if="renewalDate" class="text-sm text-neutral-500 mt-1">
                        Renews on {{ renewalDate }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        v-if="plan !== 'pro'"
                        href="/pricing"
                        class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700"
                    >
                        Upgrade to Pro
                    </Link>
                    <a
                        v-else
                        href="/billing"
                        class="px-4 py-2 rounded-xl border border-neutral-300 text-sm font-semibold hover:bg-neutral-100"
                    >
                        Manage billing
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-2xl border border-neutral-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-500">Current Plan</p>
                    <p class="text-2xl font-bold mt-2">{{ limits.label }}</p>
                </div>
                <div class="rounded-2xl border border-neutral-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-500">Jobs Today</p>
                    <p class="text-2xl font-bold mt-2">{{ usage.jobs_today }} / {{ limits.jobs_per_day }}</p>
                </div>
                <div class="rounded-2xl border border-neutral-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-500">Concurrent Jobs</p>
                    <p class="text-2xl font-bold mt-2">{{ usage.concurrent_jobs }} / {{ limits.concurrent_jobs }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-neutral-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200">
                    <h2 class="font-semibold">Recent Jobs (Last 24 Hours)</h2>
                </div>
                <div v-if="recentJobs.length === 0" class="p-6 text-sm text-neutral-500">
                    No jobs in the last 24 hours.
                </div>
                <ul v-else class="divide-y divide-neutral-200">
                    <li v-for="job in recentJobs" :key="job.id" class="px-5 py-3.5 flex items-center justify-between gap-4">
                        <div>
                            <Link :href="`/jobs/${job.id}`" class="font-medium hover:text-blue-600">
                                {{ job.tool_name }}
                            </Link>
                            <p class="text-xs text-neutral-500">
                                Status: {{ job.status }} &middot; {{ new Date(job.created_at).toLocaleString() }}
                            </p>
                        </div>
                        <a
                            v-if="job.download_url"
                            :href="job.download_url"
                            class="text-sm font-semibold text-blue-600 hover:underline"
                        >
                            Download
                        </a>
                    </li>
                </ul>
            </div>
        </section>
    </AppLayout>
</template>
