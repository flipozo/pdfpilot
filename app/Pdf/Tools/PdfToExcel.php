<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class PdfToExcel implements PdfTool
{
    use RunsPythonWorker;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'spreadsheet.xlsx';
        $this->runPython('pdf-to-excel', ['--in', $inputPaths[0], '--out', $outPath], 240);

        return $outPath;
    }
}
