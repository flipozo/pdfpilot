<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;

class CompressPdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $quality = (string) ($options['quality'] ?? 'medium');
        $preset = match ($quality) {
            'low' => '/screen',
            'high' => '/printer',
            default => '/ebook',
        };

        $outPath = $workDir.DIRECTORY_SEPARATOR.'compressed.pdf';
        $this->runner->run([
            $this->runner->binary('gs'),
            '-sDEVICE=pdfwrite',
            '-dCompatibilityLevel=1.4',
            "-dPDFSETTINGS={$preset}",
            '-dNOPAUSE',
            '-dQUIET',
            '-dBATCH',
            "-sOutputFile={$outPath}",
            $inputPaths[0],
        ], $workDir, 180);

        return $outPath;
    }
}
