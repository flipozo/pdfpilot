<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class RedactPdf implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'redacted.pdf';
        $this->runPython($this->runner, 'redact', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--terms', (string) ($options['search_terms'] ?? ''),
        ]);

        return $outPath;
    }
}
