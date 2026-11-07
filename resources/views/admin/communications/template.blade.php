<x-admin.layout :title="$template->name">
<div class="communication-admin">
@include('admin.communications.nav')
<p>Key: {{ $template->key }} · Version {{ $template->version }} · {{ $spec['staff']?'Staff-only variables':'Customer-safe variables' }}.</p>
<p>Use paragraphs, lists, emphasis and approved internal links. Raw HTML, Blade, PHP, remote links and unknown variables are rejected.</p>
<p>Allowed variables: @foreach($spec['variables'] as $variable)<code>&#123;&#123;{{ $variable }}&#125;&#125;</code> @endforeach</p>
@php($latest=$template->revisions->first())
@if(!$template->revisions->contains(fn($revision)=>$revision->schema_version!==1))
<section class="admin-card mt-8"><h2>Draft content</h2>
<form class="admin-form" method="post" action="{{ route('admin.communications.template.save',$template) }}">@csrf<input type="hidden" name="version" value="{{ $template->version }}">
<label for="subject">Email subject</label><input id="subject" name="subject" maxlength="255" required value="{{ old('subject',$latest?->subject ?? $spec['subject']) }}">
<label for="body">Email body (controlled Markdown)</label><textarea id="body" name="body" rows="12" maxlength="12000" required>{{ old('body',$latest?->body ?? $spec['body']) }}</textarea>
<button class="admin-button">Save template draft</button>
</form></section>
@else<p>Unsupported revisions are preserved read-only. Upgrade the application before editing.</p>@endif
@can('approve-email-templates')
@if($template->enabled)<form method="post" class="mt-8" action="{{ route('admin.communications.template.disable',$template) }}">@csrf<input type="hidden" name="version" value="{{ $template->version }}"><button class="admin-button secondary">Disable template</button></form>@endif
@endcan
<h2 class="mt-8">Immutable version history</h2>
@forelse($template->revisions as $revision)
<article class="admin-card mt-8"><h3>Revision {{ $revision->number }} · {{ $revision->approved_at?'Approved':'Draft' }}</h3><p>{{ $revision->subject }}</p><p>Last author: {{ App\Models\User::find($revision->created_by)?->name ?? 'Former staff' }} · {{ $revision->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</p>
@if($revision->schema_version===1)
<a href="{{ route('admin.communications.template.render',[$template,$revision]) }}" target="_blank" rel="noopener">Render synthetic preview · revision {{ $revision->number }}</a>
@can('approve-email-templates')
<form class="admin-form mt-8" method="post" action="{{ route('admin.communications.template.approve',$template) }}">@csrf<input type="hidden" name="version" value="{{ $template->version }}"><input type="hidden" name="revision" value="{{ $revision->id }}"><label><input type="checkbox" name="approved" value="1" required> I approve the complete wording for this transactional purpose.</label><button class="admin-button">Approve and activate revision {{ $revision->number }}</button></form>
@endcan
@endif
</article>
@empty<p>No saved revisions. Suggested draft wording requires owner review before approval.</p>@endforelse
</div>
</x-admin.layout>
