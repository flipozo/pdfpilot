<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Tools\Concerns\RendersLaravelPdf;

class CreatePdf implements PdfTool
{
    use RendersLaravelPdf;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $text = (string) ($options['text'] ?? '');
        if ($text === '' && $inputPaths !== [] && is_file($inputPaths[0])) {
            $text = (string) file_get_contents($inputPaths[0]);
        }

        $safeText = nl2br(e($text !== '' ? $text : 'Blank PDF Document'));
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            .'body { font-family: sans-serif; padding: 48px; line-height: 1.6; color: #111827; }'
            .'</style></head><body><div>'.$safeText.'</div></body></html>';

        $outPath = $workDir.DIRECTORY_SEPARATOR.'created.pdf';

        return $this->renderHtmlToPdf(
            $html,
            $outPath,
            (string) ($options['paper_size'] ?? 'a4'),
            (string) ($options['orientation'] ?? 'portrait'),
        );
    }
}
