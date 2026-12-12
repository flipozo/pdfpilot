<?php

namespace App\Pdf\PurePhp;

use App\Pdf\Exceptions\EngineException;
use setasign\Fpdi\Fpdi;

class FpdiHelper
{
    /**
     * @param  array<int, string>  $inputPaths
     */
    public function merge(array $inputPaths, string $outPath): string
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);

        foreach ($inputPaths as $file) {
            $pageCount = $pdf->setSourceFile($file);
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);
            }
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    public function pageCount(string $inputPath): int
    {
        $pdf = new Fpdi;

        return $pdf->setSourceFile($inputPath);
    }

    /**
     * @param  array<int, int>  $pages  1-based page numbers
     * @param  array<int, int>  $rotations  Map of 1-based page number => angle (90, 180, 270)
     */
    public function copyPages(string $inputPath, array $pages, string $outPath, array $rotations = []): string
    {
        if ($pages === []) {
            throw new EngineException('No pages selected.');
        }

        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        $total = $pdf->setSourceFile($inputPath);

        foreach ($pages as $pageNo) {
            if ($pageNo < 1 || $pageNo > $total) {
                continue;
            }
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);
            $angle = $rotations[$pageNo] ?? 0;

            $width = $size['width'];
            $height = $size['height'];
            $orientation = $size['orientation'];
            if (in_array($angle, [90, 270], true)) {
                [$width, $height] = [$height, $width];
                $orientation = $width > $height ? 'L' : 'P';
            }

            $pdf->AddPage($orientation, [$width, $height]);
            $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height']);
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    public function addPageNumbers(string $inputPath, string $outPath, string $position, int $start, string $format): string
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        $total = $pdf->setSourceFile($inputPath);

        for ($pageNo = 1; $pageNo <= $total; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);

            $num = $pageNo + $start - 1;
            $label = match ($format) {
                'Page 1' => "Page {$num}",
                '1 of N' => "{$num} of ".($total + $start - 1),
                default => (string) $num,
            };

            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(50, 50, 50);

            [$vPos, $hPos] = array_pad(explode('-', $position, 2), 2, 'center');
            $y = $vPos === 'top' ? 10 : max(10, $size['height'] - 12);
            $x = match ($hPos) {
                'left' => 12,
                'right' => max(12, $size['width'] - 35),
                default => max(12, ($size['width'] / 2) - 10),
            };

            $pdf->SetXY($x, $y);
            $pdf->Cell(25, 6, $label, 0, 0, 'C');
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    public function addWatermark(string $inputPath, string $outPath, string $text): string
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        $total = $pdf->setSourceFile($inputPath);

        for ($pageNo = 1; $pageNo <= $total; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);

            $pdf->SetFont('Helvetica', 'B', 28);
            $pdf->SetTextColor(180, 180, 180);
            $pdf->SetXY(0, $size['height'] / 2 - 10);
            $pdf->Cell($size['width'], 20, $text, 0, 0, 'C');
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    public function editText(string $inputPath, string $outPath, int $targetPage, float $xPt, float $yPt, string $text, float $size, string $hexColor): string
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        $total = $pdf->setSourceFile($inputPath);

        $rgb = $this->hexToRgb($hexColor);
        $xMm = $xPt * 0.352778;
        $yMm = $yPt * 0.352778;

        for ($pageNo = 1; $pageNo <= $total; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $pageSize = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($pageSize['orientation'], [$pageSize['width'], $pageSize['height']]);
            $pdf->useTemplate($templateId);

            if ($pageNo === max(1, min($total, $targetPage))) {
                $pdf->SetFont('Helvetica', '', max(6, $size));
                $pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);
                $pdf->SetXY($xMm, $yMm);
                $pdf->Write(5, $text);
            }
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    public function signPdf(string $inputPath, string $sigPath, string $outPath, int $targetPage, float $xPt, float $yPt, float $widthPt): string
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        $total = $pdf->setSourceFile($inputPath);

        $xMm = $xPt * 0.352778;
        $yMm = $yPt * 0.352778;
        $wMm = $widthPt * 0.352778;

        for ($pageNo = 1; $pageNo <= $total; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $pageSize = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($pageSize['orientation'], [$pageSize['width'], $pageSize['height']]);
            $pdf->useTemplate($templateId);

            if ($pageNo === max(1, min($total, $targetPage))) {
                $pdf->Image($sigPath, $xMm, $yMm, $wMm);
            }
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    /**
     * @param  array<string, string>  $meta
     */
    public function editMetadata(string $inputPath, string $outPath, array $meta): string
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        if (! empty($meta['title'])) {
            $pdf->SetTitle($meta['title'], true);
        }
        if (! empty($meta['author'])) {
            $pdf->SetAuthor($meta['author'], true);
        }
        if (! empty($meta['subject'])) {
            $pdf->SetSubject($meta['subject'], true);
        }
        if (! empty($meta['keywords'])) {
            $pdf->SetKeywords($meta['keywords'], true);
        }

        $total = $pdf->setSourceFile($inputPath);
        for ($pageNo = 1; $pageNo <= $total; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);
        }

        $pdf->Output('F', $outPath);

        return $outPath;
    }

    /**
     * Expand a page specification like "1,3-5" into a list of 1-based page numbers.
     *
     * @return array<int, int>
     */
    public function expandPageSpec(string $spec, int $max): array
    {
        $result = [];
        foreach (explode(',', $spec) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (str_contains($part, '-')) {
                [$start, $end] = array_map('intval', explode('-', $part, 2));
                for ($i = max(1, $start); $i <= min($max, $end); $i++) {
                    $result[] = $i;
                }
            } elseif (ctype_digit($part)) {
                $num = (int) $part;
                if ($num >= 1 && $num <= $max) {
                    $result[] = $num;
                }
            }
        }

        return $result;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return [17, 24, 39];
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }
}
