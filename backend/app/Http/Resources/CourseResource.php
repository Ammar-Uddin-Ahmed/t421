<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->tr('title'),
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'summary' => $this->tr('summary'),
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'cefr_level' => $this->cefr_level?->value,
            'cefr_label' => $this->cefr_level?->label(),
            // F-104: the app(s) that list this course: quran, pro or both.
            'app_scope' => $this->app_scope?->value,
            // F-030, F-031, F-032: DEMO course skeletons are marked so every surface can label them (never served in production).
            'is_demo' => (bool) $this->is_demo,
            'audience' => $this->audience,
            'duration_weeks' => $this->duration_weeks,
            'price' => (string) $this->price,
            'vat_amount' => $this->vatAmount(),
            'price_with_vat' => $this->priceWithVat(),
            'currency' => $this->currency,
            'cover_image' => $this->cover_image ? asset($this->cover_image) : null,
            'track' => new TrackResource($this->whenLoaded('track')),
            'dialect' => $this->whenLoaded('dialect', fn () => $this->dialect ? new DialectResource($this->dialect) : null),
            'lessons_count' => $this->whenCounted('lessons'),
            'next_cohort' => $this->whenLoaded('openCohorts', fn () => $this->openCohorts->first() ? new CohortResource($this->openCohorts->first()) : null),
            // detail only
            'description' => $this->when($request->routeIs('api.v1.courses.show'), fn () => $this->tr('description')),
            'outcomes' => $this->when($request->routeIs('api.v1.courses.show'), fn () => $this->outcomes()),
            // F-113: courses to complete before enrolling in this one.
            'prerequisites' => $this->when($request->routeIs('api.v1.courses.show'), fn () => $this->prerequisites()->get()->map(fn ($c): array => ['slug' => $c->slug, 'title' => $c->tr('title')])->all()),
            'modules' => $this->whenLoaded('modules', fn () => $this->modules->map(fn ($module) => [
                'id' => $module->id,
                'title' => $module->tr('title'),
                'lessons' => $module->lessons->map(fn ($lesson) => [
                    'id' => $lesson->id,
                    'title' => $lesson->tr('title'),
                    'duration_minutes' => $lesson->duration_minutes,
                    'is_preview' => $lesson->is_preview,
                ]),
            ])),
            'cohorts' => CohortResource::collection($this->whenLoaded('openCohorts')),
        ];
    }
}
