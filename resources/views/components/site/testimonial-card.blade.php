@props(['testimonial','preview'=>false])
<figure class="testimonial-card">
@if($testimonial->show_cover_photo && $testimonial->cover)
<img class="testimonial-cover" src="{{ $testimonial->cover->editorialUrl('medium',$preview) }}" srcset="{{ $testimonial->cover->editorialSrcset($preview) }}" sizes="(max-width:768px) 100vw, 50vw" width="{{ $testimonial->cover->width }}" height="{{ $testimonial->cover->height }}" alt="{{ $testimonial->cover->alt_text }}" loading="lazy">
@endif
@if($testimonial->title)<h3 class="eyebrow mb-6">{{ $testimonial->title }}</h3>
@endif
<blockquote class="testimonial-quote whitespace-pre-line">{{ $testimonial->review }}</blockquote>
<figcaption class="border-t border-border mt-8 pt-6">
@if($testimonial->show_client_photo && $testimonial->clientPhoto)
<img class="testimonial-client mb-6" src="{{ $testimonial->clientPhoto->editorialUrl('thumb',$preview) }}" width="{{ $testimonial->clientPhoto->width }}" height="{{ $testimonial->clientPhoto->height }}" alt="{{ $testimonial->clientPhoto->alt_text }}" loading="lazy">
@endif
@if($testimonial->show_client_name)<p class="eyebrow">{{ $testimonial->client_name }}
@if($testimonial->show_partner_name) &amp; {{ $testimonial->partner_name }}
@endif</p>
@elseif($testimonial->show_partner_name)<p class="eyebrow">{{ $testimonial->partner_name }}</p>
@else<p class="eyebrow">Shared with permission</p>
@endif
@if($testimonial->show_event_type)<p class="mt-3">{{ $testimonial->event_type }}</p>
@endif
@if($testimonial->show_event_date && $testimonial->event_date)<p class="mt-3">{{ $testimonial->event_date->format('d F Y') }}</p>
@endif
@if($testimonial->show_location)<p class="mt-3">{{ $testimonial->location }}</p>
@endif
@if($testimonial->rating!==null)<p class="mt-3" aria-label="Rated {{ $testimonial->rating }} out of 5">{{ $testimonial->rating }} / 5</p>
@endif
<div class="flex flex-wrap gap-5 mt-6">
@if($testimonial->portfolio)<a class="link-underline" href="{{ route('portfolio.show',$testimonial->portfolio->slug) }}">{{ $testimonial->portfolio->title }}</a>
@endif
@if($testimonial->story)<a class="link-underline" href="{{ route('stories.show',$testimonial->story->slug) }}">{{ $testimonial->story->title }}</a>
@endif
@if($testimonial->service)<a class="link-underline" href="{{ $testimonial->service->publicUrl() }}">{{ $testimonial->service->name }}</a>
@endif
@if($testimonial->package)<a class="link-underline" href="{{ $testimonial->package->publicUrl() }}">{{ $testimonial->package->name }}</a>
@endif
</div>
</figcaption>
</figure>
