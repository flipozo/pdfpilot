<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsProcess;

class RepairPdf implements PdfTool
{
    use RunsProcess;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'repaired.pdf';
        $this->runProcess([
            $this->binary('qpdf'),
            '--linearize',
            $inputPaths[0],
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
