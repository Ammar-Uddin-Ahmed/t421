<?php

namespace App\Http\Resources;

use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Track */
class TrackResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            'name' => $this->tr('name'),
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'tagline' => $this->tr('tagline'),
            'description' => $this->tr('description'),
            'color' => $this->color,
            'courses_count' => $this->whenCounted('publishedCourses'),
        ];
    }
}
