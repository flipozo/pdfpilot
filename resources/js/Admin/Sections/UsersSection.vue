<script setup>
import { ref } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    FormField,
    FormSection,
    Input,
    PageHeader,
    StatusBadge,
    Switch,
    useToast,
} from '@flipozo/admin-ui';
import { CheckCircle2 } from '@lucide/vue';
import { apiRequest } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    users: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);

const toast = useToast();
const updatingRoleId = ref(null);
const userRows = ref((props.users || []).map((u) => ({ ...u })));

const toggleRole = async (userRow) => {
    const nextRole = userRow.role === 'admin' ? 'user' : 'admin';
    updatingRoleId.value = userRow.id;
    try {
        const res = await apiRequest(`/admin/users/${userRow.id}/role`, 'PATCH', { role: nextRole });
        userRow.role = res.role;
        toast.success('Role updated', `${userRow.name} is now ${res.role}.`);
    } catch (err) {
        toast.error('Cannot update role', err.message);
    } finally {
        updatingRoleId.value = null;
    }
};
</script>

<template>
    <!-- Users -->
    <div v-if="activeTab === 'users'" class="space-y-6">
        <PageHeader title="Users & Roles" description="Manage registered accounts and Spatie admin/user roles." />

        <Card>
            <CardContent class="pt-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b text-muted-foreground">
                            <tr>
                                <th class="py-2.5 pr-4">Name</th>
                                <th class="py-2.5 pr-4">Email</th>
                                <th class="py-2.5 pr-4">Verified</th>
                                <th class="py-2.5 pr-4">Role</th>
                                <th class="py-2.5">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="u in userRows" :key="u.id">
                                <td class="py-2.5 pr-4 font-medium">{{ u.name }}</td>
                                <td class="py-2.5 pr-4">{{ u.email }}</td>
                                <td class="py-2.5 pr-4">
                                    <StatusBadge :status="u.verified ? 'success' : 'warning'" :label="u.verified ? 'Verified' : 'Pending'" />
                                </td>
                                <td class="py-2.5 pr-4">
                                    <Badge :variant="u.role === 'admin' ? 'default' : 'secondary'">{{ u.role }}</Badge>
                                </td>
                                <td class="py-2.5">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        :disabled="updatingRoleId === u.id"
                                        @click="toggleRole(u)"
                                    >
                                        {{ u.role === 'admin' ? 'Make User' : 'Make Admin' }}
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Users: Sign-in settings -->
    <div v-if="activeTab === 'users-signin-settings'" class="space-y-6">
        <PageHeader title="Sign-in Settings" description="Control registration, email verification, one-click login, and Socialite OAuth.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Sign-in Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Authentication Policies" description="Manage how users register and sign in.">
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Allow New Registrations</p>
                    <p class="text-xs text-muted-foreground">Enable public sign-up at /register.</p>
                </div>
                <Switch v-model="form.signin_settings.registration_enabled" />
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Require Email Verification</p>
                    <p class="text-xs text-muted-foreground">Require verified email before accessing billing.</p>
                </div>
                <Switch v-model="form.signin_settings.require_email_verification" />
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">One-Click Demo Login</p>
                    <p class="text-xs text-muted-foreground">Show quick Admin &amp; User login buttons on /login.</p>
                </div>
                <Switch v-model="form.one_click_login" />
            </div>
        </FormSection>

        <FormSection title="Socialite OAuth Providers" description="Google and GitHub login credentials.">
            <FormField label="Google Client ID"><Input v-model="form.google_client_id" /></FormField>
            <FormField label="Google Client Secret" :help="settings.google_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                <Input v-model="form.google_client_secret" type="password" placeholder="••••••••" />
            </FormField>
            <FormField label="GitHub Client ID"><Input v-model="form.github_client_id" /></FormField>
            <FormField label="GitHub Client Secret" :help="settings.github_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                <Input v-model="form.github_client_secret" type="password" placeholder="••••••••" />
            </FormField>
        </FormSection>
    </div>
</template>
