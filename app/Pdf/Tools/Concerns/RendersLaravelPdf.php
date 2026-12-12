<?php

namespace App\Pdf\Tools\Concerns;

use App\Pdf\BinaryDetector;
use Spatie\LaravelPdf\Enums\Format;
use Spatie\LaravelPdf\Facades\Pdf;

trait RendersLaravelPdf
{
    protected function renderHtmlToPdf(string $html, string $outPath, string $paperSize = 'a4', string $orientation = 'portrait'): string
    {
        $configured = (string) config('pdftools.pdf_driver', 'dompdf');
        $driver = ($configured === 'browsershot' && app(BinaryDetector::class)->isSharedHosting())
            ? 'dompdf'
            : $configured;

        $format = strtolower($paperSize) === 'letter' ? Format::Letter : Format::A4;

        $builder = Pdf::html($html)
            ->driver($driver)
            ->format($format);

        if (strtolower($orientation) === 'landscape') {
            $builder->landscape();
        } else {
            $builder->portrait();
        }

        $builder->save($outPath);

        return $outPath;
    }

    /**
     * Build a clean HTML document embedding one image per page.
     *
     * @param  array<int, string>  $imagePaths
     */
    protected function buildImagesHtml(array $imagePaths): string
    {
        $pages = [];
        foreach ($imagePaths as $path) {
            $mime = mime_content_type($path) ?: 'image/jpeg';
            $data = base64_encode((string) file_get_contents($path));
            $pages[] = '<div class="page"><img src="data:'.$mime.';base64,'.$data.'" /></div>';
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            .'@page { margin: 0; }'
            .'body { margin: 0; padding: 0; }'
            .'.page { page-break-after: always; display: flex; align-items: center; justify-content: center; width: 100vw; height: 100vh; }'
            .'.page:last-child { page-break-after: auto; }'
            .'img { max-width: 100%; max-height: 100%; object-fit: contain; }'
            .'</style></head><body>'.implode('', $pages).'</body></html>';
    }
}
