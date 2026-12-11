<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QuranDataKind;
use App\Http\Controllers\Controller;
use App\Models\QuranBookmark;
use App\Services\ChildReadingService;
use App\Services\Features;
use App\Services\QuranStudyService;
use App\Services\Tajweed\TajweedLayer;
use App\Services\TajweedCourse;
use App\Support\TajweedRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Quran app reading and study (F-001 to F-012). Behind the quran_reader flag. Only the Tanzil text is ever certain to
 * be there; everything else comes from board-approved, licensed editions and answers available = false until then.
 */
class QuranStudyController extends Controller
{
    public function __construct(private QuranStudyService $study) {}

    public function sources(): JsonResponse
    {
        return response()->json(['data' => $this->study->sources()]);
    }

    public function editions(Request $request): JsonResponse
    {
        $data = $request->validate(['kind' => ['required', Rule::in(array_map(fn (QuranDataKind $k): string => $k->value, array_filter(QuranDataKind::cases(), fn (QuranDataKind $k): bool => $k->isImportable())))]]);

        return response()->json(['data' => $this->study->editions(QuranDataKind::from($data['kind']))]);
    }

    public function riwayat(): JsonResponse
    {
        return response()->json(['data' => $this->study->riwayat()]);
    }

    public function verses(Request $request): JsonResponse
    {
        $max = (int) config('quran.max_ayat_per_request');
        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'from' => ['nullable', 'integer', 'min:1'],
            'to' => ['nullable', 'integer', 'min:1', 'gte:from'],
            'translation' => ['nullable', 'string', 'max:60'],
            'riwaya' => ['nullable', 'string', 'max:60'],
            'words' => ['nullable', 'boolean'],
        ]);
        $from = (int) ($data['from'] ?? 1);
        $to = min((int) ($data['to'] ?? $from + $max - 1), $from + $max - 1);

        return response()->json(['data' => $this->study->verses($data['surah'], $from, $to, [
            'translation' => $data['translation'] ?? null,
            'riwaya' => $data['riwaya'] ?? null,
            'words' => (bool) ($data['words'] ?? false),
        ], $request->user())]);
    }

    public function tafsir(Request $request): JsonResponse
    {
        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'ayah' => ['required', 'integer', 'min:1'],
            'edition' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', Rule::in(['short', 'detailed'])],
        ]);

        return response()->json(['data' => $this->study->tafsir($data['surah'], $data['ayah'], $data['edition'] ?? null, $data['level'] ?? 'short')]);
    }

    public function recitation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'from' => ['required', 'integer', 'min:1'],
            'to' => ['nullable', 'integer', 'min:1', 'gte:from'],
            'reciter' => ['nullable', 'string', 'max:60'],
            'repeat' => ['nullable', 'integer', 'between:1,'.config('quran_study.repeat_max')],
        ]);
        $to = min((int) ($data['to'] ?? $data['from']), $data['from'] + (int) config('quran.max_ayat_per_request') - 1);

        return response()->json(['data' => $this->study->recitation($data['surah'], $data['from'], $to, $data['reciter'] ?? null, (int) ($data['repeat'] ?? 1))]);
    }

    public function page(Request $request, int $page): JsonResponse
    {
        abort_unless($page >= 1 && $page <= (int) config('quran_study.mushaf_pages'), 404);
        $data = $request->validate(['layout' => ['nullable', 'string', 'max:60']]);

        return response()->json(['data' => $this->study->page($page, $data['layout'] ?? null)]);
    }

    public function kidsExplanations(Request $request): JsonResponse
    {
        $data = $request->validate(['surah' => ['required', 'integer', 'between:1,114'], 'ayah' => ['required', 'integer', 'min:1']]);

        return response()->json(['data' => $this->study->kidsExplanations($data['surah'], $data['ayah'], $request->user())]);
    }

    /** F-004 legend and status, linked to the F-014 course. */
    public function tajweed(TajweedLayer $layer, TajweedCourse $course): JsonResponse
    {
        return response()->json(['data' => [
            ...$layer->status(),
            'legend' => TajweedRules::legend(),
            'course' => $course->outline(app(Features::class)->enabled('religious_content')),
        ]]);
    }

    public function bookmarks(Request $request): JsonResponse
    {
        $list = QuranBookmark::query()->where('user_id', $request->user()->id)->orderBy('surah')->orderBy('ayah')->get();

        return response()->json(['data' => $list->map(fn (QuranBookmark $b): array => $this->bookmark($b))->all()]);
    }

    public function saveBookmark(Request $request, ChildReadingService $reading): JsonResponse
    {
        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'ayah' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        abort_unless($reading->ayahExists($data['surah'], $data['ayah']), 422, __('That ayah does not exist.'));

        $bookmark = QuranBookmark::query()->firstOrNew(['user_id' => $request->user()->id, 'surah' => $data['surah'], 'ayah' => $data['ayah']]);
        $bookmark->user_id = $request->user()->id;
        // Notes are free text: never kept for a child account.
        $bookmark->note = $request->user()->isMinor() ? null : ($data['note'] ?? null);
        $bookmark->save();

        return response()->json(['data' => $this->bookmark($bookmark)], $bookmark->wasRecentlyCreated ? 201 : 200);
    }

    public function deleteBookmark(Request $request, int $surah, int $ayah): JsonResponse
    {
        QuranBookmark::query()->where('user_id', $request->user()->id)->where('surah', $surah)->where('ayah', $ayah)->delete();

        return response()->json(null, 204);
    }

    /** @return array{surah: int, ayah: int, note: ?string, updated_at: ?string} */
    private function bookmark(QuranBookmark $b): array
    {
        return ['surah' => $b->surah, 'ayah' => $b->ayah, 'note' => $b->note, 'updated_at' => $b->updated_at?->toIso8601String()];
    }
}
