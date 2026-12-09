<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();

        $games = Game::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        $rawTransactions = Transaction::query()
            ->with('account:id,game_id,code,title,status', 'account.game:id,name,slug')
            ->latest('sold_at')
            ->latest('id')
            ->get();

        $transactions = $rawTransactions->map(function (Transaction $tx) use ($isSuperAdmin) {
            $item = [
                'id' => $tx->id,
                'account_id' => $tx->account_id,
                'buyer_name' => $tx->buyer_name,
                'buyer_contact' => $tx->buyer_contact,
                'sold_price' => $tx->sold_price,
                'sold_at' => $tx->sold_at?->toIso8601String(),
                'notes' => $tx->notes,
                'account' => $tx->account ? [
                    'id' => $tx->account->id,
                    'code' => $tx->account->code,
                    'title' => $tx->account->title,
                    'status' => $tx->account->status,
                    'game' => $tx->account->game,
                ] : null,
            ];

            if ($isSuperAdmin) {
                $item['buy_price_snapshot'] = $tx->buy_price_snapshot;
                $item['profit'] = $tx->profit;
            }

            return $item;
        })->values();

        $summary = [
            'count' => $rawTransactions->count(),
            'totalRevenue' => (int) $rawTransactions->sum('sold_price'),
        ];

        if ($isSuperAdmin) {
            $summary['totalProfit'] = (int) $rawTransactions->sum('profit');
        }

        return Inertia::render('Admin/Transactions', [
            'games' => $games,
            'transactions' => $transactions,
            'summary' => $summary,
        ]);
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_contact' => ['nullable', 'string', 'max:120'],
            'sold_price' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'buyer_name.required' => 'Nama pembeli wajib diisi.',
            'sold_price.required' => 'Harga terjual wajib diisi.',
        ]);

        $soldPrice = (int) $validated['sold_price'];

        $transaction->update([
            'buyer_name' => trim($validated['buyer_name']),
            'buyer_contact' => $validated['buyer_contact'] ? trim($validated['buyer_contact']) : null,
            'sold_price' => $soldPrice,
            'profit' => $soldPrice - $transaction->buy_price_snapshot,
            'notes' => $validated['notes'] ? trim($validated['notes']) : null,
        ]);

        return redirect()->back();
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return redirect()->back();
    }
}
