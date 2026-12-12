<?php

namespace App\Pdf\Tools\Concerns;

use App\Pdf\Exceptions\EngineException;

trait RunsPythonWorker
{
    use RunsProcess;

    /**
     * Invoke the Python worker script with a subcommand and arguments.
     *
     * @param  array<int, string>  $args
     */
    protected function runPython(string $subcommand, array $args, int $timeout = 180): void
    {
        $script = base_path('pdf-engine/run.py');

        if (! is_file($script)) {
            throw new EngineException('PDF Python worker is not available.');
        }

        $command = array_merge(
            [$this->binary('python'), $script, $subcommand],
            $args,
        );

        $output = $this->runProcess($command, base_path('pdf-engine'), $timeout);
        $decoded = json_decode(trim($output), true);

        if (is_array($decoded) && ($decoded['ok'] ?? true) === false) {
            throw new EngineException((string) ($decoded['error'] ?? 'PDF processing failed.'));
        }
    }
}
