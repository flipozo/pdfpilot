<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\Tools\Concerns\RendersLaravelPdf;

class HtmlToPdf implements PdfTool
{
    use RendersLaravelPdf;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $html = '';

        if ($inputPaths !== [] && is_file($inputPaths[0])) {
            $html = (string) file_get_contents($inputPaths[0]);
        } elseif (trim((string) ($options['html_content'] ?? '')) !== '') {
            $html = (string) $options['html_content'];
        }

        if (trim($html) === '') {
            throw new EngineException('Please upload an HTML file or enter HTML content.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'html.pdf';

        return $this->renderHtmlToPdf(
            $html,
            $outPath,
            (string) ($options['paper_size'] ?? 'a4'),
            (string) ($options['orientation'] ?? 'portrait'),
        );
    }
}
