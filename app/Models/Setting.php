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

    /**
     * @return array<int, array{name: string, phone: string, note: string}>
     */
    public static function parseWhatsappAdmins(?string $rawJson, ?string $fallbackPhone = null): array
    {
        $decoded = $rawJson ? json_decode($rawJson, true) : null;
        $admins = [];

        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $phone = trim((string) ($item['phone'] ?? ''), " \t\n\r\0\x0B[]");
                if ($phone === '') {
                    continue;
                }
                $name = trim((string) ($item['name'] ?? '')) ?: 'Admin '.(count($admins) + 1);
                $note = trim((string) ($item['note'] ?? ''));

                $admins[] = [
                    'name' => $name,
                    'phone' => $phone,
                    'note' => $note,
                ];
            }
        }

        if ($admins === [] && $fallbackPhone !== null) {
            $cleanFallback = trim($fallbackPhone, " \t\n\r\0\x0B[]");
            if ($cleanFallback !== '' && preg_match('/\d/', $cleanFallback)) {
                $admins[] = [
                    'name' => 'Admin Resmi',
                    'phone' => $cleanFallback,
                    'note' => '',
                ];
            }
        }

        return $admins;
    }
}
