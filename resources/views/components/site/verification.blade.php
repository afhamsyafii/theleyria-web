@php($token=app(App\Services\SiteContent::class)->values()['google_verification']??null)
@if($token)<meta name="google-site-verification" content="{{ $token }}">@endif
