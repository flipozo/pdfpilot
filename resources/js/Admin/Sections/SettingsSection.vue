<script setup>
import { ref } from 'vue';
import {
    Button,
    FormField,
    FormSection,
    Input,
    SettingsLayout,
    StatusBadge,
    Switch,
    Textarea,
    useToast,
} from '@flipozo/admin-ui';
import {
    BarChart3,
    CheckCircle2,
    Fingerprint,
    HardDrive,
    Mail,
    MailOpen,
    Palette,
    Send,
    Settings,
    ShieldCheck,
} from '@lucide/vue';
import { apiRequest } from '../api';

const props = defineProps({
    activeTab: { type: String, required: true },
    settings: { type: Object, required: true },
    adminUser: { type: Object, required: true },
    form: { type: Object, required: true },
    saving: { type: Boolean, default: false },
});

const emit = defineEmits(['update:activeTab', 'save']);

const toast = useToast();
const sendingTestEmail = ref(false);
const testEmailTo = ref(props.adminUser?.email || '');

const settingsNavItems = [
    { id: 'settings-general', label: 'General', description: 'Application identity, hosting mode, demo login, OAuth, and Stripe billing.', icon: Settings },
    { id: 'settings-appearance', label: 'Appearance', description: 'Brand name, primary accent color, navigation links, and footer.', icon: Palette },
    { id: 'settings-email', label: 'E-mail', description: 'Configure SMTP / transactional mailer settings and send a test email.', icon: Mail },
    { id: 'settings-email-templates', label: 'E-mail templates', description: 'Customize transactional email subjects and bodies.', icon: MailOpen },
    { id: 'settings-processing-engines', label: 'Processing engines', description: 'Upload limits, queue mode, PDF rendering driver, and CLI binaries.', icon: HardDrive },
    { id: 'settings-spam-protection', label: 'Spam protection', description: 'Honeypot, CAPTCHA provider, rate limits, and blocked email domains.', icon: Fingerprint },
    { id: 'settings-cookie-consent', label: 'Cookie consent', description: 'Configure the GDPR/privacy cookie consent banner shown on public pages.', icon: ShieldCheck },
    { id: 'settings-analytics', label: 'Analytics & custom code', description: 'Google Analytics and custom head/body HTML snippets.', icon: BarChart3 },
];

const sendTestEmail = async () => {
    sendingTestEmail.value = true;
    try {
        const res = await apiRequest('/admin/settings/test-email', 'POST', {
            to: testEmailTo.value,
        });
        toast.success('Test email sent', res.message);
    } catch (err) {
        toast.error('Test email failed', err.message);
    } finally {
        sendingTestEmail.value = false;
    }
};
</script>

