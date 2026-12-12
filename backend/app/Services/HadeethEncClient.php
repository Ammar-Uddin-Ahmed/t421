<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads hadith from the HadeethEnc API (hadeethenc.com/api/v1, free, no key): categories, the hadith in a category, and
 * one hadith in Arabic, English and Urdu with its grade, attribution, references and explanation. The content is used
 * unchanged and credited to HadeethEnc.com, as its terms require.
 */
class HadeethEncClient
{
    public const LANGUAGES = ['ar', 'en', 'ur'];

    /** @return array<int, string> category id => "Parent › Child" title, in English */
    public function categories(): array
    {
        return Cache::remember('hadeethenc:categories:en', now()->addDay(), function (): array {
            $list = collect($this->get('categories/list/', ['language' => 'en']))->keyBy('id');

            return $list->mapWithKeys(function (array $category) use ($list): array {
                $names = [$category['title']];
                $parent = $category['parent_id'] ?? null;
                while ($parent !== null && $list->has($parent) && count($names) < 5) {
                    array_unshift($names, $list[$parent]['title']);
                    $parent = $list[$parent]['parent_id'] ?? null;
                }

                return [(int) $category['id'] => implode(' › ', $names).' ('.$category['hadeeths_count'].')'];
            })->sortBy(fn (string $title): string => $title)->all();
        });
    }

    /** @return list<int> ids of up to $limit hadith in a category, in HadeethEnc's order */
    public function hadithIds(int $categoryId, int $limit): array
    {
        $ids = [];
        for ($page = 1; count($ids) < $limit && $page <= 100; $page++) {
            $response = $this->get('hadeeths/list/', ['language' => 'en', 'category_id' => $categoryId, 'page' => $page, 'per_page' => min(100, $limit)]);
            foreach ((array) ($response['data'] ?? []) as $hadith) {
                $ids[] = (int) $hadith['id'];
            }
            if ($page >= (int) ($response['meta']['last_page'] ?? 1)) {
                break;
            }
        }

        return array_slice(array_values(array_unique($ids)), 0, $limit);
    }

    /**
     * One hadith in each language it is translated into.
     *
     * @return array<string, array<string, mixed>> language => HadeethEnc's record; Arabic is always present
     */
    public function hadith(int $id): array
    {
        $responses = Http::pool(fn (Pool $pool): array => collect(self::LANGUAGES)->map(
            fn (string $language) => $pool->as($language)->timeout($this->timeout())->acceptJson()
                ->get($this->url('hadeeths/one/'), ['language' => $language, 'id' => $id])
        )->all());

        $records = [];
        foreach (self::LANGUAGES as $language) {
            $response = $responses[$language] ?? null;
            if ($response instanceof Response && $response->successful() && is_array($response->json()) && filled($response->json('hadeeth'))) {
                $records[$language] = $response->json();
            }
        }
        if (! isset($records['ar'])) {
            throw new RuntimeException('hadeethenc_unavailable');
        }

        return $records;
    }

    /** @return array<mixed> */
    private function get(string $path, array $query): array
    {
        try {
            $response = Http::timeout($this->timeout())->acceptJson()->retry(2, 500, throw: false)->get($this->url($path), $query);
        } catch (ConnectionException) {
            throw new RuntimeException('hadeethenc_unavailable');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('hadeethenc_unavailable');
        }

        return $response->json();
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.hadeethenc.base_url'), '/').'/'.$path;
    }

    private function timeout(): int
    {
        return (int) config('services.hadeethenc.timeout', 20);
    }
}
