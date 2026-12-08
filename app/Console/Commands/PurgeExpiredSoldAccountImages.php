<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\AccountImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredSoldAccountImages extends Command
{
    protected $signature = 'accounts:purge-sold-images {--days=14 : Days after sold_at before deleting images}';

    protected $description = 'Delete stored images of sold accounts older than the retention window while preserving sales history.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $accounts = Account::query()
            ->where('status', 'sold')
            ->whereHas('images')
            ->where(function ($query) use ($cutoff) {
                $query->where('sold_at', '<=', $cutoff)
                    ->orWhere(function ($fallback) use ($cutoff) {
                        $fallback->whereNull('sold_at')
                            ->where('updated_at', '<=', $cutoff);
                    });
            })
            ->with('images')
            ->get();

        $deletedRecords = 0;
        $deletedFiles = 0;

        foreach ($accounts as $account) {
            foreach ($account->images as $image) {
                $path = $image->image_path;
                $image->delete();
                $deletedRecords++;

                $stillReferenced = AccountImage::query()->where('image_path', $path)->exists();
                if (! $stillReferenced && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                    $deletedFiles++;
                }
            }
        }

        $this->info("Purged {$deletedRecords} image records and {$deletedFiles} files.");

        return self::SUCCESS;
    }
}
