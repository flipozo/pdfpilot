<script setup>
import { computed, reactive, ref } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    Checkbox,
    DataTable,
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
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
    Textarea,
    useToast,
} from '@flipozo/admin-ui';
import { Copy, ExternalLink, File, MoreVertical, Plus, Save, Trash2 } from '@lucide/vue';
import { apiRequest, getXsrfToken } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    content: { type: Object, required: true },
    mediaItems: { type: Array, default: () => [] },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);

const toast = useToast();

const pagesList = ref((props.content?.pages || []).map((p) => ({ ...p })));
const categoriesList = ref((props.content?.blogCategories || []).map((c) => ({ ...c })));
const postsList = ref((props.content?.blogPosts || []).map((p) => ({ ...p })));
const faqsList = ref((props.content?.faqs || []).map((f) => ({ ...f })));
const messagesList = ref((props.content?.messages || []).map((m) => ({ ...m })));
const mediaList = ref((props.mediaItems || []).map((m) => ({ ...m })));
const uploadingMedia = ref(false);
const mediaFileInput = ref(null);
const mediaSearch = ref('');
const mediaSort = ref('newest');
const selectedMediaIds = ref([]);

const filteredMediaList = computed(() => {
    const query = mediaSearch.value.trim().toLowerCase();
    const items = query
        ? mediaList.value.filter((item) => (item.file_name || '').toLowerCase().includes(query))
        : [...mediaList.value];

    if (mediaSort.value === 'oldest') {
        items.sort((a, b) => Number(a.id) - Number(b.id));
    } else if (mediaSort.value === 'name') {
        items.sort((a, b) => (a.file_name || '').localeCompare(b.file_name || ''));
    } else if (mediaSort.value === 'size') {
        items.sort((a, b) => Number(b.size || 0) - Number(a.size || 0));
    } else {
        items.sort((a, b) => Number(b.id) - Number(a.id));
    }

    return items;
});

const allMediaSelected = computed(
    () => filteredMediaList.value.length > 0 && filteredMediaList.value.every((item) => selectedMediaIds.value.includes(item.id)),
);

const toggleSelectAllMedia = (checked) => {
    if (checked) {
        selectedMediaIds.value = filteredMediaList.value.map((item) => item.id);
    } else {
        selectedMediaIds.value = [];
    }
};

const toggleMediaSelection = (id, checked) => {
    if (checked) {
        if (!selectedMediaIds.value.includes(id)) {
            selectedMediaIds.value.push(id);
        }
    } else {
        selectedMediaIds.value = selectedMediaIds.value.filter((item) => item !== id);
    }
};

const bulkDeleteMedia = async () => {
    if (selectedMediaIds.value.length === 0) return;
    const ids = [...selectedMediaIds.value];
    for (const id of ids) {
        await deleteMediaItem(id);
    }
    selectedMediaIds.value = [];
};

const copyMediaUrl = async (url) => {
    try {
        await navigator.clipboard.writeText(url);
        toast.success('Copied', 'File URL copied to clipboard.');
    } catch {
        toast.error('Copy failed', 'Could not copy URL.');
    }
};

const formatFileSize = (bytes) => {
    const size = Number(bytes || 0);
    if (size >= 1024 * 1024) {
        return `${(size / (1024 * 1024)).toFixed(2)} MB`;
    }
    return `${(size / 1024).toFixed(2)} KB`;
};

const newPage = reactive({ title: '', slug: '', meta_description: '', content: '', is_published: true });
const newCategory = reactive({ name: '', slug: '', description: '' });
const newPost = reactive({ title: '', slug: '', blog_category_id: '', excerpt: '', content: '', is_published: true });
const newFaq = reactive({ question: '', answer: '', category: 'General', sort_order: 0, is_published: true });

const addHeaderLink = () => {
    props.form.header_settings.links.push({ label: 'New Link', url: '/' });
};

const removeHeaderLink = (idx) => {
    props.form.header_settings.links.splice(idx, 1);
};

const addFooterLink = () => {
    props.form.footer_settings.links.push({ label: 'New Link', url: '/' });
};

