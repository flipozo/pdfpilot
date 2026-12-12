<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    mustVerifyEmail: { type: Boolean, default: false },
    status: { type: String, default: null },
});

const user = usePage().props.auth.user;

const profileForm = useForm({
    name: user.name,
    email: user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const deleteForm = useForm({
    password: '',
});
</script>

<template>
    <Head title="Profile" />

    <AppLayout>
        <section class="max-w-2xl mx-auto px-4 sm:px-6 py-10 space-y-8">
            <h1 class="text-2xl font-bold">Profile Settings</h1>

            <form @submit.prevent="profileForm.patch('/profile')" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <h2 class="font-semibold">Account Information</h2>
                <div>
                    <label for="name" class="block text-sm font-medium mb-1">Name</label>
                    <input id="name" v-model="profileForm.name" type="text" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="profileForm.errors.name" class="text-xs text-red-600 mt-1">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="email" v-model="profileForm.email" type="email" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="profileForm.errors.email" class="text-xs text-red-600 mt-1">{{ profileForm.errors.email }}</p>
                </div>
                <button type="submit" :disabled="profileForm.processing" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                    Save
                </button>
            </form>

            <form @submit.prevent="passwordForm.put('/profile/password', { onSuccess: () => passwordForm.reset() })" class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
                <h2 class="font-semibold">Update Password</h2>
                <div>
                    <label for="current_password" class="block text-sm font-medium mb-1">Current Password</label>
                    <input id="current_password" v-model="passwordForm.current_password" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="passwordForm.errors.current_password" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.current_password }}</p>
                </div>
                <div>
                    <label for="new_password" class="block text-sm font-medium mb-1">New Password</label>
                    <input id="new_password" v-model="passwordForm.password" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="passwordForm.errors.password" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.password }}</p>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium mb-1">Confirm Password</label>
                    <input id="password_confirmation" v-model="passwordForm.password_confirmation" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                </div>
                <button type="submit" :disabled="passwordForm.processing" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                    Update Password
                </button>
            </form>

            <form @submit.prevent="deleteForm.delete('/profile')" class="rounded-2xl border border-red-200 bg-white p-6 space-y-4">
                <h2 class="font-semibold text-red-600">Delete Account</h2>
                <p class="text-sm text-neutral-600">
                    Deleting your account permanently removes your account, all job records, and any remaining uploaded files.
                </p>
                <div>
                    <label for="delete_password" class="block text-sm font-medium mb-1">Confirm Password</label>
                    <input id="delete_password" v-model="deleteForm.password" type="password" required class="w-full rounded-lg border border-neutral-300 bg-transparent px-3 py-2 text-sm" />
                    <p v-if="deleteForm.errors.password" class="text-xs text-red-600 mt-1">{{ deleteForm.errors.password }}</p>
                </div>
                <button type="submit" :disabled="deleteForm.processing" class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700">
                    Delete Account
                </button>
            </form>
        </section>
    </AppLayout>
</template>
