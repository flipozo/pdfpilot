<script setup>
import { computed, reactive, ref, watch } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    Checkbox,
    FormField,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Switch,
} from '@flipozo/admin-ui';

const props = defineProps({
    coupon: { type: Object, default: null },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'save']);

const hasEndDate = ref(false);

const defaults = () => ({
    title: '',
    code: '',
    priority: 0,
    discount_type: 'fixed',
    discount_value: 0,
    max_uses: '',
    starts_at: '',
    expires_at: '',
    is_active: true,
});

const form = reactive(defaults());

watch(
    () => props.coupon,
    (coupon) => {
        if (!coupon) {
            Object.assign(form, defaults());
            hasEndDate.value = false;
            return;
        }
        Object.assign(form, {
            title: coupon.title || '',
            code: coupon.code || '',
            priority: Number(coupon.priority ?? 0),
            discount_type: coupon.discount_type || 'fixed',
            discount_value: Number(coupon.discount_value ?? 0),
            max_uses: coupon.max_uses ?? '',
            starts_at: coupon.starts_at ? String(coupon.starts_at).slice(0, 16) : '',
            expires_at: coupon.expires_at ? String(coupon.expires_at).slice(0, 16) : '',
            is_active: Boolean(coupon.is_active ?? true),
        });
        hasEndDate.value = Boolean(coupon.expires_at);
    },
    { immediate: true },
);

const generateRandomCode = () => {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let code = '';
    for (let i = 0; i < 8; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    form.code = code;
};

const discountSummary = computed(() => {
    const val = Number(form.discount_value || 0);
    if (!val) {
        return null;
    }
    return form.discount_type === 'percent' ? `${val}% off` : `${val} cents off`;
});

const submit = () => {
    emit('save', {
        title: form.title || null,
        code: String(form.code || '').toUpperCase().trim(),
        priority: Number(form.priority || 0),
        discount_type: form.discount_type,
        discount_value: Math.max(1, Number(form.discount_value || 1)),
        max_uses: form.max_uses === '' || form.max_uses === null ? null : Number(form.max_uses),
        starts_at: form.starts_at || null,
        expires_at: hasEndDate.value && form.expires_at ? form.expires_at : null,
        is_active: Boolean(form.is_active),
    });
};
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm">
                <button type="button" class="text-muted-foreground hover:text-foreground hover:underline" @click="emit('cancel')">
                    Coupons
                </button>
                <span class="text-muted-foreground">&gt;</span>
                <span class="font-semibold text-foreground">{{ coupon ? `Edit ${coupon.code}` : 'Add Coupon' }}</span>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="emit('cancel')">Cancel</Button>
                <Button shortcut="⌘S" :disabled="!form.code || !form.discount_value" :loading="saving" @click="submit">
                    {{ saving ? 'Saving...' : 'Save' }}
                </Button>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- Left Main Column -->
            <div class="lg:col-span-8 space-y-6">
                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Basic Information</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-4">
                        <FormField label="Title" required>
                            <Input v-model="form.title" placeholder="Enter title" />
                        </FormField>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-sm font-medium text-foreground">
                                        Code <span class="text-destructive">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        class="text-xs font-medium text-foreground underline underline-offset-2 hover:text-primary"
                                        @click="generateRandomCode"
                                    >
                                        Generate Random Code
                                    </button>
                                </div>
                                <Input v-model="form.code" placeholder="Eg. COUPON10" class="uppercase" />
                                <p class="text-xs text-muted-foreground">Customers must enter this code at checkout.</p>
                            </div>

                            <FormField label="Coupon Priority">
                                <Input v-model="form.priority" type="number" min="0" />
                            </FormField>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Discount Details</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <FormField label="Type" required>
                                <Select v-model="form.discount_type">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="fixed">Fixed</SelectItem>
                                        <SelectItem value="percent">Percent (%)</SelectItem>
                                    </SelectContent>
                                </Select>
                            </FormField>

                            <FormField label="Discount Amount" required>
                                <Input v-model="form.discount_value" type="number" min="1" placeholder="0" />
                            </FormField>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Usage Restrictions</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5">
                        <FormField label="Max Uses (optional)" hint="Leave empty for unlimited redemptions.">
                            <Input v-model="form.max_uses" type="number" min="1" placeholder="Unlimited" />
                        </FormField>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Sidebar Column -->
            <div class="lg:col-span-4 space-y-6">
                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Summary</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5">
                        <p v-if="!form.code" class="text-sm text-muted-foreground">No discount code yet</p>
                        <div v-else class="space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-foreground uppercase">{{ form.code }}</span>
                                <Badge :variant="form.is_active ? 'success' : 'info'">
                                    {{ form.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </div>
                            <p v-if="form.title" class="text-xs text-muted-foreground">{{ form.title }}</p>
                            <p v-if="discountSummary" class="text-xs text-foreground">{{ discountSummary }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ form.max_uses ? `Limited to ${form.max_uses} uses` : 'Unlimited uses' }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Schedule</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-4">
                        <FormField label="Start Date & Time">
                            <Input v-model="form.starts_at" type="datetime-local" />
                        </FormField>

                        <label class="flex items-center gap-2 text-sm text-foreground cursor-pointer">
                            <Checkbox v-model="hasEndDate" />
                            <span>Set end date & time</span>
                        </label>

                        <FormField v-if="hasEndDate" label="End Date & Time">
                            <Input v-model="form.expires_at" type="datetime-local" />
                        </FormField>

                        <div class="flex items-center justify-between pt-2 border-t border-border">
                            <span class="text-sm font-medium">Active</span>
                            <Switch v-model="form.is_active" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Activity</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5">
                        <div v-if="coupon" class="space-y-1.5 text-sm">
                            <p class="text-muted-foreground">
                                Used <span class="font-medium text-foreground">{{ coupon.used_count || 0 }}</span>
                                {{ coupon.max_uses ? `of ${coupon.max_uses}` : '' }} times
                            </p>
                            <p v-if="coupon.created_at" class="text-xs text-muted-foreground">
                                Created {{ String(coupon.created_at).slice(0, 10) }}
                            </p>
                        </div>
                        <p v-else class="text-sm text-center text-muted-foreground py-2">No activity found.</p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
