<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class ComparePdf implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        if (count($inputPaths) < 2) {
            throw new EngineException('Two PDF files are required for comparison.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'comparison.pdf';
        $this->runPython($this->runner, 'compare', [
            '--in1', $inputPaths[0],
            '--in2', $inputPaths[1],
            '--out', $outPath,
            '--mode', (string) ($options['mode'] ?? 'text'),
        ], 180);

        return $outPath;
    }
}
