<script setup>
import { AlertCircle, CheckCircle2, Clock, Loader2 } from '@lucide/vue';

defineProps({
    status: { type: String, required: true },
    errorMessage: { type: String, default: null },
});
</script>

<template>
    <div aria-live="polite" class="rounded-2xl border border-neutral-200 bg-white p-6">
        <div v-if="status === 'queued'" class="flex items-center gap-3 text-neutral-700">
            <Clock class="w-6 h-6 text-blue-600 shrink-0" />
            <div>
                <p class="font-semibold">Queued for processing</p>
                <p class="text-sm text-neutral-500">Your job is in the queue and will start shortly.</p>
            </div>
        </div>

        <div v-else-if="status === 'processing'" class="flex items-center gap-3 text-neutral-700">
            <Loader2 class="w-6 h-6 text-blue-600 animate-spin shrink-0" />
            <div>
                <p class="font-semibold">Processing your files...</p>
                <p class="text-sm text-neutral-500">Checking status every 2 seconds.</p>
            </div>
        </div>

        <div v-else-if="status === 'done'" class="flex items-center gap-3 text-emerald-700">
            <CheckCircle2 class="w-6 h-6 shrink-0" />
            <div>
                <p class="font-semibold">Ready to download</p>
                <p class="text-sm text-neutral-600">Your processed file is ready.</p>
            </div>
        </div>

        <div v-else class="flex items-center gap-3 text-red-700">
            <AlertCircle class="w-6 h-6 shrink-0" />
            <div>
                <p class="font-semibold">Processing failed</p>
                <p class="text-sm">{{ errorMessage || 'An unexpected error occurred.' }}</p>
            </div>
        </div>
    </div>
</template>
