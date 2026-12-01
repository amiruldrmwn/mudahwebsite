<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Sections\DefaultContent;
use App\Sections\SectionTypes;
use App\Support\ShareImage;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeadersFeedAndShareImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DefaultContent::install('PT Uji Coba');
        app(Site::class)->put(['site_name' => 'PT Uji Coba', 'primary_color' => '#0f766e']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makePost(array $attributes = []): Post
    {
        return Post::query()->create([
            'title' => 'Tips Merawat Mesin Supaya Awet',
            'slug' => 'tips-merawat-mesin',
            'body' => '<p>Isi tulisan dengan <img src="/storage/media/foto.jpg" alt="Foto"> dan <a href="/kontak">kontak</a>.</p>',
            'status' => Post::PUBLISHED,
            'published_at' => now()->subDay(),
            ...$attributes,
        ]);
    }

    public function test_pages_carry_the_security_headers()
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self' https://mudahcloud.com", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('script-src', $csp);

        // Not found pages too, and HSTS once on HTTPS.
        $this->get('/tidak-ada')->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_the_feed_lists_live_posts_with_full_addresses()
    {
        $this->makePost(['category' => 'Tips']);
        $this->makePost(['title' => 'Draf', 'slug' => 'draf', 'status' => Post::DRAFT]);
        $this->makePost(['title' => 'Nanti', 'slug' => 'nanti', 'published_at' => now()->addDay()]);

        $response = $this->get('/blog/feed.xml');

        $response->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(1, $xml->channel->item);
        $this->assertSame('Tips Merawat Mesin Supaya Awet', (string) $xml->channel->item[0]->title);
        $this->assertSame(url('blog/tips-merawat-mesin'), (string) $xml->channel->item[0]->link);
        $this->assertSame('Tips', (string) $xml->channel->item[0]->category);

        $body = (string) $xml->channel->item[0]->children('content', true)->encoded;
        $this->assertStringContainsString('src="'.url('storage/media/foto.jpg').'"', $body);
        $this->assertStringContainsString('href="'.url('kontak').'"', $body);

        $this->get('/blog')->assertSee(route('blog.feed'), false);
    }

    public function test_a_page_is_shared_with_a_card_of_its_photo_and_headline()
    {
        Storage::fake('public');
        $photo = imagecreatetruecolor(1600, 900);
        ob_start();
        imagejpeg($photo);
        Storage::disk('public')->put('foto/proyek.jpg', (string) ob_get_clean());
        $page = Page::query()->where('is_home', true)->firstOrFail();
        $page->update(['sections' => [SectionTypes::clean(['type' => 'hero', 'data' => ['title' => 'Bangun rumah *tepat waktu*', 'image' => 'foto/proyek.jpg']])]]);

        $html = (string) $this->get('/')->assertOk()->getContent();
        preg_match('#<meta property="og:image" content="([^"]+)"#', $html, $m);
        $this->assertStringContainsString('/storage/share/page-'.$page->id.'-', $m[1] ?? '');
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);

        $files = Storage::disk('public')->files('share');
        $size = getimagesizefromstring((string) Storage::disk('public')->get($files[0]));
        $this->assertSame([ShareImage::WIDTH, ShareImage::HEIGHT], [$size[0] ?? 0, $size[1] ?? 0]);
    }

    public function test_a_post_without_a_cover_is_shared_with_a_card_of_its_title()
    {
        Storage::fake('public');
        $post = $this->makePost();

        $html = (string) $this->get('/blog/tips-merawat-mesin')->assertOk()->getContent();
        preg_match('#<meta property="og:image" content="([^"]+)"#', $html, $m);
        $this->assertStringContainsString('/storage/share/'.$post->id.'-', $m[1] ?? '');

        $files = Storage::disk('public')->files('share');
        $this->assertCount(1, $files);
        $size = getimagesizefromstring((string) Storage::disk('public')->get($files[0]));
        $this->assertSame([ShareImage::WIDTH, ShareImage::HEIGHT], [$size[0] ?? 0, $size[1] ?? 0]);

        // A new title draws a new card in place of the old; deleting the post removes it.
        $post->update(['title' => 'Judul Baru']);
        $this->get('/blog/tips-merawat-mesin');
        $this->assertCount(1, Storage::disk('public')->files('share'));
        $this->assertNotSame($files, Storage::disk('public')->files('share'));

        $post->delete();
        $this->assertSame([], Storage::disk('public')->files('share'));
    }

    public function test_a_post_with_a_cover_is_shared_with_its_cover()
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/sampul.jpg', 'x');
        $this->makePost(['cover' => 'media/sampul.jpg']);

        $this->get('/blog/tips-merawat-mesin')->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('media/sampul.jpg').'"', false);
        $this->assertSame([], Storage::disk('public')->files('share'));
    }
}
