<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class AddPageNumbers implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'numbered.pdf';
        $this->runPython($this->runner, 'add-page-numbers', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--position', (string) ($options['position'] ?? 'bottom-center'),
            '--start', (string) ($options['start_number'] ?? 1),
            '--format', (string) ($options['format'] ?? '1'),
        ]);

        return $outPath;
    }
}
