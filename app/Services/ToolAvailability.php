<?php

namespace App\Services;

use App\Models\Setting;
use App\Pdf\BinaryDetector;

class ToolAvailability
{
    public function __construct(protected BinaryDetector $detector) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function catalog(): array
    {
        $overrides = (array) Setting::getValue('tool_overrides', []);
        $tools = [];
        foreach (config('pdftools.tools', []) as $slug => $tool) {
            if (is_array($tool)) {
                $tools[] = $this->applyOverrides((string) $slug, $tool, $overrides);
            }
        }

        return $tools;
    }

    /**
     * Determine whether a tool should be enabled in the current environment.
     *
     * @param  array<string, mixed>  $tool
     * @param  array<string, array<string, mixed>>|null  $overrides
     */
    public function isEnabled(string $slug, array $tool, ?array $overrides = null): bool
    {
        $overrides ??= (array) Setting::getValue('tool_overrides', []);
        if (isset($overrides[$slug]['enabled'])) {
            if (! $overrides[$slug]['enabled']) {
                return false;
            }
        } elseif (! ($tool['enabled'] ?? false)) {
            return false;
        }

        if (in_array($slug, config('pdftools.browser_tools'), true) || ! $this->detector->isSharedHosting()) {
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
     * @param  array<string, array<string, mixed>>|null  $overrides
     */
    public function effectiveTier(string $slug, array $tool, ?array $overrides = null): string
    {
        $overrides ??= (array) Setting::getValue('tool_overrides', []);

        return (string) ($overrides[$slug]['tier'] ?? ($tool['tier'] ?? 'free'));
    }

    /**
     * Merge saved admin overrides onto a tool definition from config.
     *
     * @param  array<string, mixed>  $tool
     * @param  array<string, array<string, mixed>>|null  $overrides
     * @return array<string, mixed>
     */
    public function applyOverrides(string $slug, array $tool, ?array $overrides = null): array
    {
        $overrides ??= (array) Setting::getValue('tool_overrides', []);
        $override = isset($overrides[$slug]) && is_array($overrides[$slug]) ? $overrides[$slug] : [];

        return [
            'slug' => $slug,
            'name' => isset($override['name']) && $override['name'] !== '' ? (string) $override['name'] : (string) ($tool['name'] ?? $slug),
            'category' => (string) ($tool['category'] ?? 'general'),
            'description' => isset($override['description']) && $override['description'] !== '' ? (string) $override['description'] : (string) ($tool['description'] ?? ''),
            'icon' => array_key_exists('icon', $override) && is_string($override['icon']) && $override['icon'] !== '' ? $override['icon'] : (string) ($tool['icon'] ?? ''),
            'enabled' => $this->isEnabled($slug, $tool, $overrides),
            'tier' => $this->effectiveTier($slug, $tool, $overrides),
            'requires_binary' => $tool['requires_binary'] ?? null,
        ];
    }
}
