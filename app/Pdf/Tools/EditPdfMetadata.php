<?php

namespace App\Pdf\Tools;

use App\Pdf\BinaryDetector;
use App\Pdf\Contracts\PdfTool;
use App\Pdf\ProcessRunner;
use App\Pdf\PurePhp\FpdiHelper;
use App\Pdf\Tools\Concerns\RunsPythonWorker;

class EditPdfMetadata implements PdfTool
{
    use RunsPythonWorker;

    public function __construct(
        protected ProcessRunner $runner,
        protected BinaryDetector $detector,
        protected FpdiHelper $fpdi,
    ) {}

    public function handle(array $inputPaths, array $options, string $workDir): string
    {
        $outPath = $workDir.DIRECTORY_SEPARATOR.'metadata.pdf';
        $meta = [
            'title' => (string) ($options['title'] ?? ''),
            'author' => (string) ($options['author'] ?? ''),
            'subject' => (string) ($options['subject'] ?? ''),
            'keywords' => (string) ($options['keywords'] ?? ''),
        ];

        if (! $this->detector->hasBinary('python')) {
            return $this->fpdi->editMetadata($inputPaths[0], $outPath, $meta);
        }

        $this->runPython($this->runner, 'edit-metadata', [
            '--in', $inputPaths[0],
            '--out', $outPath,
            '--title', $meta['title'],
            '--author', $meta['author'],
            '--subject', $meta['subject'],
            '--keywords', $meta['keywords'],
        ]);

        return $outPath;
    }
}
