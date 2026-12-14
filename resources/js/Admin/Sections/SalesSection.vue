<script setup>
import { computed, reactive, ref } from 'vue';
import {
    ActionMenu,
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    ConfirmDialog,
    DataTable,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    EntityCell,
    FormField,
    FormSection,
    Input,
    PageHeader,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    StatusBadge,
    Switch,
    formatCurrency,
    formatDate,
    useToast,
} from '@flipozo/admin-ui';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import CouponFormPage from './CouponFormPage.vue';
import PlanFormPage from './PlanFormPage.vue';
import { apiRequest } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    sales: { type: Object, required: true },
    users: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);

const toast = useToast();

const userRows = ref((props.users || []).map((u) => ({ ...u })));
const plansList = ref((props.sales?.plans || []).map((p) => ({ ...p })));
const memberPlansList = ref((props.sales?.memberPlans || []).map((m) => ({ ...m })));
const creditPacksList = ref((props.sales?.creditPacks || []).map((c) => ({ ...c })));
const creditLedgersList = ref((props.sales?.creditLedgers || []).map((l) => ({ ...l })));
const couponsList = ref((props.sales?.coupons || []).map((c) => ({ ...c })));
const paymentsList = ref((props.sales?.payments || []).map((p) => ({ ...p })));

const newPlan = reactive({
    name: '',
    slug: '',
    description: '',
    price_monthly_cents: 900,
    price_yearly_cents: 9000,
    currency: 'USD',
    stripe_price_monthly: '',
    stripe_price_yearly: '',
    jobs_per_day: 200,
    max_file_size_mb: 100,
    max_files_per_job: 25,
    is_active: true,
    is_featured: false,
});
const newMemberPlan = reactive({ user_id: '', plan_id: '', billing_cycle: 'monthly', status: 'active' });
const newCreditPack = reactive({ name: '', credits: 100, price_cents: 500, currency: 'USD', stripe_price_id: '', is_active: true });
const newCreditAdjust = reactive({ user_id: '', delta: 50, reason: 'Admin grant', reference: '' });
const newCoupon = reactive({ code: '', discount_type: 'percent', discount_value: 20, max_uses: '', expires_at: '', is_active: true });
const newPayment = reactive({ user_id: '', plan_id: '', credit_pack_id: '', amount_cents: 900, currency: 'USD', status: 'paid', provider: 'manual', notes: '' });

const createPlan = async () => {
    try {
        const res = await apiRequest('/admin/sales/plans', 'POST', {
            ...newPlan,
            price_monthly_cents: Number(newPlan.price_monthly_cents),
            price_yearly_cents: Number(newPlan.price_yearly_cents),
            jobs_per_day: Number(newPlan.jobs_per_day),
            max_file_size_mb: Number(newPlan.max_file_size_mb),
            max_files_per_job: Number(newPlan.max_files_per_job),
        });
        plansList.value.unshift(res.plan);
        Object.assign(newPlan, { name: '', slug: '', description: '' });
        toast.success('Plan created');
    } catch (err) {
        toast.error('Failed to create plan', err.message);
    }
};

const creatingPlan = ref(false);
const editingPlan = ref(null);
const savingPlan = ref(false);
const deletingPlan = ref(null);
const deletingPlanLoading = ref(false);

const openCreatePlan = () => {
    editingPlan.value = null;
    creatingPlan.value = true;
    if (window.location.pathname !== '/admin/plans/create') {
        window.history.pushState({}, '', '/admin/plans/create');
    }
};

const openEditPlan = (plan) => {
    creatingPlan.value = false;
    editingPlan.value = plan;
    if (window.location.pathname !== `/admin/plans/${plan.id}/edit`) {
        window.history.pushState({}, '', `/admin/plans/${plan.id}/edit`);
    }
};

const closePlanForm = () => {
    creatingPlan.value = false;
    editingPlan.value = null;
    if (window.location.pathname !== '/admin/plans') {
        window.history.pushState({}, '', '/admin/plans');
    }
};

const savePlanForm = async (payload) => {
    savingPlan.value = true;
    try {
        if (editingPlan.value) {
            const res = await apiRequest(`/admin/sales/plans/${editingPlan.value.id}`, 'PATCH', payload);
            const idx = plansList.value.findIndex((p) => p.id === editingPlan.value.id);
            if (idx !== -1) {
                plansList.value[idx] = res.plan;
            }
            toast.success('Plan updated');
        } else {
            const res = await apiRequest('/admin/sales/plans', 'POST', payload);
            plansList.value.unshift(res.plan);
            toast.success('Plan created');
        }
        closePlanForm();
    } catch (err) {
        toast.error(editingPlan.value ? 'Failed to update plan' : 'Failed to create plan', err.message);
    } finally {
        savingPlan.value = false;
    }
};

const confirmDeletePlan = async () => {
    if (!deletingPlan.value) {
        return;
    }
    deletingPlanLoading.value = true;
    try {
        await deletePlan(deletingPlan.value.id);
        deletingPlan.value = null;
    } finally {
        deletingPlanLoading.value = false;
    }
};

const deletePlan = async (id) => {
    try {
        await apiRequest(`/admin/sales/plans/${id}`, 'DELETE');
        plansList.value = plansList.value.filter((p) => p.id !== id);
        toast.success('Plan deleted');
    } catch (err) {
        toast.error('Failed to delete plan', err.message);
    }
};

