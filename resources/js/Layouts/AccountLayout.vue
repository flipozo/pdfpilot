<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Crown, LayoutGrid, Lock, User, Wrench } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    active: { type: String, default: 'dashboard' },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? { name: 'Member', email: '' });
const isPro = computed(() => page.props.plan === 'pro');
</script>

<template>
    <AppLayout>
        <div class="bg-[#f5f5fa] min-h-[calc(100vh-4rem)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex flex-col lg:flex-row gap-8 items-start">
                    <!-- Left Account Sidebar -->
                    <aside class="w-full lg:w-64 shrink-0 rounded-lg border border-[#e6e6ee] bg-white p-5 space-y-6">
                        <div class="flex items-center gap-3 pb-4 border-b border-[#e6e6ee]">
                            <div class="h-12 w-12 rounded-full border border-[#f5c2bf] bg-[#fff5f5] flex items-center justify-center shrink-0">
                                <User class="w-6 h-6 text-[#94a3b8]" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-[#e5322d]">
                                    {{ isPro ? 'Pro' : 'Registered' }}
                                </p>
                                <p class="text-sm font-semibold text-[#33333b] truncate">
                                    {{ user.name }}
                                </p>
                            </div>
                        </div>

                        <nav class="space-y-6 text-sm" aria-label="Account navigation">
                            <div class="space-y-1">
                                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">
                                    My Account
                                </p>
                                <Link
                                    href="/dashboard"
                                    :class="[
                                        'flex items-center gap-2.5 rounded-lg px-3 py-2 transition-colors',
                                        active === 'dashboard'
                                            ? 'font-semibold bg-[#fff1f0] text-[#b91c1c]'
                                            : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                                    ]"
                                >
                                    <LayoutGrid class="w-4 h-4" />
                                    <span>Dashboard</span>
                                </Link>
                                <Link
                                    href="/dashboard/profile"
                                    :class="[
                                        'flex items-center gap-2.5 rounded-lg px-3 py-2 transition-colors',
                                        active === 'profile'
                                            ? 'font-semibold bg-[#fff1f0] text-[#b91c1c]'
                                            : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                                    ]"
                                >
                                    <User class="w-4 h-4" />
                                    <span>Profile</span>
                                </Link>
                                <a
                                    href="/dashboard/profile#security"
                                    :class="[
                                        'flex items-center gap-2.5 rounded-lg px-3 py-2 transition-colors',
                                        active === 'security'
                                            ? 'font-semibold bg-[#fff1f0] text-[#b91c1c]'
                                            : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                                    ]"
                                >
                                    <Lock class="w-4 h-4" />
                                    <span>Security</span>
                                </a>
                            </div>

                            <div class="space-y-1">
                                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">
                                    Workspace
                                </p>
                                <Link
                                    href="/"
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors"
                                >
                                    <Wrench class="w-4 h-4" />
                                    <span>All Tools</span>
                                </Link>
                                <Link
                                    href="/pricing"
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors"
                                >
                                    <Crown class="w-4 h-4" />
                                    <span>Plans &amp; Pricing</span>
                                </Link>
                            </div>
                        </nav>
                    </aside>

                    <!-- Right Main Content -->
                    <main class="flex-1 min-w-0 space-y-8 w-full">
                        <slot />
                    </main>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
