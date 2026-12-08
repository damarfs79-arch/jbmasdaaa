<?php

namespace App\Models;

use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => StorefrontCache::forgetSitemap());
        static::deleted(fn () => StorefrontCache::forgetSitemap());
    }
    protected $fillable = [
        'game_id',
        'code',
        'title',
        'slug',
        'buy_price',
        'sell_price',
        'sale_price',
        'is_flash_sale',
        'flash_sale_ends_at',
        'status',
        'sold_at',
        'login_via',
        'summary',
        'specifications',
        'private_notes',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'buy_price' => 'integer',
            'sell_price' => 'integer',
            'sale_price' => 'integer',
            'is_flash_sale' => 'boolean',
            'flash_sale_ends_at' => 'datetime',
            'sold_at' => 'datetime',
            'specifications' => 'array',
            'views_count' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(AccountImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(AccountImage::class)->where('is_primary', true);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
