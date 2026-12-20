<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\ContentApproval;
use App\Models\ContentItem;
use App\Models\QuranAyah;
use App\Models\ScholarQuestion;
use App\Services\AiDraftPresenter;
use App\Services\AppProfile;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use App\Support\ContentCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Learner side of the board tooling: published religious content with its source, reviewers and change log; error
 * reports (F-066); questions for a scholar (F-061). Routes sit behind the religious_content and scholar_questions
 * flags, both off until the board exists.
 */
class ReligiousContentController extends Controller
{
    /** Most items a list returns; the newest come first. */
    private const LIST_LIMIT = 500;

    /**
     * Published religious content for the list screen, newest first, in the reader's language: the same items as the web
     * content page (no verse of the day, nothing for the other app, no DEMO items in production).
     */
    public function index(AppProfile $profile): JsonResponse
    {
        $locale = app()->getLocale();
        $items = ContentItem::query()
            ->published()
            ->with('source')
            ->where('area', '!=', ContentArea::VerseOfTheDay->value)
            ->visibleIn($profile->key())
            ->when(app()->isProduction(), fn ($query) => $query->where('is_demo', false))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get();

        return response()->json(['data' => $items->map(fn (ContentItem $item): array => [
            'id' => $item->id,
            'group' => (new AiDraftPresenter($item))->isStory() ? 'story' : ContentCard::group($item->area),
            'area' => $item->area->value,
            'area_label' => $item->area->getLabel(),
            'title' => $locale === 'ar' && $item->title_ar ? $item->title_ar : $item->title_en,
            'text' => (new AiDraftPresenter($item))->text((string) (($item->body[$locale] ?? null) ?: ($item->body['en'] ?? ''))),
            // The Arabic original under the translation; not repeated when the reader's language is Arabic.
            'arabic' => $locale === 'ar' ? null : ((new AiDraftPresenter($item))->text((string) ($item->body['ar'] ?? '')) ?: null),
            'collection' => ContentCard::collection($item),
            'grade' => $item->hadith_grade,
            'published_at' => $item->published_at?->toIso8601String(),
            'is_demo' => $item->is_demo,
        ])->values()]);
    }

    public function show(ContentItem $item): JsonResponse
    {
        abort_unless(self::isVisible($item), 404);

        return response()->json(['data' => self::present($item)]);
    }

    public function report(Request $request, ContentItem $item, ContentReviewService $reviews): JsonResponse
    {
        abort_unless(self::isVisible($item), 404);
        $data = $request->validate([
            'category' => ['required', Rule::in(['wording', 'source', 'translation', 'grading', 'other'])],
            'note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $reviews->report($item, $request->user(), $data['category'], $data['note']);

        return response()->json(['message' => __('Thank you. Scholars will review your report.')], 201);
    }

    public function questions(Request $request): JsonResponse
    {
        return response()->json(['data' => ScholarQuestion::query()->where('asker_id', $request->user()->id)->latest('id')->limit(50)->get()
            ->map(fn (ScholarQuestion $q): array => [
                'id' => $q->id, 'question' => $q->question, 'status' => $q->status, 'answer' => $q->answer,
                'declined_reason' => $q->declined_reason, 'asked_at' => $q->created_at?->toIso8601String(), 'answered_at' => $q->answered_at?->toIso8601String(),
            ])]);
    }

    public function ask(Request $request, ScholarService $scholars): JsonResponse
    {
        $data = $request->validate(['question' => ['required', 'string', 'min:10', 'max:2000']]);
        $scholars->ask($request->user(), $data['question'], null, $request->header('X-Lisan-App'));

        return response()->json(['message' => __('Your question was sent. A scholar will answer; this can take some days.')], 201);
    }

    /** Published, and never DEMO content in production (ground rule 4). */
    public static function isVisible(ContentItem $item): bool
    {
        // F-104: an item for the other app only does not exist in this one.
        return $item->status === ContentStatus::Published && ! ($item->is_demo && app()->isProduction())
            && $item->isVisibleIn(app(AppProfile::class)->key());
    }

    /** @return array<string, mixed> */
    public static function present(ContentItem $item): array
    {
        $item->loadMissing('source', 'versions');
        $pick = fn (?array $byLanguage): mixed => $byLanguage ? ($byLanguage[app()->getLocale()] ?? $byLanguage['en'] ?? $byLanguage['ar'] ?? null) : null;
        $reviewers = ContentApproval::query()->with('scholar')->where('content_item_id', $item->id)->where('version', $item->version)->where('decision', 'approve')->get();

        $draft = new AiDraftPresenter($item);
        $scenes = $draft->scenes((string) (($item->body[app()->getLocale()] ?? null) ?: ($item->body['en'] ?? '')));

        return [
            'id' => $item->id,
            'area' => $item->area->value,
            'title' => app()->getLocale() === 'ar' && $item->title_ar ? $item->title_ar : $item->title_en,
            'text' => self::verseTextFor($item) ?? $draft->text((string) (($item->body[app()->getLocale()] ?? null) ?: ($item->body['en'] ?? ''))),
            // A verse of the day carries only a reference; its text is the verbatim Tanzil ayah, credited as the licence requires.
            'credit' => $item->area->isVerseReference() ? config('quran.credit_line') : null,
            // From the source itself (HadeethEnc hadith): its explanation and lessons, and the detailed references.
            'explanation' => $pick($item->body['explanation'] ?? null),
            'lessons' => $pick($item->body['hints'] ?? null) ?: [],
            'reference_detail' => $item->body['reference_detail'] ?? null,
            'source_url' => $item->body['hadeethenc']['url'] ?? null,
            // AI drafts (F-063): the approved texts they are based on, and practice questions.
            'references' => $draft->references(),
            'quiz' => $draft->quiz(),
            'scenes' => $scenes,
            // One SVG picture per scene, or none.
            'illustrations' => $draft->illustrations($scenes),
            'schools' => $item->schools,
            'hadith' => $item->hadith_grade ? ['reference' => $item->source_locator, 'grade' => $item->hadith_grade, 'grading_authority' => $item->grading_authority] : null,
            'source' => $item->source ? ['name' => $item->source->name, 'edition' => $item->source->edition, 'attribution' => $item->source->attribution, 'reference' => $item->source_locator] : null,
            // A scholar's name and qualifications are shown only when they agreed (publish_profile); otherwise "a verified scholar".
            'reviewed_by' => $reviewers->map(fn (ContentApproval $a): array => [
                'name' => $a->scholar?->publish_profile ? $a->scholar->display_name : null,
                'qualifications' => $a->scholar?->publish_profile ? $a->scholar->qualifications : null,
                'school' => $a->school,
                'date' => $a->created_at?->toDateString(),
            ])->values(),
            'version' => $item->version,
            'published_at' => $item->published_at?->toIso8601String(),
            'changes' => $item->versions->sortByDesc('version')->map(fn ($v): array => ['version' => $v->version, 'date' => $v->created_at?->toDateString(), 'note' => $v->change_note])->values(),
            'is_demo' => $item->is_demo,
        ];
    }

    /** The Tanzil text of a verse-of-the-day reference (surah:ayah in source_locator), or null when it is not imported. */
    private static function verseTextFor(ContentItem $item): ?string
    {
        if (! $item->area->isVerseReference() || ! $item->source_locator) {
            return null;
        }
        [$surahNo, $ayahNo] = array_map('intval', explode(':', $item->source_locator) + [1 => 0]);

        return QuranAyah::query()->where('surah', $surahNo)->where('ayah', $ayahNo)->value('text');
    }
}
