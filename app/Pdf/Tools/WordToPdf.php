<?php

namespace App\Pdf\Tools;

use App\Pdf\Contracts\PdfTool;
use App\Pdf\Exceptions\EngineException;
use App\Pdf\ProcessRunner;
use Illuminate\Support\Facades\Http;

class WordToPdf implements PdfTool
{
    public function __construct(protected ProcessRunner $runner) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $input = $inputPaths[0];
        $gotenberg = config('pdftools.gotenberg_url');

        if (is_string($gotenberg) && $gotenberg !== '') {
            $outPath = $workDir.DIRECTORY_SEPARATOR.'converted.pdf';
            $response = Http::timeout(120)
                ->attach('files', (string) file_get_contents($input), basename($input))
                ->post(rtrim($gotenberg, '/').'/forms/libreoffice/convert');

            if (! $response->successful()) {
                throw new EngineException('Document conversion failed.');
            }

            file_put_contents($outPath, $response->body());

            return $outPath;
        }

        $this->runner->run([
            $this->runner->binary('soffice'),
            '--headless',
            '--convert-to',
            'pdf',
            '--outdir',
            $workDir,
            $input,
        ], $workDir, 180);

        $expected = $workDir.DIRECTORY_SEPARATOR.pathinfo($input, PATHINFO_FILENAME).'.pdf';
        if (! is_file($expected)) {
            throw new EngineException('Converted PDF was not created.');
        }

        return $expected;
    }
}
