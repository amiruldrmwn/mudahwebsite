{{-- Project proof (contract signing and handover photos) as a swipeable slideshow; a photo or the
     project's videos open large in a dialog. Videos load only when opened. --}}
@php($slides = array_values(array_filter($d['items'], fn ($i) => $site->image($i['image'] ?? '') || $site->image($i['image2'] ?? ''))))
@if ($slides)
    <section id="{{ $sectionId }}" class="sec">
        <div class="site-container">
            @if ($d['title'] || $d['subtitle'])
                <div class="sec-head">
                    @if ($d['title'])<h2 class="sec-title">{{ $d['title'] }}</h2>@endif
                    @if ($d['subtitle'])<p class="sec-sub">{{ $d['subtitle'] }}</p>@endif
                </div>
            @endif
            <div class="proof" data-proof>
                <div class="proof-track" tabindex="0" aria-label="{{ $d['title'] ?: 'Bukti proyek' }}">
                    @foreach ($slides as $n => $slide)
                        @php($photos = array_values(array_filter([$site->image($slide['image'] ?? ''), $site->image($slide['image2'] ?? '')])))
                        @php($videos = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($slide['videos'] ?? ''))), fn ($v) => preg_match('#^(https?://|/)\S+\.(mp4|webm|mov)(\?\S*)?$#i', $v) === 1)))
                        <article class="proof-slide" aria-roledescription="slide" aria-label="{{ $n + 1 }} dari {{ count($slides) }}">
                            <div class="proof-photos" style="--n: {{ count($photos) }}">
                                @foreach ($photos as $p => $photo)
                                    <button type="button" class="proof-photo" data-photo="{{ $photo }}" aria-label="Perbesar foto {{ $p + 1 }}">
                                        <img src="{{ $photo }}" sizes="(min-width: 768px) 360px, 50vw" alt="{{ $slide['title'] }}{{ $slide['place'] ? ', '.$slide['place'] : '' }} – foto {{ $p + 1 }}" loading="lazy" width="1080" height="1080">
                                    </button>
                                @endforeach
                            </div>
                            <div class="proof-info">
                                <div class="min-w-0">
                                    <h3 class="proof-title">{{ $slide['title'] }}</h3>
                                    @if ($slide['client'] || $slide['place'])<p class="muted text-sm">{{ implode(' · ', array_filter([$slide['client'], $slide['place']])) }}</p>@endif
                                </div>
                                @if ($videos)
                                    <button type="button" class="proof-video-btn" data-videos="{{ json_encode($videos) }}">
                                        <svg viewBox="0 0 24 24" class="size-4" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
                                        Tonton video{{ count($videos) > 1 ? ' ('.count($videos).')' : '' }}
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                @if (count($slides) > 1)
                    <div class="proof-nav">
                        <button type="button" class="proof-arrow" data-dir="-1" aria-label="Sebelumnya"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
                        <span class="proof-count muted text-sm" aria-live="polite"><b>1</b> / {{ count($slides) }}</span>
                        <button type="button" class="proof-arrow" data-dir="1" aria-label="Berikutnya"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
                    </div>
                @endif
                <dialog class="proof-dialog" aria-label="Pratinjau">
                    <button type="button" class="proof-close" aria-label="Tutup"><svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                    <div class="proof-dialog-body"></div>
                </dialog>
            </div>
        </div>
    </section>
    @once
        <script>
            document.querySelectorAll('[data-proof]').forEach((root) => {
                const track = root.querySelector('.proof-track');
                const slides = [...track.children];
                const count = root.querySelector('.proof-count b');
                const dialog = root.querySelector('.proof-dialog');
                const body = dialog.querySelector('.proof-dialog-body');
                const current = () => slides.reduce((best, s, i) => Math.abs(s.offsetLeft - track.scrollLeft - (track.clientWidth - s.clientWidth) / 2) < Math.abs(slides[best].offsetLeft - track.scrollLeft - (track.clientWidth - slides[best].clientWidth) / 2) ? i : best, 0);
                const go = (i) => { const s = slides[(i + slides.length) % slides.length]; track.scrollTo({ left: s.offsetLeft - (track.clientWidth - s.clientWidth) / 2, behavior: 'smooth' }); };
                let busy = false;
                track.addEventListener('scroll', () => { if (count && ! busy) { busy = true; requestAnimationFrame(() => { count.textContent = current() + 1; busy = false; }); } }, { passive: true });
                root.querySelectorAll('.proof-arrow').forEach((b) => b.addEventListener('click', () => { stop(); go(current() + Number(b.dataset.dir)); }));
                track.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); stop(); go(current() + (e.key === 'ArrowRight' ? 1 : -1)); } });

                // Moves on by itself while in view, until the visitor touches it; never with reduced motion.
                let timer = null, seen = false;
                const stop = () => { clearInterval(timer); timer = null; seen = true; };
                if (slides.length > 1 && ! matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
                    new IntersectionObserver(([e]) => { if (seen) return; clearInterval(timer); timer = e.isIntersecting ? setInterval(() => { if (! root.matches(':hover') && ! dialog.open) go(current() + 1); }, 5000) : null; }, { threshold: 0.5 }).observe(root);
                    ['pointerdown', 'wheel', 'touchstart'].forEach((ev) => track.addEventListener(ev, stop, { passive: true }));
                }

                const open = (nodes) => { stop(); body.replaceChildren(...nodes); dialog.showModal(); };
                root.querySelectorAll('.proof-photo').forEach((b) => b.addEventListener('click', () => { const img = new Image(); img.src = b.dataset.photo; img.alt = b.querySelector('img').alt; open([img]); }));
                root.querySelectorAll('.proof-video-btn').forEach((b) => b.addEventListener('click', () => open(JSON.parse(b.dataset.videos).map((src, i) => { const v = document.createElement('video'); v.src = src; v.controls = true; v.playsInline = true; v.preload = 'metadata'; if (i === 0) v.autoplay = true; return v; }))));
                const close = () => { dialog.close(); };
                dialog.querySelector('.proof-close').addEventListener('click', close);
                dialog.addEventListener('click', (e) => { if (e.target === dialog) close(); });
                dialog.addEventListener('close', () => body.replaceChildren());
            });
        </script>
    @endonce
@endif
