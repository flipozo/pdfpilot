<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    posts: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    activeCategory: { type: String, default: '' },
});
</script>

<template>
    <Head title="Blog" />

    <AppLayout>
        <section class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
            <div class="space-y-2">
                <h1 class="text-3xl font-bold tracking-tight">Blog</h1>
                <p class="text-neutral-600">Guides, updates, and tips for working with PDFs and images.</p>
            </div>

            <div v-if="categories.length" class="flex flex-wrap gap-2">
                <Link
                    href="/blog"
                    :class="!activeCategory ? 'bg-blue-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50'"
                    class="rounded-full px-3.5 py-1 text-xs font-medium transition-colors"
                >
                    All
                </Link>
                <Link
                    v-for="cat in categories"
                    :key="cat.id"
                    :href="`/blog?category=${cat.slug}`"
                    :class="activeCategory === cat.slug ? 'bg-blue-600 text-white' : 'bg-white text-neutral-700 border border-neutral-200 hover:bg-neutral-50'"
                    class="rounded-full px-3.5 py-1 text-xs font-medium transition-colors"
                >
                    {{ cat.name }}
                </Link>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <article
                    v-for="post in posts.data"
                    :key="post.id"
                    class="rounded-2xl border border-neutral-200 bg-white p-5 flex flex-col justify-between space-y-4"
                >
                    <div class="space-y-2">
                        <div class="flex items-center gap-2 text-xs text-neutral-500">
                            <span v-if="post.category" class="font-medium text-blue-600">{{ post.category.name }}</span>
                            <span v-if="post.published_at">&middot; {{ post.published_at }}</span>
                        </div>
                        <h2 class="text-lg font-semibold leading-snug">
                            <Link :href="`/blog/${post.slug}`" class="hover:text-blue-600 transition-colors">
                                {{ post.title }}
                            </Link>
                        </h2>
                        <p v-if="post.excerpt" class="text-sm text-neutral-600 line-clamp-3">
                            {{ post.excerpt }}
                        </p>
                    </div>
                    <Link :href="`/blog/${post.slug}`" class="text-sm font-medium text-blue-600 hover:underline">
                        Read more &rarr;
                    </Link>
                </article>
            </div>

            <p v-if="posts.data.length === 0" class="text-center text-neutral-500 py-12">
                No blog posts published yet.
            </p>
        </section>
    </AppLayout>
</template>
