<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repository extends Model
{
    protected $fillable = [
        'host',
        'owner',
        'name',
        'full_name',
        'metadata',
        'primary_language',
        'stars',
        'forks',
        'contributors_count',
        'license',
        'last_fetched_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_fetched_at' => 'datetime',
    ];

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }

    public function needsRefresh(): bool
    {
        return $this->last_fetched_at === null
            || $this->last_fetched_at->lt(now()->subHour());
    }

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->metadata, $key, $default);
    }
}