const removeFooterLink = (idx) => {
    props.form.footer_settings.links.splice(idx, 1);
};

const createPage = async () => {
    try {
        const res = await apiRequest('/admin/content/pages', 'POST', newPage);
        pagesList.value.unshift(res.page);
        Object.assign(newPage, { title: '', slug: '', meta_description: '', content: '', is_published: true });
        toast.success('Page created');
    } catch (err) {
        toast.error('Failed to create page', err.message);
    }
};

const deletePage = async (id) => {
    try {
        await apiRequest(`/admin/content/pages/${id}`, 'DELETE');
        pagesList.value = pagesList.value.filter((p) => p.id !== id);
        toast.success('Page deleted');
    } catch (err) {
        toast.error('Failed to delete page', err.message);
    }
};

const createCategory = async () => {
    try {
        const res = await apiRequest('/admin/content/blog-categories', 'POST', newCategory);
        categoriesList.value.push(res.category);
        Object.assign(newCategory, { name: '', slug: '', description: '' });
        toast.success('Category created');
    } catch (err) {
        toast.error('Failed to create category', err.message);
    }
};

const deleteCategory = async (id) => {
    try {
        await apiRequest(`/admin/content/blog-categories/${id}`, 'DELETE');
        categoriesList.value = categoriesList.value.filter((c) => c.id !== id);
        toast.success('Category deleted');
    } catch (err) {
        toast.error('Failed to delete category', err.message);
    }
};

const createPost = async () => {
    try {
        const res = await apiRequest('/admin/content/blog-posts', 'POST', {
            ...newPost,
            blog_category_id: newPost.blog_category_id ? Number(newPost.blog_category_id) : null,
        });
        postsList.value.unshift(res.post);
        Object.assign(newPost, { title: '', slug: '', blog_category_id: '', excerpt: '', content: '', is_published: true });
        toast.success('Blog post published');
    } catch (err) {
        toast.error('Failed to create post', err.message);
    }
};

const deletePost = async (id) => {
    try {
        await apiRequest(`/admin/content/blog-posts/${id}`, 'DELETE');
        postsList.value = postsList.value.filter((p) => p.id !== id);
        toast.success('Post deleted');
    } catch (err) {
        toast.error('Failed to delete post', err.message);
    }
};

const createFaq = async () => {
    try {
        const res = await apiRequest('/admin/content/faqs', 'POST', {
            ...newFaq,
            sort_order: Number(newFaq.sort_order),
        });
        faqsList.value.push(res.faq);
        Object.assign(newFaq, { question: '', answer: '', category: 'General', sort_order: 0, is_published: true });
        toast.success('FAQ added');
    } catch (err) {
        toast.error('Failed to add FAQ', err.message);
    }
};

const deleteFaq = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/faqs/${id}`, 'DELETE');
        faqsList.value.splice(idx, 1);
        toast.success('FAQ deleted');
    } catch (err) {
        toast.error('Failed to delete FAQ', err.message);
    }
};

const toggleMessageRead = async (msg) => {
    try {
        const res = await apiRequest(`/admin/content/messages/${msg.id}/read`, 'PATCH');
        msg.is_read = res.is_read;
    } catch (err) {
        toast.error('Failed to update message', err.message);
    }
};

const deleteMessage = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/messages/${id}`, 'DELETE');
        messagesList.value.splice(idx, 1);
        toast.success('Message deleted');
    } catch (err) {
        toast.error('Failed to delete message', err.message);
    }
};

const handleMediaUpload = async (event) => {
    const file = event.target?.files?.[0];
    if (!file) return;
    uploadingMedia.value = true;
    try {
        const body = new FormData();
        body.append('file', file);
        const response = await fetch('/admin/media', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.message || `Upload failed (${response.status})`);
        }
        mediaList.value.unshift(data.media);
        toast.success('File uploaded', data.media.file_name);
    } catch (err) {
        toast.error('Upload failed', err.message);
    } finally {
        uploadingMedia.value = false;
        if (event.target) event.target.value = '';
    }
};

