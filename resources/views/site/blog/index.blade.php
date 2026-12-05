@extends('site.layout')

@push('head')
    <link rel="alternate" type="application/rss+xml" title="{{ $blogTitle }} | {{ $site->get('site_name') }}" href="{{ route('blog.feed') }}">
    @if ($posts->currentPage() > 1 || $category !== '' || $search !== '')
        <meta name="robots" content="noindex, follow">
    @endif
@endpush

@section('content')
    @includeFirst(["site.themes.{$theme}.sections.page_header", 'site.sections.page_header'], [
        'd' => ['title' => $category !== '' ? $category : $blogTitle, 'subtitle' => match (true) {
            $search !== '' => 'Hasil pencarian "'.$search.'"'.($category !== '' ? ' dalam kategori '.$category : '').'.',
            $category !== '' => 'Tulisan dalam kategori '.$category.'.',
            default => 'Kabar, kegiatan, dan tulisan terbaru dari '.$site->get('site_name').'.',
        }, 'image' => ''],
        'sectionId' => 'blog',
        'index' => 0,
    ])

    <section class="sec blog-list pt-10! sm:pt-14!">
        <div class="site-container">
            <div class="blog-toolbar">
                @if (count($categories) > 1)
                    <nav class="blog-chips" aria-label="Kategori">
                        <a href="{{ route('blog.index', array_filter(['cari' => $search])) }}" @if ($category === '') aria-current="page" @endif>Semua</a>
                        @foreach ($categories as $name)
                            <a href="{{ route('blog.index', array_filter(['kategori' => $name, 'cari' => $search])) }}" @if ($category === $name) aria-current="page" @endif>{{ $name }}</a>
                        @endforeach
                    </nav>
                @endif
                <form class="blog-search" role="search" action="{{ route('blog.index') }}" method="get">
                    @if ($category !== '')<input type="hidden" name="kategori" value="{{ $category }}">@endif
                    <svg viewBox="0 0 24 24" class="blog-search-icon" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5" stroke-linecap="round"/></svg>
                    <input type="search" name="cari" value="{{ $search }}" placeholder="Cari artikel, mis. renovasi atap, Bekasi" aria-label="Cari artikel" maxlength="100">
                    <button type="submit" class="btn">Cari</button>
                </form>
            </div>

            @if ($posts->isEmpty())
                <div class="blog-empty">
                    @if ($search !== '')
                        <p class="text-lg font-semibold">Tidak ada tulisan yang cocok dengan "{{ $search }}".</p>
                        <p class="muted mt-1">Coba kata lain yang lebih umum, misalnya nama daerah atau jenis pekerjaan.</p>
                    @else
                        <p class="text-lg font-semibold">Belum ada tulisan{{ $category !== '' ? ' di kategori ini' : '' }}.</p>
                        <p class="muted mt-1">Kunjungi lagi nanti untuk kabar terbaru.</p>
                    @endif
                    @if ($category !== '' || $search !== '')<a href="{{ route('blog.index') }}" class="btn mt-5">Lihat semua tulisan</a>@endif
                </div>
            @else
                <div class="blog-grid">
                    @foreach ($posts as $post)
                        @include('site.blog.card', ['post' => $post])
                    @endforeach
                </div>

                @if ($posts->hasPages())
                    <nav class="blog-pager" aria-label="Halaman">
                        @if ($posts->onFirstPage())
                            <span aria-disabled="true">&larr; Sebelumnya</span>
                        @else
                            <a href="{{ $posts->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>
                        @endif
                        <span class="muted text-sm">Halaman {{ $posts->currentPage() }} dari {{ $posts->lastPage() }}</span>
                        @if ($posts->hasMorePages())
                            <a href="{{ $posts->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>
                        @else
                            <span aria-disabled="true">Berikutnya &rarr;</span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>
@endsection
