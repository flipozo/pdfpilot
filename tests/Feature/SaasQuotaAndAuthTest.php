<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGuestCookie;
use App\Models\ToolJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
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
