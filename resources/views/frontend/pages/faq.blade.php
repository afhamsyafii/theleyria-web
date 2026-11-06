<x-site.layout title="Frequently Asked Questions" description="Planning, collections and booking questions for TheLeyria.">
<x-site.hero eyebrow="A few things to know" title="Before we begin." intro="Thoughtful answers to the questions you may be holding." />
<section class="editorial-wrap section-space" x-data="{ search: '' }">
<label for="faq-search" class="eyebrow">Find an answer</label>
<input id="faq-search" class="editorial-input mt-4 mb-10" type="search" placeholder="Search questions or categories" x-model="search">
<div id="faq-list">@foreach(config('public-site.faqs') as $faq)<details class="faq-item border-t border-border py-6" x-show="{{ Illuminate\Support\Js::from(strtolower(implode(' ', $faq))) }}.includes(search.toLowerCase())">
<summary class="cursor-pointer">
<span class="eyebrow block mb-3">{{ $faq['category'] }}</span>
<span class="font-display text-2xl">{{ $faq['question'] }}</span>
</summary>
<p class="editorial-copy mt-6">{{ $faq['answer'] }}</p>
</details>@endforeach</div>
<p class="mt-8" x-cloak x-show="search && !{{ Illuminate\Support\Js::from(array_map(fn ($item) => strtolower(implode(' ', $item)), config('public-site.faqs'))) }}.some(item => item.includes(search.toLowerCase()))" role="status">No matching questions. Try another phrase or <a class="underline" href="{{ route('contact') }}">ask us directly</a>.</p>
</section>
<x-site.cta />
</x-site.layout>
