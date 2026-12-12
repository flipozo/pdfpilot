<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\Tools\Concerns\RunsProcess;

class ProtectPdf implements PdfTool
{
    use RunsProcess;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $password = (string) ($options['password'] ?? '');
        if ($password === '') {
            throw new EngineException('Password is required to protect the PDF.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'protected.pdf';
        $this->runProcess([
            $this->binary('qpdf'),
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
