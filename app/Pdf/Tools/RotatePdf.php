<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;

class RotatePdf implements PdfTool
{
    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $angle = (string) ($options['angle'] ?? '90');
        if (! in_array($angle, ['90', '180', '270'], true)) {
            throw new EngineException('Rotation angle must be 90, 180, or 270.');
        }

        $pages = preg_replace('/\s+/', '', (string) ($options['pages'] ?? ''));
        $outPath = $workDir.DIRECTORY_SEPARATOR.'rotated.pdf';

        if (! $this->detector->hasBinary('qpdf')) {
            $total = $this->fpdi->pageCount($inputPaths[0]);
            $targetPages = $pages !== '' ? $this->fpdi->expandPageSpec($pages, $total) : range(1, max(1, $total));
            $rotations = array_fill_keys($targetPages, (int) $angle);

            return $this->fpdi->copyPages($inputPaths[0], range(1, max(1, $total)), $outPath, $rotations);
        }

        $rotateSpec = $pages !== '' ? "+{$angle}:{$pages}" : "+{$angle}";
        $this->runner->run([
            $this->runner->binary('qpdf'),
            $inputPaths[0],
            "--rotate={$rotateSpec}",
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
