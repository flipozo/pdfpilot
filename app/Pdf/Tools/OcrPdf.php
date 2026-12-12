<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsProcess;

class OcrPdf implements PdfTool
{
    use RunsProcess;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $language = preg_replace('/[^a-zA-Z_+]/', '', (string) ($options['language'] ?? 'eng')) ?: 'eng';
        $outPath = $workDir.DIRECTORY_SEPARATOR.'ocr.pdf';

        $this->runProcess([
            $this->binary('ocrmypdf'),
            '-l',
            $language,
            '--skip-text',
            $inputPaths[0],
            $outPath,
        ], $workDir, 300);

        return $outPath;
    }
}
