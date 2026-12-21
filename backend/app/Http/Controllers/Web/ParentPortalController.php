<?php

namespace App\Http\Controllers\Web;

use App\Enums\AgeBand;
use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Services\ChildCourseService;
use App\Services\ChildReadingService;
use App\Services\ConsentService;
use App\Services\FamilyChallengeService;
use App\Services\Features;
use App\Services\LearningAnalytics;
use App\Services\QuranStudyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Parent portal: child profiles, consent management and progress. Parents only (role middleware) and only their own children (policy). */
class ParentPortalController extends Controller
{
    /** Ayat shown per reader page; the same as the app's reader. */
    private const READER_PAGE = 20;

    public function index(Request $request): View
    {
        return view('parent.index', [
            'children' => $request->user()->children()->orderBy('nickname')->get(),
            'bands' => AgeBand::childBands(),
            'challenge' => app(FamilyChallengeService::class)->current($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ChildProfile::class);

        $data = $request->validate([
            'nickname' => ['required', 'string', 'max:30'],
            'age_band' => ['required', Rule::in(AgeBand::childValues())],
        ]);

        $child = $request->user()->children()->create($data + ['locale' => app()->getLocale()]);

        return redirect()->route('parent.children.show', $child)->with('status', __('Child profile created. Please review consent below.'));
    }

    public function show(ChildProfile $child, ConsentService $consents): View
    {
        Gate::authorize('view', $child);

        return view('parent.child', [
            'child' => $child,
            'consent' => $consents->status($child),
            'policyVersion' => config('lisan.consent.version'),
            'position' => $child->readingPosition,
            'ayatRead' => (int) $child->progressEvents()->where('type', ChildProgressEvent::TYPE_QURAN_READ)->sum(DB::raw('ayah_to - ayah_from + 1')),
            'events' => $child->progressEvents()->latest('occurred_at')->limit(10)->get(),
            'readerEnabled' => app(Features::class)->enabled('quran_reader'),
            // F-071 / F-115: learning time, quizzes, exams and attendance of the child's linked learner account (consent only).
            'insights' => app(LearningAnalytics::class)->forChild($child),
            'childCourses' => app(ChildCourseService::class)->enrolled($child),
            'canAddCourse' => app(ChildCourseService::class)->canAdd($child),
        ]);
    }

    /**
     * Quran reader for a child, on the web (the same reader the app has). Without a surah it resumes from the last-read
     * place, or lists the surahs when there is none. Text only, one page of ayat at a time.
     */
    public function reader(Request $request, ChildProfile $child): View
    {
        Gate::authorize('view', $child);

        $data = $request->validate([
            'surah' => ['nullable', 'integer', 'between:0,114'], // 0 = show the surah list
            'from' => ['nullable', 'integer', 'min:1'],
        ]);
        $position = $child->readingPosition;
        if (isset($data['surah'])) {
            $surah = (int) $data['surah'];
            $from = (int) ($data['from'] ?? 1);
        } elseif ($position) {
            // Resume on the page that holds the last-read ayah.
            $surah = $position->surah;
            $from = $position->ayah - (($position->ayah - 1) % self::READER_PAGE);
        } else {
            $surah = 0;
            $from = 1;
        }

        $current = $surah > 0 ? QuranSurah::query()->where('surah', $surah)->first() : null;
        // F-008: recitation only from a board-approved, licensed reciter edition; without one each speaker stays disabled.
        $recitation = $current ? app(QuranStudyService::class)->recitation($surah, $from, $from + self::READER_PAGE - 1, null, 1) : null;

        return view('parent.reader', [
            'child' => $child,
            'hasConsent' => $child->hasActiveConsent(),
            'position' => $position,
            'surahs' => $surah === 0 ? QuranSurah::query()->orderBy('surah')->get() : collect(),
            'current' => $current,
            'from' => $from,
            'ayat' => $current ? QuranAyah::query()->where('surah', $surah)->whereBetween('ayah', [$from, $from + self::READER_PAGE - 1])->orderBy('ayah')->get() : collect(),
            'pageSize' => self::READER_PAGE,
            'audio' => collect($recitation['files'] ?? [])->mapWithKeys(fn (array $f): array => [$f['ayah'] => $f['url']])->all(),
            'reciter' => $recitation['reciter'] ?? null,
            'previousSurah' => $current ? QuranSurah::query()->where('surah', $surah - 1)->first() : null,
            'nextSurah' => $current ? QuranSurah::query()->where('surah', $surah + 1)->first() : null,
            'autoplay' => $request->boolean('play'),
        ]);
    }

    /** Saves the place the child reached and records the range read on this page. Needs active consent, as in the app. */
    public function saveReading(Request $request, ChildProfile $child, ChildReadingService $reading): RedirectResponse
    {
        Gate::authorize('update', $child);

        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'ayah' => ['required', 'integer', 'min:1'],
            'ayah_from' => ['nullable', 'integer', 'min:1', 'lte:ayah'],
        ]);
        $back = route('parent.children.reader', ['child' => $child, 'surah' => $data['surah'], 'from' => $data['ayah_from'] ?? $data['ayah']]);

        if (! $child->hasActiveConsent()) {
            return redirect($back)->withErrors(['reader' => __('A parent must give consent first.')]);
        }

        if (! $reading->ayahExists($data['surah'], $data['ayah'])) {
            return redirect($back)->withErrors(['reader' => __('That ayah does not exist.')]);
        }

        $reading->record($child, $data['surah'], $data['ayah'], $data['ayah_from'] ?? null);

        return redirect($back.'#ayah-'.$data['ayah'])->with('saved_ayah', $data['ayah'])->with('status', __('Reading place saved.'));
    }

    public function giveConsent(Request $request, ChildProfile $child, ConsentService $consents): RedirectResponse
    {
        Gate::authorize('update', $child);

        $request->validate(['guardian_declaration' => ['accepted'], 'special_category_notice' => ['accepted']]);

        if (! $request->user()->hasVerifiedEmail()) {
            return back()->withErrors(['consent' => __('Confirm your email address before giving consent.')]);
        }

        $consents->give($child, $request->user(), config('lisan.consent.version'));

        return back()->with('status', __('Consent recorded.'));
    }

    public function withdrawConsent(ChildProfile $child, ConsentService $consents): RedirectResponse
    {
        Gate::authorize('update', $child);
        $consents->withdraw($child);

        return back()->with('status', __('Consent withdrawn.'));
    }

    public function destroy(ChildProfile $child): RedirectResponse
    {
        Gate::authorize('delete', $child);
        $child->delete();

        return redirect()->route('parent.home')->with('status', __('Child profile deleted.'));
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', __('Confirmation email sent.'));
    }
}
