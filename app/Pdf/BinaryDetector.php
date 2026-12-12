<?php

namespace App\Pdf;

use Symfony\Component\Process\ExecutableFinder;

class BinaryDetector
{
    /** @var array<string, bool> */
    protected static array $resolved = [];

    public function canRunProcesses(): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return ! in_array('proc_open', $disabled, true);
    }

    public function hasBinary(string $key): bool
    {
        if (! $this->canRunProcesses()) {
            return false;
        }

        $binary = (string) config("pdftools.binaries.{$key}", $key);

        if (array_key_exists($binary, self::$resolved)) {
            return self::$resolved[$binary];
        }

        $finder = new ExecutableFinder;

        return self::$resolved[$binary] = ($finder->find($binary) !== null || is_executable($binary));
    }

    public function isSharedHosting(): bool
    {
        return (bool) config('pdftools.shared_hosting', false) || ! $this->canRunProcesses();
    }
}
