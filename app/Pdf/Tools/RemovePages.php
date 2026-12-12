<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;

class RemovePages implements PdfTool
{
    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $pages = trim((string) ($options['pages'] ?? ''));
        if ($pages === '' || ! preg_match('/^[\d,\-\s]+$/', $pages)) {
            throw new EngineException('Please specify valid page numbers to remove.');
        }

        $input = $inputPaths[0];
        $outPath = $workDir.DIRECTORY_SEPARATOR.'removed.pdf';

        if (! $this->detector->hasBinary('qpdf')) {
            $totalPages = $this->fpdi->pageCount($input);
            $toRemove = $this->fpdi->expandPageSpec($pages, $totalPages);
            $keep = array_values(array_diff(range(1, max(1, $totalPages)), $toRemove));
            if ($keep === []) {
                throw new EngineException('Cannot remove all pages from the PDF.');
            }

            return $this->fpdi->copyPages($input, $keep, $outPath);
        }

        $totalPages = (int) trim($this->runner->run([$this->runner->binary('qpdf'), '--show-npages', $input], $workDir, 30));
        $toRemove = $this->fpdi->expandPageSpec($pages, $totalPages);
        $keep = array_values(array_diff(range(1, max(1, $totalPages)), $toRemove));

        if ($keep === []) {
            throw new EngineException('Cannot remove all pages from the PDF.');
        }

        $this->runner->run([
            $this->runner->binary('qpdf'),
            $input,
            '--pages',
            $input,
            implode(',', $keep),
            '--',
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
