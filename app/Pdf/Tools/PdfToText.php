<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;

class PdfToText implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'extracted.txt';
        $command = [$this->runner->binary('pdftotext')];

        if ((bool) ($options['keep_layout'] ?? true)) {
            $command[] = '-layout';
        }

        $command[] = $inputPaths[0];
        $command[] = $outPath;

        $this->runner->run($command, $workDir, 120);

        return $outPath;
    }
}
