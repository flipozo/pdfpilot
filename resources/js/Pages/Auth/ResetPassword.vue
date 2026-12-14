<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});
</script>

<template>
    <Head title="Reset Password" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-12">
            <form @submit.prevent="form.post('/reset-password')" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <h1 class="text-2xl font-bold">Choose a New Password</h1>
                <div>
                    <label for="email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="email" v-model="form.email" type="email" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium mb-1">New Password</label>
                    <input id="password" v-model="form.password" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium mb-1">Confirm Password</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                </div>
                <button type="submit" :disabled="form.processing" class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Reset Password
                </button>
            </form>
        </section>
    </AppLayout>
</template>
