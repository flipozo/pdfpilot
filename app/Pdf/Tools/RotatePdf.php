<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;

class RotatePdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $angle = (string) ($options['angle'] ?? '90');
        if (! in_array($angle, ['90', '180', '270'], true)) {
            throw new EngineException('Rotation angle must be 90, 180, or 270.');
        }

        $pages = preg_replace('/\s+/', '', (string) ($options['pages'] ?? ''));
        $rotateSpec = $pages !== '' ? "+{$angle}:{$pages}" : "+{$angle}";

        $outPath = $workDir.DIRECTORY_SEPARATOR.'rotated.pdf';
        $this->runner->run([
            $this->runner->binary('qpdf'),
            $inputPaths[0],
            "--rotate={$rotateSpec}",
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