const assignMemberPlan = async () => {
    try {
        const res = await apiRequest('/admin/sales/member-plans', 'POST', {
            ...newMemberPlan,
            user_id: Number(newMemberPlan.user_id),
            plan_id: Number(newMemberPlan.plan_id),
        });
        memberPlansList.value.unshift(res.member_plan);
        toast.success('Member plan assigned');
    } catch (err) {
        toast.error('Failed to assign plan', err.message);
    }
};

const updateMemberPlanStatus = async (mp, status) => {
    try {
        const res = await apiRequest(`/admin/sales/member-plans/${mp.id}`, 'PATCH', { status });
        mp.status = res.status;
        toast.success('Status updated');
    } catch (err) {
        toast.error('Failed to update status', err.message);
    }
};

const createCreditPack = async () => {
    try {
        const res = await apiRequest('/admin/sales/credit-packs', 'POST', {
            ...newCreditPack,
            credits: Number(newCreditPack.credits),
            price_cents: Number(newCreditPack.price_cents),
        });
        creditPacksList.value.unshift(res.pack);
        Object.assign(newCreditPack, { name: '' });
        toast.success('Credit pack created');
    } catch (err) {
        toast.error('Failed to create credit pack', err.message);
    }
};

const deleteCreditPack = async (id) => {
    try {
        await apiRequest(`/admin/sales/credit-packs/${id}`, 'DELETE');
        creditPacksList.value = creditPacksList.value.filter((p) => p.id !== id);
        toast.success('Credit pack deleted');
    } catch (err) {
        toast.error('Failed to delete credit pack', err.message);
    }
};

const adjustCredits = async () => {
    try {
        const res = await apiRequest('/admin/sales/credit-ledger', 'POST', {
            ...newCreditAdjust,
            user_id: Number(newCreditAdjust.user_id),
            delta: Number(newCreditAdjust.delta),
        });
        creditLedgersList.value.unshift(res.entry);
        const u = userRows.value.find((row) => row.id === Number(newCreditAdjust.user_id));
        if (u) u.credits = res.entry.balance_after;
        toast.success('Credits updated', `New balance: ${res.entry.balance_after}`);
    } catch (err) {
        toast.error('Failed to adjust credits', err.message);
    }
};

const createCoupon = async () => {
    try {
        const res = await apiRequest('/admin/sales/coupons', 'POST', {
            ...newCoupon,
            discount_value: Number(newCoupon.discount_value),
            max_uses: newCoupon.max_uses ? Number(newCoupon.max_uses) : null,
            expires_at: newCoupon.expires_at || null,
        });
        couponsList.value.unshift(res.coupon);
        Object.assign(newCoupon, { code: '' });
        toast.success('Coupon created');
    } catch (err) {
        toast.error('Failed to create coupon', err.message);
    }
};

const toggleCoupon = async (coupon) => {
    try {
        const res = await apiRequest(`/admin/sales/coupons/${coupon.id}/toggle`, 'PATCH');
        coupon.is_active = res.is_active;
    } catch (err) {
        toast.error('Failed to toggle coupon', err.message);
    }
};

const deleteCoupon = async (id) => {
    try {
        await apiRequest(`/admin/sales/coupons/${id}`, 'DELETE');
        couponsList.value = couponsList.value.filter((c) => c.id !== id);
        toast.success('Coupon deleted');
    } catch (err) {
        toast.error('Failed to delete coupon', err.message);
    }
};

// Order View / Edit / Delete dialogs
const viewingOrder = ref(null);
const editingOrder = ref(null);
const editOrderStatus = ref('paid');
const savingOrderEdit = ref(false);
const deletingOrder = ref(null);
const deletingOrderLoading = ref(false);

const openEditOrder = (order) => {
    editingOrder.value = order;
    editOrderStatus.value = order.status || 'paid';
};

const saveOrderEdit = async () => {
    if (!editingOrder.value) {
        return;
    }
    savingOrderEdit.value = true;
    try {
        await updatePaymentStatus(editingOrder.value, editOrderStatus.value);
        editingOrder.value = null;
    } finally {
        savingOrderEdit.value = false;
    }
};

const confirmDeleteOrder = async () => {
    if (!deletingOrder.value) {
        return;
    }
    deletingOrderLoading.value = true;
    try {
        await apiRequest(`/admin/sales/payments/${deletingOrder.value.id}`, 'DELETE');
        paymentsList.value = paymentsList.value.filter((p) => p.id !== deletingOrder.value.id);
        toast.success('Order deleted');
        deletingOrder.value = null;
    } catch (err) {
        toast.error('Failed to delete order', err.message);
    } finally {
        deletingOrderLoading.value = false;
    }
};

// Coupon Create / View / Edit / Delete dialogs
const creatingCoupon = ref(false);
const viewingCoupon = ref(null);
const editingCoupon = ref(null);
const editCouponActive = ref(true);
const savingCouponEdit = ref(false);
const deletingCoupon = ref(null);
const deletingCouponLoading = ref(false);
const adjustingCredits = ref(false);
const creatingCreditPack = ref(false);
const assigningMemberPlan = ref(false);

const openCreateCoupon = () => {
    editingCoupon.value = null;
    creatingCoupon.value = true;
    if (window.location.pathname !== '/admin/coupons/create') {
        window.history.pushState({}, '', '/admin/coupons/create');
    }
};

const closeCouponForm = () => {
    creatingCoupon.value = false;
    editingCoupon.value = null;
    if (window.location.pathname !== '/admin/coupons') {
        window.history.pushState({}, '', '/admin/coupons');
    }
};

