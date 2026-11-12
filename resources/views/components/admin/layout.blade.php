@props(['title'])
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow">
        <title>{{ $title }} · TheLeyria Studio</title>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="studio-admin">
        <a class="admin-skip" href="#admin-main">Skip to content</a>
        <header class="admin-top">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">TheLeyria <span>Studio</span>
            </a>
            <div class="admin-account">
                <span>{{ auth()->user()->name }} · {{ auth()->user()->admin_role }}</span>
                @can('manage-communications')
                <a href="{{ route('admin.communications.notifications') }}"><i class="fa-regular fa-bell"></i> ({{ app(App\Services\Communications\StaffNotifications::class)->visible(auth()->user())->whereNull('read_at')->count() }})</a>
                @endcan
                <a href="{{ route('profile.edit') }}"><i class="fa-regular fa-user"></i></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button><i class="fa-solid fa-right-from-bracket"></i></button>
                </form>
            </div>
        </header>
        <div class="admin-shell">
            <nav aria-label="Studio navigation" class="admin-nav">
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Overview</a>
                @can('manage-business')
                <a href="{{ route('admin.enquiries') }}" @if(request()->routeIs('admin.enquiries*')) aria-current="page" @endif>Wedding enquiries</a>
                <a href="{{ route('admin.calendar') }}" @if(request()->routeIs('admin.calendar*')) aria-current="page" @endif>Availability calendar</a>
                @endcan
                @can('manage-communications')
                <a href="{{ route('admin.communications.index') }}" @if(request()->routeIs('admin.communications.*')) aria-current="page" @endif>Communications</a>
                @elsecan('manage-email-templates')
                <a href="{{ route('admin.communications.templates') }}">Email templates</a>
                @endcan
                @can('manage-site-content')
                <a href="{{ route('admin.website-content.index') }}" @if(request()->routeIs('admin.website-content.*')) aria-current="page" @endif>Website Content</a>
                @endcan
                @can('manage-site-settings')
                <a href="{{ route('admin.website-settings.index') }}" @if(request()->routeIs('admin.website-settings.*')) aria-current="page" @endif>Website Settings</a>
                @endcan
                @can('manage-journal')
                <a href="{{ route('admin.journal.index') }}" @if(request()->routeIs('admin.journal.*')) aria-current="page" @endif>Journal</a>
                @endcan
                @can('manage-community')
                <a href="{{ route('admin.testimonials.index') }}" @if(request()->routeIs('admin.testimonials.*')) aria-current="page" @endif>Testimonials</a>
                <a href="{{ route('admin.faqs.index') }}" @if(request()->routeIs('admin.faqs.*','admin.faq-categories.*')) aria-current="page" @endif>FAQs</a>
                @endcan
                @can('manage-offerings')
                <a href="{{ route('admin.offerings.index','service') }}" @if(request()->is('admin/catalog/service*')) aria-current="page" @endif>Services</a>
                <a href="{{ route('admin.offerings.index','package') }}" @if(request()->is('admin/catalog/package*')) aria-current="page" @endif>Packages</a>
                @endcan
                @can('publish-offerings')<a href="{{ route('admin.addons.index') }}" @if(request()->routeIs('admin.addons.*')) aria-current="page" @endif>Add-ons</a>@endcan
                @can('manage-stories')<a href="{{ route('admin.stories.index') }}" @if(request()->routeIs('admin.stories*')) aria-current="page" @endif>Wedding Stories</a>@endcan
                @can('manage-portfolio')<a href="{{ route('admin.portfolio.index') }}" @if(request()->routeIs('admin.portfolio*')) aria-current="page" @endif>Portfolio</a>@endcan
                @can('manage-media')<a href="{{ route('admin.media.index') }}" @if(request()->routeIs('admin.media.*')) aria-current="page" @endif>Media library</a>@endcan<a href="/">View public website</a>
                <p>Photography &amp; cinematic films<br>Kluang, Johor</p>
            </nav>
            <main id="admin-main" tabindex="-1">
                <p class="eyebrow">TheLeyria administration</p>
                <h1>{{ $title }}</h1>
                @if(session('status'))
                <p role="status" class="admin-notice">{{ session('status') }}</p>
                @endif @if($errors->any())
                <div role="alert" class="admin-errors" id="form-errors" tabindex="-1">
                    <h2>Please check the following</h2>
                    <ul>@foreach($errors->all() as $message)
                        <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif 
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
