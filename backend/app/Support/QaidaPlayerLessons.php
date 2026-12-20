<?php

namespace App\Support;

use RuntimeException;

/**
 * The Qaida lesson player's lessons (shared/qaida/lessons.json, the same file the website and mobile player read), and
 * how one of them maps onto the existing server Qaida (Qaida::lessons(): 7 steps, one item per letter). The mapping
 * mirrors shared/qaida/engine/server.ts: letters and forms include alif; the other steps start at ba. A harakat
 * practice lesson stands for its last letter.
 */
class QaidaPlayerLessons
{
    /** Player stage => [server step index, includes alif]. Stages not listed (words) have no server twin. */
    private const STEPS = [
        'letters' => [0, true],
        'joined' => [1, true],
        'harakat' => [2, false],
        'tanween' => [3, false],
        'sukoon' => [4, false],
        'shaddah' => [5, false],
        'madd' => [6, false],
    ];

    /** @var array{stages: list<array{id: string, enabled: bool}>, lessons: list<array{id: string, stage: string, audio: ?string, items: list<array{audio: string}>}>}|null */
    private ?array $doc = null;

    public function __construct(private ?string $path = null) {}

    /**
     * The server { step, item } for a lesson in a stage enabled for release, or null when the lesson does not exist, its
     * stage is switched off, or it has no server twin.
     *
     * @return array{step: int, item: int}|null
     */
    public function serverPosition(string $lessonId): ?array
    {
        $doc = $this->doc();
        $lesson = collect($doc['lessons'])->firstWhere('id', $lessonId);
        if ($lesson === null || ! $this->stageEnabled($lesson['stage']) || ! isset(self::STEPS[$lesson['stage']])) {
            return null;
        }
        [$step, $withAlif] = self::STEPS[$lesson['stage']];
        $letters = $this->letterIds();
        if (! $withAlif) {
            $letters = array_values(array_filter($letters, fn (string $l): bool => $l !== 'alif'));
        }
        $item = array_search($this->letterOf($lesson), $letters, true);

        return $item === false ? null : ['step' => $step, 'item' => $item];
    }

    public function stageEnabled(string $stage): bool
    {
        $found = collect($this->doc()['stages'])->firstWhere('id', $stage);

        return (bool) ($found['enabled'] ?? false);
    }

    /** @param  array{stage: string, audio: ?string, items: list<array{audio: string}>}  $lesson */
    private function letterOf(array $lesson): string
    {
        $file = $lesson['stage'] === 'harakat' ? end($lesson['items'])['audio'] : ($lesson['audio'] ?? $lesson['items'][0]['audio']);

        return explode('_', basename($file, '.mp3'))[0];
    }

    /** Letter ids in alphabet order (alif, ba, ...), from the letters stage. @return list<string> */
    public function letterIds(): array
    {
        return collect($this->doc()['lessons'])->where('stage', 'letters')->pluck('id')->values()->all();
    }

    /** @return array{stages: list<array{id: string, enabled: bool}>, lessons: list<array{id: string, stage: string, audio: ?string, items: list<array{audio: string}>}>} */
    private function doc(): array
    {
        if ($this->doc === null) {
            $path = $this->path ?? config('lisan.learning.qaida_lessons');
            if (! is_string($path) || ! is_file($path)) {
                throw new RuntimeException("Qaida player lessons not found at {$path}.");
            }
            $this->doc = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        }

        return $this->doc;
    }
}
