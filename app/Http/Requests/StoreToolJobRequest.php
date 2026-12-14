<?php

namespace App\Http\Requests;

use App\Services\PlanResolver;
use App\Services\ToolAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreToolJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tool = $this->toolConfig();
        $minFiles = (int) ($tool['min_files'] ?? 1);
        $planLimits = $this->planLimits();
        $maxFiles = min((int) ($tool['max_files'] ?? 10), (int) ($planLimits['max_files_per_job'] ?? 10));
        $maxKb = (int) ($planLimits['max_file_size_mb'] ?? 10) * 1024;

        $rules = [
            'files' => [
                $minFiles > 0 ? 'required' : 'nullable',
                'array',
                "min:{$minFiles}",
                "max:{$maxFiles}",
            ],
            'files.*' => [
                'file',
                "max:{$maxKb}",
            ],
            'options' => ['nullable', 'array'],
        ];

        foreach ($tool['options'] ?? [] as $option) {
            $key = 'options.'.$option['key'];
            $required = (bool) ($option['required'] ?? false) ? 'required' : 'nullable';
            $type = (string) ($option['type'] ?? 'text');

            $rules[$key] = match ($type) {
                'number', 'range' => [$required, 'numeric'],
                'checkbox' => [$required, 'boolean'],
                'select' => [$required, 'string', 'in:'.implode(',', $option['choices'] ?? [])],
                default => [$required, 'string', 'max:5000'],
            };
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $tool = $this->toolConfig();
            /** @var list<string> $acceptedMimes */
            $acceptedMimes = $tool['accepted_mimes'] ?? [];

            /** @var array<int, UploadedFile> $files */
            $files = $this->file('files', []);
            if (! is_array($files) || $files === []) {
                return;
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);

            foreach ($files as $index => $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $realMime = $finfo->file($file->getRealPath());
                if (! is_string($realMime) || ! in_array($realMime, $acceptedMimes, true)) {
                    $validator->errors()->add(
                        "files.{$index}",
                        'Invalid file type. Allowed types: '.implode(', ', $acceptedMimes).'.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function toolConfig(): array
    {
        $slug = (string) $this->route('slug');
        $tool = config("pdftools.tools.{$slug}");

        $availability = app(ToolAvailability::class);
        if (! is_array($tool) || ! $availability->isEnabled($slug, $tool)) {
            abort(404);
        }

        $tool['tier'] = $availability->effectiveTier($slug, $tool);

        return $tool;
    }

    /**
     * @return array<string, mixed>
     */
    private function planLimits(): array
    {
        $planResolver = app(PlanResolver::class);
        $plan = $planResolver->resolve($this->user());

        return $planResolver->limits($plan);
    }
}
