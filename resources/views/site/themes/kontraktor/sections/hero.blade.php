@php($title = preg_replace('/\*(.+?)\*/', '<em>$1</em>', e($d['title'])))
@php($photo = $site->image($d['image']))
@php($badges = array_values(array_filter($d['badges'] ?? [], fn ($b) => ($b['value'] ?? '') !== '' || ($b['label'] ?? '') !== '')))
{{-- The project photo fills the section under a dark shade and the blueprint grid; the optional
     key numbers sit in a glass card under the buttons. --}}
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
        @if ($badges)
            <dl class="kontraktor-card kontraktor-stats mt-12" style="--n: {{ count($badges) }}">
                @foreach ($badges as $b)
                    <div class="kontraktor-stat">
                        <dt class="kontraktor-card-num">{{ $b['value'] ?? '' }}</dt>
                        <dd class="mt-2 text-sm leading-snug text-white/90">{{ $b['label'] ?? '' }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
