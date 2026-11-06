@props(['block','media','preview'=>false,'start'=>0])
@php($data=$block->data)
@if($block->schema_version!==1)@if($preview)<p class="editorial-copy">A newer editorial block is preserved but cannot be rendered by this version.</p>@endif
@elseif($block->type==='text')<section class="story-text editorial-copy {{ ($data['alignment']??'left')==='center'?'text-center mx-auto':'' }}">@if(!empty($data['heading']))<h2 class="editorial-heading mb-6">{{ $data['heading'] }}</h2>@endif @if(!empty($data['subheading']))<p class="eyebrow mb-6">{{ $data['subheading'] }}</p>@endif @foreach(preg_split('/\R\s*\R/',$data['text']??'') as $paragraph)<p class="mb-6 whitespace-pre-line">{{ $paragraph }}</p>@endforeach @if(!empty($data['quote']))<blockquote class="story-quote">{{ $data['quote'] }}</blockquote>@endif</section>
@elseif(in_array($block->type,['image','pair','triple','gallery']))<section class="story-composition composition-{{ $block->type }} {{ ($data['layout']??'')==='asymmetric'?'composition-asymmetric':'' }}">@foreach($data['images']??[] as $image)<x-site.story-image :image="$media->get($image['media_id'])" :caption="$image['caption']??null" :preview="$preview" :index="$start+$loop->index" :sizes="$block->type==='image'?'100vw':($block->type==='triple'?'(max-width:768px) 100vw, 33vw':'(max-width:768px) 100vw, 50vw')" />@endforeach</section>
@elseif($block->type==='image_text')<section class="story-composition composition-image-text {{ ($data['layout']??'')==='image_right'?'image-right':'' }}">
<div>@foreach($data['images']??[] as $image)<x-site.story-image :image="$media->get($image['media_id'])" :caption="$image['caption']??null" :preview="$preview" :index="$start+$loop->index" />@endforeach</div>
<div class="editorial-copy {{ ($data['alignment']??'left')==='center'?'text-center':'' }}">@if(!empty($data['heading']))<h2 class="editorial-heading mb-6">{{ $data['heading'] }}</h2>@endif @if(!empty($data['subheading']))<p class="eyebrow mb-6">{{ $data['subheading'] }}</p>@endif @foreach(preg_split('/\R\s*\R/',$data['text']??'') as $paragraph)<p class="mb-6 whitespace-pre-line">{{ $paragraph }}</p>@endforeach @if(!empty($data['quote']))<blockquote class="story-quote">{{ $data['quote'] }}</blockquote>@endif @if(!empty($data['cta_path'])&&!empty($data['cta_label']))<a class="editorial-button mt-6" href="{{ $data['cta_path'] }}">{{ $data['cta_label'] }}</a>@endif</div>
</section>
@elseif($block->type==='video')<x-site.story-film :url="$data['video_url']" :poster="!empty($data['poster_id'])?$media->get($data['poster_id']):null" :caption="$data['caption']??null" :preview="$preview" />
@elseif($block->type==='quote')<figure class="story-highlight">
<blockquote class="story-quote">{{ $data['quote'] }}</blockquote>@if(!empty($data['attribution']))<figcaption class="eyebrow mt-6">{{ $data['attribution'] }}</figcaption>@endif</figure>
@elseif($block->type==='divider')<div class="story-divider spacing-{{ $data['spacing'] }}" aria-hidden="true">
<hr>
</div>
@endif
