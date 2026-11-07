
<header
    id="header"
    class="fixed top-0 left-0 right-0 z-50 border-b border-gray-900/15 backdrop-blur-md  bg-transparent transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
>
  <nav aria-label="Global" class="mx-auto flex max-w-7xl items-center justify-between p-4 lg:px-8 gap-x-64">
    <div class="hidden lg:flex lg:flex-1 justify-between">
      <a href="/" class="header-nav-link relative text-[0.68rem] uppercase tracking-[0.22em] text-white/75 transition-colors duration-500 hover:text-white">Homepage</a>
      <a href="/about" class="header-nav-link relative text-[0.68rem] uppercase tracking-[0.22em] text-white/75 transition-colors duration-500 hover:text-white">About</a>
      <a href="/services" class="header-nav-link relative text-[0.68rem] uppercase tracking-[0.22em] text-white/75 transition-colors duration-500 hover:text-white">Services</a>

    </div>
    
    <div class="flex-shrink-0">
        <a href="/" class="block">
            <span class="sr-only">{{ app(App\Services\SiteContent::class)->setting('business_name','TheLeyria') }}</span>
            <img
                src="{{ app(App\Services\SiteContent::class)->brandAsset('logo_dark_id',app(App\Services\SiteContent::class)->brandAsset('logo_id',asset('img/logo png hitam-01.png'))) }}"
                id="header-logo"
                alt="{{ app(App\Services\SiteContent::class)->setting('business_name','TheLeyria') }}"
                class="h-8 sm:h-8 m-2 w-auto object-contain"
            />
        </a>
    </div>
    <div class="flex lg:hidden">
      <button type="button" command="show-modal" commandfor="mobile-menu" class="-m-2.5 inline-flex items-center justify-center rounded-md p-2.5 text-gray-400">
        <span class="sr-only">Open main menu</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6">
          <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
    </div>
    <div class="hidden lg:flex lg:flex-1 justify-between">
      <a href="/stories" class="header-nav-link relative text-[0.68rem] uppercase tracking-[0.22em] text-white/75 transition-colors duration-500 hover:text-white">Story</a>
      <a href="/portfolio" class="header-nav-link relative text-[0.68rem] uppercase tracking-[0.22em] text-white/75 transition-colors duration-500 hover:text-white">Portfolio</a>
      <a href="/contact" class="header-nav-link relative text-[0.68rem] uppercase tracking-[0.22em] text-white/75 transition-colors duration-500 hover:text-white">Contact</a>
    </div>
  </nav>
  <el-dialog>
    <dialog id="mobile-menu" class="backdrop:bg-transparent lg:hidden ">
      <div tabindex="0" class="fixed inset-0 focus:outline-none">
        <el-dialog-panel class="fixed inset-y-0 right-0 z-50 w-full overflow-y-auto bg-white p-6 sm:max-w-sm sm:ring-1 sm:ring-gray-100/10">
          <div class="flex items-center justify-between">
            <a href="/" class="-m-1.5 p-1.5">
              <span class="sr-only">{{ app(App\Services\SiteContent::class)->setting('business_name','Theleyria') }}</span>
              <img src="{{ app(App\Services\SiteContent::class)->brandAsset('logo_dark_id',app(App\Services\SiteContent::class)->brandAsset('logo_id',asset('img/logo png hitam-01.png'))) }}" alt="" class="h-8 w-auto" />
            </a>
            <button type="button" command="close" commandfor="mobile-menu" class="-m-2.5 rounded-md p-2.5 text-gray-400">
              <span class="sr-only">Close menu</span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6">
                <path d="M6 18 18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
          </div>
          <div class="mt-6 flow-root">
            <div class="-my-6 divide-y divide-white/10">
              <div class="space-y-2 py-6">
@foreach(["packages" => "Packages", "experience" => "Experience", "faq" => "FAQ"] as $route => $label)<a href="{{ route($route) }}" class="-mx-3 block px-3 py-2 text-xs uppercase text-ink">{{ $label }}</a>@endforeach
                <a href="/" class="-mx-3 block rounded-lg px-3 py-2 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">Homepage</a>
                <a href="/about" class="-mx-3 block rounded-lg px-3 py-2 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">About</a>
                <a href="/services" class="-mx-3 block rounded-lg px-3 py-2 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">Services</a>
                <a href="/stories" class="-mx-3 block rounded-lg px-3 py-2 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">Stories</a>
                <a href="/portfolio" class="-mx-3 block rounded-lg px-3 py-2 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">Portfolio</a>
                <a href="/contact" class="-mx-3 block rounded-lg px-3 py-2 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">Contact</a>
              </div>
              <div class="py-12">
                <a href="/login" class="-mx-3 block rounded-lg px-3 py-2.5 text-xs/6 font-semixsld text-ink uppercase hover:bg-white/5">Log in</a>
              </div>
            </div>
          </div>
        </el-dialog-panel>
      </div>
    </dialog>
  </el-dialog>
</header>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const header = document.getElementById('header');
    const navLinks = document.querySelectorAll('.header-nav-link');
    const menuButton = document.querySelector('[commandfor="mobile-menu"]');

    function updateHeader() {

        const scrolled = window.scrollY > 24;

        if (scrolled) {

            header.classList.remove(
                'border-transparent',
                'bg-transparent'
            );

            header.classList.add(
                'border-gray-200/60',
                'bg-ivory',
                'backdrop-blur-xl',
                'shadow-sm'
            );

            navLinks.forEach(link => {
                link.classList.remove(
                    'text-white/75',
                    'hover:text-white'
                );

                link.classList.add(
                    'text-[#1f1f1f]/70',
                    'hover:text-[#1f1f1f]'
                );
            });

            if (menuButton) {
                menuButton.classList.remove('text-white');
                menuButton.classList.add('text-[#1f1f1f]');
            }

        } else {

            header.classList.remove(
                'border-gray-200/60',
                'bg-ivory',
                'backdrop-blur-xl',
                'shadow-sm'
            );

            header.classList.add(
                'border-transparent',
                'bg-transparent'
            );

            navLinks.forEach(link => {
                link.classList.remove(
                    'text-[#1f1f1f]/70',
                    'hover:text-[#1f1f1f]'
                );

                link.classList.add(
                    'text-white/75',
                    'hover:text-white'
                );
            });

            if (menuButton) {
                menuButton.classList.remove('text-[#1f1f1f]');
                menuButton.classList.add('text-white');
            }
        }
    }

    window.addEventListener('scroll', updateHeader, { passive: true });

    updateHeader();
});
</script>