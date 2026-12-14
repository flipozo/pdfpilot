<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePlanDetails } from '@/Components/planDetails';
const { brand, plans } = usePlanDetails();
</script>

<template>
    <Head title="Terms of Service" />

    <AppLayout>
        <section class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-6">
            <h1 class="text-3xl font-bold tracking-tight">Terms of Service</h1>
            <div class="space-y-4 text-sm leading-relaxed text-neutral-700">
                <p>
                    <strong>Acceptable Use:</strong> You may only upload files that you own or have permission to process. Illegal, harmful, or abusive content is strictly prohibited.
                </p>
                <p>
                    <strong>Temporary Storage:</strong> {{ brand }} is a processing service, not a permanent file host. Download your results before the retention window expires ({{ plans.guest.retention }} for guests, {{ plans.free.retention }} for free accounts, {{ plans.pro.retention }} for Pro).
                </p>
                <p>
                    <strong>Subscriptions &amp; Refunds:</strong> Pro subscriptions renew monthly or yearly via Stripe. You can cancel or manage your billing at any time through the Stripe billing portal on your dashboard.
                </p>
            </div>
        </section>
    </AppLayout>
</template>
