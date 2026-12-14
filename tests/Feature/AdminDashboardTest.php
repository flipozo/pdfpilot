<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\InstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_non_admin_cannot_access_admin_endpoints(): void
    {
        Role::findOrCreate('user', 'web');
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->patchJson('/admin/settings', [])->assertForbidden();
        $this->actingAs($user)->patchJson('/admin/theme-builder/header', [])->assertForbidden();
        $this->actingAs($user)->postJson('/admin/cleanup')->assertForbidden();
        $this->actingAs($user)->patchJson("/admin/users/{$user->id}/role", ['role' => 'admin'])->assertForbidden();
    }

    public function test_admin_can_view_dashboard_with_settings_and_users(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertViewHasAll(['stats', 'recentJobs', 'users', 'settings', 'toolsCatalog', 'sales', 'content', 'mediaItems', 'backups', 'doctor', 'auditLogs', 'adminUser']);
    }

    public function test_saving_a_header_preserves_hidden_rows_and_does_not_replace_the_footer(): void
    {
        $admin = $this->createAdmin();
        Setting::setMany(['footer_layouts' => [['id' => 'original']]]);
        $row = [
            'id' => 'top', 'name' => 'Top Bar', 'visibleDesktop' => false, 'visibleMobile' => true,
            'background' => '#123456', 'columnKeys' => ['left', 'right'],
            'columns' => [
                'left' => [['id' => 'notice', 'type' => 'text', 'settings' => ['content' => 'Welcome']]],
                'right' => [],
            ],
        ];
        $header = [
            'id' => 'custom', 'name' => 'Custom header', 'isDefault' => true,
            'settings' => ['sticky' => true],
            'devices' => ['desktop' => [$row], 'mobile' => [$row]],
        ];

        $draft = array_replace($header, ['id' => 'draft', 'isDefault' => false]);
        $this->actingAs($admin)->patchJson('/admin/theme-builder/header', ['layouts' => [$draft, $header]])
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertSame([$draft, $header], Setting::getValue('header_layouts'));
        $this->assertSame([['id' => 'original']], Setting::getValue('footer_layouts'));
        $this->get('/')->assertInertia(fn ($page) => $page
            ->has('siteSettings.header_layouts', 1)
            ->where('siteSettings.header_layouts.0.id', 'custom')
            ->where('siteSettings.header_layouts.0.devices.desktop.0.visibleDesktop', false)
            ->where('siteSettings.header_layouts.0.devices.mobile.0.visibleMobile', true));
    }

    public function test_legacy_brand_placeholders_follow_the_site_name_and_custom_values_are_preserved(): void
    {
        config(['app.name' => 'Test Studio']);
        Setting::setMany([
            'appearance' => ['brand_name' => 'Laravel', 'footer_text' => 'PDFTools — Private, temporary PDF & image processing.'],
            'footer_settings' => ['copyright' => 'PDFTools — All rights reserved.'],
        ]);
        $this->get('/')->assertInertia(fn ($page) => $page
            ->where('siteSettings.appearance.brand_name', 'Test Studio')
            ->where('siteSettings.appearance.footer_text', Setting::defaults()['appearance']['footer_text'])
            ->where('siteSettings.footer_settings.copyright', Setting::defaults()['footer_settings']['copyright']));

        Setting::setMany([
            'appearance' => ['brand_name' => 'Custom', 'footer_text' => 'Welcome'],
            'footer_settings' => ['copyright' => 'Custom copyright'],
        ]);
        $this->get('/')->assertInertia(fn ($page) => $page
            ->where('siteSettings.appearance.brand_name', 'Custom')
            ->where('siteSettings.appearance.footer_text', 'Welcome')
            ->where('siteSettings.footer_settings.copyright', 'Custom copyright'));
    }

    public function test_admin_can_update_settings(): void
    {
        $admin = $this->createAdmin();

        $mock = Mockery::mock(InstallerService::class)->makePartial();
        $mock->shouldReceive('writeEnv')->once()->with(Mockery::on(function (array $updates): bool {
            return $updates['APP_NAME'] === 'PDFTools Pro'
                && $updates['PDFTOOLS_SHARED_HOSTING'] === 'true'
                && $updates['ONE_CLICK_LOGIN_ENABLED'] === 'false'
                && $updates['QUEUE_CONNECTION'] === 'sync';
        }));
        $this->app->instance(InstallerService::class, $mock);

        $this->actingAs($admin)
            ->patchJson('/admin/settings', [
                'app_name' => 'PDFTools Pro',
                'app_url' => 'https://pdfpilot.test',
                'site_description' => 'Fast PDF tools',
                'shared_hosting' => true,
                'one_click_login' => false,
                'max_file_size_mb' => 25,
                'max_files_per_job' => 15,
                'file_ttl_minutes' => 90,
                'queue_connection' => 'sync',
                'pdf_driver' => 'dompdf',
                'appearance' => [
                    'brand_name' => 'PDFTools Pro',
                    'primary_color' => '#1d4ed8',
                    'footer_text' => 'Custom footer',
                    'show_pricing' => true,
                    'show_scan_to_pdf' => false,
                ],
                'cookie_consent' => [
                    'enabled' => true,
                    'title' => 'Cookies',
                    'message' => 'We use cookies.',
                    'accept_text' => 'OK',
                    'decline_text' => 'No',
                    'privacy_url' => '/privacy',
                ],
                'analytics' => [
                    'ga_measurement_id' => 'G-TEST1234',
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('PDFTools Pro', Setting::getValue('appearance')['brand_name']);
        $this->assertTrue(Setting::getValue('cookie_consent')['enabled']);
        $this->assertSame('G-TEST1234', Setting::getValue('analytics')['ga_measurement_id']);
    }

    public function test_admin_can_send_test_email(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->postJson('/admin/settings/test-email', ['to' => 'test@example.com'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('activity_log', [
            'causer_id' => $admin->id,
            'description' => 'email.test_sent',
        ]);
    }

    public function test_admin_can_toggle_another_users_role_but_not_demote_self(): void
    {
        $admin = $this->createAdmin();
        Role::findOrCreate('user', 'web');
        $target = User::factory()->create();
        $target->assignRole('user');

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$target->id}/role", ['role' => 'admin'])
            ->assertOk()
            ->assertJson(['ok' => true, 'role' => 'admin']);

        $this->assertTrue($target->fresh()->hasRole('admin'));

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$admin->id}/role", ['role' => 'user'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_admin_can_run_cleanup(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->postJson('/admin/cleanup')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_admin_can_run_site_doctor_and_records_audit_log(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->postJson('/admin/site-doctor/run')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure([
                'ok',
                'report' => [
                    'summary' => ['passed', 'warnings', 'failed'],
                    'checked_at',
                    'checks',
                ],
            ]);

        $this->assertDatabaseHas('activity_log', [
            'causer_id' => $admin->id,
            'description' => 'site_doctor.checked',
        ]);
    }

    public function test_admin_can_run_system_tools_and_filter_or_clear_audit_logs(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->postJson('/admin/system-tools/cleanup-jobs')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->actingAs($admin)
            ->postJson('/admin/system-tools/unknown-action')
            ->assertNotFound();

        $this->actingAs($admin)
            ->getJson('/admin/audit-logs?action=system_tool.executed')
            ->assertOk()
            ->assertJsonCount(1, 'logs');

        $this->actingAs($admin)
            ->deleteJson('/admin/audit-logs')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('activity_log', [
            'description' => 'audit_log.cleared',
        ]);
    }

    public function test_ads_seo_and_localization_settings_work_end_to_end(): void
    {
        Setting::setMany([
            'ad_settings' => [
                'enabled' => true,
                'hide_ads_for_pro' => true,
                'adsense_publisher_id' => 'ca-pub-999',
                'ads_txt' => 'google.com, pub-999, DIRECT, f08c47fec0942fa0',
            ],
            'seo_settings' => [
                'title_suffix' => ' — PDFTools',
                'default_description' => 'Fast PDF tools',
                'default_og_image' => '',
                'sitemap_enabled' => true,
                'robots_txt' => "User-agent: *\nDisallow: /admin\n",
            ],
            'seo_redirects' => [
                ['from_path' => '/legacy-merge', 'to_url' => '/tools/merge-pdf', 'status_code' => 301, 'enabled' => true],
            ],
        ]);

        $this->get('/ads.txt')
            ->assertOk()
            ->assertSee('google.com, pub-999, DIRECT, f08c47fec0942fa0');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap:');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false);

        $this->get('/legacy-merge')
            ->assertRedirect('/tools/merge-pdf')
            ->assertStatus(301);
    }

    public function test_content_pages_blog_faq_and_contact_messages_work_end_to_end(): void
    {
        $admin = $this->createAdmin();

        // Pages CRUD + public view
        $this->actingAs($admin)
            ->postJson('/admin/content/pages', [
                'title' => 'About PDFTools',
                'slug' => 'about',
                'content' => 'Private PDF processing.',
                'is_published' => true,
            ])
            ->assertCreated();

        $this->get('/p/about')->assertOk();

        // Blog Category & Post + public view
        $catRes = $this->actingAs($admin)
            ->postJson('/admin/content/blog-categories', [
                'name' => 'Guides',
                'slug' => 'guides',
            ])
            ->assertCreated();

        $catId = $catRes->json('category.id');

        $this->actingAs($admin)
            ->postJson('/admin/content/blog-posts', [
                'title' => 'Merge PDFs Fast',
                'slug' => 'merge-pdfs-fast',
                'blog_category_id' => $catId,
                'content' => 'Step by step guide.',
                'is_published' => true,
            ])
            ->assertCreated();

        $this->get('/blog')->assertOk();
        $this->get('/blog/merge-pdfs-fast')->assertOk();

        // FAQ + public view
        $this->actingAs($admin)
            ->postJson('/admin/content/faqs', [
                'question' => 'Is it free?',
                'answer' => 'Yes, core tools are free.',
                'is_published' => true,
            ])
            ->assertCreated();

        $this->get('/faq')->assertOk();

        // Public contact form submission -> admin message inbox
        $this->get('/contact')->assertOk();
        $this->post('/contact', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'subject' => 'Hello',
            'message' => 'Great app!',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'alice@example.com',
            'is_read' => false,
        ]);
    }

    public function test_sales_plans_credits_coupons_taxes_payments_and_tools_work_end_to_end(): void
    {
        $admin = $this->createAdmin();
        $member = User::factory()->create();

        // Create Plan
        $planRes = $this->actingAs($admin)
            ->postJson('/admin/sales/plans', [
                'name' => 'Pro Plan',
                'price_monthly_cents' => 900,
                'price_yearly_cents' => 9000,
                'currency' => 'USD',
                'jobs_per_day' => 200,
                'max_file_size_mb' => 100,
                'max_files_per_job' => 25,
            ])
            ->assertCreated();
        $planId = $planRes->json('plan.id');

        // Assign Member Plan
        $this->actingAs($admin)
            ->postJson('/admin/sales/member-plans', [
                'user_id' => $member->id,
                'plan_id' => $planId,
                'billing_cycle' => 'monthly',
                'status' => 'active',
            ])
            ->assertCreated();

        // Create Credit Pack + Record Paid Payment -> fulfills credits to ledger
        $packRes = $this->actingAs($admin)
            ->postJson('/admin/sales/credit-packs', [
                'name' => '100 Credits',
                'credits' => 100,
                'price_cents' => 500,
                'currency' => 'USD',
            ])
            ->assertCreated();
        $packId = $packRes->json('pack.id');

        $this->actingAs($admin)
            ->postJson('/admin/sales/payments', [
                'user_id' => $member->id,
                'credit_pack_id' => $packId,
                'amount_cents' => 500,
                'currency' => 'USD',
                'status' => 'paid',
                'provider' => 'manual',
            ])
            ->assertCreated();

        $this->assertSame(100, $member->fresh()->credits);
        $this->assertDatabaseHas('credit_ledgers', [
            'user_id' => $member->id,
            'delta' => 100,
            'balance_after' => 100,
        ]);

        // Adjust Credits directly
        $this->actingAs($admin)
            ->postJson('/admin/sales/credit-ledger', [
                'user_id' => $member->id,
                'delta' => -25,
                'reason' => 'Manual adjustment',
            ])
            ->assertCreated();
        $this->assertSame(75, $member->fresh()->credits);

        // Coupon, Regional Price, Tax Rate
        $this->actingAs($admin)
            ->postJson('/admin/sales/coupons', [
                'code' => 'LAUNCH20',
                'discount_type' => 'percent',
                'discount_value' => 20,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson('/admin/sales/regional-prices', [
                'plan_id' => $planId,
                'country_code' => 'IN',
                'currency' => 'INR',
                'price_monthly_cents' => 49900,
                'price_yearly_cents' => 499000,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson('/admin/sales/taxes', [
                'name' => 'GST',
                'country_code' => 'IN',
                'rate_percent' => 18,
            ])
            ->assertCreated();

        // Tool availability override disables merge-pdf
        Setting::setMany([
            'tool_overrides' => [
                'merge-pdf' => ['enabled' => false, 'tier' => 'pro'],
            ],
        ]);
        $this->get('/tools/merge-pdf')->assertNotFound();

        // Spatie MediaLibrary upload & delete
        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);
        $file = UploadedFile::fake()->image('banner.png');
        $mediaRes = $this->actingAs($admin)
            ->post('/admin/media', ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated();
        $mediaId = $mediaRes->json('media.id');
        $this->actingAs($admin)->deleteJson("/admin/media/{$mediaId}")->assertOk();

        // Spatie Translatable multi-language Page
        $page = Page::query()->create([
            'title' => ['en' => 'Help', 'es' => 'Ayuda'],
            'slug' => 'help',
            'content' => ['en' => 'English help', 'es' => 'Ayuda en español'],
            'is_published' => true,
        ]);
        $this->assertSame('Ayuda', $page->getTranslation('title', 'es'));
    }
}
