<?php

namespace App\Console\Commands;

use App\Models\ToolJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class CleanupToolJobsCommand extends Command
{
    protected $signature = 'pdftools:cleanup';

    protected $description = 'Delete expired and abandoned tool jobs along with their temporary files';

    public function handle(): int
    {
        $ttlMinutes = (int) config('pdftools.file_ttl_minutes', 60);
        $staleCutoff = now()->subMinutes($ttlMinutes);
        $deletedCount = 0;

        ToolJob::query()
            ->where(function ($query) use ($staleCutoff): void {
                $query->where('expires_at', '<', now())
                    ->orWhere(function ($staleQuery) use ($staleCutoff): void {
                        $staleQuery->whereIn('status', [ToolJob::STATUS_QUEUED, ToolJob::STATUS_PROCESSING])
                            ->where('created_at', '<', $staleCutoff);
                    });
            })
            ->chunkById(100, function ($jobs) use (&$deletedCount): void {
                foreach ($jobs as $job) {
                    $dir = storage_path('app/tmp/'.$job->id);

                    if (File::isDirectory($dir)) {
                        File::deleteDirectory($dir);
                    }

                    $job->delete();
                    $deletedCount++;
                }
            });

        Log::info("Deleted {$deletedCount} jobs");
        $this->info("Deleted {$deletedCount} jobs.");

        return self::SUCCESS;
    }
}
