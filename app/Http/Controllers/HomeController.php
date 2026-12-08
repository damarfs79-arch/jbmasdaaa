<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Game;
use App\Support\Seo;
use App\Support\StorefrontCache;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const PUBLIC_LIST_COLUMNS = [
        'id',
        'game_id',
        'code',
        'title',
        'slug',
        'sell_price',
        'sale_price',
        'is_flash_sale',
        'flash_sale_ends_at',
        'status',
        'login_via',
        'summary',
    ];

    private const PUBLIC_DETAIL_COLUMNS = [
        ...self::PUBLIC_LIST_COLUMNS,
        'specifications',
        'views_count',
    ];

    public function index(): Response
    {
        $games = StorefrontCache::activeGames();
        $banners = StorefrontCache::activeBanners();
        $accounts = $this->publicCatalogAccounts(limit: 48);

        $flashAccounts = Account::query()
            ->select(self::PUBLIC_LIST_COLUMNS)
            ->where('is_flash_sale', true)
            ->where('status', 'ready')
            ->where(function ($query) {
                $query->whereNull('flash_sale_ends_at')
                    ->orWhere('flash_sale_ends_at', '>', now());
            })
            ->with([
                'game:id,name,slug,accent_color',
                'primaryImage:id,account_id,image_path',
            ])
            ->latest('id')
            ->limit(12)
            ->get()
            ->map(fn (Account $account) => $this->formatPublicAccount($account));

        $settings = StorefrontCache::publicSettings();
        $seo = Seo::home($settings, $games);

        return Inertia::render('Public/Home', [
            'games' => $games,
            'banners' => $banners,
            'flashAccounts' => $flashAccounts,
            'accounts' => $accounts,
            'settings' => $settings,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function catalog(): Response
    {
        $games = StorefrontCache::activeGames();
        $accounts = $this->publicCatalogAccounts(limit: 120);
        $settings = StorefrontCache::publicSettings();
        $seo = Seo::catalog($games);

        return Inertia::render('Public/StockIndex', [
            'games' => $games,
            'accounts' => $accounts,
            'settings' => $settings,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function game(Game $game): Response
    {
        abort_unless($game->is_active, 404);

        $games = StorefrontCache::activeGames();
        $accounts = $this->publicCatalogAccounts(gameId: $game->id, limit: 120);
        $settings = StorefrontCache::publicSettings();
        $seo = Seo::game($game);

        return Inertia::render('Public/GameShow', [
            'game' => [
                ...$game->only(['id', 'name', 'slug', 'accent_color']),
                'logo_url' => $game->logo_url,
            ],
            'games' => $games,
            'accounts' => $accounts,
            'settings' => $settings,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    private function publicCatalogAccounts(?int $gameId = null, int $limit = 120)
    {
        $soldCutoff = now()->subDays(14);

        return Account::query()
            ->select(self::PUBLIC_LIST_COLUMNS)
            ->when($gameId !== null, fn ($q) => $q->where('game_id', $gameId))
            ->where(function ($query) use ($soldCutoff) {
                $query->where('status', '!=', 'sold')
                    ->orWhere('sold_at', '>', $soldCutoff)
                    ->orWhere(function ($fallback) use ($soldCutoff) {
                        $fallback->whereNull('sold_at')
                            ->where('updated_at', '>', $soldCutoff);
                    });
            })
            ->with([
                'game:id,name,slug,accent_color',
                'primaryImage:id,account_id,image_path',
            ])
            ->orderByRaw("CASE status WHEN 'ready' THEN 0 WHEN 'booked' THEN 1 ELSE 2 END")
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Account $account) => $this->formatPublicAccount($account));
    }

    public function show(string $slug): Response
    {
        $account = Account::query()
            ->select(self::PUBLIC_DETAIL_COLUMNS)
            ->where('slug', $slug)
            ->with([
                'game:id,name,slug,accent_color',
                'images:id,account_id,image_path,is_primary,sort_order',
                'primaryImage:id,account_id,image_path',
            ])
            ->firstOrFail();

        $account->increment('views_count');
        $account->refresh();

        $settings = StorefrontCache::publicSettings();
        $seo = Seo::account($account);

        return Inertia::render('Public/AccountShow', [
            'account' => [
                ...$this->formatPublicAccount($account),
                'images' => $account->images->map(fn ($img) => [
                    'id' => $img->id,
                    'url' => '/storage/'.ltrim($img->image_path, '/'),
                    'is_primary' => $img->is_primary,
                ])->values(),
            ],
            'settings' => $settings,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function sitemap(): HttpResponse
    {
        $xml = Cache::remember(StorefrontCache::SITEMAP_KEY, 1800, function () {
            $soldCutoff = now()->subDays(14);
            $games = Game::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['slug', 'updated_at']);

            $accounts = Account::query()
                ->whereHas('game', fn ($q) => $q->where('is_active', true))
                ->where(function ($query) use ($soldCutoff) {
                    $query->where('status', '!=', 'sold')
                        ->orWhere('sold_at', '>', $soldCutoff)
                        ->orWhere(function ($fallback) use ($soldCutoff) {
                            $fallback->whereNull('sold_at')
                                ->where('updated_at', '>', $soldCutoff);
                        });
                })
                ->latest('updated_at')
                ->get(['slug', 'updated_at']);

            $urls = [
                [
                    'loc' => Seo::url('/'),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                ],
                [
                    'loc' => Seo::url('/stok'),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.9',
                ],
            ];

            foreach ($games as $game) {
                $urls[] = [
                    'loc' => Seo::url("/game/{$game->slug}"),
                    'lastmod' => ($game->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.8',
                ];
            }

            foreach ($accounts as $account) {
                $urls[] = [
                    'loc' => Seo::url("/akun/{$account->slug}"),
                    'lastmod' => ($account->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.7',
                ];
            }

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $item) {
                $loc = htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8');
                $lastmod = htmlspecialchars($item['lastmod'], ENT_XML1, 'UTF-8');
                $lines[] = "  <url><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod><changefreq>{$item['changefreq']}</changefreq><priority>{$item['priority']}</priority></url>";
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function formatPublicAccount(Account $account): array
    {
        return [
            'id' => $account->id,
            'game_id' => $account->game_id,
            'code' => $account->code,
            'title' => $account->title,
            'slug' => $account->slug,
            'sell_price' => $account->sell_price,
            'sale_price' => $account->sale_price,
            'is_flash_sale' => $account->is_flash_sale,
            'flash_sale_ends_at' => $account->flash_sale_ends_at?->toIso8601String(),
            'status' => $account->status,
            'login_via' => $account->login_via,
            'summary' => $account->summary,
            'specifications' => $account->specifications,
            'views_count' => $account->views_count,
            'game' => $account->game,
            'primary_image' => $account->primaryImage
                ? '/storage/'.ltrim($account->primaryImage->image_path, '/')
                : null,
        ];
    }
}
