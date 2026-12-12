<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BlogCategory;
use App\Models\BlogPost;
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
use App\Services\InstallerService;
use App\Services\SiteDoctorService;
use App\Services\ToolAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Throwable;

class AdminDashboardController extends Controller
{
    public function index(
        Request $request,
        BinaryDetector $detector,
        SiteDoctorService $doctor,
        ToolAvailability $availability,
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
            'languages' => Setting::getValue('languages', $defaults['languages']),
            'translations' => Setting::getValue('translations', $defaults['translations']),
            'contact_form' => array_merge($defaults['contact_form'], (array) Setting::getValue('contact_form', [])),
            'announcement_bar' => array_merge($defaults['announcement_bar'], (array) Setting::getValue('announcement_bar', [])),
            'footer_settings' => array_merge($defaults['footer_settings'], (array) Setting::getValue('footer_settings', [])),
            'payment_settings' => array_merge($defaults['payment_settings'], (array) Setting::getValue('payment_settings', [])),
            'signin_settings' => array_merge($defaults['signin_settings'], (array) Setting::getValue('signin_settings', [])),
            'tool_overrides' => (array) Setting::getValue('tool_overrides', []),
            'ad_settings' => array_merge($defaults['ad_settings'], (array) Setting::getValue('ad_settings', [])),
            'ad_slots' => Setting::getValue('ad_slots', $defaults['ad_slots']),
            'seo_settings' => array_merge($defaults['seo_settings'], (array) Setting::getValue('seo_settings', [])),
            'seo_pages' => Setting::getValue('seo_pages', $defaults['seo_pages']),
            'seo_redirects' => Setting::getValue('seo_redirects', $defaults['seo_redirects']),
            'languages' => Setting::getValue('languages', $defaults['languages']),
            'translations' => Setting::getValue('translations', $defaults['translations']),
            'contact_form' => array_merge($defaults['contact_form'], (array) Setting::getValue('contact_form', [])),
            'announcement_bar' => array_merge($defaults['announcement_bar'], (array) Setting::getValue('announcement_bar', [])),
            'footer_settings' => array_merge($defaults['footer_settings'], (array) Setting::getValue('footer_settings', [])),
            'payment_settings' => array_merge($defaults['payment_settings'], (array) Setting::getValue('payment_settings', [])),
            'signin_settings' => array_merge($defaults['signin_settings'], (array) Setting::getValue('signin_settings', [])),
            'tool_overrides' => (array) Setting::getValue('tool_overrides', []),
            'binaries' => $binaries,
        ];

        $toolsCatalog = [];
        foreach (config('pdftools.tools', []) as $slug => $tool) {
            if (! is_array($tool)) {
                continue;
            }
            $toolsCatalog[] = [
                'slug' => (string) $slug,
                'name' => (string) ($tool['name'] ?? $slug),
                'category' => (string) ($tool['category'] ?? 'general'),
                'enabled' => $availability->isEnabled((string) $slug, $tool),
                'tier' => $availability->effectiveTier((string) $slug, $tool),
                'requires_binary' => $tool['requires_binary'] ?? null,
            ];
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
            'blogCategories' => BlogCategory::query()->orderBy('name')->get(['id', 'name', 'slug', 'description']),
            'blogPosts' => BlogPost::query()->with('category:id,name,slug')->latest()->get(['id', 'blog_category_id', 'title', 'slug', 'excerpt', 'content', 'is_published', 'published_at']),
            'faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'question', 'answer', 'category', 'sort_order', 'is_published']),
            'messages' => ContactMessage::query()->latest()->limit(100)->get(['id', 'name', 'email', 'subject', 'message', 'is_read', 'ip_address', 'created_at']),
            'unreadMessagesCount' => ContactMessage::query()->where('is_read', false)->count(),
        ];

