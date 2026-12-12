<script setup>
import { reactive, ref } from 'vue';
import {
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
import { CheckCircle2, Plus, Trash2 } from '@lucide/vue';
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
const regionalPricesList = ref((props.sales?.regionalPrices || []).map((r) => ({ ...r })));
const taxRatesList = ref((props.sales?.taxRates || []).map((t) => ({ ...t })));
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
const newRegionalPrice = reactive({ plan_id: '', country_code: 'IN', currency: 'INR', price_monthly_cents: 49900, price_yearly_cents: 499000 });
const newTaxRate = reactive({ name: 'GST', country_code: 'IN', rate_percent: 18, is_inclusive: false, is_active: true });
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

const deletePlan = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/plans/${id}`, 'DELETE');
        plansList.value.splice(idx, 1);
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

const deleteCreditPack = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/credit-packs/${id}`, 'DELETE');
        creditPacksList.value.splice(idx, 1);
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

const deleteCoupon = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/coupons/${id}`, 'DELETE');
        couponsList.value.splice(idx, 1);
        toast.success('Coupon deleted');
    } catch (err) {
        toast.error('Failed to delete coupon', err.message);
    }
};

const createRegionalPrice = async () => {
    try {
        const res = await apiRequest('/admin/sales/regional-prices', 'POST', {
            ...newRegionalPrice,
            plan_id: Number(newRegionalPrice.plan_id),
            price_monthly_cents: Number(newRegionalPrice.price_monthly_cents),
            price_yearly_cents: Number(newRegionalPrice.price_yearly_cents),
        });
        regionalPricesList.value.unshift(res.regional);
        toast.success('Regional price saved');
    } catch (err) {
        toast.error('Failed to save regional price', err.message);
    }
};

const deleteRegionalPrice = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/regional-prices/${id}`, 'DELETE');
        regionalPricesList.value.splice(idx, 1);
    } catch (err) {
        toast.error('Failed to delete regional price', err.message);
    }
};

const createTaxRate = async () => {
    try {
        const res = await apiRequest('/admin/sales/taxes', 'POST', {
            ...newTaxRate,
            rate_percent: Number(newTaxRate.rate_percent),
        });
        taxRatesList.value.unshift(res.tax);
        toast.success('Tax rate added');
    } catch (err) {
        toast.error('Failed to add tax rate', err.message);
    }
};

const deleteTaxRate = async (id, idx) => {
    try {
        await apiRequest(`/admin/sales/taxes/${id}`, 'DELETE');
        taxRatesList.value.splice(idx, 1);
    } catch (err) {
        toast.error('Failed to delete tax rate', err.message);
    }
};

