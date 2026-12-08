<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'account_id',
        'buyer_name',
        'buyer_contact',
        'sold_price',
        'buy_price_snapshot',
        'profit',
        'sold_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sold_price' => 'integer',
            'buy_price_snapshot' => 'integer',
            'profit' => 'integer',
            'sold_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
