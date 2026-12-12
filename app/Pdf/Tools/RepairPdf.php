<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;

class RepairPdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'repaired.pdf';
        $this->runner->run([
            $this->runner->binary('qpdf'),
            '--linearize',
            $inputPaths[0],
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
