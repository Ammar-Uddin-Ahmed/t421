<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Dialect;
use App\Models\Track;
use App\Services\VerseOfTheDay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function home(VerseOfTheDay $verse): View
    {
        $tracks = Track::active()
            ->withCount('publishedCourses')
            ->with(['publishedCourses' => fn ($q) => $q->with('openCohorts')->orderBy('price')])
            ->get()
            ->keyBy('code');

        return view('home', ['tracks' => $tracks, 'dialects' => Dialect::active()->get(), 'verse' => $verse->today()]);
    }

    public function track(Request $request, Track $track): View
    {
        abort_unless($track->is_active, 404);

        $courses = $track->publishedCourses()
            ->with(['openCohorts.tutor'])
            ->withCount('lessons')
            ->when($request->query('level'), fn ($q, $level) => $q->where('level', $level))
            ->when($request->query('audience'), fn ($q, $audience) => $q->where('audience', $audience))
            ->orderBy('price')
            ->get();

        return view('tracks.show', ['track' => $track, 'courses' => $courses]);
    }

    public function course(Request $request, Course $course): View
    {
        abort_unless($course->is_published, 404);

        $course->load(['track', 'modules.lessons', 'openCohorts.tutor.tutorProfile'])->loadCount('lessons');

        $enrolledCohortIds = $request->user()
            ? $request->user()->activeEnrollments()->where('course_id', $course->id)->pluck('cohort_id')->all()
            : [];

        return view('courses.show', ['course' => $course, 'track' => $course->track, 'enrolledCohortIds' => $enrolledCohortIds]);
    }
}
