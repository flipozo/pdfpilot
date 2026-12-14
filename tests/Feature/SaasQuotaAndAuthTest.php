<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGuestCookie;
use App\Jobs\ProcessToolJob;
use App\Models\Setting;
use App\Models\ToolJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SaasQuotaAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_run_pro_tool_and_hits_daily_limit(): void
    {
        Queue::fake();

        $cookieUuid = '22222222-2222-4222-8222-222222222222';
        $guestHash = EnsureGuestCookie::hashCookie($cookieUuid);

        $pdf = UploadedFile::fake()->createWithContent('doc.pdf', '%PDF-1.4 test');

        $this->withCookie(EnsureGuestCookie::COOKIE_NAME, $cookieUuid)
            ->post('/tools/ocr-pdf', ['files' => [$pdf]], ['Accept' => 'application/json'])
            ->assertStatus(403)
            ->assertJson(['reason' => 'upgrade_required']);

        ToolJob::factory()->count(5)->done()->forGuest($guestHash)->create();

        $this->withCookie(EnsureGuestCookie::COOKIE_NAME, $cookieUuid)
            ->post('/tools/compress-pdf', ['files' => [$pdf]], ['Accept' => 'application/json'])
            ->assertStatus(429)
            ->assertJson(['reason' => 'daily_limit']);
    }

    public function test_guests_and_free_users_can_view_pro_tool_options_but_cannot_submit_jobs(): void
    {
        Queue::fake();
        config(['pdftools.shared_hosting' => false]);

        foreach ([null, User::factory()->create()] as $user) {
            if ($user !== null) {
                $this->actingAs($user);
            }

            $this->get('/tools/ocr-pdf')->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Tools/Show')->url('/tools/ocr-pdf')
                ->where('tool.slug', 'ocr-pdf')->where('tool.name', 'OCR PDF')
                ->where('tool.tier', 'pro')->where('tool.options.0.key', 'language')
                ->where('tool.accepted_mimes.0', 'application/pdf')
                ->where('planLimits.tiers', ['free'])->where('flash.quota_reason', null));
            $this->postJson('/tools/ocr-pdf')->assertForbidden()->assertJson(['reason' => 'upgrade_required']);
            $this->post('/tools/ocr-pdf', [
                'files' => [UploadedFile::fake()->createWithContent('doc.pdf', '%PDF-1.4 test')],
            ], ['X-Inertia' => 'true'])->assertStatus(303)->assertRedirect('/tools/ocr-pdf')
                ->assertSessionHas('quota_reason', 'upgrade_required');
            $this->get('/tools/ocr-pdf')->assertInertia(fn (Assert $page) => $page
                ->component('Tools/Show')->where('flash.quota_reason', 'upgrade_required'));
        }

        $this->assertDatabaseCount('tool_jobs', 0);
        Queue::assertNothingPushed();
    }

    public function test_admin_tier_overrides_apply_to_regular_and_scan_routes(): void
    {
        Queue::fake();
        config(['pdftools.shared_hosting' => false]);
        Setting::setMany(['tool_overrides' => [
            'merge-pdf' => ['tier' => 'pro'],
            'scan-to-pdf' => ['tier' => 'pro'],
            'create-pdf' => ['tier' => 'pro'],
            'ocr-pdf' => ['tier' => 'free'],
        ]]);

        $this->actingAs(User::factory()->create());
        foreach (['merge-pdf' => 'Tools/Show', 'scan-to-pdf' => 'ScanToPdf', 'create-pdf' => 'Tools/Show'] as $slug => $component) {
            $this->get('/tools/'.$slug)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component($component)->url('/tools/'.$slug)
                ->where('tool.slug', $slug)->where('tool.tier', 'pro')
                ->where('tool.options', config('pdftools.tools.'.$slug.'.options')));
            $this->postJson('/tools/'.$slug)->assertForbidden()->assertJson(['reason' => 'upgrade_required']);
        }
        $this->get('/tools/ocr-pdf')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Tools/Show')->where('tool.tier', 'free')->has('tool.options'));
        $this->assertDatabaseCount('tool_jobs', 0);
        Queue::assertNothingPushed();
    }

    public function test_pro_subscriber_can_open_and_queue_a_pro_tool_until_subscription_ends(): void
    {
        Queue::fake();
        config(['pdftools.shared_hosting' => false]);
        $user = User::factory()->create();
        $subscription = $user->subscriptions()->create([
            'type' => 'default', 'stripe_id' => 'sub_pro_test', 'stripe_status' => 'active',
        ]);

        $this->actingAs($user)->get('/tools/ocr-pdf')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tools/Show')->where('tool.tier', 'pro')->has('tool.options')
                ->where('planLimits.tiers', ['free', 'pro']));
        $this->post('/tools/ocr-pdf', [
            'files' => [UploadedFile::fake()->createWithContent('doc.pdf', '%PDF-1.4 test')],
        ])->assertRedirect();
        $job = ToolJob::query()->sole();
        $this->assertSame('pro', $job->tier);
        Queue::assertPushedOn('pdf-priority', ProcessToolJob::class);
        File::deleteDirectory(storage_path('app/tmp/'.$job->id));

        $subscription->update(['stripe_status' => 'canceled', 'ends_at' => now()->subDay()]);
        $this->actingAs($user->fresh())->get('/tools/ocr-pdf')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tools/Show')->has('tool.options')->where('planLimits.tiers', ['free']));
        $this->postJson('/tools/ocr-pdf')->assertForbidden();
        $this->assertDatabaseCount('tool_jobs', 1);
    }

    public function test_authenticated_dashboard_and_account_deletion_cleans_jobs(): void
    {
        $user = User::factory()->create();
        $job = ToolJob::factory()->done()->forUser($user)->create();
        $dir = storage_path('app/tmp/'.$job->id);
        File::ensureDirectoryExists($dir);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertStatus(200);

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('tool_jobs', ['id' => $job->id]);
        $this->assertFalse(File::isDirectory($dir));
    }
}
