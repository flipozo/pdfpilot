<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    canResetPassword: { type: Boolean, default: true },
    status: { type: String, default: null },
    socialProviders: {
        type: Object,
        default: () => ({ google: false, github: false, facebook: false, apple: false }),
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = async () => {
    form.processing = true;
    form.clearErrors();
    try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({
                email: form.email,
                password: form.password,
                remember: form.remember,
            }),
        });

        if (res.status === 422) {
            const data = await res.json();
            if (data.errors) {
                Object.entries(data.errors).forEach(([key, msgs]) => {
                    form.setError(key, Array.isArray(msgs) ? msgs[0] : msgs);
                });
            }
            return;
        }

        if (res.ok) {
            window.location.href = res.redirected ? res.url : '/dashboard';
            return;
        }

        form.setError('email', 'Unable to sign in. Please try again.');
    } finally {
        form.processing = false;
    }
};
</script>

<template>
    <Head title="Log in" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-14">
            <form @submit.prevent="submit" class="rounded-2xl border border-slate-200 bg-white p-7 space-y-5 shadow-xs">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-950">Welcome back</h1>
                    <p class="text-sm text-slate-500 mt-1">Sign in to your {{ $page.props.siteSettings.appearance.brand_name }} workspace.</p>
                </div>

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

                <button type="submit" :disabled="form.processing" class="pp-btn w-full rounded-lg bg-[#0f62fe] py-2.5 text-sm font-semibold text-white hover:bg-[#0353e9] disabled:opacity-60">
                    Log in
                </button>

                <div v-if="socialProviders?.google || socialProviders?.github || socialProviders?.facebook || socialProviders?.apple" class="pt-2 border-t border-neutral-200 space-y-2.5">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-400 text-center">
                        Or continue with
                    </p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <a
                            v-if="socialProviders?.google"
                            href="/auth/google/redirect"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50 transition-colors"
                        >
                            <span>Google</span>
                        </a>
                        <a
                            v-if="socialProviders?.github"
                            href="/auth/github/redirect"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50 transition-colors"
                        >
                            <span>GitHub</span>
                        </a>
                        <a
                            v-if="socialProviders?.facebook"
                            href="/auth/facebook/redirect"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50 transition-colors"
                        >
                            <span>Facebook</span>
                        </a>
                        <a
                            v-if="socialProviders?.apple"
                            href="/auth/apple/redirect"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50 transition-colors"
                        >
                            <span>Apple</span>
                        </a>
                    </div>
                </div>

                <p class="text-center text-sm text-neutral-500">
                    Need an account? <Link href="/register" class="text-blue-600 hover:underline">Sign up</Link>
                </p>
            </form>
        </section>
    </AppLayout>
</template>
