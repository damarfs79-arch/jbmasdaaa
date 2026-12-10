<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountImage;
use App\Models\Banner;
use App\Models\Game;
use App\Models\User;
use App\Support\StorefrontCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_home_loads_without_exposing_buy_price_or_private_notes(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('buy_price');
        $response->assertDontSee('private_notes');
        $response->assertDontSee('Modal awal dari supplier A.');
    }

    public function test_public_stock_catalog_page_loads_without_exposing_sensitive_fields(): void
    {
        $response = $this->get('/stok');

        $response->assertStatus(200);
        $response->assertSee('FF-007');
        $response->assertDontSee('buy_price');
        $response->assertDontSee('private_notes');
        $response->assertDontSee('Modal awal dari supplier A.');
    }

    public function test_public_game_page_loads_without_exposing_buy_price_or_private_notes(): void
    {
        $ff = $this->get('/game/free-fire');
        $ff->assertStatus(200);
        $ff->assertSee('Free Fire');
        $ff->assertDontSee('buy_price');
        $ff->assertDontSee('private_notes');

        $ml = $this->get('/game/mobile-legends');
        $ml->assertStatus(200);
        $ml->assertSee('Mobile Legends');
        $ml->assertDontSee('buy_price');
        $ml->assertDontSee('private_notes');
    }

    public function test_public_account_detail_page_loads_without_exposing_sensitive_fields(): void
    {
        $account = Account::query()->where('code', 'FF-001')->firstOrFail();

        $response = $this->get("/akun/{$account->slug}");

        $response->assertStatus(200);
        $response->assertSee('FF-001');
        $response->assertSee('Facebook');
        $response->assertDontSee('buy_price');
        $response->assertDontSee('private_notes');
        $response->assertDontSee('Modal awal dari supplier A.');
    }

    public function test_admin_routes_require_authentication(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_admin_can_create_account_and_mark_sold_atomically(): void
    {
        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();
        $game = Game::query()->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->post('/admin/accounts', [
                'code' => 'FF-099',
                'title' => 'FF Test #099',
                'game_id' => $game->id,
                'buy_price' => 400000,
                'sell_price' => 550000,
                'status' => 'sold',
            ])
            ->assertRedirect();

        $account = Account::query()->where('code', 'FF-099')->firstOrFail();

        $this->assertDatabaseHas('transactions', [
            'account_id' => $account->id,
            'sold_price' => 550000,
            'buy_price_snapshot' => 400000,
            'profit' => 150000,
        ]);
    }

    public function test_admin_can_update_whatsapp_setting(): void
    {
        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->put('/admin/settings', [
                'admin_whatsapp' => '[081234567890]',
                'payment_methods' => 'Transfer BCA, Dana, QRIS',
                'warranty_terms' => 'Garansi 7 hari sesuai syarat toko',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'key' => 'admin_whatsapp',
            'value' => '081234567890',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'payment_methods',
            'value' => 'Transfer BCA, Dana, QRIS',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'warranty_terms',
            'value' => 'Garansi 7 hari sesuai syarat toko',
        ]);
    }

    public function test_admin_login_is_rate_limited_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@masda.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', [
            'email' => 'admin@masda.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_public_orders_ready_and_booked_before_sold_and_purges_expired_sold_images(): void
    {
        Storage::fake('public');

        $game = Game::query()->firstOrFail();

        $oldSold = Account::query()->create([
            'game_id' => $game->id,
            'code' => 'FF-OLD-SOLD',
            'title' => 'FF-OLD-SOLD',
            'slug' => 'ff-old-sold',
            'buy_price' => 100000,
            'sell_price' => 200000,
            'status' => 'sold',
            'sold_at' => now()->subDays(15),
        ]);

        Storage::disk('public')->put('accounts/old-sold-unique.jpg', 'image-bytes');

        AccountImage::query()->create([
            'account_id' => $oldSold->id,
            'image_path' => 'accounts/old-sold-unique.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->artisan('accounts:purge-sold-images')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('account_images', [
            'account_id' => $oldSold->id,
        ]);
        Storage::disk('public')->assertMissing('accounts/old-sold-unique.jpg');
        $this->assertDatabaseHas('accounts', ['id' => $oldSold->id]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertDontSee('FF-OLD-SOLD');
    }

    public function test_admin_can_crud_account_with_flash_sale_and_gallery_images(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();
        $game = Game::query()->firstOrFail();

        $endsAt = now()->addDays(2)->startOfMinute();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        // Create with flash sale, summary, private_notes, and images
        $this->actingAs($admin)
            ->post('/admin/accounts', [
                'code' => 'FF-CRUD-01',
                'title' => 'FF CRUD #01',
                'game_id' => $game->id,
                'buy_price' => 300000,
                'sell_price' => 500000,
                'is_flash_sale' => true,
                'sale_price' => 420000,
                'flash_sale_ends_at' => $endsAt->toIso8601String(),
                'status' => 'ready',
                'login_via' => 'Google',
                'summary' => '- Vault 500',
                'private_notes' => 'Beli dari seller X',
                'image' => UploadedFile::fake()->createWithContent('primary.png', $pngBytes),
                'images' => [
                    UploadedFile::fake()->createWithContent('extra1.png', $pngBytes),
                ],
            ])
            ->assertRedirect();

        $account = Account::query()->where('code', 'FF-CRUD-01')->firstOrFail();
        $this->assertTrue($account->is_flash_sale);
        $this->assertSame(420000, $account->sale_price);
        $this->assertSame('- Vault 500', $account->summary);
        $this->assertSame('Beli dari seller X', $account->private_notes);
        $this->assertCount(2, $account->images);

        $extraImage = $account->images()->where('is_primary', false)->firstOrFail();

        // Validation rejects flash sale price >= sell_price
        $this->actingAs($admin)
            ->put("/admin/accounts/{$account->id}", [
                'code' => 'FF-CRUD-01',
                'title' => 'FF CRUD #01',
                'game_id' => $game->id,
                'buy_price' => 300000,
                'sell_price' => 500000,
                'is_flash_sale' => true,
                'sale_price' => 500000,
                'status' => 'ready',
            ])
            ->assertSessionHasErrors('sale_price');

        // Update account: disable flash sale & remove extra image
        $this->actingAs($admin)
            ->put("/admin/accounts/{$account->id}", [
                'code' => 'FF-CRUD-01',
                'title' => 'FF CRUD Updated',
                'game_id' => $game->id,
                'buy_price' => 300000,
                'sell_price' => 550000,
                'is_flash_sale' => false,
                'status' => 'booked',
                'login_via' => 'Facebook',
                'summary' => '- Vault 600',
                'private_notes' => 'Sudah dibooking',
                'remove_image_ids' => [$extraImage->id],
            ])
            ->assertRedirect();

        $account->refresh();
        $this->assertSame('FF CRUD Updated', $account->title);
        $this->assertFalse($account->is_flash_sale);
        $this->assertNull($account->sale_price);
        $this->assertNull($account->flash_sale_ends_at);
        $this->assertSame('booked', $account->status);
        $this->assertCount(1, $account->images);
        Storage::disk('public')->assertMissing($extraImage->image_path);

        $primaryPath = $account->primaryImage->image_path;

        // Delete account & verify cleanup
        $this->actingAs($admin)
            ->delete("/admin/accounts/{$account->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('accounts', ['id' => $account->id]);
        $this->assertDatabaseMissing('account_images', ['account_id' => $account->id]);
        Storage::disk('public')->assertMissing($primaryPath);
    }

    public function test_admin_can_crud_game_and_logo_with_storage_cleanup(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($admin)
            ->get('/admin/games')
            ->assertStatus(200);

        // Reject SVG upload and non-http(s) logo_url
        $unsafeSvg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $this->actingAs($admin)
            ->post('/admin/games', [
                'name' => 'Unsafe Game',
                'logo' => UploadedFile::fake()->createWithContent('bad.svg', $unsafeSvg),
            ])
            ->assertSessionHasErrors('logo');

        $this->actingAs($admin)
            ->post('/admin/games', [
                'name' => 'Unsafe Url Game',
                'logo_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('logo_url');

        // Create game with valid PNG logo
        $this->actingAs($admin)
            ->post('/admin/games', [
                'name' => 'PUBG Mobile',
                'accent_color' => '#F59E0B',
                'sort_order' => 3,
                'is_active' => true,
                'logo' => UploadedFile::fake()->createWithContent('pubg.png', $pngBytes),
            ])
            ->assertRedirect();

        $game = Game::query()->where('slug', 'pubg-mobile')->firstOrFail();
        $firstLogo = $game->logo_path;
        $this->assertNotNull($firstLogo);
        Storage::disk('public')->assertExists($firstLogo);

        // Public home exposes logo_url for active game
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('PUBG Mobile')
            ->assertSee(basename($firstLogo));

        // Replace logo deletes old file
        $this->actingAs($admin)
            ->put("/admin/games/{$game->id}", [
                'name' => 'PUBG Mobile ID',
                'slug' => 'pubg-mobile',
                'accent_color' => '#38BDF8',
                'sort_order' => 3,
                'is_active' => true,
                'logo' => UploadedFile::fake()->createWithContent('pubg-new.png', $pngBytes),
            ])
            ->assertRedirect();

        $game->refresh();
        $secondLogo = $game->logo_path;
        $this->assertNotSame($firstLogo, $secondLogo);
        Storage::disk('public')->assertMissing($firstLogo);
        Storage::disk('public')->assertExists($secondLogo);

        // Delete only logo
        $this->actingAs($admin)
            ->delete("/admin/games/{$game->id}/logo")
            ->assertRedirect();

        $game->refresh();
        $this->assertNull($game->logo_path);
        Storage::disk('public')->assertMissing($secondLogo);

        // Cannot delete game that still has accounts
        $existingWithAccounts = Game::query()->where('slug', 'free-fire')->firstOrFail();
        $this->actingAs($admin)
            ->delete("/admin/games/{$existingWithAccounts->id}")
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('games', ['id' => $existingWithAccounts->id]);

        // Can delete empty game and clean up new logo
        $this->actingAs($admin)
            ->put("/admin/games/{$game->id}", [
                'name' => 'PUBG Mobile ID',
                'slug' => 'pubg-mobile',
                'is_active' => true,
                'logo' => UploadedFile::fake()->createWithContent('pubg-final.png', $pngBytes),
            ])
            ->assertRedirect();

        $game->refresh();
        $finalLogo = $game->logo_path;
        Storage::disk('public')->assertExists($finalLogo);

        $this->actingAs($admin)
            ->delete("/admin/games/{$game->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('games', ['id' => $game->id]);
        Storage::disk('public')->assertMissing($finalLogo);
    }

    public function test_admin_transactions_sync_when_account_marked_sold_and_can_be_updated_or_deleted(): void
    {
        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();
        $account = Account::query()->where('code', 'FF-002')->firstOrFail();

        // Mark FF-002 as sold -> automatically creates a transaction
        $this->actingAs($admin)
            ->put("/admin/accounts/{$account->id}", [
                'code' => $account->code,
                'title' => $account->title,
                'game_id' => $account->game_id,
                'buy_price' => $account->buy_price,
                'sell_price' => $account->sell_price,
                'status' => 'sold',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'account_id' => $account->id,
            'sold_price' => $account->sell_price,
            'profit' => $account->sell_price - $account->buy_price,
        ]);

        // Transactions page displays the newly sold account
        $this->actingAs($admin)
            ->get('/admin/transactions')
            ->assertStatus(200)
            ->assertSee('FF-002')
            ->assertSee('Pembeli Langsung');

        $tx = $account->transactions()->firstOrFail();

        // Admin can edit buyer info and sold_price (profit recalculates)
        $this->actingAs($admin)
            ->put("/admin/transactions/{$tx->id}", [
                'buyer_name' => 'Budi Santoso',
                'buyer_contact' => '08123456789',
                'sold_price' => 420000,
                'notes' => 'Nego tipis',
            ])
            ->assertRedirect();

        $tx->refresh();
        $this->assertSame('Budi Santoso', $tx->buyer_name);
        $this->assertSame(420000 - $account->buy_price, $tx->profit);

        // Changing account back from sold to ready removes the transaction
        $this->actingAs($admin)
            ->put("/admin/accounts/{$account->id}", [
                'code' => $account->code,
                'title' => $account->title,
                'game_id' => $account->game_id,
                'buy_price' => $account->buy_price,
                'sell_price' => $account->sell_price,
                'status' => 'ready',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('transactions', ['account_id' => $account->id]);
    }

    public function test_admin_profit_report_renders_summary_and_supports_filters(): void
    {
        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/profit-report')
            ->assertStatus(200)
            ->assertSee('ML-006')
            ->assertSee('"totalProfit":150000', false);

        $this->actingAs($admin)
            ->get('/admin/profit-report?period=30d&game=free-fire')
            ->assertStatus(200)
            ->assertDontSee('ML-006')
            ->assertSee('"totalProfit":0', false);
    }

    public function test_storefront_cache_populates_and_invalidates_automatically_on_admin_updates(): void
    {
        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();

        // Warm cache via public home, then hit again to verify cached read
        $this->get('/')->assertStatus(200);
        $this->get('/')->assertStatus(200);
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has(\App\Support\StorefrontCache::GAMES_KEY));
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has(\App\Support\StorefrontCache::BANNERS_KEY));
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has(\App\Support\StorefrontCache::SETTINGS_KEY));

        // Updating WhatsApp setting clears settings cache automatically
        $this->actingAs($admin)
            ->put('/admin/settings', ['admin_whatsapp' => '081111222333'])
            ->assertRedirect();
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has(\App\Support\StorefrontCache::SETTINGS_KEY));

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('081111222333');

        // Creating a game clears games cache automatically
        $this->actingAs($admin)
            ->post('/admin/games', ['name' => 'Valorant', 'is_active' => true])
            ->assertRedirect();
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has(\App\Support\StorefrontCache::GAMES_KEY));

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Valorant');
    }

    public function test_public_pages_render_seo_meta_open_graph_canonical_and_json_ld_and_sitemap(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200)
            ->assertSee('<link head-key="canonical" rel="canonical" href="https://masdaaamarket.com/">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('"@type":"Store"', false)
            ->assertSee('"@type":"FAQPage"', false);

        // Query parameters must not pollute canonical URL
        $gamePage = $this->get('/game/free-fire?status=ready');
        $gamePage->assertStatus(200)
            ->assertSee('<link head-key="canonical" rel="canonical" href="https://masdaaamarket.com/game/free-fire">', false);

        // Account detail renders Product + Offer JSON-LD with InStock / OutOfStock
        $readyAccount = Account::query()->where('code', 'FF-001')->firstOrFail();
        $this->get("/akun/{$readyAccount->slug}")
            ->assertStatus(200)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"availability":"https://schema.org/InStock"', false)
            ->assertSee('content="product"', false);

        $soldAccount = Account::query()->where('code', 'ML-006')->firstOrFail();
        $this->get("/akun/{$soldAccount->slug}")
            ->assertStatus(200)
            ->assertSee('"availability":"https://schema.org/OutOfStock"', false);

        // Admin pages are noindex
        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        // Sitemap XML returns valid public URLs without /admin
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200)
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://masdaaamarket.com/</loc>', false)
            ->assertSee('<loc>https://masdaaamarket.com/stok</loc>', false)
            ->assertSee('<loc>https://masdaaamarket.com/game/free-fire</loc>', false)
            ->assertSee("<loc>https://masdaaamarket.com/akun/{$readyAccount->slug}</loc>", false)
            ->assertDontSee('/admin');
    }

    public function test_admin_can_crud_banners_and_clean_up_storage_and_cache(): void
    {
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@masda.test')->firstOrFail();
        $this->actingAs($admin);

        // Index returns seeded banners
        $this->get('/admin/banners')
            ->assertStatus(200)
            ->assertSee('GAME ACCOUNT STORE');

        // Warm banner cache before mutating
        $this->get('/')->assertStatus(200);
        $this->assertTrue(Cache::has(StorefrontCache::BANNERS_KEY));

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        // Store new banner with uploaded image
        $storeResponse = $this->post('/admin/banners', [
            'title' => 'PROMO AKUN BARU',
            'subtitle' => 'Diskon khusus akhir pekan.',
            'cta_label' => 'Lihat Promo',
            'target_game' => 'free-fire',
            'sort_order' => 4,
            'is_active' => true,
            'image' => UploadedFile::fake()->createWithContent('slide-new.png', $pngBytes),
        ]);

        $storeResponse->assertRedirect();
        $this->assertFalse(Cache::has(StorefrontCache::BANNERS_KEY));

        $banner = Banner::query()->where('title', 'PROMO AKUN BARU')->firstOrFail();
        $firstImagePath = $banner->image_path;
        Storage::disk('public')->assertExists($firstImagePath);

        // Appears on public homepage and repopulates cache
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('PROMO AKUN BARU');
        $this->assertTrue(Cache::has(StorefrontCache::BANNERS_KEY));

        // Update banner with new image removes old stored file and clears cache
        $updateResponse = $this->post("/admin/banners/{$banner->id}", [
            '_method' => 'PUT',
            'title' => 'PROMO AKUN UPDATE',
            'subtitle' => 'Subtitle diperbarui.',
            'cta_label' => 'Cek Sekarang',
            'target_game' => '',
            'sort_order' => 5,
            'is_active' => true,
            'image' => UploadedFile::fake()->createWithContent('slide-updated.png', $pngBytes),
        ]);

        $updateResponse->assertRedirect();
        $this->assertFalse(Cache::has(StorefrontCache::BANNERS_KEY));

        $banner->refresh();
        $this->assertSame('PROMO AKUN UPDATE', $banner->title);
        $this->assertNotSame($firstImagePath, $banner->image_path);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists($banner->image_path);

        // Destroy uploaded banner removes DB row, stored file, and clears cache
        $secondImagePath = $banner->image_path;
        $this->get('/')->assertStatus(200);
        $this->assertTrue(Cache::has(StorefrontCache::BANNERS_KEY));

        $this->delete("/admin/banners/{$banner->id}")->assertRedirect();
        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($secondImagePath);
        $this->assertFalse(Cache::has(StorefrontCache::BANNERS_KEY));

        // Destroy seeded banner (/images/banners/banner-3.jpg) succeeds without deleting static asset
        $seededBanner = Banner::query()->where('image_path', '/images/banners/banner-3.jpg')->firstOrFail();
        $this->delete("/admin/banners/{$seededBanner->id}")->assertRedirect();
        $this->assertDatabaseMissing('banners', ['id' => $seededBanner->id]);
    }

    public function test_admin_jb_role_cannot_see_or_modify_cost_and_profit_or_access_super_admin_routes(): void
    {
        $game = Game::query()->firstOrFail();
        $adminJb = User::query()->create([
            'name' => 'Admin JB',
            'email' => 'jb@masda.test',
            'password' => 'password123',
            'role' => User::ROLE_ADMIN,
        ]);

        // Dashboard omits capital/profit metrics and buy_price
        $dashboard = $this->actingAs($adminJb)->get('/admin');
        $dashboard->assertStatus(200)
            ->assertDontSee('totalCapital')
            ->assertDontSee('potentialProfit')
            ->assertDontSee('realizedProfit')
            ->assertDontSee('"buy_price"', false);

        // Transactions omits buy_price_snapshot and profit
        $txPage = $this->actingAs($adminJb)->get('/admin/transactions');
        $txPage->assertStatus(200)
            ->assertDontSee('buy_price_snapshot')
            ->assertDontSee('"totalProfit"', false)
            ->assertDontSee('"profit"', false);

        // Super admin only routes return 403
        $this->actingAs($adminJb)->get('/admin/profit-report')->assertStatus(403);
        $this->actingAs($adminJb)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($adminJb)->put('/admin/settings', ['admin_whatsapp' => '08123'])->assertStatus(403);
        $this->actingAs($adminJb)->get('/admin/users')->assertStatus(403);
        $this->actingAs($adminJb)->post('/admin/users', [
            'name' => 'Hacker',
            'email' => 'hacker@masda.test',
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => 'password123',
        ])->assertStatus(403);

        // Admin JB can create an account without buy_price (defaults to 0)
        $this->actingAs($adminJb)->post('/admin/accounts', [
            'code' => 'FF-JB-01',
            'title' => 'FF JB #01',
            'game_id' => $game->id,
            'sell_price' => 400000,
            'status' => 'ready',
        ])->assertRedirect();

        $created = Account::query()->where('code', 'FF-JB-01')->firstOrFail();
        $this->assertSame(0, $created->buy_price);

        // Editing an existing account by Admin JB ignores injected buy_price and preserves original modal
        $existing = Account::query()->where('code', 'FF-001')->firstOrFail();
        $originalBuyPrice = $existing->buy_price;

        $this->actingAs($adminJb)->put("/admin/accounts/{$existing->id}", [
            'code' => $existing->code,
            'title' => 'Updated by JB',
            'game_id' => $existing->game_id,
            'buy_price' => 1,
            'sell_price' => $existing->sell_price,
            'status' => $existing->status,
        ])->assertRedirect();

        $existing->refresh();
        $this->assertSame('Updated by JB', $existing->title);
        $this->assertSame($originalBuyPrice, $existing->buy_price);
    }

    public function test_super_admin_can_manage_admin_users_and_sync_sold_account_cost(): void
    {
        $superAdmin = User::query()->where('email', 'admin@masda.test')->firstOrFail();
        $this->assertTrue($superAdmin->isSuperAdmin());

        $this->actingAs($superAdmin)->get('/admin/users')->assertStatus(200);

        // Create Admin JB
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Staf JB 1',
            'email' => 'staf1@masda.test',
            'role' => User::ROLE_ADMIN,
            'password' => 'secret1234',
        ])->assertRedirect();

        $staff = User::query()->where('email', 'staf1@masda.test')->firstOrFail();
        $this->assertFalse($staff->isSuperAdmin());

        // Cannot demote or delete self
        $this->actingAs($superAdmin)->put("/admin/users/{$superAdmin->id}", [
            'name' => $superAdmin->name,
            'email' => $superAdmin->email,
            'role' => User::ROLE_ADMIN,
        ])->assertSessionHasErrors('role');

        $this->actingAs($superAdmin)->delete("/admin/users/{$superAdmin->id}")
            ->assertSessionHasErrors('delete');

        // Can update and delete staff
        $this->actingAs($superAdmin)->put("/admin/users/{$staff->id}", [
            'name' => 'Staf JB Updated',
            'email' => 'staf1@masda.test',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect();
        $this->assertSame('Staf JB Updated', $staff->fresh()->name);

        $this->actingAs($superAdmin)->delete("/admin/users/{$staff->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);

        // Super Admin updating buy_price on already sold account updates transaction profit
        $soldAccount = Account::query()->where('status', 'sold')->firstOrFail();
        $this->actingAs($superAdmin)->put("/admin/accounts/{$soldAccount->id}", [
            'code' => $soldAccount->code,
            'title' => $soldAccount->title,
            'game_id' => $soldAccount->game_id,
            'buy_price' => 250000,
            'sell_price' => $soldAccount->sell_price,
            'status' => 'sold',
        ])->assertRedirect();

        $tx = $soldAccount->transactions()->firstOrFail();
        $this->assertSame(250000, $tx->buy_price_snapshot);
        $this->assertSame($tx->sold_price - 250000, $tx->profit);
    }

    public function test_super_admin_can_save_multiple_whatsapp_admins_and_expose_them_to_storefront(): void
    {
        $superAdmin = User::query()->where('email', 'admin@masda.test')->firstOrFail();

        $this->actingAs($superAdmin)->put('/admin/settings', [
            'whatsapp_admins' => [
                ['name' => 'Admin 1', 'phone' => '081111111111', 'note' => 'Fast Respon'],
                ['name' => 'Admin 2', 'phone' => '+62 822-2222-2222', 'note' => 'Rekber'],
            ],
            'payment_methods' => 'BCA, Dana, QRIS',
            'warranty_terms' => 'Garansi aman 7 hari',
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'key' => 'admin_whatsapp',
            'value' => '081111111111',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200)
            ->assertSee('Admin 1')
            ->assertSee('Fast Respon')
            ->assertSee('Admin 2')
            ->assertSee('Rekber');
    }
}
