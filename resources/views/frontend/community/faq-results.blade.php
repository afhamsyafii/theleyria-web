<div id="faq-list">
@forelse($faqs as $faq)
<x-site.faq-item :faq="$faq" />
@empty
@if($search!=='' || $category!=='')
<p class="mt-8 editorial-copy" role="status">No matching questions. Try another phrase or <a class="underline" href="{{ route('contact') }}">ask us directly</a>.</p>
@else
<div class="editorial-copy"><h2 class="editorial-heading">Answers are being prepared.</h2><p class="mt-6">We’re preparing answers to the questions you may be holding. <a class="underline" href="{{ route('contact') }}">Ask us about your celebration</a>.</p></div>
@endif
@endforelse
</div>
@if($faqs->hasPages())<div class="mt-12" data-faq-pagination>{{ $faqs->links() }}</div>
@endif
