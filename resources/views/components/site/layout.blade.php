@props(['title', 'description', 'canonical'=>null, 'socialImage'=>null, 'noindex'=>false, 'structuredData'=>null, 'socialType'=>'website'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | TheLeyria</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical ?: url()->current() }}">
    <meta property="og:title" content="{{ $title }} | TheLeyria">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="{{ $socialType }}">
    <meta property="og:url" content="{{ $canonical ?: url()->current() }}">
    @if($socialImage)<meta property="og:image" content="{{ $socialImage }}">@endif
    @if($noindex)<meta name="robots" content="noindex,nofollow">@endif
    @if($structuredData)<script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES) !!}</script>@endif
    <link rel="icon" href="{{ asset('img/logo png hitam-01.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=Jost:wght@200;300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-page">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <x-header />
    <main id="main-content" tabindex="-1">{{ $slot }}</main>
    <x-site.footer />
</body>
</html>
