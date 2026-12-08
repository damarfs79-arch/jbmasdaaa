<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function index(): Response
    {
        $banners = Banner::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Banner $banner) => [
                'id' => $banner->id,
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'cta_label' => $banner->cta_label,
                'target_game' => $banner->target_game,
                'image_path' => $banner->image_path,
                'image_url' => $banner->image_url,
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
            ])
            ->values();

        $games = Game::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Admin/Banners', [
            'banners' => $banners,
            'games' => $games,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBanner($request, requireImage: true);
        $imagePath = $request->file('image')->store('banners', 'public');

        Banner::query()->create([
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ? trim($validated['subtitle']) : null,
            'cta_label' => $validated['cta_label'] ? trim($validated['cta_label']) : 'Lihat Stok',
            'target_game' => $validated['target_game'] ?: 'all',
            'image_path' => $imagePath,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->back();
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $validated = $this->validateBanner($request, requireImage: false);

        $imagePath = $banner->image_path;
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('banners', 'public');
            $this->deleteStoredImage($banner->image_path);
            $imagePath = $newPath;
        }

        $banner->update([
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ? trim($validated['subtitle']) : null,
            'cta_label' => $validated['cta_label'] ? trim($validated['cta_label']) : 'Lihat Stok',
            'target_game' => $validated['target_game'] ?: 'all',
            'image_path' => $imagePath,
            'sort_order' => (int) ($validated['sort_order'] ?? $banner->sort_order ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->back();
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->deleteStoredImage($banner->image_path);
        $banner->delete();

        return redirect()->back();
    }

    private function validateBanner(Request $request, bool $requireImage): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'target_game' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'image' => [$requireImage ? 'required' : 'nullable', 'image', 'max:4096'],
        ], [
            'title.required' => 'Judul slide wajib diisi.',
            'image.required' => 'Gambar slide wajib diunggah.',
            'image.image' => 'File harus berupa gambar (PNG, JPG, WEBP).',
            'image.max' => 'Ukuran gambar slide maksimal 4 MB.',
        ]);

        if ($requireImage && ! $request->hasFile('image')) {
            throw ValidationException::withMessages([
                'image' => 'Gambar slide wajib diunggah.',
            ]);
        }

        return $validated;
    }

    private function deleteStoredImage(?string $imagePath): void
    {
        if (! $imagePath || Str::startsWith($imagePath, ['http://', 'https://', '/'])) {
            return;
        }

        Storage::disk('public')->delete($imagePath);
    }
}
