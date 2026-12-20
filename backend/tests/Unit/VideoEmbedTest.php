<?php

namespace Tests\Unit;

use App\Support\VideoEmbed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoEmbedTest extends TestCase
{
    /** @return array<string, array{string, string, string}> */
    public static function playableLinks(): array
    {
        return [
            'youtube watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=30s', 'iframe', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'youtube short link' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'iframe', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'youtube embed' => ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'iframe', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'youtube shorts' => ['https://youtube.com/shorts/dQw4w9WgXcQ', 'iframe', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'vimeo page' => ['https://vimeo.com/76979871', 'iframe', 'https://player.vimeo.com/video/76979871?dnt=1'],
            'vimeo unlisted' => ['https://vimeo.com/76979871/abc123def', 'iframe', 'https://player.vimeo.com/video/76979871?dnt=1&h=abc123def'],
            'vimeo player' => ['https://player.vimeo.com/video/76979871', 'iframe', 'https://player.vimeo.com/video/76979871?dnt=1'],
            'https mp4' => ['https://cdn.example.com/lessons/1.mp4', 'file', 'https://cdn.example.com/lessons/1.mp4'],
            'site path webm' => ['/demo-media/lesson.webm', 'file', '/demo-media/lesson.webm'],
        ];
    }

    #[DataProvider('playableLinks')]
    public function test_pasted_links_become_playable(string $pasted, string $type, string $src): void
    {
        $video = VideoEmbed::from($pasted);

        $this->assertNotNull($video);
        $this->assertSame($type, $video->type);
        $this->assertSame($src, $video->src);
    }

    /** @return array<string, array{string}> */
    public static function rejectedLinks(): array
    {
        return [
            'any website' => ['https://example.com/page'],
            'plain http youtube' => ['http://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'http mp4' => ['http://cdn.example.com/1.mp4'],
            'protocol-relative mp4' => ['//evil.test/1.mp4'],
            'javascript' => ['javascript:alert(1)'],
            'youtube without id' => ['https://www.youtube.com/watch'],
        ];
    }

    #[DataProvider('rejectedLinks')]
    public function test_other_links_are_rejected(string $pasted): void
    {
        $this->assertNull(VideoEmbed::from($pasted));
        $this->assertFalse(VideoEmbed::isValid($pasted));
    }

    public function test_empty_value_is_allowed_and_means_no_video(): void
    {
        $this->assertNull(VideoEmbed::from(null));
        $this->assertNull(VideoEmbed::from('  '));
    }
}
