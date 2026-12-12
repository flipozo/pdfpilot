<?php

namespace App\Http\Controllers;

use App\Models\ToolJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $jobs = $request->user()
            ->toolJobs()
            ->where('created_at', '>=', now()->subHours(24))
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (ToolJob $job): array => $this->serializeJob($job));

        return response()->json(['jobs' => $jobs]);
    }

    public function show(Request $request, ToolJob $job): Response
    {
        $this->authorizeJob($request, $job);

        return Inertia::render('Jobs/Show', [
            'job' => $this->serializeJob($job),
        ]);
    }

    public function status(Request $request, ToolJob $job): JsonResponse
    {
        $this->authorizeJob($request, $job);

        return response()->json($this->serializeJob($job));
    }

    public function download(Request $request, ToolJob $job): BinaryFileResponse
    {
        $this->authorizeJob($request, $job);

        if ($job->status !== ToolJob::STATUS_DONE || $job->isExpired() || $job->output_path === null) {
            abort(404);
        }

        $absolutePath = storage_path('app/tmp/'.$job->id.DIRECTORY_SEPARATOR.$job->output_path);
        if (! is_file($absolutePath)) {
            abort(404);
        }

        $filename = preg_replace('/[^a-zA-Z0-9 _\-.]/', '', (string) ($job->output_name ?: 'result.pdf')) ?: 'result.pdf';

        return response()->download($absolutePath, $filename);
    }

    private function authorizeJob(Request $request, ToolJob $job): void
    {
        if ($job->isExpired()) {
            abort(404);
        }

        $guestHash = $request->attributes->get('guest_hash');
        if (! $job->isOwnedBy($request->user(), is_string($guestHash) ? $guestHash : null)) {
            abort(404);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeJob(ToolJob $job): array
    {
        $downloadUrl = null;
        if ($job->status === ToolJob::STATUS_DONE && ! $job->isExpired()) {
            $downloadUrl = URL::temporarySignedRoute('jobs.download', now()->addHour(), ['job' => $job->id]);
        }

        return [
            'id' => $job->id,
            'tool' => $job->tool,
            'tool_name' => (string) config("pdftools.tools.{$job->tool}.name", $job->tool),
            'status' => $job->status,
            'input_names' => $job->input_names ?? [],
            'output_name' => $job->output_name,
            'error_message' => $job->error_message,
            'download_url' => $downloadUrl,
            'finished_at' => $job->finished_at?->toIso8601String(),
            'expires_at' => $job->expires_at?->toIso8601String(),
            'created_at' => $job->created_at?->toIso8601String(),
        ];
    }
}
