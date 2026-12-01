@php($title = preg_replace('/\*(.+?)\*/', '<em>$1</em>', e($d['title'])))
@php($photo = $site->image($d['image']))
@php($badge = ($d['badge_value'] ?? '') !== '' || ($d['badge_label'] ?? '') !== '')
{{-- The project photo fills the section under a dark shade and the blueprint grid; the optional
     card (badge fields) floats on the photo side. --}}
<section id="{{ $sectionId }}" class="kontraktor-hero relative isolate overflow-hidden">
    @if ($photo)
        <img src="{{ $photo }}" alt="" class="kontraktor-hero-photo absolute inset-0 -z-30 size-full object-cover" fetchpriority="high">
    @endif
    <div class="kontraktor-hero-shade absolute inset-0 -z-20 {{ $photo ? '' : 'no-photo' }}"></div>
    <div class="kontraktor-grid absolute inset-0 -z-10"></div>
    <div class="site-container relative py-20 sm:py-28 lg:py-36">
        <div class="max-w-2xl">
            @if ($d['eyebrow'])<span class="kontraktor-tag">{{ $d['eyebrow'] }}</span>@endif
            <h1 class="hero-title mt-6 text-[2.6rem] leading-[1.05] text-white sm:text-6xl lg:text-7xl">{!! $title !!}</h1>
            @if ($d['subtitle'])<p class="mt-7 max-w-xl text-lg leading-relaxed text-slate-200/90">{{ $d['subtitle'] }}</p>@endif
            @include('site.partials.hero-buttons', ['primary' => 'kontraktor-cta', 'secondary' => 'kontraktor-ghost'])
        </div>
        @if ($badge)
            <div class="kontraktor-card mt-12 lg:absolute lg:right-6 lg:bottom-24 lg:mt-0">
                @if (($d['badge_value'] ?? '') !== '')<span class="kontraktor-card-num">{{ $d['badge_value'] }}</span>@endif
                <strong class="block max-w-44 text-sm leading-snug text-white">{{ $d['badge_label'] ?? '' }}</strong>
            </div>
        @endif
    </div>
    <div class="kontraktor-hero-rule absolute inset-x-0 bottom-0 h-1"></div>
</section>
