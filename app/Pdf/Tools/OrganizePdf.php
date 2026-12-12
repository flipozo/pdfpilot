<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;

class OrganizePdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $order = preg_replace('/\s+/', '', (string) ($options['page_order'] ?? ''));
        if ($order === '' || ! preg_match('/^[\d,\-]+$/', $order)) {
            throw new EngineException('Please provide a valid page order.');
        }

        $input = $inputPaths[0];
        $outPath = $workDir.DIRECTORY_SEPARATOR.'organized.pdf';
        $this->runner->run([
            $this->runner->binary('qpdf'),
            $input,
            '--pages',
            $input,
            $order,
            '--',
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
