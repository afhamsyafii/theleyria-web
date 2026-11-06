<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Offering;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class FaqManager
{
    public function save(array $data, ?int $id = null): Faq
    {
        Gate::authorize('manage-community');
        $answer = app(FaqAnswer::class)->compile($data['answer']);

        return DB::transaction(function () use ($data, $answer, $id) {
            if (! $id && DB::connection()->getDriverName() === 'sqlite') {
                DB::table('faq_categories')->where('id', $data['category_id'] ?? 0)->update(['version' => DB::raw('version')]);
            }
            $faq = $id ? CommunityPublishing::lock(Faq::class, $id) : new Faq;
            CommunityPublishing::checkVersion($faq, (int) $data['version']);
            if ($faq->exists && $faq->answer_version !== 1) {
                CommunityPublishing::fail('answer', 'This answer uses an unsupported format. Its stored content has been preserved; upgrade the editor first.');
            }
            if (! Gate::allows('publish-community')) {
                abort_if(($faq->exists && $faq->status !== 'draft') || $data['status'] !== 'draft', 403);
                $data['content_approved'] = false;
                $data['clear_missing_placements'] = false;
            }
            $ids = $data['offering_ids'] ?? [];
            $old = $faq->exists ? $faq->offerings()->pluck('offerings.id')->all() : [];
            $new = array_diff($ids, $old);
            if (Offering::visible()->whereIn('id', $new)->count() !== count($new)) {
                CommunityPublishing::fail('offering_ids', 'New placements must use currently published services or packages.');
            }
            $missing = $faq->exists ? $faq->placements()->whereNull('offering_id')->count() : 0;
            if (! empty($data['clear_missing_placements'])) {
                $missing = 0;
            }
            if (in_array($data['status'], ['published', 'scheduled'], true)) {
                if (empty($data['content_approved']) || empty($data['active']) || empty($data['category_id']) || ! FaqCategory::whereKey($data['category_id'])->where('active', true)->exists()) {
                    CommunityPublishing::fail('status', 'Publication requires Admin approval, active FAQ and active category.');
                }
                if ($missing || Offering::visible()->whereIn('id', $ids)->count() !== count($ids)) {
                    CommunityPublishing::fail('offering_ids', 'Every placement must be currently public. Review removed offerings before clearing their missing placements.');
                }
                if ($data['status'] === 'scheduled' && empty($data['published_at'])) {
                    CommunityPublishing::fail('published_at', 'Scheduled content needs a publication time.');
                }
                $data['published_at'] ??= now();
            }
            $before = $faq->status;
            $faq->fill(collect($data)->except(['offering_ids', 'clear_missing_placements', 'version', 'public_key', 'answer_text', 'answer_version'])->all());
            if (! $faq->exists) {
                $faq->forceFill(['public_key' => (string) Str::ulid()]);
                $faq->created_by = auth()->id();
            }
            $faq->updated_by = auth()->id();
            $faq->answer_text = $answer['text'];
            $faq->answer_version = 1;
            $faq->version = $faq->exists ? $faq->version + 1 : 1;
            $faq->save();
            $faq->placements()->whereNotNull('offering_id')->delete();
            if (! empty($data['clear_missing_placements'])) {
                $faq->placements()->whereNull('offering_id')->delete();
            }
            foreach ($ids as $offeringId) {
                $faq->placements()->create(['offering_id' => $offeringId]);
            }
            AuditEvent::record($id ? 'faq.updated' : 'faq.created', $faq, ['version' => $faq->version, 'placements' => count($ids)]);
            if ($before !== $faq->status) {
                AuditEvent::record('faq.publication_changed', $faq, ['before' => $before, 'after' => $faq->status]);
            }

            return $faq;
        }, 3);
    }

    public function delete(int $id, int $version): void
    {
        Gate::authorize('publish-community');
        DB::transaction(function () use ($id, $version) {
            $faq = CommunityPublishing::lock(Faq::class, $id);
            CommunityPublishing::checkVersion($faq, $version);
            AuditEvent::record('faq.deleted', $faq);
            $faq->delete();
        }, 3);
    }
}
