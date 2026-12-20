<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuranAyahResource;
use App\Http\Resources\QuranSurahResource;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Validator;

/** Read-only Quran text and surah metadata. Every response carries the Tanzil source block. */
class QuranController extends Controller
{
    public function surahs(): AnonymousResourceCollection
    {
        return QuranSurahResource::collection(QuranSurah::query()->orderBy('surah')->get())
            ->additional(['source' => $this->source(QuranSurah::query()->value('source_version'))]);
    }

    public function ayat(Request $request): AnonymousResourceCollection
    {
        $max = (int) config('quran.max_ayat_per_request');
        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'from' => ['nullable', 'integer', 'min:1'],
            'to' => ['nullable', 'integer', 'min:1'],
        ]);
        $from = (int) ($data['from'] ?? 1);
        $to = (int) ($data['to'] ?? $from + $max - 1);

        validator(['from' => $from, 'to' => $to], [])->after(function (Validator $validator) use ($from, $to, $max): void {
            if ($to < $from) {
                $validator->errors()->add('to', 'The to value must be greater than or equal to from.');
            } elseif ($to - $from + 1 > $max) {
                $validator->errors()->add('to', "At most {$max} ayat can be requested at once.");
            }
        })->validate();

        $ayat = QuranAyah::query()
            ->where('surah', $data['surah'])
            ->whereBetween('ayah', [$from, $to])
            ->orderBy('ayah')
            ->get();

        return QuranAyahResource::collection($ayat)
            ->additional(['source' => $this->source($ayat->first()?->source_version ?? QuranAyah::query()->value('source_version'))]);
    }

    /** @return array{name: string, url: string, version: ?string, license: string} */
    private function source(?string $version): array
    {
        return [
            'name' => config('quran.source.name'),
            'url' => config('quran.source.url'),
            'version' => $version,
            'license' => config('quran.source.license'),
        ];
    }
}
