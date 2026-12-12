<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    canResetPassword: { type: Boolean, default: true },
    status: { type: String, default: null },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});
</script>

<template>
    <Head title="Log in" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-12">
            <form @submit.prevent="form.post('/login')" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <h1 class="text-2xl font-bold">Log in</h1>

                <p v-if="status" class="text-sm text-emerald-600">{{ status }}</p>

                <div>
                    <label for="email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="email" v-model="form.email" type="email" required autofocus class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium mb-1">Password</label>
                    <input id="password" v-model="form.password" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" v-model="form.remember" class="rounded border-neutral-300" />
                        <span>Remember me</span>
                    </label>
                    <Link v-if="canResetPassword" href="/forgot-password" class="text-blue-600 hover:underline">
                        Forgot password?
                    </Link>
                </div>

                <button type="submit" :disabled="form.processing" class="w-full rounded-xl bg-blue-600 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Log in
                </button>

                <p class="text-center text-sm text-neutral-500">
                    Need an account? <Link href="/register" class="text-blue-600 hover:underline">Sign up</Link>
                </p>
            </form>
        </section>
    </AppLayout>
</template>
