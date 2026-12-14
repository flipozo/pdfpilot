<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreToolJobRequest;
use App\Jobs\ProcessToolJob;
use App\Models\ToolJob;
use App\Services\QuotaService;
use App\Services\ToolAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ToolController extends Controller
{
    public function show(string $slug, ToolAvailability $availability): Response
    {
        $tool = config("pdftools.tools.{$slug}");
        if (! is_array($tool) || ! $availability->isEnabled($slug, $tool)) {
            abort(404);
        }

        $effective = $availability->applyOverrides($slug, $tool);

        return Inertia::render('Tools/Show', [
            'tool' => [
                'slug' => $slug,
                'name' => $effective['name'],
                'category' => $effective['category'],
                'description' => $effective['description'],
                'notice' => $tool['notice'] ?? null,
                'icon' => $effective['icon'],
                'tier' => $effective['tier'],
                'accepted_mimes' => $tool['accepted_mimes'] ?? [],
                'min_files' => (int) ($tool['min_files'] ?? 1),
                'max_files' => (int) ($tool['max_files'] ?? 10),
                'reorderable' => (bool) ($tool['reorderable'] ?? false),
                'options' => $tool['options'] ?? [],
            ],
        ]);
    }

    public function store(StoreToolJobRequest $request, string $slug, QuotaService $quotaService): RedirectResponse|HttpResponse
    {
        $tool = $request->toolConfig();
        $user = $request->user();
        $guestHash = $request->attributes->get('guest_hash');

        $quota = $quotaService->check((string) ($tool['tier'] ?? 'free'), $user, is_string($guestHash) ? $guestHash : null);
        if (! $quota['allowed']) {
            if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                return response([
                    'message' => $quota['message'],
                    'reason' => $quota['reason'],
                ], $quota['status']);
            }

            return back()
                ->with('error', $quota['message'])
                ->with('quota_reason', $quota['reason']);
        }

        $jobId = (string) Str::uuid();
        $workDir = storage_path("app/tmp/{$jobId}");
        File::ensureDirectoryExists($workDir);

        /** @var array<int, UploadedFile> $files */
        $files = $request->file('files', []);
        $inputPaths = [];
        $inputNames = [];

        foreach ($files as $index => $file) {
            $ext = strtolower($file->guessExtension() ?: 'bin');
            $storedName = 'input_'.($index + 1).'.'.$ext;
            $file->move($workDir, $storedName);
            $inputPaths[] = $storedName;
            $inputNames[] = $file->getClientOriginalName();
        }

        $rawOptions = $request->validated('options', []);
        $ephemeralOptions = [];
        $persistedOptions = [];

        foreach ($tool['options'] ?? [] as $schema) {
            $key = $schema['key'];
            $value = $rawOptions[$key] ?? ($schema['default'] ?? null);

            if (($schema['type'] ?? '') === 'password') {
                $ephemeralOptions[$key] = $value;
            } else {
                $persistedOptions[$key] = $value;
            }
        }

        $toolJob = new ToolJob([
            'tool' => $slug,
            'status' => ToolJob::STATUS_QUEUED,
            'options' => $persistedOptions,
            'input_paths' => $inputPaths,
            'input_names' => $inputNames,
            'user_id' => $user?->id,
            'guest_hash' => $user === null && is_string($guestHash) ? $guestHash : null,
            'plan' => $quota['plan'],
            'tier' => (string) ($tool['tier'] ?? 'free'),
        ]);
        $toolJob->id = $jobId;
        $toolJob->save();

        $queue = (string) ($quota['limits']['queue'] ?? config('pdftools.queue', 'pdf'));
        ProcessToolJob::dispatch($toolJob, $ephemeralOptions)->onQueue($queue);

        return redirect()->route('jobs.show', ['job' => $toolJob->id]);
    }
}
