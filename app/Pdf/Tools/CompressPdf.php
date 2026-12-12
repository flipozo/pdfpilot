<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RunsProcess;

class CompressPdf implements PdfTool
{
    use RunsProcess;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $quality = (string) ($options['quality'] ?? 'medium');
        $preset = match ($quality) {
            'low' => '/screen',
            'high' => '/printer',
            default => '/ebook',
        };

        $outPath = $workDir.DIRECTORY_SEPARATOR.'compressed.pdf';
        $this->runProcess([
            $this->binary('gs'),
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
