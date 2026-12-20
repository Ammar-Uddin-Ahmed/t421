<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads translations of the meanings of the Quran from the QuranEnc API (quranenc.com/api/v1, free, no key): the list of
 * translations with their versions, and a whole translation surah by surah, with the translator's footnotes.
 */
class QuranEncClient
{
    /** Surahs requested at the same time; 114 in all. */
    private const CONCURRENCY = 8;

    /**
     * @return array<string, array{key: string, title: string, language: string, version: ?string, description: ?string}>
     *                                                                                                                    QuranEnc translation key => details, in English
     */
    public function translations(): array
    {
        return Cache::remember('quranenc:translations', now()->addHours(6), function (): array {
            $response = $this->request()->get($this->url('translations/list'), ['localization' => 'en']);
            if (! $response->successful() || ! is_array($response->json('translations'))) {
                throw new RuntimeException('quranenc_unavailable');
            }

            return collect($response->json('translations'))->mapWithKeys(fn (array $t): array => [(string) $t['key'] => [
                'key' => (string) $t['key'],
                'title' => (string) ($t['title'] ?? $t['key']),
                'language' => (string) ($t['language_iso_code'] ?? ''),
                'version' => isset($t['version']) ? (string) $t['version'] : null,
                'description' => isset($t['description']) ? (string) $t['description'] : null,
            ]])->sortBy(fn (array $t): string => $t['language'].' '.$t['title'])->all();
        });
    }

    /**
     * Every ayah of one translation, in order.
     *
     * @return list<array{surah: int, ayah: int, text: string, footnotes: ?string}>
     */
    public function translation(string $key): array
    {
        $rows = [];
        foreach (array_chunk(range(1, 114), self::CONCURRENCY) as $surahs) {
            $responses = Http::pool(fn (Pool $pool): array => array_map(
                fn (int $surah) => $pool->as((string) $surah)->timeout($this->timeout())->acceptJson()->retry(2, 500, throw: false)
                    ->get($this->url('translation/sura/'.rawurlencode($key).'/'.$surah)),
                $surahs,
            ));
            foreach ($surahs as $surah) {
                $response = $responses[(string) $surah] ?? null;
                if (! $response instanceof Response || ! $response->successful() || ! is_array($response->json('result'))) {
                    throw new RuntimeException('quranenc_unavailable');
                }
                foreach ($response->json('result') as $ayah) {
                    $rows[] = [
                        'surah' => (int) $ayah['sura'],
                        'ayah' => (int) $ayah['aya'],
                        'text' => trim(str_replace(["\r\n", "\r"], "\n", (string) ($ayah['translation'] ?? ''))),
                        'footnotes' => filled($ayah['footnotes'] ?? null) ? trim(str_replace(["\r\n", "\r"], "\n", (string) $ayah['footnotes'])) : null,
                    ];
                }
            }
        }

        return $rows;
    }

    private function request(): PendingRequest
    {
        return Http::timeout($this->timeout())->acceptJson()->retry(2, 500, throw: false);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.quranenc.base_url'), '/').'/'.$path;
    }

    private function timeout(): int
    {
        return (int) config('services.quranenc.timeout', 30);
    }
}
