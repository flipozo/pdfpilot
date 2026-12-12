<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;

class OcrPdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $language = preg_replace('/[^a-zA-Z_+]/', '', (string) ($options['language'] ?? 'eng')) ?: 'eng';
        $outPath = $workDir.DIRECTORY_SEPARATOR.'ocr.pdf';

        $this->runner->run([
            $this->runner->binary('ocrmypdf'),
            '-l',
            $language,
            '--skip-text',
            $inputPaths[0],
            $outPath,
        ], $workDir, 300);

        return $outPath;
    }
}
