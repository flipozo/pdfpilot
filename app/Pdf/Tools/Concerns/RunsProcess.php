<?php

namespace App\Pdf\Tools\Concerns;

use App\Pdf\Exceptions\EngineException;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

trait RunsProcess
{
    /**
     * Run an external command safely with argument arrays (never shell strings).
     *
     * @param  array<int, string>  $command
     */
    protected function runProcess(array $command, ?string $cwd = null, int $timeout = 120): string
    {
        $pending = Process::timeout($timeout);

        if ($cwd !== null) {
            $pending = $pending->path($cwd);
        }

        try {
            $result = $pending->run($command);
        } catch (ProcessTimedOutException) {
            Log::warning('PDFTools process timed out', [
                'binary' => $command[0] ?? 'unknown',
                'timeout' => $timeout,
            ]);

            throw new EngineException('Processing timed out. Please try a smaller file.');
        }

        if ($result->failed()) {
            Log::error('PDFTools process failed', [
                'binary' => $command[0] ?? 'unknown',
                'exit_code' => $result->exitCode(),
                'stderr' => mb_substr($result->errorOutput(), 0, 500),
            ]);

            throw new EngineException('File processing failed. Please verify the file is valid and try again.');
        }

        return $result->output();
    }

    /**
     * Resolve a configured binary path/name from config/pdftools.php.
     */
    protected function binary(string $key): string
    {
        return (string) config("pdftools.binaries.{$key}", $key);
    }
}