const openEditCoupon = (coupon) => {
    creatingCoupon.value = false;
    editingCoupon.value = coupon;
    editCouponActive.value = Boolean(coupon.is_active);
    if (window.location.pathname !== `/admin/coupons/${coupon.id}/edit`) {
        window.history.pushState({}, '', `/admin/coupons/${coupon.id}/edit`);
    }
};

const saveCouponForm = async (payload) => {
    savingCouponEdit.value = true;
    try {
        if (editingCoupon.value) {
            const res = await apiRequest(`/admin/sales/coupons/${editingCoupon.value.id}`, 'PATCH', payload);
            const idx = couponsList.value.findIndex((c) => c.id === editingCoupon.value.id);
            if (idx !== -1) {
                couponsList.value[idx] = res.coupon;
            }
            toast.success('Coupon updated');
        } else {
            const res = await apiRequest('/admin/sales/coupons', 'POST', payload);
            couponsList.value.unshift(res.coupon);
            toast.success('Coupon created');
        }
        closeCouponForm();
    } catch (err) {
        toast.error(editingCoupon.value ? 'Failed to update coupon' : 'Failed to create coupon', err.message);
    } finally {
        savingCouponEdit.value = false;
    }
};

const saveCouponEdit = async () => {
    if (!editingCoupon.value) {
        return;
    }
    savingCouponEdit.value = true;
    try {
        if (Boolean(editingCoupon.value.is_active) !== editCouponActive.value) {
            await toggleCoupon(editingCoupon.value);
        }
        toast.success('Coupon updated');
        editingCoupon.value = null;
    } finally {
        savingCouponEdit.value = false;
    }
};

const confirmDeleteCoupon = async () => {
    if (!deletingCoupon.value) {
        return;
    }
    deletingCouponLoading.value = true;
    try {
        await deleteCoupon(deletingCoupon.value.id);
        deletingCoupon.value = null;
    } finally {
        deletingCouponLoading.value = false;
    }
};

const orderColumns = [
    { id: 'id', header: 'ID', accessorKey: 'id', sortable: true },
    { id: 'member', header: 'Member', accessorFn: (row) => row.user?.email || 'Guest', sortable: true },
    { id: 'item', header: 'Item', accessorFn: (row) => row.plan?.name || row.credit_pack?.name || 'Custom', sortable: true },
    { id: 'amount_cents', header: 'Amount', accessorKey: 'amount_cents', sortable: true },
    { id: 'status', header: 'Status', accessorKey: 'status', sortable: true },
];

const memberPlanColumns = [
    { id: 'member', header: 'Member', accessorFn: (row) => row.user?.email || '', sortable: true },
    { id: 'plan', header: 'Plan', accessorFn: (row) => row.plan?.name || '', sortable: true },
    { id: 'billing_cycle', header: 'Cycle', accessorKey: 'billing_cycle', sortable: true },
    { id: 'status', header: 'Status', accessorKey: 'status', sortable: true },
];

const planColumns = [
    { id: 'name', header: 'Name', accessorKey: 'name', sortable: true },
    { id: 'price_monthly_cents', header: 'Monthly', accessorKey: 'price_monthly_cents', sortable: true },
    { id: 'price_yearly_cents', header: 'Yearly', accessorKey: 'price_yearly_cents', sortable: true },
    { id: 'quotas', header: 'Quotas', accessorKey: 'jobs_per_day', sortable: true },
];

const creditPackColumns = [
    { id: 'name', header: 'Name', accessorKey: 'name', sortable: true },
    { id: 'credits', header: 'Credits', accessorKey: 'credits', sortable: true },
    { id: 'price_cents', header: 'Price', accessorKey: 'price_cents', sortable: true },
];

const creditLedgerColumns = [
    { id: 'member', header: 'Member', accessorFn: (row) => row.user?.email || '', sortable: true },
    { id: 'delta', header: 'Delta', accessorKey: 'delta', sortable: true },
    { id: 'balance_after', header: 'Balance After', accessorKey: 'balance_after', sortable: true },
    { id: 'reason', header: 'Reason', accessorKey: 'reason', sortable: true },
    { id: 'created_at', header: 'Date', accessorKey: 'created_at', sortable: true },
];

const couponColumns = [
    { id: 'code', header: 'Code', accessorKey: 'code', sortable: true },
    { id: 'discount', header: 'Discount', accessorKey: 'discount_value', sortable: true },
    { id: 'uses', header: 'Uses', accessorKey: 'used_count', sortable: true },
    { id: 'is_active', header: 'Active', accessorKey: 'is_active', sortable: true },
];

const creatingOrder = ref(false);
const orderProductSearch = ref('');
const orderDiscountCents = ref(0);

const selectedOrderProduct = computed(() => {
    if (newPayment.plan_id) {
        const plan = plansList.value.find((p) => String(p.id) === String(newPayment.plan_id));
        if (plan) {
            return { type: 'plan', name: plan.name, price_cents: Number(plan.price_monthly_cents || 0) };
        }
    }
    if (newPayment.credit_pack_id) {
        const pack = creditPacksList.value.find((cp) => String(cp.id) === String(newPayment.credit_pack_id));
        if (pack) {
            return { type: 'credit_pack', name: `${pack.name} (${pack.credits} cr)`, price_cents: Number(pack.price_cents || 0) };
        }
    }
    return null;
});

const orderSubtotalCents = computed(() => {
    if (selectedOrderProduct.value) {
        return selectedOrderProduct.value.price_cents;
    }
    return Number(newPayment.amount_cents || 0);
});

