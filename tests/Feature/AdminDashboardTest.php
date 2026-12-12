<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\InstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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
        $this->actingAs($user)->postJson('/admin/cleanup')->assertForbidden();
        $this->actingAs($user)->patchJson("/admin/users/{$user->id}/role", ['role' => 'admin'])->assertForbidden();
    }

    public function test_admin_can_view_dashboard_with_settings_and_users(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertViewHasAll(['stats', 'recentJobs', 'users', 'settings', 'doctor', 'auditLogs', 'adminUser']);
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

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'email.test_sent',
            'target' => 'test@example.com',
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

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'site_doctor.checked',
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

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'audit_log.cleared',
        ]);
    }
}
