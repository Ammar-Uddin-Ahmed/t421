<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Turns a DemoLessonVideoScript into a narrated MP4 on this computer (DEMO tooling for `lisan:seed-lesson-demo`,
 * never production). Needs ffmpeg (with harfbuzz, for Arabic) and the Windows OneCore voices, read through
 * resources/scripts/windows-tts.ps1. Nothing is sent to an online service.
 *
 * @phpstan-import-type Slide from DemoLessonVideoScript
 * @phpstan-import-type Line from DemoLessonVideoScript
 */
class DemoLessonVideoRenderer
{
    private const WIDTH = 1280;

    private const HEIGHT = 720;

    private const FPS = 10;

    private const BAND = 64;

    /** @var array<string, array{font: string, size: int, color: string}> */
    private const STYLES = [
        'eyebrow' => ['font' => 'bold', 'size' => 24, 'color' => '0x7A5E17'],
        'title' => ['font' => 'bold', 'size' => 50, 'color' => '0x1B2B25'],
        'arabic-xl' => ['font' => 'arabic', 'size' => 92, 'color' => '0x063F33'],
        'arabic' => ['font' => 'arabic', 'size' => 52, 'color' => '0x063F33'],
        'transliteration' => ['font' => 'italic', 'size' => 34, 'color' => '0x4F5F57'],
        'body' => ['font' => 'regular', 'size' => 30, 'color' => '0x1B2B25'],
        'muted' => ['font' => 'regular', 'size' => 25, 'color' => '0x4F5F57'],
        'word' => ['font' => 'arabic', 'size' => 34, 'color' => '0x063F33'],
        'pair' => ['font' => 'arabic', 'size' => 34, 'color' => '0x063F33'],
    ];

    /** @var array<string, list<string>> */
    private const FONTS = [
        'arabic' => ['C:/Windows/Fonts/NotoSansArabic-Bold.ttf', 'C:/Windows/Fonts/segoeuib.ttf', '/usr/share/fonts/truetype/noto/NotoSansArabic-Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'],
        'bold' => ['C:/Windows/Fonts/segoeuib.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/System/Library/Fonts/Supplemental/Arial Bold.ttf'],
        'regular' => ['C:/Windows/Fonts/segoeui.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/System/Library/Fonts/Supplemental/Arial.ttf'],
        'italic' => ['C:/Windows/Fonts/segoeuii.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Oblique.ttf', '/System/Library/Fonts/Supplemental/Arial Italic.ttf'],
    ];

    /**
     * @param  array{en: string, ar: string}  $voices  Windows voice names (or language codes) for English and Arabic.
     */
    public function __construct(private string $ffmpeg, private array $voices = ['en' => 'Zira', 'ar' => 'Naayf']) {}