const orderTotalCents = computed(() => Math.max(0, orderSubtotalCents.value - Number(orderDiscountCents.value || 0)));

const selectOrderProduct = (value) => {
    if (value === 'none') {
        newPayment.plan_id = '';
        newPayment.credit_pack_id = '';
        return;
    }
    if (value.startsWith('plan:')) {
        newPayment.plan_id = value.replace('plan:', '');
        newPayment.credit_pack_id = '';
        const plan = plansList.value.find((p) => String(p.id) === newPayment.plan_id);
        if (plan) newPayment.amount_cents = Number(plan.price_monthly_cents || 0);
    } else if (value.startsWith('pack:')) {
        newPayment.credit_pack_id = value.replace('pack:', '');
        newPayment.plan_id = '';
        const pack = creditPacksList.value.find((cp) => String(cp.id) === newPayment.credit_pack_id);
        if (pack) newPayment.amount_cents = Number(pack.price_cents || 0);
    }
};

const recordPayment = async () => {
    try {
        const res = await apiRequest('/admin/sales/payments', 'POST', {
            user_id: newPayment.user_id ? Number(newPayment.user_id) : null,
            plan_id: newPayment.plan_id ? Number(newPayment.plan_id) : null,
            credit_pack_id: newPayment.credit_pack_id ? Number(newPayment.credit_pack_id) : null,
            amount_cents: creatingOrder.value ? orderTotalCents.value : Number(newPayment.amount_cents),
            currency: newPayment.currency,
            status: newPayment.status,
            provider: newPayment.provider,
            notes: newPayment.notes,
        });
        paymentsList.value.unshift(res.payment);
        creatingOrder.value = false;
        orderDiscountCents.value = 0;
        newPayment.plan_id = '';
        newPayment.credit_pack_id = '';
        newPayment.notes = '';
        toast.success('Order created');
    } catch (err) {
        toast.error('Failed to create order', err.message);
    }
};

const updatePaymentStatus = async (payment, status) => {
    try {
        const res = await apiRequest(`/admin/sales/payments/${payment.id}/status`, 'PATCH', { status });
        payment.status = res.status;
        toast.success('Payment status updated');
    } catch (err) {
        toast.error('Failed to update payment', err.message);
    }
};
</script>

