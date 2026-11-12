<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ContentPage;
use App\Models\ContentRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class PagePublishing
{
    public function validate(ContentPage $page, array $values): array
    {
        $spec = config('website-content.'.$page->key);
        abort_unless(is_array($spec), 404);
        $rules = ['values' => 'array:'.implode(',', array_keys($spec['fields']))];
        foreach ($spec['fields'] as $key => $field) {
            $rules['values.'.$key] = match ($field['type']) {
                'asset' => 'nullable|integer|min:1','sections' => 'sometimes|array|list|max:30',default => 'nullable|string|max:'.($field['max'] ?? 1000)
            };
        }
        if ($spec['legal']) {
            $rules += ['values.sections.*' => 'array:heading,text', 'values.sections.*.heading' => 'required|string|max:255', 'values.sections.*.text' => 'required|string|max:12000'];
        }
        $values = Validator::make(['values' => $values], $rules)->validate()['values'];
        foreach ($values as $key => $value) {
            if (is_string($value) && preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F]/u', $value)) {
                CommunityPublishing::fail('values.'.$key, 'Use plain text rather than HTML or scripts.');
            }
        }
        if (! empty($values['canonical_path']) && $values['canonical_path'] !== $spec['path']) {
            CommunityPublishing::fail('values.canonical_path', 'Canonical must match this registered page route.');
        }
        foreach ($values as $key => $value) {
            if (str_ends_with($key, '_path') && $key !== 'canonical_path' && $value && ! in_array($value, SiteContent::PATHS, true)) {
                CommunityPublishing::fail('values.'.$key, 'Choose an approved internal page route.');
            }
        }
        foreach ($values['sections'] ?? [] as $section) {
            app(SafeEditorialText::class)->compile($section['text'], SiteContent::PATHS);
        }

        return $values;
    }

    private function lock(int $id): ContentPage
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('content_pages')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return ContentPage::lockForUpdate()->findOrFail($id);
    }

    public function save(int $id, array $values, int $version, ?string $effective = null): ContentRevision
    {
        Gate::authorize('manage-site-content');

        return DB::transaction(function () use ($id, $values, $version, $effective) {
            $page = $this->lock($id);
            CommunityPublishing::checkVersion($page, $version);
            if ($page->revisions()->where('schema_version', '!=', 1)->exists()) {
                CommunityPublishing::fail('values', 'Unsupported future revision preserved. Upgrade the editor before saving.');
            }
            $values = $this->validate($page, $values);
            $revision = $page->revisions()->create(['number' => $page->version, 'schema_version' => 1, 'data' => $values, 'effective_date' => $effective, 'created_by' => auth()->id()]);
            app(SiteAssets::class)->attach($revision, collect(config('website-content.'.$page->key.'.fields'))->filter(fn ($field) => $field['type'] === 'asset')->mapWithKeys(fn ($field, $key) => [$key => $values[$key] ?? null])->all());
            $page->increment('version');
            AuditEvent::record('website.draft_saved', $page, ['revision' => $revision->id, 'version' => $page->version]);

            return $revision;
        }, 3);
    }

    public function publish(int $id, int $revisionId, int $version, bool $approved): void
    {
        Gate::authorize('publish-site-content');
        DB::transaction(function () use ($id, $revisionId, $version, $approved) {
            $page = $this->lock($id);
            CommunityPublishing::checkVersion($page, $version);
            $revision = $page->revisions()->findOrFail($revisionId);
            if (! $approved || $revision->schema_version !== 1) {
                CommunityPublishing::fail('approved', 'Explicit owner content approval and a supported revision are required.');
            }
            $values = $this->validate($page, $revision->data);
            if (config('website-content.'.$page->key.'.legal') && (! $revision->effective_date || $revision->effective_date->format('Y-m-d') > now('Asia/Kuala_Lumpur')->format('Y-m-d') || empty($values['title']) || empty($values['sections']))) {
                CommunityPublishing::fail('effective_date', 'Legal publication needs a title, sections and an effective date no later than today in MYT.');
            }
            app(SiteAssets::class)->attach($revision, collect(config('website-content.'.$page->key.'.fields'))->filter(fn ($field) => $field['type'] === 'asset')->mapWithKeys(fn ($field, $key) => [$key => $values[$key] ?? null])->all());
            if (! $revision->approved_at) {
                $revision->update(['approved_by' => auth()->id(), 'approved_at' => now()]);
            }
            $page->published_revision_id = $revision->id;
            $page->version++;
            $page->save();
            AuditEvent::record('website.revision_published', $page, ['revision' => $revision->id, 'version' => $page->version]);
        }, 3);
    }

    public function reset(int $id, int $version): void
    {
        Gate::authorize('publish-site-content');
        DB::transaction(function () use ($id, $version) {
            $page = $this->lock($id);
            CommunityPublishing::checkVersion($page, $version);
            abort_if(config('website-content.'.$page->key.'.legal'), 403);
            $page->published_revision_id = null;
            $page->version++;
            $page->save();
            AuditEvent::record('website.fallback_restored', $page, ['version' => $page->version]);
        }, 3);
    }
}
