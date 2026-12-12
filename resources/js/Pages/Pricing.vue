<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { Check, Minus } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    plans: { type: Object, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const yearly = ref(false);

const upgrade = () => {
    if (!user.value) {
        router.visit('/register');
        return;
    }

    const priceKey = yearly.value ? 'pro_yearly' : 'pro_monthly';
    router.post(`/billing/checkout/${priceKey}`);
};

const comparisonRows = computed(() => [
    { feature: 'Available Tools', guest: '25 Free tools', free: '25 Free tools', pro: 'All 41 tools' },
    { feature: 'Jobs per Day', guest: `${props.plans.guest?.jobs_per_day ?? 5}`, free: `${props.plans.free?.jobs_per_day ?? 20}`, pro: `${props.plans.pro?.jobs_per_day ?? 300}` },
    { feature: 'Max File Size', guest: `${props.plans.guest?.max_file_size_mb ?? 10} MB`, free: `${props.plans.free?.max_file_size_mb ?? 25} MB`, pro: `${props.plans.pro?.max_file_size_mb ?? 100} MB` },
    { feature: 'File Retention', guest: '1 hour', free: '1 hour', pro: '24 hours' },
    { feature: 'OCR & Office Conversions', guest: false, free: false, pro: true },
    { feature: 'Priority Processing Queue', guest: false, free: false, pro: true },
]);
</script>

<template>
    <Head title="Pricing" />

    <AppLayout>
        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-4">
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-950">Simple, transparent pricing</h1>
                <p class="text-slate-600">Start free without an account, or upgrade to Pro for all 41 tools and 100 MB uploads.</p>

                <div class="inline-flex items-center gap-3 pt-2 bg-white border border-slate-200 rounded-xl px-4 py-2">
                    <span :class="!yearly ? 'font-semibold text-slate-900' : 'text-slate-500'" class="text-sm">Monthly</span>
                    <SwitchRoot
                        v-model:model-value="yearly"
                        aria-label="Toggle yearly billing"
                        class="w-11 h-6 rounded-full bg-slate-300 data-[state=checked]:bg-[#0f62fe] relative transition-colors"
                    >
                        <SwitchThumb class="block w-5 h-5 bg-white rounded-full shadow translate-x-0.5 data-[state=checked]:translate-x-5.5 transition-transform" />
                    </SwitchRoot>
                    <span :class="yearly ? 'font-semibold text-slate-900' : 'text-slate-500'" class="text-sm">
                        Yearly <span class="text-emerald-600 font-semibold">(Save 20%)</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Guest</h2>
                        <p class="text-3xl font-bold mt-2 pp-tabular text-slate-950">$0</p>
                        <p class="text-xs text-slate-500 mt-1">No account required</p>
                    </div>
                    <ul class="space-y-2.5 text-sm text-slate-600">
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> 25 Free tools</li>
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> {{ plans.guest?.jobs_per_day ?? 5 }} jobs / day</li>
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> {{ plans.guest?.max_file_size_mb ?? 10 }} MB max file size</li>
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> 1 hour file retention</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-5 flex flex-col justify-between">
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Free Account</h2>
                            <p class="text-3xl font-bold mt-2 pp-tabular text-slate-950">$0</p>
                            <p class="text-xs text-slate-500 mt-1">Free registration</p>
                        </div>
                        <ul class="space-y-2.5 text-sm text-slate-600">
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> 25 Free tools</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> {{ plans.free?.jobs_per_day ?? 20 }} jobs / day</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> {{ plans.free?.max_file_size_mb ?? 25 }} MB max file size</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-600 shrink-0" /> 1 hour file retention</li>
                        </ul>
                    </div>
                    <Link
                        v-if="!user"
                        href="/register"
                        class="pp-btn block text-center rounded-xl border border-slate-300 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50"
                    >
                        Create Free Account
                    </Link>
                </div>

                <div class="rounded-2xl border-2 border-[#0f62fe] bg-white p-6 space-y-5 flex flex-col justify-between shadow-sm relative">
                    <span class="absolute -top-3 right-5 rounded-full bg-[#0f62fe] px-3 py-0.5 text-xs font-semibold text-white">
                        Recommended
                    </span>
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg font-semibold text-[#0f62fe]">Pro</h2>
                            <p class="text-3xl font-bold mt-2 pp-tabular text-slate-950">
                                {{ yearly ? '$7' : '$9' }}<span class="text-sm font-normal text-slate-500">/mo</span>
                            </p>
                            <p class="text-xs text-slate-500 mt-1">{{ yearly ? 'Billed $84 yearly' : 'Billed monthly' }}</p>
                        </div>
                        <ul class="space-y-2.5 text-sm text-slate-700">
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-[#0f62fe] shrink-0" /> All 41 PDF &amp; image tools</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-[#0f62fe] shrink-0" /> {{ plans.pro?.jobs_per_day ?? 300 }} jobs / day</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-[#0f62fe] shrink-0" /> {{ plans.pro?.max_file_size_mb ?? 100 }} MB max file size</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-[#0f62fe] shrink-0" /> 24 hour file retention</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-[#0f62fe] shrink-0" /> Priority processing queue</li>
                        </ul>
                    </div>
                    <button
                        type="button"
                        @click="upgrade"
                        class="pp-btn w-full rounded-xl bg-[#0f62fe] py-2.5 text-sm font-semibold text-white hover:bg-[#0353e9]"
                    >
                        {{ user?.plan === 'pro' ? 'Current Plan' : 'Upgrade to Pro' }}
                    </button>
                </div>
            </div>

            <!-- Feature Comparison -->
            <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 class="font-semibold text-slate-900">Plan Comparison</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-6">Feature</th>
                                <th class="py-3 px-6">Guest</th>
                                <th class="py-3 px-6">Free Account</th>
                                <th class="py-3 px-6 text-[#0f62fe]">Pro</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="row in comparisonRows" :key="row.feature">
                                <td class="py-3.5 px-6 font-medium text-slate-900">{{ row.feature }}</td>
                                <td class="py-3.5 px-6 text-slate-600 pp-tabular">
                                    <Check v-if="row.guest === true" class="w-4 h-4 text-emerald-600" />
                                    <Minus v-else-if="row.guest === false" class="w-4 h-4 text-slate-300" />
                                    <span v-else>{{ row.guest }}</span>
                                </td>
                                <td class="py-3.5 px-6 text-slate-600 pp-tabular">
                                    <Check v-if="row.free === true" class="w-4 h-4 text-emerald-600" />
                                    <Minus v-else-if="row.free === false" class="w-4 h-4 text-slate-300" />
                                    <span v-else>{{ row.free }}</span>
                                </td>
                                <td class="py-3.5 px-6 font-medium text-slate-900 pp-tabular">
                                    <Check v-if="row.pro === true" class="w-4 h-4 text-[#0f62fe]" />
                                    <Minus v-else-if="row.pro === false" class="w-4 h-4 text-slate-300" />
                                    <span v-else>{{ row.pro }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