const recordPayment = async () => {
    try {
        const res = await apiRequest('/admin/sales/payments', 'POST', {
            user_id: newPayment.user_id ? Number(newPayment.user_id) : null,
            plan_id: newPayment.plan_id ? Number(newPayment.plan_id) : null,
            credit_pack_id: newPayment.credit_pack_id ? Number(newPayment.credit_pack_id) : null,
            amount_cents: Number(newPayment.amount_cents),
            currency: newPayment.currency,
            status: newPayment.status,
            provider: newPayment.provider,
            notes: newPayment.notes,
        });
        paymentsList.value.unshift(res.payment);
        toast.success('Payment recorded');
    } catch (err) {
        toast.error('Failed to record payment', err.message);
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
    <!-- Sales: Payments -->
    <div v-if="activeTab === 'sales-payments'" class="space-y-6">
        <PageHeader title="Payments" description="Track Stripe and manual payments. Marking a payment as paid fulfills its plan or credit pack." />

        <FormSection title="Record Payment" description="Create a manual or offline payment record.">
            <div class="grid sm:grid-cols-3 gap-3">
                <FormField label="Member">
                    <select v-model="newPayment.user_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">Guest / None</option>
                        <option v-for="u in userRows" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
                    </select>
                </FormField>
                <FormField label="Plan (optional)">
                    <select v-model="newPayment.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </FormField>
                <FormField label="Credit Pack (optional)">
                    <select v-model="newPayment.credit_pack_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option v-for="cp in creditPacksList" :key="cp.id" :value="cp.id">{{ cp.name }} ({{ cp.credits }} cr)</option>
                    </select>
                </FormField>
            </div>
            <div class="grid sm:grid-cols-4 gap-3">
                <FormField label="Amount (cents)">
                    <Input v-model="newPayment.amount_cents" type="number" min="0" />
                </FormField>
                <FormField label="Currency">
                    <Input v-model="newPayment.currency" maxlength="3" />
                </FormField>
                <FormField label="Status">
                    <select v-model="newPayment.status" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="paid">paid</option>
                        <option value="pending">pending</option>
                        <option value="failed">failed</option>
                        <option value="refunded">refunded</option>
                    </select>
                </FormField>
                <FormField label="Provider">
                    <select v-model="newPayment.provider" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="manual">manual</option>
                        <option value="stripe">stripe</option>
                    </select>
                </FormField>
            </div>
            <div class="flex justify-end">
                <Button @click="recordPayment"><Plus class="w-4 h-4 mr-1.5" />Record Payment</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">ID</th>
                            <th class="py-2 pr-4">Member</th>
                            <th class="py-2 pr-4">Item</th>
                            <th class="py-2 pr-4">Amount</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 text-right">Update</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="pay in paymentsList" :key="pay.id">
                            <td class="py-2.5 pr-4 font-mono text-xs">#{{ pay.id }}</td>
                            <td class="py-2.5 pr-4">{{ pay.user?.email || 'Guest' }}</td>
                            <td class="py-2.5 pr-4 text-xs">{{ pay.plan?.name || pay.credit_pack?.name || 'Custom' }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ (pay.amount_cents / 100).toFixed(2) }} {{ pay.currency }}</td>
                            <td class="py-2.5 pr-4">
                                <StatusBadge :status="pay.status === 'paid' ? 'success' : (pay.status === 'pending' ? 'warning' : 'error')" :label="pay.status" />
                            </td>
                            <td class="py-2.5 text-right">
                                <select :value="pay.status" @change="updatePaymentStatus(pay, $event.target.value)" class="rounded-md border border-input bg-background px-2 py-1 text-xs">
                                    <option value="pending">pending</option>
                                    <option value="paid">paid</option>
                                    <option value="refunded">refunded</option>
                                    <option value="failed">failed</option>
                                </select>
                            </td>
                        </tr>
                        <tr v-if="paymentsList.length === 0">
                            <td colspan="6" class="py-6 text-center text-muted-foreground">No payments recorded yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Member Plans -->
    <div v-if="activeTab === 'sales-member-plans'" class="space-y-6">
        <PageHeader title="Member Plans" description="Assign and manage active subscriptions for members." />

        <FormSection title="Assign Plan to Member" description="Grant immediate subscription access.">
            <div class="grid sm:grid-cols-4 gap-3">
                <FormField label="Member">
                    <select v-model="newMemberPlan.user_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">Select user...</option>
                        <option v-for="u in userRows" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                </FormField>
                <FormField label="Plan">
                    <select v-model="newMemberPlan.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">Select plan...</option>
                        <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </FormField>
                <FormField label="Cycle">
                    <select v-model="newMemberPlan.billing_cycle" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="monthly">monthly</option>
                        <option value="yearly">yearly</option>
                        <option value="lifetime">lifetime</option>
                    </select>
                </FormField>
                <FormField label="Status">
                    <select v-model="newMemberPlan.status" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="active">active</option>
                        <option value="trialing">trialing</option>
                    </select>
                </FormField>
            </div>
            <div class="flex justify-end">
                <Button :disabled="!newMemberPlan.user_id || !newMemberPlan.plan_id" @click="assignMemberPlan">Assign Plan</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Member</th>
                            <th class="py-2 pr-4">Plan</th>
                            <th class="py-2 pr-4">Cycle</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="mp in memberPlansList" :key="mp.id">
                            <td class="py-2.5 pr-4">{{ mp.user?.email }}</td>
                            <td class="py-2.5 pr-4 font-medium">{{ mp.plan?.name }}</td>
                            <td class="py-2.5 pr-4 text-xs">{{ mp.billing_cycle }}</td>
                            <td class="py-2.5 pr-4"><StatusBadge :status="mp.status === 'active' ? 'success' : 'warning'" :label="mp.status" /></td>
                            <td class="py-2.5 text-right">
                                <select :value="mp.status" @change="updateMemberPlanStatus(mp, $event.target.value)" class="rounded-md border border-input bg-background px-2 py-1 text-xs">
                                    <option value="active">active</option>
                                    <option value="trialing">trialing</option>
                                    <option value="canceled">canceled</option>
                                    <option value="expired">expired</option>
                                </select>
                            </td>
                        </tr>
                        <tr v-if="memberPlansList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No member plans assigned yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Plans -->
    <div v-if="activeTab === 'sales-plans'" class="space-y-6">
        <PageHeader title="Plans" description="Create and manage subscription tiers, quotas, and Stripe price IDs." />

        <FormSection title="Create Plan" description="Define pricing and daily processing limits.">
            <div class="grid sm:grid-cols-3 gap-3">
                <FormField label="Name"><Input v-model="newPlan.name" placeholder="Pro" /></FormField>
                <FormField label="Monthly (cents)"><Input v-model="newPlan.price_monthly_cents" type="number" /></FormField>
                <FormField label="Yearly (cents)"><Input v-model="newPlan.price_yearly_cents" type="number" /></FormField>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <FormField label="Jobs / Day"><Input v-model="newPlan.jobs_per_day" type="number" /></FormField>
                <FormField label="Max File (MB)"><Input v-model="newPlan.max_file_size_mb" type="number" /></FormField>
                <FormField label="Max Files / Job"><Input v-model="newPlan.max_files_per_job" type="number" /></FormField>
            </div>
            <div class="flex justify-end">
                <Button :disabled="!newPlan.name" @click="createPlan"><Plus class="w-4 h-4 mr-1.5" />Create Plan</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Monthly</th>
                            <th class="py-2 pr-4">Yearly</th>
                            <th class="py-2 pr-4">Quotas</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(p, idx) in plansList" :key="p.id">
                            <td class="py-2.5 pr-4 font-medium">{{ p.name }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ (p.price_monthly_cents / 100).toFixed(2) }} {{ p.currency }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ (p.price_yearly_cents / 100).toFixed(2) }} {{ p.currency }}</td>
                            <td class="py-2.5 pr-4 text-xs">{{ p.jobs_per_day }}/day &middot; {{ p.max_file_size_mb }}MB</td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deletePlan(p.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                            </td>
                        </tr>
                        <tr v-if="plansList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No plans created yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Credit Packs -->
    <div v-if="activeTab === 'sales-credit-packs'" class="space-y-6">
        <PageHeader title="Credit Packs" description="Sell one-time pay-as-you-go credit bundles." />

        <FormSection title="Add Credit Pack" description="Define credit amount and price.">
            <div class="grid sm:grid-cols-4 gap-3">
                <FormField label="Pack Name"><Input v-model="newCreditPack.name" placeholder="100 Credits" /></FormField>
                <FormField label="Credits"><Input v-model="newCreditPack.credits" type="number" min="1" /></FormField>
                <FormField label="Price (cents)"><Input v-model="newCreditPack.price_cents" type="number" min="0" /></FormField>
                <FormField label="Currency"><Input v-model="newCreditPack.currency" maxlength="3" /></FormField>
            </div>
            <div class="flex justify-end">
                <Button :disabled="!newCreditPack.name" @click="createCreditPack"><Plus class="w-4 h-4 mr-1.5" />Add Pack</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Credits</th>
                            <th class="py-2 pr-4">Price</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(cp, idx) in creditPacksList" :key="cp.id">
                            <td class="py-2.5 pr-4 font-medium">{{ cp.name }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ cp.credits }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ (cp.price_cents / 100).toFixed(2) }} {{ cp.currency }}</td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deleteCreditPack(cp.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                            </td>
                        </tr>
                        <tr v-if="creditPacksList.length === 0">
                            <td colspan="4" class="py-6 text-center text-muted-foreground">No credit packs yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Credit Ledger -->
    <div v-if="activeTab === 'sales-credit-ledger'" class="space-y-6">
        <PageHeader title="Credit Ledger" description="Audit trail of credit grants, deductions, and manual adjustments." />

        <FormSection title="Adjust Member Credits" description="Atomically updates user balance and appends a ledger entry.">
            <div class="grid sm:grid-cols-3 gap-3">
                <FormField label="Member">
                    <select v-model="newCreditAdjust.user_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">Select user...</option>
                        <option v-for="u in userRows" :key="u.id" :value="u.id">{{ u.name }} ({{ u.credits }} cr)</option>
                    </select>
                </FormField>
                <FormField label="Delta (+/-)"><Input v-model="newCreditAdjust.delta" type="number" /></FormField>
                <FormField label="Reason"><Input v-model="newCreditAdjust.reason" /></FormField>
            </div>
            <div class="flex justify-end">
                <Button :disabled="!newCreditAdjust.user_id || !newCreditAdjust.delta" @click="adjustCredits">Apply Adjustment</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Member</th>
                            <th class="py-2 pr-4">Delta</th>
                            <th class="py-2 pr-4">Balance After</th>
                            <th class="py-2 pr-4">Reason</th>
                            <th class="py-2">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="entry in creditLedgersList" :key="entry.id">
                            <td class="py-2.5 pr-4">{{ entry.user?.email }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs" :class="entry.delta >= 0 ? 'text-emerald-600' : 'text-red-600'">
                                {{ entry.delta >= 0 ? '+' : '' }}{{ entry.delta }}
                            </td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ entry.balance_after }}</td>
                            <td class="py-2.5 pr-4 text-xs">{{ entry.reason }}</td>
                            <td class="py-2.5 text-xs text-muted-foreground">{{ entry.created_at }}</td>
                        </tr>
                        <tr v-if="creditLedgersList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No ledger entries yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Coupons -->
    <div v-if="activeTab === 'sales-coupons'" class="space-y-6">
        <PageHeader title="Coupons" description="Create percentage or fixed-amount promo codes." />

        <FormSection title="Create Coupon" description="Codes are stored uppercase.">
            <div class="grid sm:grid-cols-4 gap-3">
                <FormField label="Code"><Input v-model="newCoupon.code" placeholder="SAVE20" class="uppercase" /></FormField>
                <FormField label="Type">
                    <select v-model="newCoupon.discount_type" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed (cents)</option>
                    </select>
                </FormField>
                <FormField label="Value"><Input v-model="newCoupon.discount_value" type="number" min="1" /></FormField>
                <FormField label="Max Uses (optional)"><Input v-model="newCoupon.max_uses" type="number" min="1" /></FormField>
            </div>
            <div class="flex justify-end">
                <Button :disabled="!newCoupon.code" @click="createCoupon"><Plus class="w-4 h-4 mr-1.5" />Create Coupon</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Code</th>
                            <th class="py-2 pr-4">Discount</th>
                            <th class="py-2 pr-4">Uses</th>
                            <th class="py-2 pr-4">Active</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(c, idx) in couponsList" :key="c.id">
                            <td class="py-2.5 pr-4 font-mono font-semibold">{{ c.code }}</td>
                            <td class="py-2.5 pr-4 text-xs">{{ c.discount_type === 'percent' ? `${c.discount_value}%` : `${c.discount_value} cents` }}</td>
                            <td class="py-2.5 pr-4 text-xs">{{ c.used_count }} / {{ c.max_uses || '∞' }}</td>
                            <td class="py-2.5 pr-4"><Switch :model-value="c.is_active" @update:model-value="toggleCoupon(c)" /></td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deleteCoupon(c.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                            </td>
                        </tr>
                        <tr v-if="couponsList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No coupons created yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Regional Prices -->
    <div v-if="activeTab === 'sales-regional-prices'" class="space-y-6">
        <PageHeader title="Regional Prices" description="Override plan pricing by 2-letter country code (PPP / local currency)." />

        <FormSection title="Add Regional Price" description="Select a plan and country code.">
            <div class="grid sm:grid-cols-5 gap-3">
                <FormField label="Plan">
                    <select v-model="newRegionalPrice.plan_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">Select plan...</option>
                        <option v-for="p in plansList" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </FormField>
                <FormField label="Country (ISO)"><Input v-model="newRegionalPrice.country_code" maxlength="2" /></FormField>
                <FormField label="Currency"><Input v-model="newRegionalPrice.currency" maxlength="3" /></FormField>
                <FormField label="Monthly (cents)"><Input v-model="newRegionalPrice.price_monthly_cents" type="number" /></FormField>
                <FormField label="Yearly (cents)"><Input v-model="newRegionalPrice.price_yearly_cents" type="number" /></FormField>
            </div>
            <div class="flex justify-end">
                <Button :disabled="!newRegionalPrice.plan_id" @click="createRegionalPrice">Save Regional Price</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Plan</th>
                            <th class="py-2 pr-4">Country</th>
                            <th class="py-2 pr-4">Monthly</th>
                            <th class="py-2 pr-4">Yearly</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(rp, idx) in regionalPricesList" :key="rp.id">
                            <td class="py-2.5 pr-4 font-medium">{{ rp.plan?.name }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ rp.country_code }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ (rp.price_monthly_cents / 100).toFixed(2) }} {{ rp.currency }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ (rp.price_yearly_cents / 100).toFixed(2) }} {{ rp.currency }}</td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deleteRegionalPrice(rp.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                            </td>
                        </tr>
                        <tr v-if="regionalPricesList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No regional prices configured.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Taxes -->
    <div v-if="activeTab === 'sales-taxes'" class="space-y-6">
        <PageHeader title="Taxes" description="Configure VAT, GST, or sales tax rates." />

        <FormSection title="Add Tax Rate" description="Specify country code or leave blank for global.">
            <div class="grid sm:grid-cols-3 gap-3">
                <FormField label="Tax Name"><Input v-model="newTaxRate.name" placeholder="GST" /></FormField>
                <FormField label="Country (optional)"><Input v-model="newTaxRate.country_code" maxlength="2" /></FormField>
                <FormField label="Rate (%)"><Input v-model="newTaxRate.rate_percent" type="number" step="0.01" /></FormField>
            </div>
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm">
                    <Switch v-model="newTaxRate.is_inclusive" />
                    <span>Tax Inclusive</span>
                </label>
                <Button :disabled="!newTaxRate.name" @click="createTaxRate"><Plus class="w-4 h-4 mr-1.5" />Add Tax Rate</Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Country</th>
                            <th class="py-2 pr-4">Rate</th>
                            <th class="py-2 pr-4">Mode</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(tax, idx) in taxRatesList" :key="tax.id">
                            <td class="py-2.5 pr-4 font-medium">{{ tax.name }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ tax.country_code || 'Global' }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ tax.rate_percent }}%</td>
                            <td class="py-2.5 pr-4 text-xs">{{ tax.is_inclusive ? 'Inclusive' : 'Exclusive' }}</td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deleteTaxRate(tax.id, idx)"><Trash2 class="w-4 h-4 text-destructive" /></Button>
                            </td>
                        </tr>
                        <tr v-if="taxRatesList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No tax rates configured.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Sales: Payment settings -->
    <div v-if="activeTab === 'sales-payment-settings'" class="space-y-6">
        <PageHeader title="Payment Settings" description="Configure default currency, Stripe Cashier keys, and manual payment options.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Payment Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Checkout & Currency" description="Stored in settings and .env.">
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="Default Currency"><Input v-model="form.payment_settings.currency" maxlength="3" /></FormField>
                <FormField label="Invoice Prefix"><Input v-model="form.payment_settings.invoice_prefix" /></FormField>
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Enable Stripe Payments</p>
                    <p class="text-xs text-muted-foreground">Allow subscription checkouts via Laravel Cashier.</p>
                </div>
                <Switch v-model="form.payment_settings.stripe_enabled" />
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Enable Manual / Offline Payments</p>
                    <p class="text-xs text-muted-foreground">Allow admins to record and fulfill manual payments.</p>
                </div>
                <Switch v-model="form.payment_settings.manual_payments_enabled" />
            </div>
            <FormField label="Stripe Publishable Key"><Input v-model="form.stripe_key" /></FormField>
            <FormField label="Stripe Secret Key" :help="settings.stripe_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                <Input v-model="form.stripe_secret" type="password" placeholder="••••••••" />
            </FormField>
        </FormSection>
    </div>
</template>
