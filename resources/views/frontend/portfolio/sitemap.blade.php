
@php echo '<?xml version="1.0" encoding="UTF-8"?>'; @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach(['','about','portfolio','stories','services','packages','experience','faq','contact'] as $path)<url>
<loc>{{ url('/'.$path) }}</loc>
</url>
@endforeach @foreach($collections as $collection)<url>
<loc>{{ route('portfolio.show',$collection->slug) }}</loc>
<lastmod>{{ $collection->updated_at->toAtomString() }}</lastmod>
</url>
@endforeach
@foreach($stories as $story)<url><loc>{{ route('stories.show',$story->slug) }}</loc><lastmod>{{ $story->updated_at->toAtomString() }}</lastmod></url>
@endforeach
@foreach($offerings as $offering)<url><loc>{{ $offering->publicUrl() }}</loc><lastmod>{{ $offering->updated_at->toAtomString() }}</lastmod></url>
@endforeach
<url><loc>{{ route('journal') }}</loc></url>
@foreach($articles as $article)
<url><loc>{{ $article->publicUrl() }}</loc><lastmod>{{ $article->updated_at->toAtomString() }}</lastmod></url>
@endforeach
@foreach(app(App\Services\SiteContent::class)->legalPages() as $legal)
<url><loc>{{ url(config('website-content.'.$legal->key.'.path')) }}</loc><lastmod>{{ $legal->publishedRevision->updated_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
