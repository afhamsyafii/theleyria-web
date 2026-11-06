<x-site.layout :title="$kind==='service'?'Services':'Wedding Packages'" :description="$kind==='service'?'Explore our wedding photography and cinematic storytelling.':'A personal quotation for a celebration that is uniquely yours.'">
<x-site.hero :eyebrow="$kind==='service'?'Photography & film':'The collections'" :title="$kind==='service'?'For every feeling.':'Considered around you.'" :intro="$kind==='service'?'Explore our wedding photography and cinematic storytelling.':'A personal quotation for a celebration that is uniquely yours.'" />
<section class="editorial-wrap section-space">
<nav class="flex flex-wrap gap-3 mb-12" aria-label="Filter {{ $kind }}s">
<a class="gallery-filter" href="{{ route($kind.'s') }}" @if(!request('category')) aria-current="page" @endif>All {{ $kind==='package'?'collections':'services' }}</a>
@foreach($categories as $category)<a class="gallery-filter" href="{{ route($kind.'s',['category'=>$category->slug]) }}" @if(request('category')===$category->slug) aria-current="page" @endif>{{ $category->name }}</a>
@endforeach
</nav>
@if($kind==='package' && $items->isNotEmpty())<form method="get" action="{{ route('packages') }}" class="offering-compare-form" aria-label="Compare packages">
@if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">
@endif
<p class="editorial-copy mb-6">Choose two or three collections to compare their published coverage. Final arrangements are confirmed in your written quotation.</p>
<div class="flex flex-wrap gap-6 mb-8">
@foreach($items as $item)<label class="flex gap-3 items-center"><input type="checkbox" name="compare[]" value="{{ $item->id }}" @checked(in_array($item->id,(array)request('compare',[])))>{{ $item->name }}</label>
@endforeach</div>
<button class="editorial-button mb-12">Compare selected collections</button>
</form>
@endif
<div class="gallery-grid">
@forelse($items as $item)<x-site.offering-card :offering="$item" />
@empty<div class="editorial-copy"><h2 class="editorial-heading">{{ $kind==='package'?'Your collection, considered personally.':'Our services, thoughtfully prepared.' }}</h2><p class="mt-6">No published {{ $kind==='package'?'collections':'services' }} {{ request('category')?'match this category':'are available yet' }}. Talk to the studio about the coverage you are considering; approved offerings will appear here when published.</p><a class="editorial-button mt-8" href="{{ route('contact') }}">Request your quotation</a></div>
@endforelse
</div>
<div class="mt-12">{{ $items->links() }}</div>
@if($comparison->isNotEmpty())
<section class="mt-20" aria-labelledby="comparison-title" id="comparison"><h2 class="editorial-heading mb-12" id="comparison-title">Room for what matters.</h2>
<div class="offering-comparison">
@foreach($comparison as $item)<article class="border-t border-border pt-8"><h3 class="text-3xl">{{ $item->name }}</h3>
@if($item->priceLabel())<p class="offering-price mt-6">{{ $item->priceLabel() }}</p>
@endif
<dl class="offering-details mt-6">
@if($item->coverage_duration)<dt>Coverage</dt><dd>{{ $item->coverage_duration }}</dd>
@endif
@if($item->photographer_count!==null)<dt>Photographers</dt><dd>{{ $item->photographer_count }}</dd>
@endif
@if($item->cinematographer_count!==null)<dt>Cinematographers</dt><dd>{{ $item->cinematographer_count }}</dd>
@endif
</dl>
@foreach(['inclusions','deliverables','exclusions'] as $group)
@if($item->items($group)->isNotEmpty())<h4 class="eyebrow mt-8">{{ ucfirst($group) }}</h4><ul class="editorial-copy mt-4 space-y-3">
@foreach($item->items($group) as $label)<li>{{ $label }}</li>
@endforeach</ul>
@endif
@endforeach
<a class="link-underline inline-block mt-8" href="{{ route('contact',['package_id'=>$item->id]) }}">Request quotation</a>
</article>
@endforeach
</div></section>
@endif
@if($kind==='package')<p class="editorial-copy mt-16">Questions about your celebration? <a class="link-underline" href="{{ route('faq') }}">Read our FAQ</a> or discuss the details personally with the studio.</p>
@endif
</section>
<x-site.cta />
</x-site.layout>
