<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class PdfToPowerpoint implements PdfTool
{
    use RunsPythonWorker;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'presentation.pptx';
        $this->runPython('pdf-to-powerpoint', ['--in', $inputPaths[0], '--out', $outPath], 240);

        return $outPath;
    }
}
