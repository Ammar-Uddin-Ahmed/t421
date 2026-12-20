<?php

namespace App\Http\Controllers\Web;

use App\Enums\CefrLevel;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Dialect;
use App\Models\Track;
use App\Services\AppProfile;
use App\Services\VerseOfTheDay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function home(VerseOfTheDay $verse, AppProfile $profile): View
    {
        $tracks = Track::active()
            ->withCount('publishedCourses')
            ->with(['publishedCourses' => fn ($q) => $q->with('openCohorts')->withCount('lessons')->orderBy('price')])
            ->get()
            ->keyBy('code');

        $data = ['tracks' => $tracks, 'dialects' => Dialect::active()->get(), 'verse' => $verse->today()];

        // F-104: a single-app site lists every course its app shows, including courses for both apps.
        if ($profile->isSplit()) {
            $data['siteCourses'] = Course::published()->visibleIn($profile->key())
                ->with('openCohorts')->withCount('lessons')->orderBy('price')->get();
        }

        // Two separate websites: each site has its own home page and shows only its own track.
        return match ($profile->key()) {
            'pro' => view('sites.pro-home', [...$data, 'track' => $tracks->get(Track::PRO)]),
            'quran' => view('sites.quran-home', [...$data, 'track' => $tracks->get(Track::QURAN)]),
            default => view('home', $data),
        };
    }

    public function track(Request $request, Track $track, AppProfile $profile): View|RedirectResponse
    {
        abort_unless($track->is_active, 404);

        if (! $profile->shows($track)) {
            return $this->toSisterSite($profile, $track, $request);
        }

        // F-104: on a single-app site the track page is that app's catalogue (its own courses and courses for both apps).
        $catalogue = fn () => $profile->isSplit() ? Course::published()->visibleIn($profile->key()) : $track->publishedCourses();

        $courses = $catalogue()
            ->with(['openCohorts.tutor', 'dialect'])
            ->withCount('lessons')
            ->when($request->query('level'), fn ($q, $level) => $q->where('level', $level))
            ->when($request->query('audience'), fn ($q, $audience) => $q->where('audience', $audience))
            // F-030, F-031, F-032: Arabic variety (MSA or a dialect) and CEFR level, on the Arabic track only.
            ->when(! $track->isQuran() && is_string($request->query('dialect')), fn ($q) => $q->whereHas('dialect', fn ($d) => $d->where('code', $request->query('dialect'))))
            ->when(! $track->isQuran() && in_array($request->query('cefr'), array_column(CefrLevel::cases(), 'value'), true), fn ($q) => $q->where('cefr_level', $request->query('cefr')))
            ->orderBy('price')
            ->get();

        return view('tracks.show', [
            'track' => $track,
            'courses' => $courses,
            'courseCount' => $catalogue()->count(),
            'isSplit' => $profile->isSplit(),
            'dialects' => $track->isQuran() ? collect() : Dialect::active()->whereHas('courses', fn ($q) => $q->where('track_id', $track->id)->published())->get(),
        ]);
    }

    public function course(Request $request, Course $course, AppProfile $profile): View|RedirectResponse
    {
        abort_unless($course->isListed(), 404);

        if (! $profile->showsCourse($course)) {
            // A course for one app only lives on that app's site: its scope names the sister site.
            return $this->toSisterSite($profile, $course->app_scope?->value === Track::QURAN ? Track::QURAN : Track::PRO, $request);
        }

        $course->load(['track', 'modules.lessons', 'openCohorts.tutor.tutorProfile'])->loadCount('lessons');

        $enrolledCohortIds = $request->user()
            ? $request->user()->activeEnrollments()->where('course_id', $course->id)->pluck('cohort_id')->all()
            : [];

        return view('courses.show', ['course' => $course, 'track' => $course->track, 'enrolledCohortIds' => $enrolledCohortIds]);
    }

    /** A page of the other track belongs to the sister site: send the visitor there, or 404 when it is not configured. */
    private function toSisterSite(AppProfile $profile, Track|string $track, Request $request): RedirectResponse
    {
        $base = $profile->urlFor($track instanceof Track ? $track->code : $track);
        abort_if($base === null, 404);

        return redirect()->away(rtrim($base, '/').'/'.ltrim($request->path(), '/'));
    }
}
