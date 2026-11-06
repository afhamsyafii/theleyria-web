<footer class="bg-ink text-ivory">
<div class="editorial-wrap section-space">
    <div class="grid gap-12 md:grid-cols-2">
<div>
<p class="font-display text-3xl uppercase tracking-widest">The <em>Leyria</em>
</p>
<p class="mt-5 max-w-sm text-ivory-70">Wedding photography & cinematic films.<br>Kluang, Johor · Malaysia & Singapore</p>
</div>
    <nav aria-label="Footer" class="grid grid-cols-2 gap-4">
    @foreach (['about' => 'About', 'portfolio' => 'Portfolio', 'stories' => 'Wedding Stories', 'services' => 'Services', 'packages' => 'Packages', 'experience' => 'Experience', 'journal' => 'Journal', 'faq' => 'FAQ', 'contact' => 'Contact'] as $route => $label)
        <a class="link-underline w-fit" href="{{ route($route) }}">{{ $label }}</a>
    @endforeach
    </nav>
</div>
<p class="mt-14 border-t border-ivory-20 pt-7 text-xs tracking-widest">© {{ date('Y') }} THELEYRIA</p>
</div>
</footer>
