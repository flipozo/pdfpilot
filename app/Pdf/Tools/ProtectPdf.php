<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;

class ProtectPdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $password = (string) ($options['password'] ?? '');
        if ($password === '') {
            throw new EngineException('Password is required to protect the PDF.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'protected.pdf';
        $this->runner->run([
            $this->runner->binary('qpdf'),
            '--encrypt',
            $password,
            $password,
            '256',
            '--',
            $inputPaths[0],
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
