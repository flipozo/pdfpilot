<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;

class ExtractPages implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $pages = preg_replace('/\s+/', '', (string) ($options['pages'] ?? ''));
        if ($pages === '' || ! preg_match('/^[\d,\-]+$/', $pages)) {
            throw new EngineException('Please specify valid page numbers to extract.');
        }

        $input = $inputPaths[0];
        $outPath = $workDir.DIRECTORY_SEPARATOR.'extracted.pdf';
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
