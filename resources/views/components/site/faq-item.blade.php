@props(['faq'])
<details class="faq-item border-t border-border py-6" id="faq-{{ $faq->public_key }}">
<summary class="cursor-pointer"><span class="eyebrow block mb-3">{{ $faq->category?->name }}</span><span class="faq-question font-display text-2xl">{{ $faq->question }}</span></summary>
@if($faq->answer_version===1)
<div class="faq-answer editorial-copy mt-6">{!! $faq->answerHtml() !!}</div>
@else
<p class="editorial-copy mt-6">This answer uses a newer format and is preserved until the editor is upgraded.</p>
@endif
</details>
