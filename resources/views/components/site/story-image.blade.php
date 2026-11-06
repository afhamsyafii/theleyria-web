@props(['image','caption'=>null,'index'=>0,'preview'=>false,'sizes'=>'(max-width:768px) 100vw, 50vw'])
@if($image)<figure class="story-photograph">
<button type="button" class="block w-full overflow-hidden" @click="open({{ $index }},$el)" aria-label="Enlarge photograph: {{ $image->alt_text }}">
<img class="gallery-photo" style="aspect-ratio: auto {{ $image->width }} / {{ $image->height }}" src="{{ $image->editorialUrl('large',$preview) }}" srcset="{{ $image->editorialSrcset($preview) }}" sizes="{{ $sizes }}" data-full="{{ $image->editorialUrl('full',$preview) }}" width="{{ $image->width }}" height="{{ $image->height }}" alt="{{ $image->alt_text }}" loading="lazy">
</button>@if($caption)<figcaption class="editorial-copy mt-4">{{ $caption }}</figcaption>@endif</figure>@elseif($preview)<p class="editorial-copy">A photograph is unavailable in this private preview.</p>@endif
