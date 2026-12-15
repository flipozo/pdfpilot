<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Crown, Download } from '@lucide/vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';

const props = defineProps({
    plan: { type: String, required: true },
    limits: { type: Object, required: true },
    usage: { type: Object, required: true },
    renewalDate: { type: String, default: null },
    recentJobs: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? { name: 'Member', email: '' });
const isPro = computed(() => props.plan === 'pro');

const dailyPercent = computed(() => {
    const max = Math.max(1, props.limits.jobs_per_day || 1);
    return Math.min(100, Math.round(((props.usage.jobs_today || 0) / max) * 100));
});
</script>

<template>
    <Head title="Dashboard" />

    <AccountLayout active="dashboard">
        <div>
            <p class="text-sm text-slate-500">Dashboard</p>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#33333b] mt-0.5">
                Welcome, {{ user.name }}
            </h1>
            <p v-if="renewalDate" class="text-xs text-slate-500 mt-1">
                Plan renews on {{ renewalDate }}
            </p>
        </div>

        <!-- Top 2-Column Row: Billing & My Account -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-2.5">
                <h2 class="text-sm font-medium text-slate-500">Billing</h2>
                <div class="rounded-lg border border-[#e6e6ee] bg-white p-6 space-y-5">
                    <h3 class="text-lg font-bold text-[#33333b] pb-3 border-b border-slate-100">
                        Plans &amp; Packages
                    </h3>
                    <div class="space-y-2">
                        <p class="text-sm font-bold text-[#33333b]">
                            {{ limits.label || (isPro ? 'Pro plan' : 'Free plan') }}
                        </p>
                        <p class="text-sm text-slate-500 leading-relaxed">
                            {{
                                isPro
                                    ? 'You have full access to all Pro PDF tools, larger file uploads, and higher daily limits.'
                                    : 'Get full access to all PDFPilot Pro features. Enjoy fast PDF tools to convert, edit, and compress your documents.'
                            }}
                        </p>
                    </div>
                    <div>
                        <Link
                            v-if="!isPro"
                            href="/pricing"
                            class="inline-flex items-center gap-2 rounded-lg bg-[#f6cf63] hover:bg-[#eec247] px-5 py-2.5 text-sm font-bold text-[#33333b] transition-colors"
                        >
                            <Crown class="w-4 h-4" />
                            <span>Upgrade to Pro</span>
                        </Link>
                        <a
                            v-else
                            href="/billing"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-800 transition-colors"
                        >
                            <span>Manage billing</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="space-y-2.5">
                <h2 class="text-sm font-medium text-slate-500">My account</h2>
                <div class="rounded-lg border border-[#e6e6ee] bg-white p-6 space-y-5">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-lg font-bold text-[#33333b]">Profile</h3>
                        <Link
                            href="/dashboard/profile"
                            class="text-sm font-semibold text-[#e5322d] underline underline-offset-2 hover:text-[#b91c1c]"
                        >
                            Edit profile
                        </Link>
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-bold text-[#33333b]">{{ user.name }}</p>
                        <p class="text-sm text-slate-500">{{ user.email }}</p>
                    </div>
                    <div class="pt-2 space-y-2">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span>Daily jobs used</span>
                            <span class="font-semibold text-slate-700 pp-tabular">{{ usage.jobs_today }} / {{ limits.jobs_per_day }}</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-[#e5322d]" :style="{ width: `${dailyPercent}%` }" />
                        </div>
                        <p class="text-xs text-slate-500 pp-tabular">
                            Up to {{ limits.max_file_size_mb }} MB / file &middot; {{ usage.concurrent_jobs }} / {{ limits.concurrent_jobs }} concurrent slots
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Jobs -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-medium text-slate-500">Recent Jobs (Last 24 Hours)</h2>
                <Link href="/" class="text-xs font-semibold text-[#e5322d] hover:underline inline-flex items-center gap-1">
                    <span>New job</span>
                    <ArrowRight class="w-3.5 h-3.5" />
                </Link>
            </div>
            <div class="rounded-lg border border-[#e6e6ee] bg-white overflow-hidden">
                <div v-if="recentJobs.length === 0" class="p-8 text-center space-y-3">
                    <p class="text-sm text-slate-500">No recent jobs.</p>
                    <Link
                        href="/tools/merge-pdf"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#e5322d] px-4 py-2 text-xs font-semibold text-white hover:bg-[#c92a25]"
                    >
                        Start with Merge PDF
                    </Link>
                </div>
                <ul v-else class="divide-y divide-slate-100">
                    <li
                        v-for="job in recentJobs"
                        :key="job.id"
                        class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50/70 transition-colors"
                    >
                        <div>
                            <Link :href="`/jobs/${job.id}`" class="font-medium text-slate-900 hover:text-[#e5322d]">
                                {{ job.tool_name }}
                            </Link>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <span class="capitalize font-medium">{{ job.status }}</span> &middot; {{ new Date(job.created_at).toLocaleString() }}
                            </p>
                        </div>
                        <a
                            v-if="job.download_url"
                            :href="job.download_url"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50"
                        >
                            <Download class="w-3.5 h-3.5" />
                            <span>Download</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </AccountLayout>
</template>
