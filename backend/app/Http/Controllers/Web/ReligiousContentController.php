<?php

namespace App\Http\Controllers\Web;

use App\Enums\ContentArea;
use App\Http\Controllers\Api\V1\ReligiousContentController as Api;
use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Models\ScholarQuestion;
use App\Services\AiDraftPresenter;
use App\Services\AppProfile;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Website pages for published religious content, error reports and questions for a scholar (both sites). */
class ReligiousContentController extends Controller
{
    /** Published items for this site: its own app's items and items for both apps. Demo items never in production. */
    public function index(AppProfile $profile): View
    {
        $locale = app()->getLocale();
        $items = ContentItem::query()
            ->published()
            ->with('source')
            ->where('area', '!=', ContentArea::VerseOfTheDay->value)
            ->visibleIn($profile->key())
            ->when(app()->isProduction(), fn ($query) => $query->where('is_demo', false))
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (ContentItem $item): array => [
                'id' => $item->id,
                'group' => (new AiDraftPresenter($item))->isStory() ? 'story' : self::group($item->area),
                'area' => $item->area->getLabel(),
                'title' => $locale === 'ar' && $item->title_ar ? $item->title_ar : $item->title_en,
                'text' => (new AiDraftPresenter($item))->text((string) (($item->body[$locale] ?? null) ?: ($item->body['en'] ?? ''))),
                // The Arabic original under the translation; not repeated when the page itself is in Arabic.
                'arabic' => $locale === 'ar' ? null : ((new AiDraftPresenter($item))->text((string) ($item->body['ar'] ?? '')) ?: null),
                'collection' => self::collection($item),
                'published' => $item->published_at?->getTimestamp() ?? 0,
                'url' => route('content.show', $item->id),
                'is_demo' => $item->is_demo,
            ])
            ->values();

        return view('content.index', ['items' => $items]);
    }

    /** The filter tab an area belongs to on the content page: hadith, Quran, dua, or a reminder (all other topics). */
    private static function group(ContentArea $area): string
    {
        return match ($area) {
            ContentArea::Hadith => 'hadith',
            ContentArea::Translation, ContentArea::Tafsir, ContentArea::Recitation, ContentArea::Tajweed, ContentArea::Hifz => 'quran',
            ContentArea::DuaAdhkar => 'dua',
            default => 'reminder',
        };
    }

    /**
     * The collection to show on a card: for a HadeethEnc hadith, the first well-known book in its Arabic reference list
     * (e.g. Sahih al-Bukhari), otherwise the short name of the approved source.
     */
    private static function collection(ContentItem $item): ?string
    {
        $books = [
            'صحيح البخاري' => 'Sahih al-Bukhari',
            'صحيح مسلم' => 'Sahih Muslim',
            'سنن أبي داود' => 'Sunan Abi Dawud',
            'جامع الترمذي' => "Jami' at-Tirmidhi",
            'سنن الترمذي' => "Jami' at-Tirmidhi",
            'سنن النسائي' => "Sunan an-Nasa'i",
            'سنن ابن ماجه' => 'Sunan Ibn Majah',
            'مسند أحمد' => 'Musnad Ahmad',
            'موطأ مالك' => 'Muwatta Malik',
        ];
        foreach (preg_split('/\R/u', (string) ($item->body['reference_detail'] ?? '')) as $line) {
            foreach ($books as $arabic => $english) {
                if (str_starts_with(trim($line), $arabic)) {
                    return $english;
                }
            }
        }

        // A long source name keeps only its short form on the card ("HadeethEnc – Encyclopedia of ..." shows "HadeethEnc").
        return $item->source ? trim(explode(' – ', $item->source->name)[0]) : null;
    }

    public function show(ContentItem $item): View
    {
        abort_unless(Api::isVisible($item), 404);

        return view('content.show', ['item' => Api::present($item), 'areaLabel' => $item->area->getLabel()]);
    }

    public function report(Request $request, ContentItem $item, ContentReviewService $reviews): RedirectResponse
    {
        abort_unless(Api::isVisible($item), 404);
        $data = $request->validate([
            'category' => ['required', Rule::in(['wording', 'source', 'translation', 'grading', 'other'])],
            'note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $reviews->report($item, $request->user(), $data['category'], $data['note']);

        return back()->with('status', __('Thank you. Scholars will review your report.'));
    }

    public function questions(Request $request): View
    {
        return view('content.ask', [
            'questions' => ScholarQuestion::query()->where('asker_id', $request->user()->id)->latest('id')->limit(50)->get(),
        ]);
    }

    public function ask(Request $request, ScholarService $scholars): RedirectResponse
    {
        $data = $request->validate(['question' => ['required', 'string', 'min:10', 'max:2000']]);
        $scholars->ask($request->user(), $data['question']);

        return back()->with('status', __('Your question was sent. A scholar will answer; this can take some days.'));
    }
}
