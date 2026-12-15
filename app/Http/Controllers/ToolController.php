<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreToolJobRequest;
use App\Jobs\ProcessToolJob;
use App\Models\ToolJob;
use App\Pdf\BinaryDetector;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ToolController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $tool = $request->attributes->get('tool_config');

        return Inertia::render('Tools/Show', [
            'tool' => [
                'slug' => $slug,
                'server_compression' => $slug === 'compress-pdf' && app(BinaryDetector::class)->hasBinary('gs'),
                'local' => in_array($slug, config('pdftools.browser_tools'), true),
                'name' => $tool['name'],
                'category' => $tool['category'],
                'description' => $tool['description'],
                'notice' => $tool['notice'] ?? null,
                'icon' => $tool['icon'],
                'tier' => $tool['tier'],
                'accepted_mimes' => $tool['accepted_mimes'] ?? [],
                'min_files' => (int) ($tool['min_files'] ?? 1),
                'max_files' => (int) ($tool['max_files'] ?? 10),
                'reorderable' => (bool) ($tool['reorderable'] ?? false),
                'options' => $tool['options'] ?? [],
            ],
        ]);
    }

    public function localExport(Request $request, string $slug, QuotaService $quotaService): HttpResponse
    {
        abort_unless(in_array($slug, config('pdftools.browser_tools'), true), 404);
        $guest = $request->attributes->get('guest_hash');
        $quota = $quotaService->check($request->attributes->get('tool_config')['tier'], $request->user(), $guest);
        if (! $quota['allowed']) {
            return response(['message' => $quota['message'], 'reason' => $quota['reason']], $quota['status']);
        }

        $quotaService->recordLocalExport($request->user(), $guest);

        return response()->noContent();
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
