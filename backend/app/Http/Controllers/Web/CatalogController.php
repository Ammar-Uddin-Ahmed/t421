<?php

namespace App\Http\Controllers\Web;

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

        $courses = $track->publishedCourses()
            ->with(['openCohorts.tutor'])
            ->withCount('lessons')
            ->when($request->query('level'), fn ($q, $level) => $q->where('level', $level))
            ->when($request->query('audience'), fn ($q, $audience) => $q->where('audience', $audience))
            ->orderBy('price')
            ->get();

        return view('tracks.show', [
            'track' => $track,
            'courses' => $courses,
            'courseCount' => $track->publishedCourses()->count(),
            'isSplit' => $profile->isSplit(),
        ]);
    }

    public function course(Request $request, Course $course, AppProfile $profile): View|RedirectResponse
    {
        abort_unless($course->is_published, 404);

        if (! $profile->shows($course->track)) {
            return $this->toSisterSite($profile, $course->track, $request);
        }

        $course->load(['track', 'modules.lessons', 'openCohorts.tutor.tutorProfile'])->loadCount('lessons');

        $enrolledCohortIds = $request->user()
            ? $request->user()->activeEnrollments()->where('course_id', $course->id)->pluck('cohort_id')->all()
            : [];

        return view('courses.show', ['course' => $course, 'track' => $course->track, 'enrolledCohortIds' => $enrolledCohortIds]);
    }

    /** A page of the other track belongs to the sister site: send the visitor there, or 404 when it is not configured. */
    private function toSisterSite(AppProfile $profile, Track $track, Request $request): RedirectResponse
    {
        $base = $profile->urlFor($track->code);
        abort_if($base === null, 404);

        return redirect()->away(rtrim($base, '/').'/'.ltrim($request->path(), '/'));
    }
}