        $content = [
            'pages' => Page::query()->latest()->get(['id', 'title', 'slug', 'content', 'meta_description', 'is_published', 'updated_at']),
            'blogCategories' => BlogCategory::query()->orderBy('name')->get(['id', 'name', 'slug', 'description']),
            'blogPosts' => BlogPost::query()->with('category:id,name,slug')->latest()->get(['id', 'blog_category_id', 'title', 'slug', 'excerpt', 'content', 'is_published', 'published_at']),
            'faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'question', 'answer', 'category', 'sort_order', 'is_published']),
            'messages' => ContactMessage::query()->latest()->limit(100)->get(['id', 'name', 'email', 'subject', 'message', 'is_read', 'ip_address', 'created_at']),
            'unreadMessagesCount' => ContactMessage::query()->where('is_read', false)->count(),
        ];

        $authUser = $request->user();

        return view('admin', [
            'stats' => $stats,
            'recentJobs' => $recentJobs,
            'users' => $users,
            'settings' => $settings,
            'toolsCatalog' => $toolsCatalog,
            'sales' => $sales,
            'content' => $content,
            'content' => $content,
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
            'app_url' => ['required', 'url', 'max:255'],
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
            'appearance' => ['nullable', 'array'],
            'appearance.brand_name' => ['nullable', 'string', 'max:80'],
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
            'seo_settings.robots_txt' => ['nullable', 'string', 'max:10000'],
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
            'footer_settings' => ['nullable', 'array'],
            'footer_settings.description' => ['nullable', 'string', 'max:255'],
            'footer_settings.copyright' => ['nullable', 'string', 'max:255'],
            'footer_settings.links' => ['nullable', 'array'],
            'footer_settings.links.*.label' => ['required_with:footer_settings.links', 'string', 'max:80'],
            'footer_settings.links.*.url' => ['required_with:footer_settings.links', 'string', 'max:255'],
            'payment_settings' => ['nullable', 'array'],
            'payment_settings.currency' => ['nullable', 'string', 'size:3'],
            'payment_settings.stripe_enabled' => ['nullable', 'boolean'],
            'payment_settings.manual_payments_enabled' => ['nullable', 'boolean'],
            'payment_settings.invoice_prefix' => ['nullable', 'string', 'max:20'],
            'signin_settings' => ['nullable', 'array'],
            'signin_settings.registration_enabled' => ['nullable', 'boolean'],
            'signin_settings.require_email_verification' => ['nullable', 'boolean'],
            'tool_overrides' => ['nullable', 'array'],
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
            'seo_settings.robots_txt' => ['nullable', 'string', 'max:10000'],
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
            'footer_settings' => ['nullable', 'array'],
            'footer_settings.description' => ['nullable', 'string', 'max:255'],
            'footer_settings.copyright' => ['nullable', 'string', 'max:255'],
            'footer_settings.links' => ['nullable', 'array'],
            'footer_settings.links.*.label' => ['required_with:footer_settings.links', 'string', 'max:80'],
            'footer_settings.links.*.url' => ['required_with:footer_settings.links', 'string', 'max:255'],
            'payment_settings' => ['nullable', 'array'],
            'payment_settings.currency' => ['nullable', 'string', 'size:3'],
            'payment_settings.stripe_enabled' => ['nullable', 'boolean'],
            'payment_settings.manual_payments_enabled' => ['nullable', 'boolean'],
            'payment_settings.invoice_prefix' => ['nullable', 'string', 'max:20'],
            'signin_settings' => ['nullable', 'array'],
            'signin_settings.registration_enabled' => ['nullable', 'boolean'],
            'signin_settings.require_email_verification' => ['nullable', 'boolean'],
            'tool_overrides' => ['nullable', 'array'],
        ]);

