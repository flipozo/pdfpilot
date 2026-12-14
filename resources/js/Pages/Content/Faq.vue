<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    faqs: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="FAQ" />

    <AppLayout>
        <section class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-8">
            <div class="space-y-2">
                <h1 class="text-3xl font-bold tracking-tight">Frequently Asked Questions</h1>
                <p class="text-neutral-600">Answers to common questions about {{ $page.props.siteSettings.appearance.brand_name }}.</p>
            </div>

            <div class="space-y-4">
                <details
                    v-for="item in faqs"
                    :key="item.id"
                    class="rounded-2xl border border-neutral-200 bg-white p-5"
                >
                    <summary class="font-semibold cursor-pointer list-none flex items-center justify-between gap-4">
                        <span>{{ item.question }}</span>
                        <span v-if="item.category" class="text-xs font-normal text-neutral-400">{{ item.category }}</span>
                    </summary>
                    <p class="mt-3 text-sm text-neutral-600 whitespace-pre-wrap leading-relaxed">
                        {{ item.answer }}
                    </p>
                </details>
            </div>

            <p v-if="faqs.length === 0" class="text-center text-neutral-500 py-12">
                No FAQs published yet.
            </p>
        </section>
    </AppLayout>
</template>
