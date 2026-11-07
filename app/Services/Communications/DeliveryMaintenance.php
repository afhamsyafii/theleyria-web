<?php

namespace App\Services\Communications;

use App\Models\CommunicationDelivery;
use Illuminate\Support\Facades\DB;

class DeliveryMaintenance
{
    public function dispatch(): int
    {
        app(DeliveryRunner::class)->recoverStale();
        // Recover a crash between committing queued and handing the ID to the broker. Duplicate jobs are safe.
        CommunicationDelivery::where('status', 'queued')->where('updated_at', '<', now()->subSeconds(config('communications.stale_after')))->update(['status' => 'pending', 'version' => DB::raw('version + 1')]);
        CommunicationDelivery::whereIn('status', ['pending', 'queued', 'failed'])->where('expires_at', '<', now())->update(['status' => 'cancelled', 'error_category' => 'expired', 'version' => DB::raw('version + 1')]);
        $ids = CommunicationDelivery::whereNotNull('confirmed_at')->where(fn ($q) => $q->where('status', 'pending')->orWhere(fn ($q) => $q->where('status', 'failed')->where('error_category', 'transient')->where('next_attempt_at', '<=', now())))->limit(200)->pluck('id');
        foreach ($ids as $id) {
            app(DeliveryManager::class)->kick($id);
        }

return $ids->count();
    }

    public function prune(): int
    {
        // Preserve immutable metadata and attempts; only encrypted rendered bodies/addresses expire.
        return CommunicationDelivery::whereIn('status', ['accepted', 'failed', 'cancelled'])->where('updated_at', '<', now()->subDays(max(1, (int) config('communications.retention_days'))))->whereNotNull('payload')->update(['payload' => null, 'version' => DB::raw('version + 1')]);
    }
}
