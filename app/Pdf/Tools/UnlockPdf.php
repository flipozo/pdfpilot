<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\Tools\Concerns\RunsProcess;

class UnlockPdf implements PdfTool
{
    use RunsProcess;

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $password = (string) ($options['password'] ?? '');
        if ($password === '') {
            throw new EngineException('Password is required to unlock the PDF.');
        }

        $outPath = $workDir.DIRECTORY_SEPARATOR.'unlocked.pdf';
        $this->runProcess([
            $this->binary('qpdf'),
            "--password={$password}",
            '--decrypt',
            $inputPaths[0],
            $outPath,
        ], $workDir, 120);

        return $outPath;
    }
}