        $envUpdates = [
            'APP_NAME' => $validated['app_name'],
            'APP_URL' => rtrim($validated['app_url'], '/'),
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
            'STRIPE_KEY' => (string) ($validated['stripe_key'] ?? ''),
            'STRIPE_PRICE_PRO_MONTHLY' => (string) ($validated['stripe_price_pro_monthly'] ?? ''),
            'STRIPE_PRICE_PRO_YEARLY' => (string) ($validated['stripe_price_pro_yearly'] ?? ''),
        ];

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
        if (filled($validated['stripe_secret'] ?? null)) {
            $envUpdates['STRIPE_SECRET'] = (string) $validated['stripe_secret'];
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

        $installer->writeEnv($envUpdates);

        $dbSettings = [
            'site_description' => (string) ($validated['site_description'] ?? ''),
        ];

        if (isset($validated['appearance'])) {
            $dbSettings['appearance'] = $validated['appearance'];
        }
        if (isset($validated['email_templates'])) {
            $dbSettings['email_templates'] = $validated['email_templates'];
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
        if (isset($validated['translations'])) {
            $dbSettings['translations'] = $validated['translations'];
        }
        if (isset($validated['contact_form'])) {
            $dbSettings['contact_form'] = $validated['contact_form'];
        }
        if (isset($validated['announcement_bar'])) {
            $dbSettings['announcement_bar'] = $validated['announcement_bar'];
        }
        if (isset($validated['footer_settings'])) {
            $dbSettings['footer_settings'] = $validated['footer_settings'];
        }
        if (isset($validated['payment_settings'])) {
            $dbSettings['payment_settings'] = $validated['payment_settings'];
        }
        if (isset($validated['signin_settings'])) {
            $dbSettings['signin_settings'] = $validated['signin_settings'];
        }
        if (isset($validated['tool_overrides'])) {
            $dbSettings['tool_overrides'] = $validated['tool_overrides'];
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
        if (isset($validated['translations'])) {
            $dbSettings['translations'] = $validated['translations'];
        }
        if (isset($validated['contact_form'])) {
            $dbSettings['contact_form'] = $validated['contact_form'];
        }
        if (isset($validated['announcement_bar'])) {
            $dbSettings['announcement_bar'] = $validated['announcement_bar'];
        }
        if (isset($validated['footer_settings'])) {
            $dbSettings['footer_settings'] = $validated['footer_settings'];
        }
        if (isset($validated['payment_settings'])) {
            $dbSettings['payment_settings'] = $validated['payment_settings'];
        }
        if (isset($validated['signin_settings'])) {
            $dbSettings['signin_settings'] = $validated['signin_settings'];
        }
        if (isset($validated['tool_overrides'])) {
            $dbSettings['tool_overrides'] = $validated['tool_overrides'];
        }

        Setting::setMany($dbSettings);
        Artisan::call('config:clear');

        AuditLog::record($request, 'settings.updated', 'settings', [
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

            AuditLog::record($request, 'email.test_sent', $validated['to']);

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
        Artisan::call('pdftools:cleanup');

        AuditLog::record($request, 'system_tool.executed', 'cleanup-jobs');

        return response()->json([
            'ok' => true,
            'message' => 'Expired and abandoned jobs cleaned up.',
        ]);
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

        AuditLog::record($request, 'user.role_updated', $user->email, [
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

        AuditLog::record($request, 'site_doctor.checked', 'system', $report['summary']);

        return response()->json([
            'ok' => true,
            'report' => $report,
        ]);
    }

    public function runSystemTool(Request $request, string $action): JsonResponse
    {
        $allowed = [
            'clear-cache',
            'cache-config',
            'cleanup-jobs',
            'retry-failed-jobs',
            'flush-failed-jobs',
            'storage-link',
            'clear-logs',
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
            };

            AuditLog::record($request, 'system_tool.executed', $action);

            return response()->json([
                'ok' => true,
                'message' => $message,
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
        AuditLog::query()->delete();
        AuditLog::record($request, 'audit_log.cleared', 'audit_logs');

        return response()->json([
            'ok' => true,
            'message' => 'Audit log cleared.',
            'logs' => $this->formatAuditLogs(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function formatAuditLogs(string $search = '', string $action = ''): array
    {
        $query = AuditLog::query()->with('user:id,name,email')->latest();

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('target', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        return $query->limit(100)->get()->map(fn (AuditLog $log): array => [
            'id' => $log->id,
            'action' => $log->action,
            'target' => $log->target,
            'details' => $log->details,
            'ip_address' => $log->ip_address,
            'actor' => $log->user ? "{$log->user->name} ({$log->user->email})" : 'System',
            'created_at' => $log->created_at?->toDateTimeString(),
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function runArtisanTool(string $command, string $message, array $params = []): string
    {
        Artisan::call($command, $params);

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
}
