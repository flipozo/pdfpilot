<script setup>
import { Link } from '@inertiajs/vue3';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { Crown, X } from '@lucide/vue';

import { usePlanDetails } from './planDetails';

const { plans, brand } = usePlanDetails();
defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    message: {
        type: String,
        default: 'Upgrade for higher processing limits and longer file retention.',
    },
});

const emit = defineEmits(['update:open']);
</script>

<template>
    <DialogRoot :open="open" @update:open="emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs" />
            <DialogContent
                class="fixed left-1/2 top-1/2 z-50 w-[92vw] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl focus:outline-none"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-lg bg-amber-100 text-amber-600">
                            <Crown class="w-5 h-5" />
                        </div>
                        <DialogTitle class="text-lg font-semibold text-neutral-900">
                            {{ title || 'Upgrade to ' + brand + ' Pro' }}
                        </DialogTitle>
                    </div>
                    <DialogClose
                        class="p-1.5 rounded-lg text-neutral-500 hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        aria-label="Close"
                    >
                        <X class="w-4 h-4" />
                    </DialogClose>
                </div>

                <DialogDescription class="mt-3 text-sm text-neutral-600">
                    {{ message }}
                </DialogDescription>

                <ul class="mt-4 space-y-2 text-sm text-neutral-700">
                    <li>• {{ plans.pro.tools.length }} PDF and image tools</li>
                    <li>• Up to {{ plans.pro.max_file_size_mb }} MB per file and {{ plans.pro.max_files_per_job }} files per job</li>
                    <li>• {{ plans.pro.jobs_per_day }} jobs per day and {{ plans.pro.retention }} of download retention</li>
                </ul>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <DialogClose
                        class="px-4 py-2 rounded-lg text-sm font-medium border border-neutral-300 hover:bg-neutral-100"
                    >
                        Maybe later
                    </DialogClose>
                    <Link
                        href="/pricing"
                        class="px-4 py-2 rounded-lg text-sm font-semibold bg-blue-600 text-white hover:bg-blue-700 transition-colors"
                    >
                        View Pro Plans
                    </Link>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
