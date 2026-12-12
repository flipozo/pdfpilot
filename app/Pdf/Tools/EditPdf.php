<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class EditPdf implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'edited.pdf';
        $this->runPython($this->runner, 'edit-pdf', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--page', (string) ($options['page'] ?? 1),
            '--x', (string) ($options['x'] ?? 72),
            '--y', (string) ($options['y'] ?? 72),
            '--text', (string) ($options['text'] ?? ''),
            '--size', (string) ($options['size'] ?? 14),
            '--color', (string) ($options['color'] ?? '#111827'),
        ]);

        return $outPath;
    }
}
