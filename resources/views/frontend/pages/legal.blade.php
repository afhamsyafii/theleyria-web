@php($site=app(App\Services\SiteContent::class))
<x-site.layout :title="$site->text($page->key,'title')" :description="$site->text($page->key,'seo_description')?:$site->text($page->key,'title')" :canonical="url(config('website-content.'.$page->key.'.path'))" :noindex="$preview">
<section class="page-hero bg-ink text-ivory"><div class="editorial-wrap"><nav aria-label="Breadcrumb"><a href="/">Homepage</a> / {{ $site->text($page->key,'title') }}</nav><h1>{{ $site->text($page->key,'title') }}</h1>@if($revision->effective_date)<p class="hero-intro">Effective {{ $revision->effective_date->format('d F Y') }} · Revision {{ $revision->number }}</p>@endif</div></section>
<section class="editorial-wrap section-space"><div class="story-blocks">
@foreach($site->override($page->key)['sections']??[] as $section)<section class="editorial-copy journal-rich"><h2 class="editorial-heading mb-6">{{ $section['heading'] }}</h2>{!! app(App\Services\SafeEditorialText::class)->compile($section['text'],App\Services\SiteContent::PATHS,publicLinks:true)['html'] !!}</section>@endforeach
</div></section>
</x-site.layout>
