<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    post: { type: Object, required: true },
});
</script>

<template>
    <Head :title="post.title" />

    <AppLayout>
        <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-6">
            <Link href="/blog" class="text-sm text-blue-600 hover:underline">&larr; Back to Blog</Link>

            <div class="space-y-2">
                <div class="flex items-center gap-2 text-xs text-neutral-500">
                    <span v-if="post.category" class="font-medium text-blue-600">{{ post.category.name }}</span>
                    <span v-if="post.published_at">&middot; {{ post.published_at }}</span>
                    <span>&middot; {{ post.author }}</span>
                </div>
                <h1 class="text-3xl font-bold tracking-tight">{{ post.title }}</h1>
            </div>

            <div class="whitespace-pre-wrap text-neutral-700 leading-relaxed">
                {{ post.content }}
            </div>
        </article>
    </AppLayout>
</template>
