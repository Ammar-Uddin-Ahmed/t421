<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Http\Resources\TrackResource;
use App\Models\Course;
use App\Models\Track;
use App\Services\AppProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    /** F-104: a single-app request (X-Lisan-App) lists only its own track, counting every course that app shows. */
    public function tracks(AppProfile $app): AnonymousResourceCollection
    {
        $tracks = Track::active()
            ->withCount(['publishedCourses' => fn ($q) => $q->visibleIn($app->key())])
            ->get()
            ->filter(fn (Track $track): bool => $app->shows($track))
            ->values();

        if ($app->isSplit()) {
            $tracks->each(fn (Track $track) => $track->published_courses_count = Course::published()->visibleIn($app->key())->count());
        }

        return TrackResource::collection($tracks);
    }

    public function courses(Request $request, AppProfile $app): AnonymousResourceCollection
    {
        $request->validate([
            'track' => ['nullable', 'string'],
            'level' => ['nullable', 'string'],
            'audience' => ['nullable', 'string'],
            'dialect' => ['nullable', 'string'],
            'cefr' => ['nullable', 'string', 'in:A1,A2,B1,B2,C1,C2'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $courses = Course::published()
            ->with(['track', 'dialect', 'openCohorts.tutor'])
            ->withCount('lessons')
            // F-104: every listing is limited to the courses this app shows. In a single-app request the app's own track
            // stands for the app's whole catalogue, so a course for both apps also appears in the other app.
            ->visibleIn($app->key())
            ->when($this->trackFilter($request, $app), fn ($q, $track) => $q->whereHas('track', fn ($t) => $t->where('code', $track)->orWhere('slug', $track)))
            ->when($request->query('level'), fn ($q, $level) => $q->where('level', $level))
            ->when($request->query('dialect'), fn ($q, $dialect) => $q->whereHas('dialect', fn ($d) => $d->where('code', $dialect)))
            ->when($request->query('cefr'), fn ($q, $cefr) => $q->where('cefr_level', $cefr))
            ->when($request->query('audience'), fn ($q, $audience) => $q->where('audience', $audience))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('title_en', 'ilike', "%{$term}%")->orWhere('title_ar', 'ilike', "%{$term}%")))
            ->orderBy('track_id')
            ->orderBy('price')
            ->get();

        return CourseResource::collection($courses);
    }

    public function course(Request $request, Course $course, AppProfile $app): JsonResponse
    {
        // F-104: a course outside this app's scope does not exist for it.
        abort_unless($course->isListed() && $app->showsCourse($course), 404);

        $course->load(['track', 'dialect', 'modules.lessons', 'openCohorts.tutor.tutorProfile'])->loadCount('lessons');

        // Optional auth on a public route: resolve the Sanctum user if a token was sent.
        $user = $request->user('sanctum');
        $enrollment = $user?->activeEnrollments()->where('course_id', $course->id)->latest('enrolled_at')->first();

        return (new CourseResource($course))->additional(['meta' => [
            'is_enrolled' => (bool) $enrollment,
            'enrollment_id' => $enrollment?->id,
            'enrolled_cohort_id' => $enrollment?->cohort_id,
        ]])->response();
    }

    /** The track filter to apply, or null when the request asks for this app's own track (its whole catalogue). */
    private function trackFilter(Request $request, AppProfile $app): ?string
    {
        $track = $request->query('track');
        if (! is_string($track) || $track === '') {
            return null;
        }

        $own = $app->trackCode();
        if ($own !== null && Track::query()->where('code', $own)->where(fn ($q) => $q->where('code', $track)->orWhere('slug', $track))->exists()) {
            return null;
        }

        return $track;
    }
}
