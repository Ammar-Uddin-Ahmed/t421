<?php

namespace App\Http\Controllers\Web;

use App\Enums\QuranDataKind;
use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\QuranBookmark;
use App\Models\QuranSurah;
use App\Services\AppProfile;
use App\Services\ChildReadingService;
use App\Services\Features;
use App\Services\HifzService;
use App\Services\QuranStudyService;
use App\Services\Tajweed\TajweedLayer;
use App\Services\TajweedCourse;
use App\Support\Makharij;
use App\Support\Qaida;
use App\Support\TajweedRules;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The Quran website's reader and study tools (F-001 to F-023). Behind quran_reader (and each tool's own flag in the
 * routes); never on the Lisan Pro site. Same services as the API, so web and app show the same data and empty states.
 */
class QuranStudyController extends Controller implements HasMiddleware
{
    private const PAGE = 20;

    public function __construct(private QuranStudyService $study) {}

    public static function middleware(): array
    {
        return [new Middleware(function (Request $request, Closure $next) {
            abort_if(app(AppProfile::class)->key() === 'pro', 404);

            return $next($request);
        })];
    }

    public function index(Features $features): View
    {
        return view('quran.index', [
            'surahs' => QuranSurah::query()->orderBy('surah')->get(),
            'tools' => array_filter([
                'bookmarks' => true,
                'hifz' => $features->enabled('hifz_tools'),
                'qaida' => $features->enabled('qaida'),
                'tajweed' => true,
                'duas' => $features->enabled('duas_adhkar'),
                'mushaf' => true,
                'sources' => true,
            ]),
        ]);
    }

    public function read(Request $request, int $surah): View
    {
        $meta = QuranSurah::query()->where('surah', $surah)->firstOrFail();
        $data = $request->validate([
            'from' => ['nullable', 'integer', 'min:1'],
            'translation' => ['nullable', 'string', 'max:60'],
            'riwaya' => ['nullable', 'string', 'max:60'],
            'words' => ['nullable', 'boolean'],
            'repeat' => ['nullable', 'integer', 'between:1,'.config('quran_study.repeat_max')],
        ]);
        $from = (int) ($data['from'] ?? 1);
        $from = max(1, min($from, $meta->ayah_count));
        $to = min($meta->ayah_count, $from + self::PAGE - 1);
        $options = ['translation' => $data['translation'] ?? null, 'riwaya' => $data['riwaya'] ?? null, 'words' => (bool) ($data['words'] ?? false)];

        return view('quran.read', [
            'meta' => $meta,
            'from' => $from,
            'to' => $to,
            'pageSize' => self::PAGE,
            'options' => $options,
            'data' => $this->study->verses($surah, $from, $to, $options, $request->user()),
            'translations' => $this->study->editions(QuranDataKind::Translation),
            'riwayat' => $this->study->riwayat(),
            'recitation' => $this->study->recitation($surah, $from, $to, null, (int) ($data['repeat'] ?? 1)),
            'legend' => TajweedRules::legend(),
            'isMinor' => $request->user()->isMinor(),
        ]);
    }

    public function tafsir(Request $request, int $surah, int $ayah): View
    {
        $meta = QuranSurah::query()->where('surah', $surah)->firstOrFail();
        abort_unless($ayah >= 1 && $ayah <= $meta->ayah_count, 404);
        $data = $request->validate(['edition' => ['nullable', 'string', 'max:60'], 'level' => ['nullable', 'in:short,detailed']]);
        $level = $data['level'] ?? 'short';

        return view('quran.tafsir', [
            'meta' => $meta,
            'ayah' => $ayah,
            'verse' => $this->study->verses($surah, $ayah, $ayah)['verses'][0] ?? null,
            'tafsir' => $this->study->tafsir($surah, $ayah, $data['edition'] ?? null, $level),
            'explanations' => $this->study->kidsExplanations($surah, $ayah, $request->user()),
        ]);
    }

    public function page(Request $request, int $page): View
    {
        abort_unless($page >= 1 && $page <= (int) config('quran_study.mushaf_pages'), 404);

        return view('quran.page', ['page' => $this->study->page($page, $request->query('layout'))]);
    }

    public function bookmarks(Request $request): View
    {
        $bookmarks = QuranBookmark::query()->where('user_id', $request->user()->id)->orderBy('surah')->orderBy('ayah')->get();

        return view('quran.bookmarks', ['bookmarks' => $bookmarks, 'names' => QuranSurah::query()->whereIn('surah', $bookmarks->pluck('surah'))->pluck('name_ar', 'surah'), 'isMinor' => $request->user()->isMinor()]);
    }

