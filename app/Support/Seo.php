<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Game;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Seo
{
    public const SITE_URL = 'https://masdaaamarket.com';

    public const SITE_NAME = 'MAS DAAA JEMBER';

    public const DEFAULT_IMAGE = 'https://masdaaamarket.com/images/banners/banner-welcome.jpg';

    public const LOGO_URL = 'https://masdaaamarket.com/images/logo.png';

    public static function url(string $path = '/'): string
    {
        $normalized = '/'.ltrim($path, '/');

        return $normalized === '/' ? self::SITE_URL.'/' : self::SITE_URL.$normalized;
    }

    public static function absoluteAsset(?string $path): string
    {
        if (! $path) {
            return self::DEFAULT_IMAGE;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            $parsedPath = parse_url($path, PHP_URL_PATH);
            $host = parse_url($path, PHP_URL_HOST);
            if ($parsedPath && in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true)) {
                return self::url($parsedPath);
            }

            return $path;
        }

        if (Str::startsWith($path, '/')) {
            return self::url($path);
        }

        return self::url('/storage/'.ltrim($path, '/'));
    }

    public static function home(Collection $settings, Collection $games): array
    {
        $gameNames = $games->pluck('name')->implode(', ');
        $title = 'MAS DAAA JEMBER — Jual Beli Akun Game Aman & Terpercaya';
        $description = sprintf(
            'MAS DAAA (MAS DAAA JEMBER) toko jual beli akun game %s terpercaya. Stok akun ready, promo flash sale, garansi toko, dan order aman via WhatsApp Admin.',
            $gameNames ?: 'Free Fire & Mobile Legends',
        );

        $paymentMethods = (string) ($settings['payment_methods'] ?? 'Transfer bank dan e-wallet sesuai arahan admin resmi.');
        $warrantyTerms = (string) ($settings['warranty_terms'] ?? 'Garansi keamanan akun sesuai ketentuan toko.');

        $faqs = [
            [
                'question' => 'Bagaimana cara membeli akun game di MAS DAAA JEMBER?',
                'answer' => 'Pilih akun berstatus Ready di katalog MAS DAAA JEMBER lalu klik tombol Pesan. Format pesan WhatsApp berisi kode, nama akun, game, dan harga otomatis terisi untuk dikirim ke Admin resmi.',
            ],
            [
                'question' => 'Metode pembayaran apa saja yang diterima di MAS DAAA?',
                'answer' => $paymentMethods,
            ],
            [
                'question' => 'Apakah tersedia garansi akun setelah transaksi?',
                'answer' => $warrantyTerms,
            ],
            [
                'question' => 'Apa arti status Ready, Proses, dan Sold Out pada stok akun?',
                'answer' => 'Ready berarti stok akun masih tersedia dan siap dibeli. Proses berarti akun sedang dalam tahap transaksi dengan pembeli lain. Sold Out berarti akun sudah terjual.',
            ],
        ];

        $schemas = [
            self::storeSchema(),
            [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $faq) => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq['answer'],
                    ],
                ], $faqs),
            ],
        ];

        return self::buildPayload(
            title: $title,
            description: $description,
            canonical: self::url('/'),
            image: self::DEFAULT_IMAGE,
            type: 'website',
            schemas: $schemas,
        );
    }

    public static function catalog(Collection $games): array
    {
        $gameNames = $games->pluck('name')->implode(', ');
        $title = 'Katalog Stok Akun Game Ready & Flash Sale — MAS DAAA JEMBER';
        $description = sprintf(
            'Daftar lengkap stok akun %s di MAS DAAA JEMBER. Filter berdasarkan game, status ready, dan harga promo flash sale dengan transaksi aman via WhatsApp Admin.',
            $gameNames ?: 'Free Fire & Mobile Legends',
        );

        return self::buildPayload(
            title: $title,
            description: $description,
            canonical: self::url('/stok'),
            image: self::DEFAULT_IMAGE,
            type: 'website',
            schemas: [self::storeSchema()],
        );
    }

    public static function game(Game $game): array
    {
        $title = "Jual Beli Akun {$game->name} Murah & Aman — MAS DAAA JEMBER";
        $description = "Cek stok akun {$game->name} ready di MAS DAAA (MAS DAAA JEMBER). Pilihan akun terkurasi dari harga terjangkau hingga akun sultan, lengkap dengan screenshot dan garansi.";

        return self::buildPayload(
            title: $title,
            description: $description,
            canonical: self::url("/game/{$game->slug}"),
            image: self::absoluteAsset($game->logo_path),
            type: 'website',
            schemas: [self::storeSchema()],
        );
    }

    public static function account(Account $account): array
    {
        $gameName = $account->game?->name ?? 'Game';
        $hasActiveFlash = $account->is_flash_sale
            && $account->sale_price
            && ($account->flash_sale_ends_at === null || $account->flash_sale_ends_at->isFuture());

        $activePrice = $hasActiveFlash ? $account->sale_price : $account->sell_price;
        $formattedPrice = 'Rp '.number_format((int) $activePrice, 0, ',', '.');
        $statusText = match ($account->status) {
            'ready' => 'Ready Stok',
            'booked' => 'Dalam Proses',
            default => 'Sold Out',
        };

        $title = "{$account->code} - {$account->title} ({$gameName}) | MAS DAAA JEMBER";
        $loginText = $account->login_via ? " Login via {$account->login_via}." : '';
        $description = "Beli akun {$gameName} {$account->title} ({$account->code}) harga {$formattedPrice} ({$statusText}) di MAS DAAA JEMBER.{$loginText} Order aman dan cepat lewat WhatsApp Admin resmi.";

        $canonical = self::url("/akun/{$account->slug}");

        $images = $account->images
            ->map(fn ($img) => self::absoluteAsset($img->image_path))
            ->values()
            ->all();

        $primaryImage = $account->primaryImage
            ? self::absoluteAsset($account->primaryImage->image_path)
            : ($images[0] ?? self::DEFAULT_IMAGE);

        if ($images === []) {
            $images = [$primaryImage];
        }

        $offer = [
            '@type' => 'Offer',
            'url' => $canonical,
            'priceCurrency' => 'IDR',
            'price' => (string) $activePrice,
            'availability' => $account->status === 'ready'
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/UsedCondition',
            'seller' => [
                '@type' => 'Organization',
                'name' => self::SITE_NAME,
                'url' => self::SITE_URL,
            ],
        ];

        if ($hasActiveFlash && $account->flash_sale_ends_at) {
            $offer['priceValidUntil'] = $account->flash_sale_ends_at->toDateString();
        }

        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => "{$account->title} ({$account->code})",
            'sku' => $account->code,
            'category' => $gameName,
            'description' => $description,
            'image' => $images,
            'brand' => [
                '@type' => 'Brand',
                'name' => self::SITE_NAME,
            ],
            'offers' => $offer,
        ];

        return self::buildPayload(
            title: $title,
            description: $description,
            canonical: $canonical,
            image: $primaryImage,
            type: 'product',
            schemas: [self::storeSchema(), $productSchema],
        );
    }

    private static function storeSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Store',
            'name' => self::SITE_NAME,
            'alternateName' => 'MAS DAAA',
            'url' => self::SITE_URL,
            'logo' => self::LOGO_URL,
            'image' => self::DEFAULT_IMAGE,
            'description' => 'Toko jual beli akun game Free Fire, Mobile Legends, dan game populer lainnya di Indonesia dengan transaksi aman via WhatsApp Admin resmi.',
            'sameAs' => [
                'https://www.instagram.com/masdaaa_jember/',
                'https://www.tiktok.com/@jbmasdaaa_jember',
            ],
        ];
    }

    private static function buildPayload(
        string $title,
        string $description,
        string $canonical,
        string $image,
        string $type,
        array $schemas,
    ): array {
        return [
            'title' => $title,
            'description' => Str::limit(trim(preg_replace('/\s+/', ' ', $description)), 160, ''),
            'canonical' => $canonical,
            'image' => $image,
            'type' => $type,
            'siteName' => self::SITE_NAME,
            'robots' => 'index, follow',
            'schemas' => $schemas,
        ];
    }
}
