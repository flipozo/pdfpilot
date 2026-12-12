<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class CropPdf implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'cropped.pdf';
        $this->runPython($this->runner, 'crop-pdf', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--top', (string) ($options['top'] ?? 20),
            '--right', (string) ($options['right'] ?? 20),
            '--bottom', (string) ($options['bottom'] ?? 20),
            '--left', (string) ($options['left'] ?? 20),
        ]);

        return $outPath;
    }
}