<template>
    <SettingsLayout
        title="Settings"
        :items="settingsNavItems"
        :model-value="activeTab"
        @update:model-value="emit('update:activeTab', $event)"
    >
        <template #actions>
            <Button :disabled="saving" @click="emit('save')">
                <CheckCircle2 class="w-4 h-4 mr-1.5" />
                {{ saving ? 'Saving...' : 'Save Settings' }}
            </Button>
        </template>

        <!-- Settings: General -->
        <div v-if="activeTab === 'settings-general'" class="space-y-6">
            <FormSection title="Application Identity" description="Basic site name, canonical URL, and description.">
                <FormField label="Application Name" for-id="app_name">
                    <Input id="app_name" v-model="form.app_name" />
                </FormField>
                <FormField label="Application URL" for-id="app_url">
                    <Input id="app_url" v-model="form.app_url" type="url" />
                </FormField>
                <FormField label="Site Description" for-id="site_description">
                    <Input id="site_description" v-model="form.site_description" />
                </FormField>
            </FormSection>

            <FormSection title="Hosting & Authentication" description="Shared hosting compatibility and demo login controls.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Shared Hosting Mode</p>
                        <p class="text-xs text-muted-foreground">Disable tools requiring external CLI binaries and use pure-PHP fallbacks.</p>
                    </div>
                    <Switch v-model="form.shared_hosting" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">One-Click Demo Login</p>
                        <p class="text-xs text-muted-foreground">Show quick Admin &amp; User login buttons on /login.</p>
                    </div>
                    <Switch v-model="form.one_click_login" />
                </div>
            </FormSection>

            <FormSection title="OAuth & Billing" description="Socialite (Google & GitHub) and Stripe Cashier credentials.">
                <FormField label="Google Client ID" for-id="google_client_id">
                    <Input id="google_client_id" v-model="form.google_client_id" />
                </FormField>
                <FormField label="Google Client Secret" for-id="google_client_secret" :help="settings.google_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="google_client_secret" v-model="form.google_client_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="GitHub Client ID" for-id="github_client_id">
                    <Input id="github_client_id" v-model="form.github_client_id" />
                </FormField>
                <FormField label="GitHub Client Secret" for-id="github_client_secret" :help="settings.github_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="github_client_secret" v-model="form.github_client_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Stripe Publishable Key" for-id="stripe_key">
                    <Input id="stripe_key" v-model="form.stripe_key" />
                </FormField>
                <FormField label="Stripe Secret Key" for-id="stripe_secret" :help="settings.stripe_secret_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="stripe_secret" v-model="form.stripe_secret" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Pro Monthly Price ID" for-id="stripe_price_pro_monthly">
                    <Input id="stripe_price_pro_monthly" v-model="form.stripe_price_pro_monthly" placeholder="price_..." />
                </FormField>
                <FormField label="Pro Yearly Price ID" for-id="stripe_price_pro_yearly">
                    <Input id="stripe_price_pro_yearly" v-model="form.stripe_price_pro_yearly" placeholder="price_..." />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Appearance -->
        <div v-if="activeTab === 'settings-appearance'" class="space-y-6">
            <FormSection title="Branding & Theme" description="Applied to the public storefront header and footer.">
                <FormField label="Brand Name" for-id="brand_name">
                    <Input id="brand_name" v-model="form.appearance.brand_name" />
                </FormField>
                <FormField label="Primary Accent Color" for-id="primary_color">
                    <div class="flex items-center gap-3">
                        <input id="primary_color" v-model="form.appearance.primary_color" type="color" class="h-9 w-14 rounded border border-input cursor-pointer" />
                        <Input v-model="form.appearance.primary_color" class="max-w-xs font-mono" />
                    </div>
                </FormField>
                <FormField label="Footer Text" for-id="footer_text">
                    <Input id="footer_text" v-model="form.appearance.footer_text" />
                </FormField>
            </FormSection>

            <FormSection title="Navigation Visibility" description="Toggle optional links in the public header.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Show Pricing Link</p>
                        <p class="text-xs text-muted-foreground">Display the Pricing link in the top navigation bar.</p>
                    </div>
                    <Switch v-model="form.appearance.show_pricing" />
                </div>
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Show Scan to PDF Link</p>
                        <p class="text-xs text-muted-foreground">Display the Scan to PDF shortcut in the top navigation bar.</p>
                    </div>
                    <Switch v-model="form.appearance.show_scan_to_pdf" />
                </div>
            </FormSection>
        </div>

        <!-- Settings: E-mail -->
        <div v-if="activeTab === 'settings-email'" class="space-y-6">
            <FormSection title="Mail Transport" description="Writes MAIL_* values to .env and refreshes config.">
                <FormField label="Mailer Driver" for-id="mail_mailer">
                    <select id="mail_mailer" v-model="form.mail.mailer" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="log">log (Local / Debug)</option>
                        <option value="smtp">smtp</option>
                        <option value="sendmail">sendmail</option>
                        <option value="resend">resend</option>
                        <option value="postmark">postmark</option>
                    </select>
                </FormField>
                <FormField label="SMTP Host" for-id="mail_host">
                    <Input id="mail_host" v-model="form.mail.host" />
                </FormField>
                <FormField label="SMTP Port" for-id="mail_port">
                    <Input id="mail_port" v-model="form.mail.port" />
                </FormField>
                <FormField label="SMTP Username" for-id="mail_username">
                    <Input id="mail_username" v-model="form.mail.username" />
                </FormField>
                <FormField label="SMTP Password" for-id="mail_password" :help="settings.mail?.password_set ? 'Configured (leave blank to keep)' : 'Not configured'">
                    <Input id="mail_password" v-model="form.mail.password" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Encryption / Scheme" for-id="mail_scheme">
                    <select id="mail_scheme" v-model="form.mail.scheme" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="">None</option>
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                    </select>
                </FormField>
                <FormField label="From Address" for-id="mail_from_address">
                    <Input id="mail_from_address" v-model="form.mail.from_address" type="email" />
                </FormField>
                <FormField label="From Name" for-id="mail_from_name">
                    <Input id="mail_from_name" v-model="form.mail.from_name" />
                </FormField>
            </FormSection>

            <FormSection title="Send Test Email" description="Verify your active mail driver delivers messages properly.">
                <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-end">
                    <FormField label="Recipient Email" for-id="test_email_to" class="flex-1 w-full">
                        <Input id="test_email_to" v-model="testEmailTo" type="email" placeholder="you@example.com" />
                    </FormField>
                    <Button variant="outline" :disabled="sendingTestEmail || !testEmailTo" @click="sendTestEmail">
                        <Send class="w-4 h-4 mr-1.5" />
                        {{ sendingTestEmail ? 'Sending...' : 'Send Test Email' }}
                    </Button>
                </div>
            </FormSection>
        </div>

        <!-- Settings: E-mail templates -->
        <div v-if="activeTab === 'settings-email-templates'" class="space-y-6">
            <FormSection title="Welcome Email" description="Sent when a new user registers.">
                <FormField label="Subject" for-id="tpl_welcome_subject">
                    <Input id="tpl_welcome_subject" v-model="form.email_templates.welcome_subject" />
                </FormField>
                <FormField label="Body" for-id="tpl_welcome_body">
                    <Textarea id="tpl_welcome_body" v-model="form.email_templates.welcome_body" rows="4" />
                </FormField>
            </FormSection>

            <FormSection title="Email Verification" description="Sent to verify a user's email address.">
                <FormField label="Subject" for-id="tpl_verify_subject">
                    <Input id="tpl_verify_subject" v-model="form.email_templates.verify_email_subject" />
                </FormField>
                <FormField label="Body" for-id="tpl_verify_body">
                    <Textarea id="tpl_verify_body" v-model="form.email_templates.verify_email_body" rows="4" />
                </FormField>
            </FormSection>

            <FormSection title="Password Reset" description="Sent when a user requests a password reset link.">
                <FormField label="Subject" for-id="tpl_reset_subject">
                    <Input id="tpl_reset_subject" v-model="form.email_templates.reset_password_subject" />
                </FormField>
                <FormField label="Body" for-id="tpl_reset_body">
                    <Textarea id="tpl_reset_body" v-model="form.email_templates.reset_password_body" rows="4" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Processing engines -->
        <div v-if="activeTab === 'settings-processing-engines'" class="space-y-6">
            <FormSection title="Upload & Retention Limits" description="Global file size, count, and temporary file TTL settings.">
                <FormField label="Max File Size (MB)" for-id="max_file_size_mb">
                    <Input id="max_file_size_mb" v-model="form.max_file_size_mb" type="number" min="1" max="500" />
                </FormField>
                <FormField label="Max Files Per Job" for-id="max_files_per_job">
                    <Input id="max_files_per_job" v-model="form.max_files_per_job" type="number" min="1" max="100" />
                </FormField>
                <FormField label="Temporary File TTL (Minutes)" for-id="file_ttl_minutes">
                    <Input id="file_ttl_minutes" v-model="form.file_ttl_minutes" type="number" min="5" max="1440" />
                </FormField>
            </FormSection>

            <FormSection title="Queue & PDF Rendering" description="Choose synchronous or queued execution and HTML-to-PDF driver.">
                <FormField label="Queue Connection" for-id="queue_connection" help="Use 'sync' for instant processing without a queue worker.">
                    <select id="queue_connection" v-model="form.queue_connection" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="sync">sync (Instant)</option>
                        <option value="database">database (Worker)</option>
                        <option value="redis">redis (Worker)</option>
                    </select>
                </FormField>
                <FormField label="PDF Driver" for-id="pdf_driver">
                    <select id="pdf_driver" v-model="form.pdf_driver" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="dompdf">dompdf (Pure PHP)</option>
                        <option value="gotenberg">gotenberg</option>
                        <option value="browsershot">browsershot</option>
                    </select>
                </FormField>
                <FormField v-if="form.pdf_driver === 'gotenberg'" label="Gotenberg URL" for-id="gotenberg_url">
                    <Input id="gotenberg_url" v-model="form.gotenberg_url" placeholder="http://localhost:3000" />
                </FormField>
            </FormSection>

            <FormSection title="System Binaries" description="Paths or command names for optional CLI tools on VPS servers.">
                <div v-for="(info, key) in settings.binaries" :key="key" class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label :for="`bin_${key}`" class="text-sm font-medium uppercase">{{ key }}</label>
                        <StatusBadge :status="info.available ? 'success' : 'neutral'" :label="info.available ? 'Detected' : 'Not Found'" />
                    </div>
                    <Input :id="`bin_${key}`" v-model="form.binaries[key]" />
                </div>
            </FormSection>
        </div>

        <!-- Settings: Spam protection -->
        <div v-if="activeTab === 'settings-spam-protection'" class="space-y-6">
            <FormSection title="Bot & Abuse Prevention" description="Protect registration and tool endpoints from automated abuse.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Honeypot Protection</p>
                        <p class="text-xs text-muted-foreground">Reject hidden-field submissions from automated bots.</p>
                    </div>
                    <Switch v-model="form.spam_protection.honeypot_enabled" />
                </div>
                <FormField label="CAPTCHA Provider" for-id="captcha_provider">
                    <select id="captcha_provider" v-model="form.spam_protection.captcha_provider" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="none">None (Disabled)</option>
                        <option value="turnstile">Cloudflare Turnstile</option>
                        <option value="recaptcha">Google reCAPTCHA</option>
                    </select>
                </FormField>
                <FormField v-if="form.spam_protection.captcha_provider !== 'none'" label="Site Key" for-id="captcha_site_key">
                    <Input id="captcha_site_key" v-model="form.spam_protection.captcha_site_key" />
                </FormField>
                <FormField
                    v-if="form.spam_protection.captcha_provider !== 'none'"
                    label="Secret Key"
                    for-id="captcha_secret_key"
                    :help="settings.spam_protection?.captcha_secret_key_set ? 'Configured (leave blank to keep)' : 'Not configured'"
                >
                    <Input id="captcha_secret_key" v-model="form.spam_protection.captcha_secret_key" type="password" placeholder="••••••••" />
                </FormField>
                <FormField label="Tool Upload Rate Limit (Requests / Minute)" for-id="rate_limit_per_minute">
                    <Input id="rate_limit_per_minute" v-model="form.spam_protection.rate_limit_per_minute" type="number" min="1" max="1000" />
                </FormField>
                <FormField label="Blocked Email Domains (comma-separated)" for-id="blocked_email_domains" help="Example: mailinator.com, tempmail.com">
                    <Textarea id="blocked_email_domains" v-model="form.spam_protection.blocked_email_domains" rows="3" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Cookie consent -->
        <div v-if="activeTab === 'settings-cookie-consent'" class="space-y-6">
            <FormSection title="Consent Banner" description="Stored in database settings and rendered live in the storefront.">
                <div class="flex items-center justify-between py-2">
                    <div>
                        <p class="text-sm font-medium">Enable Cookie Consent Banner</p>
                        <p class="text-xs text-muted-foreground">Display the consent banner until a visitor accepts or declines.</p>
                    </div>
                    <Switch v-model="form.cookie_consent.enabled" />
                </div>
                <FormField label="Banner Title" for-id="cookie_title">
                    <Input id="cookie_title" v-model="form.cookie_consent.title" />
                </FormField>
                <FormField label="Banner Message" for-id="cookie_message">
                    <Textarea id="cookie_message" v-model="form.cookie_consent.message" rows="3" />
                </FormField>
                <FormField label="Accept Button Label" for-id="cookie_accept">
                    <Input id="cookie_accept" v-model="form.cookie_consent.accept_text" />
                </FormField>
                <FormField label="Decline Button Label" for-id="cookie_decline">
                    <Input id="cookie_decline" v-model="form.cookie_consent.decline_text" />
                </FormField>
                <FormField label="Privacy Policy URL" for-id="cookie_privacy_url">
                    <Input id="cookie_privacy_url" v-model="form.cookie_consent.privacy_url" />
                </FormField>
            </FormSection>
        </div>

        <!-- Settings: Analytics & custom code -->
        <div v-if="activeTab === 'settings-analytics'" class="space-y-6">
            <FormSection title="Tracking & Scripts" description="Rendered automatically in app.blade.php for public pages.">
                <FormField label="Google Analytics Measurement ID" for-id="ga_measurement_id" help="Example: G-XXXXXXXXXX">
                    <Input id="ga_measurement_id" v-model="form.analytics.ga_measurement_id" placeholder="G-XXXXXXXXXX" />
                </FormField>
                <FormField label="Custom <head> Code" for-id="custom_head_code" help="Injected before </head>">
                    <Textarea id="custom_head_code" v-model="form.analytics.custom_head_code" rows="4" class="font-mono text-xs" />
                </FormField>
                <FormField label="Custom <body> Footer Code" for-id="custom_body_code" help="Injected before </body>">
                    <Textarea id="custom_body_code" v-model="form.analytics.custom_body_code" rows="4" class="font-mono text-xs" />
                </FormField>
            </FormSection>
        </div>
    </SettingsLayout>
</template>
