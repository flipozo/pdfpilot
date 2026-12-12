<?php

namespace App\Services;

use App\Models\User;

class PlanResolver
{
    public function resolve(?User $user): string
    {
        if ($user === null) {
            return 'guest';
        }

        if ($user->subscribed('default')) {
            return 'pro';
        }

        return 'free';
    }

    /**
     * @return array{
     *     label: string,
     *     tiers: list<string>,
     *     max_file_size_mb: int,
     *     max_files_per_job: int,
     *     jobs_per_day: int,
     *     concurrent_jobs: int,
     *     file_ttl_minutes: int,
     *     queue: string
     * }
     */
    public function limits(string $plan): array
    {
        /** @var array<string, mixed> $config */
        $config = config("pdftools.plans.{$plan}", config('pdftools.plans.guest'));

        return [
            'label' => (string) ($config['label'] ?? 'Guest'),
            'tiers' => array_values($config['tiers'] ?? ['free']),
            'max_file_size_mb' => (int) ($config['max_file_size_mb'] ?? 10),
            'max_files_per_job' => (int) ($config['max_files_per_job'] ?? 3),
            'jobs_per_day' => (int) ($config['jobs_per_day'] ?? 5),
            'concurrent_jobs' => (int) ($config['concurrent_jobs'] ?? 1),
            'file_ttl_minutes' => (int) ($config['file_ttl_minutes'] ?? 60),
            'queue' => (string) ($config['queue'] ?? 'pdf'),
        ];
    }
}
