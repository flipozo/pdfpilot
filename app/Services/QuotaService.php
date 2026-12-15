<?php

namespace App\Services;

use App\Models\ToolJob;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

class QuotaService
{
    public function __construct(protected PlanResolver $planResolver) {}

    /**
     * Check the plan without consuming or querying job quotas.
     *
     * @return array{
     *     allowed: bool,
     *     status: int,
     *     reason: string|null,
     *     message: string|null,
     *     plan: string,
     *     limits: array<string, mixed>
     * }
     */
    public function checkTier(string $toolTier, ?User $user): array
    {
        $plan = $this->planResolver->resolve($user);
        $limits = $this->planResolver->limits($plan);

        if (! in_array($toolTier, $limits['tiers'], true)) {
            return [
                'allowed' => false,
                'status' => 403,
                'reason' => 'upgrade_required',
                'message' => 'This tool requires a Pro plan.',
                'plan' => $plan,
                'limits' => $limits,
            ];
        }

        return [
            'allowed' => true,
            'status' => 200,
            'reason' => null,
            'message' => null,
            'plan' => $plan,
            'limits' => $limits,
        ];
    }

    /**
     * @return array{allowed: bool, status: int, reason: string|null, message: string|null, plan: string, limits: array<string, mixed>}
     */
    public function check(string $toolTier, ?User $user, ?string $guestHash): array
    {
        $access = $this->checkTier($toolTier, $user);
        if (! $access['allowed']) {
            return $access;
        }

        $plan = $access['plan'];
        $limits = $access['limits'];
        if ($this->jobsToday($user, $guestHash) >= $limits['jobs_per_day']) {
            return [
                'allowed' => false,
                'status' => 429,
                'reason' => 'daily_limit',
                'message' => "You have reached your daily limit of {$limits['jobs_per_day']} jobs.",
                'plan' => $plan,
                'limits' => $limits,
            ];
        }

        if ($this->concurrentJobs($user, $guestHash) >= $limits['concurrent_jobs']) {
            return [
                'allowed' => false,
                'status' => 429,
                'reason' => 'concurrent_limit',
                'message' => "You already have {$limits['concurrent_jobs']} active job(s) running. Please wait for them to finish.",
                'plan' => $plan,
                'limits' => $limits,
            ];
        }

        return $access;
    }

    private function localKey(?User $user, ?string $guestHash): string
    {
        return 'local-export:'.now()->toDateString().':'.($user ? 'user-'.$user->id : 'guest-'.$guestHash);
    }

    public function recordLocalExport(?User $user, ?string $guestHash): void
    {
        RateLimiter::increment($this->localKey($user, $guestHash), 86400);
    }

    public function jobsToday(?User $user, ?string $guestHash): int
    {
        $local = RateLimiter::attempts($this->localKey($user, $guestHash));
        $query = ToolJob::query()->where('created_at', '>=', now()->startOfDay());

        if ($user !== null) {
            return $local + $query->where('user_id', $user->id)->count();
        }

        if ($guestHash === null) {
            return 0;
        }

        return $local + $query->where('guest_hash', $guestHash)->count();
    }

    public function concurrentJobs(?User $user, ?string $guestHash): int
    {
        $query = ToolJob::query()->whereIn('status', [ToolJob::STATUS_QUEUED, ToolJob::STATUS_PROCESSING]);

        if ($user !== null) {
            return $query->where('user_id', $user->id)->count();
        }

        if ($guestHash === null) {
            return 0;
        }

        return $query->where('guest_hash', $guestHash)->count();
    }
}
