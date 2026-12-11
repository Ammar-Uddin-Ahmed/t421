<?php

namespace App\Http\Controllers\Web;

use App\Enums\ContentArea;
use App\Http\Controllers\Api\V1\ReligiousContentController as Api;
use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Models\ScholarQuestion;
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
        $items = ContentItem::query()
            ->published()
            ->where('area', '!=', ContentArea::VerseOfTheDay->value)
            ->where(fn ($query) => $query->whereNull('app')->orWhere('app', $profile->key()))
            ->when(app()->isProduction(), fn ($query) => $query->where('is_demo', false))
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (ContentItem $item): array => [
                'id' => $item->id,
                'area' => $item->area->getLabel(),
                'title' => app()->getLocale() === 'ar' && $item->title_ar ? $item->title_ar : $item->title_en,
                'is_demo' => $item->is_demo,
            ]);

        return view('content.index', ['items' => $items]);
    }

    public function show(ContentItem $item): View
    {
        abort_unless(Api::isVisible($item), 404);

        return view('content.show', ['item' => Api::present($item)]);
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
