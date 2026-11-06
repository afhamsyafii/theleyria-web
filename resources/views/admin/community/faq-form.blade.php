<x-admin.layout :title="$item->exists?'Edit FAQ':'Add FAQ'">
@php($canEdit=(Gate::allows('publish-community')||$item->status==='draft')&&(!$item->exists||$item->answer_version===1))
<a href="{{ route('admin.faqs.index') }}">← All FAQs</a>
@if(!$canEdit)<p class="admin-notice">Editors prepare drafts. Unsupported answer versions are preserved read-only until the editor is upgraded.</p>
@endif
@if($item->exists)<p class="mt-6"><a class="admin-button secondary" href="{{ route('admin.faqs.preview',$item) }}" target="_blank" rel="noopener">Preview FAQ privately</a></p><p class="mt-6">Stable public anchor: faq-{{ $item->public_key }}</p>
@endif
<form x-data="communityForm()" class="admin-card admin-form mt-8" method="post" action="{{ $item->exists?route('admin.faqs.update',$item):route('admin.faqs.store') }}" @input="dirty=true" @change="dirty=true" @submit="dirty=false">
@csrf
@if($item->exists) @method('put') @endif
<input name="version" type="hidden" value="{{ is_scalar(old('version',$item->version))?old('version',$item->version):$item->version }}">
<fieldset class="admin-form" @disabled(!$canEdit)>
<x-admin.content-field :item="$item" field="question" label="Question" :required="true" :max="500" />
<x-admin.content-field :item="$item" field="answer" label="Answer (controlled Markdown)" type="textarea" :required="true" :max="12000" :rows="10" />
<p>Use blank lines for paragraphs, <code>- item</code> for lists, <code>*emphasis*</code>, <code>**strong text**</code> and links such as <code>[Contact us](/contact)</code>. Links are limited to approved public index pages: About, Contact, FAQ, Portfolio, Stories, Services, Packages and Experience. HTML, images, headings, code and external links are not accepted.</p>
<label for="category_id">FAQ category</label><select id="category_id" name="category_id"><option value="">Choose category</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$item->category_id)==$category->id)>{{ $category->name }}{{ $category->active?'':' (inactive)' }}</option>
@endforeach
</select>
<label class="portfolio-check"><input name="active" type="checkbox" value="1" @checked(old('active',$item->active))>Active FAQ</label>
<label for="offering_ids">Related services / packages (multiple selection)</label>
<select id="offering_ids" name="offering_ids[]" multiple size="6">
@foreach($offerings->merge($item->offerings)->unique('id') as $offering)<option value="{{ $offering->id }}" @selected(in_array($offering->id,(array)old('offering_ids',$item->offerings->modelKeys())))>{{ ucfirst($offering->kind) }} · {{ $offering->name }}</option>
@endforeach
</select>
<p>One central answer is reused in every placement. Ctrl/Command or Shift/arrow keys select multiple entries. An offering-specific FAQ is hidden everywhere while any linked offering is not public; clear associations and review the wording to make it general.</p>
@if($item->placements->whereNull('offering_id')->isNotEmpty())
<p class="admin-errors">A related offering was deleted. This FAQ remains private until its wording and missing placements are reviewed.</p>
@can('publish-community')<label class="portfolio-check"><input name="clear_missing_placements" type="checkbox" value="1">I reviewed the answer and removed references to deleted offerings; clear missing placements.</label>
@endcan
@endif
<x-admin.community-publication :item="$item" kind="faqs" />
<button class="admin-button">Save FAQ</button>
</fieldset>
</form>
<x-admin.community-history :item="$item" :history="$history" kind="faqs" />
</x-admin.layout>
