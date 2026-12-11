<?php

namespace App\Support;

use App\Models\User;

/**
 * Turns the link an admin pastes into the lesson "Video URL" field into something the lesson page can play.
 *
 * - YouTube (watch, youtu.be, shorts, embed) becomes a youtube-nocookie embed.
 * - Vimeo (vimeo.com/ID, player.vimeo.com/video/ID) becomes a Vimeo player embed.
 * - A direct .mp4 / .webm file (https, or a path on this site such as /demo-media/x.mp4) plays in a <video> player.
 *
 * Anything else is rejected, so the page never frames an arbitrary website.
 *
 * Owner decision D-3: every video loads only when clicked (no third-party request before the click), and child
 * accounts never get YouTube or Vimeo, only self-hosted files: use forViewer() and publicUrlFor().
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

            // dnt=1: Vimeo's do-not-track mode (no cookies or session data from the player).
            return new self('iframe', "https://player.vimeo.com/video/{$m[1]}?dnt=1".(is_string($hash) && $hash !== '' ? '&h='.urlencode($hash) : ''));
        }

        return null;
    }

    /** The video this viewer may see: child accounts get self-hosted files only, never a third-party player (D-3). */
    public static function forViewer(?string $url, ?User $viewer): ?self
    {
        $video = self::from($url);

        return $video && $video->isThirdParty() && $viewer?->isMinor() ? null : $video;
    }

    /** A YouTube or Vimeo player (contacts another company's servers when it loads). */
    public function isThirdParty(): bool
    {
        return $this->type === 'iframe';
    }

    /** Link for the mobile apps (opened only when tapped); null for a child account when the video is third-party. */
    public static function publicUrlFor(?string $url, ?User $viewer): ?string
    {
        return self::forViewer($url, $viewer) ? self::publicUrl($url) : null;
    }

    /** The YouTube or Vimeo player link for an in-app player; null for a video file, an invalid link or a child viewer. */
    public static function embedUrlFor(?string $url, ?User $viewer): ?string
    {
        $video = self::forViewer($url, $viewer);

        return $video?->isThirdParty() ? $video->src : null;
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
