<header class="kontraktor-bar sticky top-0 z-30">
    <div class="site-container flex items-center justify-between gap-6 py-3">
        @include('site.partials.logo', ['imgClass' => 'h-11 sm:h-13 max-w-[220px] sm:max-w-[260px]'])
        <nav class="hidden items-center gap-7 md:flex">
            @include('site.partials.menu', ['class' => 'font-medium'])
            <a href="{{ url('/kontak') }}" class="btn px-5! py-2.5! text-sm whitespace-nowrap">Survei Gratis</a>
        </nav>
        <span class="kontraktor-bar-ink md:hidden">@include('site.partials.mobile-menu', ['full' => true, 'cta' => ['Survei Gratis', url('/kontak')]])</span>
    </div>
</header>
