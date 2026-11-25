@php
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $home = rtrim(url('/'), '/');
    // Feed readers show the body away from the site: links and images need the full address.
    $absolute = fn (string $html) => str_replace(']]>', ']]]]><![CDATA[>', (string) preg_replace('#\b(src|href)="/(?!/)#', '$1="'.$home.'/', $html));
@endphp
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/">
<channel>
    <title>{{ $blogTitle }} | {{ $site->get('site_name') }}</title>
    <link>{{ route('blog.index') }}</link>
    <description>{{ $site->get('description') ?: 'Kabar, kegiatan, dan tulisan terbaru dari '.$site->get('site_name').'.' }}</description>
    <language>id</language>
    <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml"/>
    @if ($posts->isNotEmpty())
    <lastBuildDate>{{ $posts->max('updated_at')?->toRfc2822String() }}</lastBuildDate>
    @endif
    @foreach ($posts as $post)
    <item>
        <title>{{ $post->title }}</title>
        <link>{{ $post->url() }}</link>
        <guid isPermaLink="true">{{ $post->url() }}</guid>
        <pubDate>{{ $post->published_at?->toRfc2822String() }}</pubDate>
        @if ($post->category)
        <category>{{ $post->category }}</category>
        @endif
        <description>{{ $post->summary(300) }}</description>
        @if ($post->cover && $disk->exists($post->cover))
        <enclosure url="{{ $post->coverUrl() }}" type="{{ $disk->mimeType($post->cover) ?: 'image/jpeg' }}" length="{{ $disk->size($post->cover) }}"/>
        @endif
        <content:encoded><![CDATA[{!! ($post->coverUrl() ? '<p><img src="'.e($post->coverUrl()).'" alt=""></p>' : '').$absolute($post->body) !!}]]></content:encoded>
    </item>
    @endforeach
</channel>
</rss>
