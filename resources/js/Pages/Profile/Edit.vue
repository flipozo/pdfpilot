<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';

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

    <AccountLayout active="profile">
        <div>
            <p class="text-sm text-slate-500">My Account</p>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#33333b] mt-0.5">
                Profile Settings
            </h1>
        </div>

        <form @submit.prevent="profileForm.patch('/profile')" class="rounded-lg border border-[#e6e6ee] bg-white p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#33333b] pb-3 border-b border-slate-100">Account Information</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-sm font-medium text-[#33333b] mb-1">Name</label>
                    <input id="name" v-model="profileForm.name" type="text" required class="w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm focus:border-[#e5322d] focus:outline-none" />
                    <p v-if="profileForm.errors.name" class="text-xs text-red-600 mt-1">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-[#33333b] mb-1">Email</label>
                    <input id="email" v-model="profileForm.email" type="email" required class="w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm focus:border-[#e5322d] focus:outline-none" />
                    <p v-if="profileForm.errors.email" class="text-xs text-red-600 mt-1">{{ profileForm.errors.email }}</p>
                </div>
            </div>
            <div>
                <button type="submit" :disabled="profileForm.processing" class="px-5 py-2.5 rounded-lg bg-[#e5322d] text-white text-sm font-semibold hover:bg-[#c92a25] transition-colors">
                    Save Changes
                </button>
            </div>
        </form>

        <form id="security" @submit.prevent="passwordForm.put('/profile/password', { onSuccess: () => passwordForm.reset() })" class="rounded-lg border border-[#e6e6ee] bg-white p-6 space-y-4 scroll-mt-24">
            <h2 class="text-lg font-bold text-[#33333b] pb-3 border-b border-slate-100">Update Password</h2>
            <div>
                <label for="current_password" class="block text-sm font-medium text-[#33333b] mb-1">Current Password</label>
                <input id="current_password" v-model="passwordForm.current_password" type="password" required class="w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm focus:border-[#e5322d] focus:outline-none" />
                <p v-if="passwordForm.errors.current_password" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.current_password }}</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="new_password" class="block text-sm font-medium text-[#33333b] mb-1">New Password</label>
                    <input id="new_password" v-model="passwordForm.password" type="password" required class="w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm focus:border-[#e5322d] focus:outline-none" />
                    <p v-if="passwordForm.errors.password" class="text-xs text-red-600 mt-1">{{ passwordForm.errors.password }}</p>
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-[#33333b] mb-1">Confirm Password</label>
                    <input id="password_confirmation" v-model="passwordForm.password_confirmation" type="password" required class="w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm focus:border-[#e5322d] focus:outline-none" />
                </div>
            </div>
            <div>
                <button type="submit" :disabled="passwordForm.processing" class="px-5 py-2.5 rounded-lg bg-[#e5322d] text-white text-sm font-semibold hover:bg-[#c92a25] transition-colors">
                    Update Password
                </button>
            </div>
        </form>

        <form @submit.prevent="deleteForm.delete('/profile')" class="rounded-lg border border-red-200 bg-white p-6 space-y-4">
            <h2 class="text-lg font-bold text-red-600 pb-3 border-b border-red-100">Delete Account</h2>
            <p class="text-sm text-slate-600">
                Deleting your account permanently removes your account, all job records, and any remaining uploaded files.
            </p>
            <div>
                <label for="delete_password" class="block text-sm font-medium text-[#33333b] mb-1">Confirm Password</label>
                <input id="delete_password" v-model="deleteForm.password" type="password" required class="w-full max-w-sm rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm focus:border-red-500 focus:outline-none" />
                <p v-if="deleteForm.errors.password" class="text-xs text-red-600 mt-1">{{ deleteForm.errors.password }}</p>
            </div>
            <div>
                <button type="submit" :disabled="deleteForm.processing" class="px-5 py-2.5 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition-colors">
                    Delete Account
                </button>
            </div>
        </form>
    </AccountLayout>
</template>
