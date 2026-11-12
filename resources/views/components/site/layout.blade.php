@props(['title', 'description', 'canonical'=>null, 'socialImage'=>null, 'noindex'=>false, 'structuredData'=>null, 'socialType'=>'website'])
@php
$site=app(App\Services\SiteContent::class);
if (!$canonical && request()->routeIs('portfolio','stories','services','packages') && request()->integer('page') > 1) {
    $canonical = url()->current().'?'.http_build_query(['page'=>request()->integer('page')]);
}
$title=$site->seo('seo_title',$title);$description=$site->seo('seo_description',$description);
$socialImage=$site->socialImage($socialImage);$noindex=$noindex||$site->isPreview()||!empty($site->values()['noindex']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ $site->setting('business_name') }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical ?: url()->current() }}">
    <meta property="og:title" content="{{ $title }} | {{ $site->setting('business_name') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="{{ $socialType }}">
    <meta property="og:url" content="{{ $canonical ?: url()->current() }}">
    @if($socialImage)<meta property="og:image" content="{{ $socialImage }}">@endif
    @if($noindex)<meta name="robots" content="noindex,nofollow">@endif
    @if($structuredData)<script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES) !!}</script>@endif
    <link rel="icon" href="{{ $site->brandAsset('favicon_id',asset('img/logo png hitam-01.png')) }}">
    <link rel="stylesheet" href="https://unpkg.com/lenis@1.3.23/dist/lenis.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=Jost:wght@200;300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<x-site.verification />
</head>
<body class="public-page">
@if($site->isPreview())<p class="collection-preview" role="status">Private website content preview · Not a publication link.</p>@endif
    <a class="skip-link" href="#main-content">Skip to content</a>
    <x-header />
    <main id="main-content" tabindex="-1">{{ $slot }}</main>
    <x-site.footer />
    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
    <script src="https://unpkg.com/lenis@1.3.23/dist/lenis.min.js"></script> 
<x-site.tracking-consent />
</body>
</html>
