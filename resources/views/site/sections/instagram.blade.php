{{-- Instagram's own profile embed: the header and latest posts, refreshed by Instagram itself. --}}
@php($profile = $d['profile_url'] ?: $site->get('social_instagram'))
@php($username = preg_match('#instagram\.com/([A-Za-z0-9._]+)#', (string) $profile, $m) && ! in_array(strtolower($m[1]), ['p', 'reel', 'reels', 'explore', 'stories'], true) ? $m[1] : null)
@if ($username)
    <section id="{{ $sectionId }}" class="sec">
        <div class="site-container">
            @if ($d['title'] || $d['subtitle'])
                <div class="sec-head">
                    @if ($d['title'])<h2 class="sec-title">{{ $d['title'] }}</h2>@endif
                    @if ($d['subtitle'])<p class="sec-sub">{{ $d['subtitle'] }}</p>@endif
                </div>
            @endif
            <div class="mx-auto flex max-w-sm flex-col items-center gap-6">
                <blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/{{ $username }}/?utm_source=ig_embed&amp;utm_campaign=loading" data-instgrm-version="14" style="width: 100%; min-width: 280px; margin: 0; border: 0">
                    <a href="https://www.instagram.com/{{ $username }}/" target="_blank" rel="noopener">Lihat &#64;{{ $username }} di Instagram</a>
                </blockquote>
                <a href="https://www.instagram.com/{{ $username }}/" target="_blank" rel="noopener" class="btn">Ikuti &#64;{{ $username }}</a>
            </div>
        </div>
    </section>
    @once
        <script async src="https://www.instagram.com/embed.js"></script>
    @endonce
@endif
