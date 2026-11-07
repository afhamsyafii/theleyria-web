<?php

namespace App\Services\Communications;

use App\Models\AuditEvent;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateRevision;
use App\Services\CommunityPublishing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TemplateManager
{
    private function lock(int $id): EmailTemplate
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('email_templates')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

return EmailTemplate::lockForUpdate()->findOrFail($id);
    }

    public function save(int $id, string $subject, string $body, int $version): EmailTemplateRevision
    {
        Gate::authorize('manage-email-templates');

        return DB::transaction(function () use ($id, $subject, $body, $version) {
            $template = $this->lock($id);
            CommunityPublishing::checkVersion($template, $version);
            if ($template->revisions()->where('schema_version', '!=', 1)->exists()) {
                CommunityPublishing::fail('body', 'Unsupported revision preserved. Upgrade before editing.');
            }app(TemplateRenderer::class)->validate($template->key, $subject, $body);
            $revision = $template->revisions()->create(['number' => $template->version, 'subject' => $subject, 'body' => $body, 'created_by' => auth()->id()]);
            $template->increment('version');
            AuditEvent::record('communications.template_draft', $template, ['revision' => $revision->id, 'version' => $template->version]);

            return $revision;
        }, 3);
    }

    public function publish(int $id, int $revisionId, int $version, bool $approved, bool $enabled): void
    {
        Gate::authorize('approve-email-templates');
        DB::transaction(function () use ($id, $revisionId, $version, $approved, $enabled) {
            $template = $this->lock($id);
            CommunityPublishing::checkVersion($template, $version);
            $revision = $template->revisions()->findOrFail($revisionId);
            if (! $approved || $revision->schema_version !== 1) {
                CommunityPublishing::fail('approved', 'Approve a supported revision before activation.');
            }app(TemplateRenderer::class)->validate($template->key, $revision->subject, $revision->body);
            if (! $revision->approved_at) {
                $revision->update(['approved_at' => now(), 'approved_by' => auth()->id()]);
            }$template->published_revision_id = $revision->id;
            $template->enabled = $enabled;
            $template->version++;
            $template->save();
            AuditEvent::record('communications.template_approved', $template, ['revision' => $revisionId, 'enabled' => $enabled, 'version' => $template->version]);
        }, 3);
    }

    public function disable(int $id, int $version): void
    {
        Gate::authorize('approve-email-templates');
        DB::transaction(function () use ($id, $version) {
            $t = $this->lock($id);
            CommunityPublishing::checkVersion($t, $version);
            $t->enabled = false;
            $t->version++;
            $t->save();
            AuditEvent::record('communications.template_disabled',$t,['version' => $t->version]);
        }, 3);
    }
}
