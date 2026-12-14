<script setup>
import { ref } from 'vue';
import {
    Badge,
    Button,
    DataTable,
    EntityCell,
    PageHeader,
    StatusBadge,
    useToast,
} from '@flipozo/admin-ui';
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

const userColumns = [
    { id: 'name', header: 'Name', accessorKey: 'name', sortable: true },
    { id: 'email', header: 'Email', accessorKey: 'email', sortable: true },
    { id: 'verified', header: 'Verified', accessorKey: 'verified', sortable: true },
    { id: 'role', header: 'Role', accessorKey: 'role', sortable: true },
];

const userFilters = [
    {
        key: 'role',
        label: 'Role',
        options: [
            { label: 'Admin', value: 'admin' },
            { label: 'User', value: 'user' },
        ],
    },
    {
        key: 'verified',
        label: 'Status',
        options: [
            { label: 'Verified', value: 'true' },
            { label: 'Pending', value: 'false' },
        ],
    },
];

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
        <PageHeader title="Users & Roles" />

        <DataTable
            :rows="userRows"
            :columns="userColumns"
            :filters="userFilters"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search users by name or email..."
            empty-title="No users found"
            empty-description="Registered accounts will appear here."
        >
            <template #cell-name="{ row }">
                <EntityCell
                    variant="user"
                    :title="row.name"
                    :meta="`#${row.id}`"
                    :subtitle="row.email"
                    :avatar-url="row.avatar_url || row.avatarUrl"
                />
            </template>
            <template #cell-verified="{ row }">
                <Badge :variant="row.verified ? 'success' : 'warning'">
                    {{ row.verified ? 'Verified' : 'Pending' }}
                </Badge>
            </template>
            <template #cell-role="{ row }">
                <Badge :variant="row.role === 'admin' ? 'default' : 'info'">{{ row.role }}</Badge>
            </template>
            <template #actions="{ row }">
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="updatingRoleId === row.id"
                    @click="toggleRole(row)"
                >
                    {{ row.role === 'admin' ? 'Make User' : 'Make Admin' }}
                </Button>
            </template>
        </DataTable>
    </div>
</template>
