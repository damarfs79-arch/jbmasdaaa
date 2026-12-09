<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountImage;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();
        $validated = $this->validateAccount($request, isSuperAdmin: $isSuperAdmin);

        DB::transaction(function () use ($request, $validated, $isSuperAdmin) {
            $attributes = $this->accountAttributes($validated, isSuperAdmin: $isSuperAdmin, isCreate: true);
            $baseSlug = Str::limit(Str::slug($validated['code'].'-'.$attributes['title']), 240, '');
            $attributes['slug'] = trim($baseSlug, '-').'-'.Str::lower(Str::random(4));
            $attributes['sold_at'] = $validated['status'] === 'sold' ? now() : null;

            $account = Account::query()->create($attributes);

            $this->syncAccountImages($request, $account, $validated['remove_image_ids'] ?? []);

            if ($account->status === 'sold') {
                $this->recordSaleTransaction($account);
            }
        });

        return redirect()->back();
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();
        $validated = $this->validateAccount($request, $account, $isSuperAdmin);

        DB::transaction(function () use ($request, $validated, $account, $isSuperAdmin) {
            $previousStatus = $account->status;

            $attributes = $this->accountAttributes($validated, isSuperAdmin: $isSuperAdmin, isCreate: false);
            $attributes['sold_at'] = $validated['status'] === 'sold' ? ($account->sold_at ?? now()) : null;

            $account->update($attributes);

            $this->syncAccountImages($request, $account, $validated['remove_image_ids'] ?? []);

            if ($previousStatus !== 'sold' && $account->status === 'sold') {
                $this->recordSaleTransaction($account);
            } elseif ($previousStatus === 'sold' && $account->status !== 'sold') {
                $account->transactions()->delete();
            } elseif ($previousStatus === 'sold' && $account->status === 'sold' && $isSuperAdmin) {
                $account->transactions()->get()->each(function (Transaction $tx) use ($account) {
                    $tx->update([
                        'buy_price_snapshot' => $account->buy_price,
                        'profit' => $tx->sold_price - $account->buy_price,
                    ]);
                });
            }
        });

        return redirect()->back();
    }

    public function destroy(Account $account): RedirectResponse
    {
        foreach ($account->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }

        $account->delete();

        return redirect()->back();
    }

    private function validateAccount(Request $request, ?Account $account = null, bool $isSuperAdmin = false): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('accounts', 'code')->ignore($account?->id)],
            'title' => ['nullable', 'string', 'max:150'],
            'game_id' => ['required', 'exists:games,id'],
            'buy_price' => $isSuperAdmin ? ['required', 'integer', 'min:0'] : ['nullable'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'is_flash_sale' => ['nullable', 'boolean'],
            'sale_price' => ['nullable', 'integer', 'min:0'],
            'flash_sale_ends_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['ready', 'booked', 'sold'])],
            'login_via' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'private_notes' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:4096'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ]);

        $isFlashSale = (bool) ($validated['is_flash_sale'] ?? false);
        $validated['is_flash_sale'] = $isFlashSale;

        if ($isFlashSale) {
            if (! isset($validated['sale_price']) || $validated['sale_price'] === null) {
                throw ValidationException::withMessages([
                    'sale_price' => 'Harga promo wajib diisi saat Flash Sale aktif.',
                ]);
            }

            if ((int) $validated['sale_price'] >= (int) $validated['sell_price']) {
                throw ValidationException::withMessages([
                    'sale_price' => 'Harga promo harus lebih rendah dari harga jual.',
                ]);
            }
        }

        return $validated;
    }

    private function accountAttributes(array $validated, bool $isSuperAdmin = false, bool $isCreate = false): array
    {
        $isFlashSale = $validated['is_flash_sale'];

        $attributes = [
            'game_id' => $validated['game_id'],
            'code' => $validated['code'],
            'title' => $validated['title'] ?: $validated['code'],
            'sell_price' => $validated['sell_price'],
            'is_flash_sale' => $isFlashSale,
            'sale_price' => $isFlashSale ? $validated['sale_price'] : null,
            'flash_sale_ends_at' => $isFlashSale && ! empty($validated['flash_sale_ends_at'])
                ? Carbon::parse($validated['flash_sale_ends_at'])->utc()
                : null,
            'status' => $validated['status'],
            'login_via' => $validated['login_via'] ?? null,
            'summary' => $validated['summary'] ?? null,
            'private_notes' => $validated['private_notes'] ?? null,
        ];

        if ($isSuperAdmin) {
            $attributes['buy_price'] = (int) $validated['buy_price'];
        } elseif ($isCreate) {
            $attributes['buy_price'] = 0;
        }

        return $attributes;
    }

    private function syncAccountImages(Request $request, Account $account, array $removeImageIds): void
    {
        if ($removeImageIds !== []) {
            $imagesToDelete = $account->images()->whereIn('id', $removeImageIds)->get();
            foreach ($imagesToDelete as $img) {
                Storage::disk('public')->delete($img->image_path);
                $img->delete();
            }
        }

        if ($request->hasFile('image')) {
            $existingPrimary = $account->primaryImage()->first();
            if ($existingPrimary) {
                Storage::disk('public')->delete($existingPrimary->image_path);
                $existingPrimary->delete();
            }

            $path = $request->file('image')->store('accounts', 'public');
            AccountImage::query()->create([
                'account_id' => $account->id,
                'image_path' => $path,
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        }

        if ($request->hasFile('images')) {
            $nextSort = ((int) $account->images()->max('sort_order')) + 1;
            $hasPrimary = $account->primaryImage()->exists();

            foreach ($request->file('images') as $file) {
                $path = $file->store('accounts', 'public');
                AccountImage::query()->create([
                    'account_id' => $account->id,
                    'image_path' => $path,
                    'is_primary' => ! $hasPrimary,
                    'sort_order' => $nextSort++,
                ]);
                $hasPrimary = true;
            }
        }

        if (! $account->primaryImage()->exists()) {
            $firstImage = $account->images()->first();
            if ($firstImage) {
                $firstImage->update(['is_primary' => true]);
            }
        }
    }

    private function recordSaleTransaction(Account $account): void
    {
        $hasActiveFlashSale = $account->is_flash_sale
            && $account->sale_price
            && ($account->flash_sale_ends_at === null || $account->flash_sale_ends_at->isFuture());

        $soldPrice = $hasActiveFlashSale
            ? $account->sale_price
            : $account->sell_price;

        Transaction::query()->updateOrCreate(
            ['account_id' => $account->id],
            [
                'buyer_name' => 'Pembeli Langsung',
                'buyer_contact' => null,
                'sold_price' => $soldPrice,
                'buy_price_snapshot' => $account->buy_price,
                'profit' => $soldPrice - $account->buy_price,
                'sold_at' => now(),
                'notes' => 'Dicatat otomatis saat status akun menjadi sold.',
            ],
        );
    }
}
