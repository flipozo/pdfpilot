<?php

namespace App\Services;

use App\Models\Setting;
use App\Pdf\BinaryDetector;

class ToolAvailability
{
    public function __construct(protected BinaryDetector $detector) {}

    /**
     * Determine whether a tool should be enabled in the current environment.
     *
     * @param  array<string, mixed>  $tool
     */
    public function isEnabled(string $slug, array $tool): bool
    {
        $overrides = (array) Setting::getValue('tool_overrides', []);
        if (isset($overrides[$slug]['enabled'])) {
            if (! $overrides[$slug]['enabled']) {
                return false;
            }
        } elseif (! ($tool['enabled'] ?? false)) {
            return false;
        }

        if (! $this->detector->isSharedHosting()) {
            return true;
        }

        $requiredBinary = $tool['requires_binary'] ?? null;
        if (! is_string($requiredBinary) || $requiredBinary === '') {
            return true;
        }

        if ($requiredBinary === 'soffice' && is_string(config('pdftools.gotenberg_url')) && config('pdftools.gotenberg_url') !== '') {
            return true;
        }

        return $this->detector->hasBinary($requiredBinary);
    }

    /**
     * @param  array<string, mixed>  $tool
     */
    public function effectiveTier(string $slug, array $tool): string
    {
        $overrides = (array) Setting::getValue('tool_overrides', []);

        return (string) ($overrides[$slug]['tier'] ?? ($tool['tier'] ?? 'free'));
    }
}