    public function saveBookmark(Request $request, ChildReadingService $reading): RedirectResponse
    {
        $data = $request->validate(['surah' => ['required', 'integer', 'between:1,114'], 'ayah' => ['required', 'integer', 'min:1'], 'note' => ['nullable', 'string', 'max:1000'], 'back' => ['nullable', 'in:read,bookmarks']]);
        abort_unless($reading->ayahExists($data['surah'], $data['ayah']), 422);

        $bookmark = QuranBookmark::query()->firstOrNew(['user_id' => $request->user()->id, 'surah' => $data['surah'], 'ayah' => $data['ayah']]);
        $bookmark->user_id = $request->user()->id;
        $bookmark->note = $request->user()->isMinor() ? null : ($data['note'] ?? $bookmark->note);
        $bookmark->save();

        return ($data['back'] ?? 'read') === 'bookmarks'
            ? redirect()->route('quran.bookmarks')->with('status', __('Saved.'))
            : redirect()->to(route('quran.read', ['surah' => $data['surah'], 'from' => $data['ayah'] - (($data['ayah'] - 1) % self::PAGE)]).'#ayah-'.$data['ayah'])->with('status', __('quran_study.bookmarked'));
    }

    public function deleteBookmark(Request $request, int $surah, int $ayah): RedirectResponse
    {
        QuranBookmark::query()->where('user_id', $request->user()->id)->where('surah', $surah)->where('ayah', $ayah)->delete();

        return back()->with('status', __('quran_study.remove_bookmark'));
    }

    public function hifz(Request $request, HifzService $hifz): View
    {
        return view('quran.hifz', ['summary' => $hifz->summary($request->user()), 'surahs' => QuranSurah::query()->orderBy('surah')->get(['surah', 'name_ar', 'name_transliteration', 'ayah_count']), 'child' => null]);
    }

    public function childHifz(Request $request, ChildProfile $child, HifzService $hifz): View
    {
        Gate::authorize('view', $child);

        return view('quran.hifz', ['summary' => $hifz->summary($child), 'surahs' => QuranSurah::query()->orderBy('surah')->get(['surah', 'name_ar', 'name_transliteration', 'ayah_count']), 'child' => $child, 'hasConsent' => $child->hasActiveConsent()]);
    }

    public function setHifz(Request $request, HifzService $hifz, ?ChildProfile $child = null): RedirectResponse
    {
        $learner = $this->hifzLearner($request, $child);
        $data = $request->validate(['surah' => ['required', 'integer', 'between:1,114'], 'memorised_to' => ['required', 'integer', 'min:0']]);
        $hifz->setMemorised($learner, $data['surah'], $data['memorised_to']);

        return back()->with('status', __('Saved.'));
    }

    public function setChildHifz(Request $request, ChildProfile $child, HifzService $hifz): RedirectResponse
    {
        return $this->setHifz($request, $hifz, $child);
    }

    public function hifzTest(Request $request, HifzService $hifz): View|RedirectResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:hidden,random_start'], 'surah' => ['nullable', 'integer', 'between:1,114']]);
        try {
            $test = $hifz->test($request->user(), $data['mode'], $data['surah'] ?? null);
        } catch (ValidationException $e) {
            return redirect()->route('quran.hifz')->withErrors($e->errors());
        }

        return view('quran.hifz-test', ['test' => $test, 'meta' => QuranSurah::query()->where('surah', $test['surah'])->first()]);
    }

    public function recordHifz(Request $request, HifzService $hifz, ?ChildProfile $child = null): RedirectResponse
    {
        $learner = $this->hifzLearner($request, $child);
        $data = $request->validate(['mode' => ['required', 'in:hidden,random_start,review'], 'surah' => ['required', 'integer', 'between:1,114'], 'ayah' => ['nullable', 'integer', 'min:1'], 'grade' => ['required', 'in:again,hard,good,easy']]);
        $result = $hifz->record($learner, $data['mode'], $data['surah'], $data['ayah'] ?? null, $data['grade']);
        $message = __('quran_study.strength_value', ['n' => $result['strength']]).($request->user()->isMinor() ? ' · '.__('quran_study.stars', ['n' => $result['stars']]) : '');

        return ($child ? redirect()->route('parent.children.hifz', $child) : redirect()->route('quran.hifz'))->with('status', $message);
    }

    public function recordChildHifz(Request $request, ChildProfile $child, HifzService $hifz): RedirectResponse
    {
        return $this->recordHifz($request, $hifz, $child);
    }

    public function qaida(): View
    {
        return view('quran.qaida', ['lessons' => Qaida::lessons()]);
    }

    public function makharij(): View
    {
        return view('quran.makharij', ['diagram' => Makharij::diagram()]);
    }

    public function tajweed(TajweedLayer $layer, TajweedCourse $course, Features $features): View
    {
        return view('quran.tajweed', ['status' => $layer->status(), 'legend' => TajweedRules::legend(), 'course' => $course->outline($features->enabled('religious_content'))]);
    }

    public function duas(Request $request): View
    {
        return view('quran.duas', ['items' => $this->study->adhkar($request->user())]);
    }

    public function sources(): View
    {
        return view('quran.sources', ['sources' => $this->study->sources()]);
    }

    private function hifzLearner(Request $request, ?ChildProfile $child): mixed
    {
        if ($child === null) {
            return $request->user();
        }
        Gate::authorize('update', $child);
        if (! $child->hasActiveConsent()) {
            throw ValidationException::withMessages(['hifz' => __('quran_study.consent_needed')]);
        }

        return $child;
    }
}