const deleteMediaItem = async (id) => {
    try {
        await apiRequest(`/admin/media/${id}`, 'DELETE');
        mediaList.value = mediaList.value.filter((m) => m.id !== id);
        toast.success('Media deleted');
    } catch (err) {
        toast.error('Failed to delete media', err.message);
    }
};

const pageColumns = [
    { id: 'title', header: 'Title', accessorKey: 'title', sortable: true },
    { id: 'slug', header: 'URL', accessorKey: 'slug', sortable: true },
    { id: 'is_published', header: 'Status', accessorKey: 'is_published', sortable: true },
];

const mediaColumns = [
    { id: 'file_name', header: 'File', accessorKey: 'file_name', sortable: true },
    { id: 'mime_type', header: 'Type', accessorKey: 'mime_type', sortable: true },
    { id: 'size', header: 'Size', accessorKey: 'size', sortable: true },
    { id: 'url', header: 'URL', accessorKey: 'url', sortable: false },
];

const postColumns = [
    { id: 'title', header: 'Title', accessorKey: 'title', sortable: true },
    { id: 'category', header: 'Category', accessorFn: (row) => row.category?.name || '—', sortable: true },
    { id: 'is_published', header: 'Status', accessorKey: 'is_published', sortable: true },
];

const categoryColumns = [
    { id: 'name', header: 'Name', accessorKey: 'name', sortable: true },
    { id: 'slug', header: 'Slug', accessorKey: 'slug', sortable: true },
];
</script>

