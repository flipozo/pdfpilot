<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGuestCookie;
use App\Jobs\ProcessToolJob;
use App\Models\ToolJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ToolJobFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_browser_exports_respect_plan_access_without_storing_files(): void
    {
        config(['pdftools.shared_hosting' => true]);
        $this->get('/tools/protect-pdf')->assertOk();
        $this->postJson('/tools/protect-pdf/local-export')->assertNoContent();
        $this->postJson('/tools/sign-pdf/local-export')->assertForbidden();
        $this->postJson('/tools/resize-image/local-export')->assertNotFound();
        $this->assertDatabaseCount('tool_jobs', 0);
    }

    public function test_upload_validation_rejects_unknown_slug_wrong_mime_and_too_many_files(): void
    {
        $this->post('/tools/nonexistent-tool')->assertStatus(404);

        $exe = UploadedFile::fake()->createWithContent('malware.pdf', "MZ\x90\x00");
        $this->post('/tools/compress-pdf', [
            'files' => [$exe],
        ])->assertSessionHasErrors('files.0');

        $pdf1 = UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4 test');
        $pdf2 = UploadedFile::fake()->createWithContent('b.pdf', '%PDF-1.4 test');
        $this->post('/tools/compress-pdf', [
            'files' => [$pdf1, $pdf2],
        ])->assertSessionHasErrors('files');
    }

    public function test_valid_upload_creates_queued_job_and_dispatches_to_pdf_queue(): void
    {
        Queue::fake();

        $pdf1 = UploadedFile::fake()->createWithContent('first.pdf', '%PDF-1.4 content 1');
        $pdf2 = UploadedFile::fake()->createWithContent('second.pdf', '%PDF-1.4 content 2');

        $response = $this->post('/tools/merge-pdf', [
            'files' => [$pdf1, $pdf2],
        ]);

        $job = ToolJob::query()->first();
        $this->assertNotNull($job);
        $this->assertSame(ToolJob::STATUS_QUEUED, $job->status);
        $this->assertSame('merge-pdf', $job->tool);

        $response->assertRedirect(route('jobs.show', ['job' => $job->id]));

        Queue::assertPushedOn('pdf', ProcessToolJob::class);

        File::deleteDirectory(storage_path('app/tmp/'.$job->id));
    }

    public function test_signed_download_works_and_unsigned_or_expired_are_rejected(): void
    {
        $cookieUuid = '11111111-1111-4111-8111-111111111111';
        $guestHash = EnsureGuestCookie::hashCookie($cookieUuid);

        $job = ToolJob::factory()->done()->forGuest($guestHash)->create();
        $dir = storage_path('app/tmp/'.$job->id);
        File::ensureDirectoryExists($dir);
        file_put_contents($dir.DIRECTORY_SEPARATOR.'output.pdf', '%PDF-1.4 result');

        $this->withCookie(EnsureGuestCookie::COOKIE_NAME, $cookieUuid)
            ->get("/jobs/{$job->id}/download")
            ->assertStatus(403);

        $signedUrl = URL::temporarySignedRoute('jobs.download', now()->addMinutes(30), ['job' => $job->id]);
        $this->withCookie(EnsureGuestCookie::COOKIE_NAME, $cookieUuid)
            ->get($signedUrl)
            ->assertStatus(200);

        $this->withCookie(EnsureGuestCookie::COOKIE_NAME, '99999999-9999-4999-8999-999999999999')
            ->get($signedUrl)
            ->assertStatus(404);

        $job->update(['expires_at' => now()->subMinute()]);
        $this->withCookie(EnsureGuestCookie::COOKIE_NAME, $cookieUuid)
            ->get($signedUrl)
            ->assertStatus(404);

        File::deleteDirectory($dir);
    }

    public function test_cleanup_command_deletes_expired_and_abandoned_jobs(): void
    {
        $expired = ToolJob::factory()->expired()->create();
        $active = ToolJob::factory()->done()->create();
        $abandoned = ToolJob::factory()->create(['created_at' => now()->subHours(2)]);

        foreach ([$expired, $active, $abandoned] as $job) {
            File::ensureDirectoryExists(storage_path('app/tmp/'.$job->id));
        }

        $this->artisan('pdftools:cleanup')->assertExitCode(0);

        $this->assertDatabaseMissing('tool_jobs', ['id' => $expired->id]);
        $this->assertDatabaseMissing('tool_jobs', ['id' => $abandoned->id]);
        $this->assertDatabaseHas('tool_jobs', ['id' => $active->id]);

        $this->assertFalse(File::isDirectory(storage_path('app/tmp/'.$expired->id)));
        $this->assertTrue(File::isDirectory(storage_path('app/tmp/'.$active->id)));

        File::deleteDirectory(storage_path('app/tmp/'.$active->id));
    }
}
