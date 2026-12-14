<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    socialProviders: {
        type: Object,
        default: () => ({ google: false, github: false, facebook: false, apple: false }),
    },
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});
</script>

<template>
    <Head title="Register" />

    <AppLayout>
        <section class="max-w-md mx-auto px-4 py-14">
            <form @submit.prevent="form.post('/register')" class="rounded-2xl border border-slate-200 bg-white p-7 space-y-4 shadow-xs">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-950">Create account</h1>
                    <p class="text-sm text-slate-500 mt-1">Free accounts include {{ $page.props.siteSettings.plans.free.jobs_per_day }} jobs/day and {{ $page.props.siteSettings.plans.free.max_file_size_mb }} MB uploads.</p>
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium mb-1">Name</label>
                    <input id="name" v-model="form.name" type="text" required autofocus class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="email" v-model="form.email" type="email" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.email" class="text-xs text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium mb-1">Password</label>
                    <input id="password" v-model="form.password" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="form.errors.password" class="text-xs text-red-600 mt-1">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium mb-1">Confirm Password</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                </div>

                <button type="submit" :disabled="form.processing" class="pp-btn w-full rounded-lg bg-[#0f62fe] py-2.5 text-sm font-semibold text-white hover:bg-[#0353e9] disabled:opacity-60">
                    Register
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
                    Already registered? <Link href="/login" class="text-blue-600 hover:underline">Log in</Link>
                </p>
            </form>
        </section>
    </AppLayout>
</template>
