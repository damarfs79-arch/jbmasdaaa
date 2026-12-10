<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\Game;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class StorefrontCache
{
    public const GAMES_KEY = 'storefront.games.active';

    public const BANNERS_KEY = 'storefront.banners.active';

    public const SETTINGS_KEY = 'storefront.settings.public';

    public const SITEMAP_KEY = 'storefront.sitemap.xml';

    private const TTL_SECONDS = 3600;

    public static function activeGames(): Collection
    {
        $items = Cache::remember(self::GAMES_KEY, self::TTL_SECONDS, fn () => Game::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'logo_path', 'accent_color'])
            ->map(fn (Game $game) => [
                'id' => $game->id,
                'name' => $game->name,
                'slug' => $game->slug,
                'logo_path' => $game->logo_path,
                'logo_url' => $game->logo_url,
                'accent_color' => $game->accent_color,
            ])
            ->all());

        return collect(is_array($items) ? $items : []);
    }

    public static function activeBanners(): Collection
    {
        $items = Cache::remember(self::BANNERS_KEY, self::TTL_SECONDS, fn () => Banner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'subtitle', 'cta_label', 'target_game', 'image_path'])
            ->map(fn (Banner $banner) => [
                'id' => $banner->id,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'cta_label' => $banner->cta_label,
                'target_game' => $banner->target_game,
                'image_path' => $banner->image_path,
                'image_url' => $banner->image_url,
            ])
            ->all());

        return collect(is_array($items) ? $items : []);
    }

    public static function publicSettings(): Collection
    {
        $items = Cache::remember(self::SETTINGS_KEY, self::TTL_SECONDS, function () {
            $raw = Setting::query()
                ->whereIn('key', ['admin_whatsapp', 'whatsapp_admins', 'payment_methods', 'warranty_terms'])
                ->pluck('value', 'key')
                ->all();

            $admins = Setting::parseWhatsappAdmins(
                $raw['whatsapp_admins'] ?? null,
                $raw['admin_whatsapp'] ?? null,
            );

            $raw['whatsapp_admins'] = $admins;
            if ($admins !== [] && empty($raw['admin_whatsapp'])) {
                $raw['admin_whatsapp'] = $admins[0]['phone'];
            }

            return $raw;
        });

        return collect(is_array($items) ? $items : []);
    }

    public static function forgetGames(): void
    {
        Cache::forget(self::GAMES_KEY);
        Cache::forget(self::SITEMAP_KEY);
    }

    public static function forgetBanners(): void
    {
        Cache::forget(self::BANNERS_KEY);
    }

    public static function forgetSettings(): void
    {
        Cache::forget(self::SETTINGS_KEY);
    }

    public static function forgetSitemap(): void
    {
        Cache::forget(self::SITEMAP_KEY);
    }
}
