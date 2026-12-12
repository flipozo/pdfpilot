<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class AuditLog extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'action',
        'target',
        'details',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function record(
        ?Request $request,
        string $action,
        ?string $target = null,
        array $details = [],
    ): self {
        return self::query()->create([
            'user_id' => $request?->user()?->id,
            'action' => $action,
            'target' => $target,
            'details' => $details !== [] ? $details : null,
            'ip_address' => $request?->ip(),
        ]);
    }
}
