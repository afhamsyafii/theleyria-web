<nav aria-label="Studio navigation" class="admin-nav">
    @foreach(app(App\Services\AdminNavigation::class)->groups() as $group)
    @php($key='theleyria.admin.nav.v1.'.auth()->id().'.'.$group['id'])
    <details class="admin-nav-group" data-nav-group="{{ $group['id'] }}" @if($group['active'])open @endif
        x-data="{expanded:{{ $group['active']?'true':'false' }},init(){try{this.expanded=this.expanded||sessionStorage.getItem({{ Illuminate\Support\Js::from($key) }})==='true'}catch{}this.$watch('expanded',value=>{try{sessionStorage.setItem({{ Illuminate\Support\Js::from($key) }},String(value))}catch{}})}}"
        :open="expanded" @toggle="expanded=$el.open">
        <summary :aria-expanded="String(expanded)" aria-controls="admin-nav-{{ $group['id'] }}">{{ $group['label'] }}</summary>
        <div id="admin-nav-{{ $group['id'] }}">
        @foreach($group['items'] as $item)
        <a data-nav-item="{{ $item['id'] }}" href="{{ $item['url'] }}" @if($item['active'])aria-current="page" @endif>{{ $item['label'] }}</a>
        @endforeach
        </div>
    </details>
    @endforeach
    <a href="/">View public website</a>
    <p>Photography &amp; cinematic films<br>Kluang, Johor</p>
</nav>
