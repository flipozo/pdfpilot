<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ToolJob;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::query()->count(),
            'total_jobs' => ToolJob::query()->count(),
            'jobs_today' => ToolJob::query()->where('created_at', '>=', now()->startOfDay())->count(),
            'failed_today' => ToolJob::query()
                ->where('created_at', '>=', now()->startOfDay())
                ->where('status', ToolJob::STATUS_FAILED)
                ->count(),
            'active_jobs' => ToolJob::query()
                ->whereIn('status', [ToolJob::STATUS_QUEUED, ToolJob::STATUS_PROCESSING])
                ->count(),
            'total_tools' => count(config('pdftools.tools', [])),
        ];

        $recentJobs = ToolJob::query()
            ->latest()
            ->limit(25)
            ->get(['id', 'tool', 'status', 'plan', 'tier', 'created_at', 'finished_at'])
            ->map(fn (ToolJob $job): array => [
                'id' => $job->id,
                'tool' => $job->tool,
                'status' => $job->status,
                'plan' => $job->plan,
                'tier' => $job->tier,
                'created_at' => $job->created_at?->toDateTimeString(),
            ]);

        return view('admin', [
            'stats' => $stats,
            'recentJobs' => $recentJobs,
        ]);
    }
}
