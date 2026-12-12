<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RendersLaravelPdf;

class ScanToPdf implements PdfTool
{
    use RendersLaravelPdf;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $html = $this->buildImagesHtml($inputPaths);
        $outPath = $workDir.DIRECTORY_SEPARATOR.'scanned.pdf';

        return $this->renderHtmlToPdf(
            $html,
            $outPath,
            (string) ($options['page_size'] ?? 'a4'),
            (string) ($options['orientation'] ?? 'portrait'),
        );
    }
}
