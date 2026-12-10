<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Game;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();

        $games = Game::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'accent_color']);

        $columns = [
            'id',
            'game_id',
            'code',
            'title',
            'sell_price',
            'sale_price',
            'is_flash_sale',
            'flash_sale_ends_at',
            'status',
            'login_via',
            'summary',
            'private_notes',
        ];

        if ($isSuperAdmin) {
            $columns[] = 'buy_price';
        }

        $allAccounts = Account::query()
            ->select($columns)
            ->with([
                'game:id,name,slug,accent_color',
                'primaryImage:id,account_id,image_path',
                'images:id,account_id,image_path,is_primary,sort_order',
            ])
            ->latest('id')
            ->get();

        $readyAccounts = $allAccounts->where('status', 'ready');

        $metrics = [
            'totalStock' => $allAccounts->count(),
            'readyCount' => $readyAccounts->count(),
            'bookedCount' => $allAccounts->where('status', 'booked')->count(),
            'soldCount' => $allAccounts->where('status', 'sold')->count(),
        ];

        if ($isSuperAdmin) {
            $metrics['totalCapital'] = (int) $readyAccounts->sum('buy_price');
            $metrics['potentialProfit'] = (int) $readyAccounts->sum(fn (Account $a) => $a->sell_price - $a->buy_price);
            $metrics['realizedProfit'] = (int) Transaction::query()->sum('profit');
        }

        $gameBreakdown = $games->map(fn (Game $game) => [
            'id' => $game->id,
            'name' => $game->name,
            'slug' => $game->slug,
            'color' => $game->accent_color,
            'count' => $allAccounts->where('game_id', $game->id)->count(),
        ])->values();

        $accounts = $allAccounts->map(function (Account $account) use ($isSuperAdmin) {
            $item = [
                'id' => $account->id,
                'game_id' => $account->game_id,
                'code' => $account->code,
                'title' => $account->title,
                'sell_price' => $account->sell_price,
                'sale_price' => $account->sale_price,
                'is_flash_sale' => $account->is_flash_sale,
                'flash_sale_ends_at' => $account->flash_sale_ends_at?->toIso8601String(),
                'status' => $account->status,
                'login_via' => $account->login_via,
                'summary' => $account->summary,
                'private_notes' => $account->private_notes,
                'game' => $account->game,
                'primary_image' => $account->primaryImage
                    ? '/storage/'.ltrim($account->primaryImage->image_path, '/')
                    : null,
                'images' => $account->images->map(fn ($img) => [
                    'id' => $img->id,
                    'url' => '/storage/'.ltrim($img->image_path, '/'),
                    'is_primary' => $img->is_primary,
                ])->values(),
            ];

            if ($isSuperAdmin) {
                $item['buy_price'] = $account->buy_price;
            }

            return $item;
        })->values();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => $metrics,
            'gameBreakdown' => $gameBreakdown,
            'games' => $games,
            'accounts' => $accounts,
            'filters' => [
                'game' => $request->string('game', 'all')->toString(),
                'status' => $request->string('status', 'all')->toString(),
            ],
        ]);
    }

    public function profitReport(Request $request): Response
    {
        $period = $request->string('period', 'all')->toString();
        $gameSlug = $request->string('game', 'all')->toString();

        $games = Game::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'accent_color']);

        $selectedGame = $gameSlug !== 'all'
            ? $games->firstWhere('slug', $gameSlug)
            : null;

        $startDate = match ($period) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            '30d' => now()->subDays(29)->startOfDay(),
            'month' => now()->startOfMonth(),
            default => null,
        };

        $transactions = Transaction::query()
            ->with(['account:id,game_id,code,title', 'account.game:id,name,slug,accent_color'])
            ->when($startDate !== null, fn ($q) => $q->where('sold_at', '>=', $startDate))
            ->when($selectedGame !== null, function ($q) use ($selectedGame) {
                $q->whereHas('account', fn ($aq) => $aq->where('game_id', $selectedGame->id));
            })
            ->latest('sold_at')
            ->latest('id')
            ->get();

        $totalModal = (int) $transactions->sum('buy_price_snapshot');
        $totalRevenue = (int) $transactions->sum('sold_price');
        $totalProfit = (int) $transactions->sum('profit');
        $marginPercent = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 1) : 0.0;

        $unsoldAccounts = Account::query()
            ->whereIn('status', ['ready', 'booked'])
            ->when($selectedGame !== null, fn ($q) => $q->where('game_id', $selectedGame->id))
            ->get(['buy_price', 'sell_price', 'sale_price', 'is_flash_sale', 'flash_sale_ends_at']);

        $potentialProfit = (int) $unsoldAccounts->sum(function (Account $account) {
            $hasActiveFlash = $account->is_flash_sale
                && $account->sale_price
                && ($account->flash_sale_ends_at === null || $account->flash_sale_ends_at->isFuture());

            $effectivePrice = $hasActiveFlash ? $account->sale_price : $account->sell_price;

            return $effectivePrice - $account->buy_price;
        });

        $gameBreakdown = $games->map(function (Game $game) use ($transactions) {
            $gameTx = $transactions->filter(fn (Transaction $tx) => $tx->account?->game_id === $game->id);

            return [
                'id' => $game->id,
                'name' => $game->name,
                'slug' => $game->slug,
                'count' => $gameTx->count(),
                'modal' => (int) $gameTx->sum('buy_price_snapshot'),
                'revenue' => (int) $gameTx->sum('sold_price'),
                'profit' => (int) $gameTx->sum('profit'),
            ];
        })->values();

        $monthlyBreakdown = $transactions
            ->groupBy(fn (Transaction $tx) => $tx->sold_at ? $tx->sold_at->format('Y-m') : 'unknown')
            ->sortKeysDesc()
            ->map(function ($group, string $monthKey) {
                $label = $monthKey !== 'unknown'
                    ? Carbon::createFromFormat('Y-m', $monthKey)->locale('id')->translatedFormat('F Y')
                    : '-';

                return [
                    'key' => $monthKey,
                    'label' => $label,
                    'count' => $group->count(),
                    'modal' => (int) $group->sum('buy_price_snapshot'),
                    'revenue' => (int) $group->sum('sold_price'),
                    'profit' => (int) $group->sum('profit'),
                ];
            })
            ->values();

        $items = $transactions->map(fn (Transaction $tx) => [
            'id' => $tx->id,
            'code' => $tx->account?->code ?? '-',
            'title' => $tx->account?->title ?? '-',
            'game_name' => $tx->account?->game?->name ?? '-',
            'buyer_name' => $tx->buyer_name,
            'buy_price' => $tx->buy_price_snapshot,
            'sold_price' => $tx->sold_price,
            'profit' => $tx->profit,
            'sold_at' => $tx->sold_at?->toIso8601String(),
        ])->values();

        return Inertia::render('Admin/ProfitReport', [
            'games' => $games,
            'filters' => [
                'period' => $period,
                'game' => $gameSlug,
            ],
            'summary' => [
                'count' => $transactions->count(),
                'totalModal' => $totalModal,
                'totalRevenue' => $totalRevenue,
                'totalProfit' => $totalProfit,
                'marginPercent' => $marginPercent,
                'potentialProfit' => $potentialProfit,
            ],
            'gameBreakdown' => $gameBreakdown,
            'monthlyBreakdown' => $monthlyBreakdown,
            'items' => $items,
        ]);
    }

    public function settings(): Response
    {
        $adminWhatsapp = Setting::getValue('admin_whatsapp', '');
        $whatsappAdmins = Setting::parseWhatsappAdmins(
            Setting::getValue('whatsapp_admins'),
            $adminWhatsapp,
        );

        if ($whatsappAdmins === []) {
            $whatsappAdmins = [
                ['name' => 'Admin 1', 'phone' => '', 'note' => ''],
            ];
        }

        return Inertia::render('Admin/Settings', [
            'adminWhatsapp' => $adminWhatsapp,
            'whatsappAdmins' => $whatsappAdmins,
            'paymentMethods' => Setting::getValue('payment_methods', 'Transfer bank dan e-wallet sesuai arahan admin resmi.'),
            'warrantyTerms' => Setting::getValue('warranty_terms', 'Garansi keamanan akun sesuai ketentuan toko.'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $rules = [
            'payment_methods' => ['nullable', 'string', 'max:500'],
            'warranty_terms' => ['nullable', 'string', 'max:1000'],
        ];

        if ($request->has('whatsapp_admins')) {
            $rules['whatsapp_admins'] = ['required', 'array', 'min:1', 'max:10'];
            $rules['whatsapp_admins.*.name'] = ['required', 'string', 'max:60'];
            $rules['whatsapp_admins.*.phone'] = ['required', 'string', 'max:30', 'regex:/\d/'];
            $rules['whatsapp_admins.*.note'] = ['nullable', 'string', 'max:80'];
        } else {
            $rules['admin_whatsapp'] = ['required', 'string', 'max:30'];
        }

        $validated = $request->validate($rules, [
            'whatsapp_admins.required' => 'Minimal harus ada 1 kontak admin WhatsApp.',
            'whatsapp_admins.*.name.required' => 'Nama admin wajib diisi.',
            'whatsapp_admins.*.phone.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp_admins.*.phone.regex' => 'Nomor WhatsApp harus berisi angka yang valid.',
        ]);

        if ($request->has('whatsapp_admins')) {
            $admins = array_values(array_map(fn (array $item) => [
                'name' => trim($item['name']),
                'phone' => trim($item['phone'], " \t\n\r\0\x0B[]"),
                'note' => trim((string) ($item['note'] ?? '')),
            ], $validated['whatsapp_admins']));
        } else {
            $singlePhone = trim($validated['admin_whatsapp'], " \t\n\r\0\x0B[]");
            $admins = [
                ['name' => 'Admin 1', 'phone' => $singlePhone, 'note' => ''],
            ];
        }

        $entries = [
            'admin_whatsapp' => $admins[0]['phone'],
            'whatsapp_admins' => json_encode($admins, JSON_UNESCAPED_UNICODE),
            'payment_methods' => trim((string) ($validated['payment_methods'] ?? '')) ?: 'Transfer bank dan e-wallet sesuai arahan admin resmi.',
            'warranty_terms' => trim((string) ($validated['warranty_terms'] ?? '')) ?: 'Garansi keamanan akun sesuai ketentuan toko.',
        ];

        foreach ($entries as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        return redirect()->back();
    }
}
