<?php

namespace App\Pdf;

use App\Pdf\Exceptions\EngineException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ProcessRunner
{
    /**
     * Run an external command safely with argument arrays (never shell strings).
     *
     * @param  array<int, string>  $command
     */
    public function run(array $command, ?string $cwd = null, int $timeout = 120): string
    {
        $process = new Process($command, $cwd);
        $process->setTimeout($timeout);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            Log::warning('PDFTools process timed out', [
                'binary' => $command[0] ?? 'unknown',
                'timeout' => $timeout,
            ]);

            throw new EngineException('Processing timed out. Please try a smaller file.');
        }

        if (! $process->isSuccessful()) {
            Log::error('PDFTools process failed', [
                'binary' => $command[0] ?? 'unknown',
                'exit_code' => $process->getExitCode(),
                'stderr' => mb_substr($process->getErrorOutput(), 0, 500),
            ]);

            throw new EngineException('File processing failed. Please verify the file is valid and try again.');
        }

        return $process->getOutput();
    }

    /**
     * Resolve a configured binary path/name from config/pdftools.php.
     */
    public function binary(string $key): string
    {
        return (string) config("pdftools.binaries.{$key}", $key);
    }
}
