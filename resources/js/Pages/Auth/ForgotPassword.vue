<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    status: { type: String, default: null },
});

const form = useForm({ email: '' });
</script>

<template>
    <Head title="Forgot Password" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-12">
            <form @submit.prevent="form.post('/forgot-password')" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <h1 class="text-2xl font-bold">Reset Password</h1>
                <p class="text-sm text-neutral-600">
                    Enter your email and we'll send you a password reset link.
                </p>
                <p v-if="status" class="text-sm text-emerald-600">{{ status }}</p>
                <div>
                    <label for="email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="email" v-model="form.email" type="email" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>
                <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Email Password Reset Link
                </button>
            </form>
        </section>
    </AppLayout>
</template>
