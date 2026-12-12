<script setup>
import { reactive, ref } from 'vue';
import {
    Badge,
    Button,
    Card,
    CardContent,
    FormField,
    FormSection,
    Input,
    PageHeader,
    StatusBadge,
    Switch,
    Textarea,
    useToast,
} from '@flipozo/admin-ui';
import { CheckCircle2, Plus, Trash2 } from '@lucide/vue';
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

const newPage = reactive({ title: '', slug: '', meta_description: '', content: '', is_published: true });
const newCategory = reactive({ name: '', slug: '', description: '' });
const newPost = reactive({ title: '', slug: '', blog_category_id: '', excerpt: '', content: '', is_published: true });
const newFaq = reactive({ question: '', answer: '', category: 'General', sort_order: 0, is_published: true });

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

const deletePage = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/pages/${id}`, 'DELETE');
        pagesList.value.splice(idx, 1);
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

const deleteCategory = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/blog-categories/${id}`, 'DELETE');
        categoriesList.value.splice(idx, 1);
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

const deletePost = async (id, idx) => {
    try {
        await apiRequest(`/admin/content/blog-posts/${id}`, 'DELETE');
        postsList.value.splice(idx, 1);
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

const deleteMediaItem = async (id, idx) => {
    try {
        await apiRequest(`/admin/media/${id}`, 'DELETE');
        mediaList.value.splice(idx, 1);
        toast.success('Media deleted');
    } catch (err) {
        toast.error('Failed to delete media', err.message);
    }
};
</script>

<template>
    <!-- Content: Pages -->
    <div v-if="activeTab === 'content-pages'" class="space-y-6">
        <PageHeader title="Pages" description="Create custom static pages accessible at /p/{slug}." />

        <FormSection title="Create Page" description="Published pages are immediately live on the storefront.">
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

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Title</th>
                            <th class="py-2 pr-4">URL</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(p, idx) in pagesList" :key="p.id">
                            <td class="py-2.5 pr-4 font-medium">{{ p.title }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">
                                <a :href="`/p/${p.slug}`" target="_blank" class="underline">/p/{{ p.slug }}</a>
                            </td>
                            <td class="py-2.5 pr-4">
                                <StatusBadge :status="p.is_published ? 'success' : 'neutral'" :label="p.is_published ? 'Published' : 'Draft'" />
                            </td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deletePage(p.id, idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="pagesList.length === 0">
                            <td colspan="4" class="py-6 text-center text-muted-foreground">No custom pages yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Content: Media Library -->
    <div v-if="activeTab === 'content-media'" class="space-y-6">
        <PageHeader title="Media Library" description="Powered by Spatie Laravel Media Library. Upload and manage reusable assets.">
            <template #actions>
                <label class="inline-flex items-center gap-2 rounded-md bg-primary text-primary-foreground px-4 py-2 text-sm font-medium cursor-pointer hover:opacity-90">
                    <Plus class="w-4 h-4" />
                    <span>{{ uploadingMedia ? 'Uploading...' : 'Upload File' }}</span>
                    <input type="file" class="hidden" :disabled="uploadingMedia" @change="handleMediaUpload" />
                </label>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">File</th>
                            <th class="py-2 pr-4">Type</th>
                            <th class="py-2 pr-4">Size</th>
                            <th class="py-2 pr-4">URL</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(item, idx) in mediaList" :key="item.id">
                            <td class="py-2.5 pr-4 font-medium">{{ item.file_name }}</td>
                            <td class="py-2.5 pr-4 text-xs font-mono">{{ item.mime_type }}</td>
                            <td class="py-2.5 pr-4 text-xs font-mono">{{ (item.size / 1024).toFixed(1) }} KB</td>
                            <td class="py-2.5 pr-4 text-xs font-mono">
                                <a :href="item.url" target="_blank" class="underline">Open</a>
                            </td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deleteMediaItem(item.id, idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="mediaList.length === 0">
                            <td colspan="5" class="py-6 text-center text-muted-foreground">No media uploaded yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Content: Blog Posts -->
    <div v-if="activeTab === 'content-blog-posts'" class="space-y-6">
        <PageHeader title="Blog Posts" description="Publish articles to /blog and /blog/{slug}." />

        <FormSection title="New Blog Post" description="Supports categories and automatic slug generation.">
            <div class="grid sm:grid-cols-2 gap-3">
                <FormField label="Post Title">
                    <Input v-model="newPost.title" placeholder="How to Merge PDFs" />
                </FormField>
                <FormField label="Category">
                    <select v-model="newPost.blog_category_id" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">Uncategorized</option>
                        <option v-for="c in categoriesList" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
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

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Title</th>
                            <th class="py-2 pr-4">Category</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(post, idx) in postsList" :key="post.id">
                            <td class="py-2.5 pr-4 font-medium">
                                <a :href="`/blog/${post.slug}`" target="_blank" class="hover:underline">{{ post.title }}</a>
                            </td>
                            <td class="py-2.5 pr-4 text-xs">{{ post.category?.name || '—' }}</td>
                            <td class="py-2.5 pr-4">
                                <StatusBadge :status="post.is_published ? 'success' : 'neutral'" :label="post.is_published ? 'Published' : 'Draft'" />
                            </td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deletePost(post.id, idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="postsList.length === 0">
                            <td colspan="4" class="py-6 text-center text-muted-foreground">No blog posts yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Content: Blog Categories -->
    <div v-if="activeTab === 'content-blog-categories'" class="space-y-6">
        <PageHeader title="Blog Categories" description="Organize blog posts by topic." />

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

        <Card>
            <CardContent class="pt-6">
                <table class="w-full text-sm text-left">
                    <thead class="border-b text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Slug</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="(cat, idx) in categoriesList" :key="cat.id">
                            <td class="py-2.5 pr-4 font-medium">{{ cat.name }}</td>
                            <td class="py-2.5 pr-4 font-mono text-xs">{{ cat.slug }}</td>
                            <td class="py-2.5 text-right">
                                <Button variant="ghost" size="sm" @click="deleteCategory(cat.id, idx)">
                                    <Trash2 class="w-4 h-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="categoriesList.length === 0">
                            <td colspan="3" class="py-6 text-center text-muted-foreground">No categories yet.</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>

    <!-- Content: FAQ -->
    <div v-if="activeTab === 'content-faq'" class="space-y-6">
        <PageHeader title="FAQ" description="Manage frequently asked questions displayed at /faq." />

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
        <PageHeader title="Messages" description="Inbox of submissions from /contact." />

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
        <PageHeader title="Contact Form" description="Configure the public /contact page and email notifications.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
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
        <PageHeader title="Announcement Bar" description="Display a dismissible top banner across all public pages.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Top Banner" description="Rendered above the storefront header when enabled.">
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
                    <Input v-model="form.announcement_bar.bg_color" class="max-w-xs font-mono" />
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

    <!-- Content: Footer -->
    <div v-if="activeTab === 'content-footer'" class="space-y-6">
        <PageHeader title="Footer" description="Customize footer text and navigation links.">
            <template #actions>
                <Button variant="outline" @click="addFooterLink">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Link
                </Button>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Footer' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Footer Content" description="Rendered at the bottom of every storefront page.">
            <FormField label="Footer Description">
                <Input v-model="form.footer_settings.description" />
            </FormField>
            <FormField label="Copyright Text">
                <Input v-model="form.footer_settings.copyright" />
            </FormField>
            <div class="space-y-2 pt-2">
                <p class="text-sm font-medium">Footer Links</p>
                <div v-for="(link, idx) in form.footer_settings.links" :key="idx" class="flex items-center gap-2">
                    <Input v-model="link.label" placeholder="Label" class="w-40" />
                    <Input v-model="link.url" placeholder="/path" class="flex-1 font-mono text-xs" />
                    <Button variant="ghost" size="sm" @click="removeFooterLink(idx)">
                        <Trash2 class="w-4 h-4 text-destructive" />
                    </Button>
                </div>
            </div>
        </FormSection>
    </div>
</template>
