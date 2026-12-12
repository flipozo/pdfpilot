<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    page: { type: Object, required: true },
});
</script>

<template>
    <Head :title="page.title" />

    <AppLayout>
        <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-6">
            <h1 class="text-3xl font-bold tracking-tight">{{ page.title }}</h1>
            <div class="prose prose-neutral max-w-none whitespace-pre-wrap text-neutral-700 leading-relaxed">
                {{ page.content }}
            </div>
        </article>
    </AppLayout>
</template>
