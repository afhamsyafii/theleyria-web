@php($site=app(App\Services\SiteContent::class))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $site->seo('seo_title',$title??null)??'Default Title' }}</title>

    <meta name="description" content="{{ $site->seo('seo_description',$description??null)??'TheLeyria' }}">
    <meta name="keywords" content="{{ $keywords ?? 'TheLeyria' }}">
    <meta name="author" content="Afham Syafii">

    <!-- Favicon -->
    <link rel="icon" href="{{ $site->brandAsset('favicon_id',asset('img/logo png hitam-01.png')) }}" type="{{ $site->brandAsset('favicon_id')?'image/webp':'image/png' }}">
    <link rel="shortcut icon" href="{{ $site->brandAsset('favicon_id',asset('img/logo png hitam-01.png')) }}" type="{{ $site->brandAsset('favicon_id')?'image/webp':'image/x-icon' }}">
    <link rel="apple-touch-icon" href="{{ $site->brandAsset('favicon_id',asset('img/logo png hitam-01.png')) }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Raleway:300,300i,400,400i,500,500i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Source+Sans+Pro:ital,wght@0,300;0,400;0,600;0,700;1,300;1,400;1,600;1,700&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=Jost:wght@200;300;400;500;600&display=swap" rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link rel="stylesheet" href="https://unpkg.com/lenis@1.3.23/dist/lenis.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="{{ asset('vendor/aos/aos.css') }}" rel="stylesheet">    
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/quill/quill.snow.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/quill/quill.bubble.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/remixicon/remixicon.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/simple-datatables/style.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <!-- Template Main CSS File -->
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

<link rel="canonical" href="{{ url('/') }}">
@if($site->socialImage())<meta property="og:image" content="{{ $site->socialImage() }}">@endif
<meta property="og:title" content="{{ $site->seo('seo_title',$title??null)??'Default Title' }}">
<meta property="og:description" content="{{ $site->seo('seo_description',$description??null)??'TheLeyria' }}">
@if($site->isPreview()||!empty($site->values()['noindex']))<meta name="robots" content="noindex,nofollow">@endif
<x-site.verification />
</head>
<body>
    
    <script src="https://cdn.tiny.cloud/1/0z7ubce690vekkaf38u1wh5dacg5jv12l8r4uwfgm5l9oq9d/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
    <script src="https://unpkg.com/lenis@1.3.23/dist/lenis.min.js"></script> 
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>

    @if($site->isPreview())<p role="status">Private website content preview · Not a publication link.</p>@endif
    {{ $slot}}


<x-site.tracking-consent />
</body>
</html>