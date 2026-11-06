@props(['item','history','kind'])
@if($item->exists)
<details class="admin-card mt-8"><summary>Content audit history</summary>
@foreach($history as $event)<p class="admin-row">{{ str_replace(['.','_'],' ',$event->action) }} · {{ $event->actor?->name??'Former staff / server' }}<br><small>{{ $event->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y H:i') }} MYT</small></p>
@endforeach
</details>
@can('publish-community')
<form method="post" class="mt-8" action="{{ route('admin.'.$kind.'.destroy',$item) }}" onsubmit="return confirm('Delete this record? Referenced photographs remain in the library.')">
@csrf
@method('delete')
<input name="version" type="hidden" value="{{ $item->version }}"><button class="admin-button secondary">Delete {{ $kind==='faqs'?'FAQ':'testimonial' }}</button>
</form>
@endcan
@endif
