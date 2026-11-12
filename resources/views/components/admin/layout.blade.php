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
                @php($unread=app(App\Services\Communications\StaffNotifications::class)->visible(auth()->user())->whereNull('read_at')->count())
                <a href="{{ route('admin.communications.notifications') }}" aria-label="Notifications · {{ $unread }} unread"><i aria-hidden="true" class="fa-regular fa-bell"></i> ({{ $unread }})</a>
                @endcan
                <a href="{{ route('profile.edit') }}" aria-label="Your profile"><i class="fa-regular fa-user"></i></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button aria-label="Log out"><i aria-hidden="true" class="fa-solid fa-right-from-bracket"></i></button>
                </form>
            </div>
        </header>
        <div class="admin-shell">
            <x-admin.navigation />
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