    /** The Windows voices are only reachable on Windows. */
    public static function canSpeak(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    /**
     * @param  list<Slide>  $slides
     *
     * @throws RuntimeException when a voice, font or ffmpeg step fails.
     */
    public function render(array $slides, string $title, string $target): void
    {
        $work = sys_get_temp_dir().'/lisan-demo-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($work);

        try {
            $this->speak($slides, $work);

            $segments = [];
            foreach ($slides as $index => $slide) {
                $segments[] = $this->slideSegment($slide, $index, count($slides), $title, $work);
            }

            $list = "{$work}/segments.txt";
            File::put($list, collect($segments)->map(fn ($s) => "file '".str_replace('\\', '/', $s)."'")->implode("\n"));
            File::ensureDirectoryExists(dirname($target));
            $this->ffmpeg(['-f', 'concat', '-safe', '0', '-i', $list, '-c', 'copy', '-movflags', '+faststart', $target]);
            File::put(self::cuesPath($target), json_encode($this->cues($slides, $work), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        } finally {
            File::deleteDirectory($work);
        }
    }

    /** The timing file written next to a video: where each slide and each spoken line starts and ends (for chapters and captions). */
    public static function cuesPath(string $target): string
    {
        return preg_replace('/\.mp4$/', '', $target).'.cues.json';
    }

    /**
     * When each slide and each spoken line starts and ends, in seconds, worked out the same way slideSegment()
     * builds the audio: a 400 ms lead-in, then each line followed by its pause.
     *
     * @param  list<Slide>  $slides
     * @return array{slides: list<array{start: float, end: float, lines: list<Line>, speech: list<array{voice: string, text: string, start: float, end: float}>}>}
     */
    private function cues(array $slides, string $work): array
    {
        $clock = 0.0;
        $out = [];
        foreach ($slides as $s => $slide) {
            $start = $clock;
            $clock += 0.4;
            $speech = [];
            foreach ($slide['speech'] as $l => $line) {
                $length = self::wavSeconds("{$work}/s{$s}-l{$l}.wav");
                $speech[] = ['voice' => $line['voice'], 'text' => $line['text'], 'start' => round($clock, 2), 'end' => round($clock + $length, 2)];
                $clock += $length + $line['pause'];
            }
            $out[] = ['start' => round($start, 2), 'end' => round($clock, 2), 'lines' => $slide['lines'], 'speech' => $speech];
        }

        return ['slides' => $out];
    }

    /** Length of a PCM WAV file in seconds, read from its header. */
    public static function wavSeconds(string $file): float
    {
        $data = (string) file_get_contents($file);
        $byteRate = 0;
        $offset = 12;
        while ($offset + 8 <= strlen($data)) {
            $id = substr($data, $offset, 4);
            $size = unpack('V', substr($data, $offset + 4, 4))[1];
            if ($id === 'fmt ') {
                $byteRate = unpack('V', substr($data, $offset + 12, 4))[1];
            } elseif ($id === 'data' && $byteRate > 0) {
                return min($size, strlen($data) - $offset - 8) / $byteRate;
            }
            $offset += 8 + $size + ($size % 2);
        }

        throw new RuntimeException("Could not read the length of {$file}.");
    }

    /**
     * @param  list<Slide>  $slides
     */
    private function speak(array $slides, string $work): void
    {
        $jobs = [];
        foreach ($slides as $s => $slide) {
            foreach ($slide['speech'] as $l => $line) {
                $jobs[] = ['text' => $line['text'], 'voice' => $this->voices[$line['voice']], 'rate' => $line['rate'], 'out' => str_replace('\\', '/', "{$work}/s{$s}-l{$l}.wav")];
            }
        }
        File::put("{$work}/jobs.json", json_encode($jobs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $process = new Process(['powershell', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', resource_path('scripts/windows-tts.ps1'), "{$work}/jobs.json"]);
        $process->setTimeout(600)->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Text to speech failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    /**
     * One slide as a video segment: the drawn slide, shown for as long as its narration lasts.
     *
     * @param  Slide  $slide
     */
    private function slideSegment(array $slide, int $index, int $count, string $title, string $work): string
    {
        $arguments = ['-f', 'lavfi', '-i', 'color=c=0xFAF8F2:s='.self::WIDTH.'x'.self::HEIGHT.':r='.self::FPS];
        $audio = [];
        foreach ($slide['speech'] as $l => $line) {
            $arguments = [...$arguments, '-i', "{$work}/s{$index}-l{$l}.wav"];
            $delay = $l === 0 ? ',adelay=400:all=1' : '';
            $audio[] = '['.($l + 1).':a]aresample=24000,aformat=channel_layouts=mono'.$delay.',apad=pad_dur='.$line['pause']."[a{$l}]";
        }
        $joined = collect(array_keys($slide['speech']))->map(fn ($l) => "[a{$l}]")->implode('');
        $audio[] = "{$joined}concat=n=".count($slide['speech']).':v=0:a=1[aout]';

        $video = '[0:v]'.implode(',', $this->drawSlide($slide, $index, $count, $title, $work)).'[vout]';
        $segment = "{$work}/segment-{$index}.mp4";

        $this->ffmpeg([...$arguments, '-filter_complex', $video.';'.implode(';', $audio), '-map', '[vout]', '-map', '[aout]', '-shortest',
            '-c:v', 'libx264', '-tune', 'stillimage', '-pix_fmt', 'yuv420p', '-crf', '28', '-g', (string) self::FPS, '-keyint_min', (string) self::FPS,
            '-c:a', 'aac', '-b:a', '64k', '-ar', '24000', $segment]);

        return $segment;
    }

    /**
     * The ffmpeg filters that draw one slide: a dark band with the course name, the lines centred, the DEMO note.
     *
     * @param  Slide  $slide
     * @return list<string>
     */
    private function drawSlide(array $slide, int $index, int $count, string $title, string $work): array
    {
        $filters = ['drawbox=x=0:y=0:w=iw:h='.self::BAND.':color=0x063F33:t=fill', 'drawbox=x=0:y='.self::BAND.':w=iw:h=4:color=0xC9A24B:t=fill'];
        $filters[] = $this->text($work, "s{$index}-band", 'LISAN PRO · '.mb_strtoupper($title), 'bold', 22, '0xE0C78F', '40', '21');
        $filters[] = $this->text($work, "s{$index}-count", ($index + 1)." / {$count}", 'regular', 22, '0xE0C78F', 'w-text_w-40', '21');
        $filters[] = $this->text($work, "s{$index}-demo", DemoLessonVideoScript::DISCLAIMER, 'regular', 20, '0x7A8A82', '(w-text_w)/2', 'h-42');

        $blocks = [];
        foreach ($slide['lines'] as $n => $line) {
            $style = self::STYLES[$line['style']];
            $wrapped = isset($line['gloss']) ? $line['text'] : wordwrap($line['text'], (int) floor(1100 / ($style['size'] * 0.52)), "\n", true);
            $lines = substr_count($wrapped, "\n") + 1;
            $height = (int) round($style['size'] * 1.45 * $lines) + ($line['style'] === 'word' ? 0 : 14)
                + (($slide['lines'][$n + 1]['style'] ?? null) !== 'word' && $line['style'] === 'word' ? 20 : 0);
            $blocks[] = [$n, $line, $style, $wrapped, $height];
        }

        $total = array_sum(array_column($blocks, 4));
        $y = max(self::BAND + 40, (int) ((self::HEIGHT + self::BAND - 50 - $total) / 2));

        foreach ($blocks as [$n, $line, $style, $wrapped, $height]) {
            if (isset($line['gloss'])) {
                $filters[] = $this->text($work, "s{$index}-{$n}a", $line['text'], $style['font'], $style['size'], $style['color'], '(w/2)-24-text_w', (string) $y);
                $filters[] = $this->text($work, "s{$index}-{$n}b", $line['gloss'] ?? '', 'regular', 28, '0x4F5F57', '(w/2)+24', (string) ($y + 6));
            } else {
                $filters[] = $this->text($work, "s{$index}-{$n}", $wrapped, $style['font'], $style['size'], $style['color'], '(w-text_w)/2', (string) $y, true);
            }
            $y += $height;
        }

        return $filters;
    }

    /** One drawtext filter. The text goes through a file, so no character in it needs escaping. */
    private function text(string $work, string $name, string $text, string $font, int $size, string $color, string $x, string $y, bool $centred = false): string
    {
        $file = "{$work}/{$name}.txt";
        File::put($file, $text);

        return 'drawtext=fontfile='.$this->path($this->font($font)).':textfile='.$this->path($file).':expansion=none'
            .":fontsize={$size}:fontcolor={$color}:x={$x}:y={$y}".($centred ? ':text_align=C' : '');
    }

    private function font(string $kind): string
    {
        $font = collect(self::FONTS[$kind])->first(fn ($candidate) => is_file($candidate));

        return $font ?? throw new RuntimeException("No {$kind} font found for the demo video.");
    }

    /** A file path quoted for an ffmpeg filter graph. */
    private function path(string $path): string
    {
        return "'".str_replace(':', '\\:', str_replace('\\', '/', $path))."'";
    }

    /**
     * @param  list<string>  $arguments
     */
    private function ffmpeg(array $arguments): void
    {
        $process = new Process([$this->ffmpeg, '-y', '-hide_banner', '-loglevel', 'error', ...$arguments]);
        $process->setTimeout(600)->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('ffmpeg failed: '.trim($process->getErrorOutput()));
        }
    }
}
