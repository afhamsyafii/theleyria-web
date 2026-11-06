<x-site.layout title="The Experience" description="A conversation, a celebration, and memories to return to.">
<x-site.hero eyebrow="From first hello to final gallery" title="An unhurried journey." intro="A conversation, a celebration, and memories to return to." />
<section class="editorial-wrap section-space">
<p class="editorial-copy mb-12">A guide to the journey we can plan together. Your exact workflow, booking requirements and delivery schedule will be confirmed personally.</p>
<ol>@foreach(['Discover' => 'Explore our approach and think about what you want to remember.', 'Enquire' => 'Share your date, venue, traditions and priorities.', 'Connect' => 'Discuss your celebration and the coverage you are considering.', 'Confirm' => 'Review availability, your proposal and the booking requirements.', 'Prepare' => 'Talk through your timeline, important people and meaningful details.', 'Celebrate' => 'Be with your people. Make room for the moments as they unfold.', 'Curate' => 'Your photographs and film are edited with care and intention.', 'Remember' => 'Receive your gallery or film in the format and timeframe agreed in your proposal.'] as $heading => $copy)<li class="editorial-split border-t border-border py-9">
<h2 class="text-3xl">
<span class="eyebrow mr-6">0{{ $loop->iteration }}</span>{{ $heading }}</h2>
<p class="editorial-copy">{{ $copy }}</p>
</li>@endforeach</ol>
</section>
<x-site.cta />
</x-site.layout>
