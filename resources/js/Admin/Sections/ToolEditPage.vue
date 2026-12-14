<script setup>
import { reactive, ref, watch } from 'vue';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    FormField,
    Input,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Switch,
    Textarea,
} from '@flipozo/admin-ui';
import { Upload } from '@lucide/vue';

const props = defineProps({
    tool: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'save']);

const iconFileInput = ref(null);
const form = reactive({
    name: '',
    description: '',
    icon: '',
    tier: 'free',
    enabled: true,
});

watch(
    () => props.tool,
    (tool) => {
        if (!tool) {
            return;
        }
        Object.assign(form, {
            name: tool.name || '',
            description: tool.description || '',
            icon: tool.icon || '',
            tier: tool.tier || 'free',
            enabled: Boolean(tool.enabled),
        });
    },
    { immediate: true },
);

const handleIconUpload = (event) => {
    const file = event.target?.files?.[0];
    if (!file) {
        return;
    }
    const reader = new FileReader();
    reader.onload = () => {
        if (typeof reader.result === 'string') {
            form.icon = reader.result;
        }
    };
    reader.readAsDataURL(file);
};
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm">
                <button type="button" class="font-semibold text-foreground hover:underline" @click="emit('cancel')">
                    All Tools
                </button>
                <span class="text-muted-foreground">&gt;</span>
                <span class="text-muted-foreground">Edit {{ tool.name }}</span>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="emit('cancel')">Cancel</Button>
                <Button :loading="saving" @click="emit('save', { ...form })">
                    {{ saving ? 'Saving...' : 'Save Tool' }}
                </Button>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Tool Details</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <FormField label="Tool Name">
                                <Input v-model="form.name" placeholder="Merge PDF" />
                            </FormField>
                            <FormField label="Icon" hint="Upload an icon image/SVG">
                                <div class="flex items-center gap-3">
                                    <input
                                        ref="iconFileInput"
                                        type="file"
                                        accept="image/*,.svg"
                                        class="hidden"
                                        @change="handleIconUpload"
                                    />
                                    <template v-if="form.icon && (form.icon.startsWith('http') || form.icon.startsWith('/') || form.icon.startsWith('data:'))">
                                        <button
                                            type="button"
                                            class="h-10 w-10 rounded-md border border-border bg-white p-1 flex items-center justify-center overflow-hidden hover:border-primary/60 transition-colors shrink-0"
                                            title="Change icon"
                                            @click="iconFileInput?.click()"
                                        >
                                            <img :src="form.icon" alt="Tool icon" class="max-h-full max-w-full object-contain" />
                                        </button>
                                        <button
                                            type="button"
                                            class="text-sm font-medium text-destructive hover:underline"
                                            @click="form.icon = ''"
                                        >
                                            Remove
                                        </button>
                                    </template>
                                    <Button
                                        v-else
                                        type="button"
                                        variant="dashed"
                                        @click="iconFileInput?.click()"
                                    >
                                        <Upload class="w-4 h-4 mr-1.5" />
                                        Add Media
                                    </Button>
                                </div>
                            </FormField>
                        </div>
                        <FormField label="Description">
                            <Textarea v-model="form.description" rows="3" placeholder="Describe what this tool does..." />
                        </FormField>
                    </CardContent>
                </Card>
            </div>

            <div class="lg:col-span-4 space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Availability & Tier</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium">Pro Tier</p>
                                <p class="text-xs text-muted-foreground">{{ form.tier === 'pro' ? 'Pro' : 'Free' }}</p>
                            </div>
                            <Switch
                                :model-value="form.tier === 'pro'"
                                @update:model-value="(v) => { form.tier = v ? 'pro' : 'free'; }"
                            />
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-sm font-medium">Enabled</span>
                            <Switch v-model="form.enabled" />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
