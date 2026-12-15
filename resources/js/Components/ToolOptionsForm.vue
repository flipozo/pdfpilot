<script setup>
import {
    SelectContent,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';
import { Check, ChevronDown } from '@lucide/vue';

const props = defineProps({
    schema: { type: Array, default: () => [] },
    modelValue: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:modelValue']);

const updateField = (key, value) => {
    emit('update:modelValue', {
        ...props.modelValue,
        [key]: value,
    });
};
</script>

<template>
    <div v-if="schema.length > 0" class="space-y-4">
        <div v-for="option in schema" :key="option.key" class="space-y-1.5">
            <label
                v-if="option.type !== 'checkbox'"
                :for="`opt-${option.key}`"
                class="block text-sm font-medium text-neutral-800"
            >
                {{ option.label }}
                <span v-if="option.required" class="text-red-500">*</span>
            </label>

            <SelectRoot
                v-if="option.type === 'select'"
                :model-value="String(modelValue[option.key] ?? option.default ?? '')"
                @update:model-value="(val) => updateField(option.key, val)"
            >
                <SelectTrigger
                    :id="`opt-${option.key}`"
                    class="w-full flex items-center justify-between rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <SelectValue />
                    <ChevronDown class="w-4 h-4 text-neutral-500" />
                </SelectTrigger>
                <SelectPortal>
                    <SelectContent
                        class="z-50 min-w-[var(--reka-select-trigger-width)] rounded-lg border border-neutral-200 bg-white shadow-lg p-1"
                    >
                        <SelectViewport>
                            <SelectItem
                                v-for="choice in option.choices"
                                :key="choice"
                                :value="String(choice)"
                                class="flex items-center justify-between px-3 py-1.5 rounded-md text-sm text-neutral-800 hover:bg-neutral-100 cursor-pointer outline-none"
                            >
                                <SelectItemText>{{ choice }}</SelectItemText>
                                <SelectItemIndicator>
                                    <Check class="w-4 h-4 text-blue-600" />
                                </SelectItemIndicator>
                            </SelectItem>
                        </SelectViewport>
                    </SelectContent>
                </SelectPortal>
            </SelectRoot>

            <label
                v-else-if="option.type === 'checkbox'"
                class="inline-flex items-center gap-2 text-sm text-neutral-800 cursor-pointer"
            >
                <input
                    :id="`opt-${option.key}`"
                    type="checkbox"
                    :checked="Boolean(modelValue[option.key])"
                    @change="(e) => updateField(option.key, e.target.checked)"
                    class="rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                />
                <span>{{ option.label }}</span>
            </label>

            <input
                v-else-if="option.type === 'range'"
                :id="`opt-${option.key}`"
                type="range"
                min="1"
                max="100"
                :value="modelValue[option.key] ?? option.default ?? 80"
                @input="(e) => updateField(option.key, Number(e.target.value))"
                class="w-full accent-blue-600"
            />

            <input
                v-else
                :id="`opt-${option.key}`"
                :step="option.key === 'opacity' ? 0.01 : undefined"
                :type="option.type === 'password' ? 'password' : option.type === 'number' ? 'number' : 'text'"
                :value="modelValue[option.key] ?? ''"
                @input="(e) => updateField(option.key, option.type === 'number' ? Number(e.target.value) : e.target.value)"
                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:outline-none focus:ring-2 focus:ring-blue-500"
            />

            <p
                v-if="errors[`options.${option.key}`]"
                class="text-xs text-red-600"
                aria-live="polite"
            >
                {{ errors[`options.${option.key}`] }}
            </p>
        </div>
    </div>
</template>
