@props(['block','media','relations','preview'=>false,'start'=>0])
@php($data=$block->data)
@if($block->schema_version!==1)
@if($preview)<p class="editorial-copy">A newer block is preserved but cannot be rendered by this version.</p>@endif
@elseif($block->type==='rich_text')
<section class="story-text editorial-copy journal-rich {{ ($data['alignment']??'left')==='center'?'text-center mx-auto':'' }}">
@if(!empty($data['heading']))<h2 class="editorial-heading mb-6">{{ $data['heading'] }}</h2>@endif
{!! app(App\Services\SafeEditorialText::class)->compile($data['markdown'],App\Services\JournalBlockSchema::PATHS)['html'] !!}
</section>
@elseif($block->type==='list')
<section class="story-text editorial-copy journal-rich">
@if(!empty($data['heading']))<h2 class="editorial-heading mb-6">{{ $data['heading'] }}</h2>@endif
@if($data['style']==='numbered')<ol>@foreach($data['items'] as $item)<li>{{ $item }}</li>@endforeach</ol>
@else<ul>@foreach($data['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>@endif
</section>
@elseif($block->type==='link')
@php($relation=$relations->firstWhere('slot','block-'.$block->position))
@if($relation?->target())<p class="story-text editorial-copy"><a class="link-underline" href="{{ $relation->targetUrl() }}">{{ $data['label'] }}</a></p>@endif
@else
<x-site.story-block :block="$block" :media="$media" :preview="$preview" :start="$start" />
@endif
