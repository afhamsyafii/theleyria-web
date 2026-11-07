<x-admin.layout title="Website Content">
<p>Fixed page sections preserve the approved templates. Drafts never change public content. Real collections, stories, offerings, testimonials, FAQs and articles stay in their existing CMS modules.</p>
@foreach($pages as $page)
<article class="admin-card mt-8"><p class="eyebrow">{{ config('website-content.'.$page->key.'.legal')?'Legal document':'Fixed page content' }} · {{ $page->published_revision_id?'Published override':'Original fallback / unpublished legal' }}</p><h2><a href="{{ route('admin.website-content.edit',$page) }}">{{ config('website-content.'.$page->key.'.label') }}</a></h2><p>{{ $page->revisions_count }} saved revisions · Version {{ $page->version }}</p></article>
@endforeach
</x-admin.layout>
