<?php

namespace App\Support;

/**
 * Turns the link an admin pastes into the lesson "Video URL" field into something the lesson page can play.
 *
 * - YouTube (watch, youtu.be, shorts, embed) becomes a youtube-nocookie embed.
 * - Vimeo (vimeo.com/ID, player.vimeo.com/video/ID) becomes a Vimeo player embed.
 * - A direct .mp4 / .webm file (https, or a path on this site such as /demo-media/x.mp4) plays in a <video> player.
 *
 * Anything else is rejected, so the page never frames an arbitrary website.
 */
final class VideoEmbed
{
    /** @param  'iframe'|'file'  $type */
    private function __construct(public readonly string $type, public readonly string $src) {}

    public static function from(?string $url): ?self
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (self::isVideoFile($url) && (str_starts_with($url, '/') && ! str_starts_with($url, '//') || str_starts_with($url, 'https://'))) {
            return new self('file', $url);
        }

        $parts = parse_url($url);

        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', $parts['host']));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $youtubeId = match (true) {
            in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true) && $path === '/watch' => $query['v'] ?? null,
            in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true) && preg_match('#^/(embed|shorts|live)/([^/?]+)#', $path, $m) === 1 => $m[2],
            $host === 'youtu.be' => ltrim($path, '/'),
            default => null,
        };

        if (is_string($youtubeId) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $youtubeId) === 1) {
            return new self('iframe', "https://www.youtube-nocookie.com/embed/{$youtubeId}");
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('#/(\d{5,12})(?:/([A-Za-z0-9]+))?/?$#', $path, $m) === 1) {
            $hash = $m[2] ?? ($query['h'] ?? null);

            return new self('iframe', "https://player.vimeo.com/video/{$m[1]}".(is_string($hash) && $hash !== '' ? '?h='.urlencode($hash) : ''));
        }

        return null;
    }

    public static function isValid(?string $url): bool
    {
        return self::from($url) !== null;
    }

    /** A link the mobile app can open in a browser: site paths become absolute, other links are returned as pasted. */
    public static function publicUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        return str_starts_with($url, '/') && ! str_starts_with($url, '//') ? url($url) : $url;
    }

    private static function isVideoFile(string $url): bool
    {
        return preg_match('/\.(mp4|webm)(\?.*)?$/i', $url) === 1;
    }
}
