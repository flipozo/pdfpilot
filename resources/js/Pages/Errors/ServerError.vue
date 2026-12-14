<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
</script>

<template>
    <Head title="Server Error" />

    <AppLayout>
        <section class="max-w-xl mx-auto px-4 py-20 text-center space-y-4">
            <p class="text-5xl font-bold text-red-600">500</p>
            <h1 class="text-2xl font-bold">Something Went Wrong</h1>
            <p class="text-sm text-neutral-600">
                We encountered an unexpected error. Please try again shortly.
            </p>
            <Link href="/" class="inline-block px-5 py-2.5 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                Back to All Tools
            </Link>
        </section>
    </AppLayout>
</template>
