<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    status: { type: String, default: null },
});

const form = useForm({});
</script>

<template>
    <Head title="Email Verification" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-12">
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <h1 class="text-2xl font-bold">Verify Your Email</h1>
                <p class="text-sm text-neutral-600">
                    Please verify your email address by clicking the link we sent to your inbox before subscribing to Pro.
                </p>
                <p v-if="status === 'verification-link-sent'" class="text-sm text-emerald-600">
                    A new verification link has been sent to your email address.
                </p>
                <form @submit.prevent="form.post('/email/verification-notification')" class="flex items-center justify-between gap-4">
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                        Resend Verification Email
                    </button>
                    <Link href="/logout" method="post" as="button" class="text-sm text-neutral-500 hover:underline">
                        Log out
                    </Link>
                </form>
            </div>
        </section>
    </AppLayout>
</template>
