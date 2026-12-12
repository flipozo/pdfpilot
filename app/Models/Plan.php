<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly_cents',
        'price_yearly_cents',
        'currency',
        'stripe_price_monthly',
        'stripe_price_yearly',
        'jobs_per_day',
        'max_file_size_mb',
        'max_files_per_job',
        'is_active',
        'is_featured',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_monthly_cents' => 'integer',
            'price_yearly_cents' => 'integer',
            'jobs_per_day' => 'integer',
            'max_file_size_mb' => 'integer',
            'max_files_per_job' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * @return HasMany<RegionalPrice, $this>
     */
    public function regionalPrices(): HasMany
    {
        return $this->hasMany(RegionalPrice::class);
    }
}
