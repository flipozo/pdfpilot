<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class FillPdfForms implements PdfTool
{
    use RunsPythonWorker;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'filled.pdf';
        $this->runPython('fill-forms', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--fields', (string) ($options['fields'] ?? '{}'),
        ]);

        return $outPath;
    }
}
