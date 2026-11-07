<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\Offering;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfferingEnquiries
{
    public function create(array $data): Enquiry
    {
        return DB::transaction(function () use ($data) {
            $ids = array_values(array_filter([$data['service_id'] ?? null, $data['package_id'] ?? null]));
            sort($ids);
            if ($ids && DB::connection()->getDriverName() === 'sqlite') {
                DB::table('offerings')->whereIn('id', $ids)->update(['version' => DB::raw('version')]);
            }
            // Lock in the same order as content edits before checking visibility and capturing copy.
            if ($ids) {
                Offering::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            }
            $selected = [];
            foreach (['service', 'package'] as $kind) {
                $field = $kind.'_id';
                if (empty($data[$field])) {
                    continue;
                }
                $item = Offering::where('kind', $kind)->visible()->find($data[$field]);
                if (! $item) {
                    throw ValidationException::withMessages([$field => 'This selection is no longer available. Choose a currently published offering or leave it blank.']);
                }
                $selected[$kind] = $item;
            }
            if (isset($selected['service'],$selected['package']) && ! $selected['package']->services()->whereKey($selected['service']->id)->exists()) {
                throw ValidationException::withMessages(['service_id' => 'Choose a service associated with the selected package, or leave the service selection blank.']);
            }
            $snapshot = [];
            foreach ($selected as $kind => $item) {
                $snapshot[$kind] = ['id' => $item->id, 'name' => $item->name, 'slug' => $item->slug];
                if ($kind === 'package') {
                    $snapshot[$kind] += ['price_mode' => $item->price_mode, 'displayed_price' => $item->priceLabel(), 'currency' => in_array($item->price_mode, ['exact', 'starting'], true) ? $item->currency : null, 'amount' => in_array($item->price_mode, ['exact', 'starting'], true) ? $item->base_price : null];
                }
            }
            if ($snapshot) {
                $snapshot = ['schema_version' => 1, 'captured_at' => now()->toIso8601String(), ...$snapshot];
            }

            $enquiry = Enquiry::create([...$data, 'offering_snapshot' => $snapshot ?: null, 'consented_at' => now(), 'status' => 'new']);
            app(Communications\WorkflowCommunications::class)->received($enquiry);

            return $enquiry;
        }, 3);
    }
}
