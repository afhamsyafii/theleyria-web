@props(['faqs'])
@if($faqs->isNotEmpty())
<section class="editorial-wrap section-space" aria-labelledby="related-faq-title"><p class="eyebrow">A few things to know</p><h2 class="editorial-heading mt-6 mb-10" id="related-faq-title">Questions for your <em>celebration.</em></h2>
@foreach($faqs as $faq)<x-site.faq-item :faq="$faq" />
@endforeach
<a class="link-underline inline-block mt-10" href="{{ route('faq') }}">Explore all questions</a>
</section>
@endif
