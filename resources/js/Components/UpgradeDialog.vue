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

defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Upgrade to PDFTools Pro' },
    message: {
        type: String,
        default: 'Unlock all 41 PDF and image tools, 100 MB file uploads, priority processing, and 24-hour file retention.',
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
                        <div class="p-2.5 rounded-xl bg-amber-100 text-amber-600">
                            <Crown class="w-5 h-5" />
                        </div>
                        <DialogTitle class="text-lg font-semibold text-neutral-900">
                            {{ title }}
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
                    <li>• All 41 PDF &amp; image tools (OCR, Office, Edit, Redact, Compare)</li>
                    <li>• Up to 100 MB per file &amp; 30 files per job</li>
                    <li>• Priority queue &amp; 24-hour download retention</li>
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
