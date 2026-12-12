<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ShieldCheck, User } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    canResetPassword: { type: Boolean, default: true },
    status: { type: String, default: null },
    oneClickLoginEnabled: { type: Boolean, default: false },
    socialProviders: {
        type: Object,
        default: () => ({ google: false, github: false }),
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const quickForm = useForm({
    role: '',
});

const loginAs = (role) => {
    quickForm.role = role;
    quickForm.post('/login/quick');
};
</script>

<template>
    <Head title="Log in" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-14">
            <form @submit.prevent="form.post('/login')" class="rounded-2xl border border-slate-200 bg-white p-7 space-y-5 shadow-xs">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-950">Welcome back</h1>
                    <p class="text-sm text-slate-500 mt-1">Sign in to your PDFPilot workspace.</p>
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

                <button type="submit" :disabled="form.processing || quickForm.processing" class="pp-btn w-full rounded-xl bg-[#0f62fe] py-2.5 text-sm font-semibold text-white hover:bg-[#0353e9] disabled:opacity-60">
                    Log in
                </button>

                <div class="pt-2 border-t border-neutral-200 space-y-2.5">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-400 text-center">
                        Or continue with
                    </p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <a
                            href="/auth/google/redirect"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50 transition-colors"
                        >
                            <span>Google</span>
                        </a>
                        <a
                            href="/auth/github/redirect"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50 transition-colors"
                        >
                            <span>GitHub</span>
                        </a>
                    </div>
                </div>

                <div v-if="oneClickLoginEnabled" class="pt-2 border-t border-neutral-200 space-y-2.5">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-400 text-center">
                        One-click demo login
                    </p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            :disabled="form.processing || quickForm.processing"
                            @click="loginAs('admin')"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-neutral-300 bg-neutral-50 px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-100 disabled:opacity-60 transition-colors"
                        >
                            <ShieldCheck class="w-4 h-4 text-blue-600" />
                            <span>Admin</span>
                        </button>
                        <button
                            type="button"
                            :disabled="form.processing || quickForm.processing"
                            @click="loginAs('user')"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-neutral-300 bg-neutral-50 px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-100 disabled:opacity-60 transition-colors"
                        >
                            <User class="w-4 h-4 text-neutral-600" />
                            <span>User</span>
                        </button>
                    </div>
                </div>

                <p class="text-center text-sm text-neutral-500">
                    Need an account? <Link href="/register" class="text-blue-600 hover:underline">Sign up</Link>
                </p>
            </form>
        </section>
    </AppLayout>
</template>
