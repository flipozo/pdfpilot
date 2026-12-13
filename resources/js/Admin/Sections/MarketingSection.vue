<script setup>
import { ref } from 'vue';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    CardTitle,
    FormField,
    FormSection,
    Input,
    PageHeader,
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    Switch,
    Textarea,
} from '@flipozo/admin-ui';
import { ChevronRight, FileText, Globe, Link2, Network, PanelLeft, Plus, Save, Settings, Trash2 } from '@lucide/vue';

const props = defineProps({
    activeTab: { type: String, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['save', 'select-tab']);

const seoGeneralOpen = ref(true);

const seoGeneralChildren = [
    { id: 'seo-settings', label: 'General', icon: Settings },
    { id: 'seo-robots', label: 'Robots.txt', icon: FileText },
    { id: 'seo-webmaster', label: 'Webmaster Tools', icon: Globe },
];

const addAdSlot = () => {
    props.form.ad_slots.push({
        id: `slot-${Date.now()}`,
        name: 'Custom Slot',
        placement: 'tool_bottom',
        code: '',
        enabled: true,
    });
};

const removeAdSlot = (idx) => {
    props.form.ad_slots.splice(idx, 1);
};

const addSeoRedirect = () => {
    props.form.seo_redirects.push({ from_path: '/old-path', to_url: '/', status_code: 301, enabled: true });
};

const removeSeoRedirect = (idx) => {
    props.form.seo_redirects.splice(idx, 1);
};
</script>

<template>
    <!-- Ads: Ad Slots -->
    <div v-if="activeTab === 'ads-slots'" class="space-y-6">
        <PageHeader title="Ad Slots">
            <template #actions>
                <Button variant="outline" @click="addAdSlot">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Slot
                </Button>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Slots' }}
                </Button>
            </template>
        </PageHeader>

        <div class="space-y-4">
            <Card v-for="(slot, idx) in form.ad_slots" :key="slot.id">
                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                    <CardTitle class="text-base">{{ slot.name || 'Ad Slot' }}</CardTitle>
                    <div class="flex items-center gap-3">
                        <Switch v-model="slot.enabled" />
                        <Button variant="ghost" size="sm" @click="removeAdSlot(idx)">
                            <Trash2 class="w-4 h-4 text-destructive" />
                        </Button>
                    </div>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <FormField label="Slot Name">
                            <Input v-model="slot.name" />
                        </FormField>
                        <FormField label="Placement">
                            <Select v-model="slot.placement">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="header">Header Banner</SelectItem>
                                    <SelectItem value="tool_top">Above Tool Workspace</SelectItem>
                                    <SelectItem value="tool_bottom">Below Tool Workspace</SelectItem>
                                    <SelectItem value="download">Download Page</SelectItem>
                                    <SelectItem value="footer">Footer Banner</SelectItem>
                                </SelectContent>
                            </Select>
                        </FormField>
                    </div>
                    <FormField label="Ad HTML / Script Code">
                        <Textarea v-model="slot.code" rows="3" class="text-xs" placeholder="<ins class='adsbygoogle' ...></ins>" />
                    </FormField>
                </CardContent>
            </Card>
        </div>
    </div>

    <!-- Ads: Ad settings -->
    <div v-if="activeTab === 'ads-settings'" class="space-y-6">
        <PageHeader title="Ad Settings">
            <template #actions>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Ad Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Global Ad Controls" description="Controls whether ad slots are rendered on the frontend.">
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Enable Ads</p>
                    <p class="text-xs text-muted-foreground">Render enabled ad slots on public pages.</p>
                </div>
                <Switch v-model="form.ad_settings.enabled" />
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Hide Ads for Pro Subscribers</p>
                    <p class="text-xs text-muted-foreground">Automatically hide all ads for authenticated Pro users.</p>
                </div>
                <Switch v-model="form.ad_settings.hide_ads_for_pro" />
            </div>
            <FormField label="Google AdSense Publisher ID" for-id="adsense_pub_id" help="Example: ca-pub-1234567890123456">
                <Input id="adsense_pub_id" v-model="form.ad_settings.adsense_publisher_id" placeholder="ca-pub-..." />
            </FormField>
            <FormField label="ads.txt Content" for-id="ads_txt" help="Served live at /ads.txt">
                <Textarea id="ads_txt" v-model="form.ad_settings.ads_txt" rows="4" class="text-xs" />
            </FormField>
        </FormSection>
    </div>

    <!-- SEO: Sub-sidebar layout -->
    <div v-if="['seo-settings', 'seo-robots', 'seo-webmaster'].includes(activeTab)" class="flex h-full w-full overflow-hidden">
        <aside
            aria-label="SEO sections"
            class="hidden h-full w-[260px] shrink-0 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground select-none md:flex"
        >
            <div class="shrink-0 border-b border-sidebar-border/70 px-4 py-3">
                <div class="flex h-7 items-center gap-2.5 px-1.5 text-foreground">
                    <PanelLeft class="h-5 w-5 shrink-0" aria-hidden="true" />
                    <h2 class="text-base font-medium">SEO</h2>
                </div>
            </div>
            <nav class="flex-1 space-y-1.5 overflow-y-auto p-4 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#cfd4dc] [&::-webkit-scrollbar-button]:hidden">
                <div>
                    <button
                        type="button"
                        :aria-expanded="seoGeneralOpen"
                        class="group flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 text-left text-sm font-medium transition-colors bg-sidebar-accent font-semibold text-foreground"
                        @click="seoGeneralOpen = !seoGeneralOpen"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <Settings class="h-4 w-4 shrink-0 text-foreground" aria-hidden="true" />
                            <span class="truncate leading-tight">General Settings</span>
                        </div>
                        <ChevronRight
                            class="h-3.5 w-3.5 shrink-0 text-muted-foreground transition-transform duration-200"
                            :class="{ 'rotate-90': seoGeneralOpen }"
                            aria-hidden="true"
                        />
                    </button>
                    <div v-if="seoGeneralOpen" class="mt-1.5 ml-4 border-l border-sidebar-border pl-3">
                        <ul class="space-y-1">
                            <li v-for="child in seoGeneralChildren" :key="child.id" class="relative">
                                <span
                                    v-if="activeTab === child.id"
                                    class="absolute -left-[13px] top-1/2 h-5 w-[2px] -translate-y-1/2 rounded-full bg-sidebar-primary"
                                    aria-hidden="true"
                                />
                                <button
                                    type="button"
                                    :aria-current="activeTab === child.id ? 'page' : undefined"
                                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm font-medium transition-colors"
                                    :class="activeTab === child.id ? 'bg-sidebar-accent font-semibold text-foreground' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-foreground'"
                                    @click="emit('select-tab', child.id)"
                                >
                                    <span class="truncate leading-tight">{{ child.label }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
        </aside>

        <div class="flex-1 overflow-y-auto p-6">
    <!-- SEO: General Settings -->
    <div v-if="activeTab === 'seo-settings'" class="space-y-6">
        <PageHeader title="General Settings">
            <template #actions>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save SEO Settings' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Global Meta & Indexing" description="Applied across public routes when no page-specific override matches.">
            <FormField label="Title Suffix" for-id="seo_title_suffix">
                <Input id="seo_title_suffix" v-model="form.seo_settings.title_suffix" placeholder=" — PDFTools" />
            </FormField>
            <FormField label="Default Meta Description" for-id="seo_default_desc">
                <Textarea id="seo_default_desc" v-model="form.seo_settings.default_description" rows="2" />
            </FormField>
            <FormField label="Default OpenGraph Image URL" for-id="seo_og_image">
                <Input id="seo_og_image" v-model="form.seo_settings.default_og_image" placeholder="https://..." />
            </FormField>
        </FormSection>
    </div>

    <!-- SEO: Robots.txt -->
    <div v-if="activeTab === 'seo-robots'" class="space-y-6">
        <PageHeader title="Robots.txt">
            <template #actions>
                <Button as="a" href="/robots.txt" target="_blank" variant="outline">
                    View robots.txt
                </Button>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Robots.txt' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Robots.txt Directives" description="Control how search engine crawlers access your site. Served live at /robots.txt.">
            <FormField label="robots.txt Content" for-id="seo_robots_txt" help="Served live at /robots.txt">
                <Textarea id="seo_robots_txt" v-model="form.seo_settings.robots_txt" rows="8" class="text-xs" />
            </FormField>
        </FormSection>
    </div>

    <!-- SEO: Webmaster Tools -->
    <div v-if="activeTab === 'seo-webmaster'" class="space-y-6">
        <PageHeader title="Webmaster Tools">
            <template #actions>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Webmaster Tools' }}
                </Button>
            </template>
        </PageHeader>

        <FormSection title="Search Engine Verification" description="Paste the verification meta tag content value from each webmaster console.">
            <FormField label="Google Search Console" for-id="seo_google_verification" help="Renders <meta name=&quot;google-site-verification&quot; content=&quot;...&quot;>">
                <Input id="seo_google_verification" v-model="form.seo_settings.google_verification" placeholder="e.g. abc123..." />
            </FormField>
            <FormField label="Bing Webmaster Tools" for-id="seo_bing_verification" help="Renders <meta name=&quot;msvalidate.01&quot; content=&quot;...&quot;>">
                <Input id="seo_bing_verification" v-model="form.seo_settings.bing_verification" placeholder="e.g. 123456..." />
            </FormField>
            <FormField label="Yandex Webmaster" for-id="seo_yandex_verification" help="Renders <meta name=&quot;yandex-verification&quot; content=&quot;...&quot;>">
                <Input id="seo_yandex_verification" v-model="form.seo_settings.yandex_verification" placeholder="e.g. 123456..." />
            </FormField>
            <FormField label="Pinterest Site Verification" for-id="seo_pinterest_verification" help="Renders <meta name=&quot;p:domain_verify&quot; content=&quot;...&quot;>">
                <Input id="seo_pinterest_verification" v-model="form.seo_settings.pinterest_verification" placeholder="e.g. 123456..." />
            </FormField>
        </FormSection>
    </div>
        </div>
    </div>

    <!-- SEO: Sitemap Settings -->
    <div v-if="activeTab === 'seo-sitemap'" class="space-y-6">
        <PageHeader title="Sitemap Settings">
            <template #actions>
                <Button as="a" href="/sitemap.xml" target="_blank" variant="outline">
                    View XML
                </Button>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Sitemap' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-4">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable XML Sitemap</p>
                        <p class="text-xs text-muted-foreground">Serve dynamic XML sitemap at /sitemap.xml.</p>
                    </div>
                    <Switch v-model="form.seo_settings.sitemap_enabled" />
                </div>
            </CardContent>
        </Card>

        <FormSection title="Content Sources &amp; SEO Defaults" description="Choose which content types are included and set default sitemap metadata.">
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Include Enabled Tools</p>
                    <p class="text-xs text-muted-foreground">Automatically include all active PDF &amp; image tool pages (priority 0.9).</p>
                </div>
                <Switch v-model="form.seo_settings.sitemap_include_tools" />
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Include Published Blog Posts</p>
                    <p class="text-xs text-muted-foreground">Include published blog posts with lastmod timestamps.</p>
                </div>
                <Switch v-model="form.seo_settings.sitemap_include_blog" />
            </div>
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Include Published Custom Pages</p>
                    <p class="text-xs text-muted-foreground">Include published CMS pages (/p/*) with lastmod timestamps.</p>
                </div>
                <Switch v-model="form.seo_settings.sitemap_include_pages" />
            </div>
            <div class="grid sm:grid-cols-2 gap-3 pt-2">
                <FormField label="Default Priority" for-id="sitemap_priority">
                    <Select v-model="form.seo_settings.sitemap_default_priority">
                        <SelectTrigger id="sitemap_priority">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="1.0">1.0 (Highest)</SelectItem>
                            <SelectItem value="0.9">0.9</SelectItem>
                            <SelectItem value="0.8">0.8 (Recommended)</SelectItem>
                            <SelectItem value="0.7">0.7</SelectItem>
                            <SelectItem value="0.5">0.5</SelectItem>
                            <SelectItem value="0.3">0.3</SelectItem>
                        </SelectContent>
                    </Select>
                </FormField>
                <FormField label="Default Change Frequency" for-id="sitemap_changefreq">
                    <Select v-model="form.seo_settings.sitemap_default_changefreq">
                        <SelectTrigger id="sitemap_changefreq">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="always">always</SelectItem>
                            <SelectItem value="hourly">hourly</SelectItem>
                            <SelectItem value="daily">daily</SelectItem>
                            <SelectItem value="weekly">weekly</SelectItem>
                            <SelectItem value="monthly">monthly</SelectItem>
                            <SelectItem value="yearly">yearly</SelectItem>
                            <SelectItem value="never">never</SelectItem>
                        </SelectContent>
                    </Select>
                </FormField>
            </div>
        </FormSection>

        <FormSection title="Exclude URL Paths" description="Exclude specific paths from /sitemap.xml (one path per line, e.g. /pricing).">
            <FormField label="Excluded Paths" for-id="sitemap_excluded_paths">
                <Textarea
                    id="sitemap_excluded_paths"
                    v-model="form.seo_settings.sitemap_excluded_paths"
                    rows="4"
                    class="text-xs"
                    placeholder="/pricing&#10;/contact"
                />
            </FormField>
        </FormSection>
    </div>

    <!-- SEO: Redirects -->
    <div v-if="activeTab === 'seo-redirects'" class="space-y-6">
        <PageHeader title="URL Redirects">
            <template #actions>
                <Button variant="outline" @click="addSeoRedirect">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Redirect
                </Button>
                <Button shortcut="⌘S" :loading="saving" @click="emit('save')">
                    {{ saving ? 'Saving...' : 'Save Redirects' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-3">
                <div v-for="(rule, idx) in form.seo_redirects" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center border-b pb-3 last:border-b-0">
                    <Input v-model="rule.from_path" placeholder="/old-url" class="sm:col-span-4 text-xs" />
                    <Input v-model="rule.to_url" placeholder="/new-url or https://..." class="sm:col-span-4 text-xs" />
                    <div class="sm:col-span-2">
                        <Select
                            :model-value="String(rule.status_code)"
                            @update:model-value="(v) => (rule.status_code = Number(v))"
                        >
                            <SelectTrigger class="text-xs">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="301">301</SelectItem>
                                <SelectItem value="302">302</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="sm:col-span-2 flex items-center justify-end gap-2">
                        <Switch v-model="rule.enabled" />
                        <Button variant="ghost" size="sm" @click="removeSeoRedirect(idx)">
                            <Trash2 class="w-4 h-4 text-destructive" />
                        </Button>
                    </div>
                </div>
                <p v-if="form.seo_redirects.length === 0" class="text-sm text-muted-foreground text-center py-4">
                    No redirects configured yet.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
