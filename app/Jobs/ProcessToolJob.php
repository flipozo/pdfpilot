<?php

namespace App\Jobs;

use App\Models\ToolJob;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessToolJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $ephemeralOptions  Transient options (such as passwords) never persisted to DB
     */
    public function __construct(
        public ToolJob $toolJob,
        public array $ephemeralOptions = [],
    ) {
        $this->timeout = (int) config("pdftools.tools.{$toolJob->tool}.timeout", config('pdftools.job_timeout', 300));
    }

    public function handle(): void
    {
        $this->toolJob->update(['status' => ToolJob::STATUS_PROCESSING]);

        $startedAt = microtime(true);

        try {
            $toolConfig = config("pdftools.tools.{$this->toolJob->tool}");
            if (! is_array($toolConfig) || ! isset($toolConfig['engine'])) {
                throw new EngineException('Tool configuration not found.');
            }

            /** @var PdfTool $engine */
            $engine = app($toolConfig['engine']);
            $workDir = storage_path('app/tmp/'.$this->toolJob->id);

            $inputPaths = array_map(
                fn (string $relative): string => $workDir.DIRECTORY_SEPARATOR.$relative,
                $this->toolJob->input_paths ?? [],
            );

            $options = array_merge($this->toolJob->options ?? [], $this->ephemeralOptions);
            $this->ephemeralOptions = [];

            $outputAbsolute = $engine->handle($inputPaths, $options, $workDir);

            if (! is_file($outputAbsolute) || filesize($outputAbsolute) === 0) {
                throw new EngineException('Processing completed without producing an output file.');
            }

            $ttlMinutes = (int) config("pdftools.plans.{$this->toolJob->plan}.file_ttl_minutes", config('pdftools.file_ttl_minutes', 60));
            $finishedAt = now();
            $outputExt = pathinfo($outputAbsolute, PATHINFO_EXTENSION);
            $downloadName = $this->sanitizeDownloadName($this->toolJob->tool, $outputExt);

            $this->toolJob->update([
                'status' => ToolJob::STATUS_DONE,
                'output_path' => basename($outputAbsolute),
                'output_name' => $downloadName,
                'finished_at' => $finishedAt,
                'expires_at' => $finishedAt->copy()->addMinutes($ttlMinutes),
            ]);

            Log::info('Tool job completed', [
                'job_id' => $this->toolJob->id,
                'tool' => $this->toolJob->tool,
                'status' => ToolJob::STATUS_DONE,
                'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000),
            ]);
        } catch (Throwable $exception) {
            $this->ephemeralOptions = [];
            $ttlMinutes = (int) config("pdftools.plans.{$this->toolJob->plan}.file_ttl_minutes", config('pdftools.file_ttl_minutes', 60));
            $finishedAt = now();
            $message = $exception instanceof EngineException
                ? $exception->getMessage()
                : 'An unexpected error occurred while processing your file.';

            $this->toolJob->update([
                'status' => ToolJob::STATUS_FAILED,
                'error_message' => mb_substr($message, 0, 500),
                'finished_at' => $finishedAt,
                'expires_at' => $finishedAt->copy()->addMinutes($ttlMinutes),
            ]);

            Log::warning('Tool job failed', [
                'job_id' => $this->toolJob->id,
                'tool' => $this->toolJob->tool,
                'status' => ToolJob::STATUS_FAILED,
                'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000),
            ]);
        }
    }

    private function sanitizeDownloadName(string $toolSlug, string $extension): string
    {
        $base = preg_replace('/[^a-zA-Z0-9 _\-.]/', '', $toolSlug) ?: 'result';
        $ext = preg_replace('/[^a-zA-Z0-9]/', '', $extension) ?: 'pdf';

        return $base.'-result.'.$ext;
    }
}
