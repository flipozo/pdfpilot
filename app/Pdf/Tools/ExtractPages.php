<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;

class ExtractPages implements PdfTool
{
    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $pages = preg_replace('/\s+/', '', (string) ($options['pages'] ?? ''));
        if ($pages === '' || ! preg_match('/^[\d,\-]+$/', $pages)) {
            throw new EngineException('Please specify valid page numbers to extract.');
        }

        $input = $inputPaths[0];
        $outPath = $workDir.DIRECTORY_SEPARATOR.'extracted.pdf';

        if (! $this->detector->hasBinary('qpdf')) {
            $total = $this->fpdi->pageCount($input);

            return $this->fpdi->copyPages($input, $this->fpdi->expandPageSpec($pages, $total), $outPath);
        }

        $this->runner->run([
            $this->runner->binary('qpdf'),
            $input,
            '--pages',
            $input,
            $pages,
            '--',
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
