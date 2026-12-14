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
    TextEditor,
    Textarea,
} from '@flipozo/admin-ui';
import { ExternalLink, Info } from '@lucide/vue';

const props = defineProps({
    page: { type: Object, default: null },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'save']);

const editingSlug = ref(false);

const defaults = () => ({
    title: '',
    slug: '',
    meta_title: '',
    meta_description: '',
    content: '',
    is_published: false,
});

const form = reactive(defaults());

watch(
    () => props.page,
    (page) => {
        editingSlug.value = false;
        if (!page) {
            Object.assign(form, defaults());
            return;
        }
        Object.assign(form, {
            title: page.title || '',
            slug: page.slug || '',
            meta_title: page.meta_title || '',
            meta_description: page.meta_description || '',
            content: page.content || '',
            is_published: Boolean(page.is_published ?? false),
        });
    },
    { immediate: true },
);

const submit = () => {
    emit('save', {
        title: form.title,
        slug: form.slug || undefined,
        meta_description: form.meta_description || null,
        content: form.content || '',
        is_published: Boolean(form.is_published),
    });
};
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm">
                <button type="button" class="text-muted-foreground hover:text-foreground hover:underline" @click="emit('cancel')">
                    Pages
                </button>
                <span class="text-muted-foreground">&gt;</span>
                <span class="font-semibold text-foreground">{{ page ? `Edit ${page.title}` : 'Add Page' }}</span>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="emit('cancel')">Cancel</Button>
                <Button shortcut="⌘S" :disabled="!form.title" :loading="saving" @click="submit">
                    {{ saving ? 'Saving...' : (page ? 'Save Page' : (form.is_published ? 'Publish Page' : 'Save Draft')) }}
                </Button>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- Left Main Column -->
            <div class="lg:col-span-8">
                <Card>
                    <CardContent class="p-5 space-y-5">
                        <FormField label="Title" required>
                            <Input v-model="form.title" placeholder="Enter page title" />
                        </FormField>
                        <FormField label="Body">
                            <TextEditor v-model="form.content" placeholder="Write page content..." />
                        </FormField>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Sidebar Column -->
            <div class="lg:col-span-4 space-y-6">
                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Publishing</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-foreground font-medium">
                                Status
                                <Info class="w-3.5 h-3.5 text-muted-foreground" />
                            </span>
                            <Select
                                :model-value="form.is_published ? 'published' : 'draft'"
                                @update:model-value="(v) => (form.is_published = v === 'published')"
                            >
                                <SelectTrigger class="h-8 w-auto min-w-[100px] border-0 shadow-none px-2 text-sm text-muted-foreground hover:text-foreground">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent align="end">
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="published">Published</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-foreground font-medium">
                                URL Slug
                                <a
                                    v-if="form.slug || page?.slug"
                                    :href="`/p/${form.slug || page?.slug}`"
                                    target="_blank"
                                    class="text-muted-foreground hover:text-foreground"
                                >
                                    <ExternalLink class="w-3.5 h-3.5" />
                                </a>
                                <ExternalLink v-else class="w-3.5 h-3.5 text-muted-foreground" />
                            </span>
                            <Input
                                v-if="editingSlug"
                                v-model="form.slug"
                                placeholder="set-slug"
                                class="h-8 w-40 text-xs"
                                @blur="editingSlug = false"
                                @keyup.enter="editingSlug = false"
                            />
                            <button
                                v-else
                                type="button"
                                class="text-sm text-muted-foreground hover:text-foreground truncate max-w-[160px]"
                                @click="editingSlug = true"
                            >
                                {{ form.slug || 'set-slug' }}
                            </button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">SEO</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-4">
                        <FormField label="Meta Title">
                            <Input v-model="form.meta_title" placeholder="Search engine title" />
                        </FormField>
                        <FormField label="Meta Description">
                            <Textarea v-model="form.meta_description" rows="3" placeholder="Brief summary for search results" />
                        </FormField>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
