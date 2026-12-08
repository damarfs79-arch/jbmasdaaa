<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GameController extends Controller
{
    public function index(): Response
    {
        $games = Game::query()
            ->withCount('accounts')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Game $game) => [
                'id' => $game->id,
                'name' => $game->name,
                'slug' => $game->slug,
                'logo_path' => $game->logo_path,
                'logo_url' => $game->logo_url,
                'accent_color' => $game->accent_color,
                'sort_order' => $game->sort_order,
                'is_active' => $game->is_active,
                'accounts_count' => $game->accounts_count,
            ])
            ->values();

        return Inertia::render('Admin/Games', [
            'games' => $games,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateGame($request);
        $slug = $this->resolveSlug($validated['slug'] ?? null, $validated['name']);
        $logoPath = $this->resolveNewLogoPath($request, $validated);

        Game::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'logo_path' => $logoPath,
            'accent_color' => ($validated['accent_color'] ?? null) ?: '#2563EB',
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->back();
    }

    public function update(Request $request, Game $game): RedirectResponse
    {
        $validated = $this->validateGame($request, $game);
        $slug = $this->resolveSlug($validated['slug'] ?? null, $validated['name'], $game);

        $logoPath = $game->logo_path;
        $removeLogo = (bool) ($validated['remove_logo'] ?? false);

        if ($request->hasFile('logo')) {
            $newPath = $this->resolveNewLogoPath($request, $validated);
            $this->deleteStoredLogo($game->logo_path);
            $logoPath = $newPath;
        } elseif ($removeLogo) {
            $this->deleteStoredLogo($game->logo_path);
            $logoPath = null;
        } elseif (! empty($validated['logo_url'])) {
            if ($validated['logo_url'] !== $game->logo_url) {
                $this->deleteStoredLogo($game->logo_path);
                $logoPath = trim($validated['logo_url']);
            }
        }

        $game->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'logo_path' => $logoPath,
            'accent_color' => ($validated['accent_color'] ?? null) ?: ($game->accent_color ?: '#2563EB'),
            'sort_order' => (int) ($validated['sort_order'] ?? $game->sort_order ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->back();
    }

    public function destroyLogo(Game $game): RedirectResponse
    {
        $this->deleteStoredLogo($game->logo_path);
        $game->update(['logo_path' => null]);

        return redirect()->back();
    }

    public function destroy(Game $game): RedirectResponse
    {
        if ($game->accounts()->exists()) {
            return redirect()->back()->withErrors([
                'delete' => 'Kategori game tidak dapat dihapus karena masih memiliki stok akun. Nonaktifkan kategori jika tidak ingin ditampilkan.',
            ]);
        }

        $this->deleteStoredLogo($game->logo_path);
        $game->delete();

        return redirect()->back();
    }

    private function validateGame(Request $request, ?Game $game = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('games', 'slug')->ignore($game?->id),
            ],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'name.required' => 'Nama game wajib diisi.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug sudah digunakan kategori lain.',
            'accent_color.regex' => 'Format warna harus hex 6 digit, misalnya #38BDF8.',
            'logo.image' => 'Logo harus berupa gambar (PNG, JPG, JPEG, atau WEBP).',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WEBP.',
            'logo.max' => 'Ukuran file logo maksimal 2 MB.',
            'logo_url.url' => 'URL logo harus berupa tautan http/https yang valid.',
        ]);

        return $validated;
    }

    private function resolveSlug(?string $rawSlug, string $name, ?Game $existing = null): string
    {
        $trimmed = trim((string) $rawSlug);
        if ($trimmed !== '') {
            return Str::slug($trimmed);
        }

        $base = Str::slug($name) ?: 'game';
        $candidate = $base;
        $counter = 2;

        while (
            Game::query()
                ->where('slug', $candidate)
                ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists()
        ) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    private function resolveNewLogoPath(Request $request, array $validated): ?string
    {
        if ($request->hasFile('logo')) {
            return $request->file('logo')->store('games', 'public');
        }

        if (! empty($validated['logo_url'])) {
            return trim($validated['logo_url']);
        }

        return null;
    }

    private function deleteStoredLogo(?string $logoPath): void
    {
        if (! $logoPath || Str::startsWith($logoPath, ['http://', 'https://', '/'])) {
            return;
        }

        Storage::disk('public')->delete($logoPath);
    }
}
