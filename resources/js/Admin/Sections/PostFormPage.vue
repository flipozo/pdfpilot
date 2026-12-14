<script setup>
import { reactive, ref, watch } from 'vue';
import {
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
    TextEditor,
    Textarea,
} from '@flipozo/admin-ui';
import { ExternalLink, Info } from '@lucide/vue';

const props = defineProps({
    post: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'save']);

const editingSlug = ref(false);

const defaults = () => ({
    title: '',
    slug: '',
    blog_category_id: '',
    tag_ids: [],
    excerpt: '',
    content: '',
    is_published: false,
});

const form = reactive(defaults());

watch(
    () => props.post,
    (post) => {
        editingSlug.value = false;
        if (!post) {
            Object.assign(form, defaults());
            return;
        }
        Object.assign(form, {
            title: post.title || '',
            slug: post.slug || '',
            blog_category_id: post.blog_category_id ? String(post.blog_category_id) : '',
            tag_ids: Array.isArray(post.tags) ? post.tags.map((t) => Number(t.id)) : [],
            excerpt: post.excerpt || '',
            content: post.content || '',
            is_published: Boolean(post.is_published ?? false),
        });
    },
    { immediate: true },
);

const toggleTag = (tagId, checked) => {
    const id = Number(tagId);
    if (checked) {
        if (!form.tag_ids.includes(id)) {
            form.tag_ids.push(id);
        }
    } else {
        form.tag_ids = form.tag_ids.filter((t) => t !== id);
    }
};

const submit = () => {
    emit('save', {
        title: form.title,
        slug: form.slug || undefined,
        blog_category_id: form.blog_category_id ? Number(form.blog_category_id) : null,
        tag_ids: [...form.tag_ids],
        excerpt: form.excerpt || null,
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
                    Posts
                </button>
                <span class="text-muted-foreground">&gt;</span>
                <span class="font-semibold text-foreground">{{ post ? `Edit ${post.title}` : 'Add Post' }}</span>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" @click="emit('cancel')">Cancel</Button>
                <Button shortcut="⌘S" :disabled="!form.title || !form.content" :loading="saving" @click="submit">
                    {{ saving ? 'Saving...' : (post ? 'Save Post' : (form.is_published ? 'Publish Post' : 'Save Draft')) }}
                </Button>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- Left Main Column -->
            <div class="lg:col-span-8">
                <Card>
                    <CardContent class="p-5 space-y-5">
                        <FormField label="Title" required>
                            <Input v-model="form.title" placeholder="Enter post title" />
                        </FormField>
                        <FormField label="Body">
                            <TextEditor v-model="form.content" placeholder="Write post content..." />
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
                                    v-if="form.slug || post?.slug"
                                    :href="`/blog/${form.slug || post?.slug}`"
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

                        <div class="pt-3 border-t border-border space-y-4">
                            <FormField label="Category">
                                <Select
                                    :model-value="form.blog_category_id ? String(form.blog_category_id) : 'none'"
                                    @update:model-value="(v) => (form.blog_category_id = v === 'none' ? '' : v)"
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Uncategorized</SelectItem>
                                        <SelectItem v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </FormField>

                            <FormField label="Tags">
                                <div v-if="tags.length > 0" class="space-y-2 max-h-48 overflow-y-auto rounded-lg border border-border p-3">
                                    <label
                                        v-for="tag in tags"
                                        :key="tag.id"
                                        class="flex items-center gap-2 text-sm text-foreground cursor-pointer select-none"
                                    >
                                        <Checkbox
                                            :model-value="form.tag_ids.includes(Number(tag.id))"
                                            @update:model-value="(val) => toggleTag(tag.id, val)"
                                        />
                                        <span>{{ tag.name }}</span>
                                    </label>
                                </div>
                                <p v-else class="text-xs text-muted-foreground">No tags created yet. Add tags under Posts &gt; Tags.</p>
                            </FormField>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b border-border pb-4">
                        <CardTitle class="text-base">Excerpt & SEO</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5">
                        <FormField label="Excerpt">
                            <Textarea v-model="form.excerpt" rows="3" placeholder="Brief summary for search results" />
                        </FormField>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
