<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class EditPdfMetadata implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'metadata.pdf';
        $this->runPython($this->runner, 'edit-metadata', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--title', (string) ($options['title'] ?? ''),
            '--author', (string) ($options['author'] ?? ''),
            '--subject', (string) ($options['subject'] ?? ''),
            '--keywords', (string) ($options['keywords'] ?? ''),
        ]);

        return $outPath;
    }
}
