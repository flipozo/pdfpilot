<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePlanDetails } from '@/Components/planDetails';
const { plans } = usePlanDetails();
</script>

<template>
    <Head title="Privacy Policy" />

    <AppLayout>
        <section class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-6">
            <h1 class="text-3xl font-bold tracking-tight">Privacy Policy</h1>
            <div class="space-y-4 text-sm leading-relaxed text-neutral-700">
                <p>
                    <strong>Automatic File Deletion:</strong> Uploaded files and processed results are stored temporarily only to complete your job.
                    Files expire after <strong>{{ plans.guest.retention }}</strong> for guests, <strong>{{ plans.free.retention }}</strong> for free accounts, and <strong>{{ plans.pro.retention }}</strong> for Pro accounts.
                </p>
                <p>
                    <strong>No Secondary Use:</strong> Your files are never used to train models, never inspected manually, and never shared with third parties.
                </p>
                <p>
                    <strong>Minimal Logging:</strong> We log only operational metadata (job ID, tool slug, timestamp, and status). We never log file contents, original file names, or PDF passwords.
                </p>
                <p>
                    <strong>Accounts &amp; Payments:</strong> Registered accounts store only your name, email address, plan status, and email verification status.
                    All payment and card details are handled directly by Stripe and are never stored on our servers.
                </p>
                <p>
                    <strong>Guest Cookies:</strong> Visitors without an account receive an HTTP-only cookie (`pdftools_guest`) to track daily limits and download ownership. Clearing cookies resets your guest quota and removes access to prior guest downloads.
                </p>
            </div>
        </section>
    </AppLayout>
</template>
