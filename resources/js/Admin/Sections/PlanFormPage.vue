<script setup>
import { reactive, watch } from 'vue';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    FormField,
    Input,
    Switch,
    Textarea,
} from '@flipozo/admin-ui';

const props = defineProps({
    plan: { type: Object, default: null },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'save']);

const defaults = () => ({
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

const form = reactive(defaults());

watch(
    () => props.plan,
    (plan) => {
        if (!plan) {
            Object.assign(form, defaults());
            return;
        }
        Object.assign(form, {
            name: plan.name || '',
            slug: plan.slug || '',
            description: plan.description || '',
            price_monthly_cents: Number(plan.price_monthly_cents ?? 0),
            price_yearly_cents: Number(plan.price_yearly_cents ?? 0),
            currency: plan.currency || 'USD',
            stripe_price_monthly: plan.stripe_price_monthly || '',
            stripe_price_yearly: plan.stripe_price_yearly || '',
            jobs_per_day: Number(plan.jobs_per_day ?? 1),
            max_file_size_mb: Number(plan.max_file_size_mb ?? 1),
            max_files_per_job: Number(plan.max_files_per_job ?? 1),
            is_active: Boolean(plan.is_active ?? true),
            is_featured: Boolean(plan.is_featured ?? false),
        });
    },
    { immediate: true },
);

const submit = () => {
    emit('save', {
        ...form,
        price_monthly_cents: Number(form.price_monthly_cents),
        price_yearly_cents: Number(form.price_yearly_cents),
        jobs_per_day: Number(form.jobs_per_day),
        max_file_size_mb: Number(form.max_file_size_mb),
        max_files_per_job: Number(form.max_files_per_job),
    });
};
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm">
                <button type="button" class="font-semibold text-foreground hover:underline" @click="emit('cancel')">
                    Plans
                </button>
                <span class="text-muted-foreground">&gt;</span>
                <span class="text-muted-foreground">{{ plan ? `Edit ${plan.name}` : 'Create Plan' }}</span>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="emit('cancel')">Cancel</Button>
                <Button :disabled="!form.name" :loading="saving" @click="submit">
                    {{ saving ? 'Saving...' : (plan ? 'Save Plan' : 'Create Plan') }}
                </Button>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Plan Details</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <FormField label="Name">
                                <Input v-model="form.name" placeholder="Pro" />
                            </FormField>
                            <FormField label="Slug" hint="Optional; generated from name if blank">
                                <Input v-model="form.slug" placeholder="pro" />
                            </FormField>
                        </div>
                        <FormField label="Description">
                            <Textarea v-model="form.description" rows="3" placeholder="Describe what is included in this plan..." />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Pricing & Stripe</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid sm:grid-cols-3 gap-4">
                            <FormField label="Monthly (cents)">
                                <Input v-model="form.price_monthly_cents" type="number" min="0" />
                            </FormField>
                            <FormField label="Yearly (cents)">
                                <Input v-model="form.price_yearly_cents" type="number" min="0" />
                            </FormField>
                            <FormField label="Currency">
                                <Input v-model="form.currency" placeholder="USD" maxlength="3" class="uppercase" />
                            </FormField>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <FormField label="Stripe Monthly Price ID">
                                <Input v-model="form.stripe_price_monthly" placeholder="price_..." />
                            </FormField>
                            <FormField label="Stripe Yearly Price ID">
                                <Input v-model="form.stripe_price_yearly" placeholder="price_..." />
                            </FormField>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Processing Limits</CardTitle>
                    </CardHeader>
                    <CardContent class="grid sm:grid-cols-3 gap-4">
                        <FormField label="Jobs / Day">
                            <Input v-model="form.jobs_per_day" type="number" min="1" />
                        </FormField>
                        <FormField label="Max File (MB)">
                            <Input v-model="form.max_file_size_mb" type="number" min="1" />
                        </FormField>
                        <FormField label="Max Files / Job">
                            <Input v-model="form.max_files_per_job" type="number" min="1" />
                        </FormField>
                    </CardContent>
                </Card>
            </div>

            <div class="lg:col-span-4 space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Visibility & Status</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium">Active</p>
                                <p class="text-xs text-muted-foreground">Available for new subscriptions</p>
                            </div>
                            <Switch v-model="form.is_active" />
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <div>
                                <p class="text-sm font-medium">Featured</p>
                                <p class="text-xs text-muted-foreground">Highlight on pricing page</p>
                            </div>
                            <Switch v-model="form.is_featured" />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
