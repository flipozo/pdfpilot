<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'country_code',
        'rate_percent',
        'is_inclusive',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_percent' => 'float',
            'is_inclusive' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
