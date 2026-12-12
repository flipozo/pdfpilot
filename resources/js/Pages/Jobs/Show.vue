<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProgressState from '@/Components/ProgressState.vue';
import DownloadButton from '@/Components/DownloadButton.vue';
import { useJobPolling } from '@/composables/useJobPolling';

const props = defineProps({
    job: { type: Object, required: true },
});

const { job } = useJobPolling(props.job);
</script>

<template>
    <Head :title="`${job.tool_name} - Job Status`" />

    <AppLayout>
        <section class="max-w-2xl mx-auto px-4 sm:px-6 py-12 space-y-6">
            <div class="space-y-1">
                <p class="text-xs font-medium uppercase tracking-wider text-neutral-500">Job {{ job.id }}</p>
                <h1 class="text-2xl font-bold">{{ job.tool_name }}</h1>
            </div>

            <ProgressState :status="job.status" :error-message="job.error_message" />

            <div v-if="job.status === 'done' && job.download_url" class="space-y-3">
                <DownloadButton :href="job.download_url" :filename="job.output_name || 'result'" />
                <p v-if="job.expires_at" class="text-xs text-neutral-500">
                    Available until {{ new Date(job.expires_at).toLocaleString() }}. Files are automatically deleted after expiry.
                </p>
            </div>

            <div class="pt-2">
                <Link :href="`/tools/${job.tool}`" class="text-sm font-medium text-blue-600 hover:underline">
                    &larr; Run {{ job.tool_name }} again
                </Link>
            </div>
        </section>
    </AppLayout>
</template>