<template>
    <!-- Content: Pages -->
    <div v-if="activeTab === 'content-pages'" class="space-y-6">
        <PageHeader title="Pages" />

        <FormSection title="Create Page" description="Published pages are immediately live on the site.">
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="Page Title">
                    <Input v-model="newPage.title" placeholder="About Us" />
                </FormField>
                <FormField label="Slug (optional)">
                    <Input v-model="newPage.slug" placeholder="about-us" />
                </FormField>
            </div>
            <FormField label="Meta Description">
                <Input v-model="newPage.meta_description" />
            </FormField>
            <FormField label="Content">
                <Textarea v-model="newPage.content" rows="4" />
            </FormField>
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm">
                    <Switch v-model="newPage.is_published" />
                    <span>Published</span>
                </label>
                <Button :disabled="!newPage.title" @click="createPage">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Create Page
                </Button>
            </div>
        </FormSection>

        <DataTable
            :rows="pagesList"
            :columns="pageColumns"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search pages..."
            empty-title="No custom pages yet"
        >
            <template #cell-title="{ row }">
                <span class="font-medium">{{ row.title }}</span>
            </template>
            <template #cell-slug="{ row }">
                <a :href="`/p/${row.slug}`" target="_blank" class="text-xs underline">/p/{{ row.slug }}</a>
            </template>
            <template #cell-is_published="{ row }">
                <StatusBadge :status="row.is_published ? 'success' : 'neutral'" :label="row.is_published ? 'Published' : 'Draft'" />
            </template>
            <template #actions="{ row }">
                <Button variant="ghost" size="sm" @click="deletePage(row.id)">
                    <Trash2 class="text-destructive" />
                </Button>
            </template>
        </DataTable>
    </div>

    <!-- Content: Media Library -->
    <div v-if="activeTab === 'content-media'" class="space-y-6">
        <PageHeader title="All uploaded files">
            <template #actions>
                <input ref="mediaFileInput" type="file" class="hidden" :disabled="uploadingMedia" @change="handleMediaUpload" />
                <Button type="button" :loading="uploadingMedia" @click="mediaFileInput?.click()">
                    <Plus class="w-4 h-4 mr-1.5" />
                    {{ uploadingMedia ? 'Uploading...' : 'Upload New File' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-border pb-4">
                    <div class="space-y-2">
                        <p class="text-sm font-semibold text-foreground">All files</p>
                        <label class="inline-flex items-center gap-2 text-xs text-muted-foreground cursor-pointer select-none">
                            <Checkbox
                                :model-value="allMediaSelected"
                                @update:model-value="toggleSelectAllMedia"
                            />
                            <span>Select All</span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button variant="outline" size="sm" :disabled="selectedMediaIds.length === 0">
                                    Bulk Action{{ selectedMediaIds.length > 0 ? ` (${selectedMediaIds.length})` : '' }}
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem class="text-destructive" @click="bulkDeleteMedia">
                                    <Trash2 class="w-4 h-4 mr-2" />
                                    Delete Selected
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <Select v-model="mediaSort">
                            <SelectTrigger class="w-[160px]">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="newest">Sort by newest</SelectItem>
                                <SelectItem value="oldest">Sort by oldest</SelectItem>
                                <SelectItem value="name">Sort by name</SelectItem>
                                <SelectItem value="size">Sort by size</SelectItem>
                            </SelectContent>
                        </Select>

                        <Input
                            v-model="mediaSearch"
                            placeholder="Search your files"
                            class="w-full sm:w-[220px]"
                        />
                    </div>
                </div>

                <div v-if="filteredMediaList.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                    No media files found.
                </div>

                <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    <div
                        v-for="row in filteredMediaList"
                        :key="row.id"
                        class="group rounded-lg border border-border bg-card p-2 transition-colors hover:border-primary/40"
                    >
                        <div class="relative aspect-[4/3] w-full overflow-hidden rounded-md bg-muted/40 flex items-center justify-center">
                            <div class="absolute top-1.5 left-1.5 z-10">
                                <Checkbox
                                    :model-value="selectedMediaIds.includes(row.id)"
                                    @update:model-value="(val) => toggleMediaSelection(row.id, val)"
                                />
                            </div>
                            <div class="absolute top-1 right-1 z-10">
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <Button variant="ghost" size="sm" class="h-7 w-7 p-0 bg-background/80 hover:bg-background">
                                            <MoreVertical class="w-3.5 h-3.5" />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem @click="copyMediaUrl(row.url)">
                                            <Copy class="w-4 h-4 mr-2" />
                                            Copy URL
                                        </DropdownMenuItem>
                                        <DropdownMenuItem as="a" :href="row.url" target="_blank">
                                            <ExternalLink class="w-4 h-4 mr-2" />
                                            Open
                                        </DropdownMenuItem>
                                        <DropdownMenuItem class="text-destructive" @click="deleteMediaItem(row.id)">
                                            <Trash2 class="w-4 h-4 mr-2" />
                                            Delete
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                            <img
                                v-if="row.mime_type?.startsWith('image/')"
                                :src="row.url"
                                :alt="row.file_name"
                                class="h-full w-full object-contain"
                                loading="lazy"
                            />
                            <File v-else class="w-10 h-10 text-muted-foreground/60" />
                        </div>
                        <div class="mt-2 px-1">
                            <p class="truncate text-xs font-medium text-foreground" :title="row.file_name">{{ row.file_name }}</p>
                            <p class="text-[11px] text-muted-foreground">{{ formatFileSize(row.size) }}</p>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Content: Blog Posts -->
    <div v-if="activeTab === 'content-blog-posts'" class="space-y-6">
        <PageHeader title="Blog Posts" />

        <FormSection title="New Blog Post" description="Supports categories and automatic slug generation.">
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="Post Title">
                    <Input v-model="newPost.title" placeholder="How to Merge PDFs" />
                </FormField>
                <FormField label="Category">
                    <Select
                        :model-value="newPost.blog_category_id ? String(newPost.blog_category_id) : 'none'"
                        @update:model-value="(v) => (newPost.blog_category_id = v === 'none' ? '' : v)"
                    >
                        <SelectTrigger>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">Uncategorized</SelectItem>
                            <SelectItem v-for="c in categoriesList" :key="c.id" :value="String(c.id)">{{ c.name }}</SelectItem>
                        </SelectContent>
                    </Select>
                </FormField>
            </div>
            <FormField label="Excerpt">
                <Input v-model="newPost.excerpt" placeholder="Short summary..." />
            </FormField>
            <FormField label="Content">
                <Textarea v-model="newPost.content" rows="5" />
            </FormField>
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm">
                    <Switch v-model="newPost.is_published" />
                    <span>Published</span>
                </label>
                <Button :disabled="!newPost.title || !newPost.content" @click="createPost">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Publish Post
                </Button>
            </div>
        </FormSection>

        <DataTable
            :rows="postsList"
            :columns="postColumns"
            :get-row-id="(row) => String(row.id)"
            search-placeholder="Search blog posts..."
            empty-title="No blog posts yet"
        >
            <template #cell-title="{ row }">
                <a :href="`/blog/${row.slug}`" target="_blank" class="font-medium hover:underline">{{ row.title }}</a>
            </template>
            <template #cell-category="{ row }">
                <span class="text-xs">{{ row.category?.name || '—' }}</span>
            </template>
            <template #cell-is_published="{ row }">
                <StatusBadge :status="row.is_published ? 'success' : 'neutral'" :label="row.is_published ? 'Published' : 'Draft'" />
            </template>
            <template #actions="{ row }">
                <Button variant="ghost" size="sm" @click="deletePost(row.id)">
                    <Trash2 class="text-destructive" />
                </Button>
            </template>
        </DataTable>
    </div>

    <!-- Content: Blog Categories -->
    <div v-if="activeTab === 'content-blog-categories'" class="space-y-6">
        <PageHeader title="Blog Categories" />

        <FormSection title="Add Category" description="Categories appear as filter pills on /blog.">
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="Category Name">
                    <Input v-model="newCategory.name" placeholder="Tutorials" />
                </FormField>
                <FormField label="Slug (optional)">
                    <Input v-model="newCategory.slug" placeholder="tutorials" />
                </FormField>
            </div>
            <FormField label="Description">
                <Input v-model="newCategory.description" />
            </FormField>
            <div class="flex justify-end">
                <Button :disabled="!newCategory.name" @click="createCategory">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Category
                </Button>
            </div>
        </FormSection>

        <DataTable
            :rows="categoriesList"
            :columns="categoryColumns"
            :get-row-id="(row) => String(row.id)"
            :show-toolbar="false"
            empty-title="No categories yet"
        >
            <template #cell-name="{ row }">
                <span class="font-medium">{{ row.name }}</span>
            </template>
            <template #cell-slug="{ row }">
                <span class="text-xs">{{ row.slug }}</span>
            </template>
            <template #actions="{ row }">
                <Button variant="ghost" size="sm" @click="deleteCategory(row.id)">
                    <Trash2 class="text-destructive" />
                </Button>
            </template>
        </DataTable>
    </div>

    <!-- Content: FAQ -->
    <div v-if="activeTab === 'content-faq'" class="space-y-6">
        <PageHeader title="FAQ" />

        <FormSection title="Add FAQ Item" description="Published items render as an accordion on /faq.">
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="Question">
                    <Input v-model="newFaq.question" placeholder="Are my files deleted automatically?" />
                </FormField>
                <FormField label="Category">
                    <Input v-model="newFaq.category" placeholder="Privacy" />
                </FormField>
            </div>
            <FormField label="Answer">
                <Textarea v-model="newFaq.answer" rows="3" />
            </FormField>
            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm">
                    <Switch v-model="newFaq.is_published" />
                    <span>Published</span>
                </label>
                <Button :disabled="!newFaq.question || !newFaq.answer" @click="createFaq">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add FAQ
                </Button>
            </div>
        </FormSection>

        <Card>
            <CardContent class="pt-6 space-y-3">
                <div v-for="(item, idx) in faqsList" :key="item.id" class="flex items-start justify-between gap-4 border-b pb-3 last:border-b-0">
                    <div>
                        <p class="font-medium text-sm">{{ item.question }}</p>
                        <p class="text-xs text-muted-foreground mt-1">{{ item.answer }}</p>
                    </div>
                    <Button variant="ghost" size="sm" @click="deleteFaq(item.id, idx)">
                        <Trash2 class="w-4 h-4 text-destructive" />
                    </Button>
                </div>
                <p v-if="faqsList.length === 0" class="text-center text-sm text-muted-foreground py-4">No FAQs yet.</p>
            </CardContent>
        </Card>
    </div>

    <!-- Content: Messages -->
    <div v-if="activeTab === 'content-messages'" class="space-y-6">
        <PageHeader title="Messages" />

        <Card>
            <CardContent class="pt-6 space-y-4">
                <div v-for="(msg, idx) in messagesList" :key="msg.id" class="rounded-lg border p-4 space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-sm">
                                {{ msg.subject || 'No Subject' }}
                                <Badge v-if="!msg.is_read" class="ml-2">New</Badge>
                            </p>
                            <p class="text-xs text-muted-foreground">{{ msg.name }} &lt;{{ msg.email }}&gt; &middot; {{ msg.created_at }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <Button variant="outline" size="sm" @click="toggleMessageRead(msg)">
                                {{ msg.is_read ? 'Mark Unread' : 'Mark Read' }}
                            </Button>
                            <Button variant="ghost" size="sm" @click="deleteMessage(msg.id, idx)">
                                <Trash2 class="w-4 h-4 text-destructive" />
                            </Button>
                        </div>
                    </div>
                    <p class="text-sm whitespace-pre-wrap">{{ msg.message }}</p>
                </div>
                <p v-if="messagesList.length === 0" class="text-center text-sm text-muted-foreground py-6">Inbox is empty.</p>
            </CardContent>
        </Card>
    </div>

    <!-- Content: Contact form -->
    <div v-if="activeTab === 'content-contact-form'" class="space-y-6">
        <PageHeader title="Contact Form">
            <template #actions>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Contact Page Settings" description="Submissions are saved to Messages and optionally emailed.">
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Enable Contact Page</p>
                    <p class="text-xs text-muted-foreground">Allow visitors to submit messages at /contact.</p>
                </div>
                <Switch v-model="form.contact_form.enabled" />
            </div>
            <FormField label="Page Title">
                <Input v-model="form.contact_form.title" />
            </FormField>
            <FormField label="Subtitle">
                <Input v-model="form.contact_form.subtitle" />
            </FormField>
            <FormField label="Forward Submissions To Email (optional)">
                <Input v-model="form.contact_form.recipient_email" type="email" placeholder="support@yourdomain.com" />
            </FormField>
            <FormField label="Success Message">
                <Input v-model="form.contact_form.success_message" />
            </FormField>
        </FormSection>
    </div>

    <!-- Content: Announcement bar -->
    <div v-if="activeTab === 'content-announcement-bar'" class="space-y-6">
        <PageHeader title="Announcement Bar">
            <template #actions>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Top Banner" description="Rendered above the site header when enabled.">
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Enable Announcement Bar</p>
                    <p class="text-xs text-muted-foreground">Show the top banner to visitors.</p>
                </div>
                <Switch v-model="form.announcement_bar.enabled" />
            </div>
            <FormField label="Banner Text">
                <Input v-model="form.announcement_bar.text" />
            </FormField>
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="CTA Link Text">
                    <Input v-model="form.announcement_bar.link_text" />
                </FormField>
                <FormField label="CTA Link URL">
                    <Input v-model="form.announcement_bar.link_url" />
                </FormField>
            </div>
            <FormField label="Background Color">
                <div class="flex items-center gap-3">
                    <input v-model="form.announcement_bar.bg_color" type="color" class="h-9 w-14 rounded border border-input cursor-pointer" />
                    <Input v-model="form.announcement_bar.bg_color" class="max-w-xs" />
                </div>
            </FormField>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Dismissible</p>
                    <p class="text-xs text-muted-foreground">Allow visitors to close the announcement bar.</p>
                </div>
                <Switch v-model="form.announcement_bar.dismissible" />
            </div>
        </FormSection>
    </div>

    <!-- Content: Header & Footer Builder -->
    <div v-if="activeTab === 'content-footer'" class="space-y-6">
        <PageHeader title="Header & Footer Builder" description="Customize your site header navigation and footer layout.">
            <template #actions>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Changes' }}
                </Button>
            </template>
        </PageHeader>

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-6">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0">
                        <CardTitle class="text-base">Header Builder</CardTitle>
                        <Button variant="outline" size="sm" @click="addHeaderLink">
                            <Plus class="w-4 h-4 mr-1.5" />
                            Add Nav Link
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid sm:grid-cols-3 gap-3">
                            <div class="flex items-center justify-between rounded-lg border border-border px-3 py-2">
                                <span class="text-xs font-medium">Sticky Header</span>
                                <Switch v-model="form.header_settings.sticky" />
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-border px-3 py-2">
                                <span class="text-xs font-medium">Show Brand Text</span>
                                <Switch v-model="form.header_settings.show_brand_text" />
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-border px-3 py-2">
                                <span class="text-xs font-medium">Auth Buttons</span>
                                <Switch v-model="form.header_settings.show_auth_buttons" />
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <FormField label="CTA Button Label">
                                <Input v-model="form.header_settings.cta_label" placeholder="Pricing" />
                            </FormField>
                            <FormField label="CTA Button URL">
                                <Input v-model="form.header_settings.cta_url" placeholder="/pricing" />
                            </FormField>
                        </div>

                        <div class="space-y-2 pt-1">
                            <p class="text-sm font-medium">Custom Navigation Links</p>
                            <p v-if="!form.header_settings.links.length" class="text-xs text-muted-foreground">
                                No custom links added. Add links to display them in the top navigation bar.
                            </p>
                            <div v-for="(link, idx) in form.header_settings.links" :key="idx" class="flex items-center gap-2">
                                <Input v-model="link.label" placeholder="Label" class="w-40" />
                                <Input v-model="link.url" placeholder="/path" class="flex-1 text-xs" />
                                <Button variant="ghost" size="sm" @click="removeHeaderLink(idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0">
                        <CardTitle class="text-base">Footer Builder</CardTitle>
                        <Button variant="outline" size="sm" @click="addFooterLink">
                            <Plus class="w-4 h-4 mr-1.5" />
                            Add Footer Link
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <FormField label="Footer Description">
                            <Input v-model="form.footer_settings.description" />
                        </FormField>
                        <FormField label="Copyright Text">
                            <Input v-model="form.footer_settings.copyright" />
                        </FormField>
                        <div class="space-y-2 pt-1">
                            <p class="text-sm font-medium">Footer Links</p>
                            <div v-for="(link, idx) in form.footer_settings.links" :key="idx" class="flex items-center gap-2">
                                <Input v-model="link.label" placeholder="Label" class="w-40" />
                                <Input v-model="link.url" placeholder="/path" class="flex-1 text-xs" />
                                <Button variant="ghost" size="sm" @click="removeFooterLink(idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Live Preview</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="rounded-lg border border-border overflow-hidden bg-background">
                            <div class="px-4 py-3 border-b border-border flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2 font-semibold">
                                    <span class="inline-block w-5 h-5 rounded bg-primary/15 text-primary text-center leading-5">P</span>
                                    <span v-if="form.header_settings.show_brand_text">{{ form.appearance?.brand_name || 'PDFPilot' }}</span>
                                </div>
                                <div class="flex items-center gap-3 text-muted-foreground overflow-hidden">
                                    <span v-for="(l, i) in form.header_settings.links" :key="i" class="truncate">{{ l.label }}</span>
                                    <span v-if="form.header_settings.cta_label" class="px-2 py-0.5 rounded bg-primary text-primary-foreground font-medium">
                                        {{ form.header_settings.cta_label }}
                                    </span>
                                </div>
                            </div>
                            <div class="px-4 py-8 text-center text-xs text-muted-foreground">
                                Site Content Area
                            </div>
                            <div class="px-4 py-3 border-t border-border bg-muted/30 text-[11px] space-y-2">
                                <p class="text-muted-foreground">{{ form.footer_settings.description || 'Footer description...' }}</p>
                                <div class="flex flex-wrap gap-3 text-foreground/80">
                                    <span v-for="(l, i) in form.footer_settings.links" :key="i">{{ l.label }}</span>
                                </div>
                                <p class="text-muted-foreground">{{ form.footer_settings.copyright || '© All rights reserved.' }}</p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
