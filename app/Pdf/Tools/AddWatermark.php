<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class AddWatermark implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'watermarked.pdf';
        $this->runPython($this->runner, 'watermark', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--text', (string) ($options['text'] ?? 'CONFIDENTIAL'),
            '--opacity', (string) ($options['opacity'] ?? 0.25),
            '--position', (string) ($options['position'] ?? 'center'),
            '--rotation', (string) ($options['rotation'] ?? 45),
        ]);

        return $outPath;
    }
}
