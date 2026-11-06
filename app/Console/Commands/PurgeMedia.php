<?php

namespace App\Console\Commands;

use App\Models\MediaAsset;
use App\Services\MediaLibrary;
use Illuminate\Console\Command;

class PurgeMedia extends Command
{
    protected $signature = 'media:purge';

    protected $description = 'Retry private file erasure for soft-deleted media; preserves audit tombstones';

    public function handle(MediaLibrary $library): int
    {
        $failed = 0;
        foreach (MediaAsset::onlyTrashed()->cursor() as $asset) {
            if (! $library->purge($asset)) {
                $failed++;
            }
        }
        $this->info($failed ? 'Some private files remain pending. Check storage permissions and retry.' : 'Private file erasure complete.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
