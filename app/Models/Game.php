<?php

namespace App\Models;

use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Game extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => StorefrontCache::forgetGames());
        static::deleted(fn () => StorefrontCache::forgetGames());
    }
    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'banner_path',
        'accent_color',
        'sort_order',
        'is_active',
    ];

    protected $appends = [
        'logo_url',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        if (Str::startsWith($this->logo_path, ['http://', 'https://', '/'])) {
            return $this->logo_path;
        }

        return '/storage/'.ltrim($this->logo_path, '/');
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }
}
