<?php

namespace App\Models;

use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => StorefrontCache::forgetSettings());
        static::deleted(fn () => StorefrontCache::forgetSettings());
    }
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }
}
