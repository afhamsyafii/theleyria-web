@props(['items','empty'=>false])
@if($items->isNotEmpty() || $empty)
<section class="editorial-wrap section-space" aria-label="Client testimonials">
<p class="eyebrow">Kind words</p><h2 class="editorial-heading mt-6 mb-12">In their <em>words.</em></h2>
@if($items->isNotEmpty())
<div class="testimonial-grid">
@foreach($items as $testimonial)<x-site.testimonial-card :testimonial="$testimonial" />
@endforeach</div>
@else
<p class="editorial-copy">Client words will be shared here with their permission.</p>
@endif
</section>
@endif
