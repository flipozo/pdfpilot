<?php

namespace Database\Factories;

use App\Models\ToolJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ToolJob>
 */
class ToolJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tool' => 'merge-pdf',
            'status' => ToolJob::STATUS_QUEUED,
            'options' => [],
            'input_paths' => ['input_1.pdf', 'input_2.pdf'],
            'input_names' => ['first.pdf', 'second.pdf'],
            'output_path' => null,
            'output_name' => null,
            'error_message' => null,
            'finished_at' => null,
            'expires_at' => null,
            'user_id' => null,
            'guest_hash' => hash('sha256', fake()->uuid()),
            'plan' => 'guest',
            'tier' => 'free',
        ];
    }

    public function processing(): static
    {
        return $this->state(fn (): array => [
            'status' => ToolJob::STATUS_PROCESSING,
        ]);
    }

    public function done(): static
    {
        return $this->state(fn (): array => [
            'status' => ToolJob::STATUS_DONE,
            'output_path' => 'output.pdf',
            'output_name' => 'merged.pdf',
            'finished_at' => now(),
            'expires_at' => now()->addHour(),
        ]);
    }

    public function failed(string $message = 'Processing failed.'): static
    {
        return $this->state(fn (): array => [
            'status' => ToolJob::STATUS_FAILED,
            'error_message' => $message,
            'finished_at' => now(),
            'expires_at' => now()->addHour(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => ToolJob::STATUS_DONE,
            'output_path' => 'output.pdf',
            'output_name' => 'merged.pdf',
            'finished_at' => now()->subHours(2),
            'expires_at' => now()->subHour(),
        ]);
    }

    public function forUser(User $user, string $plan = 'free'): static
    {
        return $this->state(fn (): array => [
            'user_id' => $user->id,
            'guest_hash' => null,
            'plan' => $plan,
        ]);
    }

    public function forGuest(string $guestHash): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'guest_hash' => $guestHash,
            'plan' => 'guest',
        ]);
    }
}
