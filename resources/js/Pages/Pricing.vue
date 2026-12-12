<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { Check } from '@lucide/vue';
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
</script>

<template>
    <Head title="Pricing" />

    <AppLayout>
        <section class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-10">
            <div class="text-center space-y-4">
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight">Simple, Transparent Pricing</h1>
                <p class="text-neutral-600">Start free, or upgrade to Pro for all 41 tools and higher limits.</p>

                <div class="inline-flex items-center gap-3 pt-2">
                    <span :class="!yearly ? 'font-semibold' : 'text-neutral-500'" class="text-sm">Monthly</span>
                    <SwitchRoot
                        v-model:model-value="yearly"
                        aria-label="Toggle yearly billing"
                        class="w-11 h-6 rounded-full bg-neutral-300 data-[state=checked]:bg-blue-600 relative transition-colors"
                    >
                        <SwitchThumb class="block w-5 h-5 bg-white rounded-full shadow translate-x-0.5 data-[state=checked]:translate-x-5.5 transition-transform" />
                    </SwitchRoot>
                    <span :class="yearly ? 'font-semibold' : 'text-neutral-500'" class="text-sm">Yearly (Save 20%)</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-5">
                    <div>
                        <h2 class="text-lg font-semibold">Guest</h2>
                        <p class="text-3xl font-bold mt-2">$0</p>
                        <p class="text-xs text-neutral-500 mt-1">No account required</p>
                    </div>
                    <ul class="space-y-2 text-sm text-neutral-600">
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> 25 Free tools</li>
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> {{ plans.guest?.jobs_per_day ?? 5 }} jobs / day</li>
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> {{ plans.guest?.max_file_size_mb ?? 10 }} MB max file size</li>
                        <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> 1 hour file retention</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-5 flex flex-col justify-between">
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg font-semibold">Free Account</h2>
                            <p class="text-3xl font-bold mt-2">$0</p>
                            <p class="text-xs text-neutral-500 mt-1">Free registration</p>
                        </div>
                        <ul class="space-y-2 text-sm text-neutral-600">
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> 25 Free tools</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> {{ plans.free?.jobs_per_day ?? 20 }} jobs / day</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> {{ plans.free?.max_file_size_mb ?? 25 }} MB max file size</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-emerald-500" /> 1 hour file retention</li>
                        </ul>
                    </div>
                    <Link
                        v-if="!user"
                        href="/register"
                        class="block text-center rounded-xl border border-neutral-300 py-2.5 text-sm font-semibold hover:bg-neutral-100"
                    >
                        Create Free Account
                    </Link>
                </div>

                <div class="rounded-2xl border-2 border-blue-600 bg-white p-6 space-y-5 flex flex-col justify-between shadow-sm">
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg font-semibold text-blue-600">Pro</h2>
                            <p class="text-3xl font-bold mt-2">{{ yearly ? '$7' : '$9' }}<span class="text-sm font-normal text-neutral-500">/mo</span></p>
                            <p class="text-xs text-neutral-500 mt-1">{{ yearly ? 'Billed $84 yearly' : 'Billed monthly' }}</p>
                        </div>
                        <ul class="space-y-2 text-sm text-neutral-600">
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-blue-600" /> All 41 PDF &amp; image tools</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-blue-600" /> {{ plans.pro?.jobs_per_day ?? 300 }} jobs / day</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-blue-600" /> {{ plans.pro?.max_file_size_mb ?? 100 }} MB max file size</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-blue-600" /> 24 hour file retention</li>
                            <li class="flex items-center gap-2"><Check class="w-4 h-4 text-blue-600" /> Priority processing queue</li>
                        </ul>
                    </div>
                    <button
                        type="button"
                        @click="upgrade"
                        class="w-full rounded-xl bg-blue-600 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition-colors"
                    >
                        {{ user?.plan === 'pro' ? 'Current Plan' : 'Upgrade to Pro' }}
                    </button>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
