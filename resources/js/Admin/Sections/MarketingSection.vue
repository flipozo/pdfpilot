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
    Switch,
    Textarea,
} from '@flipozo/admin-ui';
import { CheckCircle2, Plus, Trash2 } from '@lucide/vue';

const props = defineProps({
    activeTab: { type: String, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);

const selectedLangCode = ref(props.form.languages[0]?.code || 'en');
const newTransKey = ref('');
const newTransVal = ref('');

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

const addSeoPage = () => {
    props.form.seo_pages.push({ path: '/new-page', title: '', description: '', noindex: false });
};

const removeSeoPage = (idx) => {
    props.form.seo_pages.splice(idx, 1);
};

const addSeoRedirect = () => {
    props.form.seo_redirects.push({ from_path: '/old-path', to_url: '/', status_code: 301, enabled: true });
};

const removeSeoRedirect = (idx) => {
    props.form.seo_redirects.splice(idx, 1);
};

const addLanguage = () => {
    const code = `lang${props.form.languages.length + 1}`;
    props.form.languages.push({ code, name: 'New Language', native_name: 'New Language', rtl: false, enabled: true, is_default: false });
    if (!props.form.translations[code]) {
        props.form.translations[code] = { ...(props.form.translations.en || {}) };
    }
};

const setDefaultLanguage = (idx) => {
    props.form.languages.forEach((l, i) => {
        l.is_default = i === idx;
        if (i === idx) l.enabled = true;
    });
};

const removeLanguage = (idx) => {
    if (props.form.languages.length <= 1) return;
    const removed = props.form.languages.splice(idx, 1)[0];
    if (removed?.is_default && props.form.languages[0]) {
        props.form.languages[0].is_default = true;
    }
};

const addTranslationKey = () => {
    const k = newTransKey.value.trim();
    if (!k) return;
    if (!props.form.translations[selectedLangCode.value]) {
        props.form.translations[selectedLangCode.value] = {};
    }
    props.form.translations[selectedLangCode.value][k] = newTransVal.value;
    newTransKey.value = '';
    newTransVal.value = '';
};
</script>

<template>
    <!-- Ads: Ad Slots -->
    <div v-if="activeTab === 'ads-slots'" class="space-y-6">
        <PageHeader title="Ad Slots" description="Manage HTML/AdSense snippets rendered across storefront placements.">
            <template #actions>
                <Button variant="outline" @click="addAdSlot">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Slot
                </Button>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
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
                            <select v-model="slot.placement" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                                <option value="header">Header Banner</option>
                                <option value="tool_top">Above Tool Workspace</option>
                                <option value="tool_bottom">Below Tool Workspace</option>
                                <option value="download">Download Page</option>
                                <option value="footer">Footer Banner</option>
                            </select>
                        </FormField>
                    </div>
                    <FormField label="Ad HTML / Script Code">
                        <Textarea v-model="slot.code" rows="3" class="font-mono text-xs" placeholder="<ins class='adsbygoogle' ...></ins>" />
                    </FormField>
                </CardContent>
            </Card>
        </div>
    </div>

    <!-- Ads: Ad settings -->
    <div v-if="activeTab === 'ads-settings'" class="space-y-6">
        <PageHeader title="Ad Settings" description="Global advertising controls, Pro ad-free toggle, AdSense ID, and ads.txt.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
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
                <Textarea id="ads_txt" v-model="form.ad_settings.ads_txt" rows="4" class="font-mono text-xs" />
            </FormField>
        </FormSection>
    </div>

    <!-- SEO: SEO settings -->
    <div v-if="activeTab === 'seo-settings'" class="space-y-6">
        <PageHeader title="SEO Settings" description="Configure default meta tags, XML sitemap, and robots.txt.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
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
            <div class="flex items-center justify-between py-2">
                <div>
                    <p class="text-sm font-medium">Enable XML Sitemap</p>
                    <p class="text-xs text-muted-foreground">Serve dynamic sitemap at /sitemap.xml.</p>
                </div>
                <Switch v-model="form.seo_settings.sitemap_enabled" />
            </div>
            <FormField label="robots.txt Content" for-id="seo_robots_txt" help="Served live at /robots.txt">
                <Textarea id="seo_robots_txt" v-model="form.seo_settings.robots_txt" rows="4" class="font-mono text-xs" />
            </FormField>
        </FormSection>
    </div>

    <!-- SEO: Page Titles And Descriptions -->
    <div v-if="activeTab === 'seo-pages'" class="space-y-6">
        <PageHeader title="Page Titles & Descriptions" description="Override <title>, meta description, and noindex per URL path.">
            <template #actions>
                <Button variant="outline" @click="addSeoPage">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Page Rule
                </Button>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Pages' }}
                </Button>
            </template>
        </PageHeader>

        <div class="space-y-4">
            <Card v-for="(pageRule, idx) in form.seo_pages" :key="idx">
                <CardContent class="pt-6 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <FormField label="Path" class="flex-1">
                            <Input v-model="pageRule.path" placeholder="/tools/merge-pdf" />
                        </FormField>
                        <div class="flex items-center gap-3 pt-5">
                            <label class="inline-flex items-center gap-2 text-xs">
                                <Switch v-model="pageRule.noindex" />
                                <span>noindex</span>
                            </label>
                            <Button variant="ghost" size="sm" @click="removeSeoPage(idx)">
                                <Trash2 class="w-4 h-4 text-destructive" />
                            </Button>
                        </div>
                    </div>
                    <FormField label="Meta Title">
                        <Input v-model="pageRule.title" />
                    </FormField>
                    <FormField label="Meta Description">
                        <Textarea v-model="pageRule.description" rows="2" />
                    </FormField>
                </CardContent>
            </Card>
        </div>
    </div>

    <!-- SEO: Redirects -->
    <div v-if="activeTab === 'seo-redirects'" class="space-y-6">
        <PageHeader title="URL Redirects" description="Manage 301/302 redirects enforced on incoming GET requests.">
            <template #actions>
                <Button variant="outline" @click="addSeoRedirect">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Redirect
                </Button>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Redirects' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-3">
                <div v-for="(rule, idx) in form.seo_redirects" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center border-b pb-3 last:border-b-0">
                    <Input v-model="rule.from_path" placeholder="/old-url" class="sm:col-span-4 font-mono text-xs" />
                    <Input v-model="rule.to_url" placeholder="/new-url or https://..." class="sm:col-span-4 font-mono text-xs" />
                    <select v-model.number="rule.status_code" class="sm:col-span-2 rounded-md border border-input bg-background px-2 py-2 text-xs">
                        <option :value="301">301</option>
                        <option :value="302">302</option>
                    </select>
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

    <!-- Localization: Languages -->
    <div v-if="activeTab === 'localization-languages'" class="space-y-6">
        <PageHeader title="Languages" description="Configure supported locales, RTL direction, and default language.">
            <template #actions>
                <Button variant="outline" @click="addLanguage">
                    <Plus class="w-4 h-4 mr-1.5" />
                    Add Language
                </Button>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Languages' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-3">
                <div v-for="(lang, idx) in form.languages" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center border-b pb-3 last:border-b-0">
                    <Input v-model="lang.code" placeholder="en" class="sm:col-span-2 font-mono text-xs" />
                    <Input v-model="lang.name" placeholder="English" class="sm:col-span-3 text-sm" />
                    <Input v-model="lang.native_name" placeholder="English" class="sm:col-span-3 text-sm" />
                    <div class="sm:col-span-4 flex items-center justify-end gap-2">
                        <label class="inline-flex items-center gap-1 text-xs">
                            <Switch v-model="lang.rtl" />
                            <span>RTL</span>
                        </label>
                        <label class="inline-flex items-center gap-1 text-xs">
                            <Switch v-model="lang.enabled" />
                            <span>On</span>
                        </label>
                        <Button size="sm" :variant="lang.is_default ? 'default' : 'outline'" @click="setDefaultLanguage(idx)">
                            {{ lang.is_default ? 'Default' : 'Set Default' }}
                        </Button>
                        <Button v-if="form.languages.length > 1" variant="ghost" size="sm" @click="removeLanguage(idx)">
                            <Trash2 class="w-4 h-4 text-destructive" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Localization: Translations -->
    <div v-if="activeTab === 'localization-translations'" class="space-y-6">
        <PageHeader title="Translations" description="Edit UI translation strings for each configured language.">
            <template #actions>
                <Button :disabled="saving" @click="emit('save')">
                    <CheckCircle2 class="w-4 h-4 mr-1.5" />
                    {{ saving ? 'Saving...' : 'Save Translations' }}
                </Button>
            </template>
        </PageHeader>

        <Card>
            <CardContent class="pt-6 space-y-4">
                <div class="flex items-center gap-3">
                    <label class="text-sm font-medium">Language:</label>
                    <select v-model="selectedLangCode" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option v-for="lang in form.languages" :key="lang.code" :value="lang.code">
                            {{ lang.name }} ({{ lang.code }})
                        </option>
                    </select>
                </div>

                <div class="space-y-2">
                    <div
                        v-for="(val, key) in (form.translations[selectedLangCode] || {})"
                        :key="key"
                        class="grid sm:grid-cols-12 gap-2 items-center"
                    >
                        <span class="sm:col-span-4 font-mono text-xs text-muted-foreground">{{ key }}</span>
                        <Input v-model="form.translations[selectedLangCode][key]" class="sm:col-span-8" />
                    </div>
                </div>

                <div class="pt-3 border-t flex flex-col sm:flex-row gap-2">
                    <Input v-model="newTransKey" placeholder="New key (e.g. hero.cta)" class="sm:w-56 font-mono text-xs" />
                    <Input v-model="newTransVal" placeholder="Translated text..." class="flex-1" />
                    <Button variant="outline" @click="addTranslationKey">
                        <Plus class="w-4 h-4 mr-1.5" />
                        Add Key
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
