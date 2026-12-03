<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Http\Resources\TrackResource;
use App\Models\Course;
use App\Models\Track;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function tracks(): AnonymousResourceCollection
    {
        return TrackResource::collection(Track::active()->withCount('publishedCourses')->get());
    }

    public function courses(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'track' => ['nullable', 'string'],
            'level' => ['nullable', 'string'],
            'audience' => ['nullable', 'string'],
            'dialect' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $courses = Course::published()
            ->with(['track', 'dialect', 'openCohorts.tutor'])
            ->withCount('lessons')
            ->when($request->query('track'), fn ($q, $track) => $q->whereHas('track', fn ($t) => $t->where('code', $track)->orWhere('slug', $track)))
            ->when($request->query('level'), fn ($q, $level) => $q->where('level', $level))
            ->when($request->query('dialect'), fn ($q, $dialect) => $q->whereHas('dialect', fn ($d) => $d->where('code', $dialect)))
            ->when($request->query('audience'), fn ($q, $audience) => $q->where('audience', $audience))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('title_en', 'ilike', "%{$term}%")->orWhere('title_ar', 'ilike', "%{$term}%")))
            ->orderBy('track_id')
            ->orderBy('price')
            ->get();

        return CourseResource::collection($courses);
    }

    public function course(Request $request, Course $course): JsonResponse
    {
        abort_unless($course->is_published, 404);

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
}