<template>
    <!-- Sales: Orders -->
    <div v-if="activeTab === 'sales-payments'" class="space-y-6">
        <template v-if="!creatingOrder && !viewingOrder && !editingOrder">
            <PageHeader title="Orders">
                <template #actions>
                    <Button @click="creatingOrder = true">
                        Create Order
                    </Button>
                </template>
            </PageHeader>
        </template>

        <template v-else-if="creatingOrder">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm">
                    <button type="button" class="font-semibold text-foreground hover:underline" @click="creatingOrder = false">
                        Orders
                    </button>
                    <span class="text-muted-foreground">&gt;</span>
                    <span class="text-muted-foreground">Create Order</span>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" @click="creatingOrder = false">Cancel</Button>
                    <Button @click="recordPayment">Create Order</Button>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Products</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div class="flex gap-2">
                                <Input v-model="orderProductSearch" placeholder="Search products..." class="flex-1" />
                                <Select
                                    :model-value="newPayment.plan_id ? `plan:${newPayment.plan_id}` : newPayment.credit_pack_id ? `pack:${newPayment.credit_pack_id}` : 'none'"
                                    @update:model-value="selectOrderProduct"
                                >
                                    <SelectTrigger class="w-[220px]">
                                        <SelectValue placeholder="Browse" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">None</SelectItem>
                                        <SelectItem v-for="p in plansList" :key="`plan-${p.id}`" :value="`plan:${p.id}`">
                                            {{ p.name }} ({{ formatMoney(p.price_monthly_cents) }})
                                        </SelectItem>
                                        <SelectItem v-for="cp in creditPacksList" :key="`pack-${cp.id}`" :value="`pack:${cp.id}`">
                                            {{ cp.name }} ({{ cp.credits }} cr - {{ formatMoney(cp.price_cents) }})
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div v-if="selectedOrderProduct" class="flex items-center justify-between rounded-lg border border-border px-3 py-2 text-sm">
                                <span class="font-medium">{{ selectedOrderProduct.name }}</span>
                                <span>{{ formatMoney(selectedOrderProduct.price_cents) }}</span>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Payment</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="rounded-lg border border-border divide-y divide-border text-sm">
                                <div class="flex items-center justify-between px-4 py-2.5">
                                    <span class="text-muted-foreground">Subtotal</span>
                                    <span>{{ formatMoney(orderSubtotalCents) }}</span>
                                </div>
                                <div class="flex items-center justify-between px-4 py-2.5 gap-4">
                                    <span class="text-muted-foreground">Add Discount (cents)</span>
                                    <Input v-model="orderDiscountCents" type="number" min="0" class="w-32 h-8 text-right" />
                                </div>
                                <div class="flex items-center justify-between px-4 py-2.5 font-semibold">
                                    <span>Total</span>
                                    <span>{{ formatMoney(orderTotalCents) }}</span>
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-3">
                                <FormField label="Payment Status">
                                    <Select v-model="newPayment.status">
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="paid">Paid</SelectItem>
                                            <SelectItem value="pending">Pending</SelectItem>
                                            <SelectItem value="failed">Failed</SelectItem>
                                            <SelectItem value="refunded">Refunded</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </FormField>
                                <FormField label="Provider">
                                    <Select v-model="newPayment.provider">
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="manual">manual</SelectItem>
                                            <SelectItem value="stripe">stripe</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </FormField>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Customer Information</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Select
                                :model-value="newPayment.user_id ? String(newPayment.user_id) : 'none'"
                                @update:model-value="(v) => (newPayment.user_id = v === 'none' ? '' : v)"
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Search or select a customer" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">Guest / None</SelectItem>
                                    <SelectItem v-for="u in userRows" :key="u.id" :value="String(u.id)">{{ u.name }} ({{ u.email }})</SelectItem>
                                </SelectContent>
                            </Select>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Labels</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Input v-model="newPayment.notes" placeholder="Order label or internal note..." />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <DataTable
            v-if="!creatingOrder && !viewingOrder && !editingOrder"
            :rows="paymentsList"
            :columns="orderColumns"
            :filters="[
                {
                    key: 'status',
                    label: 'Status',
                    options: [
                        { label: 'Paid', value: 'paid' },
                        { label: 'Pending', value: 'pending' },
                        { label: 'Failed', value: 'failed' },
                        { label: 'Refunded', value: 'refunded' },
                    ],
                },
            ]"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search orders by member, item, or status..."
            empty-title="No orders recorded yet"
        >
            <template #cell-id="{ row }">
                <span class="font-mono text-xs text-muted-foreground">#{{ row.id }}</span>
            </template>
            <template #cell-member="{ row }">
                <EntityCell
                    variant="user"
                    :title="row.user?.name || row.user?.email || 'Guest'"
                    :meta="`#${row.id}`"
                    :subtitle="row.user?.email || 'Guest checkout'"
                    :avatar-url="row.user?.avatar_url || row.user?.avatarUrl"
                />
            </template>
            <template #cell-item="{ row }">
                <span class="text-sm">{{ row.plan?.name || row.credit_pack?.name || 'Custom' }}</span>
            </template>
            <template #cell-amount_cents="{ row }">
                <span class="text-sm font-medium">{{ formatCurrency(row.amount_cents / 100, row.currency || 'USD') }}</span>
            </template>
            <template #cell-status="{ row }">
                <Badge
                    :variant="row.status === 'paid' ? 'success' : (row.status === 'pending' ? 'warning' : (row.status === 'refunded' ? 'info' : 'destructive'))"
                    class="capitalize"
                >
                    {{ row.status }}
                </Badge>
            </template>
            <template #actions="{ row }">
                <ActionMenu
                    variant="dots"
                    :items="[
                        { label: 'View', icon: Eye, onSelect: () => { viewingOrder = row; } },
                        { label: 'Edit', icon: Pencil, onSelect: () => openEditOrder(row) },
                        { label: 'Delete', icon: Trash2, destructive: true, onSelect: () => { deletingOrder = row; } },
                    ]"
                />
            </template>
        </DataTable>

        <!-- View Order Page -->
        <template v-if="viewingOrder">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm">
                    <button type="button" class="font-semibold text-foreground hover:underline" @click="viewingOrder = null">
                        Orders
                    </button>
                    <span class="text-muted-foreground">&gt;</span>
                    <span class="text-muted-foreground">Order #{{ viewingOrder.id }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" @click="viewingOrder = null">Back</Button>
                    <Button @click="() => { const o = viewingOrder; viewingOrder = null; openEditOrder(o); }">Edit Order</Button>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Order Summary</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Item</span>
                                <span class="font-medium">{{ viewingOrder.plan?.name || viewingOrder.credit_pack?.name || 'Custom' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Amount</span>
                                <span class="font-semibold">{{ formatCurrency(viewingOrder.amount_cents / 100, viewingOrder.currency || 'USD') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Provider</span>
                                <span class="font-medium uppercase">{{ viewingOrder.provider || '—' }}</span>
                            </div>
                            <div v-if="viewingOrder.created_at" class="flex justify-between">
                                <span class="text-muted-foreground">Created</span>
                                <span>{{ formatDate(viewingOrder.created_at) }}</span>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Customer & Status</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Member</span>
                                <span class="font-medium">{{ viewingOrder.user?.email || 'Guest' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-muted-foreground">Status</span>
                                <StatusBadge
                                    :status="viewingOrder.status === 'paid' ? 'success' : (viewingOrder.status === 'pending' ? 'warning' : 'error')"
                                    :label="viewingOrder.status"
                                />
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <!-- Edit Order Page -->
        <template v-else-if="editingOrder">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm">
                    <button type="button" class="font-semibold text-foreground hover:underline" @click="editingOrder = null">
                        Orders
                    </button>
                    <span class="text-muted-foreground">&gt;</span>
                    <span class="text-muted-foreground">Edit Order #{{ editingOrder.id }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" @click="editingOrder = null">Cancel</Button>
                    <Button :loading="savingOrderEdit" @click="saveOrderEdit">Save Changes</Button>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Payment Status</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FormField label="Payment Status">
                                <Select v-model="editOrderStatus">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="pending">pending</SelectItem>
                                        <SelectItem value="paid">paid</SelectItem>
                                        <SelectItem value="refunded">refunded</SelectItem>
                                        <SelectItem value="failed">failed</SelectItem>
                                    </SelectContent>
                                </Select>
                            </FormField>
                        </CardContent>
                    </Card>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Order Info</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Member</span>
                                <span class="font-medium">{{ editingOrder.user?.email || 'Guest' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Amount</span>
                                <span class="font-medium">{{ formatCurrency(editingOrder.amount_cents / 100, editingOrder.currency || 'USD') }}</span>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <!-- Delete Order ConfirmDialog -->
        <ConfirmDialog
            :open="Boolean(deletingOrder)"
            title="Delete Order"
            :description="`Are you sure you want to delete order #${deletingOrder?.id}? This action cannot be undone.`"
            confirm-label="Delete"
            variant="destructive"
            :loading="deletingOrderLoading"
            @update:open="(v) => { if (!v) deletingOrder = null; }"
            @confirm="confirmDeleteOrder"
        />
    </div>

    <!-- Sales: Member Plans -->
    <div v-if="activeTab === 'sales-member-plans'" class="space-y-6">
        <PageHeader title="Subscriptions">
            <template #actions>
                <Button @click="assigningMemberPlan = true">Assign Plan</Button>
            </template>
        </PageHeader>

        <DataTable
            :rows="memberPlansList"
            :columns="memberPlanColumns"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search subscriptions..."
            empty-title="No subscriptions assigned yet"
        >
            <template #cell-member="{ row }">
                <EntityCell
                    variant="user"
                    :title="row.user?.name || row.user?.email || 'User'"
                    :meta="row.user?.id ? `#${row.user.id}` : undefined"
                    :subtitle="row.user?.email"
                    :avatar-url="row.user?.avatar_url || row.user?.avatarUrl"
                />
            </template>
            <template #cell-plan="{ row }">
                <span class="font-medium">{{ row.plan?.name }}</span>
            </template>
            <template #cell-billing_cycle="{ row }">
                <span class="text-xs capitalize">{{ row.billing_cycle }}</span>
            </template>
            <template #cell-status="{ row }">
                <Badge :variant="row.status === 'active' ? 'success' : (row.status === 'trialing' ? 'warning' : 'info')" class="capitalize">
                    {{ row.status }}
                </Badge>
            </template>
            <template #actions="{ row }">
                <Select :model-value="row.status" @update:model-value="(v) => updateMemberPlanStatus(row, v)">
                    <SelectTrigger class="h-8 w-28 text-xs">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="active">active</SelectItem>
                        <SelectItem value="trialing">trialing</SelectItem>
                        <SelectItem value="canceled">canceled</SelectItem>
                        <SelectItem value="expired">expired</SelectItem>
                    </SelectContent>
                </Select>
            </template>
        </DataTable>

        <Dialog :open="assigningMemberPlan" @update:open="(v) => { assigningMemberPlan = v; }">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Assign Plan to Member</DialogTitle>
                    <DialogDescription>Grant immediate subscription access.</DialogDescription>
                </DialogHeader>
                <div class="grid sm:grid-cols-2 gap-3 py-2">
                    <FormField label="Member">
                        <Select
                            :model-value="newMemberPlan.user_id ? String(newMemberPlan.user_id) : undefined"
                            @update:model-value="(v) => (newMemberPlan.user_id = v)"
                        >
                            <SelectTrigger>
                                <SelectValue placeholder="Select user..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="u in userRows" :key="u.id" :value="String(u.id)">{{ u.name }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField label="Plan">
                        <Select
                            :model-value="newMemberPlan.plan_id ? String(newMemberPlan.plan_id) : undefined"
                            @update:model-value="(v) => (newMemberPlan.plan_id = v)"
                        >
                            <SelectTrigger>
                                <SelectValue placeholder="Select plan..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="p in plansList" :key="p.id" :value="String(p.id)">{{ p.name }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField label="Cycle">
                        <Select v-model="newMemberPlan.billing_cycle">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="monthly">monthly</SelectItem>
                                <SelectItem value="yearly">yearly</SelectItem>
                                <SelectItem value="lifetime">lifetime</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <FormField label="Status">
                        <Select v-model="newMemberPlan.status">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">active</SelectItem>
                                <SelectItem value="trialing">trialing</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="assigningMemberPlan = false">Cancel</Button>
                    <Button :disabled="!newMemberPlan.user_id || !newMemberPlan.plan_id" @click="async () => { await assignMemberPlan(); assigningMemberPlan = false; }">
                        Assign Plan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>

    <!-- Sales: Plans -->
    <div v-if="activeTab === 'sales-plans'" class="space-y-6">
        <template v-if="!creatingPlan && !editingPlan">
            <PageHeader title="Plans">
                <template #actions>
                    <Button @click="openCreatePlan">
                        Create Plan
                    </Button>
                </template>
            </PageHeader>

            <DataTable
                :rows="plansList"
                :columns="[
                    { id: 'name', header: 'Plan', accessorKey: 'name', sortable: true },
                    { id: 'price_monthly_cents', header: 'Monthly', accessorKey: 'price_monthly_cents', sortable: true },
                    { id: 'price_yearly_cents', header: 'Yearly', accessorKey: 'price_yearly_cents', sortable: true },
                    { id: 'quotas', header: 'Limits', accessorKey: 'jobs_per_day', sortable: true },
                    { id: 'is_active', header: 'Status', accessorKey: 'is_active', sortable: true },
                ]"
                :filters="[
                    {
                        key: 'is_active',
                        label: 'Status',
                        options: [
                            { label: 'Active', value: 'true' },
                            { label: 'Inactive', value: 'false' },
                        ],
                    },
                ]"
                :get-row-id="(row) => String(row.id)"
                search-placeholder="Search plans by name or slug..."
                empty-title="No plans created yet"
            >
                <template #cell-name="{ row }">
                    <div class="flex items-center gap-2">
                        <div>
                            <p class="font-medium leading-tight">{{ row.name }}</p>
                            <p class="text-xs text-muted-foreground">{{ row.slug }}</p>
                        </div>
                        <Badge v-if="row.is_featured" variant="default">Featured</Badge>
                    </div>
                </template>
                <template #cell-price_monthly_cents="{ row }">
                    <span class="text-sm font-medium">{{ formatCurrency(row.price_monthly_cents / 100, row.currency || 'USD') }}</span>
                </template>
                <template #cell-price_yearly_cents="{ row }">
                    <span class="text-sm">{{ formatCurrency(row.price_yearly_cents / 100, row.currency || 'USD') }}</span>
                </template>
                <template #cell-quotas="{ row }">
                    <span class="text-xs text-muted-foreground">{{ row.jobs_per_day }}/day &middot; {{ row.max_file_size_mb }}MB &middot; {{ row.max_files_per_job }} files</span>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :variant="row.is_active ? 'success' : 'info'">
                        {{ row.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </template>
                <template #actions="{ row }">
                    <ActionMenu
                        variant="dots"
                        :items="[
                            { label: 'Edit', icon: Pencil, onSelect: () => openEditPlan(row) },
                            { label: 'Delete', icon: Trash2, destructive: true, onSelect: () => { deletingPlan = row; } },
                        ]"
                    />
                </template>
            </DataTable>
        </template>

        <PlanFormPage
            v-else
            :plan="editingPlan"
            :saving="savingPlan"
            @cancel="closePlanForm"
            @save="savePlanForm"
        />

        <ConfirmDialog
            :open="Boolean(deletingPlan)"
            title="Delete Plan"
            :description="`Are you sure you want to delete plan ${deletingPlan?.name}? This action cannot be undone.`"
            confirm-label="Delete"
            variant="destructive"
            :loading="deletingPlanLoading"
            @update:open="(v) => { if (!v) deletingPlan = null; }"
            @confirm="confirmDeletePlan"
        />
    </div>

    <!-- Sales: Credit Packs -->
    <div v-if="activeTab === 'sales-credit-packs'" class="space-y-6">
        <PageHeader title="Credit Packs">
            <template #actions>
                <Button @click="creatingCreditPack = true">Add Credit Pack</Button>
            </template>
        </PageHeader>

        <DataTable
            :rows="creditPacksList"
            :columns="creditPackColumns"
            :filters="[
                {
                    key: 'is_active',
                    label: 'Status',
                    options: [
                        { label: 'Active', value: 'true' },
                        { label: 'Inactive', value: 'false' },
                    ],
                },
            ]"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search credit packs by name..."
            empty-title="No credit packs yet"
        >
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
            </template>
            <template #cell-credits="{ row }">
                <span class="text-xs">{{ row.credits }}</span>
            </template>
            <template #cell-price_cents="{ row }">
                <span class="text-xs">{{ formatCurrency(row.price_cents / 100, row.currency || 'USD') }}</span>
            </template>
            <template #actions="{ row }">
                <Button variant="ghost" size="sm" @click="deleteCreditPack(row.id)">
                    <Trash2 class="text-destructive" />
                </Button>
            </template>
        </DataTable>

        <Dialog :open="creatingCreditPack" @update:open="(v) => { creatingCreditPack = v; }">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Add Credit Pack</DialogTitle>
                    <DialogDescription>Define credit amount and price.</DialogDescription>
                </DialogHeader>
                <div class="grid sm:grid-cols-2 gap-3 py-2">
                    <FormField label="Pack Name"><Input v-model="newCreditPack.name" placeholder="100 Credits" /></FormField>
                    <FormField label="Credits"><Input v-model="newCreditPack.credits" type="number" min="1" /></FormField>
                    <FormField label="Price (cents)"><Input v-model="newCreditPack.price_cents" type="number" min="0" /></FormField>
                    <FormField label="Currency"><Input v-model="newCreditPack.currency" maxlength="3" /></FormField>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="creatingCreditPack = false">Cancel</Button>
                    <Button :disabled="!newCreditPack.name" @click="async () => { await createCreditPack(); creatingCreditPack = false; }">
                        Add Pack
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>

    <!-- Sales: Credit Ledger -->
    <div v-if="activeTab === 'sales-credit-ledger'" class="space-y-6">
        <PageHeader title="Credit History">
            <template #actions>
                <Button @click="adjustingCredits = true">Adjust Credits</Button>
            </template>
        </PageHeader>

        <DataTable
            :rows="creditLedgersList"
            :columns="creditLedgerColumns"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search credit history..."
            empty-title="No ledger entries yet"
        >
            <template #cell-member="{ row }">
                <EntityCell
                    variant="user"
                    :title="row.user?.name || row.user?.email || 'User'"
                    :meta="row.user?.id ? `#${row.user.id}` : undefined"
                    :subtitle="row.user?.email"
                    :avatar-url="row.user?.avatar_url || row.user?.avatarUrl"
                />
            </template>
            <template #cell-delta="{ row }">
                <Badge :variant="row.delta >= 0 ? 'success' : 'destructive'">
                    {{ row.delta >= 0 ? '+' : '' }}{{ row.delta }}
                </Badge>
            </template>
            <template #cell-balance_after="{ row }">
                <span class="text-xs">{{ row.balance_after }}</span>
            </template>
            <template #cell-reason="{ row }">
                <span class="text-xs">{{ row.reason }}</span>
            </template>
            <template #cell-created_at="{ row }">
                <span class="text-xs text-muted-foreground">{{ row.created_at }}</span>
            </template>
        </DataTable>

        <Dialog :open="adjustingCredits" @update:open="(v) => { adjustingCredits = v; }">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Adjust Member Credits</DialogTitle>
                    <DialogDescription>Atomically updates user balance and appends a ledger entry.</DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-2">
                    <FormField label="Member">
                        <Select
                            :model-value="newCreditAdjust.user_id ? String(newCreditAdjust.user_id) : undefined"
                            @update:model-value="(v) => (newCreditAdjust.user_id = v)"
                        >
                            <SelectTrigger>
                                <SelectValue placeholder="Select user..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="u in userRows" :key="u.id" :value="String(u.id)">{{ u.name }} ({{ u.credits }} cr)</SelectItem>
                            </SelectContent>
                        </Select>
                    </FormField>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <FormField label="Delta (+/-)"><Input v-model="newCreditAdjust.delta" type="number" /></FormField>
                        <FormField label="Reason"><Input v-model="newCreditAdjust.reason" /></FormField>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="adjustingCredits = false">Cancel</Button>
                    <Button :disabled="!newCreditAdjust.user_id || !newCreditAdjust.delta" @click="async () => { await adjustCredits(); adjustingCredits = false; }">
                        Apply Adjustment
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>

    <!-- Sales: Coupons -->
    <div v-if="activeTab === 'sales-coupons'" class="space-y-6">
        <template v-if="!creatingCoupon && !viewingCoupon && !editingCoupon">
            <PageHeader title="Coupons">
                <template #actions>
                    <Button @click="openCreateCoupon">
                        Create Coupon
                    </Button>
                </template>
            </PageHeader>

            <DataTable
                :rows="couponsList"
                :columns="couponColumns"
                :filters="[
                    {
                        key: 'is_active',
                        label: 'Status',
                        options: [
                            { label: 'Active', value: 'true' },
                            { label: 'Inactive', value: 'false' },
                        ],
                    },
                    {
                        key: 'discount_type',
                        label: 'Type',
                        options: [
                            { label: 'Percent', value: 'percent' },
                            { label: 'Fixed', value: 'fixed' },
                        ],
                    },
                ]"
                :get-row-id="(row) => String(row.id)"
                search-placeholder="Search coupons by code..."
                empty-title="No coupons created yet"
            >
                <template #cell-code="{ row }">
                    <span class="font-mono font-semibold">{{ row.code }}</span>
                </template>
                <template #cell-discount="{ row }">
                    <Badge variant="outline">
                        {{ row.discount_type === 'percent' ? `${row.discount_value}%` : `${row.discount_value} cents` }}
                    </Badge>
                </template>
                <template #cell-uses="{ row }">
                    <span class="text-xs text-muted-foreground">{{ row.used_count }} / {{ row.max_uses || '∞' }}</span>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :variant="row.is_active ? 'success' : 'info'">
                        {{ row.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </template>
                <template #actions="{ row }">
                    <ActionMenu
                        variant="dots"
                        :items="[
                            { label: 'View', icon: Eye, onSelect: () => { viewingCoupon = row; } },
                            { label: 'Edit', icon: Pencil, onSelect: () => openEditCoupon(row) },
                            { label: 'Delete', icon: Trash2, destructive: true, onSelect: () => { deletingCoupon = row; } },
                        ]"
                    />
                </template>
            </DataTable>
        </template>

        <!-- Create / Edit Coupon Page -->
        <CouponFormPage
            v-else-if="creatingCoupon || editingCoupon"
            :coupon="editingCoupon"
            :saving="savingCouponEdit"
            @cancel="closeCouponForm"
            @save="saveCouponForm"
        />

        <!-- View Coupon Page -->
        <template v-else-if="viewingCoupon">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm">
                    <button type="button" class="font-semibold text-foreground hover:underline" @click="viewingCoupon = null">
                        Coupons
                    </button>
                    <span class="text-muted-foreground">&gt;</span>
                    <span class="text-muted-foreground">{{ viewingCoupon.code }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" @click="viewingCoupon = null">Back</Button>
                    <Button @click="() => { const c = viewingCoupon; viewingCoupon = null; openEditCoupon(c); }">Edit Coupon</Button>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Coupon Details</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Code</span>
                                <span class="font-semibold">{{ viewingCoupon.code }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Discount</span>
                                <span class="font-medium">{{ viewingCoupon.discount_type === 'percent' ? `${viewingCoupon.discount_value}%` : `${viewingCoupon.discount_value} cents` }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Uses</span>
                                <span>{{ viewingCoupon.used_count }} / {{ viewingCoupon.max_uses || '∞' }}</span>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Status</CardTitle>
                        </CardHeader>
                        <CardContent class="flex items-center justify-between text-sm">
                            <span class="text-muted-foreground">Active</span>
                            <Badge :variant="viewingCoupon.is_active ? 'success' : 'info'">
                                {{ viewingCoupon.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <!-- Delete Coupon ConfirmDialog -->
        <ConfirmDialog
            :open="Boolean(deletingCoupon)"
            title="Delete Coupon"
            :description="`Are you sure you want to delete coupon ${deletingCoupon?.code}? This action cannot be undone.`"
            confirm-label="Delete"
            variant="destructive"
            :loading="deletingCouponLoading"
            @update:open="(v) => { if (!v) deletingCoupon = null; }"
            @confirm="confirmDeleteCoupon"
        />
    </div>
</template>
