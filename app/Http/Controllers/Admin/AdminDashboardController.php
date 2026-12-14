<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\CreditLedger;
use App\Models\CreditPack;
use App\Models\Faq;
use App\Models\MemberPlan;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RegionalPrice;
use App\Models\Setting;
use App\Models\TaxRate;
use App\Models\ToolJob;
use App\Models\User;
use App\Pdf\BinaryDetector;
use App\Rules\ValidCurrency;
use App\Services\BackupService;
use App\Services\InstallerService;
use App\Services\SiteDoctorService;
use App\Services\ToolAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminDashboardController extends Controller
{
    public function index(
        Request $request,
        BinaryDetector $detector,
        SiteDoctorService $doctor,
        ToolAvailability $availability,
        BackupService $backupService,
    ): View {
        $stats = [
            'total_users' => User::query()->count(),
            'total_jobs' => ToolJob::query()->count(),
            'jobs_today' => ToolJob::query()->where('created_at', '>=', now()->startOfDay())->count(),
            'failed_today' => ToolJob::query()
                ->where('created_at', '>=', now()->startOfDay())
                ->where('status', ToolJob::STATUS_FAILED)
                ->count(),
            'active_jobs' => ToolJob::query()
                ->whereIn('status', [ToolJob::STATUS_QUEUED, ToolJob::STATUS_PROCESSING])
                ->count(),
            'total_tools' => count(config('pdftools.tools', [])),
        ];

        $recentJobs = ToolJob::query()
            ->latest()
            ->limit(25)
            ->get(['id', 'tool', 'status', 'plan', 'tier', 'created_at', 'finished_at'])
            ->map(fn (ToolJob $job): array => [
                'id' => $job->id,
                'tool' => $job->tool,
                'status' => $job->status,
                'plan' => $job->plan,
                'tier' => $job->tier,
                'created_at' => $job->created_at?->toDateTimeString(),
            ]);

        $users = User::query()
            ->with('roles')
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'credits' => (int) $u->credits,
                'role' => $u->hasRole('admin') ? 'admin' : 'user',
                'verified' => $u->email_verified_at !== null,
                'created_at' => $u->created_at?->toDateTimeString(),
            ]);

        $binaries = [];
        foreach (array_keys(config('pdftools.binaries', [])) as $key) {
            $binaries[$key] = [
                'path' => (string) config("pdftools.binaries.{$key}", $key),
                'available' => $detector->hasBinary((string) $key),
            ];
        }

        $defaults = Setting::defaults();

        $settings = [
            'app_name' => (string) config('app.name', 'PDFTools'),
            'app_url' => (string) config('app.url', ''),
            'site_description' => (string) Setting::getValue('site_description', $defaults['site_description']),
            'shared_hosting' => (bool) config('pdftools.shared_hosting', false),
            'one_click_login' => (bool) config('auth.one_click_login', false),
            'max_file_size_mb' => (int) config('pdftools.max_file_size_mb', 20),
            'max_files_per_job' => (int) config('pdftools.max_files_per_job', 10),
            'file_ttl_minutes' => (int) config('pdftools.file_ttl_minutes', 60),
            'queue_connection' => (string) config('queue.default', 'sync'),
            'pdf_driver' => (string) config('pdftools.pdf_driver', 'dompdf'),
            'gotenberg_url' => (string) (config('pdftools.gotenberg_url') ?? ''),
            'google_client_id' => (string) (config('services.google.client_id') ?? ''),
            'google_secret_set' => filled(config('services.google.client_secret')),
            'github_client_id' => (string) (config('services.github.client_id') ?? ''),
            'github_secret_set' => filled(config('services.github.client_secret')),
            'facebook_client_id' => (string) (config('services.facebook.client_id') ?? ''),
            'facebook_secret_set' => filled(config('services.facebook.client_secret')),
            'apple_client_id' => (string) (config('services.apple.client_id') ?? ''),
            'apple_secret_set' => filled(config('services.apple.client_secret')),
            'stripe_key' => (string) (config('cashier.key') ?? env('STRIPE_KEY', '')),
            'stripe_secret_set' => filled(config('cashier.secret') ?? env('STRIPE_SECRET')),
            'stripe_price_pro_monthly' => (string) env('STRIPE_PRICE_PRO_MONTHLY', ''),
            'stripe_price_pro_yearly' => (string) env('STRIPE_PRICE_PRO_YEARLY', ''),
            'mail' => [
                'mailer' => (string) config('mail.default', 'log'),
                'host' => (string) config('mail.mailers.smtp.host', '127.0.0.1'),
                'port' => (string) config('mail.mailers.smtp.port', '2525'),
                'username' => (string) (config('mail.mailers.smtp.username') ?? ''),
                'password_set' => filled(config('mail.mailers.smtp.password')),
                'scheme' => (string) (config('mail.mailers.smtp.scheme') ?? ''),
                'from_address' => (string) config('mail.from.address', 'hello@example.com'),
                'from_name' => (string) config('mail.from.name', 'PDFTools'),
            ],
            'appearance' => array_merge($defaults['appearance'], (array) Setting::getValue('appearance', [])),
            'email_templates' => array_merge($defaults['email_templates'], (array) Setting::getValue('email_templates', [])),
            'mailing_settings' => array_merge($defaults['mailing_settings'], (array) Setting::getValue('mailing_settings', [])),
            'email_reminders' => array_merge($defaults['email_reminders'], (array) Setting::getValue('email_reminders', [])),
            'email_notifications' => array_replace_recursive($defaults['email_notifications'], (array) Setting::getValue('email_notifications', [])),
            'email_reminders' => array_merge($defaults['email_reminders'], (array) Setting::getValue('email_reminders', [])),
            'email_notifications' => array_replace_recursive($defaults['email_notifications'], (array) Setting::getValue('email_notifications', [])),
            'spam_protection' => array_merge($defaults['spam_protection'], (array) Setting::getValue('spam_protection', []), [
                'captcha_secret_key_set' => filled(Setting::getValue('captcha_secret_key')),
            ]),
            'cookie_consent' => array_merge($defaults['cookie_consent'], (array) Setting::getValue('cookie_consent', [])),
            'analytics' => array_merge($defaults['analytics'], (array) Setting::getValue('analytics', [])),
            'ad_settings' => array_merge($defaults['ad_settings'], (array) Setting::getValue('ad_settings', [])),
            'ad_slots' => Setting::getValue('ad_slots', $defaults['ad_slots']),
            'seo_settings' => array_merge($defaults['seo_settings'], (array) Setting::getValue('seo_settings', [])),
            'seo_pages' => Setting::getValue('seo_pages', $defaults['seo_pages']),
            'seo_redirects' => Setting::getValue('seo_redirects', $defaults['seo_redirects']),
            'contact_form' => array_merge($defaults['contact_form'], (array) Setting::getValue('contact_form', [])),
            'announcement_bar' => array_merge($defaults['announcement_bar'], (array) Setting::getValue('announcement_bar', [])),
            'header_settings' => array_merge([
                'sticky' => true,
                'show_brand_text' => true,
                'show_auth_buttons' => true,
                'cta_label' => 'Pricing',
                'cta_url' => '/pricing',
                'links' => [],
            ], (array) Setting::getValue('header_settings', [])),
            'footer_settings' => array_merge($defaults['footer_settings'], (array) Setting::getValue('footer_settings', [])),
            'header_layouts' => (array) Setting::getValue('header_layouts', []),
            'footer_layouts' => (array) Setting::getValue('footer_layouts', []),
            'payment_settings' => array_merge($defaults['payment_settings'], (array) Setting::getValue('payment_settings', []), [
                'payments_count' => Payment::query()->count(),
            ]),
            'store_settings' => array_merge($defaults['store_settings'], (array) Setting::getValue('store_settings', [])),
            'signin_settings' => array_merge($defaults['signin_settings'], (array) Setting::getValue('signin_settings', [])),
            'backup_settings' => array_merge($defaults['backup_settings'], (array) Setting::getValue('backup_settings', []), [
                'archive_password_set' => filled(config('backup.backup.password')),
            ]),
            'tool_overrides' => (array) Setting::getValue('tool_overrides', []),
            'binaries' => $binaries,
        ];

        $toolsCatalog = [];
        foreach (config('pdftools.tools', []) as $slug => $tool) {
            if (! is_array($tool)) {
                continue;
            }
            $toolsCatalog[] = $availability->applyOverrides((string) $slug, $tool);
        }

        $sales = [
            'plans' => Plan::query()->latest()->get(),
            'memberPlans' => MemberPlan::query()->with(['user:id,name,email', 'plan:id,name,slug'])->latest()->limit(100)->get(),
            'creditPacks' => CreditPack::query()->latest()->get(),
            'creditLedgers' => CreditLedger::query()->with(['user:id,name,email', 'creator:id,name'])->latest()->limit(100)->get(),
            'coupons' => Coupon::query()->latest()->get(),
            'regionalPrices' => RegionalPrice::query()->with('plan:id,name')->latest()->get(),
            'taxRates' => TaxRate::query()->latest()->get(),
            'payments' => Payment::query()->with(['user:id,name,email', 'plan:id,name', 'creditPack:id,name,credits'])->latest()->limit(100)->get(),
            'pendingPaymentsCount' => Payment::query()->where('status', 'pending')->count(),
        ];

        $content = [
            'pages' => Page::query()->latest()->get(['id', 'title', 'slug', 'content', 'meta_description', 'is_published', 'updated_at']),
            'blogCategories' => BlogCategory::query()->withCount('posts')->orderBy('name')->get(['id', 'name', 'slug', 'description']),
            'blogTags' => BlogTag::query()->withCount('posts')->orderBy('name')->get(['id', 'name', 'slug', 'description']),
            'blogPosts' => BlogPost::query()->with(['category:id,name,slug', 'tags:id,name,slug'])->latest()->get(['id', 'blog_category_id', 'title', 'slug', 'excerpt', 'content', 'is_published', 'published_at']),
            'faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'question', 'answer', 'category', 'sort_order', 'is_published']),
            'messages' => ContactMessage::query()->latest()->limit(100)->get(['id', 'name', 'email', 'subject', 'message', 'is_read', 'ip_address', 'created_at']),
            'unreadMessagesCount' => ContactMessage::query()->where('is_read', false)->count(),
        ];

        $mediaItems = Media::query()
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Media $m): array => [
                'id' => $m->id,
                'name' => $m->name,
                'file_name' => $m->file_name,
                'mime_type' => $m->mime_type,
                'size' => $m->size,
                'url' => $m->getUrl(),
                'collection' => $m->collection_name,
                'created_at' => $m->created_at?->toDateTimeString(),
            ]);

        $authUser = $request->user();

        return view('admin', [
            'stats' => $stats,
            'recentJobs' => $recentJobs,
            'users' => $users,
            'settings' => $settings,
            'toolsCatalog' => $toolsCatalog,
            'sales' => $sales,
            'content' => $content,
            'mediaItems' => $mediaItems,
            'backups' => $backupService->listBackups(),
            'doctor' => $doctor->diagnose(),
            'auditLogs' => $this->formatAuditLogs(),
            'adminUser' => [
                'name' => $authUser?->name ?? 'Admin',
                'email' => $authUser?->email ?? '',
                'role' => 'Admin',
            ],
        ]);
    }

    public function updateSettings(Request $request, InstallerService $installer): JsonResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:255'],
            'shared_hosting' => ['required', 'boolean'],
            'one_click_login' => ['required', 'boolean'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:500'],
            'max_files_per_job' => ['required', 'integer', 'min:1', 'max:100'],
            'file_ttl_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'queue_connection' => ['required', 'string', 'in:sync,database,redis'],
            'pdf_driver' => ['required', 'string', 'in:dompdf,gotenberg,browsershot'],
            'gotenberg_url' => ['nullable', 'string', 'max:255'],
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:255'],
            'github_client_id' => ['nullable', 'string', 'max:255'],
            'github_client_secret' => ['nullable', 'string', 'max:255'],
            'facebook_client_id' => ['nullable', 'string', 'max:255'],
            'facebook_client_secret' => ['nullable', 'string', 'max:255'],
            'apple_client_id' => ['nullable', 'string', 'max:255'],
            'apple_client_secret' => ['nullable', 'string', 'max:255'],
            'stripe_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret' => ['nullable', 'string', 'max:255'],
            'stripe_price_pro_monthly' => ['nullable', 'string', 'max:255'],
            'stripe_price_pro_yearly' => ['nullable', 'string', 'max:255'],
            'binaries' => ['nullable', 'array'],
            'binaries.*' => ['nullable', 'string', 'max:255'],
            'mail' => ['nullable', 'array'],
            'mail.mailer' => ['nullable', 'string', 'in:log,smtp,sendmail,resend,postmark'],
            'mail.host' => ['nullable', 'string', 'max:255'],
            'mail.port' => ['nullable', 'string', 'max:10'],
            'mail.username' => ['nullable', 'string', 'max:255'],
            'mail.password' => ['nullable', 'string', 'max:255'],
            'mail.scheme' => ['nullable', 'string', 'max:20'],
            'mail.from_address' => ['nullable', 'email', 'max:255'],
            'mail.from_name' => ['nullable', 'string', 'max:100'],
            'mailing_settings' => ['nullable', 'array'],
            'mailing_settings.reply_to_name' => ['nullable', 'string', 'max:100'],
            'mailing_settings.reply_to_email' => ['nullable', 'email', 'max:255'],
            'mailing_settings.email_footer' => ['nullable', 'string', 'max:10000'],
            'mailing_settings.admin_email' => ['nullable', 'email', 'max:255'],
            'email_reminders' => ['nullable', 'array'],
            'email_reminders.enabled' => ['nullable', 'boolean'],
            'email_reminders.trial_ending_enabled' => ['nullable', 'boolean'],
            'email_reminders.trial_ending_days' => ['nullable', 'integer', 'min:1', 'max:14'],
            'email_reminders.yearly_enabled' => ['nullable', 'boolean'],
            'email_reminders.yearly_days' => ['nullable', 'integer', 'min:7', 'max:90'],
            'email_reminders.half_yearly_enabled' => ['nullable', 'boolean'],
            'email_reminders.half_yearly_days' => ['nullable', 'integer', 'min:7', 'max:60'],
            'email_reminders.quarterly_enabled' => ['nullable', 'boolean'],
            'email_reminders.quarterly_days' => ['nullable', 'integer', 'min:7', 'max:60'],
            'email_reminders.monthly_enabled' => ['nullable', 'boolean'],
            'email_reminders.monthly_days' => ['nullable', 'integer', 'min:3', 'max:28'],
            'email_notifications' => ['nullable', 'array'],
            'email_notifications.*.enabled' => ['nullable', 'boolean'],
            'email_notifications.*.subject' => ['nullable', 'string', 'max:255'],
            'email_notifications.*.body_type' => ['nullable', 'string', 'in:default,custom'],
            'email_notifications.*.custom_body' => ['nullable', 'string', 'max:20000'],
            'email_reminders' => ['nullable', 'array'],
            'email_reminders.enabled' => ['nullable', 'boolean'],
            'email_reminders.trial_ending_enabled' => ['nullable', 'boolean'],
            'email_reminders.trial_ending_days' => ['nullable', 'integer', 'min:1', 'max:14'],
            'email_reminders.yearly_enabled' => ['nullable', 'boolean'],
            'email_reminders.yearly_days' => ['nullable', 'integer', 'min:7', 'max:90'],
            'email_reminders.half_yearly_enabled' => ['nullable', 'boolean'],
            'email_reminders.half_yearly_days' => ['nullable', 'integer', 'min:7', 'max:60'],
            'email_reminders.quarterly_enabled' => ['nullable', 'boolean'],
            'email_reminders.quarterly_days' => ['nullable', 'integer', 'min:7', 'max:60'],
            'email_reminders.monthly_enabled' => ['nullable', 'boolean'],
            'email_reminders.monthly_days' => ['nullable', 'integer', 'min:3', 'max:28'],
            'email_notifications' => ['nullable', 'array'],
            'email_notifications.*.enabled' => ['nullable', 'boolean'],
            'email_notifications.*.subject' => ['nullable', 'string', 'max:255'],
            'email_notifications.*.body_type' => ['nullable', 'string', 'in:default,custom'],
            'email_notifications.*.custom_body' => ['nullable', 'string', 'max:20000'],
            'appearance' => ['nullable', 'array'],
            'appearance.brand_name' => ['nullable', 'string', 'max:80'],
            'appearance.logo_url' => ['nullable', 'string', 'max:500'],
            'appearance.favicon_url' => ['nullable', 'string', 'max:500'],
            'appearance.primary_color' => ['nullable', 'string', 'max:20'],
            'appearance.footer_text' => ['nullable', 'string', 'max:255'],
            'appearance.show_pricing' => ['nullable', 'boolean'],
            'appearance.show_scan_to_pdf' => ['nullable', 'boolean'],
            'email_templates' => ['nullable', 'array'],
            'email_templates.*' => ['nullable', 'string', 'max:5000'],
            'spam_protection' => ['nullable', 'array'],
            'spam_protection.honeypot_enabled' => ['nullable', 'boolean'],
            'spam_protection.captcha_provider' => ['nullable', 'string', 'in:none,turnstile,recaptcha'],
            'spam_protection.captcha_site_key' => ['nullable', 'string', 'max:255'],
            'spam_protection.captcha_secret_key' => ['nullable', 'string', 'max:255'],
            'spam_protection.rate_limit_per_minute' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'spam_protection.blocked_email_domains' => ['nullable', 'string', 'max:2000'],
            'cookie_consent' => ['nullable', 'array'],
            'cookie_consent.enabled' => ['nullable', 'boolean'],
            'cookie_consent.title' => ['nullable', 'string', 'max:120'],
            'cookie_consent.message' => ['nullable', 'string', 'max:500'],
            'cookie_consent.accept_text' => ['nullable', 'string', 'max:40'],
            'cookie_consent.decline_text' => ['nullable', 'string', 'max:40'],
            'cookie_consent.privacy_url' => ['nullable', 'string', 'max:255'],
            'analytics' => ['nullable', 'array'],
            'analytics.ga_measurement_id' => ['nullable', 'string', 'max:60'],
            'analytics.custom_head_code' => ['nullable', 'string', 'max:10000'],
            'analytics.custom_body_code' => ['nullable', 'string', 'max:10000'],
            'ad_settings' => ['nullable', 'array'],
            'ad_settings.enabled' => ['nullable', 'boolean'],
            'ad_settings.hide_ads_for_pro' => ['nullable', 'boolean'],
            'ad_settings.adsense_publisher_id' => ['nullable', 'string', 'max:100'],
            'ad_settings.ads_txt' => ['nullable', 'string', 'max:10000'],
            'ad_slots' => ['nullable', 'array'],
            'ad_slots.*.id' => ['required_with:ad_slots', 'string', 'max:80'],
            'ad_slots.*.name' => ['required_with:ad_slots', 'string', 'max:120'],
            'ad_slots.*.placement' => ['required_with:ad_slots', 'string', 'in:header,tool_top,tool_bottom,footer,download'],
            'ad_slots.*.code' => ['nullable', 'string', 'max:10000'],
            'ad_slots.*.enabled' => ['nullable', 'boolean'],
            'seo_settings' => ['nullable', 'array'],
            'seo_settings.title_suffix' => ['nullable', 'string', 'max:100'],
            'seo_settings.default_description' => ['nullable', 'string', 'max:500'],
            'seo_settings.default_og_image' => ['nullable', 'string', 'max:500'],
            'seo_settings.sitemap_enabled' => ['nullable', 'boolean'],
            'seo_settings.sitemap_include_tools' => ['nullable', 'boolean'],
            'seo_settings.sitemap_include_blog' => ['nullable', 'boolean'],
            'seo_settings.sitemap_include_pages' => ['nullable', 'boolean'],
            'seo_settings.sitemap_default_priority' => ['nullable', 'numeric', 'min:0.1', 'max:1.0'],
            'seo_settings.sitemap_default_changefreq' => ['nullable', 'string', 'in:always,hourly,daily,weekly,monthly,yearly,never'],
            'seo_settings.sitemap_excluded_paths' => ['nullable', 'string', 'max:5000'],
            'seo_settings.robots_txt' => ['nullable', 'string', 'max:10000'],
            'seo_settings.google_verification' => ['nullable', 'string', 'max:255'],
            'seo_settings.bing_verification' => ['nullable', 'string', 'max:255'],
            'seo_settings.yandex_verification' => ['nullable', 'string', 'max:255'],
            'seo_settings.pinterest_verification' => ['nullable', 'string', 'max:255'],
            'seo_pages' => ['nullable', 'array'],
            'seo_pages.*.path' => ['required_with:seo_pages', 'string', 'max:255'],
            'seo_pages.*.title' => ['required_with:seo_pages', 'string', 'max:255'],
            'seo_pages.*.description' => ['nullable', 'string', 'max:500'],
            'seo_pages.*.noindex' => ['nullable', 'boolean'],
            'seo_redirects' => ['nullable', 'array'],
            'seo_redirects.*.from_path' => ['required_with:seo_redirects', 'string', 'max:255'],
            'seo_redirects.*.to_url' => ['required_with:seo_redirects', 'string', 'max:500'],
            'seo_redirects.*.status_code' => ['required_with:seo_redirects', 'integer', 'in:301,302'],
            'seo_redirects.*.enabled' => ['nullable', 'boolean'],
            'languages' => ['nullable', 'array'],
            'languages.*.code' => ['required_with:languages', 'string', 'max:12'],
            'languages.*.name' => ['required_with:languages', 'string', 'max:80'],
            'languages.*.native_name' => ['nullable', 'string', 'max:80'],
            'languages.*.rtl' => ['nullable', 'boolean'],
            'languages.*.enabled' => ['nullable', 'boolean'],
            'languages.*.is_default' => ['nullable', 'boolean'],
            'translations' => ['nullable', 'array'],
            'contact_form' => ['nullable', 'array'],
            'contact_form.enabled' => ['nullable', 'boolean'],
            'contact_form.title' => ['nullable', 'string', 'max:160'],
            'contact_form.subtitle' => ['nullable', 'string', 'max:500'],
            'contact_form.recipient_email' => ['nullable', 'email', 'max:255'],
            'contact_form.success_message' => ['nullable', 'string', 'max:500'],
            'announcement_bar' => ['nullable', 'array'],
            'announcement_bar.enabled' => ['nullable', 'boolean'],
            'announcement_bar.text' => ['nullable', 'string', 'max:255'],
            'announcement_bar.link_text' => ['nullable', 'string', 'max:80'],
            'announcement_bar.link_url' => ['nullable', 'string', 'max:255'],
            'announcement_bar.bg_color' => ['nullable', 'string', 'max:20'],
            'announcement_bar.dismissible' => ['nullable', 'boolean'],
            'header_settings' => ['nullable', 'array'],
            'header_settings.sticky' => ['boolean'],
            'header_settings.show_brand_text' => ['boolean'],
            'header_settings.show_auth_buttons' => ['boolean'],
            'header_settings.cta_label' => ['nullable', 'string', 'max:60'],
            'header_settings.cta_url' => ['nullable', 'string', 'max:255'],
            'header_settings.links' => ['nullable', 'array'],
            'header_settings.links.*.label' => ['required_with:header_settings.links', 'string', 'max:80'],
            'header_settings.links.*.url' => ['required_with:header_settings.links', 'string', 'max:255'],
            'footer_settings' => ['nullable', 'array'],
            'footer_settings.description' => ['nullable', 'string', 'max:255'],
            'footer_settings.copyright' => ['nullable', 'string', 'max:255'],
            'footer_settings.links' => ['nullable', 'array'],
            'footer_settings.links.*.label' => ['required_with:footer_settings.links', 'string', 'max:80'],
            'footer_settings.links.*.url' => ['required_with:footer_settings.links', 'string', 'max:255'],
            'header_layouts' => ['nullable', 'array', 'max:25'],
            'footer_layouts' => ['nullable', 'array', 'max:25'],
            'payment_settings' => ['nullable', 'array'],
            'payment_settings.currency' => ['nullable', 'string', 'size:3', new ValidCurrency],
            'payment_settings.number_format' => ['nullable', 'string', 'in:comma_dot,dot_comma'],
            'payment_settings.currency_format' => ['nullable', 'string', 'in:symbol_before,symbol_after,iso_before,iso_after,symbol_iso,iso_symbol,iso_symbol_before'],
            'payment_settings.stripe_enabled' => ['nullable', 'boolean'],
            'payment_settings.invoice_prefix' => ['nullable', 'string', 'max:20'],
            'payment_settings.min_receipt_number' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'payment_settings.gateway_order' => ['nullable', 'array'],
            'payment_settings.gateway_order.*' => ['string', 'max:40'],
            'payment_settings.gateways' => ['nullable', 'array'],
            'store_settings' => ['nullable', 'array'],
            'store_settings.store_name' => ['nullable', 'string', 'max:120'],
            'store_settings.support_email' => ['nullable', 'email', 'max:255'],
            'store_settings.business_address' => ['nullable', 'string', 'max:500'],
            'store_settings.tax_id' => ['nullable', 'string', 'max:80'],
            'store_settings.prices_include_tax' => ['nullable', 'boolean'],
            'store_settings.enable_coupons' => ['nullable', 'boolean'],
            'store_settings.enable_regional_pricing' => ['nullable', 'boolean'],
            'store_settings.receipt_footer' => ['nullable', 'string', 'max:500'],
            'signin_settings' => ['nullable', 'array'],
            'signin_settings.registration_enabled' => ['nullable', 'boolean'],
            'signin_settings.require_email_verification' => ['nullable', 'boolean'],
            'signin_settings.social_login_enabled' => ['nullable', 'boolean'],
            'signin_settings.google_enabled' => ['nullable', 'boolean'],
            'signin_settings.github_enabled' => ['nullable', 'boolean'],
            'signin_settings.facebook_enabled' => ['nullable', 'boolean'],
            'signin_settings.apple_enabled' => ['nullable', 'boolean'],
            'signin_settings.google_storage' => ['nullable', 'string', 'in:database,env'],
            'signin_settings.github_storage' => ['nullable', 'string', 'in:database,env'],
            'signin_settings.facebook_storage' => ['nullable', 'string', 'in:database,env'],
            'signin_settings.apple_storage' => ['nullable', 'string', 'in:database,env'],
            'backup_settings' => ['nullable', 'array'],
            'backup_settings.default_scope' => ['nullable', 'string', 'in:db,files,full'],
            'backup_settings.schedule_enabled' => ['nullable', 'boolean'],
            'backup_settings.schedule_frequency' => ['nullable', 'string', 'in:daily,weekly'],
            'backup_settings.schedule_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'backup_settings.verify_backup' => ['nullable', 'boolean'],
            'backup_settings.encryption_enabled' => ['nullable', 'boolean'],
            'backup_settings.archive_password' => ['nullable', 'string', 'max:255'],
            'backup_settings.keep_all_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'backup_settings.keep_daily_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'backup_settings.keep_weekly_weeks' => ['nullable', 'integer', 'min:0', 'max:520'],
            'backup_settings.keep_monthly_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'backup_settings.keep_yearly_years' => ['nullable', 'integer', 'min:0', 'max:50'],
            'backup_settings.max_storage_mb' => ['nullable', 'integer', 'min:0', 'max:1048576'],
            'tool_overrides' => ['nullable', 'array'],
        ]);

        $envUpdates = [
            'APP_NAME' => $validated['app_name'],
            'PDFTOOLS_SHARED_HOSTING' => $validated['shared_hosting'] ? 'true' : 'false',
            'ONE_CLICK_LOGIN_ENABLED' => $validated['one_click_login'] ? 'true' : 'false',
            'PDFTOOLS_MAX_FILE_MB' => (string) $validated['max_file_size_mb'],
            'PDFTOOLS_MAX_FILES' => (string) $validated['max_files_per_job'],
            'PDFTOOLS_TTL_MINUTES' => (string) $validated['file_ttl_minutes'],
            'QUEUE_CONNECTION' => $validated['queue_connection'],
            'PDFTOOLS_PDF_DRIVER' => $validated['pdf_driver'],
            'PDFTOOLS_GOTENBERG_URL' => (string) ($validated['gotenberg_url'] ?? ''),
            'GOOGLE_CLIENT_ID' => (string) ($validated['google_client_id'] ?? ''),
            'GITHUB_CLIENT_ID' => (string) ($validated['github_client_id'] ?? ''),
            'FACEBOOK_CLIENT_ID' => (string) ($validated['facebook_client_id'] ?? ''),
            'APPLE_CLIENT_ID' => (string) ($validated['apple_client_id'] ?? ''),
            'STRIPE_KEY' => (string) ($validated['stripe_key'] ?? ''),
            'STRIPE_PRICE_PRO_MONTHLY' => (string) ($validated['stripe_price_pro_monthly'] ?? ''),
            'STRIPE_PRICE_PRO_YEARLY' => (string) ($validated['stripe_price_pro_yearly'] ?? ''),
        ];

        if (! empty($validated['app_url'])) {
            $envUpdates['APP_URL'] = rtrim($validated['app_url'], '/');
        }

        if (isset($validated['mail']) && is_array($validated['mail'])) {
            $mail = $validated['mail'];
            $envUpdates['MAIL_MAILER'] = (string) ($mail['mailer'] ?? 'log');
            $envUpdates['MAIL_HOST'] = (string) ($mail['host'] ?? '127.0.0.1');
            $envUpdates['MAIL_PORT'] = (string) ($mail['port'] ?? '2525');
            $envUpdates['MAIL_USERNAME'] = (string) ($mail['username'] ?? '');
            $envUpdates['MAIL_SCHEME'] = (string) ($mail['scheme'] ?? '');
            $envUpdates['MAIL_FROM_ADDRESS'] = (string) ($mail['from_address'] ?? 'hello@example.com');
            $envUpdates['MAIL_FROM_NAME'] = (string) ($mail['from_name'] ?? $validated['app_name']);

            if (filled($mail['password'] ?? null)) {
                $envUpdates['MAIL_PASSWORD'] = (string) $mail['password'];
            }
        }

        if (filled($validated['google_client_secret'] ?? null)) {
            $envUpdates['GOOGLE_CLIENT_SECRET'] = (string) $validated['google_client_secret'];
        }
        if (filled($validated['github_client_secret'] ?? null)) {
            $envUpdates['GITHUB_CLIENT_SECRET'] = (string) $validated['github_client_secret'];
        }
        if (filled($validated['facebook_client_secret'] ?? null)) {
            $envUpdates['FACEBOOK_CLIENT_SECRET'] = (string) $validated['facebook_client_secret'];
        }
        if (filled($validated['apple_client_secret'] ?? null)) {
            $envUpdates['APPLE_CLIENT_SECRET'] = (string) $validated['apple_client_secret'];
        }
        if (filled($validated['stripe_secret'] ?? null)) {
            $envUpdates['STRIPE_SECRET'] = (string) $validated['stripe_secret'];
        }
        if (filled($validated['backup_settings']['archive_password'] ?? null)) {
            $envUpdates['BACKUP_ARCHIVE_PASSWORD'] = (string) $validated['backup_settings']['archive_password'];
        }

        $binaryEnvMap = [
            'qpdf' => 'PDFTOOLS_QPDF',
            'gs' => 'PDFTOOLS_GS',
            'pdftotext' => 'PDFTOOLS_PDFTOTEXT',
            'pdftoppm' => 'PDFTOOLS_PDFTOPPM',
            'soffice' => 'PDFTOOLS_SOFFICE',
            'ocrmypdf' => 'PDFTOOLS_OCRMYPDF',
            'python' => 'PDFTOOLS_PYTHON',
            'magick' => 'PDFTOOLS_MAGICK',
        ];

        foreach ($binaryEnvMap as $key => $envKey) {
            if (isset($validated['binaries'][$key])) {
                $envUpdates[$envKey] = (string) $validated['binaries'][$key];
            }
        }

        $envChanged = $installer->writeEnv($envUpdates);

        $dbSettings = [
            'site_description' => (string) ($validated['site_description'] ?? ''),
        ];

        $appearance = isset($validated['appearance'])
            ? $validated['appearance']
            : (array) Setting::getValue('appearance', Setting::defaults()['appearance']);
        $appearance['brand_name'] = $validated['app_name'];
        $dbSettings['appearance'] = $appearance;
        if (isset($validated['email_templates'])) {
            $dbSettings['email_templates'] = $validated['email_templates'];
        }
        if (isset($validated['mailing_settings'])) {
            $dbSettings['mailing_settings'] = $validated['mailing_settings'];
        }
        if (isset($validated['email_reminders'])) {
            $dbSettings['email_reminders'] = $validated['email_reminders'];
        }
        if (isset($validated['email_notifications'])) {
            $dbSettings['email_notifications'] = $validated['email_notifications'];
        }
        if (isset($validated['email_reminders'])) {
            $dbSettings['email_reminders'] = $validated['email_reminders'];
        }
        if (isset($validated['email_notifications'])) {
            $dbSettings['email_notifications'] = $validated['email_notifications'];
        }
        if (isset($validated['spam_protection'])) {
            $spam = $validated['spam_protection'];
            $secret = $spam['captcha_secret_key'] ?? null;
            unset($spam['captcha_secret_key'], $spam['captcha_secret_key_set']);
            $dbSettings['spam_protection'] = $spam;
            if (filled($secret)) {
                $dbSettings['captcha_secret_key'] = (string) $secret;
            }
        }
        if (isset($validated['cookie_consent'])) {
            $dbSettings['cookie_consent'] = $validated['cookie_consent'];
        }
        if (isset($validated['analytics'])) {
            $dbSettings['analytics'] = $validated['analytics'];
        }
        if (isset($validated['ad_settings'])) {
            $dbSettings['ad_settings'] = $validated['ad_settings'];
        }
        if (isset($validated['ad_slots'])) {
            $dbSettings['ad_slots'] = array_values($validated['ad_slots']);
        }
        if (isset($validated['seo_settings'])) {
            $dbSettings['seo_settings'] = $validated['seo_settings'];
        }
        if (isset($validated['seo_pages'])) {
            $dbSettings['seo_pages'] = array_values($validated['seo_pages']);
        }
        if (isset($validated['seo_redirects'])) {
            $dbSettings['seo_redirects'] = array_values($validated['seo_redirects']);
        }
        if (isset($validated['languages'])) {
            $dbSettings['languages'] = array_values($validated['languages']);
        }
        if (isset($validated['translations']) && is_array($validated['translations'])) {
            $this->saveLangFiles($validated['translations']);
        }
        if (isset($validated['contact_form'])) {
            $dbSettings['contact_form'] = $validated['contact_form'];
        }
        if (isset($validated['announcement_bar'])) {
            $dbSettings['announcement_bar'] = $validated['announcement_bar'];
        }
        if (isset($validated['header_settings'])) {
            $dbSettings['header_settings'] = $validated['header_settings'];
        }
        if (isset($validated['footer_settings'])) {
            $dbSettings['footer_settings'] = $validated['footer_settings'];
        }
        if (isset($validated['header_layouts'])) {
            $dbSettings['header_layouts'] = array_values($validated['header_layouts']);
        }
        if (isset($validated['footer_layouts'])) {
            $dbSettings['footer_layouts'] = array_values($validated['footer_layouts']);
        }
        if (isset($validated['payment_settings'])) {
            $paymentSettings = $validated['payment_settings'];
            if (! empty($paymentSettings['currency'])) {
                $paymentSettings['currency'] = strtoupper((string) $paymentSettings['currency']);
            }
            $dbSettings['payment_settings'] = $paymentSettings;
        }
        if (isset($validated['store_settings'])) {
            $dbSettings['store_settings'] = $validated['store_settings'];
        }
        if (isset($validated['signin_settings'])) {
            $dbSettings['signin_settings'] = $validated['signin_settings'];
        }
        if (isset($validated['backup_settings'])) {
            $backup = $validated['backup_settings'];
            unset($backup['archive_password'], $backup['archive_password_set']);
            $dbSettings['backup_settings'] = $backup;
        }
        if (isset($validated['tool_overrides'])) {
            $dbSettings['tool_overrides'] = $validated['tool_overrides'];
        }

        Setting::setMany($dbSettings);
        if ($envChanged) {
            Artisan::call('config:clear');
        }

        $this->logAdminActivity($request, 'settings.updated', 'settings', [
            'env_keys' => array_keys($envUpdates),
            'db_keys' => array_keys($dbSettings),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Settings saved successfully.',
        ]);
    }

    public function sendTestEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'email', 'max:255'],
        ]);

        try {
            $appName = (string) config('app.name', 'PDFTools');
            Mail::raw(
                "This is a test email from {$appName} Admin.",
                function ($message) use ($validated, $appName): void {
                    $message->to($validated['to'])
                        ->subject("{$appName} — Test Email");
                },
            );

            $this->logAdminActivity($request, 'email.test_sent', $validated['to']);

            return response()->json([
                'ok' => true,
                'message' => "Test email sent to {$validated['to']} (mailer: ".config('mail.default').').',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Failed to send test email: '.$e->getMessage(),
            ], 422);
        }
    }

    public function runCleanup(Request $request): JsonResponse
    {
        return $this->runSystemTool($request, 'cleanup-jobs');
    }

    public function updateUserRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:admin,user'],
        ]);

        if ($request->user()?->id === $user->id && $validated['role'] !== 'admin') {
            return response()->json([
                'ok' => false,
                'message' => 'You cannot remove your own admin role.',
            ], 422);
        }

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('user', 'web');
        $user->syncRoles([$validated['role']]);

        $this->logAdminActivity($request, 'user.role_updated', $user->email, [
            'user_id' => $user->id,
            'role' => $validated['role'],
        ]);

        return response()->json([
            'ok' => true,
            'role' => $validated['role'],
        ]);
    }

    public function runSiteDoctor(Request $request, SiteDoctorService $doctor): JsonResponse
    {
        $report = $doctor->diagnose();

        $this->logAdminActivity($request, 'site_doctor.checked', 'system', $report['summary']);

        return response()->json([
            'ok' => true,
            'report' => $report,
        ]);
    }

    public function uploadUpdate(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);

        if (! class_exists(\ZipArchive::class)) {
            return response()->json([
                'message' => 'The PHP zip extension (ZipArchive) is required to apply updates.',
            ], 422);
        }

        $zipPath = $request->file('file')->getRealPath();
        $zip = new \ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return response()->json([
                'message' => 'Could not open the uploaded ZIP archive.',
            ], 422);
        }

        $protectedPrefixes = ['.env', 'storage/', 'public/uploads/', 'database/database.sqlite', '.git/'];
        $basePath = base_path();
        $filesUpdated = 0;

        // Detect optional single top-level wrapper directory (e.g. pdfpilot-1.1.0/)
        $topLevelDirs = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', $zip->getNameIndex($i));
            $firstSegment = explode('/', ltrim($name, '/'))[0] ?? '';
            if ($firstSegment !== '') {
                $topLevelDirs[$firstSegment] = true;
            }
        }
        $stripPrefix = '';
        if (count($topLevelDirs) === 1) {
            $onlyDir = array_key_first($topLevelDirs);
            if (! in_array($onlyDir, ['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'vendor'], true)) {
                $stripPrefix = $onlyDir.'/';
            }
        }

        Artisan::call('down');

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $rawName = str_replace('\\', '/', $zip->getNameIndex($i));
                if (str_ends_with($rawName, '/')) {
                    continue;
                }

                $relative = ltrim($rawName, '/');
                if ($stripPrefix !== '' && str_starts_with($relative, $stripPrefix)) {
                    $relative = substr($relative, strlen($stripPrefix));
                }

                if ($relative === '' || str_contains($relative, '..')) {
                    continue;
                }

                $isProtected = false;
                foreach ($protectedPrefixes as $prefix) {
                    if ($relative === rtrim($prefix, '/') || str_starts_with($relative, $prefix)) {
                        $isProtected = true;
                        break;
                    }
                }
                if ($isProtected) {
                    continue;
                }

                $targetPath = $basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $targetDir = dirname($targetPath);
                if (! is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }

                $stream = $zip->getStream($zip->getNameIndex($i));
                if ($stream !== false) {
                    file_put_contents($targetPath, stream_get_contents($stream));
                    fclose($stream);
                    $filesUpdated++;
                }
            }

            $zip->close();

            $this->syncMissingEnvKeys();

            Artisan::call('migrate', ['--force' => true]);
            $migrationOutput = trim(Artisan::output());
            Artisan::call('optimize:clear');

            AuditLog::record($request->user(), 'system.update_uploaded', [
                'files_updated' => $filesUpdated,
            ], $request);

            return response()->json([
                'ok' => true,
                'message' => "Update applied ({$filesUpdated} files updated).",
                'files_updated' => $filesUpdated,
                'migration_output' => $migrationOutput,
            ]);
        } catch (Throwable $e) {
            $zip->close();

            return response()->json([
                'message' => 'Update failed: '.$e->getMessage(),
            ], 500);
        } finally {
            Artisan::call('up');
        }
    }

    private function syncMissingEnvKeys(): void
    {
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');
        if (! file_exists($envPath) || ! file_exists($examplePath)) {
            return;
        }

        $envContent = file_get_contents($envPath) ?: '';
        $exampleLines = file($examplePath, FILE_IGNORE_NEW_LINES) ?: [];
        $toAppend = [];

        foreach ($exampleLines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
                continue;
            }
            $key = trim(explode('=', $trimmed, 2)[0]);
            if ($key !== '' && ! preg_match('/^'.preg_quote($key, '/').'=/m', $envContent)) {
                $toAppend[] = $trimmed;
            }
        }

        if ($toAppend !== []) {
            $prefix = str_ends_with($envContent, "\n") ? '' : "\n";
            file_put_contents($envPath, $envContent.$prefix.implode("\n", $toAppend)."\n");
        }
    }

    public function runSystemTool(Request $request, string $action, ?BackupService $backupService = null): JsonResponse
    {
        $backupService ??= app(BackupService::class);
        $allowed = [
            'clear-cache',
            'cache-config',
            'cleanup-jobs',
            'retry-failed-jobs',
            'flush-failed-jobs',
            'storage-link',
            'clear-logs',
            'run-backup',
            'run-backup-files',
            'run-backup-full',
            'clean-backups',
            'monitor-backups',
        ];

        if (! in_array($action, $allowed, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Unknown system tool action.',
            ], 404);
        }

        try {
            $message = match ($action) {
                'clear-cache' => $this->runArtisanTool('optimize:clear', 'All application caches cleared.'),
                'cache-config' => $this->runCacheOptimize(),
                'cleanup-jobs' => $this->runArtisanTool('pdftools:cleanup', 'Expired and abandoned jobs cleaned up.'),
                'retry-failed-jobs' => $this->runArtisanTool('queue:retry', 'Failed queue jobs queued for retry.', ['id' => ['all']]),
                'flush-failed-jobs' => $this->runArtisanTool('queue:flush', 'Failed queue jobs flushed.'),
                'storage-link' => $this->runArtisanTool('storage:link', 'Storage symlink verified/created.'),
                'clear-logs' => $this->clearLogFile(),
                'run-backup' => $backupService->runBackup('db'),
                'run-backup-files' => $backupService->runBackup('files'),
                'run-backup-full' => $backupService->runBackup('full'),
                'clean-backups' => $backupService->cleanBackups(),
                'monitor-backups' => $backupService->monitorBackups(),
            };

            $this->logAdminActivity($request, 'system_tool.executed', $action);

            return response()->json([
                'ok' => true,
                'message' => $message,
                'backups' => $backupService->listBackups(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $action = trim((string) $request->query('action', ''));

        return response()->json([
            'ok' => true,
            'logs' => $this->formatAuditLogs($search, $action),
        ]);
    }

    public function clearAuditLogs(Request $request): JsonResponse
    {
        Activity::query()->delete();
        $this->logAdminActivity($request, 'audit_log.cleared', 'activity_log');

        return response()->json([
            'ok' => true,
            'message' => 'Activity log cleared.',
            'logs' => $this->formatAuditLogs(),
        ]);
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $media = $user->addMediaFromRequest('file')->toMediaCollection('library');

        activity('admin')
            ->causedBy($user)
            ->performedOn($media)
            ->withProperties(['target' => $media->file_name, 'ip' => $request->ip()])
            ->log('media.uploaded');

        return response()->json([
            'ok' => true,
            'media' => [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'url' => $media->getUrl(),
                'collection' => $media->collection_name,
                'created_at' => $media->created_at?->toDateTimeString(),
            ],
        ], 201);
    }

    public function deleteMedia(Request $request, Media $media): JsonResponse
    {
        $fileName = $media->file_name;
        $media->delete();

        activity('admin')
            ->causedBy($request->user())
            ->withProperties(['target' => $fileName, 'ip' => $request->ip()])
            ->log('media.deleted');

        return response()->json(['ok' => true]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function formatAuditLogs(string $search = '', string $action = ''): array
    {
        $query = Activity::query()->with('causer')->latest();

        if ($action !== '') {
            $query->where('description', $action);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('properties', 'like', "%{$search}%");
            });
        }

        return $query->limit(100)->get()->map(function (Activity $log): array {
            $causer = $log->causer;
            $actor = ($causer instanceof User) ? "{$causer->name} ({$causer->email})" : 'System';

            $properties = $log->properties?->toArray() ?? [];

            return [
                'id' => $log->id,
                'action' => $log->description,
                'target' => $properties['target'] ?? $log->subject_type,
                'details' => $properties,
                'ip_address' => $properties['ip'] ?? null,
                'actor' => $actor,
                'created_at' => $log->created_at?->toDateTimeString(),
            ];
        })->all();
    }

    /**
     * @return array<string, array<string, string>>
     */
    protected function loadLangFiles(): array
    {
        $languages = (array) Setting::getValue('languages', Setting::defaults()['languages']);
        $result = [];

        foreach ($languages as $lang) {
            if (! is_array($lang) || empty($lang['code'])) {
                continue;
            }
            $code = (string) $lang['code'];
            $path = lang_path("{$code}.json");
            if (is_file($path)) {
                $decoded = json_decode((string) File::get($path), true);
                $result[$code] = is_array($decoded) ? $decoded : [];
            } else {
                $enPath = lang_path('en.json');
                $decoded = is_file($enPath) ? json_decode((string) File::get($enPath), true) : [];
                $result[$code] = is_array($decoded) ? $decoded : [];
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $translations
     */
    protected function saveLangFiles(array $translations): void
    {
        File::ensureDirectoryExists(lang_path());

        foreach ($translations as $code => $strings) {
            if (! is_string($code) || ! is_array($strings)) {
                continue;
            }
            $safeCode = preg_replace('/[^a-zA-Z0-9_-]/', '', $code);
            if ($safeCode === '') {
                continue;
            }
            $path = lang_path("{$safeCode}.json");
            $encoded = (string) json_encode($strings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if (is_file($path) && File::get($path) === $encoded) {
                continue;
            }
            File::put($path, $encoded);
        }
    }

    public function downloadBackup(string $file, BackupService $backupService): StreamedResponse
    {
        return $backupService->downloadBackup($file);
    }

    public function deleteBackup(Request $request, string $file, BackupService $backupService): JsonResponse
    {
        $backupService->deleteBackup($file);
        $this->logAdminActivity($request, 'backup.deleted', $file);

        return response()->json([
            'ok' => true,
            'message' => 'Backup archive deleted.',
            'backups' => $backupService->listBackups(),
        ]);
    }

    protected function runArtisanTool(string $command, string $message, array $params = []): string
    {
        $exitCode = Artisan::call($command, $params);

        if ($exitCode !== 0) {
            $output = trim(Artisan::output());
            $summary = $output !== '' ? (strtok($output, "\n#") ?: $output) : "Command {$command} failed with exit code {$exitCode}.";
            throw new \RuntimeException(trim($summary));
        }

        return $message;
    }

    protected function runCacheOptimize(): string
    {
        Artisan::call('config:cache');
        Artisan::call('route:cache');
        Artisan::call('view:cache');

        return 'Configuration, routes, and views cached.';
    }

    protected function clearLogFile(): string
    {
        $logPath = storage_path('logs/laravel.log');
        if (is_file($logPath)) {
            File::put($logPath, '');
        }

        return 'Application log file cleared.';
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function logAdminActivity(Request $request, string $action, string $target, array $extra = []): void
    {
        activity('admin')
            ->causedBy($request->user())
            ->withProperties(['target' => $target, 'ip' => $request->ip(), ...$extra])
            ->log($action);
    }
}
