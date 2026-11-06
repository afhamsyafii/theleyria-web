<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Faq;
use App\Models\Testimonial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CommunityOrdering
{
    public function save(string $kind, array $records, int $start = 0): void
    {
        Gate::authorize('publish-community');
        $model = match ($kind) {
            'faqs' => Faq::class,'testimonials' => Testimonial::class,default => throw new \InvalidArgumentException('Unknown content')
        };
        DB::transaction(function () use ($model, $records, $start) {
            $ids = array_column($records, 'id');
            sort($ids);
            $items = [];
            foreach ($ids as $id) {
                $items[$id] = CommunityPublishing::lock($model, $id);
            }
            foreach ($records as $position => $record) {
                $item = $items[$record['id']];
                CommunityPublishing::checkVersion($item, (int) $record['version']);
                $item->update(['display_order' => $start + $position, 'updated_by' => auth()->id(), 'version' => $item->version + 1]);
                AuditEvent::record('community.reordered', $item, ['display_order' => $start + $position, 'version' => $item->version]);
            }
        }, 3);
    }
}
