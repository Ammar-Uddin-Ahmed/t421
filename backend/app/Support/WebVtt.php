<?php

namespace App\Support;

/** Reads and writes the small part of WebVTT that lesson captions use: cues with a start, an end and text. */
class WebVtt
{
    /**
     * @return list<array{start: float, end: float, text: string}>
     */
    public static function parse(string $vtt): array
    {
        $vtt = str_replace(["\r\n", "\r"], "\n", ltrim($vtt, "\u{FEFF}"));
        if (! str_starts_with(ltrim($vtt), 'WEBVTT')) {
            return [];
        }

        $cues = [];
        foreach (preg_split('/\n{2,}/', $vtt) ?: [] as $block) {
            $lines = array_values(array_filter(explode("\n", trim($block)), fn (string $l): bool => $l !== ''));
            foreach ($lines as $i => $line) {
                if (preg_match('/^((?:\d+:)?\d{1,2}:\d{2}[.,]\d{1,3})\s+-->\s+((?:\d+:)?\d{1,2}:\d{2}[.,]\d{1,3})/', $line, $m)) {
                    $text = trim(implode("\n", array_slice($lines, $i + 1)));
                    if ($text !== '') {
                        $cues[] = ['start' => self::seconds($m[1]), 'end' => self::seconds($m[2]), 'text' => strip_tags($text)];
                    }
                    break;
                }
            }
        }

        return $cues;
    }

    /**
     * @param  list<array{start: float, end: float, text: string}>  $cues
     */
    public static function build(array $cues, ?string $note = null): string
    {
        $out = "WEBVTT\n\n".($note !== null ? 'NOTE '.$note."\n\n" : '');
        foreach ($cues as $cue) {
            $out .= self::timestamp($cue['start']).' --> '.self::timestamp($cue['end'])."\n".$cue['text']."\n\n";
        }

        return $out;
    }

    public static function timestamp(float $seconds): string
    {
        $ms = (int) round($seconds * 1000);

        return sprintf('%02d:%02d:%02d.%03d', intdiv($ms, 3_600_000), intdiv($ms, 60_000) % 60, intdiv($ms, 1000) % 60, $ms % 1000);
    }

    /** m:ss (or h:mm:ss) for showing a position to a person. */
    public static function clock(int $seconds): string
    {
        return $seconds >= 3600
            ? sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60)
            : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    private static function seconds(string $stamp): float
    {
        $parts = array_reverse(explode(':', str_replace(',', '.', $stamp)));

        return (float) $parts[0] + 60 * (int) ($parts[1] ?? 0) + 3600 * (int) ($parts[2] ?? 0);
    }
}
