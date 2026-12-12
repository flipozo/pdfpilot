<?php

namespace App\Models;

use Database\Factories\ToolJobFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolJob extends Model
{
    /** @use HasFactory<ToolJobFactory> */
    use HasFactory;

    use HasUuids;

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tool',
        'status',
        'options',
        'input_paths',
        'input_names',
        'output_path',
        'output_name',
        'error_message',
        'finished_at',
        'expires_at',
        'user_id',
        'guest_hash',
        'plan',
        'tier',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'input_paths' => 'array',
            'input_names' => 'array',
            'finished_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_DONE, self::STATUS_FAILED], true);
    }

    public function isOwnedBy(?User $user, ?string $guestHash): bool
    {
        if ($this->user_id !== null) {
            return $user !== null && $this->user_id === $user->id;
        }

        return $this->guest_hash !== null && $guestHash !== null && hash_equals($this->guest_hash, $guestHash);
    }
}
