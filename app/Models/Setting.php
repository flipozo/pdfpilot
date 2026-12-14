<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'key',
        'value',
    ];

    public const CACHE_KEY = 'pdftools.site_settings';

    /**
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                $result = [];
                foreach (self::query()->get(['key', 'value']) as $row) {
                    $decoded = json_decode((string) $row->value, true);
                    $result[$row->key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
                }

                return $result;
            });
        } catch (Throwable) {
            return [];
        }
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        if ($values === []) {
            return;
        }

        $now = now();
        $rows = [];
        foreach ($values as $key => $value) {
            $rows[] = [
                'key' => (string) $key,
                'value' => json_encode($value),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        self::query()->upsert($rows, ['key'], ['value', 'updated_at']);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    public static function appearance(): array
    {
        $defaults = self::defaults()['appearance'];
        $appearance = (array) self::getValue('appearance', []);

        if (blank($appearance['brand_name'] ?? null) || ($appearance['brand_name'] ?? null) === 'Laravel') {
            unset($appearance['brand_name']);
        }
        if (($appearance['footer_text'] ?? null) === 'PDFTools — Private, temporary PDF & image processing.') {
            unset($appearance['footer_text']);
        }

        return array_merge($defaults, $appearance);
    }

    /**
     * @return array<string, mixed>
     */
    public static function footerSettings(): array
    {
        $footer = (array) self::getValue('footer_settings', []);
        if (($footer['copyright'] ?? null) === 'PDFTools — All rights reserved.') {
            unset($footer['copyright']);
        }

        return array_merge(self::defaults()['footer_settings'], $footer);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $name = config('app.name');
        $brand = filled($name) && $name !== 'Laravel' ? $name : 'PDFPilot';

        return [
            'languages' => [
                ['code' => 'en', 'name' => 'English', 'enabled' => true, 'is_default' => true],
            ],
            'site_description' => 'Private, temporary PDF & image processing.',
            'appearance' => [
                'brand_name' => $brand,
                'logo_url' => '',
                'favicon_url' => '',
                'primary_color' => '#2563eb',
                'footer_text' => '{brand} — Private, temporary PDF & image processing.',
                'show_pricing' => true,
                'show_scan_to_pdf' => true,
            ],
            'email_templates' => [
                'welcome_subject' => 'Welcome to {app_name}',
                'welcome_body' => "Hi {name},\n\nWelcome to {app_name}! Your account is ready.",
                'verify_email_subject' => 'Verify your email address for {app_name}',
                'verify_email_body' => "Hi {name},\n\nPlease verify your email address by clicking the link below:\n{url}",
                'reset_password_subject' => 'Reset your {app_name} password',
                'reset_password_body' => "Hi {name},\n\nClick the link below to reset your password:\n{url}",
            ],
            'mailing_settings' => [
                'reply_to_name' => '',
                'reply_to_email' => '',
                'email_footer' => '',
                'admin_email' => '',
            ],
            'email_reminders' => [
                'enabled' => false,
                'trial_ending_enabled' => true,
                'trial_ending_days' => 3,
                'yearly_enabled' => true,
                'yearly_days' => 30,
                'half_yearly_enabled' => true,
                'half_yearly_days' => 21,
                'quarterly_enabled' => true,
                'quarterly_days' => 14,
                'monthly_enabled' => true,
                'monthly_days' => 7,
            ],
            'email_notifications' => [
                'order_paid_admin' => [
                    'enabled' => true,
                    'subject' => 'New Order Placed on {site_name}',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'order_receipt_customer' => [
                    'enabled' => true,
                    'subject' => 'Your {site_name} Purchase Receipt',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'order_refund_admin' => [
                    'enabled' => false,
                    'subject' => 'Order Refunded on {site_name}',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'order_refund_customer' => [
                    'enabled' => true,
                    'subject' => 'Your {site_name} Refund Confirmation',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'order_offline_admin' => [
                    'enabled' => true,
                    'subject' => 'New Offline Order Placed on {site_name}',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'subscription_activated_customer' => [
                    'enabled' => true,
                    'subject' => 'Your {site_name} Subscription is Active',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'subscription_renewed_customer' => [
                    'enabled' => true,
                    'subject' => 'Your {site_name} Subscription Renewed',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'subscription_canceled_customer' => [
                    'enabled' => true,
                    'subject' => 'Your {site_name} Subscription Was Canceled',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'trial_ending_customer' => [
                    'enabled' => true,
                    'subject' => 'Your {site_name} Trial is Ending Soon',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'renewal_reminder_customer' => [
                    'enabled' => true,
                    'subject' => 'Upcoming {site_name} Subscription Renewal',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'welcome_customer' => [
                    'enabled' => true,
                    'subject' => 'Welcome to {site_name}',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'verify_email_customer' => [
                    'enabled' => true,
                    'subject' => 'Verify your email address for {site_name}',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
                'reset_password_customer' => [
                    'enabled' => true,
                    'subject' => 'Reset your {site_name} password',
                    'body_type' => 'default',
                    'custom_body' => '',
                ],
            ],
            'spam_protection' => [
                'honeypot_enabled' => true,
                'captcha_provider' => 'none',
                'captcha_site_key' => '',
                'captcha_secret_key_set' => false,
                'rate_limit_per_minute' => 20,
                'blocked_email_domains' => '',
            ],
            'cookie_consent' => [
                'enabled' => false,
                'title' => 'We value your privacy',
                'message' => 'We use essential cookies to keep your session and temporary files secure.',
                'accept_text' => 'Accept',
                'decline_text' => 'Decline',
                'privacy_url' => '/privacy',
            ],
            'analytics' => [
                'ga_measurement_id' => '',
                'custom_head_code' => '',
                'custom_body_code' => '',
            ],
            'ad_settings' => [
                'enabled' => false,
                'hide_ads_for_pro' => true,
                'adsense_publisher_id' => '',
                'ads_txt' => '',
            ],
            'ad_slots' => [
                [
                    'id' => 'header-banner',
                    'name' => 'Header Banner',
                    'placement' => 'header',
                    'code' => '',
                    'enabled' => false,
                ],
                [
                    'id' => 'tool-bottom',
                    'name' => 'Below Tool Workspace',
                    'placement' => 'tool_bottom',
                    'code' => '',
                    'enabled' => false,
                ],
                [
                    'id' => 'footer-banner',
                    'name' => 'Footer Banner',
                    'placement' => 'footer',
                    'code' => '',
                    'enabled' => false,
                ],
            ],
            'seo_settings' => [
                'title_suffix' => ' — '.$brand,
                'default_description' => 'Private, fast, browser-ready PDF & image tools.',
                'default_og_image' => '',
                'sitemap_enabled' => true,
                'sitemap_include_tools' => true,
                'sitemap_include_blog' => true,
                'sitemap_include_pages' => true,
                'sitemap_default_priority' => '0.8',
                'sitemap_default_changefreq' => 'weekly',
                'sitemap_excluded_paths' => '',
                'robots_txt' => "User-agent: *\nAllow: /\n",
                'google_verification' => '',
                'bing_verification' => '',
                'yandex_verification' => '',
                'pinterest_verification' => '',
            ],
            'seo_pages' => [
                [
                    'path' => '/',
                    'title' => $brand.' — Free Online PDF & Image Tools',
                    'description' => 'Merge, split, compress, convert, and edit PDFs and images online.',
                    'noindex' => false,
                ],
                [
                    'path' => '/pricing',
                    'title' => 'Pricing — '.$brand,
                    'description' => 'Simple plans for individuals and teams.',
                    'noindex' => false,
                ],
            ],
            'seo_redirects' => [],
            'contact_form' => [
                'enabled' => true,
                'title' => 'Contact Us',
                'subtitle' => 'Have a question or feedback? Send us a message.',
                'recipient_email' => '',
                'success_message' => 'Thanks! Your message has been received.',
            ],
            'footer_settings' => [
                'description' => 'Private, temporary PDF & image processing.',
                'copyright' => '© {brand} — All rights reserved.',
                'links' => [
                    ['label' => 'Blog', 'url' => '/blog'],
                    ['label' => 'FAQ', 'url' => '/faq'],
                    ['label' => 'Contact', 'url' => '/contact'],
                    ['label' => 'Privacy', 'url' => '/privacy'],
                    ['label' => 'Terms', 'url' => '/terms'],
                    ['label' => 'Pricing', 'url' => '/pricing'],
                ],
            ],
            'payment_settings' => [
                'currency' => 'USD',
                'number_format' => 'comma_dot',
                'currency_format' => 'symbol_before',
                'stripe_enabled' => true,
                'invoice_prefix' => 'INV-',
                'min_receipt_number' => 1,
                'gateway_order' => ['stripe', 'paypal', 'razorpay'],
                'gateways' => [
                    'stripe' => ['mode' => 'live', 'test_key' => '', 'test_secret' => '', 'webhook_secret' => ''],
                    'paypal' => ['enabled' => false, 'mode' => 'live', 'live_client_id' => '', 'live_secret' => '', 'test_client_id' => '', 'test_secret' => ''],
                    'razorpay' => ['enabled' => false, 'mode' => 'live', 'live_key' => '', 'live_secret' => '', 'live_webhook_secret' => '', 'test_key' => '', 'test_secret' => '', 'test_webhook_secret' => ''],
                ],
            ],
            'store_settings' => [
                'store_name' => $brand,
                'support_email' => '',
                'business_address' => '',
                'tax_id' => '',
                'prices_include_tax' => false,
                'enable_coupons' => true,
                'enable_regional_pricing' => true,
                'receipt_footer' => 'Thank you for your business!',
            ],
            'signin_settings' => [
                'registration_enabled' => true,
                'require_email_verification' => true,
                'social_login_enabled' => true,
                'google_enabled' => true,
                'github_enabled' => true,
                'facebook_enabled' => true,
                'apple_enabled' => true,
                'google_storage' => 'env',
                'github_storage' => 'env',
                'facebook_storage' => 'env',
                'apple_storage' => 'env',
            ],
            'backup_settings' => [
                'default_scope' => 'db',
                'schedule_enabled' => false,
                'schedule_frequency' => 'daily',
                'schedule_time' => '02:00',
                'verify_backup' => true,
                'encryption_enabled' => false,
                'keep_all_days' => 7,
                'keep_daily_days' => 16,
                'keep_weekly_weeks' => 8,
                'keep_monthly_months' => 4,
                'keep_yearly_years' => 2,
                'max_storage_mb' => 5000,
            ],
            'tool_overrides' => [],
        ];
    }
}
