<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\ExecutableFinder;

class CheckBinariesCommand extends Command
{
    protected $signature = 'pdftools:check-binaries';

    protected $description = 'Check availability of external PDF and image processing binaries';

    public function handle(): int
    {
        $finder = new ExecutableFinder;
        /** @var array<string, string> $binaries */
        $binaries = config('pdftools.binaries', []);
        $missing = 0;

        $rows = [];
        foreach ($binaries as $key => $binary) {
            $resolved = $finder->find($binary);
            $available = $resolved !== null || is_executable($binary);

            if (! $available) {
                $missing++;
            }

            $rows[] = [
                $key,
                $binary,
                $available ? 'OK' : 'MISSING',
                $resolved ?? '-',
            ];
        }

        $this->table(['Key', 'Configured', 'Status', 'Resolved Path'], $rows);

        if ($missing > 0) {
            $this->warn("{$missing} binary/binaries not found in PATH.");

            return self::FAILURE;
        }

        $this->info('All configured binaries are available.');

        return self::SUCCESS;
    }
}
