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
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => json_encode($value)],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'site_description' => 'Private, temporary PDF & image processing.',
            'appearance' => [
                'brand_name' => 'PDFTools',
                'primary_color' => '#2563eb',
                'footer_text' => 'PDFTools — Private, temporary PDF & image processing.',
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
                'title_suffix' => ' — PDFTools',
                'default_description' => 'Private, fast, browser-ready PDF & image tools.',
                'default_og_image' => '',
                'sitemap_enabled' => true,
                'robots_txt' => "User-agent: *\nAllow: /\n",
            ],
            'seo_pages' => [
                [
                    'path' => '/',
                    'title' => 'PDFTools — Free Online PDF & Image Tools',
                    'description' => 'Merge, split, compress, convert, and edit PDFs and images online.',
                    'noindex' => false,
                ],
                [
                    'path' => '/pricing',
                    'title' => 'Pricing — PDFTools',
                    'description' => 'Simple plans for individuals and teams.',
                    'noindex' => false,
                ],
            ],
            'seo_redirects' => [],
            'languages' => [
                [
                    'code' => 'en',
                    'name' => 'English',
                    'native_name' => 'English',
                    'rtl' => false,
                    'enabled' => true,
                    'is_default' => true,
                ],
            ],
            'translations' => [
                'en' => [
                    'nav.tools' => 'Tools',
                    'nav.scan_to_pdf' => 'Scan to PDF',
                    'nav.pricing' => 'Pricing',
                    'nav.login' => 'Log in',
                    'nav.signup' => 'Sign up',
                    'nav.dashboard' => 'Dashboard',
                    'nav.logout' => 'Log out',
                ],
            ],
            'contact_form' => [
                'enabled' => true,
                'title' => 'Contact Us',
                'subtitle' => 'Have a question or feedback? Send us a message.',
                'recipient_email' => '',
                'success_message' => 'Thanks! Your message has been received.',
            ],
            'announcement_bar' => [
                'enabled' => false,
                'text' => 'New: Pure-PHP & instant PDF processing is now live!',
                'link_text' => 'Try Merge PDF',
                'link_url' => '/tools/merge-pdf',
                'bg_color' => '#2563eb',
                'dismissible' => true,
            ],
            'footer_settings' => [
                'description' => 'Private, temporary PDF & image processing.',
                'copyright' => 'PDFTools — All rights reserved.',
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
                'stripe_enabled' => true,
                'manual_payments_enabled' => true,
                'invoice_prefix' => 'INV-',
            ],
            'signin_settings' => [
                'registration_enabled' => true,
                'require_email_verification' => true,
            ],
            'tool_overrides' => [],
        ];
    }
}
