<x-site.layout title="Private content preview" description="Authenticated saved content preview." :noindex="true">
<p class="collection-preview" role="status">Private {{ $kind==='faqs'?'FAQ':'testimonial' }} preview · Saved version only. <a class="underline" href="{{ route('admin.'.$kind.'.edit',$item) }}">Return to editor</a></p>
<section class="editorial-wrap section-space"><h1 class="editorial-heading mb-12">{{ $kind==='faqs'?'FAQ preview':'Testimonial preview' }}</h1>
@if($kind==='faqs')<x-site.faq-item :faq="$item" />
@else<x-site.testimonial-card :testimonial="$item" :preview="true" />
@endif
</section>
</x-site.layout>
