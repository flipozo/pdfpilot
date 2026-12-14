<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Lock } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PlanBadge from '@/Components/PlanBadge.vue';
import UpgradeDialog from '@/Components/UpgradeDialog.vue';

defineProps({
    tool: { type: Object, required: true },
});

const upgradeOpen = ref(true);
</script>

<template>
    <Head :title="tool.name" />

    <AppLayout>
        <section class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <Link href="/" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-slate-900">
                <ArrowLeft class="size-3.5" />
                All tools
            </Link>
            <div class="space-y-1">
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-950">{{ tool.name }}</h1>
                    <PlanBadge :tier="tool.tier" />
                </div>
                <p class="text-sm text-slate-600">{{ tool.description }}</p>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white px-5 py-12 text-center">
                <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <Lock class="size-6" aria-hidden="true" />
                </div>
                <h2 class="text-lg font-semibold text-slate-950">Pro access required</h2>
                <p class="mt-1 text-sm text-slate-600">Upgrade to Pro to use {{ tool.name }}.</p>
                <button
                    type="button"
                    aria-haspopup="dialog"
                    class="mt-5 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
                    @click="upgradeOpen = true"
                >
                    See Pro benefits
                </button>
            </div>
        </section>

        <UpgradeDialog v-model:open="upgradeOpen" :title="tool.name + ' is a Pro tool'" />
    </AppLayout>
</template>
