<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The picture WhatsApp, Facebook and X show for a post that has no cover photo: a 1200 x 630 card
 * in the site's color with the post's title. Made once per title and color, as
 * share/{post id}-{hash}.png on the public disk.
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
