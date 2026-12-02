<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The picture WhatsApp, Facebook and X show for a link: for a post without a cover photo, a
 * 1200 x 630 card in the site's color with the post's title (share/{post id}-{hash}.png); for a
 * page, the page's photo under a dark shade with the logo and the page's headline
 * (share/page-{page id}-{hash}.jpg). Each is made once per content and kept on the public disk.
 */
class ShareImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    private const DIR = 'share';

    private const PAD = 80;

    public static function url(Post $post, Site $site): ?string
    {
        if (! $post->exists || ! function_exists('imagettftext')) {
            return null;
        }

        $brand = self::rgb((string) $site->get('primary_color')) ?? [37, 99, 235];
        $text = self::rgb($site->onBrand('#'.vsprintf('%02x%02x%02x', $brand))) ?? [255, 255, 255];
        $name = (string) $site->get('site_name');
        $path = self::DIR."/{$post->id}-".substr(sha1(implode('|', [$post->title, $post->category, $name, ...$brand, 1])), 0, 12).'.png';
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            self::forget($post);
            $disk->put($path, self::draw($post, $name, $brand, $text));
        }

        return $disk->url($path);
    }

    /**
     * The card for a page: its own photo (else the home page's), the headline of its first section
     * and the logo. Null without GD's text drawing or when the site has neither photo nor logo.
     */
    public static function page(Page $page, Site $site): ?string
    {
        if (! $page->exists || ! function_exists('imagettftext')) {
            return null;
        }

        $first = $page->sections[0]['data'] ?? [];
        $headline = trim((string) (($first['title'] ?? '') ?: $page->title));
        $subtitle = Str::limit(trim((string) ($first['subtitle'] ?? '')), 120);
        $photo = self::photo($page) ?? ($page->is_home ? null : self::photo(Page::query()->where('is_home', true)->first()));
        // The card is dark, so the light logo goes first.
        $logo = (string) ($site->get('logo_dark') ?: $site->get('logo'));
        $brand = self::rgb((string) $site->get('primary_color')) ?? [37, 99, 235];
        $name = (string) $site->get('site_name');

        if ($photo === null && $logo === '') {
            return null;
        }

        $disk = Storage::disk('public');
        $path = self::DIR."/page-{$page->id}-".substr(sha1(implode('|', [$headline, $subtitle, $photo, $logo, $name, url('/'), ...$brand, 2])), 0, 12).'.jpg';

        if (! $disk->exists($path)) {
            $disk->delete(array_filter($disk->files(self::DIR), fn (string $f) => str_starts_with(basename($f), "page-{$page->id}-")));
            $disk->put($path, self::drawPage($headline, $subtitle, $photo, $logo, $name, $brand));
        }

        return $disk->url($path);
    }

    private static function photo(?Page $page): ?string
    {
        foreach ($page?->sections ?? [] as $section) {
            $image = $section['data']['image'] ?? null;

            if (in_array($section['type'], ['hero', 'page_header'], true) && is_string($image) && $image !== '' && Storage::disk('public')->exists($image)) {
                return $image;
            }
        }

        return null;
    }

    /**
     * @param  array{int<0, 255>, int<0, 255>, int<0, 255>}  $brand
     */
    private static function drawPage(string $headline, string $subtitle, ?string $photo, string $logo, string $siteName, array $brand): string
    {
        $bold = resource_path('fonts/Poppins-Bold.ttf');
        $medium = resource_path('fonts/Poppins-Medium.ttf');
        $disk = Storage::disk('public');

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 11, 18, 32));

        // The photo, cropped to fill the card.
        $source = $photo !== null ? @imagecreatefromstring((string) $disk->get($photo)) : false;
        if ($source !== false) {
            $sw = imagesx($source);
            $sh = imagesy($source);
            $scale = max(self::WIDTH / $sw, self::HEIGHT / $sh);
            $cw = (int) round(self::WIDTH / $scale);
            $ch = (int) round(self::HEIGHT / $scale);
            imagecopyresampled($image, $source, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), self::WIDTH, self::HEIGHT, $cw, $ch);
        }

        // Dark on the text side, opening up to the right, as in the Kontraktor hero.
        imagealphablending($image, true);
        for ($x = 0; $x < self::WIDTH; $x += 4) {
            $t = $x / self::WIDTH;
            $alpha = (int) round(127 * max(0, min(1, ($t - 0.3) / 0.7) * 0.75));
            imagefilledrectangle($image, $x, 0, $x + 3, self::HEIGHT, (int) imagecolorallocatealpha($image, 11, 18, 32, max(8, $alpha)));
        }
        imagefilledrectangle($image, 0, self::HEIGHT - 10, 360, self::HEIGHT, (int) imagecolorallocate($image, ...$brand));

        $white = (int) imagecolorallocate($image, 255, 255, 255);
        $accent = (int) imagecolorallocate($image, ...$brand);
        $muted = (int) imagecolorallocatealpha($image, 255, 255, 255, 30);

        // The logo (kept within 300 x 72), else the site name.
        $mark = $logo !== '' && $disk->exists($logo) ? @imagecreatefromstring((string) $disk->get($logo)) : false;
        if ($mark !== false) {
            $scale = min(300 / imagesx($mark), 72 / imagesy($mark), 1);
            imagecopyresampled($image, $mark, self::PAD, 64, 0, 0, (int) round(imagesx($mark) * $scale), (int) round(imagesy($mark) * $scale), imagesx($mark), imagesy($mark));
        } else {
            imagettftext($image, 30, 0, self::PAD, 100, $white, $bold, Str::limit($siteName, 40));
        }

        // The headline, *starred words* in the brand colour, as large as fits in four lines.
        $words = [];
        foreach (preg_split('/(\*[^*]+\*)/', $headline, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $starred = str_starts_with($part, '*') && str_ends_with($part, '*') && strlen($part) > 2;
            foreach (preg_split('/\s+/', trim($starred ? substr($part, 1, -1) : $part)) ?: [] as $word) {
                if ($word !== '') {
                    $words[] = [$word, $starred];
                }
            }
        }

        $width = 760;
        foreach ([60, 54, 48, 42] as $size) {
            $lines = [[]];
            foreach ($words as $word) {
                $try = implode(' ', array_column([...end($lines), $word], 0));
                $box = imagettfbbox($size, 0, $bold, $try);
                if (end($lines) !== [] && $box !== false && $width < $box[2] - $box[0]) {
                    $lines[] = [$word];
                } else {
                    $lines[array_key_last($lines)][] = $word;
                }
            }
            if (count($lines) <= 4) {
                break;
            }
        }
        $lines = array_slice($lines, 0, 4);
        // The subtitle only under a short headline, in two lines at most.
        $sub = $subtitle !== '' && count($lines) <= 3 ? self::wrap($subtitle, $medium, 24, $width) : [];
        if (count($sub) > 2) {
            $sub = [$sub[0], preg_replace('/\s+\S+$/', '', $sub[1]).'…'];
        }

        $lineHeight = (int) round($size * 1.22);
        $block = count($lines) * $lineHeight + ($sub === [] ? 0 : 24 + count($sub) * 36);
        $y = (int) round((self::HEIGHT - $block) / 2) + $size + 20;
        $space = (imagettfbbox($size, 0, $bold, 'a a')[2] ?? 0) - (imagettfbbox($size, 0, $bold, 'aa')[2] ?? 0);

        foreach ($lines as $line) {
            $x = self::PAD;
            foreach ($line as [$word, $starred]) {
                $box = imagettftext($image, $size, 0, $x, $y, $starred ? $accent : $white, $bold, $word);
                $x = ($box[2] ?? $x) + $space;
            }
            $y += $lineHeight;
        }

        $y += 24 - $lineHeight + 36;
        foreach ($sub as $line) {
            imagettftext($image, 24, 0, self::PAD, $y, $muted, $medium, $line);
            $y += 36;
        }

        imagettftext($image, 22, 0, self::PAD, self::HEIGHT - 56, $muted, $medium, (string) parse_url(url('/'), PHP_URL_HOST));

        ob_start();
        imagejpeg($image, null, 85);

        return (string) ob_get_clean();
    }

    /**
     * Remove a post's cards (on delete, or before drawing a new one).
     */
    public static function forget(Post $post): void
    {
        $disk = Storage::disk('public');
        $disk->delete(array_filter($disk->files(self::DIR), fn (string $f) => str_starts_with(basename($f), "{$post->id}-")));
    }

    /**
     * @param  array{int<0, 255>, int<0, 255>, int<0, 255>}  $brand
     * @param  array{int<0, 255>, int<0, 255>, int<0, 255>}  $text
     */
    private static function draw(Post $post, string $siteName, array $brand, array $text): string
    {
        $bold = resource_path('fonts/Poppins-Bold.ttf');
        $medium = resource_path('fonts/Poppins-Medium.ttf');
        $width = self::WIDTH - 2 * self::PAD;

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, ...$brand));

        // A soft circle in the corner, so the card isn't a flat block.
        imagefilledellipse($image, self::WIDTH - 60, 40, 520, 520, (int) imagecolorallocatealpha($image, ...[...$text, 118]));

        $ink = (int) imagecolorallocate($image, ...$text);
        $muted = (int) imagecolorallocatealpha($image, ...[...$text, 40]);

        imagettftext($image, 26, 0, self::PAD, self::PAD + 26, $muted, $medium, Str::limit($siteName, 48));

        // The title, as large as fits in four lines.
        foreach ([64, 56, 48, 42] as $size) {
            $lines = self::wrap($post->title, $bold, $size, $width);

            if (count($lines) <= 4) {
                break;
            }
        }

        if (count($lines) > 4) {
            $lines = array_slice($lines, 0, 4);
            $lines[3] = preg_replace('/\s+\S+$/', '', $lines[3]).'…';
        }

        $lineHeight = (int) round($size * 1.3);
        $y = (int) round((self::HEIGHT - count($lines) * $lineHeight) / 2) + $size;

        foreach ($lines as $line) {
            imagettftext($image, $size, 0, self::PAD, $y, $ink, $bold, $line);
            $y += $lineHeight;
        }

        $footer = implode('  ·  ', array_filter([$post->category ? Str::upper((string) $post->category) : null, parse_url(url('/'), PHP_URL_HOST)]));
        imagettftext($image, 22, 0, self::PAD, self::HEIGHT - self::PAD + 10, $muted, $medium, Str::limit($footer, 70));

        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }

    /**
     * @return list<string>
     */
    private static function wrap(string $text, string $font, int $size, int $width): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            $try = $line === '' ? $word : "{$line} {$word}";
            $box = imagettfbbox($size, 0, $font, $try);

            if ($line !== '' && $box !== false && $width < $box[2] - $box[0]) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @return array{int<0, 255>, int<0, 255>, int<0, 255>}|null
     */
    private static function rgb(string $hex): ?array
    {
        $hex = ltrim($hex, '#');

        if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return null;
        }

        $channel = fn (string $c): int => max(0, min(255, (int) hexdec($c)));

        return [$channel(substr($hex, 0, 2)), $channel(substr($hex, 2, 2)), $channel(substr($hex, 4, 2))];
    }
}
