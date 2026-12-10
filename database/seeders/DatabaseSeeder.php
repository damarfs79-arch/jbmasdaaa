<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountImage;
use App\Models\Banner;
use App\Models\Game;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@masda.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
            ]
        );

        $ff = Game::query()->updateOrCreate(
            ['slug' => 'free-fire'],
            [
                'name' => 'Free Fire',
                'accent_color' => '#38BDF8',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $ml = Game::query()->updateOrCreate(
            ['slug' => 'mobile-legends'],
            [
                'name' => 'Mobile Legends',
                'accent_color' => '#2563EB',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        Banner::query()->truncate();
        Banner::query()->create([
            'title' => 'GAME ACCOUNT STORE',
            'subtitle' => 'Temukan akun Free Fire dan Mobile Legends sesuai dengan keinginanmu.',
            'cta_label' => 'Lihat Stok Terbaru',
            'target_game' => 'all',
            'image_path' => '/images/banners/banner-welcome.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        Banner::query()->create([
            'title' => 'STOK AKUN FREE FIRE',
            'subtitle' => 'Koleksi akun Free Fire Sultan dan Old Season siap pindah tangan.',
            'cta_label' => 'Filter Free Fire',
            'target_game' => 'free-fire',
            'image_path' => '/images/banners/banner-2.jpg',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        Banner::query()->create([
            'title' => 'STOK AKUN MOBILE LEGENDS',
            'subtitle' => 'Koleksi akun Mobile Legends Epic hingga Collector terkurasi.',
            'cta_label' => 'Filter Mobile Legends',
            'target_game' => 'mobile-legends',
            'image_path' => '/images/banners/banner-3.jpg',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $settings = [
            'admin_whatsapp' => '6285189521722',
            'whatsapp_admins' => json_encode([
                ['name' => 'Admin 1', 'phone' => '6285189521722', 'note' => 'Fast Respon'],
            ]),
            'payment_methods' => 'Transfer bank dan e-wallet sesuai arahan admin resmi.',
            'warranty_terms' => 'Garansi keamanan akun sesuai ketentuan toko.',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $flashEnds = now()->addHours(12);

        $seedAccounts = [
            [
                'game_id' => $ff->id,
                'code' => 'FF-001',
                'title' => 'FF Sultan #001',
                'buy_price' => 500000,
                'sell_price' => 650000,
                'sale_price' => 590000,
                'is_flash_sale' => true,
                'flash_sale_ends_at' => $flashEnds,
                'status' => 'ready',
                'login_via' => 'Facebook',
                'summary' => "- Vault: 620+\n- Senjata: 68\n- Evo Max: AK Blue Flame Draco Lv.7\n- Item Lainnya: Bundle Sultan & Emote Eksklusif",
                'private_notes' => 'Modal awal dari supplier A.',
            ],
            [
                'game_id' => $ff->id,
                'code' => 'FF-002',
                'title' => 'FF Old Season #002',
                'buy_price' => 330000,
                'sell_price' => 450000,
                'sale_price' => null,
                'is_flash_sale' => false,
                'flash_sale_ends_at' => null,
                'status' => 'ready',
                'login_via' => 'Google',
                'summary' => "- Vault: 480+\n- Senjata: 54\n- Max: MP40 Cobra Lv.7\n- Item Lainnya: Item Season Lama & Emote Klasik",
                'private_notes' => 'Siap jual.',
            ],
            [
                'game_id' => $ml->id,
                'code' => 'ML-003',
                'title' => 'ML Epic #003',
                'buy_price' => 220000,
                'sell_price' => 320000,
                'sale_price' => null,
                'is_flash_sale' => false,
                'flash_sale_ends_at' => null,
                'status' => 'ready',
                'login_via' => 'Moonton',
                'summary' => "- Hero: 85+\n- Skin: 110+\n- Emblem Max: Assassin & Mage\n- Item Lainnya: Border & Recall Efek",
                'private_notes' => null,
            ],
            [
                'game_id' => $ml->id,
                'code' => 'ML-004',
                'title' => 'ML Collector #004',
                'buy_price' => 920000,
                'sell_price' => 1200000,
                'sale_price' => 1100000,
                'is_flash_sale' => true,
                'flash_sale_ends_at' => $flashEnds,
                'status' => 'ready',
                'login_via' => 'Moonton (All Unbind)',
                'summary' => "- Hero: 115+\n- Skin: 240+\n- Emblem Max: Full 9 Emblem Lv.60\n- Item Lainnya: Skin Collector & Epic Limited",
                'private_notes' => null,
            ],
            [
                'game_id' => $ff->id,
                'code' => 'FF-005',
                'title' => 'FF Evo Gun #005',
                'buy_price' => 410000,
                'sell_price' => 540000,
                'sale_price' => null,
                'is_flash_sale' => false,
                'flash_sale_ends_at' => null,
                'status' => 'booked',
                'login_via' => 'VK',
                'summary' => "- Vault: 530+\n- Senjata: 64\n- Evo Max: Scar Megalodon & XM8 Lv.7\n- Item Lainnya: Emote Evo & Skin Tas",
                'private_notes' => 'Dibooking pembeli via WA.',
            ],
            [
                'game_id' => $ff->id,
                'code' => 'FF-007',
                'title' => 'FF Criminal #007',
                'buy_price' => 580000,
                'sell_price' => 750000,
                'sale_price' => 675000,
                'is_flash_sale' => true,
                'flash_sale_ends_at' => $flashEnds,
                'status' => 'ready',
                'login_via' => 'Facebook',
                'summary' => "- Vault: 700\n- Senjata: 76\n- Max: M1887 Sterling Conqueror Lv.7 & Evo Gun Max\n- Item Lainnya: Topi/Masker Old, Bundle Langka & Emote Eksklusif",
                'private_notes' => null,
            ],
            [
                'game_id' => $ml->id,
                'code' => 'ML-006',
                'title' => 'ML Mythic #006',
                'buy_price' => 300000,
                'sell_price' => 450000,
                'sale_price' => null,
                'is_flash_sale' => false,
                'flash_sale_ends_at' => null,
                'status' => 'sold',
                'sold_at' => now()->subDay(),
                'login_via' => 'Moonton',
                'summary' => "- Hero: 100+\n- Skin: 145+\n- Emblem Max: 6 Emblem Lv.60\n- Item Lainnya: Skin Starlight & Rank Mythic",
                'private_notes' => 'Sudah terjual.',
            ],
        ];

        $testImages = [
            'accounts/ff-test-1.jpg',
            'accounts/ff-test-2.jpg',
            'accounts/ff-test-3.jpg',
        ];

        foreach ($seedAccounts as $index => $item) {
            $account = Account::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    ...$item,
                    'slug' => Str::slug($item['code'].'-'.$item['title']),
                ]
            );

            if ($account->images()->count() === 0) {
                $primarySlot = $index % count($testImages);
                foreach ($testImages as $sortOrder => $imagePath) {
                    AccountImage::query()->create([
                        'account_id' => $account->id,
                        'image_path' => $imagePath,
                        'is_primary' => $sortOrder === $primarySlot,
                        'sort_order' => $sortOrder,
                    ]);
                }
            }

            if ($account->status === 'sold' && $account->transactions()->count() === 0) {
                Transaction::query()->create([
                    'account_id' => $account->id,
                    'buyer_name' => 'Pembeli Contoh',
                    'buyer_contact' => null,
                    'sold_price' => $account->sell_price,
                    'buy_price_snapshot' => $account->buy_price,
                    'profit' => $account->sell_price - $account->buy_price,
                    'sold_at' => now()->subDay(),
                    'notes' => 'Transaksi contoh seeder.',
                ]);
            }
        }
    }
}
